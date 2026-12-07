-- Importer après la migration du module utilisateurs.
-- users.id et les clés qui y font référence doivent avoir le même type MySQL.
CREATE TABLE IF NOT EXISTS parcelles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proprietaire_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    superficie DECIMAL(8,2) NOT NULL CHECK (superficie > 0),
    localisation VARCHAR(150) NOT NULL,
    archived_at DATETIME NULL,
    INDEX (proprietaire_id, archived_at),
    FOREIGN KEY (proprietaire_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cultures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parcelle_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    superficie DECIMAL(8,2) NOT NULL CHECK (superficie > 0),
    plantation DATE NOT NULL,
    archived_at DATETIME NULL,
    INDEX (parcelle_id, archived_at),
    FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
