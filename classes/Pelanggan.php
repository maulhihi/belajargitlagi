<?php
/**
 * Class Pelanggan
 * Model untuk mengelola data pelanggan
 */

require_once __DIR__ . '/BaseModel.php';

class Pelanggan extends BaseModel
{
    protected string $table = 'pelanggan';

    /**
     * Tambah pelanggan baru
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO pelanggan (nama, telepon, email, alamat, nik) VALUES (?, ?, ?, ?, ?)";
        $this->db->execute($sql, [
            $data['nama'],
            $data['telepon'],
            $data['email'] ?? null,
            $data['alamat'] ?? null,
            $data['nik'] ?? null
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Update data pelanggan
     */
    public function update(int $id, array $data): int
    {
        $sql = "UPDATE pelanggan SET nama = ?, telepon = ?, email = ?, alamat = ?, nik = ? WHERE id = ?";
        return $this->db->execute($sql, [
            $data['nama'],
            $data['telepon'],
            $data['email'] ?? null,
            $data['alamat'] ?? null,
            $data['nik'] ?? null,
            $id
        ]);
    }

    /**
     * Cek apakah pelanggan memiliki transaksi peminjaman aktif atau terlambat
     */
    public function punyaPeminjamanAktif(int $id): bool
    {
        $sql = "SELECT COUNT(*) as total FROM peminjaman WHERE pelanggan_id = ? AND status IN ('aktif', 'terlambat')";
        $row = $this->db->fetchOne($sql, [$id]);
        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * Cari pelanggan berdasarkan nama, telepon, email, atau NIK
     */
    public function cari(string $keyword): array
    {
        $sql = "SELECT * FROM pelanggan 
                WHERE nama LIKE ? OR telepon LIKE ? OR email LIKE ? OR NIK LIKE ? 
                ORDER BY nama";
        $search = "%{$keyword}%";
        return $this->db->fetchAll($sql, [$search, $search, $search, $search]);
    }
}
