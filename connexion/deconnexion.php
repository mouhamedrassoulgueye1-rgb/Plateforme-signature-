<?php
require_once __DIR__ . '/../includes/init.php';

// Rôle d'origine, pour revenir sur la bonne page de connexion après la déconnexion
// (sans session : accueil commun, pour ne pas pousser vers un espace plutôt qu'un autre)
$role = utilisateur()['role'] ?? null;

fermer_session();
flash('info', 'Tu es déconnecté.');
rediriger($role !== null ? ROLES[$role]['connexion'] : 'index.php');
