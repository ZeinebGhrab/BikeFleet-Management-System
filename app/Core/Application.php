<?php

declare(strict_types=1);

namespace App\Core;

use App\Controllers\DashboardController;
use App\Controllers\EntryController;
use App\Controllers\FleetController;
use App\Controllers\OperationController;
use App\Controllers\ReportController;
use App\Controllers\SearchController;
use App\Controllers\StationController;
use Throwable;

/**
 * Front controller : ?page=<route> → Contrôleur::action.
 * (Routage par paramètre plutôt que par URL réécrite : fonctionne sur n'importe quel hébergement PHP,
 * y compris le serveur de l'ENSEIRB sans mod_rewrite.)
 */
final class Application
{
    /** @var array<string, array{0:class-string<Controller>,1:string}> */
    private const ROUTES = [
        'dashboard'     => [DashboardController::class, 'index'],
        'stations'      => [StationController::class, 'index'],
        'velos'         => [FleetController::class, 'index'],
        'recherche'     => [SearchController::class, 'index'],
        'consultations' => [ReportController::class, 'consultations'],
        'statistiques'  => [ReportController::class, 'statistiques'],
        'ajout'         => [EntryController::class, 'index'],
        'operations'    => [OperationController::class, 'index'],
    ];

    private static Session $session;

    public static function session(): Session
    {
        return self::$session;
    }

    public static function run(): void
    {
        self::$session = new Session();
        self::$session->start();
        $request = new Request();

        $route = $request->query('page', 'dashboard');
        if (!isset(self::ROUTES[$route])) {
            self::fail(404, 'Page introuvable', "La page demandée n'existe pas.", 'dashboard');
            return;
        }

        if (!Config::exists('database')) {
            self::fail(
                503,
                'Configuration manquante',
                'Copiez config/database.example.php vers config/database.php puis renseignez vos accès PostgreSQL.',
                $route
            );
            return;
        }

        try {
            $db = new Database((array) Config::get('database'));
            [$class, $action] = self::ROUTES[$route];
            (new $class($db, $request, self::$session, $route))->$action();
            $db->close();
        } catch (DatabaseException $e) {
            self::fail(500, 'Erreur de base de données', $e->getMessage(), $route);
        } catch (Throwable $e) {
            $detail = Config::get('app.debug', false)
                ? $e::class . ' : ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                : "Une erreur inattendue est survenue.";
            error_log((string) $e);
            self::fail(500, 'Erreur interne', $detail, $route);
        }
    }

    private static function fail(int $status, string $heading, string $message, string $route): void
    {
        http_response_code($status);
        echo View::render('pages/error', [
            'route'   => $route,
            'title'   => $heading,
            'heading' => $heading,
            'message' => $message,
            'status'  => $status,
            'flashes' => [],
        ]);
    }
}
