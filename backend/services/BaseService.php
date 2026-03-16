<?php

require_once __DIR__ . '/../config/database.php';

class BaseService
{
    protected PDO $pdo;
    private array $columnCache = [];

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();
        return $row ?: null;
    }

    protected function execute(string $sql, array $params = []): bool
    {
        $statement = $this->pdo->prepare($sql);
        return $statement->execute($params);
    }

    protected function callProcedure(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll();
        $statement->closeCursor();
        return $rows;
    }

    protected function begin(): void
    {
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
        }
    }

    protected function commit(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    protected function rollback(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    protected function tableColumns(string $table): array
    {
        if (isset($this->columnCache[$table])) {
            return $this->columnCache[$table];
        }

        $statement = $this->pdo->query(sprintf('SHOW COLUMNS FROM `%s`', $table));
        $columns = [];
        foreach ($statement->fetchAll() as $row) {
            $columns[] = $row['Field'];
        }

        $this->columnCache[$table] = $columns;
        return $columns;
    }

    protected function hasColumn(string $table, string $column): bool
    {
        return in_array($column, $this->tableColumns($table), true);
    }

    protected function firstExistingColumn(string $table, array $columns): ?string
    {
        foreach ($columns as $column) {
            if ($this->hasColumn($table, $column)) {
                return $column;
            }
        }

        return null;
    }

    protected function hasTable(string $table): bool
    {
        $statement = $this->pdo->prepare('SHOW TABLES LIKE ?');
        $statement->execute([$table]);
        return (bool) $statement->fetchColumn();
    }

    protected function activeSemester(): ?array
    {
        $rows = $this->fetchAll(
            "SELECT * FROM semesters ORDER BY
            CASE WHEN status = 'active' THEN 0 ELSE 1 END,
            year DESC,
            semester_id DESC"
        );

        return $rows[0] ?? null;
    }

    protected function buildInsert(string $table, array $data): int
    {
        $filtered = [];
        foreach ($data as $column => $value) {
            if ($this->hasColumn($table, $column)) {
                $filtered[$column] = $value;
            }
        }

        if (!$filtered) {
            throw new RuntimeException("No valid columns supplied for table {$table}.");
        }

        $columns = array_keys($filtered);
        $placeholders = array_map(static fn ($column) => ':' . $column, $columns);
        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $table,
            implode(', ', array_map(static fn ($column) => "`{$column}`", $columns)),
            implode(', ', $placeholders)
        );

        $statement = $this->pdo->prepare($sql);
        $statement->execute($filtered);

        return (int) $this->pdo->lastInsertId();
    }

    protected function buildUpdate(string $table, array $data, string $idColumn, $idValue): bool
    {
        $filtered = [];
        foreach ($data as $column => $value) {
            if ($column !== $idColumn && $this->hasColumn($table, $column) && $value !== null) {
                $filtered[$column] = $value;
            }
        }

        if (!$filtered) {
            return true;
        }

        $setParts = [];
        foreach (array_keys($filtered) as $column) {
            $setParts[] = "`{$column}` = :{$column}";
        }

        $filtered['__id'] = $idValue;
        $sql = sprintf('UPDATE `%s` SET %s WHERE `%s` = :__id', $table, implode(', ', $setParts), $idColumn);
        $statement = $this->pdo->prepare($sql);
        return $statement->execute($filtered);
    }

    protected function buildDelete(string $table, string $idColumn, $idValue): bool
    {
        $statement = $this->pdo->prepare(sprintf('DELETE FROM `%s` WHERE `%s` = ?', $table, $idColumn));
        return $statement->execute([$idValue]);
    }

    protected function nextNumericId(string $table, string $idColumn, int $defaultStart = 1): int
    {
        $row = $this->fetchOne(
            sprintf('SELECT COALESCE(MAX(`%s`), ?) + 1 AS next_id FROM `%s`', $idColumn, $table),
            [$defaultStart - 1]
        );

        return (int) ($row['next_id'] ?? $defaultStart);
    }
}
