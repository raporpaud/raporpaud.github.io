<?php
require 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['json_file'])) {
    if ($_FILES['json_file']['error'] === UPLOAD_ERR_OK) {
        $jsonString = file_get_contents($_FILES['json_file']['tmp_name']);
        $data = json_decode($jsonString, true);

        if (!$data) {
            $message = "<p style='color:red;'>Format file JSON tidak valid atau corrupt.</p>";
        } else {
            try {
                // 1. Buat tabel otomatis jika belum ada
                $pdo->exec("
                    CREATE TABLE IF NOT EXISTS lembaga (
                        id INT PRIMARY KEY DEFAULT 1,
                        yayasan VARCHAR(150),
                        nama VARCHAR(150),
                        npsn VARCHAR(50),
                        izin_op VARCHAR(100),
                        alamat TEXT,
                        desa VARCHAR(100),
                        kecamatan VARCHAR(100),
                        kabupaten VARCHAR(100),
                        skl_prefix VARCHAR(100),
                        kepsek VARCHAR(150),
                        nip_kepsek VARCHAR(50),
                        logo LONGTEXT,
                        active_period_id VARCHAR(50)
                    );
                    CREATE TABLE IF NOT EXISTS periods (
                        id VARCHAR(50) PRIMARY KEY,
                        ta VARCHAR(20),
                        sem VARCHAR(5),
                        label VARCHAR(100),
                        tanggal_rapor VARCHAR(50),
                        tempat VARCHAR(100)
                    );
                    CREATE TABLE IF NOT EXISTS classes (
                        id VARCHAR(50) PRIMARY KEY,
                        nama VARCHAR(100),
                        fase VARCHAR(100),
                        wali VARCHAR(150),
                        nip VARCHAR(50),
                        email VARCHAR(150)
                    );
                    CREATE TABLE IF NOT EXISTS students (
                        id VARCHAR(50) PRIMARY KEY,
                        nama VARCHAR(150),
                        panggilan VARCHAR(50),
                        nisn VARCHAR(50),
                        nik VARCHAR(30),
                        jk VARCHAR(5),
                        anak_ke INT,
                        ttl VARCHAR(100),
                        agama VARCHAR(30),
                        status_kel VARCHAR(50),
                        ayah VARCHAR(150),
                        ibu VARCHAR(150),
                        pekerjaan VARCHAR(100),
                        hp VARCHAR(30),
                        alamat TEXT,
                        kelas_id VARCHAR(50),
                        jenis_daftar VARCHAR(30),
                        tgl_diterima VARCHAR(50),
                        asal_sekolah VARCHAR(150),
                        status VARCHAR(20),
                        foto LONGTEXT
                    );
                    CREATE TABLE IF NOT EXISTS raw_backup_extra (
                        `key` VARCHAR(100) PRIMARY KEY,
                        `data` LONGTEXT
                    );
                ");

                $pdo->beginTransaction();

                // 2. Restore Lembaga
                if (!empty($data['lembaga'])) {
                    $l = $data['lembaga'];
                    $stmt = $pdo->prepare("REPLACE INTO lembaga 
                        (id, yayasan, nama, npsn, izin_op, alamat, desa, kecamatan, kabupaten, skl_prefix, kepsek, nip_kepsek, logo, active_period_id)
                        VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $l['yayasan'] ?? '', $l['nama'] ?? '', $l['npsn'] ?? '', $l['izinOp'] ?? '',
                        $l['alamat'] ?? '', $l['desa'] ?? '', $l['kecamatan'] ?? '', $l['kabupaten'] ?? '',
                        $l['sklPrefix'] ?? '', $l['kepsek'] ?? '', $l['nipKepsek'] ?? '', $l['logo'] ?? '',
                        $data['activePeriodId'] ?? null
                    ]);
                }

                // 3. Restore Periods
                $stmtPeriod = $pdo->prepare("REPLACE INTO periods (id, ta, sem, label, tanggal_rapor, tempat) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($data['periods'] ?? [] as $p) {
                    $stmtPeriod->execute([
                        $p['id'] ?? '', $p['ta'] ?? '', $p['sem'] ?? '',
                        $p['label'] ?? '', $p['tanggalRapor'] ?? '', $p['tempat'] ?? ''
                    ]);
                }

                // 4. Restore Classes
                $stmtClass = $pdo->prepare("REPLACE INTO classes (id, nama, fase, wali, nip, email) VALUES (?, ?, ?, ?, ?, ?)");
                foreach ($data['classes'] ?? [] as $c) {
                    $stmtClass->execute([
                        $c['id'] ?? '', $c['nama'] ?? '', $c['fase'] ?? '',
                        $c['wali'] ?? '', $c['nip'] ?? '', $c['email'] ?? ''
                    ]);
                }

                // 5. Restore Students
                $stmtStudent = $pdo->prepare("REPLACE INTO students 
                    (id, nama, panggilan, nisn, nik, jk, anak_ke, ttl, agama, status_kel, ayah, ibu, pekerjaan, hp, alamat, kelas_id, jenis_daftar, tgl_diterima, asal_sekolah, status, foto)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                foreach ($data['students'] ?? [] as $s) {
                    $stmtStudent->execute([
                        $s['id'] ?? '', $s['nama'] ?? '', $s['panggilan'] ?? '', $s['nisn'] ?? '',
                        $s['nik'] ?? '', $s['jk'] ?? '', (int)($s['anakKe'] ?? 0), $s['ttl'] ?? '',
                        $s['agama'] ?? '', $s['statusKel'] ?? '', $s['ayah'] ?? '', $s['ibu'] ?? '',
                        $s['pekerjaan'] ?? '', $s['hp'] ?? '', $s['alamat'] ?? '', $s['kelasId'] ?? '',
                        $s['jenisDaftar'] ?? '', $s['tglDiterima'] ?? '', $s['asalSekolah'] ?? '',
                        $s['status'] ?? 'Aktif', $s['foto'] ?? ''
                    ]);
                }

                // 6. Simpan key lainnya (nilai/narasi/absensi jika ada di JSON) ke tabel raw_backup_extra agar 100% data aman
                $knownKeys = ['lembaga', 'activePeriodId', 'periods', 'classes', 'students'];
                $stmtExtra = $pdo->prepare("REPLACE INTO raw_backup_extra (`key`, `data`) VALUES (?, ?)");
                foreach ($data as $k => $v) {
                    if (!in_array($k, $knownKeys)) {
                        $stmtExtra->execute([$k, json_encode($v, JSON_UNESCAPED_UNICODE)]);
                    }
                }

                $pdo->commit();
                $jmlSiswa = count($data['students'] ?? []);
                $jmlKelas = count($data['classes'] ?? []);
                $message = "<p style='color:green;font-weight:bold;'>BERHASIL! $jmlKelas kelas, $jmlSiswa siswa, dan seluruh data JSON lainnya sudah masuk ke MySQL.</p>";
            } catch (Exception $e) {
                $pdo->rollBack();
                $message = "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
            }
        }
    } else {
        $message = "<p style='color:red;'>Gagal upload file. Kode error: " . $_FILES['json_file']['error'] . "</p>";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Restore RaporDigi PAUD</title>
</head>
<body style="font-family:sans-serif; max-width:500px; margin:40px auto; padding:20px; border:1px solid #ccc; border-radius:8px;">
    <h2>Restore JSON ke MySQL</h2>
    <?= $message ?>
    <form method="post" enctype="multipart/form-data">
        <p><input type="file" name="json_file" accept=".json" required></p>
        <button type="submit" style="padding:10px 20px; background:#2563eb; color:#fff; border:none; border-radius:5px; cursor:pointer;">Mulai Restore</button>
    </form>
</body>
</html>