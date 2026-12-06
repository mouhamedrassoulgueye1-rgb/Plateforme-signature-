<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/connexion/fonctions_connexion.php';

// Déjà connecté : direction la page d'accueil de son rôle
if ($u = utilisateur()) {
    rediriger(ROLES[$u['role']]['accueil']);
}

// Page commune et neutre : un seul formulaire, aucun lien vers l'espace DUT1 ou l'espace parrain.
// Le compte est cherché chez les DUT1 puis chez les parrains / marraines / Mames.
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erreur = traiter_connexion($pdo, ['dut1', 'parrain']);
}

$titre_page = 'Connexion';
$bandeau = ['titre' => 'SITE SIGNATURE 2027', 'texte' => 'Un lien aujourd’hui, une force demain !', 'sur_titre' => 'ESP Dakar · Département Informatique'];
$scripts_page = ['assets/js/connexion.js'];
require __DIR__ . '/includes/header.php';

afficher_formulaire_connexion(null, $erreur);
require __DIR__ . '/includes/footer.php';
