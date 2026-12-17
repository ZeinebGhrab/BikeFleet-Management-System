<?php

declare(strict_types=1);

namespace App\Catalog;

/** Menu latéral : groupes → entrées (route => libellé + icône). */
final class Navigation
{
    /** @return list<array{title:string,items:list<array{route:string,label:string,icon:string}>}> */
    public static function groups(): array
    {
        return [
            [
                'title' => 'Réseau',
                'items' => [
                    ['route' => 'dashboard', 'label' => 'Tableau de bord', 'icon' => 'dashboard'],
                    ['route' => 'stations',  'label' => 'Stations',        'icon' => 'pin'],
                    ['route' => 'velos',     'label' => 'Flotte de vélos', 'icon' => 'bike'],
                    ['route' => 'recherche', 'label' => 'Recherche',       'icon' => 'search'],
                ],
            ],
            [
                'title' => 'Analyse',
                'items' => [
                    ['route' => 'consultations', 'label' => 'Consultations', 'icon' => 'list'],
                    ['route' => 'statistiques',  'label' => 'Statistiques',  'icon' => 'chart'],
                ],
            ],
            [
                'title' => 'Gestion',
                'items' => [
                    ['route' => 'operations', 'label' => 'Opérations',        'icon' => 'wrench'],
                    ['route' => 'ajout',      'label' => 'Ajout de données',  'icon' => 'plus'],
                ],
            ],
        ];
    }

    public static function label(string $route): string
    {
        foreach (self::groups() as $g) {
            foreach ($g['items'] as $item) {
                if ($item['route'] === $route) {
                    return $item['label'];
                }
            }
        }
        return '';
    }
}
