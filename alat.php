<?php
/**
 * alat.php — Manajemen Alat Camping
 */

session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if ($_SESSION['peran'] !== 'admin') {
    die('<p style="color:#e76f51;padding:2rem;background:#0f1710;font-family:sans-serif;height:100vh;margin:0;">Akses Ditolak. Menu ini hanya boleh diakses oleh Administrator. <a href="index.php" style="color:#6fcf6f">Kembali ke Dashboard</a></p>');
}

require_once __DIR__ . '/classes/AlatCamping.php';

$alatModel = new AlatCamping();
$message   = '';
$error     = '';

// Proses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah' || $action === 'edit') {
        $data = [
            'nama'       => trim($_POST['nama'] ?? ''),
            'kategori'   => $_POST['kategori'] ?? '',
            'stok_total' => (int)($_POST['stok_total'] ?? 1),
            'harga_sewa' => (float)($_POST['harga_sewa'] ?? 0),
            'kondisi'    => $_POST['kondisi'] ?? 'baik',
            'deskripsi'  => trim($_POST['deskripsi'] ?? ''),
        ];

        if (empty($data['nama']) || empty($data['kategori']) || $data['harga_sewa'] <= 0) {
            $error = 'Nama, kategori, dan harga sewa wajib diisi.';
        } else {
            if ($action === 'tambah') {
                $alatModel->create($data);
                $message = "✅ Alat '{$data['nama']}' berhasil ditambahkan.";
            } else {
                $id = (int)($_POST['id'] ?? 0);
                $alatModel->update($id, $data);
                $message = "✅ Alat berhasil diperbarui.";
            }
        }
    }

    if ($action === 'hapus') {
        $id   = (int)($_POST['id'] ?? 0);
        $alat = $alatModel->getById($id);
        if ($alat && $alat['stok_tersedia'] == $alat['stok_total']) {
            $alatModel->delete($id);
            $message = "✅ Alat berhasil dihapus.";
        } else {
            $error = "❌ Tidak dapat menghapus alat yang sedang dipinjam.";
        }
    }
}

