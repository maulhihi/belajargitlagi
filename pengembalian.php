<?php
/**
 * pengembalian.php — Proses Pengembalian Alat
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/classes/Peminjaman.php';
require_once __DIR__ . '/classes/AlatCamping.php';

$peminjamanModel = new Peminjaman();
$message = '';
$error   = '';

$id = (int)($_GET['id'] ?? 0);
$data = $id ? $peminjamanModel->getFullDetail($id) : null;

if (!$data) {
    die('<p style="color:red;padding:2rem">Peminjaman tidak ditemukan. <a href="index.php">Kembali</a></p>');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $peminjamanModel->kembalikan($id);
    if ($result['success']) {
        $denda   = $result['denda'];
        $total   = $result['total_bayar'];
        $message = "✅ Pengembalian berhasil! Total tagihan: <strong>" . BaseModel::formatRupiah($total) . "</strong>";
        if ($denda > 0) {
            $message .= " (termasuk denda keterlambatan: " . BaseModel::formatRupiah($denda) . ")";
        }
        $data = $peminjamanModel->getFullDetail($id); // refresh
    } else {
        $error = $result['message'];
    }
}

$today    = new DateTime();
$tglKembali = new DateTime($data['tanggal_kembali']);
$terlambat  = $today > $tglKembali && $data['status'] === 'aktif';
$hariTelat  = $terlambat ? (int)$tglKembali->diff($today)->days : 0;
$dendaEst   = $hariTelat * DENDA_PER_HARI;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pengembalian — CampingRent</title>
<style>
  :root{--bg:#0f1710;--bg2:#1a2b1c;--bg3:#243626;--accent:#6fcf6f;--accent2:#a8e6a8;--orange:#f4a261;--red:#e76f51;--text:#e8f5e8;--muted:#8aad8a;--border:#2e4a2e;--radius:10px}
  *{box-sizing:border-box;margin:0;padding:0}
  body{background:var(--bg);color:var(--text);font-family:'Segoe UI',system-ui,sans-serif;min-height:100vh}
  nav{background:var(--bg2);border-bottom:1px solid var(--border);padding:0 2rem;display:flex;align-items:center;gap:2rem;position:sticky;top:0;z-index:100}
  nav .logo{font-size:1.4rem;font-weight:800;color:var(--accent);padding:1rem 0}
  nav a{color:var(--muted);text-decoration:none;padding:1rem 0.5rem;font-size:.9rem;border-bottom:2px solid transparent}
  nav a:hover{color:var(--accent);border-bottom-color:var(--accent)}
  main{max-width:800px;margin:0 auto;padding:2rem}
  h1{font-size:1.8rem;font-weight:700;color:var(--accent2);margin-bottom:1.5rem}
  h2{font-size:1rem;font-weight:700;color:var(--accent);margin-bottom:1rem}
  .card{background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);padding:1.5rem;margin-bottom:1.5rem}
  .info-row{display:flex;justify-content:space-between;align-items:center;padding:.6rem 0;border-bottom:1px solid var(--border);font-size:.9rem}
  .info-row:last-child{border-bottom:none}
  .info-row .label{color:var(--muted)}
  .info-row .value{font-weight:600}
  table{width:100%;border-collapse:collapse;font-size:.88rem}
  th,td{padding:.7rem 1rem;text-align:left;border-bottom:1px solid var(--border)}
  th{background:var(--bg3);color:var(--muted);font-size:.75rem;text-transform:uppercase}
  .badge{display:inline-block;padding:.2em .7em;border-radius:20px;font-size:.75rem;font-weight:600}
  .badge.aktif{background:rgba(111,207,111,.15);color:var(--accent)}
  .badge.selesai{background:rgba(100,100,200,.2);color:#a0a0f0}
  .badge.terlambat{background:rgba(231,111,81,.2);color:var(--red)}
  .btn{display:inline-block;padding:.6rem 1.5rem;border-radius:6px;text-decoration:none;font-size:.9rem;font-weight:700;border:none;cursor:pointer;transition:opacity .2s}
  .btn:hover{opacity:.85}
  .btn-primary{background:var(--accent);color:#0f1710}
  .btn-ghost{background:transparent;border:1px solid var(--border);color:var(--text)}
  .alert{padding:.9rem 1.2rem;border-radius:8px;margin-bottom:1.5rem;font-size:.9rem}
  .alert.success{background:rgba(111,207,111,.15);border:1px solid rgba(111,207,111,.4);color:var(--accent2)}
  .alert.error{background:rgba(231,111,81,.15);border:1px solid rgba(231,111,81,.4);color:var(--red)}
  .denda-box{background:rgba(231,111,81,.1);border:1px solid rgba(231,111,81,.4);border-radius:8px;padding:1rem;margin-bottom:1rem}
  .total-box{background:rgba(111,207,111,.08);border:1px solid rgba(111,207,111,.3);border-radius:8px;padding:1rem;text-align:right}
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
  <a href="peminjaman.php">Peminjaman</a>
  
  <div style="margin-left: auto; display: flex; align-items: center; gap: 1.5rem;">
    <span style="font-size: 0.85rem; color: var(--muted);">Halo, <strong style="color: var(--accent2);"><?= htmlspecialchars($_SESSION['nama']) ?></strong> (<?= ucfirst($_SESSION['peran']) ?>)</span>
    <a href="peminjaman_baru.php" class="btn btn-primary" style="padding: 0.4rem 0.9rem; font-size: 0.82rem; background: var(--accent); color: #0f1710;">+ Peminjaman Baru</a>
    <a href="logout.php" class="btn btn-ghost" style="border-color: var(--red); color: var(--red); padding: 0.35rem 0.8rem; font-size: 0.8rem;">Keluar</a>
  </div>
</nav>

<main>
  <h1>🔄 Proses Pengembalian</h1>

  <?php if ($message): ?><div class="alert success"><?= $message ?> — <a href="index.php" style="color:var(--accent)">Ke Dashboard</a></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <!-- Info Peminjaman -->
  <div class="card">
    <h2>📋 Informasi Peminjaman</h2>
    <div class="info-row"><span class="label">Kode Peminjaman</span><span class="value"><?= htmlspecialchars($data['kode_pinjam']) ?></span></div>
    <div class="info-row"><span class="label">Pelanggan</span><span class="value"><?= htmlspecialchars($data['pelanggan_nama']) ?> (<?= htmlspecialchars($data['telepon']) ?>)</span></div>
    <div class="info-row"><span class="label">Tanggal Pinjam</span><span class="value"><?= date('d F Y', strtotime($data['tanggal_pinjam'])) ?></span></div>
    <div class="info-row">
      <span class="label">Batas Kembali</span>
      <span class="value" style="<?= $terlambat ? 'color:var(--red)' : '' ?>"><?= date('d F Y', strtotime($data['tanggal_kembali'])) ?></span>
    </div>
    <div class="info-row"><span class="label">Status</span><span class="badge <?= $data['status'] ?>"><?= strtoupper($data['status']) ?></span></div>
  </div>

  <!-- Detail Item -->
  <div class="card" style="padding:0">
    <div style="padding:1rem 1.5rem;border-bottom:1px solid var(--border)"><h2 style="margin:0">⛺ Alat yang Dipinjam</h2></div>
    <table>
      <thead><tr><th>Alat</th><th>Kategori</th><th>Jumlah</th><th>Harga/Hari</th><th>Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($data['items'] as $item): ?>
        <tr>
          <td><?= htmlspecialchars($item['nama']) ?></td>
          <td><?= AlatCamping::$kategoriLabel[$item['kategori']] ?? $item['kategori'] ?></td>
          <td><?= $item['jumlah'] ?></td>
          <td><?= BaseModel::formatRupiah($item['harga_per_hari']) ?></td>
          <td><?= BaseModel::formatRupiah($item['subtotal']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Kalkulasi -->
  <div class="card">
    <h2>💰 Tagihan</h2>

    <?php if ($terlambat && $data['status'] !== 'selesai'): ?>
    <div class="denda-box">
      <strong style="color:var(--red)">⚠️ Terlambat <?= $hariTelat ?> hari!</strong><br>
      <small>Denda keterlambatan: <?= BaseModel::formatRupiah(DENDA_PER_HARI) ?>/hari × <?= $hariTelat ?> hari = <strong><?= BaseModel::formatRupiah($dendaEst) ?></strong></small>
    </div>
    <?php endif; ?>

    <div class="total-box">
      <div style="color:var(--muted);font-size:.85rem">Biaya Sewa</div>
      <div style="font-size:1.1rem;font-weight:700"><?= BaseModel::formatRupiah($data['total_harga']) ?></div>
      <?php if ($data['denda'] > 0): ?>
        <div style="color:var(--muted);font-size:.85rem;margin-top:.5rem">Denda Keterlambatan</div>
        <div style="font-size:1.1rem;font-weight:700;color:var(--red)"><?= BaseModel::formatRupiah($data['denda']) ?></div>
        <hr style="border-color:var(--border);margin:.5rem 0">
        <div style="color:var(--muted);font-size:.85rem">Total Bayar</div>
        <div style="font-size:1.5rem;font-weight:800;color:var(--accent)"><?= BaseModel::formatRupiah((float)$data['total_harga'] + (float)$data['denda']) ?></div>
      <?php else: ?>
        <div style="font-size:1.5rem;font-weight:800;color:var(--accent);margin-top:.5rem"><?= BaseModel::formatRupiah($data['total_harga']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($data['status'] === 'aktif' || $data['status'] === 'terlambat'): ?>
  <form method="post" onsubmit="return confirm('Konfirmasi pengembalian alat?')">
    <button type="submit" class="btn btn-primary">✅ Konfirmasi Pengembalian</button>
    <a href="index.php" class="btn btn-ghost" style="margin-left:.5rem">Batal</a>
  </form>
  <?php else: ?>
    <div style="color:var(--muted);font-style:italic">Peminjaman ini sudah <?= $data['status'] ?>.</div>
    <a href="index.php" class="btn btn-ghost" style="margin-top:1rem">← Kembali</a>
  <?php endif; ?>

</main>
</body>
</html>
