<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#133320">
<title><?= e($title) ?> · AgriGreen</title>
<link rel="icon" href="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png">
<?php require __DIR__ . '/../front/includes/stitch/fonts.php'; ?>
<link rel="stylesheet" href="public/css/agrigreen.css">
<link rel="stylesheet" href="public/css/espace-stitch.css">
<link rel="stylesheet" href="public/css/custom-select.css">
<?php if (in_array($page ?? '', ['irrigation', 'admin-irrigation'], true)): ?>
<link rel="stylesheet" href="public/css/irrigation.css">
<?php endif; ?>
<?php if (in_array(($page ?? ''), ['admin-budget', 'budget-depenses'], true)): ?>
<link rel="stylesheet" href="public/css/budget.css">
<?php endif; ?>
<?php if (($page ?? '') === 'admin-categories'): ?>
<link rel="stylesheet" href="public/css/category-dashboard.css">
<?php endif; ?>
<link rel="stylesheet" href="public/css/form-validation.css">
<link rel="stylesheet" href="public/css/notifications.css">
