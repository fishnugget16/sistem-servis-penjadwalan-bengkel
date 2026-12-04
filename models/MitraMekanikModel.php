<?php

require_once __DIR__ . '/BaseModel.php';

/**
 * Akses data bengkel mitra dan mekanik.
 *
 * Tabel: MITRA_BENGKEL, MEKANIK, dan USERS (untuk nama akun mekanik).
 */
class MitraMekanikModel extends BaseModel
{
    /** Nilai status_aktif yang diizinkan oleh ENUM pada MITRA_BENGKEL. */
    private const STATUS_MITRA = ['aktif', 'nonaktif', 'suspended'];

    /** Nilai status_ketersediaan yang diizinkan oleh ENUM pada MEKANIK. */
    private const STATUS_MEKANIK = ['tersedia', 'bertugas', 'nonaktif'];

    /**
     * Ambil semua bengkel mitra beserta status operasional/verifikasinya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllMitra(): array
    {
        return $this->fetchAll(
            'SELECT mb.id_mitra, mb.id_admin, mb.id_user, mb.nama_bengkel, mb.area_cakupan,
                    mb.jenis_armada, mb.status_aktif, mb.status_aktif AS status, mb.created_at,
                    u.nama AS nama_pemilik, u.email
               FROM MITRA_BENGKEL mb
               LEFT JOIN USERS u ON u.id_user = mb.id_user
              ORDER BY mb.id_mitra DESC'
        );
    }

    /**
     * Ambil bengkel mitra yang berstatus aktif (untuk pilihan dropdown registrasi mekanik).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMitraAktif(): array
    {
        return $this->fetchAll(
            "SELECT id_mitra, nama_bengkel, area_cakupan, jenis_armada
               FROM MITRA_BENGKEL
              WHERE status_aktif = 'aktif'
              ORDER BY nama_bengkel ASC"
        );
    }

    /**
     * Cari satu mitra berdasarkan ID; null berarti ID tidak ditemukan.
     *
     * Kolom status juga disediakan sebagai alias agar mudah dipakai oleh
     * komponen aplikasi yang memakai nama umum "status".
     *
     * @return array<string, mixed>|null
     */
    public function getMitraById(int $idMitra): ?array
    {
        return $this->fetchOne(
            'SELECT mb.id_mitra, mb.id_admin, mb.id_user, mb.nama_bengkel, mb.area_cakupan,
                    mb.jenis_armada, mb.status_aktif, mb.status_aktif AS status, mb.created_at,
                    u.nama AS nama_pemilik, u.email
               FROM MITRA_BENGKEL mb
               LEFT JOIN USERS u ON u.id_user = mb.id_user
              WHERE mb.id_mitra = ?',
            [$idMitra]
        );
    }

    /**
     * Ubah status mitra sesuai tiga nilai ENUM yang ditentukan database.
     *
     * @param string $statusBaru aktif, nonaktif, atau suspended.
     * @return bool true jika ID mitra ditemukan dan perintah UPDATE cocok.
     * @throws InvalidArgumentException bila status tidak dikenal.
     */
    public function updateStatusMitra(int $idMitra, string $statusBaru): bool
    {
        $this->assertAllowedValue($statusBaru, self::STATUS_MITRA, 'Status mitra');

        $statement = $this->execute(
            'UPDATE MITRA_BENGKEL SET status_aktif = ? WHERE id_mitra = ?',
            [$statusBaru, $idMitra]
        );

        return $statement->rowCount() > 0;
    }

    /**
     * Ambil mekanik milik satu mitra, opsional dibatasi oleh status.
     *
     * Hasil menyertakan nama dari USERS dan alias "status" untuk kemudahan
     * tampilan. Gunakan $status = 'tersedia' untuk pilihan penugasan.
     *
     * @param string|null $status Status ENUM untuk filter, atau null untuk semua.
     * @return array<int, array<string, mixed>>
     */
    public function getMekanikByMitra(int $idMitra, ?string $status = null): array
    {
        $sql = 'SELECT m.id_mekanik, m.id_user, m.id_mitra, u.nama,
                       m.spesialisasi, m.no_hp,
                       m.status_ketersediaan, m.status_ketersediaan AS status
                  FROM MEKANIK m
                  JOIN USERS u ON u.id_user = m.id_user
                 WHERE m.id_mitra = ?';
        $params = [$idMitra];

        if ($status !== null) {
            $this->assertAllowedValue($status, self::STATUS_MEKANIK, 'Status mekanik');
            $sql .= ' AND m.status_ketersediaan = ?';
            $params[] = $status;
        }

        $sql .= ' ORDER BY u.nama ASC';

        return $this->fetchAll($sql, $params);
    }

    /**
     * Ambil satu mekanik berdasarkan ID, termasuk nama akun dan statusnya.
     *
     * @return array<string, mixed>|null
     */
    public function getMekanikById(int $idMekanik): ?array
    {
        return $this->fetchOne(
            'SELECT m.id_mekanik, m.id_user, m.id_mitra, u.nama,
                    m.spesialisasi, m.no_hp,
                    m.status_ketersediaan, m.status_ketersediaan AS status
               FROM MEKANIK m
               JOIN USERS u ON u.id_user = m.id_user
              WHERE m.id_mekanik = ?',
            [$idMekanik]
        );
    }

    /**
     * Perbarui ketersediaan mekanik secara atomik.
     *
     * Status lama opsional dan dapat dipakai sebagai pengaman penugasan:
     * set nilai 'tersedia' menjadi 'bertugas' hanya jika mekanik masih tersedia.
     *
     * @param string $statusBaru tersedia, bertugas, atau nonaktif.
     * @param string|null $syaratStatusLama Batasi UPDATE pada status lama tertentu.
     * @return bool true jika mekanik memenuhi kondisi UPDATE.
     * @throws InvalidArgumentException bila status baru/lama bukan nilai ENUM.
     */
    public function updateStatusMekanik(
        int $idMekanik,
        string $statusBaru,
        ?string $syaratStatusLama = null
    ): bool {
        $this->assertAllowedValue($statusBaru, self::STATUS_MEKANIK, 'Status mekanik');

        $sql = 'UPDATE MEKANIK SET status_ketersediaan = ? WHERE id_mekanik = ?';
        $params = [$statusBaru, $idMekanik];

        if ($syaratStatusLama !== null) {
            $this->assertAllowedValue($syaratStatusLama, self::STATUS_MEKANIK, 'Status mekanik lama');
            $sql .= ' AND status_ketersediaan = ?';
            $params[] = $syaratStatusLama;
        }

        return $this->execute($sql, $params)->rowCount() > 0;
    }

    /**
     * Pastikan nilai status termasuk daftar yang diizinkan skema database.
     *
     * @param array<int, string> $allowedValues Daftar nilai ENUM valid.
     */
    private function assertAllowedValue(string $value, array $allowedValues, string $fieldName): void
    {
        if (!in_array($value, $allowedValues, true)) {
            throw new InvalidArgumentException($fieldName . ' tidak valid.');
        }
    }
}
