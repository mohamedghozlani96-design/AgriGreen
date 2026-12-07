# Préparer la séance sur une machine

## Tableau du projet GitHub

Dans le dépôt officiel, ouvrez **Projects** et le tableau de l’équipe. Si aucun tableau n’est lié, le propriétaire crée un projet en vue **Board** et le lie au dépôt. Pour chaque ligne ci-dessous, créez une issue, ajoutez-la au tableau et assignez le compte GitHub de la personne qui réalise réellement le travail. Utilisez les colonnes **À faire**, **En cours**, **À vérifier** et **Validé**.

| Carte | Responsable à désigner | Preuve à joindre |
| --- | --- | --- |
| Parcelles et cultures | Membre chargé du module A (ta mission) | Parcelle et culture créées, surface invalide refusée, archive puis restauration, test avec deux comptes |
| Comptes et rôles | Membre chargé des utilisateurs | Création, liste, modification du rôle et suppression d’un compte de test |
| Sessions et formulaires | Membre qui réalise les essais transversaux | Accès privé avant et après connexion, session expirée, saisies refusées, résultat des tests |
| Intégration et installation | Membre qui assemble la version du groupe | PR intégrée, commit testé, lancement depuis un clone neuf sur la machine commune |
| Autres modules du groupe | Une issue par module et par responsable réel | Formulaires inventoriés, règles de validation, résultat de l’essai de chaque formulaire |

Chaque membre crée sa branche depuis le dernier `main`, réalise ses propres changements, signe ses commits avec son compte et ouvre une pull request incluant `Closes #numéro`. Le relecteur rejoue les essais puis fusionne la pull request. La carte passe à **Validé** après vérification sur la machine commune. Le responsable du dépôt compare son nom à la consigne de nomenclature du cours (type de projet, classe, année universitaire, nom du projet) avant la remise.

## Ta démonstration, pas à pas

1. Ouvre l’accueil, clique sur **S’inscrire** et crée un agriculteur. Reconnecte-toi avec son e-mail. Explique que PHP vérifie les identifiants et associe la session à l’identifiant du compte.
2. Dans **Ajouter une parcelle**, crée **Oliveraie Nord**, superficie **3**, localisation **Sfax**. Recharge la liste. La parcelle reste présente grâce à la base de données.
3. Dans **Cultures**, choisis cette parcelle, saisis **Blé dur**, une date de plantation et **4** ha. Le serveur refuse une culture plus grande que la parcelle. Corrige à **1** ha, enregistre, puis modifie à **1,5** ha. Ouvre **Statistiques**.
4. Archive la culture, puis la parcelle. Ouvre **Archives** et restaure la parcelle avant la culture. Explique la relation entre les deux tables.
5. Dans un autre profil de navigateur, connecte un deuxième agriculteur. Sa liste est indépendante. L’URL `index.php?page=admin-utilisateurs` renvoie un refus d’accès. Après déconnexion, ouvrir **Parcelles** renvoie à la connexion.
6. Avec un administrateur, crée un utilisateur de démonstration, retrouve son e-mail dans la liste, change son rôle et supprime-le. Un propriétaire de parcelles conserve ses données si la suppression de son compte est demandée.

## Rejouer les vérifications

Depuis le dossier `AgriGreen`, avec Python 3 et PHP CGI doté de PDO MySQL et XAMPP MySQL démarré, exécute :

```cmd
Demarrer-AgriGreen.cmd test
```

Le test utilise une base MySQL de test éphémère, des sessions séparées et le véritable point d’entrée `index.php`. Le navigateur reste nécessaire pour valider le rendu et le parcours sur la machine de présentation. Ajoutez la date, le SHA de `git rev-parse --short HEAD`, les résultats et les liens vers les PR sur le tableau.
