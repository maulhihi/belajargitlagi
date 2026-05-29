<?php
/**
 * Class Peminjaman
 * Model dan Logika Bisnis untuk mengelola transaksi peminjaman alat camping
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/AlatCamping.php';

class Peminjaman extends BaseModel
{
    protected string $table = 'peminjaman';

    /**
     * Menandai peminjaman yang melewati tanggal kembali dan berstatus aktif menjadi terlambat
     */
    public function tandaiTerlambat(): void
    {
        $today = date('Y-m-d');
        $sql = "UPDATE peminjaman SET status = 'terlambat' WHERE status = 'aktif' AND tanggal_kembali < ?";
        $this->db->execute($sql, [$today]);
    }

    /**
     * Mengambil statistik utama untuk dashboard
     */
    public function getStatistik(): array
    {
        $stats = [
            'aktif'      => 0,
            'terlambat'  => 0,
            'selesai'    => 0,
            'pendapatan' => 0.0
        ];

        // Hitung jumlah peminjaman per status
        $sqlStatus = "SELECT status, COUNT(*) as jumlah FROM peminjaman GROUP BY status";
        $rowsStatus = $this->db->fetchAll($sqlStatus);
        foreach ($rowsStatus as $row) {
            if (isset($stats[$row['status']])) {
                $stats[$row['status']] = (int) $row['jumlah'];
            }
        }

        // Pendapatan: total_harga + denda dari transaksi yang selesai
        $sqlPendapatan = "SELECT SUM(total_harga + denda) as total FROM peminjaman WHERE status = 'selesai'";
        $rowPendapatan = $this->db->fetchOne($sqlPendapatan);
        $stats['pendapatan'] = (float) ($rowPendapatan['total'] ?? 0.0);

        return $stats;
    }

    /**
     * Ambil semua peminjaman dengan informasi nama pelanggan dan nomor telepon
     */
    public function getAllWithPelanggan(string $status = ''): array
    {
        $sql = "SELECT p.*, c.nama as pelanggan_nama, c.telepon 
                FROM peminjaman p 
                JOIN pelanggan c ON p.pelanggan_id = c.id";
        
        $params = [];
        if ($status) {
            $sql .= " WHERE p.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY p.tanggal_pinjam DESC, p.id DESC";
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Ambil informasi lengkap transaksi peminjaman beserta list item yang dipinjam
     */
    public function getFullDetail(int $id): array|false
    {
        $sql = "SELECT p.*, c.nama as pelanggan_nama, c.telepon, c.email, c.alamat, c.nik 
                FROM peminjaman p 
                JOIN pelanggan c ON p.pelanggan_id = c.id 
                WHERE p.id = ?";
        $peminjaman = $this->db->fetchOne($sql, [$id]);
        if (!$peminjaman) {
            return false;
        }

        // Ambil detail item
        $sqlItems = "SELECT dp.*, a.nama, a.kategori 
                     FROM detail_peminjaman dp 
                     JOIN alat_camping a ON dp.alat_id = a.id 
                     WHERE dp.peminjaman_id = ?";
        $peminjaman['items'] = $this->db->fetchAll($sqlItems, [$id]);

        return $peminjaman;
    }

    /**
     * Membuat transaksi peminjaman baru
     */
    public function buat(int $pelangganId, array $items, string $tanggal_pinjam, string $tanggal_kembali, string $catatan = '', ?string $fotoJaminan = null): array
    {
        // 1. Hitung durasi sewa (minimal 1 hari)
        $tglPinjam = new DateTime($tanggal_pinjam);
        $tglKembali = new DateTime($tanggal_kembali);
        if ($tglKembali < $tglPinjam) {
            return ['success' => false, 'message' => 'Tanggal kembali tidak boleh sebelum tanggal pinjam.'];
        }
        $diff = $tglPinjam->diff($tglKembali);
        $durasi = $diff->days;
        if ($durasi <= 0) {
            $durasi = 1;
        }

        $alatModel = new AlatCamping();

        // 2. Validasi ketersediaan stok
        foreach ($items as $item) {
            $alat = $alatModel->getById($item['alat_id']);
            if (!$alat) {
                return ['success' => false, 'message' => 'Alat tidak ditemukan.'];
            }
            if ($alat['stok_tersedia'] < $item['jumlah']) {
                return ['success' => false, 'message' => "Stok alat '{$alat['nama']}' tidak cukup (Tersedia: {$alat['stok_tersedia']})."];
            }
        }

        try {
            $this->db->beginTransaction();

            // 3. Generate kode pinjam: CAMP-YYYYMMDD-XXXX
            $dateStr = date('Ymd');
            $randomHex = strtoupper(bin2hex(random_bytes(2)));
            $kodePinjam = "CAMP-{$dateStr}-{$randomHex}";

            $totalHarga = 0.0;
            $detailItems = [];

            foreach ($items as $item) {
                $alat = $alatModel->getById($item['alat_id']);
                $hargaPerHari = (float) $alat['harga_sewa'];
                $subtotal = $hargaPerHari * $item['jumlah'] * $durasi;
                $totalHarga += $subtotal;

                $detailItems[] = [
                    'alat_id'        => $item['alat_id'],
                    'jumlah'         => $item['jumlah'],
                    'harga_per_hari' => $hargaPerHari,
                    'subtotal'       => $subtotal
                ];
            }

            // Insert header transaksi peminjaman
            $sqlPeminjaman = "INSERT INTO peminjaman (kode_pinjam, pelanggan_id, tanggal_pinjam, tanggal_kembali, total_harga, denda, foto_jaminan, status, catatan)
                              VALUES (?, ?, ?, ?, ?, 0, ?, 'aktif', ?)";
            $this->db->execute($sqlPeminjaman, [
                $kodePinjam,
                $pelangganId,
                $tanggal_pinjam,
                $tanggal_kembali,
                $totalHarga,
                $fotoJaminan,
                $catatan
            ]);

            $peminjamanId = (int) $this->db->lastInsertId();

            // Insert detail item & kurangi stok
            $sqlDetail = "INSERT INTO detail_peminjaman (peminjaman_id, alat_id, jumlah, harga_per_hari, subtotal)
                          VALUES (?, ?, ?, ?, ?)";
            foreach ($detailItems as $dItem) {
                $this->db->execute($sqlDetail, [
                    $peminjamanId,
                    $dItem['alat_id'],
                    $dItem['jumlah'],
                    $dItem['harga_per_hari'],
                    $dItem['subtotal']
                ]);

                // Kurangi stok
                if (!$alatModel->kurangiStok($dItem['alat_id'], $dItem['jumlah'])) {
                    throw new Exception("Gagal mengurangi stok alat.");
                }
            }

            $this->db->commit();
            return [
                'success' => true,
                'kode'    => $kodePinjam,
                'total'   => $totalHarga
            ];

        } catch (Exception $e) {
            $this->db->rollback();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Memproses pengembalian alat camping
     */
    public function kembalikan(int $id): array
    {
        $peminjaman = $this->getFullDetail($id);
        if (!$peminjaman) {
            return ['success' => false, 'message' => 'Transaksi peminjaman tidak ditemukan.'];
        }

        if ($peminjaman['status'] === 'selesai') {
            return ['success' => false, 'message' => 'Alat camping sudah dikembalikan sebelumnya.'];
        }
        if ($peminjaman['status'] === 'dibatalkan') {
            return ['success' => false, 'message' => 'Transaksi peminjaman ini telah dibatalkan.'];
        }

        $today = new DateTime();
        $tglKembali = new DateTime($peminjaman['tanggal_kembali']);
        
        $denda = 0.0;
        // Hitung denda jika terlambat
        if ($today->format('Y-m-d') > $tglKembali->format('Y-m-d')) {
            $diff = $tglKembali->diff($today);
            $hariTelat = (int) $diff->days;
            if ($hariTelat > 0) {
                $denda = (float) ($hariTelat * DENDA_PER_HARI);
            }
        }

        $alatModel = new AlatCamping();

        try {
            $this->db->beginTransaction();

            // Update status & denda peminjaman
            $sql = "UPDATE peminjaman SET 
                        status = 'selesai', 
                        tanggal_kembali_aktual = ?, 
                        denda = ? 
                    WHERE id = ?";
            $this->db->execute($sql, [
                $today->format('Y-m-d'),
                $denda,
                $id
            ]);

            // Kembalikan stok alat camping ke kondisi semula
            foreach ($peminjaman['items'] as $item) {
                if (!$alatModel->tambahStok($item['alat_id'], $item['jumlah'])) {
                    throw new Exception("Gagal menambahkan kembali stok alat.");
                }
            }

            $this->db->commit();

            return [
                'success'     => true,
                'denda'       => $denda,
                'total_bayar' => (float)$peminjaman['total_harga'] + $denda
            ];

        } catch (Exception $e) {
            $this->db->rollback();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
