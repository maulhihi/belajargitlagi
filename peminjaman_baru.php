<?php
/**
 * peminjaman_baru.php — Form Peminjaman Baru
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

$message = '';
$error   = '';
$result  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Daftarkan pelanggan baru jika dipilih
    $pelangganId = (int)($_POST['pelanggan_id'] ?? 0);

    if ($_POST['pelanggan_baru'] ?? false) {
        if (!empty($_POST['nama_baru'])) {
            $pelangganId = $pelangganModel->create([
                'nama'    => trim($_POST['nama_baru']),
                'telepon' => trim($_POST['telepon_baru']),
                'email'   => trim($_POST['email_baru'] ?? ''),
                'alamat'  => trim($_POST['alamat_baru'] ?? ''),
                'nik'     => trim($_POST['nik_baru'] ?? ''),
            ]);
        }
    }

    if ($pelangganId <= 0) {
        $error = 'Pilih atau daftarkan pelanggan terlebih dahulu.';
    } else {
        // Kumpulkan item
        $alatIds  = $_POST['alat_id']  ?? [];
        $jumlahArr= $_POST['jumlah']   ?? [];
        $items    = [];
        foreach ($alatIds as $i => $alatId) {
            if ($alatId && ($jumlahArr[$i] ?? 0) > 0) {
                $items[] = ['alat_id' => (int)$alatId, 'jumlah' => (int)$jumlahArr[$i]];
            }
        }

        if (empty($items)) {
            $error = 'Pilih minimal satu alat camping.';
        } else {
            $fotoJaminan = null;

            // Proses upload berkas foto jaminan
            if (isset($_FILES['foto_jaminan']) && $_FILES['foto_jaminan']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath   = $_FILES['foto_jaminan']['tmp_name'];
                $fileName      = $_FILES['foto_jaminan']['name'];
                $fileSize      = $_FILES['foto_jaminan']['size'];
                $fileNameCmps  = explode(".", $fileName);
                $fileExtension = strtolower(end($fileNameCmps));

                $allowedExtensions = ['jpg', 'jpeg', 'png'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    if ($fileSize <= 5 * 1024 * 1024) { // Max 5MB
                        // Generate nama berkas unik
                        $newFileName = 'jaminan_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $fileExtension;
                        $uploadFileDir = __DIR__ . '/uploads/';
                        $dest_path = $uploadFileDir . $newFileName;

                        if (move_uploaded_file($fileTmpPath, $dest_path)) {
                            $fotoJaminan = $newFileName;
                        } else {
                            $error = 'Gagal memindahkan file jaminan ke direktori uploads.';
                        }
                    } else {
                        $error = 'Ukuran file foto jaminan melebihi batas maksimal 5MB.';
                    }
                } else {
                    $error = 'Format file jaminan tidak didukung. Harap gunakan format JPG, JPEG, atau PNG.';
                }
            } else {
                $error = 'Foto jaminan identitas (KTP/SIM/Passport) wajib diunggah.';
            }

            if (empty($error)) {
                $result = $peminjamanModel->buat(
                    $pelangganId,
                    $items,
                    $_POST['tanggal_pinjam']  ?? date('Y-m-d'),
                    $_POST['tanggal_kembali'] ?? date('Y-m-d', strtotime('+1 day')),
                    $_POST['catatan'] ?? '',
                    $fotoJaminan
                );

                if ($result['success']) {
                    $message = "✅ Peminjaman berhasil! Kode: <strong>{$result['kode']}</strong> — Total: " . BaseModel::formatRupiah($result['total']);
                } else {
                    // Hapus berkas terunggah jika gagal input DB
                    if ($fotoJaminan) {
                        @unlink(__DIR__ . '/uploads/' . $fotoJaminan);
                    }
                    $error = "❌ " . $result['message'];
                }
            }
        }
    }
}

$pelangganList = $pelangganModel->getAll('nama');
$alatTersedia  = $alatModel->getTersedia();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Peminjaman Baru — CampingRent</title>
<style>
  :root{--bg:#0f1710;--bg2:#1a2b1c;--bg3:#243626;--accent:#6fcf6f;--accent2:#a8e6a8;--orange:#f4a261;--red:#e76f51;--text:#e8f5e8;--muted:#8aad8a;--border:#2e4a2e;--radius:10px}
  *{box-sizing:border-box;margin:0;padding:0}
  body{background:var(--bg);color:var(--text);font-family:'Segoe UI',system-ui,sans-serif;min-height:100vh}
  
  /* NAV */
  nav{background:var(--bg2);border-bottom:1px solid var(--border);padding:0 2rem;display:flex;align-items:center;gap:2rem;position:sticky;top:0;z-index:100}
  nav .logo{font-size:1.4rem;font-weight:800;color:var(--accent);padding:1rem 0}
  nav a{color:var(--muted);text-decoration:none;padding:1rem 0.5rem;font-size:0.9rem;border-bottom:2px solid transparent;transition:color .2s}
  nav a:hover,nav a.active{color:var(--accent);border-bottom-color:var(--accent)}
  
  /* MAIN */
  main{max-width:900px;margin:0 auto;padding:2rem}
  h1{font-size:1.8rem;font-weight:700;color:var(--accent2);margin-bottom:1.5rem}
  h2{font-size:1.1rem;font-weight:700;color:var(--accent);margin-bottom:1rem}
  .card{background:var(--bg2);border:1px solid var(--border);border-radius:var(--radius);padding:1.5rem;margin-bottom:1.5rem}
  .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
  @media(max-width:768px){
    .form-row{grid-template-columns:1fr}
  }
  .form-group{margin-bottom:1rem}
  label{display:block;font-size:.82rem;color:var(--muted);margin-bottom:.4rem}
  input,select,textarea{width:100%;background:var(--bg3);border:1px solid var(--border);border-radius:6px;padding:.55rem .8rem;color:var(--text);font-size:.9rem;outline:none;transition:border-color .2s}
  input:focus,select:focus,textarea:focus{border-color:var(--accent)}
  
  .btn{display:inline-block;padding:.55rem 1.2rem;border-radius:6px;text-decoration:none;font-size:.88rem;font-weight:600;border:none;cursor:pointer;transition:opacity .2s,transform .1s}
  .btn:hover{opacity:.85;transform:translateY(-1px)}
  .btn-primary{background:var(--accent);color:#0f1710}
  .btn-ghost{background:transparent;border:1px solid var(--border);color:var(--text)}
  .btn-orange{background:var(--orange);color:#1a0a00}
  .btn-red{background:transparent;border:1px solid var(--red);color:var(--red);padding:.3rem .7rem;font-size:.8rem}
  
  .alert{padding:.9rem 1.2rem;border-radius:8px;margin-bottom:1.5rem;font-size:.9rem}
  .alert.success{background:rgba(111,207,111,.15);border:1px solid rgba(111,207,111,.4);color:var(--accent2)}
  .alert.error{background:rgba(231,111,81,.15);border:1px solid rgba(231,111,81,.4);color:var(--red)}
  
  .item-row{display:grid;grid-template-columns:1fr 100px 40px;gap:.7rem;align-items:center;margin-bottom:.7rem;padding:.7rem;background:var(--bg3);border-radius:8px;border:1px solid var(--border)}
  .tab-group{display:flex;gap:.5rem;margin-bottom:1rem}
  .tab{padding:.5rem 1rem;border-radius:6px;cursor:pointer;font-size:.85rem;border:1px solid var(--border);background:transparent;color:var(--muted);transition:.2s}
  .tab.active{background:var(--accent);color:#0f1710;border-color:var(--accent);font-weight:700}
  .hidden{display:none}
  #total-preview{font-size:1.3rem;font-weight:800;color:var(--accent)}

  /* DROPDOWN LIVE SEARCH STYLING */
  .pelanggan-option-item {
    padding: 0.65rem 1rem;
    cursor: pointer;
    border-bottom: 1px solid var(--bg3);
    font-size: 0.9rem;
    transition: background 0.15s;
  }
  .pelanggan-option-item:hover {
    background: var(--bg3);
  }
  .pelanggan-option-item:last-child {
    border-bottom: none;
  }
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
  <h1>📋 Buat Peminjaman Baru</h1>

  <?php if ($message): ?><div class="alert success"><?= $message ?> — <a href="index.php" style="color:var(--accent)">Ke Dashboard</a></div><?php endif; ?>
  <?php if ($error):   ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <form method="post" id="formPinjam" enctype="multipart/form-data">

    <!-- PELANGGAN -->
    <div class="card">
      <h2>👤 Data Pelanggan</h2>
      <div class="tab-group">
        <button type="button" class="tab active" onclick="switchTab('existing')">Pelanggan Lama</button>
        <button type="button" class="tab" onclick="switchTab('baru')">Daftarkan Pelanggan Baru</button>
      </div>

      <div id="tab-existing" style="position: relative;">
        <div class="form-group">
          <label>Cari & Pilih Pelanggan *</label>
          <input type="text" id="pelanggan-search-input" placeholder="Ketik nama atau nomor telepon untuk mencari..." autocomplete="off">
          
          <select name="pelanggan_id" id="original-pelanggan-select" style="display: none;">
            <option value="">-- Pilih Pelanggan --</option>
            <?php foreach ($pelangganList as $p): ?>
              <option value="<?= $p['id'] ?>">
                <?= htmlspecialchars($p['nama']) ?> (<?= htmlspecialchars($p['telepon']) ?>)
              </option>
            <?php endforeach; ?>
          </select>

          <!-- Dropdown Container -->
          <div id="pelanggan-dropdown-list" style="position: absolute; top: 100%; left: 0; right: 0; background: var(--bg2); border: 1px solid var(--border); border-radius: 6px; max-height: 200px; overflow-y: auto; z-index: 1000; display: none; box-shadow: 0 4px 20px rgba(0,0,0,0.5); margin-top: 5px;">
            <?php foreach ($pelangganList as $p): ?>
              <div class="pelanggan-option-item" data-id="<?= $p['id'] ?>" data-search-text="<?= strtolower(htmlspecialchars($p['nama'] . ' ' . $p['telepon'])) ?>">
                <strong style="color: var(--accent2);"><?= htmlspecialchars($p['nama']) ?></strong> 
                <span style="color: var(--muted); font-size: 0.8rem; margin-left: 0.5rem;">(<?= htmlspecialchars($p['telepon']) ?>)</span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div id="tab-baru" class="hidden">
        <div class="form-row">
          <div class="form-group"><label>Nama Lengkap *</label><input type="text" name="nama_baru" placeholder="Nama pelanggan"></div>
          <div class="form-group"><label>No. Telepon *</label><input type="text" name="telepon_baru" placeholder="08xx..."></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Email</label><input type="email" name="email_baru" placeholder="email@example.com"></div>
          <div class="form-group"><label>NIK (KTP)</label><input type="text" name="nik_baru" placeholder="16 digit NIK"></div>
        </div>
        <div class="form-group"><label>Alamat</label><input type="text" name="alamat_baru" placeholder="Alamat lengkap"></div>
      </div>
    </div>

    <!-- TANGGAL & JAMINAN -->
    <div class="card">
      <h2>📅 Tanggal & Jaminan</h2>
      <div class="form-row">
        <div class="form-group">
          <label>Tanggal Pinjam</label>
          <input type="date" name="tanggal_pinjam" id="tglPinjam" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="form-group">
          <label>Tanggal Kembali</label>
          <input type="date" name="tanggal_kembali" id="tglKembali" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Catatan</label>
          <input type="text" name="catatan" placeholder="Catatan tambahan (opsional)">
        </div>
        <div class="form-group">
          <label>Foto Jaminan Identitas (KTP / SIM / Passport) *</label>
          <input type="file" name="foto_jaminan" accept="image/jpeg, image/png" required style="padding: 0.45rem 0.8rem; background: var(--bg3); border: 1px solid var(--border); border-radius: 6px; color: var(--text);">
          <small style="color: var(--muted); font-size: 0.75rem; margin-top: 0.2rem; display: block;">Format: JPG, JPEG, PNG (Maks 5MB)</small>
        </div>
      </div>
    </div>

    <!-- ALAT -->
    <div class="card">
      <h2>⛺ Pilih Alat Camping</h2>
      <div id="items-container">
        <div class="item-row">
          <select name="alat_id[]" onchange="hitungTotal()">
            <option value="">-- Pilih Alat --</option>
            <?php foreach ($alatTersedia as $a): ?>
              <option value="<?= $a['id'] ?>" data-harga="<?= $a['harga_sewa'] ?>" data-stok="<?= $a['stok_tersedia'] ?>">
                <?= htmlspecialchars(AlatCamping::$kategoriLabel[$a['kategori']] . ' — ' . $a['nama']) ?> 
                (Stok: <?= $a['stok_tersedia'] ?> | <?= BaseModel::formatRupiah($a['harga_sewa']) ?>/hari)
              </option>
            <?php endforeach; ?>
          </select>
          <input type="number" name="jumlah[]" min="1" value="1" onchange="hitungTotal()" placeholder="Jml">
          <span></span>
        </div>
      </div>

      <button type="button" class="btn btn-ghost" onclick="tambahItem()" style="margin-top:.5rem">+ Tambah Alat</button>

      <div style="margin-top:1.5rem;padding:1rem;background:var(--bg3);border-radius:8px;border:1px solid var(--border)">
        <div style="font-size:.85rem;color:var(--muted);margin-bottom:.3rem">Estimasi Total</div>
        <div id="total-preview">Rp 0</div>
        <div id="durasi-info" style="font-size:.8rem;color:var(--muted);margin-top:.2rem"></div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary" style="font-size:1rem;padding:.7rem 2rem">
      ✅ Proses Peminjaman
    </button>
    <a href="index.php" class="btn btn-ghost" style="margin-left:.5rem">Batal</a>
  </form>
</main>

<script>
const alatData = <?= json_encode(array_column($alatTersedia, null, 'id')) ?>;

// Searchable dropdown logic
document.addEventListener('DOMContentLoaded', () => {
  const searchInput = document.getElementById('pelanggan-search-input');
  const dropdownList = document.getElementById('pelanggan-dropdown-list');
  const originalSelect = document.getElementById('original-pelanggan-select');
  const optionItems = document.querySelectorAll('.pelanggan-option-item');

  if (searchInput && dropdownList) {
    // Tampilkan dropdown saat diklik/fokus
    searchInput.addEventListener('focus', () => {
      dropdownList.style.display = 'block';
    });

    // Sembunyikan dropdown jika mengklik area luar
    document.addEventListener('click', (e) => {
      if (!searchInput.contains(e.target) && !dropdownList.contains(e.target)) {
        dropdownList.style.display = 'none';
      }
    });

    // Cari dan filter secara live
    searchInput.addEventListener('input', () => {
      dropdownList.style.display = 'block';
      const term = searchInput.value.toLowerCase().trim();
      optionItems.forEach(item => {
        const text = item.getAttribute('data-search-text');
        if (text.includes(term)) {
          item.style.display = 'block';
        } else {
          item.style.display = 'none';
        }
      });
    });

    // Pilihan diklik
    optionItems.forEach(item => {
      item.addEventListener('click', () => {
        const id = item.getAttribute('data-id');
        const text = item.querySelector('strong').textContent;
        
        originalSelect.value = id;
        searchInput.value = text;
        dropdownList.style.display = 'none';
      });
    });
  }
});

function switchTab(tab) {
  document.getElementById('tab-existing').classList.toggle('hidden', tab !== 'existing');
  document.getElementById('tab-baru').classList.toggle('hidden', tab !== 'baru');
  document.querySelectorAll('.tab').forEach((t, i) => t.classList.toggle('active', (i === 0 && tab==='existing') || (i===1 && tab==='baru')));
  document.querySelector('[name="pelanggan_baru"]')?.remove();
  if (tab === 'baru') {
    const h = document.createElement('input'); h.type='hidden'; h.name='pelanggan_baru'; h.value='1';
    document.getElementById('tab-baru').appendChild(h);
  }
}

function tambahItem() {
  const c = document.getElementById('items-container');
  const tpl = c.querySelector('.item-row').cloneNode(true);
  tpl.querySelector('select').value = '';
  tpl.querySelector('input').value = 1;
  const x = document.createElement('button');
  x.type = 'button'; x.className = 'btn btn-red'; x.textContent = '✕';
  x.onclick = () => { tpl.remove(); hitungTotal(); };
  tpl.querySelector('span').appendChild(x);
  c.appendChild(tpl);
  tpl.querySelectorAll('select, input').forEach(el => el.addEventListener('change', hitungTotal));
}

function hitungTotal() {
  const p1 = document.getElementById('tglPinjam').value;
  const p2 = document.getElementById('tglKembali').value;
  let durasi = 1;
  if (p1 && p2) {
    const d = (new Date(p2) - new Date(p1)) / 86400000;
    durasi = d > 0 ? d : 1;
  }
  let total = 0;
  document.querySelectorAll('#items-container .item-row').forEach(row => {
    const sel = row.querySelector('select');
    const input = row.querySelector('input');
    
    // Validasi batas maksimal (max attribute) berdasarkan stok yang tersedia
    if (sel.value && alatData[sel.value]) {
      const maxStok = parseInt(alatData[sel.value].stok_tersedia) || 1;
      input.max = maxStok;
      if (parseInt(input.value) > maxStok) {
        input.value = maxStok;
      }
    } else {
      input.removeAttribute('max');
    }

    const jml = parseInt(input.value) || 0;
    if (sel.value && alatData[sel.value]) {
      total += parseFloat(alatData[sel.value].harga_sewa) * jml * durasi;
    }
  });
  document.getElementById('total-preview').textContent = 'Rp ' + total.toLocaleString('id-ID');
  document.getElementById('durasi-info').textContent = durasi + ' hari peminjaman';
}

document.getElementById('tglPinjam').addEventListener('change', hitungTotal);
document.getElementById('tglKembali').addEventListener('change', hitungTotal);
document.querySelector('[name="alat_id[]"]').addEventListener('change', hitungTotal);
</script>
</body>
</html>
