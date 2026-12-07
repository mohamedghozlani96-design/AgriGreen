<div class="space-options">
<?php foreach ($links as $routeKey => $label): ?>
  <a href="<?= route($routeKey) ?>" <?= $page === $routeKey ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
</div>
