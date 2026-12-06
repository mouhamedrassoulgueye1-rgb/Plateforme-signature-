<?php
/**
 * Équipes 1-2 : traitement commun aux pages connexion/dut1.php et connexion/parrain.php.
 *
 * Chaque page ne vérifie QUE la table de son rôle : un compte DUT1 ne peut pas ouvrir une session
 * parrain, même si la page est modifiée dans le navigateur. Le mot de passe et la session passent
 * par les fonctions communes de includes/auth.php (verifier_identifiants(), ouvrir_session()) :
 * le format de $_SESSION['utilisateur'] est donc le même que pour exiger_role() et l'admin.
 */

const CONNEXION_ESSAIS_MAX = 5;    // tentatives ratées autorisées...
const CONNEXION_BLOCAGE    = 60;   // ...avant un blocage de 60 secondes (compteur dans la session du navigateur)

/**
 * Traite le formulaire de connexion d'un rôle ('dut1' ou 'parrain'), ou de plusieurs rôles
 * (page d'accueil : ['dut1', 'parrain'], essayés dans l'ordre).
 * Si tout est bon : ouvre la session et redirige vers l'accueil du rôle (ROLES).
 * Sinon : renvoie le message d'erreur à afficher sous le formulaire.
 */
function traiter_connexion(PDO $pdo, string|array $roles): string
{
    $roles = (array) $roles;
    verifier_csrf();
    $nom_utilisateur = normaliser_nom_utilisateur((string) ($_POST['nom_utilisateur'] ?? ''));
    $mot_de_passe = (string) ($_POST['mot_de_passe'] ?? '');

    if ($nom_utilisateur === '' || $mot_de_passe === '') {
        return 'Saisis ton nom d’utilisateur et ton mot de passe.';
    }

    // Limite de tentatives
    $echecs = $_SESSION['echecs_connexion'] ?? ['n' => 0, 'debut' => time()];
    if (time() - $echecs['debut'] >= CONNEXION_BLOCAGE) {
        $echecs = ['n' => 0, 'debut' => time()];
    }
    if ($echecs['n'] >= CONNEXION_ESSAIS_MAX) {
        $reste = CONNEXION_BLOCAGE - (time() - $echecs['debut']);
        return 'Trop de tentatives. Réessaie dans ' . $reste . ' secondes.';
    }

    // Message identique que le compte existe ou non (et pour un compte suspendu)
    $compte = null;
    foreach ($roles as $role) {
        $compte = verifier_identifiants($pdo, $role, $nom_utilisateur, $mot_de_passe);
        if ($compte !== null) {
            break;
        }
    }
    if ($compte === null) {
        $echecs['n']++;
        $_SESSION['echecs_connexion'] = $echecs;
        return 'Nom d’utilisateur ou mot de passe incorrect.';
    }

    unset($_SESSION['echecs_connexion']);
    ouvrir_session($role, $compte);
    accorder_acces($role); // l'espace reste ouvert sur cet appareil (ex. QR scanné après expiration de la session)
    rediriger(ROLES[$role]['accueil']);
    return '';
}

/**
 * Carte du formulaire de connexion (identique pour les deux rôles, sous le bandeau de la page).
 * $role null : page d'accueil commune, sans rien qui renvoie vers un espace.
 * Aucun lien d'inscription : on obtient le sien auprès d'un parrain ou de sa promo (texte_demande_lien()).
 */
function afficher_formulaire_connexion(?string $role, string $erreur): void
{
    $invalide = $erreur !== '' ? 'true' : 'false';
    ?>
    <section class="carte carte-etroite">
        <h2>Connecte-toi</h2>
        <p class="petit">Entre ton nom d’utilisateur et ton mot de passe.</p>
        <form class="formulaire" id="form-connexion" method="post" novalidate>
            <?= champ_csrf() ?>
            <div class="champ">
                <label for="nom_utilisateur">Nom d’utilisateur</label>
                <input id="nom_utilisateur" name="nom_utilisateur" autocomplete="username" autocapitalize="none" spellcheck="false"
                       required maxlength="30" value="<?= e($_POST['nom_utilisateur'] ?? '') ?>" aria-invalid="<?= $invalide ?>">
            </div>
            <div class="champ">
                <label for="mot_de_passe">Mot de passe</label>
                <div class="champ-mdp">
                    <input id="mot_de_passe" name="mot_de_passe" type="password" autocomplete="current-password" required aria-invalid="<?= $invalide ?>">
                    <button type="button" class="oeil" data-cible="mot_de_passe" aria-label="Afficher le mot de passe">Afficher</button>
                </div>
            </div>
            <p class="champ-erreur" id="connexion-message" role="alert" aria-live="polite"><?= e($erreur) ?></p>
            <button class="btn btn-large" id="connexion-bouton" type="submit">
                <span class="attente" aria-hidden="true"></span>
                <span id="connexion-bouton-texte">Se connecter</span>
            </button>
        </form>
        <p class="petit centre"><strong>Pas encore de compte ?</strong> <?= e(texte_demande_lien($role)) ?></p>
    </section>
    <?php
}
