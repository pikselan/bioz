<?php

declare(strict_types=1);

namespace Bioz\Models;

use Bioz\Core\Database;

/** Table gateway base class. Tenant-owned lookups must use findForWorkspace(). */
abstract class Model
{
    /** @var Database */
    protected $db;

    /** @var string */
    protected $table;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT * FROM `' . $this->table . '` WHERE id = ?', [$id]);
    }

    public function findForWorkspace(int $id, int $workspaceId): ?array
    {
        return $this->db->one('SELECT * FROM `' . $this->table . '` WHERE id = ? AND workspace_id = ?', [$id, $workspaceId]);
    }

    public function create(array $data): int
    {
        return $this->db->insert($this->table, $data);
    }

    public function updateById(int $id, array $data): int
    {
        return $this->db->update($this->table, $data, 'id = ?', [$id]);
    }

    public function deleteById(int $id): int
    {
        return $this->db->delete($this->table, 'id = ?', [$id]);
    }
}
