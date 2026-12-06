<?php
/**
 * « Mes informations » : un DUT1 ou un parrain modifie son propre compte depuis sa page d'accueil.
 *
 * Dans dut1/accueil.php ou parrain/accueil.php, AVANT le header :
 *   require_once __DIR__ . '/../includes/profil.php';
 *   $erreurs_profil = traiter_profil($pdo, 'dut1', $moi['id']);   // redirige si tout est bon
 * puis, à l'endroit voulu de la page :
 *   afficher_profil($pdo, 'dut1', $moi['id'], $erreurs_profil);
 *
 * Modifiable : nom, prénom, téléphone, photo, chambre (parrain), mot de passe (avec l'actuel).
 * Non modifiable ici : nom d'utilisateur et type (Parrain, Marraine, Mame…), réservés à l'admin.
 * Mêmes règles qu'à l'inscription (REGEX_NOM_PERSONNE, normaliser_telephone(), enregistrer_photo()).
 */
require_once __DIR__ . '/../inscription/fonctions_inscription.php';

/** Ligne du compte connecté (sans le mot de passe). */
function lire_profil(PDO $pdo, string $role, int $id): array
{
    $r = ROLES[$role];
    $req = $pdo->prepare('SELECT * FROM ' . $r['table'] . ' WHERE ' . $r['id'] . ' = ?');
    $req->execute([$id]);
    $ligne = $req->fetch() ?: [];
    unset($ligne['mot_de_passe']);
    return $ligne;
}

/**
 * Traite les deux formulaires de « Mes informations » (champ caché profil_action = infos | mot_de_passe).
 * Rien n'est envoyé : []. Tout est bon : message, puis retour sur l'accueil. Sinon : erreurs par champ.
 */
function traiter_profil(PDO $pdo, string $role, int $id): array
{
    $action = $_POST['profil_action'] ?? null;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, ['infos', 'mot_de_passe'], true)) {
        return [];
    }
    verifier_csrf();
    $erreurs = $action === 'infos' ? profil_enregistrer_infos($pdo, $role, $id) : profil_changer_mot_de_passe($pdo, $role, $id);
    if ($erreurs) {
        return $erreurs + ['_action' => $action];
    }
    flash('succes', $action === 'infos' ? 'Tes informations sont enregistrées.' : 'Ton mot de passe est changé.');
    rediriger(ROLES[$role]['accueil']);
    return [];
}

function profil_enregistrer_infos(PDO $pdo, string $role, int $id): array
{
    $texte = fn(string $cle): string => is_string($_POST[$cle] ?? null) ? trim($_POST[$cle]) : '';
    $v = ['nom' => $texte('nom'), 'prenom' => $texte('prenom'), 'telephone' => normaliser_telephone($texte('telephone'))];
    $erreurs = [];
    if ($v['nom'] === '' || mb_strlen($v['nom']) > 50 || !preg_match(REGEX_NOM_PERSONNE, $v['nom'])) {
        $erreurs['nom'] = 'Nom obligatoire : lettres seulement, 50 caractères au plus.';
    }
    if ($v['prenom'] === '' || mb_strlen($v['prenom']) > 80 || !preg_match(REGEX_NOM_PERSONNE, $v['prenom'])) {
        $erreurs['prenom'] = 'Prénom obligatoire : lettres seulement, 80 caractères au plus.';
    }
    if ($v['telephone'] === null) {
        $erreurs['telephone'] = 'Numéro invalide (ex. 77 123 45 67 ou +221 77 123 45 67).';
    }
    if ($role === 'parrain') {
        $v['chambre'] = $texte('chambre');
        if ($v['chambre'] === '' || mb_strlen($v['chambre']) > 30) {
            $erreurs['chambre'] = 'La chambre est obligatoire (30 caractères au plus).';
        }
    }
    if ($erreurs) {
        return $erreurs;
    }

    // Nouvelle photo facultative : l'ancienne est gardée si aucun fichier n'est choisi
    try {
        $photo = enregistrer_photo($_FILES['photo'] ?? null, $role);
    } catch (RuntimeException $ex) {
        return ['photo' => $ex->getMessage()];
    }
    $ancienne = lire_profil($pdo, $role, $id)['photo'] ?? null;

    $r = ROLES[$role];
    $colonnes = ['nom = ?', 'prenom = ?', 'telephone = ?'];
    $valeurs = [$v['nom'], $v['prenom'], $v['telephone']];
    if ($role === 'parrain') {
        $colonnes[] = 'chambre = ?';
        $valeurs[] = $v['chambre'];
    }
    if ($photo !== null) {
        $colonnes[] = 'photo = ?';
        $valeurs[] = $photo;
    }
    $valeurs[] = $id;
    $pdo->prepare('UPDATE ' . $r['table'] . ' SET ' . implode(', ', $colonnes) . ' WHERE ' . $r['id'] . ' = ?')->execute($valeurs);

    if ($photo !== null && is_string($ancienne) && str_starts_with($ancienne, 'uploads/photos/') && is_file(__DIR__ . '/../' . $ancienne)) {
        unlink(__DIR__ . '/../' . $ancienne);
    }
    // Le menu affiche le prénom de la session : on le garde à jour
    $_SESSION['utilisateur']['nom'] = $v['nom'];
    $_SESSION['utilisateur']['prenom'] = $v['prenom'];
    return [];
}

