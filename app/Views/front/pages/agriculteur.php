<?php
$spaceName = 'Espace agriculteur';
$heading = 'Mon exploitation,';
$accent = 'en un regard.';
$intro = 'Retrouvez vos parcelles, vos plans d’irrigation et les activités de votre exploitation.';
$actionRoute = 'parcelles';
$actionLabel = 'Voir mes parcelles';
$photo = 'Vallée agricole et oliveraie ensoleillée.png';
$photoAlt = 'Vallée tunisienne bordée d’oliviers au soleil';
$metrics = [
    'Parcelles enregistrées' => count($data['parcelles']),
    'Cultures suivies' => count($data['cultures']),
    'Plans d’irrigation actifs' => count(array_filter($data['plans'], fn($plan) => $plan['statut'] === 'Actif')),
];
$toolsTitle = 'Mes modules agricoles';
$cards = [
    ['parcelles', 'Parcelles et cultures', 'Consulter les parcelles, les cultures et les surfaces.', 'Paysage agricole tunisien ensoleillé.png'],
    ['irrigation', 'Irrigation', 'Suivre les plans d’irrigation de chaque parcelle.', 'Ferme méditerranéenne irriguée sous le soleil.png'],
    ['residus', 'Résidus agricoles', 'Retrouver les annonces et les demandes de valorisation.', 'Gestion des résidus agricoles à l’oliveraie.png'],
    ['conseils', 'Conseils écologiques', 'Parcourir les conseils sur les sols, l’eau et les cultures.', 'Conseils agricoles au cœur de l’oliveraie.png'],
    ['equipements', 'Équipements agricoles', 'Consulter le matériel et son état de maintenance.', 'Atelier agricole sous l’olivier.png'],
    ['depenses', 'Dépenses agricoles', 'Consulter les charges et leur répartition par catégorie.', 'Gestion des dépenses agricoles au champ.png'],
];
require __DIR__ . '/../../workspace/overview.php';
