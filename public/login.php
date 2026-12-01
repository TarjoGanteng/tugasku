<?php
/**
 * TugasKu - Halaman Login (login.php)
 * Autentikasi akun mahasiswa terhadap tabel users di database.
 */
require_once __DIR__ . '/layout.php';
require_once dirname(__DIR__) . '/src/Validator.php';

$serverError = '';
$serverUsername = '';

// Fallback submit non-AJAX (jika JavaScript tidak aktif)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serverUsername = Validator::sanitizeString($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($serverUsername === '' || $password === '') {
        $serverError = 'Username dan password wajib diisi.';
    } else {
        $user = Auth::attemptLogin(Db::getInstance(), $serverUsername, $password);
        if ($user) {
            header('Location: index.php');
            exit;
        }
        $serverError = 'Username atau password salah.';
    }
}

$isLoggedOut = Auth::isLoggedOut();
renderHead('Masuk', 'Masuk ke ruang kerja TugasKu - Aplikasi Web INF60285', false);
?>
<body class="login-page">
  <main class="login-card" role="main" aria-labelledby="login-heading">
    <div class="login-header">
      <div class="login-logo" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2.4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7 4H5a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2V6a2 2 0 00-2-2h-2M9 4h6a1 1 0 010 2H9a1 1 0 010-2z"/>
        </svg>
      </div>
      <h1 class="login-title" id="login-heading">Masuk ke TugasKu</h1>
      <p class="login-subtitle">Kelola tugas kuliah &amp; deadline lebih teratur</p>
    </div>

    <div id="login-alert" class="login-alert <?= $serverError ? 'show' : '' ?>" role="alert">
      <?= htmlspecialchars($serverError) ?>
    </div>

    <form id="login-form" method="POST" action="login.php" novalidate>
      <div class="form-field">
        <label class="form-label" for="field-username">Username</label>
        <input type="text" id="field-username" name="username" class="form-input"
               placeholder="Masukkan username" autocomplete="username" required
               value="<?= htmlspecialchars($serverUsername) ?>">
        <div class="form-error" id="err-username"></div>
      </div>

      <div class="form-field">
        <label class="form-label" for="field-password">Password</label>
        <div class="login-password-wrap">
          <input type="password" id="field-password" name="password" class="form-input"
                 placeholder="Masukkan password" autocomplete="current-password" required>
          <button type="button" id="btn-toggle-password" class="login-eye-btn"
                  aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">
            <svg id="eye-icon-show" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
          </button>
        </div>
        <div class="form-error" id="err-password"></div>
      </div>

      <button type="submit" id="btn-login-submit" class="btn btn-primary w-full" style="margin-top:8px;min-height:42px;justify-content:center">
        Masuk ke Dashboard
      </button>
    </form>

    <div style="text-align:center;margin-top:16px;font-size:var(--fs-sm);color:var(--c-text-sec)">
      Belum punya akun? <a href="register.php" style="font-weight:600;color:var(--c-primary)">Buat akun baru</a>
    </div>

    <div class="login-demo-box">
      <div>
        <div><strong>Akun Demo:</strong> <code>mahasiswa</code></div>
        <div>Password: <code>tugasku123</code></div>
      </div>
      <button type="button" id="btn-fill-demo" class="btn btn-secondary btn-sm">
        Isi Demo
      </button>
    </div>

    <div class="login-footer-link">
      <?php if (!$isLoggedOut): ?>
        <a href="index.php">Kembali ke Dashboard Utama →</a>
      <?php else: ?>
        <span>TugasKu • Aplikasi Web INF60285 • Kelompok 02</span>
      <?php endif; ?>
    </div>
  </main>

  <script type="module">
    import { api } from './assets/js/api.js';

    const form      = document.getElementById('login-form');
    const userInput = document.getElementById('field-username');
    const passInput = document.getElementById('field-password');
    const alertBox  = document.getElementById('login-alert');
    const submitBtn = document.getElementById('btn-login-submit');
    const toggleBtn = document.getElementById('btn-toggle-password');
    const demoBtn   = document.getElementById('btn-fill-demo');

    function showError(msg) {
      alertBox.textContent = msg;
      alertBox.classList.add('show');
    }

    function clearErrors() {
      alertBox.textContent = '';
      alertBox.classList.remove('show');
      document.getElementById('err-username').textContent = '';
      document.getElementById('err-password').textContent = '';
      userInput.removeAttribute('aria-invalid');
      passInput.removeAttribute('aria-invalid');
    }

    toggleBtn.addEventListener('click', () => {
      const isHidden = passInput.type === 'password';
      passInput.type = isHidden ? 'text' : 'password';
      toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
    });

    demoBtn.addEventListener('click', () => {
      clearErrors();
      userInput.value = 'mahasiswa';
      passInput.value = 'tugasku123';
      userInput.focus();
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearErrors();

      const username = userInput.value.trim();
      const password = passInput.value;

      let valid = true;
      if (!username) {
        document.getElementById('err-username').textContent = 'Username wajib diisi.';
        userInput.setAttribute('aria-invalid', 'true');
        valid = false;
      }
      if (!password) {
        document.getElementById('err-password').textContent = 'Password wajib diisi.';
        passInput.setAttribute('aria-invalid', 'true');
        valid = false;
      }
      if (!valid) return;

      submitBtn.disabled = true;
      submitBtn.textContent = 'Memproses…';

      try {
        await api.login(username, password);
        try {
          sessionStorage.removeItem('tugasku_cache_ringkasan');
          sessionStorage.removeItem('tugasku_cache_tugas');
          sessionStorage.removeItem('tugasku_cache_mk');
        } catch (e) {}
        window.location.href = 'index.php';
      } catch (err) {
        showError(err.message || 'Username atau password salah.');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Masuk ke Dashboard';
      }
    });
  </script>
</body>
</html>
