<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\CommuneRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\EmpruntRepository;
use App\Repositories\StationRepository;
use App\Repositories\VeloRepository;

final class DashboardController extends Controller
{
    protected string $title = 'Tableau de bord';

    public function index(): void
    {
        $dash = new DashboardRepository($this->db);
        $stations = (new StationRepository($this->db))->withOccupancy();

        $this->render('pages/dashboard', [
            'kpis'        => $dash->kpis(),
            'fleet'       => (new VeloRepository($this->db))->countByState(),
            'monthly'     => $dash->monthlyLoans(),
            'top'         => $dash->topStations(),
            'lowBattery'  => $dash->lowBattery(),
            'emptyStations' => $dash->emptyStations(),
            'fullStations'  => $dash->fullStations(),
            'activeLoans' => (new EmpruntRepository($this->db))->active(),
            'communes'    => (new CommuneRepository($this->db))->summary(),
            'stations'    => $stations,
            'withMap'     => true,
            'mapStations' => array_values(array_filter($stations, static fn(array $s): bool => $s['lat'] !== null)),
        ]);
    }
}
