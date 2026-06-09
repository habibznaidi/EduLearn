-- ============================================================
--  EduLearn – Script de création des tables
--  SGBD : MySQL 8.0+
--  Auteur : EduLearn Team
--  Date   : 2026-05-20
-- ============================================================

DROP DATABASE IF EXISTS edulearn;
CREATE DATABASE edulearn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edulearn;

-- ============================================================
-- 1. CATEGORIE
--    Représente une entité
--    Un tuple (idCategorie, nomCategorie, description) signifie :
--    la catégorie idCategorie a pour nom nomCategorie et pour description description.
-- ============================================================
CREATE TABLE Categorie (
    idCategorie   INT            NOT NULL AUTO_INCREMENT,
    nomCategorie  VARCHAR(100)   NOT NULL,
    description   TEXT,
    CONSTRAINT pk_categorie PRIMARY KEY (idCategorie),
    CONSTRAINT uq_categorie_nom UNIQUE (nomCategorie)
);

-- ============================================================
-- 2. UTILISATEUR  (super-classe ISA)
--    Représente une entité
--    Un tuple (idUser, nom, prenom, email, motDePasse, role, dateCreation, statut)
--    signifie : l'utilisateur idUser s'appelle prenom nom, a l'adresse email email,
--    joue le rôle role, et son compte a été créé le dateCreation.
-- ============================================================
CREATE TABLE Utilisateur (
    idUser        INT            NOT NULL AUTO_INCREMENT,
    nom           VARCHAR(100)   NOT NULL,
    prenom        VARCHAR(100)   NOT NULL,
    email         VARCHAR(255)   NOT NULL,
    motDePasse    VARCHAR(255)   NOT NULL,
    role          ENUM('etudiant','enseignant','admin') NOT NULL,
    dateCreation  DATE           NOT NULL DEFAULT (CURRENT_DATE),
    statut        ENUM('actif','inactif','banni') NOT NULL DEFAULT 'actif',
    CONSTRAINT pk_utilisateur  PRIMARY KEY (idUser),
    CONSTRAINT uq_utilisateur_email UNIQUE (email),
    CONSTRAINT ck_email_format CHECK (email LIKE '%@%.%')
);

-- ============================================================
-- 3. ETUDIANT  (sous-classe ISA, disjointe, totale avec Enseignant + Admin)
--    Représente une entité (spécialisation)
--    Un tuple (idEtudiant, niveau, dateInscription) signifie :
--    l'utilisateur idEtudiant est un étudiant de niveau niveau,
--    inscrit sur la plateforme le dateInscription.
-- ============================================================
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

-- ============================================================
-- 4. ENSEIGNANT  (sous-classe ISA, disjointe)
--    Représente une entité (spécialisation)
--    Un tuple (idEnseignant, specialite, experience, biographie) signifie :
--    l'utilisateur idEnseignant est un enseignant spécialisé en specialite,
--    avec experience années d'expérience.
-- ============================================================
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

-- ============================================================
-- 5. ADMINISTRATEUR  (sous-classe ISA, disjointe)
--    Représente une entité (spécialisation)
--    Un tuple (idAdmin, niveauAcces) signifie :
--    l'utilisateur idAdmin est un administrateur avec le niveau d'accès niveauAcces.
-- ============================================================
CREATE TABLE Administrateur (
    idAdmin      INT          NOT NULL,
    niveauAcces  ENUM('super','standard') NOT NULL DEFAULT 'standard',
    CONSTRAINT pk_admin PRIMARY KEY (idAdmin),
    CONSTRAINT fk_admin_user FOREIGN KEY (idAdmin)
        REFERENCES Utilisateur(idUser) ON DELETE CASCADE ON UPDATE CASCADE
);

