<?php
declare(strict_types=1);
final class ArticleModel {
 public function __construct(private PDO $db){}
 public function all(bool $publishedOnly):array {
  $sql='SELECT a.*,u.username AS auteur FROM articles a JOIN users u ON u.id=a.auteur_id';
  if($publishedOnly)$sql.=" WHERE a.statut='Publié'";
  return $this->db->query($sql.' ORDER BY a.id DESC')->fetchAll();
 }
 public function save(int $author,string $action,int $id,array $values):void {
  if($action==='delete'){InputValidator::integer((string)$id, 'Article');$q=$this->db->prepare('DELETE FROM articles WHERE id=?');$q->execute([$id]);if(!$q->rowCount())throw new DomainException('Article introuvable.');return;}
  if(!in_array($action,['create','update'],true))throw new DomainException('Action inconnue.');
  foreach(['titre'=>150,'categorie'=>80,'contenu'=>10000] as $field=>$max){$values[$field] = InputValidator::text($values[$field]??'', $field, $max);}
  $values['statut'] = InputValidator::choice($values['statut']??'', ['Brouillon','Publié'], 'Statut');
  if($action==='update') InputValidator::integer((string)$id, 'Article');
  if($action==='create'){
   $q=$this->db->prepare('INSERT INTO articles(titre,categorie,contenu,auteur_id,statut) VALUES(?,?,?,?,?)');
   $q->execute([$values['titre'],$values['categorie'],$values['contenu'],$author,$values['statut']]);
  }else{
   $q=$this->db->prepare('UPDATE articles SET titre=?,categorie=?,contenu=?,statut=? WHERE id=?');
   $q->execute([$values['titre'],$values['categorie'],$values['contenu'],$values['statut'],$id]);
   if(!$q->rowCount()) { $test=$this->db->prepare('SELECT 1 FROM articles WHERE id=?');$test->execute([$id]);if(!$test->fetchColumn())throw new DomainException('Article introuvable.'); }
  }
 }
}
