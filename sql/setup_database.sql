-- ============================================================
--  EduLearn – Script complet de création et d'importation
-- ============================================================
DROP DATABASE IF EXISTS edulearn;
CREATE DATABASE edulearn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edulearn;

-- 1. CATEGORIE
CREATE TABLE Categorie (
    idCategorie   INT            NOT NULL AUTO_INCREMENT,
    nomCategorie  VARCHAR(100)   NOT NULL,
    description   TEXT,
    CONSTRAINT pk_categorie PRIMARY KEY (idCategorie),
    CONSTRAINT uq_categorie_nom UNIQUE (nomCategorie)
);

-- 2. UTILISATEUR (ISA super-classe)
CREATE TABLE Utilisateur (
    idUser        INT            NOT NULL AUTO_INCREMENT,
    nom           VARCHAR(100)   NOT NULL,
    prenom        VARCHAR(100)   NOT NULL,
    email         VARCHAR(255)   NOT NULL,
    motDePasse    VARCHAR(255)   NOT NULL,
    role          ENUM('etudiant','enseignant','admin') NOT NULL,
    dateCreation  DATE           NOT NULL DEFAULT (CURRENT_DATE),
    statut        ENUM('actif','inactif','banni') NOT NULL DEFAULT 'actif',
    CONSTRAINT pk_utilisateur PRIMARY KEY (idUser),
    CONSTRAINT uq_utilisateur_email UNIQUE (email),
    CONSTRAINT ck_email_format CHECK (email LIKE '%@%.%')
);

-- 3. ETUDIANT (ISA sous-classe) - avec ajout de la colonne 'solde'
CREATE TABLE Etudiant (
    idEtudiant      INT            NOT NULL,
    niveau          ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
    dateInscription DATE           NOT NULL DEFAULT (CURRENT_DATE),
    solde           DECIMAL(10,2)  NOT NULL DEFAULT 100.00, -- Solde initial offert
    CONSTRAINT pk_etudiant PRIMARY KEY (idEtudiant),
    CONSTRAINT fk_etudiant_user FOREIGN KEY (idEtudiant)
        REFERENCES Utilisateur(idUser) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_solde_pos CHECK (solde >= 0)
);

-- 4. ENSEIGNANT (ISA sous-classe)
CREATE TABLE Enseignant (
    idEnseignant  INT          NOT NULL,
    specialite    VARCHAR(150) NOT NULL,
    experience    INT          NOT NULL DEFAULT 0,
    biographie    TEXT,
    CONSTRAINT pk_enseignant PRIMARY KEY (idEnseignant),
    CONSTRAINT fk_enseignant_user FOREIGN KEY (idEnseignant)
        REFERENCES Utilisateur(idUser) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_experience_pos CHECK (experience >= 0)
);

