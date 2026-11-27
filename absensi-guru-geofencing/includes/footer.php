  </section></main></div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
<?php if (!empty($extraScripts)) foreach ($extraScripts as $s): ?><script src="<?= BASE_URL . $s ?>"></script><?php endforeach; ?>
</body></html>
