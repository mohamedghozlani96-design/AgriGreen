# Budget mensuel intelligent & tableau de bord statistique (module Dépenses)

Accès : connexion **administrateur** → menu Back Office → **Budget & statistiques dépenses**
(`index.php?page=admin-budget`, optionnel : `&annee=2026&mois=12&portee=total`).

## Analyse du projet existant (résumé)
- MVC maison : `index.php` (front controller + contrôle des rôles) → `app/routes.php` (`page => [zone, vue, titre, Controller]`) → `app/Controllers/*` → `app/Views/{front,back}/…` via `app/Views/workspace/layout.php`.
- PDO MySQL via `config/database.php` (`database()`), requêtes préparées, validation serveur `InputValidator`, CSRF par session, CSP `script-src 'self'` (donc **aucun CDN** : les graphiques sont en SVG pur, sans bibliothèque).
- Dépenses : table `depenses` (par agriculteur) liée à `depense_categories` (CRUD admin existant). CRUD front : `TeamModuleController`/`TeamModuleModel` — **non modifiés**.

## Hypothèses de conception
- Le budget est **global par mois** (un seul budget par couple année+mois, `UNIQUE(annee, mois)`), défini par l'administrateur ; les dépenses comparées au budget sont celles de **tous** les agriculteurs.
- Aucun total n'est stocké : `SUM(montant)` est recalculé à chaque affichage → toujours exact après ajout / modification / suppression d'une dépense (front office), sans trigger ni code ajouté au CRUD.
- Seuils configurables **par budget** (`seuil_alerte` = 70 % et `seuil_critique` = 90 % par défaut). Règles : `< alerte` normal ; `>= alerte` avertissement ; `>= critique` critique ; `> 100 %` dépassé (exactement 100 % = critique). Comparaisons en centimes entiers (pas d'erreur de flottants).
- « Moyenne mensuelle » = total ÷ nombre de mois ayant au moins une dépense. « Catégorie la plus coûteuse » = toutes périodes. Le camembert/anneau s'affiche pour le mois choisi ou pour le total (bouton Mois / Total).

## Base de données
`docs/budget-depenses.sql` (table `depense_budgets`). Appliqué automatiquement par `php tools/setup.php install` **et** par l'auto-migration de `config/database.php` au premier chargement (idempotent). Manuellement : importer le fichier dans phpMyAdmin (base `agrigreen`).

## Fichiers
Nouveaux : `app/Controllers/AdminBudgetController.php`, `app/Models/BudgetModel.php`, `app/Validation/BudgetRules.php`, `app/Views/back/pages/budget.php`, `public/css/budget.css`, `public/js/budget-dashboard.js`, `docs/budget-depenses.sql`, `tools/migrate-budget.php`, `docs/BUDGET-DEPENSES.md`.
Modifiés (ajouts minimes) : `app/routes.php` (route `admin-budget`), `app/bootstrap.php` (requires), `index.php` (GET+POST autorisés pour ce contrôleur), `app/Views/back/partials/sidebar.php` (lien), `app/Views/workspace/head.php` et `app/Views/back/partials/scripts.php` (CSS/JS chargés seulement sur cette page), `config/database.php` (auto-migration), `tools/setup.php` (install).

## Jeu de test (à supprimer ensuite)
```sql
SET @u = (SELECT id FROM users ORDER BY id LIMIT 1);
SET @c = (SELECT id FROM depense_categories ORDER BY id LIMIT 1);
INSERT INTO depenses(user_id,categorie,categorie_id,description,montant,date_depense) VALUES
(@u,'Test',@c,'TEST-BUDGET',700,CURDATE());
-- nettoyage : DELETE FROM depenses WHERE description LIKE 'TEST-BUDGET%';
```

## Scénarios de test
1. **Créer** : choisir le mois, saisir 1000 → « Budget créé pour … ». 2. **Modifier** : ressaisir 2000 sur le même mois → « Budget modifié ».
3–5. **Ajout / modification / suppression** d'une dépense côté agriculteur (`page=depenses`) puis recharger le dashboard : total, restant, % et graphiques changent.
6. Budget 1000, dépenses 700 → **avertissement**. 7. 900 → **critique**. 8. 1000,01 → **dépassé** (barre rouge, « Dépassement »).
9. Boutons Précédent / Suivant ou sélecteur mois-année. 10. Mois sans dépense : montants à 0, état vide du graphique, pas d'erreur.
Validations : budget 0, négatif, texte, année 1999 ou 2101, mois 13, alerte ≥ critique → message d'erreur (JS puis PHP).

## Commits suggérés
1. `feat(db): table depense_budgets + migration idempotente`
2. `feat(budget): BudgetRules et BudgetModel (statistiques PDO)`
3. `feat(budget): AdminBudgetController, route admin-budget et menu`
4. `feat(budget): vue dashboard + styles responsive`
5. `feat(budget): graphiques SVG (histogramme, anneau) et validation JS`
6. `docs(budget): guide d'utilisation et de test`
