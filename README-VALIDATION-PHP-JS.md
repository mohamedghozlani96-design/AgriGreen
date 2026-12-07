# AgriGreen — Contrôle de saisie PHP + JavaScript

Cette version reprend **AgriGreen-GitHub-Modules-Fonctionnels.zip** sans supprimer les modules, les fichiers existants, le design ou les images. Elle renforce les formulaires **MVC actifs**, sans utiliser une page `index.html` pour la validation. Les attributs HTML (`required`, `min`, `maxlength`) restent des indications et une amélioration ergonomique ; **les règles sont également écrites explicitement en JavaScript et en PHP**.

## Où trouver le code ?

| Type de contrôle | Fichier | Rôle |
|---|---|---|
| PHP commun | `app/Validation/InputValidator.php` | Textes, longueur en octets, email, identifiant, mot de passe, nombres, dates, choix et IDs |
| PHP connexion / inscription / utilisateurs | `app/Controllers/AccountController.php` | Authentification, rôle, token CSRF, données utilisateur |
| PHP parcelles / cultures | `app/Controllers/ParcelleController.php` + `app/Models/ParcelleModel.php` | Champs et règles métier/ownership |
| PHP dépenses / irrigation / équipements / résidus | `app/Controllers/TeamModuleController.php` + `app/Models/TeamModuleModel.php` | Validations du module, montants, dates, ID, permissions |
| PHP articles / catégories / modération | `app/Controllers/AdminController.php`, `app/Models/ArticleModel.php`, `app/Models/AdminModuleModel.php` | Saisie administrateur et permissions |
| JS règles | `public/js/validation-rules.js` | Contrôles explicites, indépendants de `checkValidity()` |
| JS formulaires | `public/js/form-validation.js` | Contrôle des formulaires POST, messages près des champs, blocage avant envoi |
| CSS erreurs | `public/css/form-validation.css` | Erreurs visibles et accessibles |
| Tests PHP | `tests/test-validation.php` | Cas acceptés et refusés sans connexion à MySQL |
| Tests JS | `tests/test-validation-js.cjs` | Cas acceptés et refusés sous Node.js |

Le JavaScript est chargé par les layouts communs dans `app/Views/front/includes/scripts.php`, `app/Views/back/partials/scripts.php` et sur `app/Views/account.php` pour la connexion, l'inscription et la gestion des utilisateurs. Le `module-a.php` renseigne aussi la superficie de la parcelle pour le contrôle JS de la culture. Le **serveur revérifie systématiquement** ces règles, car le JS peut être contourné.

## Ce qui est vérifié

- Connexion : email correct, mot de passe présent et limité à 72 octets, vérification de son hash en PHP.
- Inscription et utilisateurs : identifiant 3–50 caractères autorisés, email correct, mot de passe de 8 caractères minimum et 72 octets maximum lors de la création, rôle proposé uniquement.
- Parcelles et cultures : texte non vide, longueurs, superficie strictement positive avec 2 décimales, date réelle, parcelle valide, autorisation de propriétaire, règle métier superficie de culture ≤ superficie de parcelle.
- Dépenses et maintenance : valeur numérique correcte (0 autorisé quand pertinent), longueur des textes, dates et montants bornés.
- Irrigation : parcelle, fréquence en jours, volume d'eau, durée, dates et statuts.
- Équipements, résidus, annonces, demandes, articles et catégories : champs, IDs, valeurs autorisées et permissions côté serveur.
- Suppressions : identifiant, autorisation côté PHP et demande de confirmation côté JavaScript.

Les vues `.html` sous `preview/` sont des **maquettes historiques** ; elles ne sont pas les pages MVC actives. Elles ont été conservées inchangées pour respecter le contenu original.

## Vérifier les contrôles sans MySQL

Depuis le dossier `AgriGreen` :

```bat
php tests/test-validation.php
node tests/test-validation-js.cjs
php tests/smoke-rendu.php
```

`node` est nécessaire uniquement au script de test JavaScript ; le navigateur charge normalement ce JS sans Node.js.

## Vérifier l'application complète avec MySQL

1. Démarrer MySQL (`services.msc` ou outil de service) sur le port configuré.
2. Configurer `AGRIGREEN_DB_PASSWORD` avec votre mot de passe MySQL ; ne jamais publier ce secret dans Git.
3. `php tools/setup.php install`
4. `php tests/verifier-modules.php`
5. `php -S 127.0.0.1:8012 router.php`
6. Tester en navigateur la connexion, l'inscription, l'ajout d'une parcelle/culture, les quatre modules d'équipe et les pages admin : saisir d'abord des valeurs incorrectes, puis correctes, vérifier le message JS et le refus PHP (HTTP 422 si applicable). Une requête POST envoyée directement sans JavaScript doit également être refusée si les valeurs sont invalides.

**Limite de vérification :** Les tests PHP/JS autonomes et le rendu ont été effectués. L'environnement de création ne dispose pas d'un serveur MySQL accessible pour valider les écritures authentifiées et tous les flux CRUD de bout en bout : exécutez impérativement les étapes 1–6 sur votre Windows avant validation de projet.
