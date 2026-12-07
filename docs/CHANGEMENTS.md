# Notes de livraison — Base commune prête à partager

## Nettoyage réalisé

- Suppression de `scratch_test.php` (script temporaire inutile au projet d'équipe).
- Suppression d'un fichier image strictement dupliqué (`11_recyclage - Copie.png`) ; l'original reste disponible.
- Complément de `.gitignore` et ajout de `.gitattributes` pour faciliter le travail Git sous Windows et Linux.

## Documents ajoutés / complétés

- `README.md` restructuré conformément au guide pédagogique de standardisation GitHub : Overview, Features, Tech Stack, Architecture, Contributors, Academic Context, Getting Started, Acknowledgments.
- `docs/GITHUB_SETUP.md` : mise en ligne du projet commun, branches par module, Pull Requests et consignes de repository.
- `docs/VERIFICATIONS.md` : checklist de contrôle avant Pull Request.
- `.github/pull_request_template.md` : modèle de relecture GitHub.

## Vérifications techniques

- Fichiers PHP : vérification syntaxique `php -l` OK.
- JavaScript : vérification de syntaxe `node --check` OK.
- **15 routes PHP** testées et chargées correctement ; la route inconnue répond bien avec le statut HTTP `404`.
- Assets CSS, JS et images de référence accessibles via le serveur local PHP.
- Les **15 aperçus HTML** sont conservés ; tous les modules sont présents.

## À compléter par l'équipe avant publication

- Renseigner les noms des six membres, la classe et le ou les encadrants dans le README.
- Vérifier le nom du repository, sa description et ses topics selon la convention Esprit.
- Faire valider le thème graphique et le droit de publication des images par le tuteur.
- Avant une mise en production réelle : ajouter une authentification, les rôles et les contrôles d'accès serveur, puis les fonctionnalités métier et MySQL.

**Il s'agit d'un prototype de templates MVC, pas d'une application sécurisée en production.**
