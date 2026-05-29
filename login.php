<?php
/**
 * login.php — Halaman Masuk Aplikasi
 */

require_once __DIR__ . '/classes/Pengguna.php';

session_start();

// Jika sudah masuk, dialihkan ke dashboard utama
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $penggunaModel = new Pengguna();
        $user = $penggunaModel->login($username, $password);

        if ($user) {
            // Set session data
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['peran']    = $user['peran'];

            header('Location: index.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk — CampingRent</title>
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
    --radius:   12px;
    --shadow:   0 10px 30px rgba(0,0,0,0.5);
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    background: var(--bg);
    color: var(--text);
    font-family: 'Segoe UI', system-ui, sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    overflow: hidden;
  }

  /* DECORATIVE BACKGROUND BUBBLES */
  .bg-bubble {
    position: absolute;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(111,207,111,0.06) 0%, transparent 70%);
    z-index: 1;
    pointer-events: none;
  }
  .bubble-1 { width: 400px; height: 400px; top: -10%; left: -10%; }
  .bubble-2 { width: 500px; height: 500px; bottom: -15%; right: -10%; }

  /* CONTAINER CARD */
  .login-card {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 3rem 2.5rem;
    width: 100%;
    max-width: 420px;
    box-shadow: var(--shadow);
    z-index: 10;
    text-align: center;
    transition: transform 0.3s ease;
  }
  
  .logo-area {
    font-size: 3rem;
    margin-bottom: 0.5rem;
  }

  h1 {
    font-size: 1.8rem;
    color: var(--accent2);
    font-weight: 800;
    margin-bottom: 0.25rem;
    letter-spacing: -0.5px;
  }

  .subtitle {
    color: var(--muted);
    font-size: 0.88rem;
    margin-bottom: 2rem;
  }

  /* FORM STYLING */
  .form-group {
    text-align: left;
    margin-bottom: 1.25rem;
  }

  label {
    display: block;
    font-size: 0.8rem;
    color: var(--muted);
    margin-bottom: 0.4rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
  }

  input {
    width: 100%;
    background: var(--bg3);
    border: 1px solid var(--border);
    border-radius: 8px;
    padding: 0.75rem 1rem;
    color: var(--text);
    font-size: 0.95rem;
    outline: none;
    transition: border-color 0.25s ease, box-shadow 0.25s ease;
  }

  input:focus {
    border-color: var(--accent);
    box-shadow: 0 0 10px rgba(111,207,111,0.15);
  }

  /* BUTTON STYLING */
  .btn-submit {
    width: 100%;
    background: var(--accent);
    color: #0f1710;
    border: none;
    border-radius: 8px;
    padding: 0.75rem;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    margin-top: 1rem;
    transition: background-color 0.2s ease, transform 0.1s ease;
  }

  .btn-submit:hover {
    background-color: var(--accent2);
    transform: translateY(-1px);
  }

  .btn-submit:active {
    transform: translateY(0);
  }

  /* ERROR ALERT */
  .alert-error {
    background: rgba(231,111,81,0.15);
    border: 1px solid rgba(231,111,81,0.4);
    color: var(--red);
    padding: 0.8rem 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    font-size: 0.88rem;
    text-align: left;
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }

  .alert-error::before {
    content: "⚠️";
  }
</style>
</head>
<body>

<div class="bg-bubble bubble-1"></div>
<div class="bg-bubble bubble-2"></div>

<div class="login-card">
  <div class="logo-area">🏕️</div>
  <h1>CampingRent</h1>
  <p class="subtitle">Silakan masuk untuk mengelola sistem rental</p>

  <?php if ($error): ?>
    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" action="login.php">
    <div class="form-group">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" required autocomplete="username" placeholder="Masukkan username" autofocus>
    </div>
    
    <div class="form-group" style="margin-bottom: 1.5rem;">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
    </div>

    <button type="submit" class="btn-submit">Masuk Ke Sistem</button>
  </form>
</div>

</body>
</html>
