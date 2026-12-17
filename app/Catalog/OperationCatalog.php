<?php

declare(strict_types=1);

namespace App\Catalog;

/**
 * Opérations métier de l'onglet « Opérations » : chacune est un petit formulaire (champs au format Validator)
 * dont le traitement est dans OperationController.
 */
final class OperationCatalog
{
    public const GROUPS = [
        'emprunts' => ['title' => 'Emprunts',               'icon' => 'swap'],
        'flotte'   => ['title' => 'Flotte & maintenance',   'icon' => 'bike'],
        'reseau'   => ['title' => 'Adhérents & stations',   'icon' => 'users'],
    ];

    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        static $ops = null;
        return $ops ??= self::build();
    }

    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    private static function build(): array
    {
        return [
            'nouvel_emprunt' => [
                'group' => 'emprunts', 'icon' => 'play', 'tone' => 'success',
                'title' => 'Nouvel emprunt', 'desc' => "Départ d'un vélo disponible (batterie ≥ 20 %).",
                'submit' => "Démarrer l'emprunt",
                'fields' => [
                    ['name' => 'idAdherent', 'label' => 'Adhérent', 'type' => 'select', 'options' => 'adherentsFree', 'required' => true,
                        'help' => 'Seuls les adhérents sans emprunt en cours sont proposés.'],
                    ['name' => 'referenceVelo', 'label' => 'Vélo disponible', 'type' => 'select', 'options' => 'velosLoanable', 'required' => true,
                        'help' => 'Batterie ≥ 20 % uniquement.'],
                ],
            ],
            'retour_emprunt' => [
                'group' => 'emprunts', 'icon' => 'return', 'tone' => 'primary',
                'title' => 'Retour de vélo', 'desc' => 'Restituer un vélo en cours d\'utilisation dans une station.',
                'submit' => 'Valider le retour',
                'fields' => [
                    ['name' => 'idEmprunt', 'label' => 'Emprunt en cours', 'type' => 'select', 'options' => 'empruntsActifs', 'required' => true],
                    ['name' => 'idStationRetour', 'label' => "Station d'arrivée", 'type' => 'select', 'options' => 'stationsFree', 'required' => true,
                        'help' => 'Les stations complètes sont désactivées.'],
                    ['name' => 'distance', 'label' => 'Distance parcourue (km)', 'type' => 'decimal', 'required' => true, 'min' => 0, 'max' => 999, 'step' => '0.1',
                        'placeholder' => '3.5', 'help' => 'Préremplie quand la distance entre les deux stations est connue.', 'distanceHelper' => true],
                ],
            ],

            'recharger_station' => [
                'group' => 'flotte', 'icon' => 'zap', 'tone' => 'success',
                'title' => 'Recharger une station', 'desc' => 'Batterie à 100 % pour tous les vélos disponibles de la station.',
                'submit' => 'Recharger à 100 %',
                'fields' => [
                    ['name' => 'idStation', 'label' => 'Station à recharger', 'type' => 'select', 'options' => 'stations', 'required' => true],
                ],
            ],
            'deplacer_velo' => [
                'group' => 'flotte', 'icon' => 'swap', 'tone' => 'primary',
                'title' => 'Déplacer un vélo', 'desc' => 'Transférer un vélo disponible vers une autre station.',
                'submit' => 'Déplacer le vélo',
                'fields' => [
                    ['name' => 'referenceVelo', 'label' => 'Vélo disponible', 'type' => 'select', 'options' => 'velosAvailable', 'required' => true],
                    ['name' => 'idStation', 'label' => 'Nouvelle station', 'type' => 'select', 'options' => 'stationsFree', 'required' => true],
                ],
            ],
            'ajouter_velo' => [
                'group' => 'flotte', 'icon' => 'bike', 'tone' => 'success',
                'title' => 'Ajouter un vélo', 'desc' => 'Intégrer un nouveau vélo électrique à une station.',
                'submit' => 'Ajouter le vélo',
                'fields' => [
                    ['name' => 'marqueVelo', 'label' => 'Marque', 'type' => 'text', 'required' => true, 'maxlength' => 100, 'width' => 'half', 'placeholder' => 'Giant'],
                    ['name' => 'modeleVelo', 'label' => 'Modèle', 'type' => 'text', 'required' => true, 'maxlength' => 100, 'width' => 'half', 'placeholder' => 'Escape 3'],
                    ['name' => 'niveauBatterie', 'label' => 'Batterie (%)', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 100, 'default' => 100, 'width' => 'half'],
                    ['name' => 'idStation', 'label' => "Station d'affectation", 'type' => 'select', 'options' => 'stationsFree', 'required' => true, 'width' => 'half'],
                ],
            ],
            'debut_maintenance' => [
                'group' => 'flotte', 'icon' => 'wrench', 'tone' => 'warning',
                'title' => 'Envoyer en maintenance', 'desc' => 'Déclarer une intervention : le vélo passe en maintenance.',
                'submit' => 'Envoyer en maintenance',
                'fields' => [
                    ['name' => 'referenceVelo', 'label' => 'Vélo concerné', 'type' => 'select', 'options' => 'velosMaintenance', 'required' => true],
                    ['name' => 'natureIntervention', 'label' => "Nature de l'intervention", 'type' => 'text', 'required' => true, 'maxlength' => 255, 'placeholder' => 'Réglage des freins'],
                    ['name' => 'dureeIntervention', 'label' => 'Durée estimée (heures)', 'type' => 'hours', 'min' => 0, 'step' => '0.25', 'default' => 1, 'fallback' => '1'],
                ],
            ],
            'fin_maintenance' => [
                'group' => 'flotte', 'icon' => 'check', 'tone' => 'success',
                'title' => 'Clôturer une intervention', 'desc' => 'Marquer une intervention comme terminée : le vélo repart en service.',
                'submit' => "Terminer l'intervention",
                'fields' => [
                    ['name' => 'idIntervention', 'label' => 'Intervention en cours', 'type' => 'select', 'options' => 'interventionsOuvertes', 'required' => true],
                ],
            ],

            'ajouter_adherent' => [
                'group' => 'reseau', 'icon' => 'user-plus', 'tone' => 'success',
                'title' => 'Inscrire un adhérent', 'desc' => 'Ajouter un usager à la plateforme.',
                'submit' => "Inscrire l'adhérent",
                'fields' => EntityCatalog::adherentFields(),
            ],
            'supprimer_adherent' => [
                'group' => 'reseau', 'icon' => 'trash', 'tone' => 'danger',
                'title' => 'Supprimer un adhérent', 'desc' => "Suppression d'un adhérent n'ayant jamais emprunté.",
                'submit' => "Supprimer l'adhérent",
                'confirm' => 'Supprimer définitivement cet adhérent ?',
                'fields' => [
                    ['name' => 'idAdherent', 'label' => 'Adhérent à supprimer', 'type' => 'select', 'options' => 'adherentsDeletable', 'required' => true,
                        'help' => "Les adhérents avec un historique d'emprunts ne sont pas listés."],
                ],
            ],
            'ajouter_station' => [
                'group' => 'reseau', 'icon' => 'pin', 'tone' => 'success',
                'title' => 'Créer une station', 'desc' => 'Ouvrir un nouveau point de retrait sur le réseau.',
                'submit' => 'Créer la station',
                'fields' => EntityCatalog::stationFields(),
            ],
        ];
    }
}
