-- Budgets mensuels privés du Front Office, limités au compte agriculteur.
CREATE TABLE IF NOT EXISTS depense_budgets_utilisateurs (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 annee SMALLINT UNSIGNED NOT NULL,
 mois TINYINT UNSIGNED NOT NULL,
 montant DECIMAL(12,2) NOT NULL,
 seuil_alerte DECIMAL(5,2) NOT NULL DEFAULT 70.00,
 seuil_critique DECIMAL(5,2) NOT NULL DEFAULT 90.00,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_user_budget_periode (user_id, annee, mois),
 CONSTRAINT chk_user_budget_montant CHECK (montant > 0),
 CONSTRAINT chk_user_budget_mois CHECK (mois BETWEEN 1 AND 12),
 CONSTRAINT chk_user_budget_seuils CHECK (seuil_alerte > 0 AND seuil_alerte < seuil_critique AND seuil_critique <= 100),
 CONSTRAINT fk_user_budget_owner FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
