<?php
/**
 * index.php — Dashboard Utama
 * Sistem Peminjaman Alat Camping
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/classes/Peminjaman.php';
require_once __DIR__ . '/classes/AlatCamping.php';
require_once __DIR__ . '/classes/Pelanggan.php';

$peminjamanModel = new Peminjaman();
$alatModel       = new AlatCamping();
$pelangganModel  = new Pelanggan();

// Cek & tandai peminjaman yang sudah terlambat
$peminjamanModel->tandaiTerlambat();

$statistik      = $peminjamanModel->getStatistik();
$rekapStok      = $alatModel->rekapStok();
$peminjamanAktif= $peminjamanModel->getAllWithPelanggan('aktif');
$terlambat      = $peminjamanModel->getAllWithPelanggan('terlambat');
$totalAlat      = $alatModel->count();
$totalPelanggan = $pelangganModel->count();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🏕️ CampingRent — Sistem Peminjaman Alat Camping</title>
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
  main { max-width: 1200px; margin: 0 auto; padding: 2rem; }
  h1 { font-size: 1.8rem; font-weight: 700; color: var(--accent2); margin-bottom: 0.3rem; }
  .subtitle { color: var(--muted); font-size: 0.95rem; margin-bottom: 2rem; }

  /* CARDS */
  .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
  .stat-card {
    background: var(--bg2); border: 1px solid var(--border); border-radius: var(--radius);
    padding: 1.5rem; text-align: center; transition: transform .2s, box-shadow .2s;
  }
  .stat-card:hover { transform: translateY(-3px); box-shadow: var(--shadow); }
  .stat-card .icon { font-size: 2rem; margin-bottom: 0.5rem; }
  .stat-card .value { font-size: 2rem; font-weight: 800; color: var(--accent); }
  .stat-card .label { font-size: 0.8rem; color: var(--muted); margin-top: 0.3rem; }
  .stat-card.orange .value { color: var(--orange); }
  .stat-card.red    .value { color: var(--red); }

  /* TABLE */
  .card { background: var(--bg2); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; margin-bottom: 2rem; }
  .card-header { padding: 1rem 1.5rem; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
  .card-header h2 { font-size: 1rem; font-weight: 700; }
  table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
  th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid var(--border); }
  th { background: var(--bg3); color: var(--muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; }
  tr:last-child td { border-bottom: none; }
  tr:hover td { background: rgba(111,207,111,0.04); }

  /* BADGES */
  .badge { display: inline-block; padding: 0.2em 0.7em; border-radius: 20px; font-size: 0.75rem; font-weight: 600; }
  .badge.aktif    { background: rgba(111,207,111,0.15); color: var(--accent); }
  .badge.selesai  { background: rgba(100,100,200,0.2);  color: #a0a0f0; }
  .badge.terlambat{ background: rgba(231,111,81,0.2);   color: var(--red); }
  .badge.dibatalkan{background: rgba(150,150,150,0.2);  color: #999; }

  /* BUTTONS */
  .btn { display: inline-block; padding: 0.45rem 1rem; border-radius: 6px; text-decoration: none; font-size: 0.82rem; font-weight: 600; border: none; cursor: pointer; transition: opacity .2s, transform .1s; }
  .btn:hover { opacity: 0.85; transform: translateY(-1px); }
  .btn-primary { background: var(--accent); color: #0f1710; }
  .btn-orange  { background: var(--orange); color: #1a0a00; }
  .btn-red     { background: var(--red);    color: #1a0a00; }
  .btn-ghost   { background: transparent; border: 1px solid var(--border); color: var(--text); }

  .actions { display: flex; gap: 0.5rem; flex-wrap: wrap; }
  .empty { text-align: center; color: var(--muted); padding: 2rem; font-style: italic; }
</style>
</head>
<body>

<nav>
  <div class="logo">🏕️ CampingRent</div>
  <a href="index.php" class="active">Dashboard</a>
  <?php if ($_SESSION['peran'] === 'admin'): ?>
    <a href="alat.php">Alat Camping</a>
    <a href="pelanggan.php">Pelanggan</a>
  <?php endif; ?>
  <a href="peminjaman.php">Peminjaman</a>
  
  <div style="margin-left: auto; display: flex; align-items: center; gap: 1.5rem;">
    <span style="font-size: 0.85rem; color: var(--muted);">Halo, <strong style="color: var(--accent2);"><?= htmlspecialchars($_SESSION['nama']) ?></strong> (<?= ucfirst($_SESSION['peran']) ?>)</span>
    <a href="peminjaman_baru.php" class="btn btn-primary" style="padding: 0.4rem 0.9rem; font-size: 0.82rem; background: var(--accent); color: #0f1710;">+ Peminjaman Baru</a>
    <a href="logout.php" class="btn btn-ghost" style="border-color: var(--red); color: var(--red); padding: 0.35rem 0.8rem; font-size: 0.8rem;">Keluar</a>
  </div>
</nav>

<main>
  <h1>Dashboard</h1>
  <p class="subtitle">Selamat datang di Sistem Peminjaman Alat Camping — <?= date('l, d F Y') ?></p>

  <!-- Statistik -->
  <div class="stat-grid">
    <div class="stat-card">
      <div class="icon">📋</div>
      <div class="value"><?= $statistik['aktif'] ?></div>
      <div class="label">Peminjaman Aktif</div>
    </div>
    <div class="stat-card red">
      <div class="icon">⚠️</div>
      <div class="value"><?= $statistik['terlambat'] ?></div>
      <div class="label">Terlambat Kembali</div>
    </div>
    <div class="stat-card">
      <div class="icon">✅</div>
      <div class="value"><?= $statistik['selesai'] ?></div>
      <div class="label">Selesai</div>
    </div>
    <div class="stat-card orange">
      <div class="icon">💰</div>
      <div class="value" style="font-size:1.3rem;"><?= BaseModel::formatRupiah($statistik['pendapatan']) ?></div>
      <div class="label">Total Pendapatan</div>
    </div>
    <div class="stat-card">
      <div class="icon">⛺</div>
      <div class="value"><?= $totalAlat ?></div>
      <div class="label">Jenis Alat</div>
    </div>
    <div class="stat-card">
      <div class="icon">👥</div>
      <div class="value"><?= $totalPelanggan ?></div>
      <div class="label">Pelanggan Terdaftar</div>
    </div>
  </div>

  <!-- Rekap Stok per Kategori -->
  <div class="card">
    <div class="card-header">
      <h2>📦 Rekap Stok Alat</h2>
      <a href="alat.php" class="btn btn-ghost">Lihat Semua</a>
    </div>
    <table>
      <thead><tr><th>Kategori</th><th>Jenis</th><th>Total Stok</th><th>Tersedia</th><th>Sedang Dipinjam</th></tr></thead>
      <tbody>
        <?php foreach ($rekapStok as $r): ?>
        <tr>
          <td><?= AlatCamping::$kategoriLabel[$r['kategori']] ?? $r['kategori'] ?></td>
          <td><?= $r['jenis'] ?> jenis</td>
          <td><?= $r['total'] ?></td>
          <td><strong style="color:var(--accent)"><?= $r['tersedia'] ?></strong></td>
          <td><?= $r['dipinjam'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Peminjaman Terlambat -->
  <?php if (count($terlambat) > 0): ?>
  <div class="card">
    <div class="card-header">
      <h2 style="color:var(--red)">⚠️ Peminjaman Terlambat</h2>
    </div>
    <table>
      <thead><tr><th>Kode</th><th>Pelanggan</th><th>Telepon</th><th>Batas Kembali</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($terlambat as $p): ?>
        <tr>
          <td><strong><?= htmlspecialchars($p['kode_pinjam']) ?></strong></td>
          <td><?= htmlspecialchars($p['pelanggan_nama']) ?></td>
          <td><?= htmlspecialchars($p['telepon']) ?></td>
          <td style="color:var(--red)"><?= date('d/m/Y', strtotime($p['tanggal_kembali'])) ?></td>
          <td><a href="pengembalian.php?id=<?= $p['id'] ?>" class="btn btn-red">Proses Kembali</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <!-- Peminjaman Aktif -->
  <div class="card">
    <div class="card-header">
      <h2>📋 Peminjaman Aktif</h2>
      <a href="peminjaman.php" class="btn btn-ghost">Lihat Semua</a>
    </div>
    <table>
      <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tgl Pinjam</th><th>Batas Kembali</th><th>Total</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($peminjamanAktif)): ?>
          <tr><td colspan="6" class="empty">Tidak ada peminjaman aktif saat ini.</td></tr>
        <?php else: ?>
          <?php foreach ($peminjamanAktif as $p): ?>
          <tr>
            <td><strong><?= htmlspecialchars($p['kode_pinjam']) ?></strong></td>
            <td><?= htmlspecialchars($p['pelanggan_nama']) ?></td>
            <td><?= date('d/m/Y', strtotime($p['tanggal_pinjam'])) ?></td>
            <td><?= date('d/m/Y', strtotime($p['tanggal_kembali'])) ?></td>
            <td><?= BaseModel::formatRupiah($p['total_harga']) ?></td>
            <td class="actions">
              <a href="detail_peminjaman.php?id=<?= $p['id'] ?>" class="btn btn-ghost">Detail</a>
              <a href="pengembalian.php?id=<?= $p['id'] ?>" class="btn btn-primary">Kembalikan</a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</main>
</body>
</html>
