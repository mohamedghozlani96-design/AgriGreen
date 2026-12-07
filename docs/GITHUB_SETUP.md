# AgriGreen — Mise en ligne GitHub et collaboration (6 membres)

## 1. Avant le premier push

- Vérifier que les six étudiants et les tuteurs ont accès au **même repository**.
- **Décompresser l'archive ZIP** ; déposer les dossiers `app/`, `public/`, `preview/`, `docs/`, `.github/`, `index.php` et `README.md` **à la racine** du dépôt cloné. Ne pas commiter seulement le fichier ZIP.
- Conserver le README si votre repository en possède déjà un : fusionner les informations au lieu de le supprimer sans vérification.
- Renseigner dans `README.md` les six noms, les liens GitHub, la classe et l'encadrant.
- Ne pas commiter les identifiants, secrets ou fichiers de configuration réels.

## 2. Exigences de standardisation Esprit

La directive 2026–2027 fournie par le tuteur impose :

- **Nom du repository :** `Esprit-[PI]-[Classe]-[AU]-[NomDuProjet]` (remplacer les parties entre crochets par vos identifiants réels ; ne pas renommer sans accord du responsable du dépôt).
- **Description :** elle doit inclure `Developed at Esprit School of Engineering – Tunisia`, l'année académique et les technologies.
- **Topics :** `esprit-school-of-engineering`, `academic-project`, `esprit-[PI]` (remplacer `[PI]`), l'année universitaire et une technologie principale (ex. `php`).
- **README :** Overview, Features, Tech Stack, Architecture, Contributors, Academic Context, Getting Started, Acknowledgments.
- Publication publique / hébergement : suivre la validation de votre encadrant ; **ne pas déployer** ce prototype avec des routes admin ouvertes.

**Description suggérée à adapter :**

> AgriGreen — Sustainable agriculture platform. Developed at Esprit School of Engineering – Tunisia | Academic Year 2026–2027 | PHP, HTML, CSS, JavaScript | MVC.

## 3. Avec GitHub Desktop (recommandé pour débuter)

1. Ouvrir GitHub Desktop → `File` → `Clone repository` → choisir le repository partagé.
2. Ouvrir le dossier local du repository et y **copier le contenu extrait** du kit AgriGreen.
3. Retourner à GitHub Desktop, vérifier la liste des changements.
4. Remplir le champ `Summary` avec `Initial AgriGreen MVC templates`.
5. Sur un dépôt vide, `Commit to main` puis `Push origin` ; si `main` est protégée, créer une branche et ouvrir une Pull Request.
6. Les cinq autres membres font `Fetch origin` puis `Pull origin` (ou clonent le dépôt la première fois).

## 4. Avec Git en ligne de commande

Après avoir cloné le dépôt existant et copié le contenu extrait dans le dossier cloné :

```bash
git status
git add .
git commit -m "Initial AgriGreen MVC templates"
git push origin main
```

**Attention :** n'exécuter `git push origin main` directement que si les membres l'ont décidé ensemble et si `main` n'est pas protégée. Vérifier la branche active avec `git branch --show-current`.

## 5. Un module = une branche

| Module | Branche |
|---|---|
| A — Parcelles et cultures | `feature/module-a-parcelles` |
| B — Irrigation | `feature/module-b-irrigation` |
| C — Résidus agricoles | `feature/module-c-residus` |
| D — Conseils écologiques | `feature/module-d-conseils` |
| E — Équipements agricoles | `feature/module-e-equipements` |
| F — Dépenses agricoles | `feature/module-f-depenses` |

Commandes d'exemple pour un membre après avoir récupéré la dernière version de `main` :

```bash
git switch main
git pull origin main
git switch -c feature/module-a-parcelles
# Modifier les fichiers du module, puis :
git add .
git commit -m "Add Module A parcel views"
git push -u origin feature/module-a-parcelles
```

Puis ouvrir une **Pull Request** sur GitHub, choisir un autre étudiant comme relecteur et fusionner après les tests.

## 6. GitHub Project Board

Créer des Issues par écran et par module, affecter un responsable, puis suivre `To do`, `In progress`, `In review` et `Done`. Vous pouvez regrouper les Issues sous les 6 modules. Exemple : `Module B — intégrer la liste des plans d'irrigation`.

## 7. Éléments à ne pas confondre

- `preview/*.html` : aperçus statiques **non modifiables comme source**.
- `app/Views/...` : pages PHP à développer dans le MVC.
- `public/css/agrigreen.css` : **un seul style global**, changements à faire avec prudence car impact sur tous les modules.
- `app/Models/DemoData.php` : fausses données pour l'intégration ; pas de connexion MySQL.
- Pas de login réel ni de protections de rôles pour le moment. Ne pas présenter le projet comme opérationnel.
