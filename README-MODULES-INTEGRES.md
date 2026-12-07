# AgriGreen — intégration dans le dossier source fourni

Cette version part **exactement de l'archive `AgriGreen-GitHub(2).zip`**. Tous les fichiers source existants, les images, les CSS, les aperçus HTML, les formulaires Utilisateurs et Parcelles/Cultures sont conservés. Les scripts Git internes (`.git`) et les fichiers locaux de sessions / SQLite (`.agrigreen-local`) ne sont pas inclus dans la distribution ; ils ne doivent pas être transférés entre ordinateurs.

## Installation sur Windows

1. Utilisez **PHP 8.1+ avec `pdo_mysql`** et démarrez votre serveur MySQL. Vérifiez `php -m` : la liste doit contenir `PDO` et `pdo_mysql`. Si `php --ini` affiche `Loaded Configuration File: (none)`, créez votre `php.ini` dans l'installation PHP et activez `extension_dir = "ext"` et `extension=pdo_mysql` ; redémarrez le serveur PHP.
2. Ouvrez CMD dans le dossier **`AgriGreen` contenant `index.php` et `router.php`**.
3. Exécutez `php tools/setup.php install`. Le script installe les tables existantes (`users.sql`, `module-a.sql`) puis les nouveaux modules (`modules-equipe.sql`). **Ne lancez pas cette commande sur une base de production sans sauvegarde préalable.** Le script crée les tables manquantes ; il ne doit pas effacer les enregistrements existants.
4. Vérifiez les tables avec `php tests/verifier-modules.php`.
5. Lancez `php -S 127.0.0.1:8012 router.php` (ou `Demarrer-AgriGreen.cmd`) et ouvrez `http://127.0.0.1:8012/`.
6. Inscrivez un agriculteur, connectez-vous et ouvrez les modules depuis le tableau de bord. Pour disposer d'un compte administrateur, exécutez `php tools/setup.php admin` puis reconnectez-vous.

> Connexion MySQL : par défaut `127.0.0.1:3306`, base `agrigreen`, utilisateur `root`, mot de passe vide. Adaptez par variables `AGRIGREEN_DSN`, `AGRIGREEN_DB_USER` et `AGRIGREEN_DB_PASSWORD` si nécessaire. Aucun secret ne doit être ajouté à Git.

## Modules développés

| Page | URL `index.php?page=...` | Fonctions |
|---|---|---|
| Parcelles / Cultures | `parcelles`, `cultures`, `archives` | CRUD MySQL, archives, propriété et règles métier préexistants (préservés) |
| Irrigation | `irrigation` | Ajouter, modifier, supprimer un plan ; enregistrer, modifier, supprimer des arrosages ; association aux parcelles propres |
| Dépenses | `depenses` | Ajouter, consulter, modifier, supprimer ; dépenses cumulées et du mois calculées depuis MySQL |
| Équipements | `equipements` | CRUD équipement ; ajouter, modifier, supprimer une opération de maintenance |
| Résidus | `residus` | CRUD annonce, demandes des autres agriculteurs, acceptation, refus et annulation avec contrôle de stock accepté |
| Conseils | `conseils` | Lecture des articles publiés uniquement |
| Articles administrateur | `admin-articles` | Créer, modifier, publier/dépublier et supprimer les articles |
| Modération admin | `admin-annonces` | Voir les annonces de résidus, masquer / rétablir |
| Catégories admin | `admin-categories` | Ajouter, modifier, supprimer les catégories proposées pour les dépenses |

Le tableau de bord **Agriculteur** utilise les comptages réels Parcelles / Cultures / Irrigation. Le tableau de bord **Administrateur** utilise les comptages réels des annonces, articles et catégories. Le module Dépenses utilise les catégories proposées comme suggestions ; le champ reste libre, pour ne pas bloquer les dépenses déjà enregistrées.

## Fichiers ajoutés / reliés

- `app/Models/TeamModuleModel.php`, `TeamModuleView.php`, `ArticleModel.php`, `AdminModuleModel.php`
- `app/Controllers/TeamModuleController.php` et les contrôleurs Irrigation/Dépenses/Équipements/Résidus/Conseils/Admin adaptés
- `app/Views/front/pages/team-module.php`, vues Conseils / Articles / Modération / Catégories mises en relation
- `public/js/team-validation.js` (validation native HTML5 complétée côté JS, en plus des validations serveur)
- `docs/modules-equipe.sql` et `tools/setup.php` (migrations ajoutées)
- `tests/verifier-modules.php` (contrôle de présence des tables)

Les pages démonstration d'origine (`app/Views/front/pages/depenses.php`, `irrigation.php`, `residus.php`, `equipements.php`) ont été **conservées à l'identique dans le dossier**, mais leurs routes actives utilisent maintenant la vue fonctionnelle `team-module.php`, dans le même layout existant. Le style général, les images et les menus du projet source sont conservés.

## Règles importantes

- Accès seulement avec la session et le rôle correspondant. Les IDs des enregistrements sont vérifiés côté serveur pour l'utilisateur connecté.
- Formulaires POST + protection CSRF, validation PHP + contrôles navigateur ; PDO et paramètres préparés.
- Les enfants (arrosages / maintenances) doivent être supprimés avant leur plan ou équipement parent : la base utilise `ON DELETE RESTRICT`.
- Les demandes de résidus acceptées ne peuvent pas dépasser la quantité totale de l'annonce ; les demandes en attente n'immobilisent pas cette quantité.
- Les articles en brouillon ne sont pas affichés aux agriculteurs.

## Contrôle avant intégration sur GitHub

1. Faire une sauvegarde MySQL et travailler sur une **branche de revue**, pas directement sur `main`.
2. Exécuter `php tools/setup.php install` puis `php tests/verifier-modules.php` ; ne pas poursuivre en cas d'erreur PDO.
3. Tester création/modification/suppression dans chaque module et vérifier la persistance après actualisation.
4. Tester deux comptes agriculteur différents, et le compte admin.
5. Repasser les tests existants : `Demarrer-AgriGreen.cmd test` lorsque `php-cgi` avec `pdo_mysql` est disponible.
6. Comparer les changements avec la branche `dev` du dépôt puis demander une revue avant fusion.

### Vérifications réalisées ici

- Analyse du code, tests de syntaxe PHP, vérification des chemins et de l'intégration dans le routeur.
- **Non réalisé** : essais complets sur une base MySQL réelle. Cet environnement d'exécution ne fournit aucun pilote PDO, et il n'est donc pas possible de garantir que toutes les opérations passent sur votre base avant votre validation locale.

### Limitations

- Les interfaces existantes sont conservées physiquement, mais les modules agricoles supplémentaires utilisent un formulaire MVC commun pour les actions réelles ; le rendu est donc différent des maquettes HTML originales.
- L'audit complet de sécurité et les scénarios de forte concurrence doivent encore être testés en environnement MySQL.
