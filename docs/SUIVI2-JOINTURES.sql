-- EXEMPLES DE JOINTURES à montrer au tuteur dans phpMyAdmin (lecture seule).
-- Parcelle / Culture / Agriculteur : un-à-plusieurs, clés étrangères
SELECT c.id AS culture_id, c.nom AS culture, c.superficie AS superficie_culture,
       p.id AS parcelle_id, p.nom AS parcelle, p.superficie AS superficie_parcelle,
       u.id AS agriculteur_id, u.username AS agriculteur
FROM cultures c
JOIN parcelles p ON c.parcelle_id = p.id
JOIN users u ON p.proprietaire_id = u.id
ORDER BY u.username, p.nom, c.nom;

-- Autres modules : Dépenses et catégorie administrable
SELECT d.id, d.description, d.montant,
       COALESCE(cat.nom,d.categorie) AS categorie, u.username AS agriculteur
FROM depenses d
LEFT JOIN depense_categories cat ON cat.id=d.categorie_id
JOIN users u ON u.id=d.user_id
ORDER BY d.id DESC;

-- Irrigation / arrosages : les deux entités ont un CRUD FO
SELECT i.nom AS plan, a.date_arrosage, a.quantite_eau, p.nom AS parcelle
FROM arrosages a
JOIN irrigation_plans i ON i.id=a.plan_id
JOIN parcelles p ON p.id=i.parcelle_id;

-- Équipements / maintenances
SELECT e.nom AS equipement, m.date_maintenance, m.cout
FROM maintenances m JOIN equipements e ON e.id=m.equipement_id;

-- Résidus / demandes
SELECT r.titre AS annonce, d.quantite AS quantite_demandee, d.statut
FROM residu_demandes d JOIN residu_annonces r ON r.id=d.annonce_id;
