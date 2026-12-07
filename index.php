<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/routes.php';
$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'accueil';
if (!isset($routes[$page])) { http_response_code(404); $page = '404'; }
[$zone, $file, $title, $controllerClass] = $routes[$page];
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: script-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('Referrer-Policy: strict-origin-when-cross-origin');
beginSession();
try {
    $public = in_array($page, ['accueil', '404', 'connexion', 'inscription'], true);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $allowed = match (true) {
        $page === 'deconnexion' => ['POST'],
        $controllerClass === 'AdminParcelleController' || $controllerClass === 'AdminIrrigationController' || $controllerClass === 'AdminBudgetController' || $controllerClass === 'UserBudgetController' || $controllerClass === 'NotificationController' || $controllerClass === 'IrrigationController' => ['GET', 'POST'],
        ($controllerClass === 'AdminController' && in_array($page, ['admin-articles','admin-annonces','admin-categories'], true)) || $controllerClass === 'AccountController' || $controllerClass === 'TeamModuleController' || is_subclass_of($controllerClass, 'TeamModuleController') || ($controllerClass === 'ParcelleController' && !in_array($page, ['statistiques', 'fiche-media'], true)) => ['GET', 'POST'],
        default => ['GET'],
    };
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        stopPage(405, 'Méthode indisponible.');
    }
    if (!$public) {
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        if ($page !== 'deconnexion') {
            $roles = $zone === 'back' ? ['admin'] : ['agriculteur', 'user'];
            if (!in_array($account['role'], $roles, true)) {
                stopPage(403, 'Votre rôle ne permet pas d’ouvrir cette page.');
            }
        }
    }
    (new $controllerClass())->render($zone, $file, $title, $page);
} catch (RuntimeException $error) {
    error_log('AgriGreen: ' . get_class($error) . ' [' . $error->getCode() . '] ' . $error->getMessage());
    stopPage(503, 'Service indisponible. Vérifiez la connexion à la base et les migrations.');
}
