<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/security.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $ta = (int)($_GET['ta'] ?? 2026);
    $stmt = $pdo->prepare("
        SELECT p.*, u.nama_lengkap AS pelaksana_nama, u.email AS pelaksana_email
        FROM keputusan_pleno p
        JOIN users u ON p.pelaksana_id = u.id
        WHERE p.tahun_anggaran = ?
        ORDER BY p.tenggat_waktu ASC
    ");
    $stmt->execute([$ta]);
    echo json_encode(['status' => 'ok', 'data' => $stmt->fetchAll()]);
    exit;
}

if ($method === 'POST') {
    $user = requireAuth(['Master', 'Admin', 'User']);
    $input = json_decode(file_get_contents('php://input'), true);
    if (!verifyCsrfToken($input['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Token CSRF tidak valid']);
        exit;
    }

    $action = $input['action'] ?? 'create';

    if ($action === 'complete') {
        $stmt = $pdo->prepare("
            UPDATE keputusan_pleno
            SET status_tindak_lanjut = 'SELESAI', lampiran_bukti = :bukti, catatan_penyelesaian = :catatan
            WHERE id = :id
        ");
        $stmt->execute([
            ':bukti' => $input['lampiran_bukti'] ?? null,
            ':catatan' => $input['catatan_penyelesaian'] ?? '',
            ':id' => (int)$input['pleno_id']
        ]);
        echo json_encode(['status' => 'ok', 'message' => 'Tindak lanjut instruksi pleno diselesaikan']);
        exit;
    }

    if (!in_array($user['role'], ['Master', 'Admin'], true)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Hanya Master atau Admin yang dapat menetapkan keputusan pleno.']);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO keputusan_pleno (kode_pleno, tahun_anggaran, notulen_id, asal_usulan, nomor_sidang, tanggal_rapat, isi_keputusan, pelaksana_id, tenggat_waktu, status_tindak_lanjut)
        VALUES (:kode, :ta, :notulen_id, :asal, :sidang, :tgl_rapat, :isi, :pelaksana_id, :tenggat, 'PROSES')
    ");
    $stmt->execute([
        ':kode' => $input['kode_pleno'],
        ':ta' => (int)($input['tahun_anggaran'] ?? 2026),
        ':notulen_id' => !empty($input['notulen_id']) ? (int)$input['notulen_id'] : null,
        ':asal' => $input['asal_usulan'] ?? 'Arahan Langsung Pimpinan',
        ':sidang' => $input['nomor_sidang'] ?? 'Pleno Rutin #43/2026',
        ':tgl_rapat' => date('Y-m-d'),
        ':isi' => $input['isi_keputusan'],
        ':pelaksana_id' => (int)$input['pelaksana_id'],
        ':tenggat' => $input['tenggat_waktu']
    ]);

    echo json_encode(['status' => 'ok', 'message' => 'Keputusan pleno berhasil dimasukkan ke register']);
    exit;
}
