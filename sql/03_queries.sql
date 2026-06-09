-- ============================================================
--  EduLearn – Requêtes SQL de démonstration
--  Pour la vidéo de présentation
-- ============================================================
USE edulearn;

-- ============================================================
-- REQUÊTE 1 : Voir les cours suivis par un étudiant
-- ============================================================
SELECT
    c.titre          AS Cours,
    c.niveau         AS Niveau,
    cat.nomCategorie AS Catégorie,
    i.statut         AS StatutInscription,
    i.dateInscription AS DateInscription,
    CONCAT(u.prenom, ' ', u.nom) AS Enseignant
FROM Inscription i
JOIN Cours      c   ON c.idCours      = i.idCours
JOIN Etudiant   e   ON e.idEtudiant   = i.idEtudiant
JOIN Utilisateur ue ON ue.idUser      = e.idEtudiant
JOIN Enseignant  en ON en.idEnseignant = c.idEnseignant
JOIN Utilisateur u  ON u.idUser       = en.idEnseignant
LEFT JOIN Categorie cat ON cat.idCategorie = c.idCategorie
WHERE i.idEtudiant = 5  -- Emma Moreau
ORDER BY i.dateInscription;

-- ============================================================
-- REQUÊTE 2 : Voir les étudiants inscrits à un cours
-- ============================================================
SELECT
    CONCAT(u.prenom, ' ', u.nom) AS Étudiant,
    u.email                       AS Email,
    e.niveau                      AS Niveau,
    i.dateInscription             AS DateInscription,
    i.statut                      AS Statut,
    p.montant                     AS Montant,
    p.methode                     AS Méthode
FROM Inscription i
JOIN Etudiant    e ON e.idEtudiant = i.idEtudiant
JOIN Utilisateur u ON u.idUser     = e.idEtudiant
JOIN Paiement    p ON p.idInscription = i.idInscription
WHERE i.idCours = 1  -- Python pour débutants
ORDER BY i.dateInscription;

-- ============================================================
-- REQUÊTE 3 : Progression d'un étudiant dans un cours
-- ============================================================
SELECT
    ch.ordreChapitre              AS Ordre,
    ch.titreChapitre              AS Chapitre,
    ch.dureeMin                   AS DuréeMin,
    IF(p.estTermine = 1, '✓ Terminé', '⏳ En cours') AS Statut,
    p.dateDernierAcces            AS DernierAccès
FROM Chapitre  ch
LEFT JOIN Progression p
    ON p.idChapitre = ch.idChapitre AND p.idEtudiant = 4
WHERE ch.idCours = 1
ORDER BY ch.ordreChapitre;

-- ============================================================
-- REQUÊTE 4 : Résultats de quiz d'un étudiant avec comparaison au max
-- ============================================================
SELECT
    q.titreQuiz                            AS Quiz,
    rq.score                               AS Score,
    q.scoreMax                             AS ScoreMax,
    ROUND(rq.score * 100.0 / q.scoreMax, 1) AS Pourcentage,
    rq.datePassage                         AS DatePassage,
    rq.tentative                           AS Tentative,
    CASE WHEN rq.score >= q.scoreMax * 0.7 THEN 'RÉUSSI' ELSE 'ÉCHOUÉ' END AS Résultat
FROM ResultatQuiz rq
JOIN Quiz         q  ON q.idQuiz    = rq.idQuiz
JOIN Cours        c  ON c.idCours   = q.idCours
WHERE rq.idEtudiant = 5  -- Emma
ORDER BY rq.datePassage;

-- ============================================================
-- REQUÊTE 5 : Statistiques globales de la plateforme
-- ============================================================
SELECT
    (SELECT COUNT(*) FROM Cours    WHERE estPublie = 1)      AS NbCoursPublies,
    (SELECT COUNT(*) FROM Etudiant)                           AS NbEtudiants,
    (SELECT COUNT(*) FROM Enseignant)                         AS NbEnseignants,
    (SELECT COUNT(*) FROM Inscription WHERE statut = 'actif') AS NbInscriptionsActives,
    (SELECT ROUND(SUM(montant),2) FROM Paiement WHERE statut = 'valide') AS RevenuTotal,
    (SELECT COUNT(*) FROM Certificat)                         AS NbCertificats;

-- ============================================================
-- REQUÊTE 6 : Classement des cours par note moyenne
-- ============================================================
SELECT
    c.titre                      AS Cours,
    CONCAT(u.prenom,' ',u.nom)   AS Enseignant,
    COUNT(a.idAvis)              AS NbAvis,
    ROUND(AVG(a.note),2)         AS NoteMoyenne,
    COUNT(i.idInscription)       AS NbInscrits
FROM Cours      c
JOIN Enseignant en ON en.idEnseignant = c.idEnseignant
JOIN Utilisateur u ON u.idUser        = en.idEnseignant
LEFT JOIN Avis  a  ON a.idCours       = c.idCours
LEFT JOIN Inscription i ON i.idCours  = c.idCours
WHERE c.estPublie = 1
GROUP BY c.idCours, c.titre, u.prenom, u.nom
ORDER BY NoteMoyenne DESC, NbInscrits DESC;

