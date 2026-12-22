<?php

declare(strict_types=1);

namespace Bioz\Models;

final class Media extends Model
{
    protected $table = 'media';

    public function findByPath(string $path): ?array
    {
        return $this->db->one('SELECT * FROM media WHERE path = ?', [$path]);
    }
}
