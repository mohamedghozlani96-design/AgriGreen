<?php
declare(strict_types=1);

final class AdminController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $context = ['page' => $page, 'title' => $title, 'data' => DemoData::all(), 'error' => '', 'notice' => $_SESSION['admin_notice'] ?? ''];
        unset($_SESSION['admin_notice']);
        $adminPages = ['admin-articles', 'admin-annonces', 'admin-categories'];
        if (in_array($page, $adminPages, true)) {
            $_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));
            $context['csrf'] = $_SESSION['admin_csrf'];
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $token = $_POST['csrf'] ?? '';
                if (!is_string($token) || !hash_equals($_SESSION['admin_csrf'], $token)) {
                    stopPage(403, 'Formulaire expiré.');
                }
                $get = static fn(string $key): string => InputValidator::post($key);
                try {
                    $action = $get('action');
                    $id = $action === 'create' ? 0 : InputValidator::integer($get('id'), 'Identifiant');
                    if ($page === 'admin-articles') {
                        (new ArticleModel(database()))->save((int)$_SESSION['user_id'], $action, $id, [
                            'titre' => $get('titre'), 'categorie' => $get('categorie'),
                            'contenu' => $get('contenu'), 'statut' => $get('statut'),
                        ]);
                    } elseif ($page === 'admin-categories') {
                        (new AdminModuleModel(database()))->saveCategory($action, $id, $get('nom'), $get('description'));
                    } else {
                        (new AdminModuleModel(database()))->moderate($action, $id);
                    }
                    $_SESSION['admin_notice'] = 'Modification enregistrée.';
                    redirectPage($page);
                } catch (DomainException $error) {
                    http_response_code(422);
                    $context['error'] = $error->getMessage();
                } catch (PDOException $error) {
                    error_log('Admin: PDOException [' . $error->getCode() . ']');
                    http_response_code(422);
                    $context['error'] = 'Opération impossible : doublon ou données liées.';
                }
            }
        }
        if ($page === 'admin-articles') {
            $context['data']['article_records'] = (new ArticleModel(database()))->all(false);
        } elseif ($page === 'admin-annonces') {
            $context['data']['annonce_records'] = (new AdminModuleModel(database()))->annonces();
        } elseif ($page === 'admin-categories') {
            $model = new AdminModuleModel(database());
            try {
                $search = InputValidator::text(is_string($_GET['q'] ?? null) ? $_GET['q'] : '', 'Recherche', 80, false);
            } catch (DomainException $error) {
                $search = '';
                $context['error'] = $error->getMessage();
            }
            $usage = is_string($_GET['usage'] ?? null) ? $_GET['usage'] : 'all';
            if (!in_array($usage, ['all','used','rare','unused'], true)) $usage = 'all';
            $analytics = $model->categoryAnalytics($search, $usage);
            $context['data']['category_records'] = $analytics['rows'];
            $context['data']['category_stats'] = $analytics['stats'];
            $context['data']['category_filter'] = ['q'=>$search,'usage'=>$usage];
            $context['data']['category_chart'] = array_map(static fn(array $r): array => [
                'label'=>$r['nom'],'total'=>$r['total_amount'],'count'=>$r['expense_count'],
            ],$analytics['all_rows']);
            $context['data']['usage_chart'] = [
                ['label'=>'Utilisées','total'=>$analytics['stats']['used_categories']],
                ['label'=>'Inutilisées','total'=>$analytics['stats']['unused_categories']],
            ];
            if (isset($_GET['category_id'])) {
                try {
                    $categoryId=InputValidator::integer(is_string($_GET['category_id'])?$_GET['category_id']:'','Catégorie');
                    $context['data']['category_detail']=$model->categoryDetails($categoryId);
                    if (!$context['data']['category_detail']) $context['error']='Catégorie introuvable.';
                } catch (DomainException $error) { $context['error']=$error->getMessage(); }
            }
        } elseif ($page === 'admin') {
            $context['data']['parcelle_records'] = (new AdminParcelleModel(database()))->parcelles();
            $context['data']['culture_records'] = (new AdminParcelleModel(database()))->cultures();
            $context['data']['article_records'] = (new ArticleModel(database()))->all(false);
            $context['data']['annonce_records'] = (new AdminModuleModel(database()))->annonces();
            $context['data']['category_records'] = (new AdminModuleModel(database()))->categories();
        }
        require __DIR__ . '/../Views/back/layout.php';
    }
}
