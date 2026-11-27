<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['guru']);
$pageTitle = 'Riwayat Absensi'; $active = 'riwayat';
$uid = current_user()['id'];
$stmt = db()->prepare("SELECT * FROM absensi WHERE user_id=? ORDER BY tanggal DESC, id DESC LIMIT 60");
$stmt->execute([$uid]); $rows = $stmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-pad">
  <div class="card-head"><h3>Riwayat Absensi Pribadi</h3></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status Masuk</th><th>Status Pulang</th><th>Jarak Masuk</th></tr></thead>
    <tbody>
    <?php if(!$rows): ?><tr><td colspan="6" class="empty">Belum ada riwayat.</td></tr><?php endif; ?>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?= e($r['tanggal']) ?></td>
        <td><?= e($r['jam_masuk']?:'-') ?></td>
        <td><?= e($r['jam_pulang']?:'-') ?></td>
        <td><span class="badge <?= $r['status_masuk']==='Tepat Waktu'?'ok':($r['status_masuk']?'wait':'no') ?>"><?= e($r['status_masuk']?:'-') ?></span></td>
        <td><span class="badge <?= $r['status_pulang']==='Sesuai Jadwal'?'ok':($r['status_pulang']?'wait':'no') ?>"><?= e($r['status_pulang']?:'-') ?></span></td>
        <td><?= $r['jarak_masuk']!==null?e($r['jarak_masuk']).' m':'-' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>