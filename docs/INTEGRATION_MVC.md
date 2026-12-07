# Guide d'intégration — Projet PI AgriGreen

Cette organisation reprend la logique de l'atelier « Intégration Template » (2026–2027), fourni par les enseignants.

## 1. Choisir une charte graphique unique

Front Office et Back Office utilisent les mêmes couleurs, les mêmes composants et le même logo. Les pages HTML spécifiques aux modules ne modifient pas le `head` ni la navigation partagée.

## 2. Découper les composants communs

Pour le Front Office, les blocs du workshop se trouvent ici :

- `app/Views/front/includes/head.php`
- `app/Views/front/includes/spinner.php`
- `app/Views/front/includes/navbar.php`
- `app/Views/front/includes/sidebar.php`
- `app/Views/front/includes/footer.php`
- `app/Views/front/includes/scripts.php`

Pour le Back Office : `app/Views/back/partials/*.php` avec notamment `sidebar.php` et `header.php`.

Le layout Front Office assemble les composants avec `require_once`. La route `accueil` utilise les composants Stitch sous `app/Views/front/includes/stitch/` et la vue `app/Views/front/pages/accueil.php`. La version approuvée contient un décor animé au chargement, extrait dans `ambient.php`. Les espaces agriculteur et administrateur utilisent le layout partagé dans `app/Views/workspace/`, avec les menus propres à chaque rôle et la feuille `public/css/espace-stitch.css`.

Les ressources nécessaires à Stitch sont regroupées sous `public/stitch/assets/`. Les sections d’annonces et de conseils sont accessibles depuis le menu de l’accueil. Le filtrage, les aperçus et les fenêtres de connexion utilisent le JavaScript du template. Les comptes et la persistance restent une étape de développement distincte.

## 3. Menu actif

La variable `$page` est reçue depuis `index.php`. Les liens sont marqués automatiquement par `class="active"` uniquement si la page affichée correspond au lien.

## 4. Architecture MVC du cours

À ce stade, le routeur `index.php` charge des vues à partir d'une liste blanche (`app/routes.php`) et un modèle de démonstration fournit des données fictives. **Le contrôle métier doit être déplacé dans des Controllers** lorsque vous développez les modules (ne pas mettre les requêtes SQL dans les vues).

Exemple d'extension :

```
app/Controllers/ParcelleController.php
app/Models/Parcelle.php
app/Views/front/pages/parcelles.php
```

Le contrôleur reçoit la requête, valide les paramètres, appelle `Parcelle` pour récupérer la liste, puis rend `parcelles.php`.

## 5. Intégrer un nouveau module

1. Créer la vue `app/Views/front/pages/ma-page.php`.
2. Ajouter une ligne dans `app/routes.php`.
3. Ajouter le lien dans `app/Views/front/includes/sidebar.php` si nécessaire.
4. Créer le contrôleur et le modèle associés.
5. Mettre à jour le GitHub Project Board et ouvrir une pull request.

## 6. Tester

```
php -S localhost:8000
```

Tester `index.php?page=parcelles`, `?page=irrigation`, `?page=admin`, puis les vues de tous les modules. Vérifier que les liens actifs, fichiers CSS et scripts sont chargés.

### Vérification de l’accueil Stitch

Le serveur PHP peut être lancé à la racine de cette copie. L’accueil répond via `index.php` et `index.php?page=accueil`. Sous XAMPP, utiliser `http://localhost/AgriGreen_MVC/index.php` si le dossier extrait est placé directement sous `htdocs`.

- **PHP CGI** — Rendu de l’accueil par défaut, par route explicite et depuis un sous-dossier. Vérification des six sections, des six cartes et des ancres. Comparaison des 14 autres routes existantes à la base PHP et vérification du statut 404 pour une route inconnue.
- **Ressources** — Les 25 références HTML vers les ressources Stitch, les dépendances CSS et les trois images du carrousel se résolvent dans la copie. Les 25 fichiers visuels, CSS et SVG livrés correspondent aux fichiers de l’archive approuvée.
- **JavaScript** — Vérifications automatisées des gestionnaires pour le menu mobile, le carrousel, la recherche d’annonces, les filtres, le retour en haut et la réduction des animations.
- **Espaces de gestion** — Les 17 routes enregistrées rendent leur vue PHP. Les liens vers les deux tableaux de bord et les six modules agricoles, les trois outils d’administration et les ressources locales ont été contrôlés. Les 57 fichiers PHP ont passé la vérification de syntaxe.
- **À vérifier** — Rendu visuel et interactions dans un navigateur sur mobile et ordinateur. Les contrôles CGI et JavaScript ont été exécutés séparément.

## Points d'attention

- `preview/*.html` = démonstration visuelle, pas source MVC.
- `public/js/app.js` = interactions locales de démonstration, pas une API.
- Une vraie application a besoin d'identification, contrôle des rôles, validation serveur et base MySQL.
- Ne pas laisser un administrateur accéder librement aux données privées d'un agriculteur.
