<?php
/**
 * Class AlatCamping
 * Model untuk mengelola data alat-alat camping
 */

require_once __DIR__ . '/BaseModel.php';

class AlatCamping extends BaseModel
{
    protected string $table = 'alat_camping';

    /** Label kategori */
    public static array $kategoriLabel = [
        'tenda'         => '⛺ Tenda',
        'matras'        => '🛏️ Matras',
        'sleeping_bag'  => '🛌 Sleeping Bag',
        'sepatu_gunung' => '👟 Sepatu Gunung',
        'lainnya'       => '📦 Lainnya',
    ];

    /** Label kondisi */
    public static array $kondisiLabel = [
        'baik'          => 'Baik',
        'rusak_ringan'  => 'Rusak Ringan',
        'rusak_berat'   => 'Rusak Berat',
    ];

    /**
     * Tambah alat baru
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO alat_camping 
                    (nama, kategori, stok_total, stok_tersedia, harga_sewa, kondisi, deskripsi)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $this->db->execute($sql, [
            $data['nama'],
            $data['kategori'],
            (int)   $data['stok_total'],
            (int)   $data['stok_total'],   // stok_tersedia = stok_total saat dibuat
            (float) $data['harga_sewa'],
            $data['kondisi'] ?? 'baik',
            $data['deskripsi'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update data alat
     */
    public function update(int $id, array $data): int
    {
        $sql = "UPDATE alat_camping SET
                    nama = ?, kategori = ?, stok_total = ?,
                    harga_sewa = ?, kondisi = ?, deskripsi = ?
                WHERE id = ?";

        return $this->db->execute($sql, [
            $data['nama'],
            $data['kategori'],
            (int)   $data['stok_total'],
            (float) $data['harga_sewa'],
            $data['kondisi'],
            $data['deskripsi'] ?? null,
            $id,
        ]);
    }

    /**
     * Ambil semua alat yang tersedia untuk dipinjam
     */
    public function getTersedia(): array
    {
        $sql = "SELECT * FROM alat_camping 
                WHERE stok_tersedia > 0 AND kondisi != 'rusak_berat'
                ORDER BY kategori, nama";
        return $this->db->fetchAll($sql);
    }

    /**
     * Ambil alat berdasarkan kategori
     */
    public function getByKategori(string $kategori): array
    {
        $sql = "SELECT * FROM alat_camping WHERE kategori = ? ORDER BY nama";
        return $this->db->fetchAll($sql, [$kategori]);
    }

    /**
     * Kurangi stok tersedia saat dipinjam
     */
    public function kurangiStok(int $id, int $jumlah = 1): bool
    {
        $sql = "UPDATE alat_camping 
                SET stok_tersedia = stok_tersedia - ?
                WHERE id = ? AND stok_tersedia >= ?";
        return $this->db->execute($sql, [$jumlah, $id, $jumlah]) > 0;
    }

    /**
     * Tambah stok tersedia saat dikembalikan
     */
    public function tambahStok(int $id, int $jumlah = 1): bool
    {
        $sql = "UPDATE alat_camping 
                SET stok_tersedia = LEAST(stok_tersedia + ?, stok_total)
                WHERE id = ?";
        return $this->db->execute($sql, [$jumlah, $id]) > 0;
    }

    /**
     * Cek ketersediaan stok
     */
    public function cekStok(int $id, int $jumlah = 1): bool
    {
        $alat = $this->getById($id);
        if (!$alat) return false;
        return $alat['stok_tersedia'] >= $jumlah;
    }

    /**
     * Rekap stok per kategori
     */
    public function rekapStok(): array
    {
        $sql = "SELECT kategori,
                       COUNT(*) as jenis,
                       SUM(stok_total) as total,
                       SUM(stok_tersedia) as tersedia,
                       SUM(stok_total - stok_tersedia) as dipinjam
                FROM alat_camping
                GROUP BY kategori
                ORDER BY kategori";
        return $this->db->fetchAll($sql);
    }
}
