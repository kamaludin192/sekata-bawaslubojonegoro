<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $ta = (int)($_GET['ta'] ?? 2026);
    $stmt = $pdo->prepare("
        SELECT *
        FROM program_kerja
        WHERE tahun_anggaran = ?
        ORDER BY id ASC
    ");
    $stmt->execute([$ta]);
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
    if ($action === 'update_progress') {
        $capaian = max(0, min(100, (int)($input['capaian_persen'] ?? 0)));
        $stmt = $pdo->prepare("
            UPDATE program_kerja
            SET capaian_persen = :capaian, status_program = :status, keterangan = :ket
            WHERE id = :id
        ");
        $stmt->execute([
            ':capaian' => $capaian,
            ':status' => $input['status_program'] ?? 'BERJALAN',
            ':ket' => $input['keterangan'] ?? null,
            ':id' => (int)$input['id']
        ]);
        echo json_encode(['status' => 'ok', 'message' => 'Capaian program diperbarui']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO program_kerja (tahun_anggaran, kode_program, nama_program, penanggung_jawab, target_output, capaian_persen, status_program, keterangan)
        VALUES (:ta, :kode, :nama, :pj, :target, :capaian, :status, :ket)
    ");
    $stmt->execute([
        ':ta' => (int)($input['tahun_anggaran'] ?? 2026),
        ':kode' => $input['kode_program'],
        ':nama' => $input['nama_program'],
        ':pj' => $input['penanggung_jawab'] ?? 'Pimpinan Bawaslu',
        ':target' => $input['target_output'] ?? '-',
        ':capaian' => max(0, min(100, (int)($input['capaian_persen'] ?? 0))),
        ':status' => $input['status_program'] ?? 'BERJALAN',
        ':ket' => $input['keterangan'] ?? null
    ]);
    echo json_encode(['status' => 'ok', 'message' => 'Program kerja kelembagaan berhasil ditambahkan']);
    exit;
}
