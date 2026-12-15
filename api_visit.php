<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$rawWa = preg_replace('/\D/', '', trim($input['wa'] ?? ''));
$rawTo = trim($input['to'] ?? '');

// Buat/ambil ID unik pengunjung di cookie selama 30 hari
if (!empty($_COOKIE['visitor_uid'])) {
    $visitorUid = preg_replace('/[^a-zA-Z0-9]/', '', $_COOKIE['visitor_uid']);
} else {
    $visitorUid = bin2hex(random_bytes(12));
    setcookie('visitor_uid', $visitorUid, time() + (86400 * 30), '/');
}

// Prioritas kunci deteksi: Nomor WhatsApp -> Parameter ?to -> Cookie Visitor UID
if ($rawWa !== '') {
    $visitorKey = 'wa_' . $rawWa;
} elseif ($rawTo !== '') {
    $visitorKey = 'to_' . mb_strtolower($rawTo);
} else {
    $visitorKey = 'uid_' . $visitorUid;
}

// Cek apakah pengunjung ini sudah pernah mengisi RSVP sebelumnya (berdasarkan No. WA atau Cookie)
$matchedName   = null;
$matchedStatus = 'Belum RSVP';

if ($rawWa !== '') {
    $stmtRsvp = $pdo->prepare("SELECT nama_tamu, status_kehadiran FROM rsvp_ucapan WHERE REPLACE(REPLACE(no_whatsapp, '-', ''), ' ', '') LIKE :wa ORDER BY id DESC LIMIT 1");
    $stmtRsvp->execute([':wa' => '%' . substr($rawWa, -8)]);
    if ($found = $stmtRsvp->fetch()) {
        $matchedName   = $found['nama_tamu'];
        $matchedStatus = 'Sudah RSVP (' . $found['status_kehadiran'] . ')';
    }
} elseif (!empty($_COOKIE['guest_rsvp_name'])) {
    $matchedName   = trim($_COOKIE['guest_rsvp_name']);
    $matchedStatus = 'Sudah RSVP';
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO visitor_logs (visitor_key, no_whatsapp, nama_tamu, status_rsvp, visit_count)
        VALUES (:vkey, :wa, :nama, :status, 1)
        ON DUPLICATE KEY UPDATE
            no_whatsapp = COALESCE(NULLIF(VALUES(no_whatsapp), ''), no_whatsapp),
            nama_tamu = COALESCE(VALUES(nama_tamu), nama_tamu),
            status_rsvp = IF(VALUES(nama_tamu) IS NOT NULL, VALUES(status_rsvp), status_rsvp),
            visit_count = visit_count + 1,
            last_visited_at = CURRENT_TIMESTAMP
    ");

    $stmt->execute([
        ':vkey'   => $visitorKey,
        ':wa'     => $rawWa !== '' ? $rawWa : null,
        ':nama'   => $matchedName,
        ':status' => $matchedStatus
    ]);

    // Ambil data terbaru dari visitor_logs untuk dikembalikan ke halaman
    $stmtGet = $pdo->prepare("SELECT nama_tamu, no_whatsapp, status_rsvp FROM visitor_logs WHERE visitor_key = :vkey LIMIT 1");
    $stmtGet->execute([':vkey' => $visitorKey]);
    $currentLog = $stmtGet->fetch();

    echo json_encode([
        'success'     => true,
        'visitor_key' => $visitorKey,
        'nama_tamu'   => $currentLog['nama_tamu'] ?? null,
        'no_whatsapp' => $currentLog['no_whatsapp'] ?? null,
        'status_rsvp' => $currentLog['status_rsvp'] ?? 'Belum RSVP'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false]);
}