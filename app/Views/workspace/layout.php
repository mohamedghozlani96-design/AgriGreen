<?php
$page = $context['page'];
$title = $context['title'];
$data = $context['data'];
$dashboard = $admin ? 'admin' : 'agriculteur';
$partials = $admin ? __DIR__ . '/../back/partials' : __DIR__ . '/../front/includes';
?>
<!doctype html>
<html lang="fr">
<head><?php require_once $partials . '/head.php'; ?></head>
<body class="workspace" id="haut">
<a class="skip-content" href="#contenu">Aller au contenu</a>
<?php require_once $partials . ($admin ? '/header.php' : '/navbar.php'); ?>
<main class="space-main" id="contenu"><?php require_once $view; ?></main>
<?php require_once $partials . '/footer.php'; require_once $partials . '/scripts.php'; ?>
</body>
</html>
