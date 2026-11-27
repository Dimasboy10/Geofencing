<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');
if (!current_user() || current_user()['role'] !== 'guru') { http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Unauthorized']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'message'=>'Method not allowed']); exit; }

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$type = $input['type'] ?? '';
$lat = isset($input['lat']) ? (float)$input['lat'] : null;
$lng = isset($input['lng']) ? (float)$input['lng'] : null;
if (!in_array($type, ['masuk','pulang'], true) || $lat === null || $lng === null) {
    http_response_code(422); echo json_encode(['ok'=>false,'message'=>'Data tidak lengkap.']); exit;
}
$cfg = school_settings();
$sekolah = $cfg['sekolah']; $jadwal = $cfg['jadwal'];
$distance = haversine($lat, $lng, (float)$sekolah['latitude'], (float)$sekolah['longitude']);
$inside = $distance <= (float)$sekolah['radius_meter'];
if (!$inside) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'message'=>'Anda berada di luar area sekolah. Absensi ditolak.','distance'=>round($distance,2),'inside'=>false]); exit;
}

$userId = current_user()['id'];
$tanggal = today_date();
$now = now_time();
$stmt = db()->prepare('SELECT * FROM absensi WHERE user_id=? AND tanggal=?');
$stmt->execute([$userId, $tanggal]);
$row = $stmt->fetch();

if ($type === 'masuk') {
    if ($row && $row['jam_masuk']) { echo json_encode(['ok'=>false,'message'=>'Anda sudah melakukan absensi masuk hari ini.']); exit; }
    $status = ($now <= $jadwal['jam_masuk']) ? 'Tepat Waktu' : 'Terlambat';
    if ($row) {
        $upd = db()->prepare('UPDATE absensi SET jam_masuk=?, lat_masuk=?, lng_masuk=?, jarak_masuk=?, status_masuk=? WHERE id=?');
        $upd->execute([$now,$lat,$lng,$distance,$status,$row['id']]);
    } else {
        $ins = db()->prepare('INSERT INTO absensi (user_id,tanggal,jam_masuk,lat_masuk,lng_masuk,jarak_masuk,status_masuk) VALUES (?,?,?,?,?,?,?)');
        $ins->execute([$userId,$tanggal,$now,$lat,$lng,$distance,$status]);
    }
    echo json_encode(['ok'=>true,'message'=>"Absensi masuk berhasil ($status).",'distance'=>round($distance,2),'time'=>$now,'status'=>$status]);
    exit;
}

if ($type === 'pulang') {
    if (!$row || !$row['jam_masuk']) { echo json_encode(['ok'=>false,'message'=>'Anda belum melakukan absensi masuk hari ini.']); exit; }
    if ($row['jam_pulang']) { echo json_encode(['ok'=>false,'message'=>'Anda sudah melakukan absensi pulang hari ini.']); exit; }
    $status = ($now >= $jadwal['jam_pulang']) ? 'Sesuai Jadwal' : 'Pulang Awal';
    $upd = db()->prepare('UPDATE absensi SET jam_pulang=?, lat_pulang=?, lng_pulang=?, jarak_pulang=?, status_pulang=? WHERE id=?');
    $upd->execute([$now,$lat,$lng,$distance,$status,$row['id']]);
    echo json_encode(['ok'=>true,'message'=>"Absensi pulang berhasil ($status).",'distance'=>round($distance,2),'time'=>$now,'status'=>$status]);
    exit;
}
