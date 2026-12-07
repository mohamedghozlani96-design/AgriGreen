<header class="space-bar">
  <div class="space-bar-inner">
    <a class="space-brand" href="<?= route('accueil') ?>">
      <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="" width="46" height="46">
      <span><strong>AgriGreen</strong><small>Agriculture durable en Tunisie</small></span>
    </a>
    <nav class="space-links" aria-label="Navigation principale">
      <a class="home-link" href="<?= route('accueil') ?>">Accueil public</a>
      <a href="<?= route($dashboard) ?>" <?= $page === $dashboard ? 'aria-current="page"' : '' ?>>Tableau de bord</a>
      <?php if ($admin): ?><a href="<?= route('admin-utilisateurs') ?>">Utilisateurs</a><?php endif; ?>
      <?php if (isset($_SESSION['user_id'])): ?>
      <?php if (!$admin): ?>
      <div class="notification-bell" data-notification-root data-url="<?= e(route('notifications')) ?>" data-csrf="<?= e($_SESSION['csrf']) ?>">
        <button class="notification-trigger" type="button" aria-expanded="false" aria-controls="notification-panel">
          <span aria-hidden="true">🔔</span><span>Notifications</span><span class="notification-count" data-notification-count hidden>0</span>
        </button>
        <section class="notification-panel" id="notification-panel" data-notification-panel hidden aria-label="Mes notifications">
          <div class="notification-panel-head"><strong>Mes notifications</strong><button type="button" class="notification-mark-all" data-mark-all>Tout marquer comme lu</button></div>
          <div data-notification-list><p class="notification-empty">Chargement…</p></div>
        </section>
      </div>
      <?php endif; ?>
      <form method="post" action="<?= route('deconnexion') ?>"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="outline-btn">Déconnexion</button></form>
      <?php endif; ?>
      <details class="space-menu">
        <summary><?= $admin ? 'Administration' : 'Mes modules' ?> <span aria-hidden="true">⌄</span></summary>
        <?php require $partials . '/sidebar.php'; ?>
      </details>
    </nav>
  </div>
</header>
