<?php
declare(strict_types=1);
final class TeamModuleView {
 public static function config(string $module):array { return self::MODULES[$module]??throw new DomainException("Module inconnu"); }
 private const MODULES = [
  'depenses'=>['title'=>'Dépenses agricoles','fields'=>['categorie'=>['Catégorie','text',80],'description'=>['Description','text',250],'montant'=>['Montant (DT)','number',10000000],'date_depense'=>['Date de dépense','date',0]]],
  'equipements'=>['title'=>'Équipements agricoles','fields'=>['nom'=>['Nom','text',100],'type'=>['Type','text',80],'etat'=>['État','select:Opérationnel|Maintenance prévue|Hors service',0],'date_acquisition'=>['Date d\'acquisition','date',0]]],
  'irrigation'=>['title'=>'Plans d’irrigation','fields'=>['parcelle_id'=>['Parcelle','parcel',0],'nom'=>['Nom du plan','text',100],'methode'=>['Méthode','select:Goutte-à-goutte|Aspersion|Surface|Autre',0],'frequence'=>['Fréquence (jours)','integer',365],'statut'=>['Statut','select:Actif|Inactif',0]]],
  'residus'=>['title'=>'Annonces de résidus','fields'=>['titre'=>['Titre','text',120],'type'=>['Type','text',80],'quantite'=>['Quantité (kg)','number',10000000],'localisation'=>['Localisation','text',150],'statut'=>['Statut','select:Publiée|Suspendue',0]]]
 ];
}
