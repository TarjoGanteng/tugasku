<?php
/**
 * TugasKu - Modul Autentikasi (Stateless Signed Cookie + DB Users)
 * Kompatibel penuh dengan XAMPP lokal maupun Vercel Serverless.
 * Alur: Kunjungan awal langsung masuk ke Dashboard sebagai akun default;
 *       jika pengguna menekan Log Out, sesi dihentikan dan diarahkan ke login.php.
 */

class Auth
{
    private const COOKIE_NAME = 'tugasku_auth';
    private const COOKIE_TTL  = 604800; // 7 hari

    private static ?array $cachedUser = null;

    private static function getSecret(): string
    {
        $envSecret = getenv('APP_AUTH_SECRET');
        if ($envSecret && strlen($envSecret) >= 16) {
            return $envSecret;
        }
        return hash('sha256', DB_HOST . '|' . DB_NAME . '|TugasKuAuthSecret2026');
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): ?string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        return $decoded === false ? null : $decoded;
    }

    private static function signPayload(array $payload): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $b64  = self::base64UrlEncode($json);
        $sig  = hash_hmac('sha256', $b64, self::getSecret());
        return $b64 . '.' . $sig;
    }

    private static function parseCookie(): ?array
    {
        $raw = $_COOKIE[self::COOKIE_NAME] ?? '';
        if (!$raw || !str_contains($raw, '.')) {
            return null;
        }

        [$b64, $sig] = explode('.', $raw, 2);
        $expected = hash_hmac('sha256', $b64, self::getSecret());
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $json = self::base64UrlDecode($b64);
        if ($json === null) {
            return null;
        }

        $data = json_decode($json, true);
        if (!is_array($data)) {
            return null;
        }

        $exp = (int)($data['exp'] ?? 0);
        if ($exp > 0 && time() > $exp) {
            return null;
        }

        return $data;
    }

    private static function setSignedCookie(array $payload): void
    {
        $payload['exp'] = time() + self::COOKIE_TTL;
        $token = self::signPayload($payload);

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie(self::COOKIE_NAME, $token, [
            'expires'  => $payload['exp'],
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $token;
    }

    public static function isLoggedOut(): bool
    {
        $data = self::parseCookie();
        return $data !== null && ($data['state'] ?? '') === 'logged_out';
    }

    public static function logout(): void
    {
        self::$cachedUser = null;
        self::setSignedCookie([
            'state' => 'logged_out',
            'iat'   => time(),
        ]);
    }

    public static function attemptLogin(PDO $pdo, string $username, string $password): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id_user, username, nama, nim, password, role
             FROM users
             WHERE LOWER(username) = LOWER(:username)
             LIMIT 1'
        );
        $stmt->execute([':username' => trim($username)]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password'])) {
            return null;
        }

        unset($row['password']);
        $row['id_user']  = (int)$row['id_user'];
        $row['initials'] = self::computeInitials($row['nama']);

        self::setSignedCookie([
            'state' => 'logged_in',
            'user'  => $row,
            'iat'   => time(),
        ]);

        self::$cachedUser = $row;

        return $row;
    }

    /**
     * Validasi & registrasi akun mahasiswa baru
     * @return array ['ok' => bool, 'user' => ?array, 'errors' => array]
     */
    public static function register(PDO $pdo, array $input): array
    {
        $clean = static fn(?string $v): string => preg_replace('/\s+/', ' ', trim(strip_tags((string)($v ?? ''))));

        $nama            = $clean($input['nama'] ?? '');
        $nim             = $clean($input['nim'] ?? '');
        $username        = strtolower(trim(strip_tags((string)($input['username'] ?? ''))));
        $password        = (string)($input['password'] ?? '');
        $passwordConfirm = (string)($input['password_confirm'] ?? '');

        $errors = [];

        if ($nama === '') {
            $errors['nama'] = 'Nama lengkap wajib diisi.';
        } elseif (mb_strlen($nama) < 2) {
            $errors['nama'] = 'Nama minimal 2 karakter.';
        } elseif (mb_strlen($nama) > 100) {
            $errors['nama'] = 'Nama maksimal 100 karakter.';
        }

        if ($nim !== '' && mb_strlen($nim) > 30) {
            $errors['nim'] = 'NIM / keterangan maksimal 30 karakter.';
        }

        if ($username === '') {
            $errors['username'] = 'Username wajib diisi.';
        } elseif (!preg_match('/^[a-z0-9._]{3,50}$/', $username)) {
            $errors['username'] = 'Username 3-50 karakter (huruf kecil, angka, titik, atau garis bawah).';
        } else {
            $cek = $pdo->prepare('SELECT id_user FROM users WHERE LOWER(username) = LOWER(:u) LIMIT 1');
            $cek->execute([':u' => $username]);
            if ($cek->fetch()) {
                $errors['username'] = 'Username sudah digunakan. Pilih username lain.';
            }
        }

        if ($password === '') {
            $errors['password'] = 'Password wajib diisi.';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'Password minimal 6 karakter.';
        } elseif (strlen($password) > 100) {
            $errors['password'] = 'Password maksimal 100 karakter.';
        }

        if ($passwordConfirm === '') {
            $errors['password_confirm'] = 'Konfirmasi password wajib diisi.';
        } elseif ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Konfirmasi password tidak cocok.';
        }

        if (!empty($errors)) {
            return ['ok' => false, 'user' => null, 'errors' => $errors];
        }

        $nimValue = $nim !== '' ? $nim : 'Mahasiswa UNY';
        $hash     = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare(
            'INSERT INTO users (username, nama, nim, password, role)
             VALUES (:username, :nama, :nim, :password, :role)'
        );
        $stmt->execute([
            ':username' => $username,
            ':nama'     => $nama,
            ':nim'      => $nimValue,
            ':password' => $hash,
            ':role'     => 'Mahasiswa',
        ]);

        $user = [
            'id_user'  => (int)$pdo->lastInsertId(),
            'username' => $username,
            'nama'     => $nama,
            'nim'      => $nimValue,
            'role'     => 'Mahasiswa',
            'initials' => self::computeInitials($nama),
        ];

        self::setSignedCookie([
            'state' => 'logged_in',
            'user'  => $user,
            'iat'   => time(),
        ]);

        self::$cachedUser = $user;

        return ['ok' => true, 'user' => $user, 'errors' => []];
    }

    public static function getCurrentUser(?PDO $pdo = null): ?array
    {
        if (self::$cachedUser !== null) {
            return self::$cachedUser;
        }

        if (self::isLoggedOut()) {
            return null;
        }

        $cookieData = self::parseCookie();
        if (!empty($cookieData['user']) && is_array($cookieData['user'])) {
            $user = $cookieData['user'];
            $user['initials'] = self::computeInitials($user['nama'] ?? 'User');
            self::$cachedUser = $user;
            return $user;
        }

        // Kunjungan awal tanpa cookie: ambil akun default dari DB lalu simpan di signed cookie
        try {
            $conn = $pdo ?? Db::getInstance();
            $stmt = $conn->query(
                'SELECT id_user, username, nama, nim, role FROM users ORDER BY id_user ASC LIMIT 1'
            );
            $row = $stmt ? $stmt->fetch() : null;

            if ($row) {
                $row['id_user']  = (int)$row['id_user'];
                $row['initials'] = self::computeInitials($row['nama']);
                self::setSignedCookie([
                    'state' => 'logged_in',
                    'user'  => $row,
                    'iat'   => time(),
                ]);
                self::$cachedUser = $row;
                return $row;
            }
        } catch (Throwable $e) {
            error_log('[TugasKu] Auth DB fallback: ' . $e->getMessage());
        }

        // Fallback aman jika tabel users belum dimigrasi
        self::$cachedUser = [
            'id_user'  => 0,
            'username' => 'mahasiswa',
            'nama'     => 'Kelompok 02',
            'nim'      => 'INF60285 • UNY',
            'role'     => 'Mahasiswa',
            'initials' => 'K2',
        ];
        return self::$cachedUser;
    }

    public static function requirePageAuth(?PDO $pdo = null): array
    {
        $user = self::getCurrentUser($pdo);
        if ($user === null) {
            header('Location: login.php');
            exit;
        }
        return $user;
    }

    public static function computeInitials(string $nama): string
    {
        $parts = preg_split('/\s+/', trim($nama)) ?: [];
        if (empty($parts)) return 'U';
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }
        $first = mb_strtoupper(mb_substr($parts[0], 0, 1));
        $secondWord = $parts[1];
        // Contoh: "Kelompok 02" -> "K2"
        $second = ctype_digit($secondWord)
            ? (string)((int)$secondWord)
            : mb_strtoupper(mb_substr($secondWord, 0, 1));
        return mb_substr($first . $second, 0, 2);
    }
}
