<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    echo json_encode([
        'status' => 'ok',
        'csrf_token' => generateCsrfToken(),
        'user' => $_SESSION['user'] ?? null
    ]);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? 'login';

    if ($action === 'logout') {
        session_unset();
        session_destroy();
        echo json_encode(['status' => 'ok', 'message' => 'Berhasil keluar sistem']);
        exit;
    }

    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';

    $stmt = $pdo->prepare("
        SELECT id, nip, nama_lengkap, jabatan, email, password_hash, role, is_active
        FROM users
        WHERE email = :email AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Email atau kata sandi tidak valid.']);
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['last_activity'] = time();
    $_SESSION['user'] = [
        'id' => $user['id'],
        'nama_lengkap' => $user['nama_lengkap'],
        'jabatan' => $user['jabatan'],
        'email' => $user['email'],
        'role' => $user['role']
    ];

    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

    echo json_encode([
        'status' => 'ok',
        'user' => $_SESSION['user'],
        'csrf_token' => generateCsrfToken()
    ]);
    exit;
}
