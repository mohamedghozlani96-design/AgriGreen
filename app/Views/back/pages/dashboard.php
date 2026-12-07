<?php
$spaceName = 'Espace administrateur';
$heading = 'Administration';
$accent = 'd’AgriGreen.';
$intro = 'Examinez les annonces des agriculteurs, préparez les articles écologiques et organisez les catégories de dépenses.';
$actionRoute = 'admin-utilisateurs';
$actionLabel = 'Gérer les utilisateurs';
$photo = 'Marché agricole méditerranéen ensoleillé.png';
$photoAlt = 'Marché agricole méditerranéen en plein air';
$metrics = [
    'Parcelles actives' => count(array_filter($data['parcelle_records'], static fn($row) => $row['archived_at'] === null)),
    'Cultures actives' => count(array_filter($data['culture_records'], static fn($row) => $row['archived_at'] === null)),
    'Annonces publiées' => count(array_filter($data['annonce_records'], static fn($row) => $row['statut'] === 'Publiée')),
    'Articles publiés' => count(array_filter($data['article_records'], static fn($row) => $row['statut'] === 'Publié')),
    'Catégories de dépenses' => count($data['category_records']),
];
$toolsTitle = 'Outils de gestion';
$cards = [
    ['admin-suivi-modules', 'Suivi des modules', 'Tableau de lecture des opérations agricoles.', 'Gestion des dépenses agricoles au champ.png'],
    ['admin-exploitations', 'Parcelles et cultures', 'Gérer les deux entités liées par jointure.', 'Panorama agricole sous les oliviers.png'],
    ['admin-irrigation', 'Irrigation et arrosages', 'Plans d’irrigation, statistiques d’eau et export Excel.', 'Irrigation goutte-à-goutte dans un verger tunisien.png'],
    ['admin-utilisateurs', 'Utilisateurs', 'Créer les comptes et gérer les rôles.', 'Atelier agricole sous l’olivier.png'],
    ['admin-annonces', 'Modération des annonces', 'Examiner les publications de résidus des agriculteurs.', 'Gestion des résidus agricoles à l’oliveraie.png'],
    ['admin-articles', 'Articles écologiques', 'Rédiger, publier et mettre à jour les conseils.', 'Conseils agricoles au cœur de l’oliveraie.png'],
    ['admin-categories', 'Catégories de dépenses', 'Organiser les rubriques utilisées par les exploitants.', 'Gestion financière agricole en 3D.png'],
];
require __DIR__ . '/../../workspace/overview.php';
