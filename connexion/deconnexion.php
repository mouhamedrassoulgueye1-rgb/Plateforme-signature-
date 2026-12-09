<?php
require_once __DIR__ . '/../includes/init.php';

// Retour à la page de connexion de son propre espace
$role = utilisateur()['role'] ?? null;
fermer_session();
flash('info', 'Tu es déconnecté.');
rediriger($role !== null ? ROLES[$role]['connexion'] : 'index.php');
