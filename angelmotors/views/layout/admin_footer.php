    </div>
  </div>
</div>
<?php if (!empty($GLOBALS['__maps'])): ?><script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js" defer></script><?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/viewer3d.js')) ?>" defer></script>
</body>
</html>
<?php clear_old_input(); ?>
