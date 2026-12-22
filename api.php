<?php
if (substr_count($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip')) {
    ob_start("ob_gzhandler");
}
session_start();
header('Content-Type: application/json; charset=utf-8');
require 'config.php';

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true) ?? [];

// 1. CEK SESI LOGIN
if ($action === 'me') {
    if (!empty($_SESSION['user'])) {
        echo json_encode(['ok' => true, 'user' => $_SESSION['user']]);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Belum login']);
    }
    exit;
}

// 2. LOGIN
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($input['username'] ?? '');
    $password = $input['password'] ?? '';

    if (!$username || !$password) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Username dan password wajib diisi']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, nama, username, password_hash, role, kelas_id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        echo json_encode(['ok' => true, 'user' => $user]);
    } else {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Username atau password salah']);
    }
    exit;
}

// 3. LOGOUT
if ($action === 'logout') {
    session_destroy();
    echo json_encode(['ok' => true]);
    exit;
}

// --- SEMUA AKSI DI BAWAH WAJIB LOGIN ---
if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sesi habis, silakan login ulang']);
    exit;
}
$currentUser = $_SESSION['user'];

// 4. LOAD DATA APLIKASI
if ($action === 'load') {
    try {
        $lembaga = $pdo->query("SELECT * FROM lembaga WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
        $activePeriodId = $lembaga['active_period_id'] ?? '';
        if ($lembaga) {
            $lembaga['izinOp'] = $lembaga['izin_op'];
            $lembaga['sklPrefix'] = $lembaga['skl_prefix'];
            $lembaga['nipKepsek'] = $lembaga['nip_kepsek'];
            unset($lembaga['id'], $lembaga['izin_op'], $lembaga['skl_prefix'], $lembaga['nip_kepsek'], $lembaga['active_period_id']);
        }

        $periodsRaw = $pdo->query("SELECT * FROM periods")->fetchAll(PDO::FETCH_ASSOC);
        $periods = array_map(fn($p) => [
            'id' => $p['id'], 'ta' => $p['ta'], 'sem' => $p['sem'],
            'label' => $p['label'], 'tanggalRapor' => $p['tanggal_rapor'], 'tempat' => $p['tempat']
        ], $periodsRaw);

        $classes = $pdo->query("SELECT * FROM classes")->fetchAll(PDO::FETCH_ASSOC);

        $studentsRaw = $pdo->query("SELECT * FROM students")->fetchAll(PDO::FETCH_ASSOC);
        $students = array_map(fn($s) => [
            'id' => $s['id'], 'nama' => $s['nama'], 'panggilan' => $s['panggilan'],
            'nisn' => $s['nisn'], 'nik' => $s['nik'], 'jk' => $s['jk'],
            'anakKe' => (int)$s['anak_ke'], 'ttl' => $s['ttl'], 'agama' => $s['agama'],
            'statusKel' => $s['status_kel'], 'ayah' => $s['ayah'], 'ibu' => $s['ibu'],
            'pekerjaan' => $s['pekerjaan'], 'hp' => $s['hp'], 'alamat' => $s['alamat'],
            'kelasId' => $s['kelas_id'], 'jenisDaftar' => $s['jenis_daftar'],
            'tglDiterima' => $s['tgl_diterima'], 'asalSekolah' => $s['asal_sekolah'],
            'status' => $s['status'], 'foto' => $s['foto']
        ], $studentsRaw);

        $extraRows = $pdo->query("SELECT `key`, `data` FROM raw_backup_extra")->fetchAll(PDO::FETCH_ASSOC);
        $response = [
            'lembaga' => $lembaga ?: [
                'yayasan' => '', 'nama' => 'RaporDigi PAUD', 'npsn' => '', 'izinOp' => '',
                'alamat' => '', 'desa' => '', 'kecamatan' => '', 'kabupaten' => '',
                'sklPrefix' => '', 'kepsek' => '', 'nipKepsek' => '', 'logo' => ''
            ],
            'activePeriodId' => $activePeriodId ?: ($periods[0]['id'] ?? ''),
            'periods' => $periods,
            'classes' => $classes,
            'students' => $students,
            'assessments' => new stdClass()
        ];
        foreach ($extraRows as $row) {
            $response[$row['key']] = json_decode($row['data'], true);
        }

        echo json_encode(['ok' => true, 'data' => $response], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 5. SAVE DATA APLIKASI
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $input;
    if (!$data) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Data JSON kosong/tidak valid']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        if (!empty($data['lembaga']) && $currentUser['role'] === 'admin') {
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

        if ($currentUser['role'] === 'admin') {
            $pdo->exec("DELETE FROM periods");
            $stmtP = $pdo->prepare("INSERT INTO periods (id, ta, sem, label, tanggal_rapor, tempat) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($data['periods'] ?? [] as $p) {
                $stmtP->execute([$p['id'], $p['ta'], $p['sem'], $p['label'], $p['tanggalRapor'], $p['tempat']]);
            }

            $pdo->exec("DELETE FROM classes");
            $stmtC = $pdo->prepare("INSERT INTO classes (id, nama, fase, wali, nip, email) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($data['classes'] ?? [] as $c) {
                $stmtC->execute([$c['id'], $c['nama'], $c['fase'], $c['wali'], $c['nip'], $c['email']]);
            }
        }

        $pdo->exec("DELETE FROM students");
        $stmtS = $pdo->prepare("INSERT INTO students 
            (id, nama, panggilan, nisn, nik, jk, anak_ke, ttl, agama, status_kel, ayah, ibu, pekerjaan, hp, alamat, kelas_id, jenis_daftar, tgl_diterima, asal_sekolah, status, foto)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($data['students'] ?? [] as $s) {
            $stmtS->execute([
                $s['id'], $s['nama'], $s['panggilan'], $s['nisn'], $s['nik'], $s['jk'],
                (int)($s['anakKe'] ?? 0), $s['ttl'], $s['agama'], $s['statusKel'], $s['ayah'],
                $s['ibu'], $s['pekerjaan'], $s['hp'], $s['alamat'], $s['kelasId'],
                $s['jenisDaftar'], $s['tglDiterima'], $s['asalSekolah'], $s['status'] ?? 'aktif', $s['foto'] ?? ''
            ]);
        }

        $stmtE = $pdo->prepare("REPLACE INTO raw_backup_extra (`key`, `data`) VALUES (?, ?)");
        $known = ['lembaga', 'activePeriodId', 'periods', 'classes', 'students'];
        foreach ($data as $k => $v) {
            if (!in_array($k, $known)) {
                $stmtE->execute([$k, json_encode($v, JSON_UNESCAPED_UNICODE)]);
            }
        }

        $pdo->commit();
        echo json_encode(['ok' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// 6. KELOLA AKUN (KHUSUS ADMIN)
if ($action === 'users_list') {
    if ($currentUser['role'] !== 'admin') { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Akses ditolak']); exit; }
    $rows = $pdo->query("SELECT id, nama, username, role, kelas_id, created_at FROM users ORDER BY role ASC, nama ASC")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['ok' => true, 'users' => $rows]);
    exit;
}

if ($action === 'users_save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($currentUser['role'] !== 'admin') { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Akses ditolak']); exit; }
    $id = $input['id'] ?? null;
    $nama = trim($input['nama'] ?? '');
    $username = trim($input['username'] ?? '');
    $role = ($input['role'] ?? 'teacher') === 'admin' ? 'admin' : 'teacher';
    $kelasId = $role === 'teacher' ? ($input['kelas_id'] ?: null) : null;
    $password = $input['password'] ?? '';

    if (!$nama || !$username) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Nama dan username wajib diisi']); exit; }

    try {
        if ($id) {
            if ($password) {
                $stmt = $pdo->prepare("UPDATE users SET nama=?, username=?, role=?, kelas_id=?, password_hash=? WHERE id=?");
                $stmt->execute([$nama, $username, $role, $kelasId, password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET nama=?, username=?, role=?, kelas_id=? WHERE id=?");
                $stmt->execute([$nama, $username, $role, $kelasId, $id]);
            }
        } else {
            if (!$password) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Password wajib diisi untuk akun baru']); exit; }
            $stmt = $pdo->prepare("INSERT INTO users (nama, username, password_hash, role, kelas_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role, $kelasId]);
        }
        echo json_encode(['ok' => true]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Username sudah dipakai atau data tidak valid']);
    }
    exit;
}

if ($action === 'users_delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($currentUser['role'] !== 'admin') { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Akses ditolak']); exit; }
    $id = (int)($input['id'] ?? 0);
    if ($id === (int)$currentUser['id']) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Tidak bisa menghapus akun sendiri']); exit; }
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    echo json_encode(['ok' => true]);
    exit;
}

// 7. GANTI PASSWORD SENDIRI
if ($action === 'change_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $input['old_password'] ?? '';
    $new = $input['new_password'] ?? '';
    if (strlen($new) < 6) { http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Password baru minimal 6 karakter']); exit; }
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id=?");
    $stmt->execute([$currentUser['id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || !password_verify($old, $row['password_hash'])) {
        http_response_code(400); echo json_encode(['ok' => false, 'error' => 'Password lama salah']); exit;
    }
    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $currentUser['id']]);
    echo json_encode(['ok' => true]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Action tidak dikenal']);