$semua  = $alatModel->getAll('kategori');
$edit   = null;
if (isset($_GET['edit'])) {
    $edit = $alatModel->getById((int)$_GET['edit']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Alat Camping — CampingRent</title>
<style>
  :root { --bg:#0f1710;--bg2:#1a2b1c;--bg3:#243626;--accent:#6fcf6f;--accent2:#a8e6a8;--orange:#f4a261;--red:#e76f51;--text:#e8f5e8;--muted:#8aad8a;--border:#2e4a2e;--radius:10px; }
  *{box-sizing:border-box;margin:0;padding:0}
  body{background:var(--bg);color:var(--text);font-family:'Segoe UI',system-ui,sans-serif;min-height:100vh}
  nav{background:var(--bg2);border-bottom:1px solid var(--border);padding:0 2rem;display:flex;align-items:center;gap:2rem;position:sticky;top:0;z-index:100}
  nav .logo{font-size:1.4rem;font-weight:800;color:var(--accent);padding:1rem 0}
  nav a{color:var(--muted);text-decoration:none;padding:1rem 0.5rem;font-size:0.9rem;border-bottom:2px solid transparent;transition:color .2s}
  nav a:hover,nav a.active{color:var(--accent);border-bottom-color:var(--accent)}
  main{max-width:1200px;margin:0 auto;padding:2rem}
  h1{font-size:1.8rem;font-weight:700;color:var(--accent2);margin-bottom:1.5rem}
  .layout{display:grid;grid-template-columns:1fr 380px;gap:2rem;align-items:start}
  .card{background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:1.5rem}
  .card-header{padding:1rem 1.5rem;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center}
  .card-header h2{font-size:1rem;font-weight:700}
  table{width:100%;border-collapse:collapse;font-size:0.88rem}
  th,td{padding:.7rem 1rem;text-align:left;border-bottom:1px solid var(--border)}
  th{background:var(--bg3);color:var(--muted);font-size:.75rem;text-transform:uppercase;letter-spacing:.05em}
  tr:last-child td{border-bottom:none}
  tr:hover td{background:rgba(111,207,111,.04)}
  .badge{display:inline-block;padding:.2em .6em;border-radius:20px;font-size:.75rem;font-weight:600}
  .badge.baik{background:rgba(111,207,111,.15);color:var(--accent)}
  .badge.rusak_ringan{background:rgba(244,162,97,.2);color:var(--orange)}
  .badge.rusak_berat{background:rgba(231,111,81,.2);color:var(--red)}
  .form-group{margin-bottom:1rem}
  label{display:block;font-size:.82rem;color:var(--muted);margin-bottom:.4rem}
  input,select,textarea{width:100%;background:var(--bg3);border:1px solid var(--border);border-radius:6px;padding:.55rem .8rem;color:var(--text);font-size:.9rem;outline:none;transition:border-color .2s}
  input:focus,select:focus,textarea:focus{border-color:var(--accent)}
  textarea{resize:vertical;min-height:80px}
  .btn{display:inline-block;padding:.5rem 1.1rem;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;border:none;cursor:pointer;transition:opacity .2s,transform .1s}
  .btn:hover{opacity:.85;transform:translateY(-1px)}
  .btn-primary{background:var(--accent);color:#0f1710}
  .btn-red{background:var(--red);color:#fff}
  .btn-ghost{background:transparent;border:1px solid var(--border);color:var(--text)}
  .btn-orange{background:var(--orange);color:#1a0a00}
  .alert{padding:.9rem 1.2rem;border-radius:8px;margin-bottom:1.5rem;font-size:.9rem}
  .alert.success{background:rgba(111,207,111,.15);border:1px solid rgba(111,207,111,.4);color:var(--accent2)}
  .alert.error  {background:rgba(231,111,81,.15); border:1px solid rgba(231,111,81,.4); color:var(--red)}
  .actions{display:flex;gap:.4rem}
  .stok-bar{display:flex;align-items:center;gap:.5rem}
  .bar-bg{height:6px;background:var(--bg3);border-radius:3px;flex:1;overflow:hidden}
  .bar-fill{height:100%;background:var(--accent);border-radius:3px;transition:width .3s}
</style>
</head>
<body>
<nav>
  <div class="logo">🏕️ CampingRent</div>
  <a href="index.php">Dashboard</a>
  <?php if ($_SESSION['peran'] === 'admin'): ?>
    <a href="alat.php" class="active">Alat Camping</a>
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
  <h1>⛺ Manajemen Alat Camping</h1>

  <?php if ($message): ?><div class="alert success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="layout">
    <!-- Tabel Alat -->
    <div>
      <div class="card">
        <div class="card-header"><h2>Daftar Alat (<?= count($semua) ?>)</h2></div>
        <table>
          <thead><tr><th>#</th><th>Nama</th><th>Kategori</th><th>Harga/Hari</th><th>Stok</th><th>Kondisi</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php foreach ($semua as $a): ?>
            <?php $pct = $a['stok_total'] > 0 ? round($a['stok_tersedia']/$a['stok_total']*100) : 0; ?>
            <tr>
              <td><?= $a['id'] ?></td>
              <td><strong><?= htmlspecialchars($a['nama']) ?></strong><br><small style="color:var(--muted)"><?= htmlspecialchars($a['deskripsi'] ?? '') ?></small></td>
              <td><?= AlatCamping::$kategoriLabel[$a['kategori']] ?? $a['kategori'] ?></td>
              <td><?= BaseModel::formatRupiah($a['harga_sewa']) ?></td>
              <td>
                <div class="stok-bar">
                  <span style="font-size:.85rem"><?= $a['stok_tersedia'] ?>/<?= $a['stok_total'] ?></span>
                  <div class="bar-bg"><div class="bar-fill" style="width:<?= $pct ?>%"></div></div>
                </div>
              </td>
              <td><span class="badge <?= $a['kondisi'] ?>"><?= AlatCamping::$kondisiLabel[$a['kondisi']] ?></span></td>
              <td>
                <div class="actions">
                  <a href="alat.php?edit=<?= $a['id'] ?>" class="btn btn-ghost">Edit</a>
                  <form method="post" onsubmit="return confirm('Hapus alat ini?')">
                    <input type="hidden" name="action" value="hapus">
                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                    <button type="submit" class="btn btn-red">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Form Tambah/Edit -->
    <div>
      <div class="card">
        <div class="card-header"><h2><?= $edit ? '✏️ Edit Alat' : '➕ Tambah Alat Baru' ?></h2></div>
        <form method="post" style="padding:1.5rem">
          <input type="hidden" name="action" value="<?= $edit ? 'edit' : 'tambah' ?>">
          <?php if ($edit): ?><input type="hidden" name="id" value="<?= $edit['id'] ?>"><?php endif; ?>

          <div class="form-group">
            <label>Nama Alat *</label>
            <input type="text" name="nama" required value="<?= htmlspecialchars($edit['nama'] ?? '') ?>" placeholder="cth: Tenda Dome 2 Orang">
          </div>

          <div class="form-group">
            <label>Kategori *</label>
            <select name="kategori" required>
              <?php foreach (AlatCamping::$kategoriLabel as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= ($edit['kategori'] ?? '') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Stok Total *</label>
            <input type="number" name="stok_total" min="1" required value="<?= $edit['stok_total'] ?? 1 ?>">
          </div>

          <div class="form-group">
            <label>Harga Sewa / Hari (Rp) *</label>
            <input type="number" name="harga_sewa" min="1000" step="500" required value="<?= $edit['harga_sewa'] ?? '' ?>" placeholder="50000">
          </div>

          <div class="form-group">
            <label>Kondisi</label>
            <select name="kondisi">
              <?php foreach (AlatCamping::$kondisiLabel as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= ($edit['kondisi'] ?? 'baik') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="deskripsi" placeholder="Deskripsi singkat alat..."><?= htmlspecialchars($edit['deskripsi'] ?? '') ?></textarea>
          </div>

          <div style="display:flex;gap:.5rem">
            <button type="submit" class="btn btn-primary"><?= $edit ? 'Simpan Perubahan' : 'Tambah Alat' ?></button>
            <?php if ($edit): ?><a href="alat.php" class="btn btn-ghost">Batal</a><?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
</body>
</html>
