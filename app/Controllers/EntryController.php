<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Catalog\EntityCatalog;
use App\Core\Controller;
use App\Core\DatabaseException;
use App\Repositories\EntityRepository;
use App\Repositories\OptionRepository;
use App\Support\Validator;

/** « Ajout de données » : insertion dans n'importe quelle table, avec listes déroulantes et validation. */
final class EntryController extends Controller
{
    protected string $title = 'Ajout de données';

    public function index(): void
    {
        $entity = $this->request->input('type', 'adherents');
        if (!EntityCatalog::exists($entity)) {
            $entity = 'adherents';
        }
        $def = EntityCatalog::get($entity);
        $options = (new OptionRepository($this->db))->forFields($def['fields']);

        $values = Validator::defaults($def['fields']);
        $errors = [];
        $formError = null;

        if ($this->request->isPost()) {
            $this->checkCsrf(['type' => $entity]);
            $values = $this->request->allPost();
            [$clean, $errors] = Validator::validate($def['fields'], $values, $options);
            if (isset($def['check'])) {
                $errors += $def['check']($clean);
            }

            if ($errors === []) {
                try {
                    if (isset($def['transform'])) {
                        $clean = $def['transform']($clean);
                    }
                    $id = (new EntityRepository($this->db))->insert($entity, $clean);
                    $this->flash('success', $def['id'] === null
                        ? 'Ligne ajoutée à « ' . $def['label'] . ' ».'
                        : 'Ligne #' . $id . ' ajoutée à « ' . $def['label'] . ' ».');
                    $this->redirect($this->route, ['type' => $entity]);
                } catch (DatabaseException $e) {
                    $formError = $e->getMessage();
                }
            } else {
                $formError = 'Certains champs sont à corriger.';
            }
        }

        $this->render('pages/entry', [
            'entities'  => EntityCatalog::all(),
            'entity'    => $entity,
            'def'       => $def,
            'options'   => $options,
            'values'    => $values,
            'errors'    => $errors,
            'formError' => $formError,
            'recent'    => (new EntityRepository($this->db))->recent($entity),
        ]);
    }
}
