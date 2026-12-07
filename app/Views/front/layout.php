<?php
$page = $context['page'];
$title = $context['title'];
$view = __DIR__ . '/pages/' . $file . '.php';
if ($page !== 'accueil') {
    $admin = false;
    require __DIR__ . '/../workspace/layout.php';
    return;
}
$includes = __DIR__ . '/includes/stitch';
?>
<!doctype html>
<html lang="fr" class="scroll-smooth">
<head><?php require_once $includes . '/head.php'; ?></head>
<body class="bg-surface font-body-md text-on-surface antialiased selection:bg-secondary-container selection:text-on-secondary-container">
<?php
require_once $includes . '/ambient.php';
require_once $includes . '/navbar.php';
require_once $view;
require_once $includes . '/footer.php';
require_once $includes . '/scripts.php';
?>
</body>
</html>
