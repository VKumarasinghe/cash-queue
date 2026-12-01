<?php
// Renders and clears flash notifications
$icons = ['success' => 'check-circle-fill', 'danger' => 'x-octagon-fill', 'warning' => 'exclamation-triangle-fill', 'info' => 'info-circle-fill'];
if (!empty($_SESSION['flash'])):
    foreach ($_SESSION['flash'] as $f): ?>
<div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show cq-alert" role="alert">
  <i class="bi bi-<?= $icons[$f['type']] ?? 'info-circle-fill' ?> me-2"></i><?= e($f['message']) ?>
  <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endforeach; unset($_SESSION['flash']); endif; ?>
