-- Gestion intelligente du budget mensuel des dépenses (Back Office).
-- Installer après users.sql et modules-equipe.sql. Script idempotent.
-- Un budget = un mois d'une année (UNIQUE annee+mois). Les totaux dépensés ne sont
-- jamais stockés : ils sont recalculés par SQL (SUM) à chaque affichage, donc toujours à jour
-- après tout ajout, modification ou suppression d'une dépense.
CREATE TABLE IF NOT EXISTS depense_budgets (
 id INT AUTO_INCREMENT PRIMARY KEY,
 annee SMALLINT UNSIGNED NOT NULL,
 mois TINYINT UNSIGNED NOT NULL,
 montant DECIMAL(12,2) NOT NULL,
 seuil_alerte DECIMAL(5,2) NOT NULL DEFAULT 70.00,
 seuil_critique DECIMAL(5,2) NOT NULL DEFAULT 90.00,
 created_by INT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_budget_periode (annee, mois),
 CONSTRAINT chk_budget_montant CHECK (montant > 0),
 CONSTRAINT chk_budget_mois CHECK (mois BETWEEN 1 AND 12),
 CONSTRAINT chk_budget_seuils CHECK (seuil_alerte > 0 AND seuil_alerte < seuil_critique AND seuil_critique <= 100),
 CONSTRAINT fk_budget_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

