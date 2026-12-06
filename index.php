<?php
require_once __DIR__ . '/includes/init.php';

// Déjà connecté : direction la page d'accueil de son rôle
if ($u = utilisateur()) {
    rediriger(ROLES[$u['role']]['accueil']);
}

// Racine neutre : aucun formulaire, aucun lien vers un espace. Chacun entre par le lien de son espace.
// Si cet appareil connaît déjà un seul espace (lien reçu ou connexion passée), on y va directement.
$espaces_connus = array_values(array_filter(['dut1', 'parrain'], 'acces_espace'));
if (count($espaces_connus) === 1) {
    rediriger('espace/' . $espaces_connus[0] . '.php');
}

$titre_page = 'Bienvenue';
$bandeau = ['titre' => 'SITE SIGNATURE 2027', 'texte' => 'Un lien aujourd’hui, une force demain !', 'sur_titre' => 'ESP Dakar · Département Informatique'];
require __DIR__ . '/includes/header.php';
?>
<section class="carte carte-etroite centre">
    <h2>Bienvenue</h2>
    <p class="petit">Pour entrer, utilise le lien de ton espace qu’on t’a transmis.</p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