function profil_changer_mot_de_passe(PDO $pdo, string $role, int $id): array
{
    $actuel = (string) ($_POST['mot_de_passe_actuel'] ?? '');
    $nouveau = (string) ($_POST['mot_de_passe'] ?? '');
    $r = ROLES[$role];
    $req = $pdo->prepare('SELECT mot_de_passe FROM ' . $r['table'] . ' WHERE ' . $r['id'] . ' = ?');
    $req->execute([$id]);
    if (!password_verify($actuel, (string) $req->fetchColumn())) {
        return ['mot_de_passe_actuel' => 'Mot de passe actuel incorrect.'];
    }
    if (!mot_de_passe_valide($nouveau)) {
        return ['mot_de_passe' => 'Le mot de passe doit faire au moins 8 caractères.'];
    }
    if (strlen($nouveau) > 72) {
        return ['mot_de_passe' => '72 caractères au plus.'];
    }
    if ($nouveau !== (string) ($_POST['confirmation_mot_de_passe'] ?? '')) {
        return ['confirmation_mot_de_passe' => 'Les deux mots de passe ne sont pas identiques.'];
    }
    $pdo->prepare('UPDATE ' . $r['table'] . ' SET mot_de_passe = ? WHERE ' . $r['id'] . ' = ?')
        ->execute([password_hash($nouveau, PASSWORD_DEFAULT), $id]);
    return [];
}

/** Carte « Mes informations » repliable (ouverte d'office s'il y a une erreur à corriger). */
function afficher_profil(PDO $pdo, string $role, int $id, array $erreurs): void
{
    $p = lire_profil($pdo, $role, $id);
    $action = $erreurs['_action'] ?? null;
    // Après une erreur, on réaffiche ce qui a été saisi ; sinon les valeurs enregistrées
    $val = fn(string $champ): string => $action === 'infos' && is_string($_POST[$champ] ?? null) ? $_POST[$champ] : (string) ($p[$champ] ?? '');
    $err = fn(string $champ): string => '<p class="champ-erreur" aria-live="polite">' . e($erreurs[$champ] ?? '') . '</p>';
    ?>
    <section class="carte profil">
        <details <?= $action !== null ? 'open' : '' ?>>
            <summary><h2>Mes informations</h2></summary>
            <p class="petit">
                Nom d’utilisateur : <strong><?= e($p['nom_utilisateur'] ?? '') ?></strong>
                <?php if ($role === 'parrain'): ?> · Type : <strong><?= e(libelle_type($p['type_parrain'] ?? '')) ?></strong><?php endif; ?>
                <br>Pour les changer, adresse-toi à l’administration.
            </p>

            <form class="formulaire" method="post" enctype="multipart/form-data" novalidate>
                <?= champ_csrf() ?>
                <input type="hidden" name="profil_action" value="infos">
                <div class="champ">
                    <label for="profil-prenom">Prénom</label>
                    <input id="profil-prenom" name="prenom" required maxlength="80" autocomplete="given-name" value="<?= e($val('prenom')) ?>">
                    <?= $err('prenom') ?>
                </div>
                <div class="champ">
                    <label for="profil-nom">Nom</label>
                    <input id="profil-nom" name="nom" required maxlength="50" autocomplete="family-name" value="<?= e($val('nom')) ?>">
                    <?= $err('nom') ?>
                </div>
                <div class="champ">
                    <label for="profil-telephone">Téléphone</label>
                    <input id="profil-telephone" name="telephone" type="tel" required autocomplete="tel" value="<?= e($val('telephone')) ?>">
                    <?= $err('telephone') ?>
                </div>
                <?php if ($role === 'parrain'): ?>
                    <div class="champ">
                        <label for="profil-chambre">Chambre</label>
                        <input id="profil-chambre" name="chambre" required maxlength="30" value="<?= e($val('chambre')) ?>">
                        <?= $err('chambre') ?>
                    </div>
                <?php endif; ?>
                <div class="champ">
                    <label for="profil-photo">Photo de profil <span class="petit">(facultatif : laisse vide pour garder l’actuelle)</span></label>
                    <div class="profil-photo"><?= html_avatar($p, 56) ?>
                        <input id="profil-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <?= $err('photo') ?>
                </div>
                <button class="btn" type="submit">Enregistrer</button>
            </form>

            <h3>Changer mon mot de passe</h3>
            <form class="formulaire" method="post" novalidate>
                <?= champ_csrf() ?>
                <input type="hidden" name="profil_action" value="mot_de_passe">
                <div class="champ">
                    <label for="profil-mdp-actuel">Mot de passe actuel</label>
                    <input id="profil-mdp-actuel" name="mot_de_passe_actuel" type="password" required autocomplete="current-password">
                    <?= $err('mot_de_passe_actuel') ?>
                </div>
                <div class="champ">
                    <label for="profil-mdp">Nouveau mot de passe <span class="petit">(8 caractères au moins)</span></label>
                    <input id="profil-mdp" name="mot_de_passe" type="password" required minlength="8" maxlength="72" autocomplete="new-password">
                    <?= $err('mot_de_passe') ?>
                </div>
                <div class="champ">
                    <label for="profil-mdp-confirmation">Confirme le nouveau mot de passe</label>
                    <input id="profil-mdp-confirmation" name="confirmation_mot_de_passe" type="password" required autocomplete="new-password">
                    <?= $err('confirmation_mot_de_passe') ?>
                </div>
                <button class="btn btn-secondaire" type="submit">Changer le mot de passe</button>
            </form>
        </details>
    </section>
    <?php
}
