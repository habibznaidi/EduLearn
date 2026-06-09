-- ============================================================
--  EduLearn – Jeu de données de démonstration
--  Au moins 5 tuples par relation
-- ============================================================
USE edulearn;

-- ============================================================
-- 1. CATEGORIE
-- ============================================================
INSERT INTO Categorie (nomCategorie, description) VALUES
('Programmation',    'Cours de développement logiciel et algorithmique'),
('Design',           'Cours de design graphique, UI/UX et création visuelle'),
('Cybersécurité',    'Cours sur la sécurité informatique et les systèmes'),
('Base de données',  'Modélisation, SQL et administration de données'),
('Intelligence Artificielle', 'Machine learning, deep learning et IA générative'),
('Réseaux',          'Protocoles, administration réseau et infrastructure');

-- ============================================================
-- 2. UTILISATEUR (super-classe ISA)
-- ============================================================
INSERT INTO Utilisateur (nom, prenom, email, motDePasse, role, dateCreation, statut) VALUES
-- Enseignants (idUser 1-3)
('Martin',    'Sophie',   'sophie.martin@edulearn.com',   MD5('pass123'), 'enseignant', '2024-01-10', 'actif'),
('Bernard',   'Lucas',    'lucas.bernard@edulearn.com',   MD5('pass456'), 'enseignant', '2024-02-15', 'actif'),
('Dubois',    'Marie',    'marie.dubois@edulearn.com',    MD5('pass789'), 'enseignant', '2024-03-01', 'actif'),
-- Étudiants (idUser 4-9)
('Leroy',     'Antoine',  'antoine.leroy@gmail.com',      MD5('etud001'), 'etudiant',   '2024-04-01', 'actif'),
('Moreau',    'Emma',     'emma.moreau@gmail.com',        MD5('etud002'), 'etudiant',   '2024-04-05', 'actif'),
('Petit',     'Nathan',   'nathan.petit@gmail.com',       MD5('etud003'), 'etudiant',   '2024-05-10', 'actif'),
('Simon',     'Clara',    'clara.simon@gmail.com',        MD5('etud004'), 'etudiant',   '2024-05-20', 'actif'),
('Laurent',   'Hugo',     'hugo.laurent@gmail.com',       MD5('etud005'), 'etudiant',   '2024-06-01', 'actif'),
('Garcia',    'Léa',      'lea.garcia@gmail.com',         MD5('etud006'), 'etudiant',   '2024-06-15', 'actif'),
-- Administrateur (idUser 10)
('Admin',     'System',   'admin@edulearn.com',           MD5('admin999'), 'admin',     '2024-01-01', 'actif');

-- ============================================================
-- 3. ENSEIGNANT (sous-classe ISA)
-- ============================================================
INSERT INTO Enseignant (idEnseignant, specialite, experience, biographie) VALUES
(1, 'Développement Web & Python',  8,  'Ingénieure logiciel avec 8 ans d''expérience en Python et développement web full-stack.'),
(2, 'Cybersécurité & Réseaux',     12, 'Expert en sécurité informatique, certifié CISSP et CEH.'),
(3, 'Intelligence Artificielle',   6,  'Docteure en machine learning, spécialisée en NLP et vision par ordinateur.');

-- ============================================================
-- 4. ETUDIANT (sous-classe ISA)
-- ============================================================
INSERT INTO Etudiant (idEtudiant, niveau, dateInscription) VALUES
(4,  'debutant',       '2024-04-01'),
(5,  'intermediaire',  '2024-04-05'),
(6,  'avance',         '2024-05-10'),
(7,  'debutant',       '2024-05-20'),
(8,  'intermediaire',  '2024-06-01'),
(9,  'avance',         '2024-06-15');

-- ============================================================
-- 5. ADMINISTRATEUR (sous-classe ISA)
-- ============================================================
INSERT INTO Administrateur (idAdmin, niveauAcces) VALUES
(10, 'super');