-- ============================================================
-- REQUÊTE 7 : Cours avec leur progression complète par étudiant
-- ============================================================
SELECT
    CONCAT(u.prenom,' ',u.nom) AS Étudiant,
    c.titre                    AS Cours,
    COUNT(ch.idChapitre)       AS TotalChapitres,
    COUNT(p.idProgression)     AS ChapitresAccédés,
    SUM(p.estTermine)          AS ChapitresTerminés,
    ROUND(SUM(p.estTermine)*100.0 / COUNT(ch.idChapitre), 1) AS PourcentageComplétion
FROM Inscription i
JOIN Etudiant    e  ON e.idEtudiant = i.idEtudiant
JOIN Utilisateur u  ON u.idUser     = e.idEtudiant
JOIN Cours       c  ON c.idCours    = i.idCours
JOIN Chapitre    ch ON ch.idCours   = c.idCours
LEFT JOIN Progression p ON p.idChapitre = ch.idChapitre AND p.idEtudiant = e.idEtudiant
GROUP BY i.idInscription, u.prenom, u.nom, c.titre
ORDER BY PourcentageComplétion DESC;

-- ============================================================
-- REQUÊTE 8 : Revenus par enseignant
-- ============================================================
SELECT
    CONCAT(u.prenom,' ',u.nom) AS Enseignant,
    en.specialite              AS Spécialité,
    COUNT(DISTINCT c.idCours)  AS NbCours,
    COUNT(i.idInscription)     AS NbInscriptions,
    ROUND(SUM(p.montant),2)    AS RevenuTotal
FROM Enseignant  en
JOIN Utilisateur u  ON u.idUser      = en.idEnseignant
JOIN Cours       c  ON c.idEnseignant = en.idEnseignant
LEFT JOIN Inscription i ON i.idCours = c.idCours
LEFT JOIN Paiement    p ON p.idInscription = i.idInscription AND p.statut = 'valide'
GROUP BY en.idEnseignant, u.prenom, u.nom, en.specialite
ORDER BY RevenuTotal DESC;

-- ============================================================
-- REQUÊTE 9 : Vérification ISA – aucun utilisateur dans 2 sous-classes
-- ============================================================
SELECT u.idUser, u.email, u.role,
    IF(et.idEtudiant IS NOT NULL,    'OUI', 'NON') AS EstEtudiant,
    IF(en.idEnseignant IS NOT NULL,  'OUI', 'NON') AS EstEnseignant,
    IF(ad.idAdmin IS NOT NULL,       'OUI', 'NON') AS EstAdmin
FROM Utilisateur u
LEFT JOIN Etudiant      et ON et.idEtudiant    = u.idUser
LEFT JOIN Enseignant    en ON en.idEnseignant   = u.idUser
LEFT JOIN Administrateur ad ON ad.idAdmin       = u.idUser
ORDER BY u.role, u.idUser;

-- ============================================================
-- REQUÊTE 10 : Certificats délivrés avec vérification
-- ============================================================
SELECT
    cert.codeVerification          AS CodeCertificat,
    CONCAT(u.prenom,' ',u.nom)     AS Étudiant,
    c.titre                        AS Cours,
    CONCAT(ue.prenom,' ',ue.nom)   AS Enseignant,
    cert.dateObtention             AS DateObtention
FROM Certificat  cert
JOIN Etudiant    e   ON e.idEtudiant   = cert.idEtudiant
JOIN Utilisateur u   ON u.idUser       = e.idEtudiant
JOIN Cours       c   ON c.idCours      = cert.idCours
JOIN Enseignant  en  ON en.idEnseignant = c.idEnseignant
JOIN Utilisateur ue  ON ue.idUser      = en.idEnseignant
ORDER BY cert.dateObtention;

-- ============================================================
-- REQUÊTE 11 : Dépendances d'inclusion vérifiées (Diagnostic)
-- ============================================================
-- Vérifier que tout étudiant est dans Utilisateur
SELECT 'Etudiant ⊆ Utilisateur' AS Contrainte,
    COUNT(*) AS ViolationCount
FROM Etudiant e
WHERE NOT EXISTS (SELECT 1 FROM Utilisateur u WHERE u.idUser = e.idEtudiant)
UNION ALL
-- Vérifier que tout enseignant est dans Utilisateur
SELECT 'Enseignant ⊆ Utilisateur',
    COUNT(*)
FROM Enseignant en
WHERE NOT EXISTS (SELECT 1 FROM Utilisateur u WHERE u.idUser = en.idEnseignant)
UNION ALL
-- Vérifier que tout cours a un enseignant valide
SELECT 'Cours.idEnseignant ⊆ Enseignant.idEnseignant',
    COUNT(*)
FROM Cours c
WHERE NOT EXISTS (SELECT 1 FROM Enseignant en WHERE en.idEnseignant = c.idEnseignant)
UNION ALL
-- Vérifier que toute inscription a un étudiant et un cours valides
SELECT 'Inscription.idEtudiant ⊆ Etudiant.idEtudiant',
    COUNT(*)
FROM Inscription i
WHERE NOT EXISTS (SELECT 1 FROM Etudiant e WHERE e.idEtudiant = i.idEtudiant);
