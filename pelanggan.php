<?php
/**
 * pelanggan.php — Manajemen Pelanggan
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['peran'] !== 'admin') {
    die('<p style="color:#e76f51;padding:2rem;background:#0f1710;font-family:sans-serif;height:100vh;margin:0;">Akses Ditolak. Menu ini hanya boleh diakses oleh Administrator. <a href="index.php" style="color:#6fcf6f">Kembali ke Dashboard</a></p>');
}

require_once __DIR__ . '/classes/Pelanggan.php';

$model   = new Pelanggan();
$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $data   = [
        'nama'    => trim($_POST['nama']    ?? ''),
        'telepon' => trim($_POST['telepon'] ?? ''),
        'email'   => trim($_POST['email']   ?? ''),
        'alamat'  => trim($_POST['alamat']  ?? ''),
        'nik'     => trim($_POST['nik']     ?? ''),
    ];
    if (empty($data['nama']) || empty($data['telepon'])) {
        $error = 'Nama dan telepon wajib diisi.';
    } elseif ($action === 'tambah') {
        $model->create($data);
        $message = "✅ Pelanggan '{$data['nama']}' berhasil ditambahkan.";
    } elseif ($action === 'edit') {
        $model->update((int)$_POST['id'], $data);
        $message = "✅ Data pelanggan berhasil diperbarui.";
    }
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        if ($model->punyaPeminjamanAktif($id)) {
            $error = "❌ Tidak dapat menghapus pelanggan yang memiliki peminjaman aktif.";
        } else {
            $model->delete($id);
            $message = "✅ Pelanggan berhasil dihapus.";
        }
    }
}

$keyword = trim($_GET['cari'] ?? '');
$semua   = $keyword ? $model->cari($keyword) : $model->getAll('nama');
$edit    = isset($_GET['edit']) ? $model->getById((int)$_GET['edit']) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pelanggan — CampingRent</title>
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
  h2{font-size:1.05rem;font-weight:700;color:var(--accent);margin-bottom:1rem}
  .layout{display:grid;grid-template-columns:1fr 360px;gap:2rem;align-items:start}
  .card{background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:1.5rem}
  .card-body{padding:1.5rem}
  table{width:100%;border-collapse:collapse;font-size:.88rem}
  th,td{padding:.7rem 1rem;text-align:left;border-bottom:1px solid var(--border)}
  th{background:var(--bg3);color:var(--muted);font-size:.75rem;text-transform:uppercase}
  tr:hover td{background:rgba(111,207,111,.03)}
  .form-group{margin-bottom:1rem}
  label{display:block;font-size:.82rem;color:var(--muted);margin-bottom:.4rem}
  input{width:100%;background:var(--bg3);border:1px solid var(--border);border-radius:6px;padding:.55rem .8rem;color:var(--text);font-size:.9rem;outline:none;transition:border-color .2s}
  input:focus{border-color:var(--accent)}
  .search-bar{display:flex;gap:.5rem;margin-bottom:1.5rem}
  .search-bar input{flex:1;padding:.6rem 1rem}
  .btn{display:inline-block;padding:.45rem 1rem;border-radius:6px;text-decoration:none;font-size:.83rem;font-weight:600;border:none;cursor:pointer;transition:opacity .2s}
  .btn:hover{opacity:.85}
  .btn-primary{background:var(--accent);color:#0f1710}
  .btn-red{background:var(--red);color:#fff}
  .btn-ghost{background:transparent;border:1px solid var(--border);color:var(--text)}
  .alert{padding:.9rem 1.2rem;border-radius:8px;margin-bottom:1.5rem;font-size:.9rem}
  .alert.success{background:rgba(111,207,111,.15);border:1px solid rgba(111,207,111,.4);color:var(--accent2)}
  .alert.error{background:rgba(231,111,81,.15);border:1px solid rgba(231,111,81,.4);color:var(--red)}
  .actions{display:flex;gap:.3rem}
</style>
</head>
<body>
<nav>
  <div class="logo">🏕️ CampingRent</div>
  <a href="index.php">Dashboard</a>
  <?php if ($_SESSION['peran'] === 'admin'): ?>
    <a href="alat.php">Alat Camping</a>
    <a href="pelanggan.php" class="active">Pelanggan</a>
  <?php endif; ?>
  <a href="peminjaman.php">Peminjaman</a>
  
  <div style="margin-left: auto; display: flex; align-items: center; gap: 1.5rem;">
    <span style="font-size: 0.85rem; color: var(--muted);">Halo, <strong style="color: var(--accent2);"><?= htmlspecialchars($_SESSION['nama']) ?></strong> (<?= ucfirst($_SESSION['peran']) ?>)</span>
    <a href="peminjaman_baru.php" class="btn btn-primary" style="padding: 0.4rem 0.9rem; font-size: 0.82rem; background: var(--accent); color: #0f1710;">+ Peminjaman Baru</a>
    <a href="logout.php" class="btn btn-ghost" style="border-color: var(--red); color: var(--red); padding: 0.35rem 0.8rem; font-size: 0.8rem;">Keluar</a>
  </div>
</nav>
<main>
  <h1>👥 Manajemen Pelanggan</h1>
  <?php if ($message): ?><div class="alert success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="layout">
    <div>
      <form method="get" class="search-bar">
        <input name="cari" placeholder="Cari nama, telepon, atau email..." value="<?= htmlspecialchars($keyword) ?>">
        <button type="submit" class="btn btn-primary">Cari</button>
        <?php if ($keyword): ?><a href="pelanggan.php" class="btn btn-ghost">Reset</a><?php endif; ?>
      </form>
      <div class="card">
        <table>
          <thead><tr><th>#</th><th>Nama</th><th>Telepon</th><th>Email</th><th>NIK</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if (empty($semua)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:2rem;font-style:italic">Tidak ada data.</td></tr>
          <?php else: ?>
            <?php foreach ($semua as $p): ?>
            <tr>
              <td><?= $p['id'] ?></td>
              <td><strong><?= htmlspecialchars($p['nama']) ?></strong><br><small style="color:var(--muted)"><?= htmlspecialchars($p['alamat'] ?? '') ?></small></td>
              <td><?= htmlspecialchars($p['telepon']) ?></td>
              <td><?= htmlspecialchars($p['email'] ?? '-') ?></td>
              <td><?= htmlspecialchars($p['nik'] ?? '-') ?></td>
              <td>
                <div class="actions">
                  <a href="pelanggan.php?edit=<?= $p['id'] ?>" class="btn btn-ghost">Edit</a>
                  <form method="post" onsubmit="return confirm('Hapus pelanggan ini?')" style="display:inline">
                    <input type="hidden" name="action" value="hapus">
                    <input type="hidden" name="id"     value="<?= $p['id'] ?>">
                    <button class="btn btn-red">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div>
      <div class="card">
        <div class="card-body">
          <h2><?= $edit ? '✏️ Edit Pelanggan' : '➕ Tambah Pelanggan' ?></h2>
          <form method="post">
            <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'tambah' ?>">
            <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>
            <div class="form-group"><label>Nama Lengkap *</label><input type="text" name="nama" required value="<?= htmlspecialchars($edit['nama'] ?? '') ?>"></div>
            <div class="form-group"><label>No. Telepon *</label><input type="text" name="telepon" required value="<?= htmlspecialchars($edit['telepon'] ?? '') ?>"></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($edit['email'] ?? '') ?>"></div>
            <div class="form-group"><label>NIK (KTP)</label><input type="text" name="nik" value="<?= htmlspecialchars($edit['nik'] ?? '') ?>"></div>
            <div class="form-group"><label>Alamat</label><input type="text" name="alamat" value="<?= htmlspecialchars($edit['alamat'] ?? '') ?>"></div>
            <div style="display:flex;gap:.5rem">
              <button type="submit" class="btn btn-primary"><?= $edit ? 'Simpan' : 'Tambah' ?></button>
              <?php if ($edit): ?><a href="pelanggan.php" class="btn btn-ghost">Batal</a><?php endif; ?>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</main>
</body>
</html>