-- ============================================================
-- 6. COURS
-- ============================================================
INSERT INTO Cours (titre, description, prix, dateCreation, dureeHeures, niveau, estPublie, idEnseignant, idCategorie) VALUES
('Python pour débutants',           'Apprenez Python de zéro : variables, boucles, fonctions.', 49.99, '2024-02-01', 20, 'debutant',      1, 1, 1),
('Développement Web avec Django',   'Construisez des applications web robustes avec Django.',   79.99, '2024-03-10', 35, 'intermediaire', 1, 1, 1),
('Ethical Hacking – Niveau 1',      'Introduction au test de pénétration et à la cybersécurité.', 89.99, '2024-04-05', 40, 'intermediaire', 1, 2, 3),
('Machine Learning avec Scikit-Learn', 'Algorithmes de ML classiques : régression, classification, clustering.', 99.99, '2024-05-01', 45, 'avance', 1, 3, 5),
('SQL & Modélisation de BDD',       'Conception relationnelle, SQL avancé et normalisation.',   59.99, '2024-05-15', 25, 'intermediaire', 1, 1, 4),
('Sécurité des réseaux',            'Firewalls, VPN, IDS/IPS et protocoles sécurisés.',         74.99, '2024-06-01', 30, 'avance',        1, 2, 3),
('Deep Learning & TensorFlow',      'Réseaux de neurones profonds et applications pratiques.',  119.99,'2024-06-20', 50, 'avance',        1, 3, 5);

-- ============================================================
-- 7. CHAPITRE
-- ============================================================
INSERT INTO Chapitre (titreChapitre, contenu, ordreChapitre, dureeMin, idCours) VALUES
-- Cours 1 : Python pour débutants
('Introduction à Python',        'Histoire de Python, installation, premier script Hello World.',           1, 45, 1),
('Variables et types de données','Entiers, flottants, chaînes, booléens et None.',                         2, 60, 1),
('Structures de contrôle',       'if/elif/else, boucles for et while, break et continue.',                 3, 75, 1),
('Fonctions',                    'Définition, paramètres, retour de valeurs, fonctions lambda.',            4, 60, 1),
('Modules et bibliothèques',     'Import de modules, pip, os, sys, math.',                                  5, 45, 1),
-- Cours 2 : Django
('Architecture MVC/MVT',         'Comprendre le pattern Django MVT et la structure d''un projet.',          1, 60, 2),
('Modèles Django',               'ORM Django : définir des modèles, migrations, requêtes.',                 2, 90, 2),
('Vues et templates',            'Vues basées sur les fonctions, templates Jinja2, héritage.',              3, 75, 2),
('Formulaires',                  'Formulaires Django, validation, ModelForm.',                              4, 60, 2),
('Authentification',             'Système d''authentification Django, sessions, permissions.',              5, 60, 2),
-- Cours 3 : Ethical Hacking
('Introduction à la cybersécurité','Concepts de base, CIA triad, types d''attaques.',                      1, 50, 3),
('Reconnaissance et OSINT',      'Collecte passive d''informations, Shodan, Google dorks.',                2, 70, 3),
('Scanning et énumération',      'Nmap, Nessus, identification de services.',                              3, 80, 3),
('Exploitation basique',         'Metasploit Framework, vulnérabilités communes.',                         4, 90, 3),
('Rapport de pentest',           'Rédiger un rapport professionnel de test d''intrusion.',                  5, 45, 3),
-- Cours 4 : Machine Learning
('Introduction au ML',           'Apprentissage supervisé vs non supervisé, workflow ML.',                 1, 60, 4),
('Régression linéaire',          'Régression simple et multiple, gradient descent.',                       2, 75, 4),
('Classification',               'Arbres de décision, SVM, K-NN, évaluation de modèles.',                 3, 90, 4),
('Clustering',                   'K-Means, DBSCAN, réduction de dimensionnalité PCA.',                    4, 75, 4),
('Validation croisée',           'Cross-validation, hyperparamètres, GridSearchCV.',                       5, 60, 4),
-- Cours 5 : SQL
('Introduction aux bases de données','Historique, types de BDD, SGBD populaires.',                        1, 40, 5),
('Modélisation ER/EER',          'Entités, relations, cardinalités, spécialisation ISA.',                  2, 75, 5),
('SQL DDL',                      'CREATE TABLE, ALTER, DROP, contraintes.',                                3, 60, 5),
('SQL DML',                      'INSERT, UPDATE, DELETE, transactions.',                                  4, 60, 5),
('SQL Avancé',                   'Jointures complexes, sous-requêtes, vues, procédures stockées.',         5, 90, 5);

