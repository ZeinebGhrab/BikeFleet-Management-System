<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\OptionRepository;
use App\Repositories\VeloRepository;
use App\Support\Format;

final class FleetController extends Controller
{
    protected string $title = 'Flotte de vélos';

    public function index(): void
    {
        $etat = $this->request->query('etat');
        if (!isset(Format::STATES[$etat])) {
            $etat = '';
        }
        $filters = [
            'etat'    => $etat,
            'station' => (string) ($this->request->queryInt('station') ?? ''),
            'q'       => $this->request->query('q'),
        ];

        $repo = new VeloRepository($this->db);
        $this->render('pages/fleet', [
            'velos'    => $repo->search($filters),
            'counts'   => $repo->countByState(),
            'filters'  => $filters,
            'stations' => (new OptionRepository($this->db))->stations(),
        ]);
    }
}
