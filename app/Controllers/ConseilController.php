<?php
declare(strict_types=1);
final class ConseilController extends BaseController {
 public function render(string $zone,string $file,string $title,string $page):void {
  $articles=(new ArticleModel(database()))->all(true);
  $context=['page'=>$page,'title'=>$title,'data'=>['articles'=>$articles]];
  require __DIR__.'/../Views/front/layout.php';
 }
}
