<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$pageTitle = 'Pengaturan Jam Kerja'; $active = 'jadwal';
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $masuk = $_POST['jam_masuk'] ?? '07:00';
    $pulang = $_POST['jam_pulang'] ?? '15:00';
    $pdo->prepare("UPDATE jadwal SET jam_masuk=?, jam_pulang=? WHERE id=1")->execute([$masuk,$pulang]);
    flash('success','Jam kerja berhasil diperbarui.');
    redirect('/admin/jadwal.php');
}
$j = $pdo->query("SELECT * FROM jadwal WHERE id=1")->fetch();
$success = flash('success');
include __DIR__ . '/../includes/header.php';
?>
<?php if ($success): ?><div class="alert success"><?= e($success) ?></div><?php endif; ?>
<div class="card card-pad" style="max-width:720px">
  <div class="card-head"><h3>Jam Masuk dan Pulang</h3></div>
  <form method="post" class="form-grid">
    <label class="field"><span>Jam Masuk</span><input type="time" name="jam_masuk" required value="<?= e(substr($j['jam_masuk'],0,5)) ?>"></label>
    <label class="field"><span>Jam Pulang</span><input type="time" name="jam_pulang" required value="<?= e(substr($j['jam_pulang'],0,5)) ?>"></label>
    <div class="full"><button class="btn primary" type="submit"><i class="fa-solid fa-save"></i> Simpan Jadwal</button></div>
  </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>