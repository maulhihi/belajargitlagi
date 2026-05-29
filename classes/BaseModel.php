<?php
/**
 * Abstract Class BaseModel
 * Kelas dasar untuk semua model, menyediakan operasi CRUD umum
 */

require_once __DIR__ . '/Database.php';

abstract class BaseModel
{
    protected Database $db;
    protected string $table;       // Nama tabel di database
    protected string $primaryKey = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /** Ambil semua data */
    public function getAll(string $orderBy = 'id', string $direction = 'ASC'): array
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $sql = "SELECT * FROM {$this->table} ORDER BY {$orderBy} {$direction}";
        return $this->db->fetchAll($sql);
    }

    /** Ambil satu data berdasarkan ID */
    public function getById(int $id): array|false
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /** Hapus data berdasarkan ID */
    public function delete(int $id): int
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->execute($sql, [$id]);
    }

    /** Hitung total data */
    public function count(): int
    {
        $row = $this->db->fetchOne("SELECT COUNT(*) as total FROM {$this->table}");
        return (int) ($row['total'] ?? 0);
    }

    /** Format rupiah */
    public static function formatRupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
