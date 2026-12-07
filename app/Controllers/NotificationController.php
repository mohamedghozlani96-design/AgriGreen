<?php
declare(strict_types=1);

/** JSON endpoint for the authenticated user's notification bell. */
final class NotificationController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        $userId = (int)$_SESSION['user_id'];
        $model = new NotificationModel(database());
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
                if (!is_string($token) || !hash_equals((string)($_SESSION['csrf'] ?? ''), $token)) {
                    http_response_code(403);
                    echo json_encode(['error'=>'Formulaire expiré. Rechargez la page.']);
                    return;
                }
                $action = InputValidator::post('action');
                if ($action === 'mark_all') {
                    $model->markAllRead($userId);
                } elseif ($action === 'mark_read') {
                    $notificationId = InputValidator::integer(InputValidator::post('id'),'Notification');
                    $model->markRead($userId,$notificationId);
                } else {
                    http_response_code(422);
                    echo json_encode(['error'=>'Action inconnue.']);
                    return;
                }
            } else {
                $model->syncBudgetStatus($userId);
            }
            echo json_encode(['items'=>$model->inbox($userId),'unread'=>$model->unreadCount($userId)],
                JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        } catch (Throwable $error) {
            error_log('Notifications endpoint: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['error'=>'Notifications temporairement indisponibles.']);
        }
    }
}
