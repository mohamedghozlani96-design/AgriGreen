<?php
declare(strict_types=1);
abstract class BaseController {
  public function render(string $zone,string $file,string $title,string $page): void {
    $context = ['page'=>$page,'title'=>$title,'data'=>$this->data($page)];
    $layout=__DIR__.'/../Views/'.($zone==='back'?'back':'front').'/layout.php';
    require $layout;
  }

  protected function data(string $page): array {
    return DemoData::all();
  }
}
