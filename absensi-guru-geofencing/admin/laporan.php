<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pageTitle = 'Laporan Absensi'; $active = 'laporan';
$pdo = db();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$stmt = $pdo->prepare("SELECT a.*, u.nama, u.username, g.nip FROM absensi a JOIN users u ON u.id=a.user_id LEFT JOIN guru g ON g.user_id=u.id WHERE a.tanggal BETWEEN ? AND ? ORDER BY a.tanggal DESC, u.nama");
$stmt->execute([$from,$to]); $rows = $stmt->fetchAll();
include __DIR__ . '/../includes/header.php';
?>
<div class="card card-pad">
  <div class="card-head"><h3>Laporan Absensi</h3><button class="btn ghost btn-sm no-print" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak</button></div>
  <form class="toolbar no-print" method="get">
    <label class="field"><span>Dari</span><input type="date" name="from" value="<?= e($from) ?>"></label>
    <label class="field"><span>Sampai</span><input type="date" name="to" value="<?= e($to) ?>"></label>
    <label class="field"><span>&nbsp;</span><button class="btn primary" type="submit">Tampilkan</button></label>
  </form>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Tanggal</th><th>Nama</th><th>NIP</th><th>Masuk</th><th>Pulang</th><th>Status Masuk</th><th>Status Pulang</th></tr></thead>
    <tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="empty">Tidak ada data.</td></tr><?php endif; ?>
      <?php foreach($rows as $r): ?>
      <tr>
        <td><?= e($r['tanggal']) ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['nip']?:'-') ?></td>
        <td><?= e($r['jam_masuk']?:'-') ?></td><td><?= e($r['jam_pulang']?:'-') ?></td>
        <td><?= e($r['status_masuk']?:'-') ?></td><td><?= e($r['status_pulang']?:'-') ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>