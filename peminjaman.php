<?php
/**
 * peminjaman.php — Daftar Semua Peminjaman
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/classes/Peminjaman.php';
require_once __DIR__ . '/classes/AlatCamping.php';

$model   = new Peminjaman();
$model->tandaiTerlambat();
$filter  = $_GET['status'] ?? '';
$semua   = $model->getAllWithPelanggan($filter);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Peminjaman — CampingRent</title>
<style>
  :root{--bg:#0f1710;--bg2:#1a2b1c;--bg3:#243626;--accent:#6fcf6f;--accent2:#a8e6a8;--orange:#f4a261;--red:#e76f51;--text:#e8f5e8;--muted:#8aad8a;--border:#2e4a2e;--radius:10px}
  *{box-sizing:border-box;margin:0;padding:0}
  body{background:var(--bg);color:var(--text);font-family:'Segoe UI',system-ui,sans-serif}
  nav{background:var(--bg2);border-bottom:1px solid var(--border);padding:0 2rem;display:flex;align-items:center;gap:2rem;position:sticky;top:0;z-index:100}
  nav .logo{font-size:1.4rem;font-weight:800;color:var(--accent);padding:1rem 0}
  nav a{color:var(--muted);text-decoration:none;padding:1rem .5rem;font-size:.9rem;border-bottom:2px solid transparent}
  nav a:hover,nav a.active{color:var(--accent);border-bottom-color:var(--accent)}
  main{max-width:1200px;margin:0 auto;padding:2rem}
  h1{font-size:1.8rem;font-weight:700;color:var(--accent2);margin-bottom:1.5rem}
  .filters{display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap}
  .filter-btn{padding:.4rem .9rem;border-radius:20px;text-decoration:none;font-size:.82rem;border:1px solid var(--border);color:var(--muted);transition:.2s}
  .filter-btn:hover,.filter-btn.active{background:var(--accent);color:#0f1710;border-color:var(--accent);font-weight:700}
  .card{background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
  table{width:100%;border-collapse:collapse;font-size:.88rem}
  th,td{padding:.75rem 1rem;text-align:left;border-bottom:1px solid var(--border)}
  th{background:var(--bg3);color:var(--muted);font-size:.75rem;text-transform:uppercase;letter-spacing:.05em}
  tr:hover td{background:rgba(111,207,111,.03)}
  .badge{display:inline-block;padding:.2em .7em;border-radius:20px;font-size:.75rem;font-weight:600}
  .badge.aktif{background:rgba(111,207,111,.15);color:var(--accent)}
  .badge.selesai{background:rgba(100,100,200,.2);color:#a0a0f0}
  .badge.terlambat{background:rgba(231,111,81,.2);color:var(--red)}
  .badge.dibatalkan{background:rgba(150,150,150,.2);color:#999}
  .btn{display:inline-block;padding:.35rem .8rem;border-radius:6px;text-decoration:none;font-size:.8rem;font-weight:600;border:none;cursor:pointer;transition:opacity .2s}
  .btn-ghost{background:transparent;border:1px solid var(--border);color:var(--text)}
  .btn-primary{background:var(--accent);color:#0f1710}
  .btn-red{background:var(--red);color:#fff}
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
  <h1>📋 Daftar Peminjaman</h1>
  <div class="filters">
    <a href="peminjaman.php" class="filter-btn <?= !$filter ? 'active' : '' ?>">Semua (<?= $model->count() ?>)</a>
    <a href="peminjaman.php?status=aktif"     class="filter-btn <?= $filter==='aktif' ? 'active' : '' ?>">Aktif</a>
    <a href="peminjaman.php?status=terlambat" class="filter-btn <?= $filter==='terlambat' ? 'active' : '' ?>" style="<?= $filter==='terlambat'?'':'color:var(--red)' ?>">Terlambat</a>
    <a href="peminjaman.php?status=selesai"   class="filter-btn <?= $filter==='selesai' ? 'active' : '' ?>">Selesai</a>
    <a href="peminjaman.php?status=dibatalkan"class="filter-btn <?= $filter==='dibatalkan' ? 'active' : '' ?>">Dibatalkan</a>
  </div>
  <div class="card">
    <table>
      <thead><tr><th>Kode</th><th>Pelanggan</th><th>Telepon</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($semua)): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:2rem;font-style:italic">Tidak ada data.</td></tr>
        <?php else: ?>
          <?php foreach ($semua as $p): ?>
          <tr>
            <td><strong><?= htmlspecialchars($p['kode_pinjam']) ?></strong></td>
            <td><?= htmlspecialchars($p['pelanggan_nama']) ?></td>
            <td><?= htmlspecialchars($p['telepon']) ?></td>
            <td><?= date('d/m/Y', strtotime($p['tanggal_pinjam'])) ?></td>
            <td><?= date('d/m/Y', strtotime($p['tanggal_kembali'])) ?></td>
            <td><?= BaseModel::formatRupiah($p['total_harga']) ?></td>
            <td><span class="badge <?= $p['status'] ?>"><?= strtoupper($p['status']) ?></span></td>
            <td style="display:flex;gap:.3rem">
              <a href="detail_peminjaman.php?id=<?= $p['id'] ?>" class="btn btn-ghost">Detail</a>
              <?php if (in_array($p['status'], ['aktif','terlambat'])): ?>
                <a href="pengembalian.php?id=<?= $p['id'] ?>" class="btn btn-primary">Kembalikan</a>
              <?php endif; ?>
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
