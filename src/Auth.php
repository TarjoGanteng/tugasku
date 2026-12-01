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
             WHERE username = :username
             LIMIT 1'
        );
        $stmt->execute([':username' => $username]);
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
