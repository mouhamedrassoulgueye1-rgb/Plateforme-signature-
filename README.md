# Site Signature 2027

> « Un lien aujourd'hui, une force demain ! »

Site de collecte des signatures des parrains, marraines et Mames par les DUT1 du département Informatique.
Stack : HTML, CSS, JavaScript, PHP, MySQL.

## Installation locale

1. Installe XAMPP et clone le dépôt dans `C:\xampp\htdocs\signature2027`.
2. Dans phpMyAdmin, exécute `sql/signature2027.sql` (base déjà créée : exécute au moins le bloc `libelle_type`, ajouté le 18/10).
3. Pour tester avec des données : exécute `sql/donnees_test.sql` (comptes `admin` / `admin2027`, DUT1 et parrains avec le mot de passe `motdepasse`). **Il vide les tables : jamais sur la vraie base.**
4. Copie `config/db.example.php` en `config/db.php` (ce fichier n'est pas versionné). Les clés des liens (`ACCES_*`, `INVITATION_*`) sont facultatives : sans elles, le site les crée dans `config/cles.php` (non versionné) et affiche les liens sur `admin/index.php`.
5. Ouvre http://localhost/signature2027

## Arborescence et responsables

| Fichier | Rôle | Équipe |
|---|---|---|
| `index.php` | Racine neutre : nom du site seulement. Chaque espace est caché (404) sans son lien `?acces=…` (clés `ACCES_*`) | Commun |
| `.htaccess`, `404.php` | Une seule page « introuvable » pour tout le site ; jamais de liste de dossier ni de fichier interne (`sql/`, `config/`, `includes/`, `docs/`, `.git`, `*.md`) | Commun |
| `config/db.example.php` | Modèle de configuration (base, `BASE_URL`) | Commun |
| `includes/init.php` | Démarrage de chaque page : session, `$pdo`, fonctions | Commun |
| `includes/fonctions.php` | Échappement, redirection, messages, CSRF, validations, photos | Commun |
| `includes/auth.php` | Identifiants, session, protection des pages selon le rôle | Commun |
| `includes/profil.php` | « Mes informations » sur l'accueil DUT1 et parrain : nom, prénom, téléphone, photo, chambre, mot de passe, suppression du compte | Commun |
| `includes/signatures.php` | Enregistrement d'une signature (refus des doublons), compteurs, rang, listes | Commun |
| `includes/header.php`, `includes/footer.php` | En-tête (menu selon le rôle), bandeau et pied de page : la maquette unique du site | Commun |
| `assets/css/style.css`, `assets/js/main.js` | Style et script communs | Commun |
| `sql/signature2027.sql` | Création de la base | Commun |
| `assets/css/espace.css`, `assets/js/espace.js`, `assets/img/esp.jpg` | Style, animation et photo des anciennes pages `espace/` (supprimées, plus utilisés) | **Équipes 1-2** |
| `inscription/dut1.php` | Inscription DUT1 | **Équipe 1** |
| `inscription/parrain.php` | Inscription parrains, marraines, Mames | **Équipe 1** |
| `inscription/fonctions_inscription.php` | Traitement commun aux deux inscriptions (validation, photo, enregistrement) | **Équipe 1** |
| `assets/css/inscription.css`, `assets/js/inscription.js` | Style et vérification en direct des formulaires d'inscription | **Équipe 1** |
| `connexion/dut1.php` | Connexion DUT1 | **Équipe 2** |
| `connexion/parrain.php` | Connexion parrains, marraines, Mames | **Équipe 2** |
| `connexion/fonctions_connexion.php` | Traitement commun aux deux connexions (limite de tentatives) | **Équipe 2** |
| `assets/js/connexion.js` | Vérification des champs et indicateur d'envoi des pages de connexion | **Équipe 2** |
| `connexion/deconnexion.php` | Déconnexion (tous les rôles) | **Équipe 2** |
| `dut1/accueil.php` | Accueil DUT1 : compteur, bouton « Signer », QR code, checklist | **Équipe 3** |
| `dut1/signer.php` | Box de signature (sur le téléphone du DUT1) + messages | **Équipe 3** |
| `dut1/registre.php`, `assets/js/registre.js` | Registre des parrains avec leur chambre : statut de signature, recherche, filtre par lieu, pagination | **Équipe 3** |
| `dut1/telecharger.php` | Téléchargement de la liste des signataires | **Équipe 3** |
| `assets/js/qrcode.js` | Génération du QR code du DUT1 | **Équipe 3** |
| `parrain/accueil.php` | Accueil des signataires : nombre de signatures | **Équipe 4** |
| `parrain/signatures.php` | Personnes pour qui le signataire a signé | **Équipe 4** |
| `parrain/scanner.php` | Scan du QR code d'un DUT1 | **Équipe 4** |
| `parrain/valider.php` | Validation de la signature après le scan | **Équipe 4** |
| `parrain/telecharger.php` | Téléchargement de la liste | **Équipe 4** |
| `assets/js/scanner.js` | Lecture du QR code avec la caméra | **Équipe 4** |
| `dut1/signatures.php` | Liste des signatures DUT1 : WhatsApp, rang, nombre | **Équipe 5** |
| `dut1/signatures_api.php`, `assets/js/signatures_dut1.js` | API JSON et script de la liste des signatures (actualisation toutes les 30 s) | **Équipe 5** |
| `dut1/classement.php` | Classement de tous les DUT1, statistiques globales | **Équipe 5** |
| `dut1/classement_api.php`, `assets/js/classement.js` | API JSON et script du classement (actualisation toutes les 30 s) | **Équipe 5** |
| `dut1/signatures_fonctions.php` | Données des deux pages et outils de leurs API | **Équipe 5** |
| `dut1/signatures_api.md`, `dut1/signatures_exemple.json` | Documentation des API et exemple de réponse pour le front | **Équipe 5** |
| `admin/connexion.php` | Connexion administrateur | **Équipe 6** |
| `admin/fonctions_admin.php` | Fonctions partagées par les pages admin (lecture du compte visé, validation, champs) | **Équipe 6** |
| `admin/index.php` | Tableau de bord | **Équipe 6** |
| `admin/utilisateurs.php` | Liste de tous les utilisateurs | **Équipe 6** |
| `admin/utilisateur_creer.php` | Création d'un utilisateur | **Équipe 6** |
| `admin/utilisateur_voir.php` | Fiche d'un utilisateur | **Équipe 6** |
| `admin/utilisateur_modifier.php` | Modification d'un utilisateur | **Équipe 6** |
| `admin/utilisateur_supprimer.php` | Suppression d'un utilisateur | **Équipe 6** |
| `admin/mot_de_passe.php` | Réinitialisation d'un mot de passe | **Équipe 6** |
| `admin/signatures.php` | Ajout / retrait de signatures d'un DUT1 | **Équipe 6** |
| `admin/classement.php` | Classement complet des DUT1 (recherche, pagination) | **Équipe 6** |
| `admin/telechargements.php` | Exports CSV pour Excel (DUT1, signataires, signatures, classement) | **Équipe 6** |
| `admin/libelles.php` | Libellés affichés des types (Parrain, Mame 1…) | **Équipe 6** |
| `admin/deconnexion.php` | Déconnexion de l'administrateur | **Équipe 6** |
| `sql/donnees_test.sql` | Base de test partagée (fausses personnes) — **locale uniquement, vide les tables** | **Équipe 6** |

## Fonctionnement de la signature

Les deux chemins enregistrent la signature avec la même fonction, `includes/signatures.php` :

- **Sur le téléphone du DUT1** : le DUT1 ouvre `dut1/signer.php`, le signataire saisit son nom d'utilisateur et son mot de passe.
- **Par QR code** : le QR code du DUT1 contient l'adresse `parrain/valider.php?dut1=<id>`. Le signataire, connecté sur son propre téléphone, le scanne avec `parrain/scanner.php` et confirme.

Un signataire ne peut signer qu'une fois pour un même DUT1 : la base refuse le doublon (erreur MySQL 1062).

## Règles de travail en équipe

Tout est dans [CONTRIBUTING.md](CONTRIBUTING.md) : vocabulaire, modèle de page, conventions de nommage,
fonctions communes, Git et sécurité. À lire avant de coder.

État du travail et tâches restantes : [evolution.md](evolution.md). Revue du code et erreurs à éviter : [commentaire.md](commentaire.md).
