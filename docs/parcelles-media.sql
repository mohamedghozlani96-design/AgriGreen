CREATE TABLE IF NOT EXISTS parcelle_presentation (
    parcelle_id INT PRIMARY KEY,
    sol VARCHAR(80) NULL,
    statut ENUM('production','preparation','jachere') NOT NULL DEFAULT 'production',
    description VARCHAR(500) NULL,
    photo_type VARCHAR(16) NULL,
    photo MEDIUMBLOB NULL,
    carte_type VARCHAR(16) NULL,
    carte MEDIUMBLOB NULL,
    FOREIGN KEY (parcelle_id) REFERENCES parcelles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS culture_presentation (
    culture_id INT PRIMARY KEY,
    recolte DATE NULL,
    statut ENUM('production','preparation','recoltee') NOT NULL DEFAULT 'production',
    variete VARCHAR(100) NULL,
    notes VARCHAR(500) NULL,
    illustration ENUM('olivier','ble','tomate','piment','laitue') NULL,
    photo_type VARCHAR(16) NULL,
    photo MEDIUMBLOB NULL,
    FOREIGN KEY (culture_id) REFERENCES cultures(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
