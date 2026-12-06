<?php
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/connexion/fonctions_connexion.php';

// Déjà connecté : direction la page d'accueil de son rôle
if ($u = utilisateur()) {
    rediriger(ROLES[$u['role']]['accueil']);
}

// Connexion directe : le compte est cherché chez les DUT1 puis chez les parrains / marraines / Mames
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erreur = traiter_connexion($pdo, ['dut1', 'parrain']);
}

$titre_page = 'Connexion';
$bandeau = ['titre' => 'SITE SIGNATURE 2027', 'texte' => 'Un lien aujourd’hui, une force demain !', 'sur_titre' => 'ESP Dakar · Département Informatique'];
$scripts_page = ['assets/js/connexion.js'];
require __DIR__ . '/includes/header.php';

afficher_formulaire_connexion(null, $erreur);
?>
<section class="carte carte-etroite centre">
    <h2>Pas encore de compte ?</h2>
    <p class="petit">
        Envoie un message WhatsApp au <strong><?= e(WHATSAPP_NUMERO_AFFICHE) ?></strong> en précisant ce que tu es réellement :
        on t’enverra le lien de création de compte qui te correspond.
    </p>
    <div class="groupe-boutons">
        <a class="btn" target="_blank" rel="noopener" href="<?= e(lien_demande_inscription('dut1')) ?>">Je suis DUT1</a>
        <a class="btn btn-secondaire" target="_blank" rel="noopener" href="<?= e(lien_demande_inscription('parrain')) ?>">Je suis parrain, marraine ou Mame</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
