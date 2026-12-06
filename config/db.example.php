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

// Clés secrètes des liens d'inscription transmis par les parrains et la promo (inscription/dut1.php?cle=…).
// Mets des valeurs longues et aléatoires, par exemple : php -r "echo bin2hex(random_bytes(12));"
// Sans ces clés, personne ne peut créer de compte (l'admin peut toujours en créer).
define('INVITATION_DUT1', 'a-remplacer');
define('INVITATION_PARRAIN', 'a-remplacer');

// Clés secrètes des liens d'espace (connexion/dut1.php?acces=…). Sans elles, l'espace « n'existe pas » (404).
// Valeurs longues et aléatoires, différentes des clés d'inscription.
define('ACCES_DUT1', 'a-remplacer');
define('ACCES_PARRAIN', 'a-remplacer');