-- ============================================================
-- 6. COURS
--    Représente une entité
--    Un tuple (idCours, titre, description, prix, dateCreation, dureeHeures,
--              idEnseignant, idCategorie) signifie :
--    le cours idCours intitulé titre, créé par l'enseignant idEnseignant,
--    appartient à la catégorie idCategorie, coûte prix et dure dureeHeures heures.
-- ============================================================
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

-- ============================================================
-- 7. CHAPITRE
--    Représente une entité
--    Un tuple (idChapitre, titreChapitre, contenu, ordreChapitre, dureeMin, idCours)
--    signifie : le chapitre idChapitre, en position ordreChapitre dans le cours idCours,
--    s'intitule titreChapitre et dure dureeMin minutes.
-- ============================================================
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

-- ============================================================
-- 8. RESSOURCE
--    Représente une entité
--    Un tuple (idRessource, nomFichier, type, url, idChapitre) signifie :
--    la ressource idRessource de type type, accessible via url,
--    est attachée au chapitre idChapitre.
-- ============================================================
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

-- ============================================================
-- 9. INSCRIPTION  (association N:N entre Etudiant et Cours)
--    Représente une association
--    Un tuple (idInscription, dateInscription, statut, idEtudiant, idCours)
--    signifie : l'étudiant idEtudiant s'est inscrit au cours idCours le dateInscription,
--    et son inscription a le statut statut.
-- ============================================================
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
    CONSTRAINT uq_inscription UNIQUE (idEtudiant, idCours)  -- Un étudiant ne s'inscrit qu'une fois
);

-- ============================================================
-- 10. PAIEMENT
--     Représente une entité liée à l'inscription
--     Un tuple (idPaiement, montant, datePaiement, methode, statut, idInscription)
--     signifie : le paiement idPaiement de montant montant a été effectué le datePaiement
--     via la méthode methode pour l'inscription idInscription.
-- ============================================================
CREATE TABLE Paiement (
    idPaiement    INT            NOT NULL AUTO_INCREMENT,
    montant       DECIMAL(10,2)  NOT NULL,
    datePaiement  DATE           NOT NULL DEFAULT (CURRENT_DATE),
    methode       ENUM('carte','virement','paypal','gratuit') NOT NULL,
    statut        ENUM('en_attente','valide','refuse','rembourse') NOT NULL DEFAULT 'en_attente',
    idInscription INT            NOT NULL,
    CONSTRAINT pk_paiement PRIMARY KEY (idPaiement),
    CONSTRAINT fk_paiement_inscription FOREIGN KEY (idInscription)
        REFERENCES Inscription(idInscription) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT uq_paiement_inscription UNIQUE (idInscription), -- 1 paiement par inscription
    CONSTRAINT ck_montant_pos CHECK (montant >= 0)
);

-- ============================================================
-- 11. QUIZ
--     Représente une entité
--     Un tuple (idQuiz, titreQuiz, scoreMax, dureeMin, idCours) signifie :
--     le quiz idQuiz intitulé titreQuiz, associé au cours idCours,
--     a un score maximal de scoreMax et une durée de dureeMin minutes.
-- ============================================================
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

-- ============================================================
-- 12. QUESTION
--     Représente une entité
--     Un tuple (idQuestion, contenuQuestion, optionA, optionB, optionC, optionD,
--               bonneReponse, points, idQuiz) signifie :
--     la question idQuestion appartient au quiz idQuiz, propose les options A-D,
--     la bonne réponse est bonneReponse et vaut points points.
-- ============================================================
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

-- ============================================================
-- 13. RESULTATQUIZ  (association entre Etudiant et Quiz)
--     Représente une association
--     Un tuple (idResultat, score, datePassage, idEtudiant, idQuiz) signifie :
--     l'étudiant idEtudiant a passé le quiz idQuiz le datePassage et a obtenu score.
-- ============================================================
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
    -- NOTE : la contrainte score <= scoreMax du quiz est vérifiée par trigger
);

