<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['kepala_sekolah']);
$pageTitle = 'Dashboard Kepala Sekolah'; $active = 'dashboard';
$pdo = db(); $today = today_date();
$totalGuru = $pdo->query("SELECT COUNT(*) c FROM users WHERE role='guru'")->fetch()['c'];
$hadirStmt = $pdo->prepare("SELECT COUNT(*) c FROM absensi WHERE tanggal=? AND jam_masuk IS NOT NULL"); $hadirStmt->execute([$today]); $hadir=$hadirStmt->fetch()['c'];
$belum = max(0,$totalGuru-$hadir);
$rows = $pdo->prepare("SELECT u.nama, g.nip, a.jam_masuk, a.jam_pulang, a.status_masuk FROM users u LEFT JOIN guru g ON g.user_id=u.id LEFT JOIN absensi a ON a.user_id=u.id AND a.tanggal=? WHERE u.role='guru' ORDER BY u.nama");
$rows->execute([$today]); $rows=$rows->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-3">
  <div class="card stat"><div class="stat-icon blue"><i class="fa-solid fa-users"></i></div><div><div class="stat-label">Total Guru</div><div class="stat-value"><?= e($totalGuru) ?></div></div></div>
  <div class="card stat"><div class="stat-icon green"><i class="fa-solid fa-user-check"></i></div><div><div class="stat-label">Hadir Hari Ini</div><div class="stat-value"><?= e($hadir) ?></div></div></div>
  <div class="card stat"><div class="stat-icon orange"><i class="fa-solid fa-user-xmark"></i></div><div><div class="stat-label">Belum Hadir</div><div class="stat-value"><?= e($belum) ?></div></div></div>
</div>
<div class="card mt-2">
  <div class="card-pad card-head"><h3>Ringkasan Kehadiran Hari Ini</h3></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Nama</th><th>NIP</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach($rows as $r): $st = $r['jam_masuk'] ? ($r['status_masuk'] ?: 'Hadir') : 'Belum Hadir'; ?>
      <tr>
        <td><?= e($r['nama']) ?></td><td><?= e($r['nip']?:'-') ?></td><td><?= e($r['jam_masuk']?:'-') ?></td><td><?= e($r['jam_pulang']?:'-') ?></td>
        <td><span class="badge <?= $r['jam_masuk']?'ok':'no' ?>"><?= e($st) ?></span></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>