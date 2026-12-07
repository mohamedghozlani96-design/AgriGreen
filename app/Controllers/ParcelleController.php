<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ParcelleModel.php';
require_once __DIR__ . '/../Models/ParcellePresentation.php';
require_once __DIR__ . '/../Validation/ParcelleImage.php';

class ParcelleController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $model = new ParcelleModel(database());
        $owner = (int) $_SESSION['user_id'];
        if ($page === 'fiche-media') {
            $this->sendImage($model, $owner);
        }
        if ($method === 'GET' && $page === 'cultures' && isset($_GET['ajouter'])) {
            $parcel = filter_input(INPUT_GET, 'parcelle_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            header('Location: ' . route('ajouter-culture') . ($parcel ? '&parcelle_id=' . $parcel : ''), true, 302);
            exit;
        }

        $_SESSION['module_a_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page, 'title' => $title, 'error' => '', 'form' => [],
            'token' => $_SESSION['module_a_csrf'], 'flash' => $_SESSION['module_a_flash'] ?? '',
        ];
        unset($_SESSION['module_a_flash']);

        if ($method === 'POST') {
            $this->process($context, $model, $owner);
        }

        $archived = $page === 'archives';
        $context['parcelles'] = $model->list('parcelles', $owner, $archived, true);
        $context['cultures'] = $model->list('cultures', $owner, $archived, true);
        require __DIR__ . '/../Views/front/pages/module-a.php';
    }

    private function process(array &$context, ParcelleModel $model, int $owner): void
    {
        $page = $context['page'];
        $action = $this->field('action');
        $table = in_array($page, ['cultures', 'ajouter-culture'], true) || ($page === 'archives' && $this->field('type') === 'cultures')
            ? 'cultures' : 'parcelles';
        $fields = ['nom','superficie','localisation','parcelle_id','plantation','sol','statut','description',
            'recolte','variete','notes','illustration','culture_choix'];
        $context['form'] = array_map(fn(string $field): string => $this->field($field), array_combine($fields, $fields));
        $context['action'] = $action;
        if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
            && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
            http_response_code(413);
            $context['error'] = 'Le téléchargement dépasse la taille autorisée par le serveur.';
            return;
        }
        if (!hash_equals($context['token'], $this->field('csrf'))) {
            http_response_code(403);
            $context['error'] = 'Le formulaire a expiré. Rechargez la page.';
            return;
        }

        try {
            $actions = match ($page) {
                'archives' => ['restore', 'delete'],
                'ajouter-parcelle', 'ajouter-culture' => ['create'],
                'parcelles' => ['update', 'archive', 'delete-active'],
                'cultures' => ['create', 'update', 'archive', 'delete-active'],
                default => [],
            };
            if (!in_array($action, $actions, true)) {
                throw new DomainException('Action inconnue.');
            }
            $editing = in_array($action, ['create', 'update'], true);
            $input = $context['form'];
            $cropPicker = $table === 'cultures' && ($page === 'ajouter-culture' || array_key_exists('culture_choix', $_POST));
            if ($editing && $cropPicker) {
                $input['nom'] = ParcellePresentation::cropName($input['culture_choix'], $input['nom']);
            }
            $data = $editing ? ParcelleInput::validate($table, $input) : [];
            $presentation = null;
            $images = [];
            if ($editing && ($this->field('presentation') === '1' || $cropPicker)) {
                $presentation = ParcellePresentation::input($table, $input, $cropPicker && $action === 'create');
                $slots = $table === 'parcelles'
                    ? ['photo' => 'Photo de la parcelle', 'carte' => 'Carte de la parcelle']
                    : ['photo' => 'Photo de la culture'];
                foreach ($slots as $slot => $label) {
                    $image = ParcelleImage::read($_FILES[$slot] ?? null, $label);
                    if ($image !== null || $this->field('retirer_' . $slot) === '1') {
                        $images[$slot] = $image;
                    }
                }
            }

            $id = filter_var($this->field('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $id = $model->change($table, $action, $id ?: 0, $owner, $data, $presentation, $images);
            $_SESSION['module_a_flash'] = match ($action) {
                'archive' => 'Élément archivé.',
                'restore' => 'Élément restauré.',
                'delete', 'delete-active' => $table === 'cultures' ? 'Culture supprimée.' : 'Parcelle supprimée.',
                default => 'Modification enregistrée.',
            };
            if ($page === 'ajouter-parcelle' && ($_GET['retour'] ?? '') === 'culture') {
                header('Location: ' . route('ajouter-culture') . '&parcelle_id=' . $id, true, 303);
                exit;
            }
            $destination = route(match ($page) {
                'ajouter-parcelle' => 'parcelles',
                'ajouter-culture' => 'cultures',
                default => $page,
            });
            if ($editing && $presentation !== null) {
                $destination .= '&id=' . $id;
            }
            header('Location: ' . $destination, true, 303);
            exit;
        } catch (DomainException $error) {
            http_response_code(422);
            $context['error'] = $error->getMessage();
        } catch (PDOException $error) {
            $driverCode = (int) ($error->errorInfo[1] ?? 0);
            if (in_array($driverCode, [1153, 2006], true)) {
                http_response_code(422);
                $context['error'] = 'L’image dépasse la taille maximale acceptée par MySQL. Choisissez une image plus légère.';
                return;
            }
            if (!in_array($action, ['delete', 'delete-active'], true) || $driverCode !== 1451) {
                throw $error;
            }
            http_response_code(409);
            $context['error'] = str_contains((string) ($error->errorInfo[2] ?? ''), 'irrigation_plans')
                ? 'Supprimez ou déplacez les plans d’irrigation associés avant de supprimer cette parcelle.'
                : 'Supprimez ou déplacez les éléments liés avant de continuer.';
        }
    }

    private function sendImage(ParcelleModel $model, int $owner): never
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $kind = $_GET['type'] ?? null;
        $image = $id && is_string($kind) ? $model->image($kind, $id, $owner) : null;
        if (!$image || !in_array($image['mime'], ParcelleImage::TYPES, true)) {
            http_response_code(404);
            exit;
        }
        session_write_close();
        header('Content-Type: ' . $image['mime']);
        header('Content-Length: ' . strlen($image['bytes']));
        header('Cache-Control: private, no-store');
        echo $image['bytes'];
        exit;
    }

    private function field(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) && !str_contains($value, chr(0)) ? trim($value) : '';
    }
}