-- ============================================================
-- 8. RESSOURCE
-- ============================================================
INSERT INTO Ressource (nomFichier, type, url, idChapitre) VALUES
('intro_python.pdf',          'pdf',   'https://edulearn.com/res/intro_python.pdf',     1),
('variables_cheatsheet.pdf',  'pdf',   'https://edulearn.com/res/variables_cs.pdf',     2),
('cours_fonctions.mp4',       'video', 'https://edulearn.com/res/fonctions.mp4',        4),
('nmap_guide.pdf',            'pdf',   'https://edulearn.com/res/nmap_guide.pdf',       13),
('ml_workflow.pdf',           'pdf',   'https://edulearn.com/res/ml_workflow.pdf',      16),
('er_diagram_tool.lien',      'lien',  'https://draw.io',                               22),
('sql_exercices.pdf',         'pdf',   'https://edulearn.com/res/sql_ex.pdf',           24);

-- ============================================================
-- 9. INSCRIPTION
-- ============================================================
INSERT INTO Inscription (dateInscription, statut, idEtudiant, idCours) VALUES
('2024-04-10', 'actif',   4, 1),   -- Antoine → Python débutants
('2024-04-12', 'actif',   4, 5),   -- Antoine → SQL
('2024-04-15', 'actif',   5, 1),   -- Emma → Python débutants
('2024-05-05', 'actif',   5, 2),   -- Emma → Django
('2024-05-20', 'actif',   6, 3),   -- Nathan → Ethical Hacking
('2024-05-25', 'actif',   6, 4),   -- Nathan → ML
('2024-06-01', 'actif',   7, 1),   -- Clara → Python débutants
('2024-06-05', 'actif',   8, 3),   -- Hugo → Ethical Hacking
('2024-06-10', 'actif',   8, 6),   -- Hugo → Sécurité réseaux
('2024-06-15', 'actif',   9, 4),   -- Léa → ML
('2024-06-20', 'actif',   9, 7),   -- Léa → Deep Learning
('2024-06-22', 'termine', 5, 5);   -- Emma → SQL (terminé)

-- ============================================================
-- 10. PAIEMENT
-- ============================================================
INSERT INTO Paiement (montant, datePaiement, methode, statut, idInscription) VALUES
(49.99, '2024-04-10', 'carte',    'valide',    1),
(59.99, '2024-04-12', 'paypal',   'valide',    2),
(49.99, '2024-04-15', 'carte',    'valide',    3),
(79.99, '2024-05-05', 'virement', 'valide',    4),
(89.99, '2024-05-20', 'carte',    'valide',    5),
(99.99, '2024-05-25', 'paypal',   'valide',    6),
(49.99, '2024-06-01', 'carte',    'valide',    7),
(89.99, '2024-06-05', 'carte',    'valide',    8),
(74.99, '2024-06-10', 'paypal',   'valide',    9),
(99.99, '2024-06-15', 'carte',    'valide',   10),
(119.99,'2024-06-20', 'carte',    'valide',   11),
(59.99, '2024-06-22', 'virement', 'valide',   12);

-- ============================================================
-- 11. QUIZ
-- ============================================================
INSERT INTO Quiz (titreQuiz, scoreMax, dureeMin, idCours) VALUES
('Quiz Python – Les bases',      100, 20, 1),
('Quiz Python – Fonctions',      100, 15, 1),
('Quiz SQL – DDL et DML',        100, 25, 5),
('Quiz Ethical Hacking – Intro', 100, 20, 3),
('Quiz ML – Algorithmes',        100, 30, 4),
('Quiz Django – ORM',            100, 20, 2);

-- ============================================================
-- 12. QUESTION
-- ============================================================
INSERT INTO Question (contenuQuestion, optionA, optionB, optionC, optionD, bonneReponse, points, idQuiz) VALUES
-- Quiz 1 : Python bases
('Quel mot-clé définit une fonction en Python ?',
 'function', 'def', 'fun', 'define', 'B', 2, 1),
