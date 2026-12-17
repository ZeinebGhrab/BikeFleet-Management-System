<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\StationRepository;

final class StationController extends Controller
{
    protected string $title = 'Stations';

    public function index(): void
    {
        $stations = (new StationRepository($this->db))->withOccupancy();
        $communes = [];
        foreach ($stations as $s) {
            $communes[$s['commune_id']] = $s['commune'];
        }
        asort($communes);

        $this->render('pages/stations', [
            'stations' => $stations,
            'communes' => $communes,
            'selectedCommune' => $this->request->queryInt('commune'),
        ]);
    }
}
