<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['guru']);
$pageTitle = 'Dashboard Guru'; $active = 'dashboard';
$uid = current_user()['id'];
$cfg = school_settings(); $s = $cfg['sekolah']; $j = $cfg['jadwal'];
$today = today_date();
$stmt = db()->prepare("SELECT * FROM absensi WHERE user_id=? AND tanggal=?"); $stmt->execute([$uid,$today]); $att = $stmt->fetch();
$month = date('Y-m');
$stmt = db()->prepare("SELECT COUNT(*) c FROM absensi WHERE user_id=? AND DATE_FORMAT(tanggal,'%Y-%m')=? AND jam_masuk IS NOT NULL"); $stmt->execute([$uid,$month]); $hadirBulan = $stmt->fetch()['c'];
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4">
  <div class="card stat"><div class="stat-icon blue"><i class="fa-solid fa-calendar-check"></i></div><div><div class="stat-label">Tanggal</div><div class="stat-value" style="font-size:1.1rem" id="realtimeDate"></div></div></div>
  <div class="card stat"><div class="stat-icon green"><i class="fa-solid fa-clock"></i></div><div><div class="stat-label">Jam Sekarang</div><div class="stat-value" id="realtimeClock">--:--:--</div></div></div>
  <div class="card stat"><div class="stat-icon orange"><i class="fa-solid fa-right-to-bracket"></i></div><div><div class="stat-label">Masuk Hari Ini</div><div class="stat-value" style="font-size:1.4rem"><?= e($att['jam_masuk'] ?? '-') ?></div></div></div>
  <div class="card stat"><div class="stat-icon navy"><i class="fa-solid fa-chart-simple"></i></div><div><div class="stat-label">Hadir Bulan Ini</div><div class="stat-value"><?= e($hadirBulan) ?></div></div></div>
</div>
<div class="grid grid-2 mt-2">
  <div class="card card-pad">
    <div class="card-head"><h3>Informasi Akun</h3></div>
    <div class="info-list">
      <div class="info-item"><span class="k">Nama</span><span class="v"><?= e(current_user()['nama']) ?></span></div>
      <div class="info-item"><span class="k">Username</span><span class="v"><?= e(current_user()['username']) ?></span></div>
      <div class="info-item"><span class="k">Jam Masuk</span><span class="v"><?= e(substr($j['jam_masuk'],0,5)) ?></span></div>
      <div class="info-item"><span class="k">Jam Pulang</span><span class="v"><?= e(substr($j['jam_pulang'],0,5)) ?></span></div>
    </div>
  </div>
  <div class="card card-pad">
    <div class="card-head"><h3>Status Hari Ini</h3><a class="btn primary btn-sm" href="<?= BASE_URL ?>/guru/absensi.php">Buka Absensi</a></div>
    <div class="info-list">
      <div class="info-item"><span class="k">Status Masuk</span><span class="v"><span class="badge <?= ($att['status_masuk']??'')==='Tepat Waktu'?'ok':(($att['status_masuk']??'')?'wait':'no') ?>"><?= e($att['status_masuk'] ?? 'Belum Absen') ?></span></span></div>
      <div class="info-item"><span class="k">Status Pulang</span><span class="v"><span class="badge <?= ($att['status_pulang']??'')==='Sesuai Jadwal'?'ok':(($att['status_pulang']??'')?'wait':'no') ?>"><?= e($att['status_pulang'] ?? 'Belum Absen') ?></span></span></div>
      <div class="info-item"><span class="k">Lokasi Sekolah</span><span class="v"><?= e($s['nama_sekolah']) ?></span></div>
      <div class="info-item"><span class="k">Radius</span><span class="v"><?= e($s['radius_meter']) ?> m</span></div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>