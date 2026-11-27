<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pageTitle = 'Dashboard Admin'; $active = 'dashboard';
$pdo = db();
$totalGuru = $pdo->query("SELECT COUNT(*) c FROM users WHERE role='guru'")->fetch()['c'];
$today = today_date();
$hadir = $pdo->prepare("SELECT COUNT(*) c FROM absensi WHERE tanggal=? AND jam_masuk IS NOT NULL");
$hadir->execute([$today]); $hadir = $hadir->fetch()['c'];
$belum = max(0, $totalGuru - $hadir);
$telat = $pdo->prepare("SELECT COUNT(*) c FROM absensi WHERE tanggal=? AND status_masuk='Terlambat'");
$telat->execute([$today]); $telat = $telat->fetch()['c'];
$recent = $pdo->prepare("SELECT a.*, u.nama FROM absensi a JOIN users u ON u.id=a.user_id WHERE a.tanggal=? ORDER BY a.jam_masuk DESC LIMIT 8");
$recent->execute([$today]); $recent = $recent->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-4">
  <div class="card stat"><div class="stat-icon blue"><i class="fa-solid fa-users"></i></div><div><div class="stat-label">Total Guru</div><div class="stat-value"><?= e($totalGuru) ?></div></div></div>
  <div class="card stat"><div class="stat-icon green"><i class="fa-solid fa-user-check"></i></div><div><div class="stat-label">Hadir Hari Ini</div><div class="stat-value"><?= e($hadir) ?></div></div></div>
  <div class="card stat"><div class="stat-icon orange"><i class="fa-solid fa-user-clock"></i></div><div><div class="stat-label">Belum Hadir</div><div class="stat-value"><?= e($belum) ?></div></div></div>
  <div class="card stat"><div class="stat-icon navy"><i class="fa-solid fa-triangle-exclamation"></i></div><div><div class="stat-label">Terlambat</div><div class="stat-value"><?= e($telat) ?></div></div></div>
</div>
<div class="card mt-2">
  <div class="card-pad card-head"><h3><i class="fa-solid fa-calendar-day"></i> Absensi Hari Ini</h3><a class="btn ghost btn-sm" href="<?= BASE_URL ?>/admin/absensi.php">Lihat Semua</a></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Guru</th><th>Jam Masuk</th><th>Jam Pulang</th><th>Status Masuk</th><th>Jarak</th></tr></thead>
    <tbody>
    <?php if (!$recent): ?><tr><td colspan="5" class="empty">Belum ada absensi hari ini.</td></tr><?php endif; ?>
    <?php foreach ($recent as $r): ?>
      <tr>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['jam_masuk'] ?: '-') ?></td>
        <td><?= e($r['jam_pulang'] ?: '-') ?></td>
        <td><span class="badge <?= $r['status_masuk']==='Tepat Waktu'?'ok':($r['status_masuk']?'wait':'no') ?>"><?= e($r['status_masuk'] ?: 'Belum') ?></span></td>
        <td><?= $r['jarak_masuk'] !== null ? e($r['jarak_masuk']).' m' : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>