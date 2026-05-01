-- HelpMe PDO database schema

CREATE DATABASE IF NOT EXISTS helpme_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE helpme_db;

DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS professionals;

CREATE TABLE professionals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  profession VARCHAR(120) NOT NULL,
  description TEXT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  location VARCHAR(190) NOT NULL DEFAULT '',
  phone VARCHAR(50) NOT NULL DEFAULT '',
  rating DECIMAL(2,1) NOT NULL DEFAULT 0.0,
  availability TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','employee','client') NOT NULL,
  professional_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_professional
    FOREIGN KEY (professional_id) REFERENCES professionals(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  professional_id INT NOT NULL,
  reservation_date DATE NOT NULL,
  reservation_time TIME NOT NULL,
  status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  note TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_res_client
    FOREIGN KEY (client_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_res_professional
    FOREIGN KEY (professional_id) REFERENCES professionals(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO professionals (name, profession, description, price, location, phone, rating, availability) VALUES
('Amine Ben Salah', 'Mécanique', 'Entretien, diagnostic et dépannage automobile.', 80.00, 'Tunis', '21600000001', 4.8, '["Lundi","Mardi","Jeudi"]'),
('Sami Trabelsi', 'Plomberie', 'Réparation de fuites, installations sanitaires et dépannage.', 60.00, 'Ariana', '21600000002', 4.7, '["Mardi","Mercredi","Vendredi"]'),
('Mourad Jaziri', 'Maçonnerie', 'Construction, rénovation et petits travaux de bâtiment.', 120.00, 'Ben Arous', '21600000003', 4.6, '["Lundi","Jeudi","Samedi"]'),
('Nour Hachani', 'Menuiserie', 'Fabrication et montage de portes, fenêtres et meubles.', 95.00, 'Manouba', '21600000004', 4.9, '["Mercredi","Vendredi","Samedi"]'),
('Oussama Khelifi', 'Électricité', 'Installation électrique, maintenance et dépannage.', 70.00, 'Sousse', '21600000005', 4.5, '["Lundi","Mardi","Vendredi"]'),
('Yassine Ferchichi', 'Peinture', 'Peinture intérieure et extérieure, finition professionnelle.', 65.00, 'Monastir', '21600000006', 4.4, '["Mardi","Jeudi","Dimanche"]'),
('Ilyes Bouaziz', 'Climatisation', 'Installation, entretien et recharge de climatisation.', 90.00, 'Nabeul', '21600000007', 4.8, '["Mercredi","Jeudi","Samedi"]'),
('Hamza Gharbi', 'Jardinage', 'Entretien d’espaces verts, taille et aménagement.', 50.00, 'Bizerte', '21600000008', 4.3, '["Lundi","Vendredi","Dimanche"]');

INSERT INTO users (name, email, password, role, professional_id) VALUES
('Admin HelpMe', 'admin@helpme.local', '$2y$12$.fOItNDdaAHk4Rd642Zyz.dSmGlJw.KgvXIupvlxkDyzygw.GyPdW', 'admin', NULL),
('Employé HelpMe', 'employee@helpme.local', '$2y$12$JOP6OZ6QLkP/6IHUos0kUekVsKQA1as5FMgbFIWAY46GxMhf1iViG', 'employee', 1),
('Client Demo', 'client@helpme.local', '$2y$12$tRmR7qxjQAk2FfRt74tC4eFmkuwSky7zrBdOdLv15lYpON78RXfn2', 'client', NULL);
