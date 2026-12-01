<?php
/**
 * TugasKu - Mata Kuliah Repository
 */

class MataKuliahRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * GET /api/matakuliah - Daftar mata kuliah + jumlah tugas milik user tertentu
     */
    public function getDaftar(int $userId = 1): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT mk.*,
                    COUNT(t.id_tugas) AS jumlah_tugas
             FROM mata_kuliah mk
             LEFT JOIN tugas t ON mk.id_mk = t.id_mk AND t.id_user = :uid_t
             WHERE mk.id_user = :uid
             GROUP BY mk.id_mk
             ORDER BY mk.nama_mk ASC"
        );
        $stmt->execute([':uid_t' => $userId, ':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * GET /api/matakuliah/{id}
     */
    public function getById(int $id, int $userId = 1): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT mk.*, COUNT(t.id_tugas) AS jumlah_tugas
             FROM mata_kuliah mk
             LEFT JOIN tugas t ON mk.id_mk = t.id_mk AND t.id_user = :uid_t
             WHERE mk.id_mk = :id AND mk.id_user = :uid
             GROUP BY mk.id_mk"
        );
        $stmt->execute([':uid_t' => $userId, ':id' => $id, ':uid' => $userId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * POST /api/matakuliah - Tambah mata kuliah baru
     */
    public function create(array $data, int $userId = 1): array
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO mata_kuliah (id_user, kode_mk, nama_mk, dosen, sks, warna_label)
             VALUES (:id_user, :kode_mk, :nama_mk, :dosen, :sks, :warna_label)"
        );
        $stmt->execute([
            ':id_user'     => $userId,
            ':kode_mk'     => $data['kode_mk'] ?: null,
            ':nama_mk'     => $data['nama_mk'],
            ':dosen'       => $data['dosen'] ?: null,
            ':sks'         => $data['sks'] ?: null,
            ':warna_label' => $data['warna_label'] ?: null,
        ]);

        $id = (int)$this->pdo->lastInsertId();
        return $this->getById($id, $userId);
    }

    /**
     * PUT /api/matakuliah/{id} - Update mata kuliah
     */
    public function update(int $id, array $data, int $userId = 1): ?array
    {
        $stmt = $this->pdo->prepare(
            "UPDATE mata_kuliah SET
                kode_mk     = :kode_mk,
                nama_mk     = :nama_mk,
                dosen       = :dosen,
                sks         = :sks,
                warna_label = :warna_label,
                updated_at  = NOW()
             WHERE id_mk = :id AND id_user = :uid"
        );
        $stmt->execute([
            ':kode_mk'     => $data['kode_mk'] ?: null,
            ':nama_mk'     => $data['nama_mk'],
            ':dosen'       => $data['dosen'] ?: null,
            ':sks'         => $data['sks'] ?: null,
            ':warna_label' => $data['warna_label'] ?: null,
            ':id'          => $id,
            ':uid'         => $userId,
        ]);

        if ($stmt->rowCount() === 0) {
            $check = $this->pdo->prepare('SELECT id_mk FROM mata_kuliah WHERE id_mk = :id AND id_user = :uid');
            $check->execute([':id' => $id, ':uid' => $userId]);
            if (!$check->fetch()) return null;
        }

        return $this->getById($id, $userId);
    }

    /**
     * DELETE /api/matakuliah/{id}
     * A15: hapus yang masih punya tugas → 409 MK_MASIH_DIPAKAI
     */
    public function delete(int $id, int $userId = 1): string
    {
        // Cek ada tidak milik user
        $check = $this->pdo->prepare('SELECT id_mk FROM mata_kuliah WHERE id_mk = :id AND id_user = :uid');
        $check->execute([':id' => $id, ':uid' => $userId]);
        if (!$check->fetch()) return 'NOT_FOUND';

        // Cek ada tugas
        $cekTugas = $this->pdo->prepare('SELECT COUNT(*) FROM tugas WHERE id_mk = :id AND id_user = :uid');
        $cekTugas->execute([':id' => $id, ':uid' => $userId]);
        if ($cekTugas->fetchColumn() > 0) return 'MK_MASIH_DIPAKAI';

        $stmt = $this->pdo->prepare('DELETE FROM mata_kuliah WHERE id_mk = :id AND id_user = :uid');
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        return 'OK';
    }

    /**
     * Validasi data mata kuliah
     */
    public function validate(array $data, ?int $excludeId = null, int $userId = 1): array
    {
        $errors = [];

        // nama_mk wajib
        $namaMk = trim(strip_tags($data['nama_mk'] ?? ''));
        if ($namaMk === '') {
            $errors['nama_mk'] = 'Nama mata kuliah wajib diisi.';
        } elseif (mb_strlen($namaMk) > 100) {
            $errors['nama_mk'] = 'Nama mata kuliah maksimal 100 karakter.';
        }

        // kode_mk opsional, unik per user
        $kodeMk = trim(strip_tags($data['kode_mk'] ?? ''));
        if ($kodeMk !== '') {
            if (mb_strlen($kodeMk) > 20) {
                $errors['kode_mk'] = 'Kode mata kuliah maksimal 20 karakter.';
            } else {
                $sql = 'SELECT id_mk FROM mata_kuliah WHERE kode_mk = :kode AND id_user = :uid';
                if ($excludeId) $sql .= ' AND id_mk != :exclude';
                $stmt = $this->pdo->prepare($sql);
                $params = [':kode' => $kodeMk, ':uid' => $userId];
                if ($excludeId) $params[':exclude'] = $excludeId;
                $stmt->execute($params);
                if ($stmt->fetch()) {
                    $errors['kode_mk'] = 'Kode mata kuliah sudah digunakan.';
                }
            }
        }

        // dosen opsional, maks 100
        $dosen = trim(strip_tags($data['dosen'] ?? ''));
        if ($dosen !== '' && mb_strlen($dosen) > 100) {
            $errors['dosen'] = 'Nama dosen maksimal 100 karakter.';
        }

        // sks opsional, 1-6
        $sks = $data['sks'] ?? null;
        if ($sks !== null && $sks !== '') {
            if (!is_numeric($sks) || (int)$sks < 1 || (int)$sks > 6) {
                $errors['sks'] = 'SKS harus antara 1 dan 6.';
            }
        }

        // warna_label opsional, heks
        $warna = trim($data['warna_label'] ?? '');
        if ($warna !== '' && !preg_match('/^#[0-9A-Fa-f]{6}$/', $warna)) {
            $errors['warna_label'] = 'Format warna tidak valid (contoh: #4F46E5).';
        }

        return $errors;
    }
}
