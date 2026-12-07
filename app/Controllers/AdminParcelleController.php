<?php
declare(strict_types=1);
/** Back Office CRUD Parcelles/Cultures : modèle commun au Front Office. */
final class AdminParcelleController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $model = new AdminParcelleModel(database());
        $_SESSION['admin_parcelle_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page, 'title' => $title, 'error' => '',
            'notice' => $_SESSION['admin_parcelle_notice'] ?? '',
            'csrf' => $_SESSION['admin_parcelle_csrf'], 'data' => [],
        ];
        unset($_SESSION['admin_parcelle_notice']);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $receivedCsrf = $_POST['csrf'] ?? null;
            if (!is_string($receivedCsrf) || !hash_equals($context['csrf'], $receivedCsrf)) {
                stopPage(403, 'Formulaire expiré.');
            }
            try {
                $table = InputValidator::choice(InputValidator::post('table'), ['parcelles','cultures'], 'Entité');
                $action = InputValidator::choice(InputValidator::post('action'),
                    ['create','update','archive','restore','delete','delete-active'], 'Action');
                $id = $action === 'create' ? 0 : InputValidator::integer(InputValidator::post('id'), 'Identifiant');
                $data = in_array($action, ['create','update'], true)
                    ? ParcelleInput::validate($table, [
                        'nom' => InputValidator::post('nom'),
                        'superficie' => InputValidator::post('superficie'),
                        'localisation' => InputValidator::post('localisation'),
                        'parcelle_id' => InputValidator::post('parcelle_id'),
                        'plantation' => InputValidator::post('plantation'),
                    ]) : [];
                $owner = $action === 'create' && $table === 'parcelles'
                    ? InputValidator::integer(InputValidator::post('proprietaire_id'), 'Agriculteur') : 0;
                $model->change($table, $action, $id, $data, $owner);
                $_SESSION['admin_parcelle_notice'] = 'Opération enregistrée.';
                redirectPage('admin-exploitations');
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            } catch (PDOException $error) {
                error_log('AdminParcelle: PDOException ['.$error->getCode().']');
                http_response_code(409);
                $context['error'] = 'Modification impossible : références liées ou contrainte de base de données.';
            }
        }
        $context['data'] = [
            'owners' => $model->owners(),
            'parcelles' => $model->parcelles(),
            'cultures' => $model->cultures(),
        ];
        require __DIR__.'/../Views/back/layout.php';
    }
}
