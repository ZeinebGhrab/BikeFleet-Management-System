<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Catalog\ReportCatalog;
use App\Core\Controller;
use App\Core\DatabaseException;
use App\Repositories\EmpruntRepository;
use App\Repositories\OptionRepository;
use App\Support\Format;

/** Consultations et statistiques : même mécanique, deux onglets du catalogue de requêtes. */
final class ReportController extends Controller
{
    public function consultations(): void
    {
        $this->title = 'Consultations';
        $this->show('consultation');
    }

    public function statistiques(): void
    {
        $this->title = 'Statistiques';
        $this->show('statistique');
    }

    private function show(string $kind): void
    {
        $reports = ReportCatalog::ofKind($kind);
        $key = $this->request->query('r');
        if (!isset($reports[$key])) {
            $key = (string) array_key_first($reports);
        }
        $report = $reports[$key];

        $options = (new OptionRepository($this->db))->forFields($report['params']);
        $latest = (new EmpruntRepository($this->db))->latestDeparture() ?? date('Y-m-d');

        [$values, $sqlParams] = $this->resolveParams($report['params'], $options, $latest);

        $rows = [];
        $error = null;
        try {
            $rows = $this->db->all($report['sql'], $sqlParams);
        } catch (DatabaseException $e) {
            $error = $e->getMessage();
        }

        $columns = $report['columns'];
        if ($rows !== []) {
            // Colonnes réellement renvoyées, libellées si connues.
            $columns = [];
            foreach (array_keys($rows[0]) as $name) {
                $columns[$name] = $report['columns'][$name] ?? $name;
            }
        }

        if ($this->request->query('format') === 'csv' && $error === null) {
            $this->csv($key, $columns, $rows);
            return;
        }

        $this->render('pages/report', [
            'kind'    => $kind,
            'reports' => $reports,
            'key'     => $key,
            'report'  => $report,
            'options' => $options,
            'values'  => $values,
            'columns' => $columns,
            'rows'    => $rows,
            'error'   => $error,
        ]);
    }

    /**
     * Valeurs saisies (validées, avec repli sur un défaut) et paramètres SQL correspondants.
     * @return array{0:array<string,string>,1:list<string|int>}
     */
    private function resolveParams(array $params, array $options, string $latest): array
    {
        $values = [];
        $sql = [];
        foreach ($params as $p) {
            $name = $p['name'];
            $raw = $this->request->query($name);

            switch ($p['type']) {
                case 'date':
                    $default = date('Y-m-d', strtotime('monday this week', strtotime($latest)) ?: time());
                    $v = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) && strtotime($raw) !== false ? $raw : $default;
                    $values[$name] = $v;
                    $sql[] = $v;
                    break;
                case 'month':
                    $default = date('Y-m', strtotime($latest) ?: time());
                    $v = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $raw) ? $raw : $default;
                    $values[$name] = $v;
                    $sql[] = $v . '-01';
                    break;
                default:
                    $ids = array_column($options[$p['options']] ?? [], 'id');
                    $v = in_array($raw, $ids, true) ? $raw : (string) ($ids[0] ?? '0');
                    $values[$name] = $v;
                    $sql[] = (int) $v;
            }
        }
        return [$values, $sql];
    }

    /** Export CSV (séparateur « ; » et BOM UTF-8 pour une ouverture directe dans Excel en français). */
    private function csv(string $key, array $columns, array $rows): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="velometropole_' . $key . '_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_values($columns), ';');
        foreach ($rows as $row) {
            $line = [];
            foreach (array_keys($columns) as $name) {
                $line[] = Format::csv($name, $row[$name] ?? null);
            }
            fputcsv($out, $line, ';');
        }
        fclose($out);
    }
}
