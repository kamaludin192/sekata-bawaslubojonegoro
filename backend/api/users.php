<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("
        SELECT id, nip, nama_lengkap, jabatan, email, role, is_active
        FROM users
        ORDER BY FIELD(role, 'Master', 'Admin', 'User'), id ASC
    ");
    echo json_encode(['status' => 'ok', 'data' => $stmt->fetchAll()]);
    exit;
}

if ($method === 'POST') {
    $user = requireAuth(['Master', 'Admin']);
    $input = json_decode(file_get_contents('php://input'), true);
    if (!verifyCsrfToken($input['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Token CSRF tidak valid']);
        exit;
    }

    $action = $input['action'] ?? 'create';
    if ($action === 'toggle_status') {
        $targetId = (int)$input['user_id'];
        $targetStmt = $pdo->prepare("SELECT role, is_active FROM users WHERE id = ?");
        $targetStmt->execute([$targetId]);
        $target = $targetStmt->fetch();
        if (!$target) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Akun tidak ditemukan.']);
            exit;
        }
        if ($target['role'] === 'Admin' && (int)$target['is_active'] === 0) {
            $activeAdminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Admin' AND is_active = 1")->fetchColumn();
            if ($activeAdminCount >= 1) {
                http_response_code(400);
                echo json_encode(['status' => 'error', 'message' => 'Sesuai ketentuan kelembagaan, hanya boleh ada 1 Administrator aktif.']);
                exit;
            }
        }
        $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?")->execute([$targetId]);
        echo json_encode(['status' => 'ok', 'message' => 'Status akun diperbarui']);
        exit;
    }

    $role = $input['role'] ?? 'User';
    if (!in_array($role, ['Master', 'Admin', 'User'], true)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Peran hanya boleh Master, Admin, atau User.']);
        exit;
    }

    if ($role === 'Admin') {
        $activeAdminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Admin' AND is_active = 1")->fetchColumn();
        if ($activeAdminCount >= 1) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Administrator hanya satu orang. Nonaktifkan Admin lama terlebih dahulu jika ingin mengganti.']);
            exit;
        }
    }

    $hash = password_hash($input['password'] ?? 'Bawaslu2026!', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("
        INSERT INTO users (nip, nama_lengkap, jabatan, email, password_hash, role)
        VALUES (:nip, :nama, :jabatan, :email, :hash, :role)
    ");
    $stmt->execute([
        ':nip' => $input['nip'] ?? null,
        ':nama' => $input['nama_lengkap'],
        ':jabatan' => $input['jabatan'] ?? 'Staf Pelaksana',
        ':email' => $input['email'],
        ':hash' => $hash,
        ':role' => $role
    ]);
    echo json_encode(['status' => 'ok', 'message' => 'Akun pengguna baru berhasil ditambahkan']);
    exit;
}
