<?php
/**
 * detail_peminjaman.php — Detail Lengkap Transaksi Peminjaman
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/classes/Peminjaman.php';
require_once __DIR__ . '/classes/AlatCamping.php';

$peminjamanModel = new Peminjaman();
$id = (int)($_GET['id'] ?? 0);
$data = $id ? $peminjamanModel->getFullDetail($id) : null;

if (!$data) {
    die('<p style="color:#e76f51;padding:2rem;background:#0f1710;font-family:sans-serif;height:100vh;margin:0;">Peminjaman tidak ditemukan. <a href="index.php" style="color:#6fcf6f">Kembali ke Dashboard</a></p>');
}

// Menghitung status dan estimasi keterlambatan saat ini jika status masih aktif
$today      = new DateTime();
$tglKembali = new DateTime($data['tanggal_kembali']);
$terlambat  = $today > $tglKembali && $data['status'] === 'aktif';
$hariTelat  = $terlambat ? (int)$tglKembali->diff($today)->days : 0;
$dendaEst   = $hariTelat * DENDA_PER_HARI;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail Peminjaman <?= htmlspecialchars($data['kode_pinjam']) ?> — CampingRent</title>
<style>
  :root {
    --bg:       #0f1710;
    --bg2:      #1a2b1c;
    --bg3:      #243626;
    --accent:   #6fcf6f;
    --accent2:  #a8e6a8;
    --orange:   #f4a261;
    --red:      #e76f51;
    --text:     #e8f5e8;
    --muted:    #8aad8a;
    --border:   #2e4a2e;
    --radius:   10px;
    --shadow:   0 4px 20px rgba(0,0,0,0.4);
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: var(--bg); color: var(--text); font-family: 'Segoe UI', system-ui, sans-serif; min-height: 100vh; }

  /* NAV */
  nav {
    background: var(--bg2); border-bottom: 1px solid var(--border);
    padding: 0 2rem; display: flex; align-items: center; gap: 2rem;
    position: sticky; top: 0; z-index: 100; box-shadow: var(--shadow);
  }
  nav .logo { font-size: 1.4rem; font-weight: 800; color: var(--accent); padding: 1rem 0; letter-spacing: -0.5px; }
  nav a { color: var(--muted); text-decoration: none; padding: 1rem 0.5rem; font-size: 0.9rem; transition: color .2s; border-bottom: 2px solid transparent; }
  nav a:hover, nav a.active { color: var(--accent); border-bottom-color: var(--accent); }

  /* LAYOUT */
  main { max-width: 900px; margin: 0 auto; padding: 2rem; }
  .header-area { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
  h1 { font-size: 1.8rem; font-weight: 700; color: var(--accent2); }
  
  /* CARDS */
  .grid-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem; }
  @media (max-width: 768px) {
    .grid-layout { grid-template-columns: 1fr; }
  }
  .card { background: var(--bg2); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow); }
  .card-header { border-bottom: 1px solid var(--border); padding-bottom: 0.75rem; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; }
  .card-header h2 { font-size: 1.1rem; font-weight: 700; color: var(--accent); }
  
  .info-row { display: flex; justify-content: space-between; padding: 0.5rem 0; border-bottom: 1px dashed rgba(46,74,46,0.5); font-size: 0.9rem; }
  .info-row:last-child { border-bottom: none; }
  .info-row .label { color: var(--muted); }
  .info-row .value { font-weight: 600; text-align: right; }

  /* TABLE */
  .table-card { background: var(--bg2); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-bottom: 1.5rem; box-shadow: var(--shadow); }
  .table-card h2 { padding: 1rem 1.5rem; font-size: 1.1rem; font-weight: 700; border-bottom: 1px solid var(--border); color: var(--accent); }
  table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
  th, td { padding: 0.8rem 1.2rem; text-align: left; border-bottom: 1px solid var(--border); }
  th { background: var(--bg3); color: var(--muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: rgba(111,207,111,0.04); }

  /* BADGES */
  .badge { display: inline-block; padding: 0.25em 0.8em; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
  .badge.aktif     { background: rgba(111,207,111,0.15); color: var(--accent); border: 1px solid rgba(111,207,111,0.3); }
  .badge.selesai   { background: rgba(100,100,200,0.2);  color: #a0a0f0; border: 1px solid rgba(100,100,240,0.3); }
  .badge.terlambat { background: rgba(231,111,81,0.2);   color: var(--red); border: 1px solid rgba(231,111,81,0.3); }
  .badge.dibatalkan { background: rgba(150,150,150,0.2);  color: #999; border: 1px solid rgba(150,150,150,0.3); }

  /* BOXES */
  .denda-box { background: rgba(231,111,81,0.1); border: 1px solid rgba(231,111,81,0.4); border-radius: 8px; padding: 1rem; margin-bottom: 1rem; font-size: 0.9rem; }
  .total-box { background: rgba(111,207,111,0.06); border: 1px solid rgba(111,207,111,0.2); border-radius: 8px; padding: 1.2rem; text-align: right; }
  
  /* BUTTONS */
  .btn { display: inline-block; padding: 0.55rem 1.2rem; border-radius: 6px; text-decoration: none; font-size: 0.85rem; font-weight: 600; border: none; cursor: pointer; transition: opacity .2s, transform .1s; text-align: center; }
  .btn:hover { opacity: 0.85; transform: translateY(-1px); }
  .btn-primary { background: var(--accent); color: #0f1710; }
  .btn-ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
  .btn-red { background: var(--red); color: #fff; }
  
  .action-buttons { display: flex; gap: 0.75rem; margin-top: 1.5rem; }
</style>
</head>
<body>

<nav>
  <div class="logo">🏕️ CampingRent</div>
  <a href="index.php">Dashboard</a>
  <?php if ($_SESSION['peran'] === 'admin'): ?>
    <a href="alat.php">Alat Camping</a>
    <a href="pelanggan.php">Pelanggan</a>
  <?php endif; ?>
  <a href="peminjaman.php" class="active">Peminjaman</a>
  
  <div style="margin-left: auto; display: flex; align-items: center; gap: 1.5rem;">
    <span style="font-size: 0.85rem; color: var(--muted);">Halo, <strong style="color: var(--accent2);"><?= htmlspecialchars($_SESSION['nama']) ?></strong> (<?= ucfirst($_SESSION['peran']) ?>)</span>
    <a href="peminjaman_baru.php" class="btn btn-primary" style="padding: 0.4rem 0.9rem; font-size: 0.82rem; background: var(--accent); color: #0f1710;">+ Peminjaman Baru</a>
    <a href="logout.php" class="btn btn-ghost" style="border-color: var(--red); color: var(--red); padding: 0.35rem 0.8rem; font-size: 0.8rem;">Keluar</a>
  </div>
</nav>

<main>
  <div class="header-area">
    <h1>Detail Peminjaman</h1>
    <span class="badge <?= $data['status'] ?>"><?= $data['status'] ?></span>
  </div>

  <div class="grid-layout">
    <!-- INFO TRANSAKSI -->
    <div class="card">
      <div class="card-header">
        <h2>📋 Transaksi</h2>
      </div>
      <div class="info-row">
        <span class="label">Kode Booking</span>
        <span class="value" style="color:var(--accent); font-weight: 700;"><?= htmlspecialchars($data['kode_pinjam']) ?></span>
      </div>
      <div class="info-row">
        <span class="label">Tanggal Pinjam</span>
        <span class="value"><?= date('d F Y', strtotime($data['tanggal_pinjam'])) ?></span>
      </div>
      <div class="info-row">
        <span class="label">Batas Pengembalian</span>
        <span class="value" style="<?= $terlambat ? 'color:var(--red)' : '' ?>"><?= date('d F Y', strtotime($data['tanggal_kembali'])) ?></span>
      </div>
      <div class="info-row">
        <span class="label">Realisasi Pengembalian</span>
        <span class="value"><?= $data['tanggal_kembali_aktual'] ? date('d F Y', strtotime($data['tanggal_kembali_aktual'])) : '-' ?></span>
      </div>
      <?php if (!empty($data['catatan'])): ?>
      <div class="info-row" style="flex-direction: column; align-items: flex-start; gap: 0.2rem;">
        <span class="label">Catatan:</span>
        <span class="value" style="text-align: left; font-style: italic; color: var(--muted);"><?= htmlspecialchars($data['catatan']) ?></span>
      </div>
      <?php endif; ?>
    </div>

    <!-- INFO PELANGGAN -->
    <div class="card">
      <div class="card-header">
        <h2>👤 Pelanggan</h2>
      </div>
      <div class="info-row">
        <span class="label">Nama Lengkap</span>
        <span class="value" style="font-weight: 700;"><?= htmlspecialchars($data['pelanggan_nama']) ?></span>
      </div>
      <div class="info-row">
        <span class="label">No. Telepon</span>
        <span class="value"><?= htmlspecialchars($data['telepon']) ?></span>
      </div>
      <div class="info-row">
        <span class="label">Email</span>
        <span class="value"><?= htmlspecialchars($data['email'] ?: '-') ?></span>
      </div>
      <div class="info-row">
        <span class="label">NIK (KTP)</span>
        <span class="value"><?= htmlspecialchars($data['nik'] ?: '-') ?></span>
      </div>
      <div class="info-row" style="flex-direction: column; align-items: flex-start; gap: 0.2rem;">
        <span class="label">Alamat:</span>
        <span class="value" style="text-align: left; color: var(--muted);"><?= htmlspecialchars($data['alamat'] ?: '-') ?></span>
      </div>
    </div>
  </div>

  <!-- FOTO JAMINAN IDENTITAS -->
  <?php if (!empty($data['foto_jaminan'])): ?>
  <div class="card" style="margin-bottom: 1.5rem;">
    <div class="card-header">
      <h2>🪪 Foto Jaminan Identitas</h2>
    </div>
    <div style="display: flex; flex-direction: column; align-items: center; gap: 1rem; padding: 0.5rem 0;">
      <a href="uploads/<?= htmlspecialchars($data['foto_jaminan']) ?>" target="_blank" title="Klik untuk memperbesar gambar">
        <img src="uploads/<?= htmlspecialchars($data['foto_jaminan']) ?>" alt="Foto Jaminan" style="max-width: 100%; max-height: 250px; border-radius: 8px; border: 1px solid var(--border); box-shadow: var(--shadow); transition: transform 0.2s; cursor: zoom-in;" onmouseover="this.style.transform='scale(1.02)'" onmouseout="this.style.transform='scale(1)'">
      </a>
      <span style="font-size: 0.8rem; color: var(--muted); text-align: center;">Dokumen jaminan aktif (KTP / SIM / Passport). Klik gambar untuk membuka ukuran penuh di tab baru.</span>
    </div>
  </div>
  <?php endif; ?>

  <!-- TABLE ALAT YANG DIPINJAM -->
  <div class="table-card">
    <h2>⛺ Alat yang Dipinjam</h2>
    <table>
      <thead>
        <tr>
          <th>Alat Camping</th>
          <th>Kategori</th>
          <th>Jumlah</th>
          <th>Harga / Hari</th>
          <th>Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data['items'] as $item): ?>
        <tr>
          <td><strong><?= htmlspecialchars($item['nama']) ?></strong></td>
          <td><?= AlatCamping::$kategoriLabel[$item['kategori']] ?? $item['kategori'] ?></td>
          <td><?= $item['jumlah'] ?> unit</td>
          <td><?= BaseModel::formatRupiah($item['harga_per_hari']) ?></td>
          <td style="font-weight: 600; color: var(--accent2);"><?= BaseModel::formatRupiah($item['subtotal']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- BREAKDOWN BIAYA -->
  <div class="card">
    <div class="card-header">
      <h2>💰 Rincian Pembayaran</h2>
    </div>

    <?php if ($terlambat): ?>
    <div class="denda-box">
      <strong style="color:var(--red)">⚠️ Terlambat <?= $hariTelat ?> hari!</strong><br>
      <span style="font-size: 0.82rem; color: var(--muted);">
        Estimasi denda keterlambatan: <?= BaseModel::formatRupiah(DENDA_PER_HARI) ?>/hari × <?= $hariTelat ?> hari = 
        <strong style="color:var(--red)"><?= BaseModel::formatRupiah($dendaEst) ?></strong>
      </span>
    </div>
    <?php endif; ?>

    <div class="total-box">
      <div style="font-size:0.85rem; color:var(--muted); margin-bottom: 0.25rem;">Total Biaya Sewa</div>
      <div style="font-size:1.15rem; font-weight:700; margin-bottom: 0.75rem;"><?= BaseModel::formatRupiah($data['total_harga']) ?></div>
      
      <?php if ((float)$data['denda'] > 0): ?>
        <div style="font-size:0.85rem; color:var(--muted); margin-bottom: 0.25rem;">Denda Keterlambatan</div>
        <div style="font-size:1.15rem; font-weight:700; color:var(--red); margin-bottom: 0.75rem;"><?= BaseModel::formatRupiah($data['denda']) ?></div>
        <hr style="border: none; border-top: 1px solid var(--border); margin: 0.75rem 0;">
        <div style="font-size:0.85rem; color:var(--muted); margin-bottom: 0.25rem;">Total yang Dibayar</div>
        <div style="font-size:1.6rem; font-weight:800; color:var(--accent);"><?= BaseModel::formatRupiah((float)$data['total_harga'] + (float)$data['denda']) ?></div>
      <?php elseif ($terlambat): ?>
        <hr style="border: none; border-top: 1px solid var(--border); margin: 0.75rem 0;">
        <div style="font-size:0.85rem; color:var(--muted); margin-bottom: 0.25rem;">Estimasi Total Bayar (Termasuk Denda)</div>
        <div style="font-size:1.6rem; font-weight:800; color:var(--orange);"><?= BaseModel::formatRupiah((float)$data['total_harga'] + $dendaEst) ?></div>
      <?php else: ?>
        <hr style="border: none; border-top: 1px solid var(--border); margin: 0.75rem 0;">
        <div style="font-size:0.85rem; color:var(--muted); margin-bottom: 0.25rem;">Total Pembayaran</div>
        <div style="font-size:1.6rem; font-weight:800; color:var(--accent);"><?= BaseModel::formatRupiah($data['total_harga']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- NAVIGATION BUTTONS -->
  <div class="action-buttons">
    <a href="peminjaman.php" class="btn btn-ghost">← Kembali ke Daftar</a>
    <?php if (in_array($data['status'], ['aktif', 'terlambat'])): ?>
      <a href="pengembalian.php?id=<?= $data['id'] ?>" class="btn btn-primary" style="margin-left: auto;">Kembalikan Alat</a>
    <?php endif; ?>
  </div>

</main>
</body>
</html>