-- 5. ADMINISTRATEUR (ISA sous-classe)
CREATE TABLE Administrateur (
    idAdmin      INT          NOT NULL,
    niveauAcces  ENUM('super','standard') NOT NULL DEFAULT 'standard',
    CONSTRAINT pk_admin PRIMARY KEY (idAdmin),
    CONSTRAINT fk_admin_user FOREIGN KEY (idAdmin)
        REFERENCES Utilisateur(idUser) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 6. COURS
CREATE TABLE Cours (
    idCours       INT            NOT NULL AUTO_INCREMENT,
    titre         VARCHAR(200)   NOT NULL,
    description   TEXT           NOT NULL,
    prix          DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    dateCreation  DATE           NOT NULL DEFAULT (CURRENT_DATE),
    dureeHeures   INT            NOT NULL DEFAULT 1,
    niveau        ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
    estPublie     TINYINT(1)     NOT NULL DEFAULT 0,
    idEnseignant  INT            NOT NULL,
    idCategorie   INT,
    CONSTRAINT pk_cours PRIMARY KEY (idCours),
    CONSTRAINT fk_cours_enseignant FOREIGN KEY (idEnseignant)
        REFERENCES Enseignant(idEnseignant) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_cours_categorie FOREIGN KEY (idCategorie)
        REFERENCES Categorie(idCategorie) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT ck_prix_pos   CHECK (prix >= 0),
    CONSTRAINT ck_duree_pos  CHECK (dureeHeures >= 1)
);

-- 7. CHAPITRE
CREATE TABLE Chapitre (
    idChapitre      INT          NOT NULL AUTO_INCREMENT,
    titreChapitre   VARCHAR(200) NOT NULL,
    contenu         TEXT         NOT NULL,
    ordreChapitre   INT          NOT NULL DEFAULT 1,
    dureeMin        INT          NOT NULL DEFAULT 10,
    idCours         INT          NOT NULL,
    CONSTRAINT pk_chapitre PRIMARY KEY (idChapitre),
    CONSTRAINT fk_chapitre_cours FOREIGN KEY (idCours)
        REFERENCES Cours(idCours) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT uq_ordre_cours UNIQUE (idCours, ordreChapitre),
    CONSTRAINT ck_ordre_pos  CHECK (ordreChapitre >= 1),
    CONSTRAINT ck_duree_chap CHECK (dureeMin >= 1)
);

-- 8. RESSOURCE
CREATE TABLE Ressource (
    idRessource   INT          NOT NULL AUTO_INCREMENT,
    nomFichier    VARCHAR(200) NOT NULL,
    type          ENUM('pdf','video','image','lien','autre') NOT NULL DEFAULT 'pdf',
    url           VARCHAR(500) NOT NULL,
    idChapitre    INT          NOT NULL,
    CONSTRAINT pk_ressource PRIMARY KEY (idRessource),
    CONSTRAINT fk_ressource_chapitre FOREIGN KEY (idChapitre)
        REFERENCES Chapitre(idChapitre) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 9. INSCRIPTION - avec ajout de 'typeAbonnement'
CREATE TABLE Inscription (
    idInscription    INT        NOT NULL AUTO_INCREMENT,
    dateInscription  DATE       NOT NULL DEFAULT (CURRENT_DATE),
    statut           ENUM('en_attente','actif','termine','annule') NOT NULL DEFAULT 'en_attente',
    typeAbonnement   ENUM('unique','mensuel','annuel') NOT NULL DEFAULT 'unique',
    idEtudiant       INT        NOT NULL,
    idCours          INT        NOT NULL,
    CONSTRAINT pk_inscription PRIMARY KEY (idInscription),
    CONSTRAINT fk_inscription_etudiant FOREIGN KEY (idEtudiant)
        REFERENCES Etudiant(idEtudiant) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_inscription_cours FOREIGN KEY (idCours)
        REFERENCES Cours(idCours) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_inscription UNIQUE (idEtudiant, idCours)
);

-- 10. PAIEMENT
CREATE TABLE Paiement (
    idPaiement    INT            NOT NULL AUTO_INCREMENT,
    montant       DECIMAL(10,2)  NOT NULL,
    datePaiement  DATE           NOT NULL DEFAULT (CURRENT_DATE),
    methode       ENUM('carte','virement','paypal','gratuit','solde') NOT NULL,
    statut        ENUM('en_attente','valide','refuse','rembourse') NOT NULL DEFAULT 'en_attente',
    idInscription INT            NOT NULL,
    CONSTRAINT pk_paiement PRIMARY KEY (idPaiement),
    CONSTRAINT fk_paiement_inscription FOREIGN KEY (idInscription)
        REFERENCES Inscription(idInscription) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_paiement_inscription UNIQUE (idInscription),
    CONSTRAINT ck_montant_pos CHECK (montant >= 0)
);

-- 11. QUIZ
CREATE TABLE Quiz (
    idQuiz     INT          NOT NULL AUTO_INCREMENT,
    titreQuiz  VARCHAR(200) NOT NULL,
    scoreMax   INT          NOT NULL DEFAULT 100,
    dureeMin   INT          NOT NULL DEFAULT 30,
    idCours    INT          NOT NULL,
    CONSTRAINT pk_quiz PRIMARY KEY (idQuiz),
    CONSTRAINT fk_quiz_cours FOREIGN KEY (idCours)
        REFERENCES Cours(idCours) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_scoremax_pos  CHECK (scoreMax > 0),
    CONSTRAINT ck_duree_quiz    CHECK (dureeMin > 0)
);

-- 12. QUESTION
CREATE TABLE Question (
    idQuestion       INT          NOT NULL AUTO_INCREMENT,
    contenuQuestion  TEXT         NOT NULL,
    optionA          VARCHAR(300) NOT NULL,
    optionB          VARCHAR(300) NOT NULL,
    optionC          VARCHAR(300),
    optionD          VARCHAR(300),
    bonneReponse     ENUM('A','B','C','D') NOT NULL,
    points           INT          NOT NULL DEFAULT 1,
    idQuiz           INT          NOT NULL,
    CONSTRAINT pk_question PRIMARY KEY (idQuestion),
    CONSTRAINT fk_question_quiz FOREIGN KEY (idQuiz)
        REFERENCES Quiz(idQuiz) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_points_pos CHECK (points > 0)
);

-- 13. RESULTATQUIZ
CREATE TABLE ResultatQuiz (
    idResultat    INT   NOT NULL AUTO_INCREMENT,
    score         INT   NOT NULL DEFAULT 0,
    datePassage   DATE  NOT NULL DEFAULT (CURRENT_DATE),
    tentative     INT   NOT NULL DEFAULT 1,
    idEtudiant    INT   NOT NULL,
    idQuiz        INT   NOT NULL,
    CONSTRAINT pk_resultat PRIMARY KEY (idResultat),
    CONSTRAINT fk_resultat_etudiant FOREIGN KEY (idEtudiant)
        REFERENCES Etudiant(idEtudiant) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_resultat_quiz FOREIGN KEY (idQuiz)
        REFERENCES Quiz(idQuiz) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT ck_score_pos     CHECK (score >= 0),
    CONSTRAINT ck_tentative_pos CHECK (tentative >= 1)
);

-- 14. CERTIFICAT
CREATE TABLE Certificat (
    idCertificat      INT          NOT NULL AUTO_INCREMENT,
    dateObtention     DATE         NOT NULL DEFAULT (CURRENT_DATE),
    codeVerification  VARCHAR(50)  NOT NULL,
    idEtudiant        INT          NOT NULL,
    idCours           INT          NOT NULL,
    CONSTRAINT pk_certificat PRIMARY KEY (idCertificat),
    CONSTRAINT fk_certificat_etudiant FOREIGN KEY (idEtudiant)
        REFERENCES Etudiant(idEtudiant) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_certificat_cours FOREIGN KEY (idCours)
        REFERENCES Cours(idCours) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_certificat UNIQUE (idEtudiant, idCours),
    CONSTRAINT uq_code_verif UNIQUE (codeVerification)
);

-- 15. AVIS
CREATE TABLE Avis (
    idAvis       INT   NOT NULL AUTO_INCREMENT,
    note         INT   NOT NULL,
    commentaire  TEXT,
    dateAvis     DATE  NOT NULL DEFAULT (CURRENT_DATE),
    idEtudiant   INT   NOT NULL,
    idCours      INT   NOT NULL,
    CONSTRAINT pk_avis PRIMARY KEY (idAvis),
    CONSTRAINT fk_avis_etudiant FOREIGN KEY (idEtudiant)
        REFERENCES Etudiant(idEtudiant) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_avis_cours FOREIGN KEY (idCours)
        REFERENCES Cours(idCours) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_avis UNIQUE (idEtudiant, idCours),
    CONSTRAINT ck_note_range CHECK (note BETWEEN 1 AND 5)
);

-- 16. PROGRESSION
CREATE TABLE Progression (
    idProgression     INT         NOT NULL AUTO_INCREMENT,
    estTermine        TINYINT(1)  NOT NULL DEFAULT 0,
    dateDernierAcces  DATE        NOT NULL DEFAULT (CURRENT_DATE),
    idEtudiant        INT         NOT NULL,
    idChapitre        INT         NOT NULL,
    CONSTRAINT pk_progression PRIMARY KEY (idProgression),
    CONSTRAINT fk_progression_etudiant FOREIGN KEY (idEtudiant)
        REFERENCES Etudiant(idEtudiant) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_progression_chapitre FOREIGN KEY (idChapitre)
        REFERENCES Chapitre(idChapitre) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT uq_progression UNIQUE (idEtudiant, idChapitre)
);

-- 17. NOTIFICATION
CREATE TABLE Notification (
    idNotification    INT      NOT NULL AUTO_INCREMENT,
    contenu           TEXT     NOT NULL,
    dateNotification  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estLue            TINYINT(1) NOT NULL DEFAULT 0,
    idUser            INT      NOT NULL,
    CONSTRAINT pk_notification PRIMARY KEY (idNotification),
    CONSTRAINT fk_notification_user FOREIGN KEY (idUser)
        REFERENCES Utilisateur(idUser) ON DELETE CASCADE ON UPDATE CASCADE
);

-- 18. FAVORI
CREATE TABLE Favori (
    idEtudiant  INT  NOT NULL,
    idCours     INT  NOT NULL,
    dateAjout   DATE NOT NULL DEFAULT (CURRENT_DATE),
    CONSTRAINT pk_favori PRIMARY KEY (idEtudiant, idCours),
    CONSTRAINT fk_favori_etudiant FOREIGN KEY (idEtudiant)
        REFERENCES Etudiant(idEtudiant) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_favori_cours FOREIGN KEY (idCours)
        REFERENCES Cours(idCours) ON DELETE CASCADE ON UPDATE CASCADE
);

-- TRIGGERS
DELIMITER $$
CREATE TRIGGER trg_check_score_before_insert BEFORE INSERT ON ResultatQuiz FOR EACH ROW BEGIN
    DECLARE vScoreMax INT;
    SELECT scoreMax INTO vScoreMax FROM Quiz WHERE idQuiz = NEW.idQuiz;
    IF NEW.score > vScoreMax THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le score ne peut pas dépasser le score maximal du quiz.';
    END IF;
END$$

CREATE TRIGGER trg_check_score_before_update BEFORE UPDATE ON ResultatQuiz FOR EACH ROW BEGIN
    DECLARE vScoreMax INT;
    SELECT scoreMax INTO vScoreMax FROM Quiz WHERE idQuiz = NEW.idQuiz;
    IF NEW.score > vScoreMax THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le score ne peut pas dépasser le score maximal du quiz.';
    END IF;
END$$

CREATE TRIGGER trg_isa_etudiant_insert BEFORE INSERT ON Etudiant FOR EACH ROW BEGIN
    IF EXISTS (SELECT 1 FROM Enseignant WHERE idEnseignant = NEW.idEtudiant) OR EXISTS (SELECT 1 FROM Administrateur WHERE idAdmin = NEW.idEtudiant) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un utilisateur ne peut appartenir qu''à une seule sous-classe ISA.';
    END IF;
END$$

CREATE TRIGGER trg_isa_enseignant_insert BEFORE INSERT ON Enseignant FOR EACH ROW BEGIN
    IF EXISTS (SELECT 1 FROM Etudiant WHERE idEtudiant = NEW.idEnseignant) OR EXISTS (SELECT 1 FROM Administrateur WHERE idAdmin = NEW.idEnseignant) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un utilisateur ne peut appartenir qu''à une seule sous-classe ISA.';
    END IF;
END$$

CREATE TRIGGER trg_isa_admin_insert BEFORE INSERT ON Administrateur FOR EACH ROW BEGIN
    IF EXISTS (SELECT 1 FROM Etudiant WHERE idEtudiant = NEW.idAdmin) OR EXISTS (SELECT 1 FROM Enseignant WHERE idEnseignant = NEW.idAdmin) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un utilisateur ne peut appartenir qu''à une seule sous-classe ISA.';
    END IF;
END$$
DELIMITER ;

-- ============================================================
-- IMPORTATION DU JEU DE DONNÉES
-- ============================================================

-- 1. CATEGORIES
INSERT INTO Categorie (nomCategorie, description) VALUES
('Programmation', 'Cours de développement de logiciels et d''algorithmique web'),
('Design UI/UX', 'Cours de conception visuelle, design système et prototypage Figma'),
('Cybersécurité', 'Administration système, audit, cryptographie et tests de pénétration'),
('Base de données', 'Modélisation conceptuelle, SQL avancé et structures Relationnelles'),
('Intelligence Artificielle', 'Machine learning classique, Réseaux de Neurones et Deep Learning');

-- 2. UTILISATEURS
INSERT INTO Utilisateur (nom, prenom, email, motDePasse, role, dateCreation, statut) VALUES
('Martin', 'Sophie', 'sophie.martin@edulearn.com', MD5('pass123'), 'enseignant', '2025-01-10', 'actif'),
('Bernard', 'Lucas', 'lucas.bernard@edulearn.com', MD5('pass456'), 'enseignant', '2025-02-15', 'actif'),
('Dubois', 'Marie', 'marie.dubois@edulearn.com', MD5('pass789'), 'enseignant', '2025-03-01', 'actif'),
('Leroy', 'Antoine', 'antoine.leroy@gmail.com', MD5('etud001'), 'etudiant', '2025-04-01', 'actif'),
('Moreau', 'Emma', 'emma.moreau@gmail.com', MD5('etud002'), 'etudiant', '2025-04-05', 'actif'),
('Petit', 'Nathan', 'nathan.petit@gmail.com', MD5('etud003'), 'etudiant', '2025-05-10', 'actif'),
('Simon', 'Clara', 'clara.simon@gmail.com', MD5('etud004'), 'etudiant', '2025-05-20', 'actif'),
('Admin', 'System', 'admin@edulearn.com', MD5('admin999'), 'admin', '2025-01-01', 'actif');

-- 3. ENSEIGNANTS
INSERT INTO Enseignant (idEnseignant, specialite, experience, biographie) VALUES
(1, 'Développement Web & Python', 8, 'Développeuse Fullstack avec 8 ans d''expérience en Python et Django.'),
(2, 'Cybersécurité & Réseaux', 12, 'Expert certifié CISSP et formateur en sécurité offensive.'),
(3, 'Intelligence Artificielle', 6, 'Docteure en Machine Learning spécialisée en Deep Learning.');

-- 4. ETUDIANTS
INSERT INTO Etudiant (idEtudiant, niveau, dateInscription, solde) VALUES
(4, 'debutant', '2025-04-01', 250.00),
(5, 'intermediaire', '2025-04-05', 420.00),
(6, 'avance', '2025-05-10', 95.00),
(7, 'debutant', '2025-05-20', 10.00);

-- 5. ADMINISTRATEURS
INSERT INTO Administrateur (idAdmin, niveauAcces) VALUES
(8, 'super');

-- 6. COURS
INSERT INTO Cours (titre, description, prix, dateCreation, dureeHeures, niveau, estPublie, idEnseignant, idCategorie) VALUES
('Python pour débutants', 'Apprenez le langage le plus populaire : variables, listes, boucles et algorithmes de base.', 29.99, '2025-02-01', 15, 'debutant', 1, 1, 1),
('Design UI/UX Premium', 'Créez des maquettes web et mobiles magnifiques de A à Z avec Figma et appliquez la psychologie des couleurs.', 39.99, '2025-02-15', 20, 'debutant', 1, 1, 2),
('Ethical Hacking - Niveau 1', 'Apprenez à sécuriser vos architectures, analyser les ports et réaliser des audits de sécurité avec Nmap.', 89.99, '2025-03-10', 35, 'intermediaire', 1, 2, 3),
('Machine Learning Pratique', 'Découvrez les modèles prédictifs classiques : régression, classification et clustering avec Scikit-Learn.', 69.99, '2025-04-01', 25, 'intermediaire', 1, 3, 5),
('SQL et Modélisation', 'Apprenez à concevoir des schémas relationnels parfaits et à écrire des requêtes SQL ultra-rapides.', 0.00, '2025-04-15', 12, 'debutant', 1, 1, 4);

-- 7. CHAPITRES
INSERT INTO Chapitre (titreChapitre, contenu, ordreChapitre, dureeMin, idCours) VALUES
('Introduction & Installation', 'Python est un langage interprété, multi-paradigmes et multi-plateformes. Pour commencer, nous allons installer Python 3.10 ainsi que l''éditeur VS Code. Nous écrirons ensuite notre premier script "Hello World".', 1, 30, 1),
('Les variables et les calculs', 'En Python, les variables sont dynamiquement typées. Nous allons voir comment déclarer des entiers (int), des nombres à virgule (float) et des chaînes de caractères (str), puis comment réaliser des opérations mathématiques élémentaires.', 2, 45, 1),
('Structures de décision', 'Pour rendre notre code intelligent, nous devons prendre des décisions. Nous étudierons ici les conditions if, elif et else, ainsi que les opérateurs logiques and, or et not.', 3, 50, 1),
('Les boucles d''itération', 'Les boucles permettent de répéter des instructions. Nous explorerons la boucle "for" pour parcourir des listes et la boucle "while" pour répéter des actions tant qu''une condition reste vraie.', 4, 60, 1),
('Découvrir l''interface Figma', 'Dans ce chapitre de démarrage, nous allons configurer notre espace de travail dans Figma. Nous explorerons les grilles de mise en page, les calques, et la création de cadres (frames) pour le web et le mobile.', 1, 40, 2),
('Composants et Auto-layout', 'L''auto-layout est l''outil indispensable pour concevoir des designs réactifs. Nous verrons comment concevoir des boutons extensibles et des grilles de cartes flexibles qui s''adaptent automatiquement.', 2, 70, 2),
('Introduction à la cybersécurité', 'Comprendre les piliers essentiels de la sécurité offensive et défensive : la triade CIA (Confidentialité, Intégrité, Disponibilité) ainsi que les principaux types de vecteurs d''attaque.', 1, 55, 3),
('Scanning réseau avec Nmap', 'Nmap est l''outil standard d''exploration réseau. Nous apprendrons à effectuer un scan de ports TCP et UDP, à détecter les systèmes d''exploitation et à identifier les services vulnérables.', 2, 90, 3),
('Introduction aux SGBD', 'Qu''est-ce qu''une base de données relationnelle ? Nous définirons les notions de tables, clés primaires et clés étrangères, et installerons MySQL via XAMPP pour commencer à écrire des requêtes.', 1, 30, 5),
('Sélections et filtrages', 'Le langage SQL commence par SELECT. Nous apprendrons à extraire des colonnes spécifiques de nos tables, à trier les données avec ORDER BY et à filtrer les lignes grâce aux opérateurs de la clause WHERE.', 2, 60, 5);

-- 8. RESSOURCES
INSERT INTO Ressource (nomFichier, type, url, idChapitre) VALUES
('python_install_guide.pdf', 'pdf', 'https://edulearn.com/res/python_install_guide.pdf', 1),
('intro_script.py', 'autre', 'https://edulearn.com/res/intro_script.py', 1),
('variables_exercices.pdf', 'pdf', 'https://edulearn.com/res/variables_exercices.pdf', 2),
('figma_cheatsheet.pdf', 'pdf', 'https://edulearn.com/res/figma_cheatsheet.pdf', 5),
('nmap_cheat_sheet.pdf', 'pdf', 'https://edulearn.com/res/nmap_cheat_sheet.pdf', 8),
('sql_select_exercices.pdf', 'pdf', 'https://edulearn.com/res/sql_select_exercices.pdf', 10);

-- 9. INSCRIPTIONS
INSERT INTO Inscription (dateInscription, statut, typeAbonnement, idEtudiant, idCours) VALUES
('2025-04-10', 'actif', 'unique', 4, 1),
('2025-04-12', 'actif', 'unique', 4, 5),
('2025-04-15', 'actif', 'mensuel', 5, 1),
('2025-05-02', 'actif', 'annuel', 5, 2);

-- 10. PAIEMENTS
INSERT INTO Paiement (montant, datePaiement, methode, statut, idInscription) VALUES
(29.99, '2025-04-10', 'solde', 'valide', 1),
(0.00, '2025-04-12', 'gratuit', 'valide', 2),
(9.99, '2025-04-15', 'solde', 'valide', 3),
(79.99, '2025-05-02', 'carte', 'valide', 4);

-- 11. QUIZ
INSERT INTO Quiz (titreQuiz, scoreMax, dureeMin, idCours) VALUES
('Quiz 1 : Syntaxe et Variables', 100, 15, 1),
('Quiz 2 : Structures Conditionnelles', 100, 20, 1),
('Quiz Figma : Prototypage et Auto-layout', 100, 30, 2);

-- 12. QUESTIONS
INSERT INTO Question (contenuQuestion, optionA, optionB, optionC, optionD, bonneReponse, points, idQuiz) VALUES
('Quel mot-clé est utilisé pour initialiser une fonction en Python ?', 'function', 'def', 'initialize', 'fn', 'B', 25, 1),
('Quel type est renvoyé par la valeur de 15.4 ?', 'int', 'string', 'float', 'boolean', 'C', 25, 1),
('Quel opérateur permet de vérifier si deux valeurs sont strictement égales ?', '=', '==', '===', '!=', 'B', 25, 1),
('Comment insère-t-on un commentaire sur une ligne en Python ?', '//', '/*', '#', '--', 'C', 25, 1),
('Quelle clause permet d''exécuter un code alternatif si "if" est faux ?', 'else if', 'elseif', 'elif', 'otherwise', 'C', 50, 2),
('Quelle condition valide qu''une variable x est entre 10 et 20 inclus ?', '10 < x < 20', 'x >= 10 and x <= 20', 'x in range(10, 20)', 'x => 10 or x <= 20', 'B', 50, 2);

-- 13. RESULTATS QUIZ
INSERT INTO ResultatQuiz (score, datePassage, tentative, idEtudiant, idQuiz) VALUES
(100, '2025-04-12', 1, 4, 1),
(50, '2025-04-13', 1, 4, 2),
(75, '2025-04-16', 1, 5, 1);

-- 14. AVIS
INSERT INTO Avis (note, commentaire, dateAvis, idEtudiant, idCours) VALUES
(5, 'Excellent cours d''introduction à Python. Les concepts sont expliqués avec beaucoup de clarté !', '2025-04-15', 4, 1),
(4, 'Très pratique pour Figma. Les exemples d''auto-layout m''ont fait gagner énormément de temps.', '2025-05-05', 5, 2);

-- 15. PROGRESSIONS
INSERT INTO Progression (estTermine, dateDernierAcces, idEtudiant, idChapitre) VALUES
(1, '2025-04-11', 4, 1),
(1, '2025-04-12', 4, 2),
(1, '2025-04-16', 5, 1);

-- 16. NOTIFICATIONS
INSERT INTO Notification (contenu, dateNotification, estLue, idUser) VALUES
('Bienvenue sur EduLearn ! Votre compte étudiant est configuré avec 100 € de bienvenue offert.', '2025-04-01 09:00:00', 1, 4),
('Inscription confirmée au cours : Python pour débutants.', '2025-04-10 10:30:00', 1, 4),
('Vous avez rechargé votre compte avec succès de 150.00 € !', '2025-04-10 10:31:00', 1, 4);

-- 17. FAVORI
INSERT INTO Favori (idEtudiant, idCours, dateAjout) VALUES
(4, 2, '2025-04-11'),
(5, 3, '2025-04-16');

COMMIT;
