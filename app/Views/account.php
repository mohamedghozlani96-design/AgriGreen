<!doctype html>
<html lang="fr"><head><?php require __DIR__ . '/workspace/head.php'; ?></head>
<body class="workspace">
<header class="space-bar"><div class="space-bar-inner">
<a class="space-brand" href="<?= route('accueil') ?>"><strong>AgriGreen</strong></a>
<nav class="space-links" aria-label="Navigation du compte">
<?php if ($account): ?>
<a href="<?= route($account['role'] === 'admin' ? 'admin' : 'agriculteur') ?>">Tableau de bord</a>
<form method="post" action="<?= route('deconnexion') ?>"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="outline-btn">Déconnexion</button></form>
<?php else: ?><a href="<?= route('accueil') ?>">Accueil</a><?php endif; ?>
</nav></div></header>
<main class="space-main"><section class="hero"><h1><?= e($title) ?></h1></section>
<?php if ($error): ?><p role="alert" class="sheet"><?= e($error) ?></p><?php endif; ?>
<?php if ($notice): ?><p role="status" class="sheet"><?= e($notice) ?></p><?php endif; ?>
<?php
$form = static function (array $row = []) use ($page, $error): void {
    $login = $page === 'connexion';
    $management = $page === 'admin-utilisateurs';
    $edit = isset($row['id']);
    $action = $edit ? 'update' : 'create';
    if ($error && (!$management || (($_POST['action'] ?? '') === $action && ($_POST['id'] ?? '') === (string) ($row['id'] ?? '')))) {
        foreach (['name', 'email', 'role'] as $key) {
            if (is_string($_POST[$key] ?? null)) {
                $row[$key] = $_POST[$key];
            }
        }
    }
?>
<form method="post" class="sheet" data-validation-kind="<?= $login ? 'login' : 'account' ?>">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<?php if ($management): ?>
<input type="hidden" name="action" value="<?= $action ?>">
<?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>
<?php endif; ?>
<div class="form-grid">
<?php if (!$login): ?><label class="form-control">Identifiant (lettres, chiffres, tiret ou tiret bas)<input name="name" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_\-]{3,50}" required value="<?= e($row['name'] ?? '') ?>"></label><?php endif; ?>
<label class="form-control">Adresse e-mail<input type="email" autocomplete="username" name="email" required maxlength="150" value="<?= e($row['email'] ?? '') ?>"></label>
<label class="form-control"><?= $edit ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe' ?>
<input type="password" name="password" autocomplete="<?= $login ? 'current-password' : 'new-password' ?>" <?= $login ? '' : 'minlength="8"' ?> <?= $edit ? '' : 'required' ?>></label>
<?php if ($management): ?><label class="form-control">Rôle<select name="role" required>
<option value="user">Agriculteur</option><option value="admin" <?= ($row['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrateur</option>
</select></label><?php endif; ?></div>
<button class="primary-btn"><?= $login ? 'Se connecter' : ($edit ? 'Enregistrer' : 'Créer le compte') ?></button>
</form>
<?php }; ?>
<?php if ($admin): ?>
<section class="sheet"><h2>Ajouter un utilisateur</h2><?php $form(); ?></section>
<section class="sheet"><h2>Utilisateurs (<?= count($accounts) ?>)</h2>
<?php foreach ($accounts as $row): ?>
<article class="sheet"><h3><?= e($row['name']) ?></h3><p><?= e($row['email']) ?> · <?= $row['role'] === 'admin' ? 'Administrateur' : 'Agriculteur' ?></p>
<details <?= $error && ($_POST['id'] ?? '') === (string) $row['id'] ? 'open' : '' ?>><summary>Modifier</summary><?php $form($row); ?></details>
<?php if ((int) $row['id'] !== (int) $account['id']): ?><details><summary>Supprimer ce compte</summary><form method="post">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
<button class="danger-btn" name="action" value="delete">Confirmer la suppression</button></form></details><?php endif; ?>
</article><?php endforeach; ?></section>
<?php else: $form(); ?>
<p><a class="outline-btn" href="<?= route($page === 'connexion' ? 'inscription' : 'connexion') ?>"><?= $page === 'connexion' ? 'Créer un compte agriculteur' : 'J’ai déjà un compte' ?></a></p>
<?php endif; ?></main><script src="public/js/validation-rules.js" defer></script><script src="public/js/form-validation.js" defer></script><script src="public/js/custom-select.js" defer></script>
</body></html>
