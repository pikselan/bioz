<?php

declare(strict_types=1);

namespace Bioz\Core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * Thin PDO wrapper. Every value goes through prepared statements; table and
 * column names passed to insert()/update() must come from application code.
 */
final class Database
{
    /** @var array */
    private $config;
    /** @var PDO|null */
    private $pdo;
    /** @var int */
    private $transactionDepth = 0;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function pdo(): PDO
    {
        if ($this->pdo === null) {
            $config = $this->config;
            $dsn = !empty($config['socket'])
                ? 'mysql:unix_socket=' . $config['socket']
                : 'mysql:host=' . $config['host'] . ';port=' . $config['port'];
            $dsn .= ';dbname=' . $config['name'] . ';charset=utf8mb4';

            $this->pdo = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            $this->pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');
            $this->pdo->exec("SET time_zone = '+00:00'");
        }
        return $this->pdo;
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);
        $position = 1;
        foreach ($params as $key => $value) {
            $type = PDO::PARAM_STR;
            if (is_int($value)) {
                $type = PDO::PARAM_INT;
            } elseif (is_bool($value)) {
                $value = $value ? 1 : 0;
                $type = PDO::PARAM_INT;
            } elseif ($value === null) {
                $type = PDO::PARAM_NULL;
            }
            $statement->bindValue(is_int($key) ? $position++ : ':' . ltrim((string) $key, ':'), $value, $type);
        }
        $statement->execute();
        return $statement;
    }

    public function one(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /** @return mixed first column of the first row, or null */
    public function value(string $sql, array $params = [])
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES ('
            . implode(', ', array_fill(0, count($columns), '?')) . ')';
        $this->run($sql, array_values($data));
        return (int) $this->pdo()->lastInsertId();
    }

    public function update(string $table, array $data, string $where, array $params = []): int
    {
        if ($data === []) {
            return 0;
        }
        $assignments = [];
        foreach (array_keys($data) as $column) {
            $assignments[] = '`' . $column . '` = ?';
        }
        $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $assignments) . ' WHERE ' . $where;
        return $this->run($sql, array_merge(array_values($data), array_values($params)))->rowCount();
    }

    public function delete(string $table, string $where, array $params = []): int
    {
        return $this->run('DELETE FROM `' . $table . '` WHERE ' . $where, $params)->rowCount();
    }

    /**
     * Run $callback atomically. Nested calls join the outer transaction.
     *
     * @return mixed the callback result
     */
    public function transaction(callable $callback)
    {
        if ($this->transactionDepth === 0) {
            $this->pdo()->beginTransaction();
        }
        $this->transactionDepth++;
        try {
            $result = $callback($this);
        } catch (Throwable $exception) {
            $this->transactionDepth--;
            if ($this->transactionDepth === 0 && $this->pdo()->inTransaction()) {
                $this->pdo()->rollBack();
            }
            throw $exception;
        }
        $this->transactionDepth--;
        if ($this->transactionDepth === 0) {
            $this->pdo()->commit();
        }
        return $result;
    }

    public static function isDuplicateKey(Throwable $exception): bool
    {
        return $exception instanceof \PDOException && isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062;
    }
}
