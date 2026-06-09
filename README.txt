========================================================================
                      PROJET EDULEARN - README
========================================================================

Ce projet est une plateforme d'apprentissage en ligne (LMS) complète
développée en PHP natif et MySQL avec un design moderne et interactif.

------------------------------------------------------------------------
1. PRÉ-REQUIS
------------------------------------------------------------------------
* XAMPP (version recommandée avec PHP 8.1+) comprenant Apache et MySQL.
* Navigateur Web moderne (Chrome, Firefox, Edge, etc.).

------------------------------------------------------------------------
2. INSTALLATION ET CONFIGURATION DU SERVEUR
------------------------------------------------------------------------
1. Déplacez le dossier du projet "EduLearn" dans votre répertoire "htdocs"
   de XAMPP :
   Chemin cible : C:\xampp\htdocs\EduLearn\

2. Lancez le panneau de contrôle XAMPP (XAMPP Control Panel).

3. Démarrez les modules suivants :
   - Apache (bouton "Start")
   - MySQL (bouton "Start")

------------------------------------------------------------------------
3. IMPORTATION DE LA BASE DE DONNÉES
------------------------------------------------------------------------
Le projet inclut un script d'importation globale qui crée la base de
données, configure les tables, définit les déclencheurs (triggers) d'héritage
et injecte un jeu de données de test complet.

Option A : Via phpMyAdmin (Interface Web)
----------------------------------------
1. Ouvrez votre navigateur et accédez à : http://localhost/phpmyadmin/
2. Cliquez sur l'onglet "Importer" (en haut).
3. Cliquez sur "Choisir un fichier" et sélectionnez le fichier :
   C:\xampp\htdocs\EduLearn\sql\setup_database.sql
4. Cliquez sur le bouton "Importer" (ou "Exécuter") en bas de page.
5. La base de données "edulearn" est automatiquement créée et alimentée.

Option B : Via la ligne de commande Windows (Recommandé)
-------------------------------------------------------
1. Ouvrez l'invite de commandes (cmd).
2. Exécutez la commande suivante :
   C:\xampp\mysql\bin\mysql.exe -u root -e "source c:/xampp/htdocs/EduLearn/sql/setup_database.sql"

------------------------------------------------------------------------
4. LANCEMENT DE L'APPLICATION
------------------------------------------------------------------------
Ouvrez votre navigateur et accédez à l'adresse URL suivante :
👉 http://localhost/EduLearn/

------------------------------------------------------------------------
5. COMPTES DE TEST DISPONIBLES
------------------------------------------------------------------------
Voici les identifiants configurés pour tester chaque rôle utilisateur :

Rôle : Étudiant (idUser: 4)
* Email : antoine.leroy@gmail.com
* Mot de passe : etud001
* Caractéristiques : Dispose d'un solde de départ de 250,00 € pour
  tester le portefeuille et le tunnel d'achat de cours ou d'abonnement.

Rôle : Étudiant (idUser: 5)
* Email : emma.moreau@gmail.com
* Mot de passe : etud002
* Caractéristiques : Dispose d'un solde de départ de 420,00 €.

Rôle : Enseignant (idUser: 1)
* Email : sophie.martin@edulearn.com
* Mot de passe : pass123
* Caractéristiques : Auteur des cours Python et Design UI/UX. Peut créer
  des cours, des chapitres, attacher des ressources et voir ses étudiants.

Rôle : Administrateur (idUser: 8)
* Email : admin@edulearn.com
* Mot de passe : admin999
* Caractéristiques : Accès aux rapports de ventes globales, aux graphiques
  de répartition par catégories, types d'inscriptions et gestion des utilisateurs.

========================================================================
                           BON TEST !
========================================================================
