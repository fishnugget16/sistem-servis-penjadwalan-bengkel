<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * PelangganModel
 * Tabel: PELANGGAN, MOTOR
 */
class PelangganModel extends BaseModel
{
    // ---------------------------------------------------------
    // PROFIL PELANGGAN
    // ---------------------------------------------------------

    public function findById(int $idPelanggan): ?array
    {
        return $this->fetchOne(
            "SELECT p.id_pelanggan, p.id_user, u.nama, u.email,
                    p.no_hp, p.alamat_utama, p.status_member
               FROM PELANGGAN p
               JOIN USERS u ON u.id_user = p.id_user
              WHERE p.id_pelanggan = ?",
            [$idPelanggan]
        );
    }

    /** Berguna karena session biasanya menyimpan id_user, bukan id_pelanggan. */
    public function findByUserId(int $idUser): ?array
    {
        return $this->fetchOne(
            "SELECT p.id_pelanggan, p.id_user, u.nama, u.email,
                    p.no_hp, p.alamat_utama, p.status_member
               FROM PELANGGAN p
               JOIN USERS u ON u.id_user = p.id_user
              WHERE p.id_user = ?",
            [$idUser]
        );
    }

    /** Perbarui nomor HP dan alamat utama. */
    public function updateProfil(int $idPelanggan, string $noHp, ?string $alamatUtama): bool
    {
        $noHp = trim($noHp);
        if (!preg_match('/^[0-9+\-\s]{8,20}$/', $noHp)) {
            throw new InvalidArgumentException('Format nomor HP tidak valid.');
        }
        $alamatUtama = $alamatUtama !== null ? trim($alamatUtama) : null;
        if ($alamatUtama === '') {
            $alamatUtama = null;
        }

        $stmt = $this->execute(
            "UPDATE PELANGGAN SET no_hp = ?, alamat_utama = ? WHERE id_pelanggan = ?",
            [$noHp, $alamatUtama, $idPelanggan]
        );
        return $stmt->rowCount() > 0;
    }

    // ---------------------------------------------------------
    // CRUD MOTOR
    // ---------------------------------------------------------

    /** Semua motor milik satu pelanggan. */
    public function getMotorByPelanggan(int $idPelanggan): array
    {
        return $this->fetchAll(
            "SELECT id_motor, id_pelanggan, merk_tipe, plat_nomor
               FROM MOTOR
              WHERE id_pelanggan = ?
              ORDER BY id_motor DESC",
            [$idPelanggan]
        );
    }

    /**
     * Satu motor. Jika $idPelanggan diisi, motor hanya dikembalikan bila
     * memang milik pelanggan tersebut (mencegah akses motor orang lain).
     */
    public function getMotorById(int $idMotor, ?int $idPelanggan = null): ?array
    {
        if ($idPelanggan === null) {
            return $this->fetchOne(
                "SELECT id_motor, id_pelanggan, merk_tipe, plat_nomor FROM MOTOR WHERE id_motor = ?",
                [$idMotor]
            );
        }
        return $this->fetchOne(
            "SELECT id_motor, id_pelanggan, merk_tipe, plat_nomor
               FROM MOTOR WHERE id_motor = ? AND id_pelanggan = ?",
            [$idMotor, $idPelanggan]
        );
    }

    /** @return int id_motor baru */
    public function addMotor(int $idPelanggan, string $merkTipe, string $platNomor): int
    {
        [$merkTipe, $platNomor] = $this->validateMotor($merkTipe, $platNomor);

        try {
            $this->execute(
                "INSERT INTO MOTOR (id_pelanggan, merk_tipe, plat_nomor) VALUES (?, ?, ?)",
                [$idPelanggan, $merkTipe, $platNomor]
            );
            return $this->lastInsertId();
        } catch (PDOException $e) {
            $this->translateMotorError($e);
            throw $e;
        }
    }

    public function updateMotor(int $idMotor, int $idPelanggan, string $merkTipe, string $platNomor): bool
    {
        [$merkTipe, $platNomor] = $this->validateMotor($merkTipe, $platNomor);

        try {
            $stmt = $this->execute(
                "UPDATE MOTOR SET merk_tipe = ?, plat_nomor = ?
                  WHERE id_motor = ? AND id_pelanggan = ?",
                [$merkTipe, $platNomor, $idMotor, $idPelanggan]
            );
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->translateMotorError($e);
            throw $e;
        }
    }

    /** Hapus motor milik pelanggan. False bila motor tidak ditemukan / bukan miliknya. */
    public function deleteMotor(int $idMotor, int $idPelanggan): bool
    {
        try {
            $stmt = $this->execute(
                "DELETE FROM MOTOR WHERE id_motor = ? AND id_pelanggan = ?",
                [$idMotor, $idPelanggan]
            );
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            $this->translateMotorError($e);
            throw $e;
        }
    }

    // ---------------------------------------------------------
    // HELPER PRIVAT
    // ---------------------------------------------------------

    private function validateMotor(string $merkTipe, string $platNomor): array
    {
        $merkTipe  = trim($merkTipe);
        // rapikan plat: huruf besar & spasi ganda dihapus
        $platNomor = strtoupper(preg_replace('/\s+/', ' ', trim($platNomor)));

        if ($merkTipe === '' || $platNomor === '') {
            throw new InvalidArgumentException('Merk/tipe dan plat nomor wajib diisi.');
        }
        return [$merkTipe, $platNomor];
    }

    /** Ubah error database menjadi pesan yang ramah untuk pengguna. */
    private function translateMotorError(PDOException $e): void
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        if ($code === 1062) {
            throw new RuntimeException('Plat nomor sudah terdaftar.');
        }
        if ($code === 1451) {
            throw new RuntimeException('Motor tidak bisa dihapus karena sudah dipakai pada pesanan.');
        }
    }
}