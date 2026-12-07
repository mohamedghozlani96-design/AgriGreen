# AgriGreen — Vérifications avant chaque Pull Request

## Installation

- [ ] Le dépôt a été cloné, et les fichiers du projet sont à la racine (pas une archive ZIP seule).
- [ ] `php -v` confirme PHP 8+.
- [ ] `php -S localhost:8000` démarre depuis la racine du projet.

## Navigation et rendu

- [ ] `index.php?page=accueil` affiche l'accueil.
- [ ] Les six modules (`parcelles`, `irrigation`, `residus`, `conseils`, `equipements`, `depenses`) s'ouvrent.
- [ ] `cultures`, `archives`, `statistiques` et `ajouter-parcelle` s'ouvrent.
- [ ] `admin`, `admin-annonces`, `admin-articles` et `admin-categories` s'ouvrent **en démonstration**.
- [ ] Les composants communs (header, navbar, sidebar, footer, scripts) ne sont pas dupliqués dans chaque vue.
- [ ] Le menu actif correspond à la page consultée.
- [ ] Le logo, les images, le CSS et le JS se chargent.
- [ ] L'affichage reste lisible sur mobile.
- [ ] Les liens et formulaires **de démonstration** sont clairement reconnus comme non persistants.

## Code et collaboration

- [ ] Syntaxe PHP validée (`php -l chemin/vers/fichier.php`).
- [ ] Pas de fichier `.env`, de mot de passe, de données personnelles ou de fichier de test temporaire ajouté au dépôt.
- [ ] Le code est dans les dossiers MVC prévus ; pas uniquement dans `preview/`.
- [ ] La branche du membre est à jour avec `main`.
- [ ] La Pull Request a un titre, un résumé et, si besoin, une capture d'écran.
- [ ] Le GitHub Project Board est mis à jour.

## Avant une mise en ligne publique (NON réalisé dans ce prototype)

- [ ] Authentification et sessions sécurisées.
- [ ] Autorisation côté serveur et séparation des rôles visiteur/agriculteur/admin.
- [ ] Validation serveur des formulaires, protection CSRF et requêtes SQL préparées.
- [ ] Politique de confidentialité, licences des images et autorisation du tuteur vérifiées.
