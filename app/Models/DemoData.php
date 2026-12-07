<?php
final class DemoData {
 public static function all(): array { return [
 'parcelles'=>[
 ['code'=>'P001','nom'=>'Parcelle El Oliviers','lieu'=>'Ariana','surface'=>'3,00 ha','statut'=>'En production','cultures'=>'Olivier, Blé','date'=>'12/03/2024'],
 ['code'=>'P002','nom'=>'Parcelle Les Tomates','lieu'=>'Manouba','surface'=>'2,50 ha','statut'=>'En production','cultures'=>'Tomate, Piment','date'=>'05/04/2024'],
 ['code'=>'P003','nom'=>'Parcelle El Blé','lieu'=>'Bizerte','surface'=>'3,00 ha','statut'=>'En préparation','cultures'=>'Blé','date'=>'20/04/2024'],
 ],
 'cultures'=>[
 ['nom'=>'Tomate','parcelle'=>'P002','surface'=>'2,50 ha','plantation'=>'10/03/2024','statut'=>'En production','icone'=>'🍅'],
 ['nom'=>'Olivier','parcelle'=>'P001','surface'=>'3,00 ha','plantation'=>'15/03/2021','statut'=>'En production','icone'=>'🫒'],
 ['nom'=>'Blé','parcelle'=>'P003','surface'=>'3,00 ha','plantation'=>'20/04/2024','statut'=>'En préparation','icone'=>'🌾'],
 ['nom'=>'Piment','parcelle'=>'P002','surface'=>'0,80 ha','plantation'=>'05/03/2024','statut'=>'En production','icone'=>'🌶️'],
 ['nom'=>'Laitue','parcelle'=>'P001','surface'=>'0,50 ha','plantation'=>'28/02/2024','statut'=>'En production','icone'=>'🥬'],
 ],
 'plans'=>[
 ['nom'=>'Plan Tomate P002','parcelle'=>'P002','culture'=>'Tomate','methode'=>'Goutte-à-goutte','freq'=>'Tous les 2 jours','statut'=>'Actif'],
 ['nom'=>'Plan Olivier P001','parcelle'=>'P001','culture'=>'Olivier','methode'=>'Goutte-à-goutte','freq'=>'Tous les 7 jours','statut'=>'Actif'],
 ['nom'=>'Plan Blé P003','parcelle'=>'P003','culture'=>'Blé','methode'=>'Aspersion','freq'=>'Tous les 5 jours','statut'=>'Désactivé'],
 ],
 'annonces'=>[
 ['titre'=>'Résidus de taille d’olivier','origine'=>'Ariana','qte'=>'350 kg','etat'=>'Publiée','type'=>'Feuilles et branches'],
 ['titre'=>'Paille de blé disponible','origine'=>'Bizerte','qte'=>'800 kg','etat'=>'En attente','type'=>'Paille'],
 ['titre'=>'Résidus de tomates','origine'=>'Manouba','qte'=>'200 kg','etat'=>'Publiée','type'=>'Végétaux'],
 ],
 'equipements'=>[
 ['nom'=>'Tracteur agricole','type'=>'Tracteur','etat'=>'Opérationnel','maintenance'=>'02/06/2024'],
 ['nom'=>'Pompe d’irrigation','type'=>'Irrigation','etat'=>'Maintenance prévue','maintenance'=>'15/07/2024'],
 ['nom'=>'Motoculteur','type'=>'Outil','etat'=>'Opérationnel','maintenance'=>'18/05/2024'],
 ],
 'articles'=>[
          ['Économie d’eau et goutte-à-goutte','Irrigation','Publié','03_eau.png'],
          ['Compostage des résidus végétaux','Compostage','Brouillon','04_recyclage.png'],
          ['Limiter l’érosion des sols','Sols','Publié','05_feuille.png']
        ],
 'categories'=>[['Carburant','Dépenses liées au carburant pour engins et tracteurs'],['Eau','Eau de forage et redevances de syndicats d\'irrigation'],['Engrais','Fertilisants organiques, compost et amendements'],['Entretien','Maintenance préventive et curative du matériel']],
 'depenses'=>[
 ['date'=>'05/11/2024','categorie'=>'Carburant','description'=>'Gazole pour tracteur','montant'=>'180,00 DT'],
 ['date'=>'08/11/2024','categorie'=>'Engrais','description'=>'Fertilisant organique','montant'=>'230,00 DT'],
 ['date'=>'12/11/2024','categorie'=>'Eau','description'=>'Eau d’irrigation','montant'=>'120,00 DT'],
 ],
 ]; }
}
