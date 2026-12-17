<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Catalog\EntityCatalog;
use App\Catalog\OperationCatalog;
use App\Core\Controller;
use App\Core\DatabaseException;
use App\Repositories\AdherentRepository;
use App\Repositories\EmpruntRepository;
use App\Repositories\EntityRepository;
use App\Repositories\InterventionRepository;
use App\Repositories\OptionRepository;
use App\Repositories\VeloRepository;
use App\Support\Validator;
use DomainException;

/** Opérations métier (emprunts, maintenance, flotte, adhérents, stations) : un formulaire par opération. */
final class OperationController extends Controller
{
    protected string $title = 'Opérations';

    public function index(): void
    {
        $key = $this->request->input('op', 'nouvel_emprunt');
        $operation = OperationCatalog::find($key);
        if ($operation === null) {
            $key = 'nouvel_emprunt';
            $operation = OperationCatalog::find($key);
        }

        $options = (new OptionRepository($this->db))->forFields($operation['fields']);
        $values = Validator::defaults($operation['fields']);
        $errors = [];
        $formError = null;

        if ($this->request->isPost()) {
            $this->checkCsrf(['op' => $key]);
            $values = $this->request->allPost();
            [$clean, $errors] = Validator::validate($operation['fields'], $values, $options);

            if ($errors === []) {
                try {
                    $message = $this->execute($key, $clean);
                    $this->flash('success', $message);
                    $this->redirect($this->route, ['op' => $key]);
                } catch (DatabaseException | DomainException $e) {
                    $formError = $e->getMessage();
                }
            } else {
                $formError = 'Certains champs sont à corriger.';
            }
        }

        $this->render('pages/operations', [
            'groups'    => OperationCatalog::GROUPS,
            'all'       => OperationCatalog::all(),
            'key'       => $key,
            'operation' => $operation,
            'options'   => $options,
            'values'    => $values,
            'errors'    => $errors,
            'formError' => $formError,
            'distances' => $key === 'retour_emprunt' ? (new EmpruntRepository($this->db))->distanceMap() : [],
        ]);
    }

    /**
     * Exécute l'opération et retourne le message de succès.
     * Les règles métier (batterie, capacité, unicité de l'emprunt actif…) sont garanties par les triggers PostgreSQL.
     * @param array<string,mixed> $v valeurs validées, indexées par colonne
     */
    private function execute(string $op, array $v): string
    {
        $emprunts = new EmpruntRepository($this->db);
        $velos = new VeloRepository($this->db);

        switch ($op) {
            case 'nouvel_emprunt':
                $id = $emprunts->start((int) $v['idAdherent'], (int) $v['referenceVelo']);
                return "Emprunt #{$id} enregistré : le vélo #{$v['referenceVelo']} est parti.";

            case 'retour_emprunt':
                $emprunts->finish((int) $v['idEmprunt'], (int) $v['idStationRetour'], (float) $v['distance']);
                return "Retour de l'emprunt #{$v['idEmprunt']} enregistré.";

            case 'recharger_station':
                $n = $velos->rechargeStation((int) $v['idStation']);
                return $n . ' vélo' . ($n > 1 ? 's' : '') . ' disponible' . ($n > 1 ? 's' : '') . ' rechargé' . ($n > 1 ? 's' : '') . " à 100 % (station #{$v['idStation']}).";

            case 'deplacer_velo':
                $velos->move((int) $v['referenceVelo'], (int) $v['idStation']);
                return "Vélo #{$v['referenceVelo']} déplacé vers la station #{$v['idStation']}.";

            case 'ajouter_velo':
                $id = $velos->addToStation((string) $v['marqueVelo'], (string) $v['modeleVelo'], (int) $v['niveauBatterie'], (int) $v['idStation']);
                return "Vélo #{$id} ({$v['marqueVelo']} {$v['modeleVelo']}) ajouté à la flotte.";

            case 'debut_maintenance':
                $id = (new InterventionRepository($this->db))->start((int) $v['referenceVelo'], (string) $v['natureIntervention'], $v['dureeIntervention']);
                return "Intervention #{$id} enregistrée : le vélo #{$v['referenceVelo']} est en maintenance.";

            case 'fin_maintenance':
                (new InterventionRepository($this->db))->finish((int) $v['idIntervention']);
                return "Intervention #{$v['idIntervention']} clôturée.";

            case 'ajouter_adherent':
                $id = $this->insertEntity('adherents', $v);
                return "Adhérent #{$id} ({$v['prenomAdherent']} {$v['nomAdherent']}) inscrit.";

            case 'supprimer_adherent':
                (new AdherentRepository($this->db))->deleteIfNoLoans((int) $v['idAdherent']);
                return "Adhérent #{$v['idAdherent']} supprimé.";

            case 'ajouter_station':
                $id = $this->insertEntity('stations', $v);
                return "Station #{$id} « {$v['nomStation']} » créée.";
        }

        throw new DomainException('Opération inconnue.');
    }

    /** @param array<string,mixed> $values */
    private function insertEntity(string $entity, array $values): int
    {
        $def = EntityCatalog::get($entity);
        if (isset($def['transform'])) {
            $values = $def['transform']($values);
        }
        return (new EntityRepository($this->db))->insert($entity, $values);
    }
}
