<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../config.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT id, nama_tamu, status_kehadiran, jumlah_tamu, ucapan, created_at FROM rsvp_ucapan ORDER BY id DESC");
    $data = $stmt->fetchAll();
    echo json_encode(['success' => true, 'total' => count($data), 'data' => $data]);
    exit;
}

if ($method === 'POST') {
    $input      = json_decode(file_get_contents('php://input'), true);
    $nama       = trim($input['nama'] ?? '');
    $phone      = trim($input['phone'] ?? '');
    $status     = trim($input['status'] ?? 'Hadir');
    $jumlah     = trim($input['jumlah'] ?? '1 Orang');
    $ucapan     = trim($input['ucapan'] ?? '');
    $visitorKey = trim($input['visitor_key'] ?? '');

    if ($nama === '' || $ucapan === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nama lengkap dan ucapan wajib diisi.']);
        exit;
    }

    $allowedStatus = ['Hadir', 'InsyaAllah Hadir', 'Berhalangan'];
    if (!in_array($status, $allowedStatus, true)) $status = 'Hadir';

    $nama   = mb_substr($nama, 0, 100);
    $phone  = $phone !== '' ? mb_substr($phone, 0, 25) : null;
    $jumlah = mb_substr($jumlah, 0, 30);
    $ucapan = mb_substr($ucapan, 0, 1000);
    $cleanDigits = $phone ? preg_replace('/\D/', '', $phone) : '';

    try {
        $stmt = $pdo->prepare("
            INSERT INTO rsvp_ucapan (nama_tamu, no_whatsapp, status_kehadiran, jumlah_tamu, ucapan)
            VALUES (:nama, :phone, :status, :jumlah, :ucapan)
        ");
        $stmt->execute([
            ':nama'   => $nama,
            ':phone'  => $phone,
            ':status' => $status,
            ':jumlah' => $jumlah,
            ':ucapan' => $ucapan
        ]);

        // Simpan nama tamu ke cookie agar saat refresh tetap muncul di bagian "Tamu Undangan:"
        setcookie('guest_rsvp_name', $nama, time() + (86400 * 30), '/');

        // Sinkronkan nama RSVP & No. HP ke tabel Riwayat Kunjungan Tamu (visitor_logs)
        $statusLabel = 'Sudah RSVP (' . $status . ')';
        if ($visitorKey !== '') {
            $stmtSync = $pdo->prepare("
                UPDATE visitor_logs
                SET nama_tamu = :nama,
                    no_whatsapp = COALESCE(NULLIF(:wa, ''), no_whatsapp),
                    status_rsvp = :st
                WHERE visitor_key = :vkey
            ");
            $stmtSync->execute([
                ':nama' => $nama,
                ':wa'   => $cleanDigits,
                ':st'   => $statusLabel,
                ':vkey' => $visitorKey
            ]);
        }

        // Jika tamu datang lewat link dengan nomor WA (?wa=...), pastikan baris wa_... juga ikut ter-update
        if ($cleanDigits !== '') {
            $stmtSyncWa = $pdo->prepare("
                INSERT INTO visitor_logs (visitor_key, no_whatsapp, nama_tamu, status_rsvp, visit_count)
                VALUES (:vkey, :wa, :nama, :st, 1)
                ON DUPLICATE KEY UPDATE
                    nama_tamu = VALUES(nama_tamu),
                    no_whatsapp = VALUES(no_whatsapp),
                    status_rsvp = VALUES(status_rsvp)
            ");
            $stmtSyncWa->execute([
                ':vkey' => 'wa_' . $cleanDigits,
                ':wa'   => $cleanDigits,
                ':nama' => $nama,
                ':st'   => $statusLabel
            ]);
        }

        echo json_encode([
            'success'   => true,
            'nama_tamu' => $nama
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data.']);
    }
    exit;
}