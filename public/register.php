<?php
/**
 * TugasKu - Halaman Buat Akun / Registrasi (register.php)
 * Mendaftarkan akun mahasiswa baru ke tabel users di database.
 */
require_once __DIR__ . '/layout.php';

$serverError  = '';
$fieldErrors  = [];
$oldInput     = ['nama' => '', 'nim' => '', 'username' => ''];

// Fallback submit non-AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldInput['nama']     = trim((string)($_POST['nama'] ?? ''));
    $oldInput['nim']      = trim((string)($_POST['nim'] ?? ''));
    $oldInput['username'] = trim((string)($_POST['username'] ?? ''));

    $result = Auth::register(Db::getInstance(), $_POST);
    if ($result['ok']) {
        header('Location: index.php');
        exit;
    }
    $fieldErrors = $result['errors'];
    $serverError = 'Periksa kembali data pendaftaran Anda.';
}

renderHead('Buat Akun', 'Daftar akun baru TugasKu - Aplikasi Web INF60285', false);
?>
<body class="login-page">
  <main class="login-card" role="main" aria-labelledby="register-heading">
    <div class="login-header">
      <div class="login-logo" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2.4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
        </svg>
      </div>
      <h1 class="login-title" id="register-heading">Buat Akun TugasKu</h1>
      <p class="login-subtitle">Daftar akun baru untuk mulai mengelola tugas kuliah</p>
    </div>

    <div id="register-alert" class="login-alert <?= $serverError ? 'show' : '' ?>" role="alert">
      <?= htmlspecialchars($serverError) ?>
    </div>

    <form id="register-form" method="POST" action="register.php" novalidate>
      <div class="form-field">
        <label class="form-label" for="field-nama">Nama Lengkap <span class="required">*</span></label>
        <input type="text" id="field-nama" name="nama" class="form-input"
               placeholder="Contoh: Angga Pratama" autocomplete="name" required
               <?= isset($fieldErrors['nama']) ? 'aria-invalid="true"' : '' ?>
               value="<?= htmlspecialchars($oldInput['nama']) ?>">
        <div class="form-error" id="err-nama"><?= htmlspecialchars($fieldErrors['nama'] ?? '') ?></div>
      </div>

      <div class="form-field">
        <label class="form-label" for="field-nim">NIM / Kelas <span class="optional">(opsional)</span></label>
        <input type="text" id="field-nim" name="nim" class="form-input"
               placeholder="Contoh: 235202410xx • Rombel K"
               <?= isset($fieldErrors['nim']) ? 'aria-invalid="true"' : '' ?>
               value="<?= htmlspecialchars($oldInput['nim']) ?>">
        <div class="form-error" id="err-nim"><?= htmlspecialchars($fieldErrors['nim'] ?? '') ?></div>
      </div>

      <div class="form-field">
        <label class="form-label" for="field-username">Username <span class="required">*</span></label>
        <input type="text" id="field-username" name="username" class="form-input"
               placeholder="Huruf kecil/angka, min. 3 karakter" autocomplete="username" required
               <?= isset($fieldErrors['username']) ? 'aria-invalid="true"' : '' ?>
               value="<?= htmlspecialchars($oldInput['username']) ?>">
        <div class="form-error" id="err-username"><?= htmlspecialchars($fieldErrors['username'] ?? '') ?></div>
      </div>

      <div class="form-field">
        <label class="form-label" for="field-password">Password <span class="required">*</span></label>
        <div class="login-password-wrap">
          <input type="password" id="field-password" name="password" class="form-input"
                 placeholder="Minimal 6 karakter" autocomplete="new-password" required
                 <?= isset($fieldErrors['password']) ? 'aria-invalid="true"' : '' ?>>
          <button type="button" class="login-eye-btn" data-toggle-for="field-password"
                  aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
          </button>
        </div>
        <div class="form-error" id="err-password"><?= htmlspecialchars($fieldErrors['password'] ?? '') ?></div>
      </div>

      <div class="form-field">
        <label class="form-label" for="field-password-confirm">Konfirmasi Password <span class="required">*</span></label>
        <div class="login-password-wrap">
          <input type="password" id="field-password-confirm" name="password_confirm" class="form-input"
                 placeholder="Ulangi password" autocomplete="new-password" required
                 <?= isset($fieldErrors['password_confirm']) ? 'aria-invalid="true"' : '' ?>>
          <button type="button" class="login-eye-btn" data-toggle-for="field-password-confirm"
                  aria-label="Tampilkan atau sembunyikan konfirmasi password" aria-pressed="false">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
          </button>
        </div>
        <div class="form-error" id="err-password_confirm"><?= htmlspecialchars($fieldErrors['password_confirm'] ?? '') ?></div>
      </div>

      <button type="submit" id="btn-register-submit" class="btn btn-primary w-full" style="margin-top:8px;min-height:42px;justify-content:center">
        Buat Akun &amp; Masuk
      </button>
    </form>

    <div style="text-align:center;margin-top:16px;font-size:var(--fs-sm);color:var(--c-text-sec)">
      Sudah punya akun? <a href="login.php" style="font-weight:600;color:var(--c-primary)">Masuk di sini</a>
    </div>

    <div class="login-footer-link">
      <span>TugasKu • Aplikasi Web INF60285 • Kelompok 02</span>
    </div>
  </main>

  <script type="module">
    import { api } from './assets/js/api.js';

    const form        = document.getElementById('register-form');
    const namaInput   = document.getElementById('field-nama');
    const nimInput    = document.getElementById('field-nim');
    const userInput   = document.getElementById('field-username');
    const passInput   = document.getElementById('field-password');
    const confirmInput= document.getElementById('field-password-confirm');
    const alertBox    = document.getElementById('register-alert');
    const submitBtn   = document.getElementById('btn-register-submit');

    const fieldMap = {
      nama:             { input: namaInput,    err: document.getElementById('err-nama') },
      nim:              { input: nimInput,     err: document.getElementById('err-nim') },
      username:         { input: userInput,    err: document.getElementById('err-username') },
      password:         { input: passInput,    err: document.getElementById('err-password') },
      password_confirm: { input: confirmInput, err: document.getElementById('err-password_confirm') },
    };

    function clearErrors() {
      alertBox.textContent = '';
      alertBox.classList.remove('show');
      Object.values(fieldMap).forEach(({ input, err }) => {
        err.textContent = '';
        input.removeAttribute('aria-invalid');
      });
    }

    function setFieldError(key, msg) {
      const target = fieldMap[key];
      if (!target) return;
      target.err.textContent = msg;
      target.input.setAttribute('aria-invalid', 'true');
    }

    document.querySelectorAll('[data-toggle-for]').forEach(btn => {
      btn.addEventListener('click', () => {
        const target = document.getElementById(btn.dataset.toggleFor);
        if (!target) return;
        const isHidden = target.type === 'password';
        target.type = isHidden ? 'text' : 'password';
        btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
      });
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearErrors();

      const payload = {
        nama:             namaInput.value.trim(),
        nim:              nimInput.value.trim(),
        username:         userInput.value.trim().toLowerCase(),
        password:         passInput.value,
        password_confirm: confirmInput.value,
      };

      let valid = true;
      if (payload.nama.length < 2) {
        setFieldError('nama', payload.nama ? 'Nama minimal 2 karakter.' : 'Nama lengkap wajib diisi.');
        valid = false;
      }
      if (!/^[a-z0-9._]{3,50}$/.test(payload.username)) {
        setFieldError('username', payload.username
          ? 'Username 3-50 karakter (huruf kecil, angka, titik, atau garis bawah).'
          : 'Username wajib diisi.');
        valid = false;
      }
      if (payload.password.length < 6) {
        setFieldError('password', payload.password ? 'Password minimal 6 karakter.' : 'Password wajib diisi.');
        valid = false;
      }
      if (!payload.password_confirm) {
        setFieldError('password_confirm', 'Konfirmasi password wajib diisi.');
        valid = false;
      } else if (payload.password !== payload.password_confirm) {
        setFieldError('password_confirm', 'Konfirmasi password tidak cocok.');
        valid = false;
      }
      if (!valid) return;

      submitBtn.disabled = true;
      submitBtn.textContent = 'Membuat Akun…';

      try {
        await api.register(payload);
        try {
          sessionStorage.removeItem('tugasku_cache_ringkasan');
          sessionStorage.removeItem('tugasku_cache_tugas');
          sessionStorage.removeItem('tugasku_cache_mk');
        } catch (err) {}
        window.location.href = 'index.php';
      } catch (err) {
        if (err.fields && Object.keys(err.fields).length > 0) {
          Object.entries(err.fields).forEach(([k, msg]) => setFieldError(k, msg));
        } else {
          alertBox.textContent = err.message || 'Gagal membuat akun.';
          alertBox.classList.add('show');
        }
        submitBtn.disabled = false;
        submitBtn.textContent = 'Buat Akun & Masuk';
      }
    });
  </script>
</body>
</html>
