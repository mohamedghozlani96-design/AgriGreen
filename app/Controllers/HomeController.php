<?php
declare(strict_types=1);

class HomeController extends BaseController
{
    protected function data(string $page): array
    {
        $data = parent::data($page);
        if ($page === 'agriculteur') {
            $farm = new ParcelleModel(database());
            foreach (['parcelles', 'cultures'] as $table) {
                $data[$table] = $farm->list($table, (int) $_SESSION['user_id'], false);
            }
            $team = new TeamModuleModel(database());
            $data['plans'] = $team->rows('irrigation',(int)$_SESSION['user_id']);
            $data['depenses'] = $team->rows('depenses',(int)$_SESSION['user_id']);
            $data['equipements'] = $team->rows('equipements',(int)$_SESSION['user_id']);
        }
        return $data;
    }
}