-- ============================================================
-- 14. CERTIFICAT
--     Représente une entité
--     Un tuple (idCertificat, dateObtention, codeVerification, idEtudiant, idCours)
--     signifie : l'étudiant idEtudiant a obtenu un certificat pour le cours idCours
--     le dateObtention, identifiable par codeVerification.
-- ============================================================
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

-- ============================================================
-- 15. AVIS
--     Représente une association (Etudiant, Cours)
--     Un tuple (idAvis, note, commentaire, dateAvis, idEtudiant, idCours) signifie :
--     l'étudiant idEtudiant a donné la note note au cours idCours le dateAvis.
-- ============================================================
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

-- ============================================================
-- 16. PROGRESSION
--     Représente une association (Etudiant, Chapitre)
--     Un tuple (idProgression, estTermine, dateDernierAcces, idEtudiant, idChapitre)
--     signifie : l'étudiant idEtudiant a accédé au chapitre idChapitre
--     pour la dernière fois le dateDernierAcces, et a terminé : estTermine.
-- ============================================================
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

-- ============================================================
-- 17. NOTIFICATION
--     Représente une entité
--     Un tuple (idNotification, contenu, dateNotification, estLue, idUser) signifie :
--     la notification idNotification envoyée à l'utilisateur idUser le dateNotification,
--     de contenu contenu, a été lue : estLue.
-- ============================================================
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

-- ============================================================
-- 18. FAVORI  (association Etudiant × Cours)
--     Représente une association
--     Un tuple (idEtudiant, idCours, dateAjout) signifie :
--     l'étudiant idEtudiant a ajouté le cours idCours à ses favoris le dateAjout.
-- ============================================================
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

-- ============================================================
-- TRIGGER : vérifier score <= scoreMax du quiz correspondant
-- ============================================================
DELIMITER $$
CREATE TRIGGER trg_check_score_before_insert
BEFORE INSERT ON ResultatQuiz
FOR EACH ROW
BEGIN
    DECLARE vScoreMax INT;
    SELECT scoreMax INTO vScoreMax FROM Quiz WHERE idQuiz = NEW.idQuiz;
    IF NEW.score > vScoreMax THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le score ne peut pas dépasser le score maximal du quiz.';
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_check_score_before_update
BEFORE UPDATE ON ResultatQuiz
FOR EACH ROW
BEGIN
    DECLARE vScoreMax INT;
    SELECT scoreMax INTO vScoreMax FROM Quiz WHERE idQuiz = NEW.idQuiz;
    IF NEW.score > vScoreMax THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Le score ne peut pas dépasser le score maximal du quiz.';
    END IF;
END$$
DELIMITER ;

-- ============================================================
-- TRIGGER : cohérence ISA – empêcher un même utilisateur
--           d'être à la fois dans deux sous-classes
-- ============================================================
DELIMITER $$
CREATE TRIGGER trg_isa_etudiant_insert
BEFORE INSERT ON Etudiant
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM Enseignant WHERE idEnseignant = NEW.idEtudiant) OR
       EXISTS (SELECT 1 FROM Administrateur WHERE idAdmin = NEW.idEtudiant) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un utilisateur ne peut appartenir qu''à une seule sous-classe ISA.';
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_isa_enseignant_insert
BEFORE INSERT ON Enseignant
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM Etudiant WHERE idEtudiant = NEW.idEnseignant) OR
       EXISTS (SELECT 1 FROM Administrateur WHERE idAdmin = NEW.idEnseignant) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un utilisateur ne peut appartenir qu''à une seule sous-classe ISA.';
    END IF;
END$$
DELIMITER ;

DELIMITER $$
CREATE TRIGGER trg_isa_admin_insert
BEFORE INSERT ON Administrateur
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM Etudiant WHERE idEtudiant = NEW.idAdmin) OR
       EXISTS (SELECT 1 FROM Enseignant WHERE idEnseignant = NEW.idAdmin) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un utilisateur ne peut appartenir qu''à une seule sous-classe ISA.';
    END IF;
END$$
DELIMITER ;
