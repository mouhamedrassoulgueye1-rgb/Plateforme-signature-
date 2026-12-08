<?php
// Modèle de configuration.
// 1. Copie ce fichier en config/db.php
// 2. Adapte les valeurs à ta machine.
// config/db.php n'est jamais envoyé sur GitHub (voir .gitignore) : chacun garde le sien.

define('DB_HOTE', 'localhost');
define('DB_NOM', 'signature2027');
define('DB_UTILISATEUR', 'root');
define('DB_MOT_DE_PASSE', '');

// Adresse du site, sans « / » final. En local avec XAMPP : '/signature2027'. En production : ''.
define('BASE_URL', '/signature2027');

// Clés secrètes des liens (FACULTATIVES). Laissées à 'a-remplacer' ou absentes, le site crée lui-même
// des clés aléatoires dans config/cles.php (non versionné) ; les liens sont affichés sur admin/index.php.
// Pour choisir les tiennes : php -r "echo bin2hex(random_bytes(12));"

// Liens d'inscription transmis par les parrains et la promo (inscription/dut1.php?cle=…).
define('INVITATION_DUT1', 'a-remplacer');
define('INVITATION_PARRAIN', 'a-remplacer');

// Liens d'espace (connexion/dut1.php?acces=…) : sans eux, l'espace « n'existe pas » (404).
// Différentes des clés d'inscription.
define('ACCES_DUT1', 'a-remplacer');
define('ACCES_PARRAIN', 'a-remplacer');
