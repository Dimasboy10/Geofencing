<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pageTitle = 'Data Absensi Guru'; $active = 'absensi';
$pdo = db();
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
$stmt = $pdo->prepare("SELECT a.*, u.nama, u.username FROM absensi a JOIN users u ON u.id=a.user_id WHERE a.tanggal=? ORDER BY u.nama");
$stmt->execute([$tanggal]); $rows = $stmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-pad">
  <div class="card-head"><h3>Data Absensi</h3></div>
  <form class="toolbar no-print" method="get">
    <label class="field"><span>Tanggal</span><input type="date" name="tanggal" value="<?= e($tanggal) ?>"></label>
    <label class="field"><span>&nbsp;</span><button class="btn primary" type="submit">Filter</button></label>
  </form>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Guru</th><th>Masuk</th><th>Pulang</th><th>Status Masuk</th><th>Status Pulang</th><th>Jarak Masuk</th></tr></thead>
    <tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="empty">Tidak ada data absensi.</td></tr><?php endif; ?>
      <?php foreach($rows as $r): ?>
      <tr>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['jam_masuk'] ?: '-') ?></td>
        <td><?= e($r['jam_pulang'] ?: '-') ?></td>
        <td><span class="badge <?= $r['status_masuk']==='Tepat Waktu'?'ok':($r['status_masuk']?'wait':'no') ?>"><?= e($r['status_masuk']?:'-') ?></span></td>
        <td><span class="badge <?= $r['status_pulang']==='Sesuai Jadwal'?'ok':($r['status_pulang']?'wait':'no') ?>"><?= e($r['status_pulang']?:'-') ?></span></td>
        <td><?= $r['jarak_masuk']!==null?e($r['jarak_masuk']).' m':'-' ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>