('Quelle est la valeur de type(3.14) ?',
 'int', 'str', 'float', 'double', 'C', 2, 1),
('Comment afficher "Bonjour" en Python ?',
 'echo "Bonjour"', 'console.log("Bonjour")', 'print("Bonjour")', 'printf("Bonjour")', 'C', 2, 1),
('Quelle structure itère sur une liste ?',
 'while True', 'for x in liste', 'loop x in liste', 'repeat x', 'B', 2, 1),
('Quel opérateur est utilisé pour l''exposant ?',
 '^', '**', '^^', 'exp()', 'B', 2, 1),
-- Quiz 3 : SQL
('Quel mot-clé crée une table ?',
 'MAKE TABLE', 'BUILD TABLE', 'CREATE TABLE', 'NEW TABLE', 'C', 2, 3),
('Quelle clause filtre les lignes ?',
 'FILTER', 'WHERE', 'HAVING', 'LIMIT', 'B', 2, 3),
('Quelle contrainte garantit l''unicité d''une colonne ?',
 'NOT NULL', 'PRIMARY KEY', 'UNIQUE', 'FOREIGN KEY', 'C', 2, 3),
('Quel type de jointure retourne toutes les lignes de la table gauche ?',
 'INNER JOIN', 'RIGHT JOIN', 'LEFT JOIN', 'FULL JOIN', 'C', 2, 3),
('Quel mot-clé supprime des lignes ?',
 'REMOVE', 'ERASE', 'TRUNCATE', 'DELETE', 'D', 2, 3),
-- Quiz 4 : Ethical Hacking
('Qu''est-ce que la CIA Triad ?',
 'Central Intelligence Agency', 'Confidentialité, Intégrité, Disponibilité', 'Cryptage, Intrusion, Analyse', 'Code, Infrastructure, Architecture', 'B', 2, 4),
('Quel outil est utilisé pour le scanning de ports ?',
 'Wireshark', 'Metasploit', 'Nmap', 'Burp Suite', 'C', 2, 4),
('Qu''est-ce que l''OSINT ?',
 'Outil de chiffrement', 'Collecte d''informations en source ouverte', 'Protocole réseau', 'Système d''exploitation', 'B', 2, 4),
('Qu''est-ce qu''un test de pénétration ?',
 'Test de performance réseau', 'Simulation d''attaque autorisée', 'Scan antivirus', 'Audit de code source', 'B', 2, 4),
('Que signifie XSS ?',
 'Cross-Site Scripting', 'Extra Secure Shell', 'XML Style Sheet', 'Cross-System Security', 'A', 2, 4);

-- ============================================================
-- 13. RESULTATQUIZ
-- ============================================================
INSERT INTO ResultatQuiz (score, datePassage, tentative, idEtudiant, idQuiz) VALUES
(80,  '2024-05-01', 1, 4, 1),   -- Antoine : Quiz Python bases
(90,  '2024-05-15', 1, 5, 1),   -- Emma : Quiz Python bases
(70,  '2024-06-15', 1, 4, 3),   -- Antoine : Quiz SQL
(85,  '2024-06-20', 1, 7, 1),   -- Clara : Quiz Python bases
(75,  '2024-06-25', 1, 6, 4),   -- Nathan : Quiz Hacking
(95,  '2024-07-01', 1, 9, 5),   -- Léa : Quiz ML
(60,  '2024-07-05', 1, 8, 4),   -- Hugo : Quiz Hacking
(88,  '2024-07-10', 2, 5, 3);   -- Emma : Quiz SQL (2e tentative)

-- ============================================================
-- 14. CERTIFICAT
-- ============================================================
INSERT INTO Certificat (dateObtention, codeVerification, idEtudiant, idCours) VALUES
('2024-07-01', 'CERT-EDU-2024-PY01', 5, 1),   -- Emma termine Python
('2024-07-15', 'CERT-EDU-2024-SQL01', 5, 5),  -- Emma termine SQL
('2024-08-01', 'CERT-EDU-2024-ML01', 9, 4),   -- Léa termine ML
('2024-08-10', 'CERT-EDU-2024-ETH01', 6, 3),  -- Nathan termine Hacking
('2024-08-20', 'CERT-EDU-2024-PY02', 4, 1);   -- Antoine termine Python

