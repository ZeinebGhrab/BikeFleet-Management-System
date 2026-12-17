<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\SearchRepository;

final class SearchController extends Controller
{
    protected string $title = 'Recherche';

    public function index(): void
    {
        $q = $this->request->query('q');
        $type = $this->request->query('type', 'all');
        if (!in_array($type, ['all', 'adherent', 'station', 'commune'], true)) {
            $type = 'all';
        }

        $repo = new SearchRepository($this->db);
        $results = ['adherent' => [], 'station' => [], 'commune' => []];
        if ($q !== '') {
            // On interroge toutes les catégories pour afficher les compteurs des onglets, seule la sélection est affichée.
            $results = [
                'adherent' => $repo->adherents($q),
                'station'  => $repo->stations($q),
                'commune'  => $repo->communes($q),
            ];
        }

        $this->render('pages/search', [
            'q'       => $q,
            'type'    => $type,
            'results' => $results,
            'total'   => array_sum(array_map('count', $results)),
        ]);
    }
}
