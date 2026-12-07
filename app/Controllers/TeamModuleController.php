<?php
declare(strict_types=1);
require_once __DIR__.'/../Models/TeamModuleModel.php';
abstract class TeamModuleController extends BaseController {
    protected string $module;
    private function post(string $name): string
    {
        return InputValidator::post($name);
    }

    private function values(string $module): array
    {
        $settings = TeamModuleView::config($module);
        $data = [];
        foreach ($settings['fields'] as $key => [$label, $type, $max]) {
            $value = $this->post($key);
            if ($type === 'date') {
                $value = InputValidator::date($value, $label);
            } elseif ($type === 'number') {
                $value = InputValidator::decimal($value, $label, $key === 'montant', 9, (float)$max);
            } elseif ($type === 'integer') {
                $value = InputValidator::integer($value, $label, 1, (int)$max);
            } elseif ($type === 'parcel') {
                $value = InputValidator::integer($value, $label);
            } elseif (str_starts_with($type, 'select:')) {
                $value = InputValidator::choice($value, explode('|', substr($type, 7)), $label);
            } else {
                $value = InputValidator::text($value, $label, (int)$max);
            }
            $data[$key] = $value;
        }
        return $data;
    }

    public function render(string $zone,string $file,string $title,string $page): void {
        $owner=(int)$_SESSION['user_id'];$m=new TeamModuleModel(database());
        $_SESSION['team_csrf']??=bin2hex(random_bytes(32));
        $context=['page'=>$page,'title'=>$title,'data'=>[],'error'=>'','notice'=>$_SESSION['team_notice']??'','csrf'=>$_SESSION['team_csrf']];
        unset($_SESSION['team_notice']);
        if($_SERVER['REQUEST_METHOD']==='POST'){
          $sentToken = $_POST['csrf'] ?? null;
          if (!is_string($sentToken) || !hash_equals($_SESSION['team_csrf'], $sentToken)) {
              stopPage(403, 'Formulaire expiré.');
          }
          try {
            $action = $this->post('action');
            $needsId = in_array($action, ['update','delete','child_update','child_delete','cancel','accept','reject'], true);
            $id = $needsId ? InputValidator::integer($this->post('id'), 'Identifiant') : 0;
            if(in_array($action,['child_create','child_update','child_delete'],true)){
                $type=match($this->module){'irrigation'=>'arrosages','equipements'=>'maintenances',default=>throw new DomainException('Action inconnue.')};
                $fields=[];
                if($action!=='child_delete'){
                    if($type==='arrosages'){
                        $duration = InputValidator::integer($this->post('duree_minutes'), 'Durée', 1, 100000);
                        $fields=['plan_id'=>InputValidator::integer($this->post('plan_id'), 'Plan'),'date_arrosage'=>InputValidator::date($this->post('date_arrosage')),
                            'quantite_eau'=>InputValidator::decimal($this->post('quantite_eau'), 'Quantité d’eau', false, 9),'duree_minutes'=>$duration];
                    }else{
                        $desc = InputValidator::text($this->post('description'), 'Description', 250);
                        $fields=['equipement_id'=>InputValidator::integer($this->post('equipement_id'), 'Équipement'),'date_maintenance'=>InputValidator::date($this->post('date_maintenance')),
                            'description'=>$desc,'cout'=>InputValidator::decimal($this->post('cout'), 'Coût', true, 9)];
                    }
                }
                $m->childSave($type,$owner,substr($action,6),$id,$fields);
            }elseif($this->module==='residus'&&in_array($action,['request','cancel','accept','reject'],true)){
                $annonceId = $action === 'request' ? InputValidator::integer($this->post('annonce_id'), 'Annonce') : 0;
                $m->requestAction($owner,$action,$id,$annonceId,$this->post('quantite'));
            }else{
                if(!in_array($action,['create','update','delete'],true))throw new DomainException('Action inconnue.');
                $m->save($this->module,$owner,$action,$id,$action==='delete'?[]:$this->values($this->module));
            }
            $_SESSION['team_notice']='Modification enregistrée.';
            header('Location: '.route($page),true,303);exit;
          }catch(DomainException $ex){http_response_code(422);$context['error']=$ex->getMessage();}
            catch(PDOException $ex){
                error_log('Module '.$this->module.': PDOException ['.$ex->getCode().']');
                http_response_code(422);
                $context['error'] = $this->module === 'depenses'
                    ? ($action === 'delete'
                        ? 'Suppression impossible. Actualisez la page et réessayez.'
                        : 'Enregistrement impossible. Vérifiez la catégorie, le montant et la date, puis réessayez.')
                    : 'Suppression impossible: éléments liés ou base non prête.';
            }
        }
        $context['data']['records']=$m->rows($this->module,$owner);
        $context['data']['parcels']=$this->module==='irrigation'?$m->parcels($owner):[];
        $context['data']['categories']=$this->module==='depenses'?(new AdminModuleModel(database()))->categories():[];
        $context['data']['children']=in_array($this->module,['irrigation','equipements'],true)?$m->children($this->module==='irrigation'?'arrosages':'maintenances',$owner):[];
        if($this->module==='residus'){$context['data']['public']=$m->publicListings();$context['data']['requests']=$m->requests($owner);}
        $context['module']=$this->module;
        $file='team-module';
        require __DIR__.'/../Views/front/layout.php';
    }
}
