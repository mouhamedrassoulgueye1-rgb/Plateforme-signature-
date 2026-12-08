<?php
/**
 * Page « introuvable » de tout le site (appelée par .htaccess) : adresse inexistante, dossier sans page,
 * fichier interne (sql/, config/, docs/, .git…). Même réponse que pour un espace caché (page_introuvable()),
 * pour qu'on ne puisse pas distinguer une page qui n'existe pas d'une page à laquelle on n'a pas accès.
 */
require_once __DIR__ . '/includes/init.php';
page_introuvable();