-- ============================================================
-- 15. AVIS
-- ============================================================
INSERT INTO Avis (note, commentaire, dateAvis, idEtudiant, idCours) VALUES
(5, 'Excellent cours, très bien structuré et pédagogique !',    '2024-07-02', 5, 1),
(4, 'Très bon contenu, quelques exercices supplémentaires auraient été utiles.', '2024-07-16', 5, 5),
(5, 'Parfait pour débuter en Python, je recommande fortement.', '2024-08-22', 4, 1),
(4, 'Bon cours sur le hacking éthique, pratique et concret.',   '2024-08-11', 6, 3),
(5, 'Le meilleur cours de ML que j''ai suivi, bravo !',         '2024-08-02', 9, 4),
(3, 'Cours correct mais un peu trop rapide sur certains points.','2024-07-20', 7, 1),
(4, 'Bonne introduction à la cybersécurité réseau.',            '2024-07-25', 8, 3);

-- ============================================================
-- 16. PROGRESSION
-- ============================================================
INSERT INTO Progression (estTermine, dateDernierAcces, idEtudiant, idChapitre) VALUES
(1, '2024-04-20', 4, 1),  -- Antoine a terminé chap 1 de Python
(1, '2024-04-25', 4, 2),  -- Antoine a terminé chap 2
(1, '2024-04-30', 4, 3),  -- Antoine a terminé chap 3
(0, '2024-05-02', 4, 4),  -- Antoine en cours chap 4
(1, '2024-04-22', 5, 1),  -- Emma a terminé chap 1
(1, '2024-04-28', 5, 2),  -- Emma a terminé chap 2
(1, '2024-05-03', 5, 3),  -- Emma a terminé chap 3
(1, '2024-05-10', 5, 4),  -- Emma a terminé chap 4
(1, '2024-05-15', 5, 5),  -- Emma a terminé chap 5 (cours terminé)
(1, '2024-06-15', 7, 1),  -- Clara chap 1
(0, '2024-06-20', 7, 2),  -- Clara en cours chap 2
(1, '2024-06-20', 8, 11), -- Hugo chap 1 Hacking
(1, '2024-06-25', 8, 12), -- Hugo chap 2 Hacking
(0, '2024-07-01', 8, 13); -- Hugo en cours chap 3

-- ============================================================
-- 17. NOTIFICATION
-- ============================================================
INSERT INTO Notification (contenu, dateNotification, estLue, idUser) VALUES
('Bienvenue sur EduLearn ! Commencez votre apprentissage dès aujourd''hui.', '2024-04-01 09:00:00', 1, 4),
('Votre inscription au cours "Python pour débutants" est confirmée.',        '2024-04-10 10:30:00', 1, 4),
('Félicitations ! Vous avez obtenu votre certificat Python.',                '2024-07-01 14:00:00', 1, 5),
('Nouveau cours disponible : "Deep Learning & TensorFlow".',                 '2024-06-20 08:00:00', 0, 5),
('Rappel : Vous avez un quiz non terminé dans le cours Ethical Hacking.',    '2024-06-25 09:00:00', 0, 8),
('Votre paiement de 99.99€ a été validé.',                                   '2024-06-15 11:00:00', 1, 9),
('Un étudiant a noté votre cours "Python pour débutants" : 5/5.',            '2024-07-02 15:00:00', 1, 1);

-- ============================================================
-- 18. FAVORI
-- ============================================================
INSERT INTO Favori (idEtudiant, idCours, dateAjout) VALUES
(4, 4, '2024-05-01'),  -- Antoine aime ML
(4, 7, '2024-06-21'),  -- Antoine aime Deep Learning
(5, 3, '2024-05-15'),  -- Emma aime Hacking
(6, 7, '2024-06-25'),  -- Nathan aime Deep Learning
(7, 2, '2024-06-10'),  -- Clara aime Django
(8, 4, '2024-07-01'),  -- Hugo aime ML
(9, 2, '2024-07-05');  -- Léa aime Django
