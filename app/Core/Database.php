<?php

declare(strict_types=1);

namespace App\Core;

use PgSql\Connection;
use Throwable;

/**
 * Fine surcouche autour de l'extension pgsql (pg_*).
 *
 * - toutes les requêtes passent par pg_query_params (aucune concaténation de valeurs) ;
 * - les erreurs deviennent des DatabaseException au message déjà lisible ;
 * - transaction() et nextId() évitent les doublons d'identifiants en cas d'accès concurrents.
 */
final class Database
{
    private Connection $conn;
    private bool $inTransaction = false;

    /** @param array{host:string,port:int|string,dbname:string,user:string,password:string} $config */
    public function __construct(array $config)
    {
        if (!function_exists('pg_connect')) {
            throw new DatabaseException("L'extension PHP « pgsql » n'est pas activée sur ce serveur.");
        }

        $quote = static fn(string $v): string => "'" . addcslashes($v, "'\\") . "'";
        $dsn = sprintf(
            'host=%s port=%s dbname=%s user=%s password=%s connect_timeout=5',
            $quote((string) $config['host']),
            $quote((string) $config['port']),
            $quote((string) $config['dbname']),
            $quote((string) $config['user']),
            $quote((string) $config['password'])
        );

        $conn = @pg_connect($dsn);
        if ($conn === false) {
            throw new DatabaseException(
                'Connexion à PostgreSQL impossible. Vérifiez les paramètres de config/database.php.'
            );
        }
        pg_set_client_encoding($conn, 'UTF8');
        $this->conn = $conn;
    }

    /** @return list<array<string,string|null>> */
    public function all(string $sql, array $params = []): array
    {
        $res = $this->run($sql, $params);
        $rows = pg_fetch_all($res) ?: [];
        pg_free_result($res);
        return $rows;
    }

    /** @return array<string,string|null>|null */
    public function one(string $sql, array $params = []): ?array
    {
        $res = $this->run($sql, $params);
        $row = pg_fetch_assoc($res);
        pg_free_result($res);
        return $row === false ? null : $row;
    }

    public function value(string $sql, array $params = []): ?string
    {
        $res = $this->run($sql, $params);
        $row = pg_fetch_row($res);
        pg_free_result($res);
        return $row === false ? null : $row[0];
    }

    public function int(string $sql, array $params = []): int
    {
        return (int) ($this->value($sql, $params) ?? 0);
    }

    /** Exécute INSERT / UPDATE / DELETE et retourne le nombre de lignes touchées. */
    public function execute(string $sql, array $params = []): int
    {
        $res = $this->run($sql, $params);
        $n = pg_affected_rows($res);
        pg_free_result($res);
        return $n;
    }

    /**
     * Exécute $work dans une transaction (COMMIT si OK, ROLLBACK sinon).
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        if ($this->inTransaction) {
            return $work();
        }
        $this->run('BEGIN', []);
        $this->inTransaction = true;
        try {
            $result = $work();
            $this->run('COMMIT', []);
            return $result;
        } catch (Throwable $e) {
            @pg_query($this->conn, 'ROLLBACK');
            throw $e;
        } finally {
            $this->inTransaction = false;
        }
    }

    /**
     * Prochain identifiant d'une table (MAX + 1), protégé par un verrou de table
     * pour que deux inscriptions simultanées n'obtiennent pas le même numéro.
     * À appeler dans transaction(). $table et $column viennent des catalogues, jamais de l'utilisateur.
     */
    public function nextId(string $table, string $column): int
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $table . $column)) {
            throw new DatabaseException('Nom de table ou de colonne invalide.');
        }
        $this->run("LOCK TABLE {$table} IN SHARE ROW EXCLUSIVE MODE", []);
        return $this->int("SELECT COALESCE(MAX({$column}), 0) + 1 FROM {$table}");
    }

    public function close(): void
    {
        @pg_close($this->conn);
    }

    private function run(string $sql, array $params): \PgSql\Result
    {
        $res = @pg_query_params($this->conn, $sql, $params);
        if ($res === false) {
            throw DatabaseException::fromPostgres(pg_last_error($this->conn));
        }
        return $res;
    }
}
