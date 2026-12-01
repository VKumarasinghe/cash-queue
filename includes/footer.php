<?php $public = $public ?? false; ?>
<?php if (!$public): ?>
  </main>
  <footer class="app-footer">&copy; <?= date('Y') ?> Cash Queue &middot; <?= e(APP_TAGLINE) ?></footer>
</div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($useCharts)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= url('assets/js/charts.js') ?>"></script>
<?php endif; ?>
<script src="<?= url('assets/js/app.js') ?>"></script>
<script src="<?= url('assets/js/validation.js') ?>"></script>
</body>
</html>
