<?php
/**
 * Fonctions communes. Ne pas les dupliquer dans les pages : si une fonction manque,
 * propose-la ici par une pull request (fichier Commun).
 */

/** Valeurs autorisées pour parrain.type_parrain (identiques à l'ENUM de la base). */
const TYPES_PARRAIN = ['Parrain', 'Marraine', 'Mame1', 'Mame2', 'Mame3', 'Alumni'];

/** Libellés par défaut des types, si l'admin n'en a pas défini d'autres (table libelle_type, page admin/libelles.php). */
const LIBELLES_TYPE_DEFAUT = [
    'Parrain' => 'Parrain', 'Marraine' => 'Marraine', 'Mame1' => 'Mame 1', 'Mame2' => 'Mame 2', 'Mame3' => 'Mame 3', 'Alumni' => 'Alumni',
];

/** Taille maximale d'une photo de profil : 2 Mo. */
const PHOTO_TAILLE_MAX = 2 * 1024 * 1024;

/** Photo obligatoire selon le rôle : le DUT1 doit en avoir une (les parrains le reconnaissent), le parrain non. */
const PHOTO_OBLIGATOIRE = ['dut1' => true, 'parrain' => false];

// ---------------------------------------------------------------------------------------------
// Affichage et navigation
// ---------------------------------------------------------------------------------------------

/** Échappe une valeur avant de l'afficher dans le HTML (protection XSS). À utiliser pour TOUT affichage. */
function e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Adresse complète d'une page du site : url('dut1/accueil.php'). */
function url(string $chemin = ''): string
{
    return BASE_URL . '/' . ltrim($chemin, '/');
}

/**
 * Adresse d'un fichier CSS ou JS suivie de sa date de modification (style.css?v=…) : après une mise à jour,
 * le navigateur recharge le fichier au lieu de garder l'ancien en cache.
 */
function url_fichier(string $chemin): string
{
    $fichier = __DIR__ . '/../' . ltrim($chemin, '/');
    return url($chemin) . (is_file($fichier) ? '?v=' . filemtime($fichier) : '');
}

/** Adresse avec le domaine (https://site/…) : pour un QR code ou un lien partagé, lus hors du site. */
function url_absolue(string $chemin = ''): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $hote = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return ($https ? 'https' : 'http') . '://' . $hote . url($chemin);
}

// ---------------------------------------------------------------------------------------------
// Création de compte sur invitation : le lien d'inscription est transmis de personne à personne
// ---------------------------------------------------------------------------------------------

/**
 * Comment obtenir son lien d'inscription, selon l'espace (null : page commune, sans rôle).
 * Aucun numéro ni lien : on s'adresse à quelqu'un qu'on connaît déjà.
 */
const DEMANDE_LIEN_INSCRIPTION = [
    'dut1'    => 'Pour créer ton compte, approche un de tes parrains ou ta promo pour qu’il t’envoie le lien d’inscription.',
    'parrain' => 'Pour créer ton compte, approche ta promo pour qu’elle t’envoie le lien d’inscription.',
    ''        => 'Pour créer ton compte, approche un de tes parrains ou ta promo pour qu’il t’envoie le lien d’inscription.',
];

/** Phrase « comment obtenir son lien d'inscription » de l'espace. */
function texte_demande_lien(?string $role): string
{
    return DEMANDE_LIEN_INSCRIPTION[$role ?? ''] ?? DEMANDE_LIEN_INSCRIPTION[''];
}

// ---------------------------------------------------------------------------------------------
// Page 404 commune
// ---------------------------------------------------------------------------------------------

/**
 * Réponse 404 neutre : même texte pour une page qui n'existe pas et pour une page d'un autre espace,
 * pour qu'on ne puisse pas deviner ce qui existe.
 */
function page_introuvable(): never
{
    http_response_code(404);
    $titre_page = 'Page introuvable';
    $bandeau = ['titre' => 'Page introuvable', 'texte' => 'Un lien aujourd’hui, une force demain !'];
    require __DIR__ . '/header.php';
    echo '<section class="carte carte-etroite centre"><h2>Cette page n’existe pas</h2>'
        . '<p class="petit">Vérifie le lien qu’on t’a transmis.</p></section>';
    require __DIR__ . '/footer.php';
    exit;
}

/** Redirige vers une page du site puis arrête le script : rediriger('dut1/accueil.php'). */
function rediriger(string $chemin): void
{
    header('Location: ' . url($chemin));
    exit;
}

/** Enregistre un message à afficher sur la page suivante. $type : 'succes', 'erreur' ou 'info'. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Renvoie les messages en attente puis les efface : [['type' => 'succes', 'message' => '…'], …].
 * Pour une page qui a sa propre mise en page (sans includes/header.php) et affiche les messages à sa façon.
 */
function lire_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Rend les messages en attente (appelé par includes/header.php) puis les efface. */
function afficher_flash(): string
{
    $html = '';
    foreach (lire_flash() as $f) {
        $html .= '<div class="alerte alerte-' . e($f['type']) . '">' . e($f['message']) . '</div>';
    }
    return $html;
}

// ---------------------------------------------------------------------------------------------
// Formulaires : protection CSRF (tous les formulaires en POST)
// ---------------------------------------------------------------------------------------------

function jeton_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** À placer dans chaque <form method="post"> : <?= champ_csrf() ?> */
function champ_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(jeton_csrf()) . '">';
}

/** À appeler au début du traitement de chaque formulaire POST. */
function verifier_csrf(): void
{
    $jeton = (string) ($_SESSION['csrf'] ?? '');
    // Jeton absent de la session = formulaire jamais affiché : refusé (sinon '' === '' passerait)
    if ($jeton === '' || !hash_equals($jeton, (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Formulaire expiré. Recharge la page et réessaie.');
    }
}

// ---------------------------------------------------------------------------------------------
// Validation des données (format unique pour toutes les équipes)
// ---------------------------------------------------------------------------------------------

/** Nom d'utilisateur : minuscules, chiffres, « . » et « _ », 3 à 30 caractères. À appliquer avant d'enregistrer ET avant de chercher. */
function normaliser_nom_utilisateur(string $nom): string
{
    return strtolower(trim($nom));
}

function nom_utilisateur_valide(string $nom): bool
{
    return (bool) preg_match('/^[a-z0-9._]{3,30}$/', $nom);
}

/** Vrai si le nom d'utilisateur n'est pris ni par un DUT1, ni par un parrain, ni par un admin. */
function nom_utilisateur_disponible(PDO $pdo, string $nom): bool
{
    $sql = 'SELECT 1 FROM filleul WHERE nom_utilisateur = :a
            UNION SELECT 1 FROM parrain WHERE nom_utilisateur = :b
            UNION SELECT 1 FROM administrateur WHERE nom_utilisateur = :c';
    $req = $pdo->prepare($sql);
    $req->execute(['a' => $nom, 'b' => $nom, 'c' => $nom]);
    return $req->fetch() === false;
}

/** Mot de passe : au moins 8 caractères. */
function mot_de_passe_valide(string $mdp): bool
{
    return mb_strlen($mdp) >= 8;
}

/**
 * Téléphone stocké en chiffres seulement, avec l'indicatif : « 221771234567 ».
 * Accepte « 77 123 45 67 », « +221 77 123 45 67 », « 00221771234567 »… Renvoie null si invalide.
 */
function normaliser_telephone(string $tel): ?string
{
    $chiffres = preg_replace('/\D+/', '', $tel);
    if (str_starts_with($chiffres, '00')) {
        $chiffres = substr($chiffres, 2);
    }
    if (strlen($chiffres) === 9) {
        $chiffres = '221' . $chiffres; // numéro sénégalais saisi sans indicatif
    }
    return preg_match('/^\d{11,15}$/', $chiffres) ? $chiffres : null;
}

/**
 * Libellés affichés des types de parrain, réglés par l'admin : ['Mame1' => 'Mame 1', …].
 * La valeur enregistrée en base ne change jamais (ENUM) ; seul le texte affiché change.
 */
function libelles_types(): array
{
    global $pdo;
    static $libelles = null;
    if ($libelles === null) {
        $libelles = LIBELLES_TYPE_DEFAUT;
        try {
            foreach ($pdo->query('SELECT type_parrain, libelle FROM libelle_type')->fetchAll() as $l) {
                $libelles[$l['type_parrain']] = $l['libelle'];
            }
        } catch (PDOException $ex) {
            // Table pas encore créée (base d'avant sql/signature2027.sql à jour) : libellés par défaut
        }
    }
    return $libelles;
}

/** Libellé affiché d'un type : libelle_type('Mame1') → « Mame 1 ». */
function libelle_type(?string $type): string
{
    return libelles_types()[$type] ?? (string) $type;
}

/** Lien WhatsApp à partir d'un téléphone stocké en base. */
function lien_whatsapp(string $telephone): string
{
    return 'https://wa.me/' . preg_replace('/\D+/', '', $telephone);
}

// ---------------------------------------------------------------------------------------------
// Affichage commun
// ---------------------------------------------------------------------------------------------

/** Photo de la personne (colonne « photo ») ou, à défaut, ses initiales. */
function html_avatar(array $personne, int $taille = 44): string
{
    if (!empty($personne['photo'])) {
        return '<img class="avatar-signataire" width="' . $taille . '" height="' . $taille . '" src="' . e(url($personne['photo'])) . '" alt="">';
    }
    $initiales = mb_strtoupper(mb_substr((string) ($personne['prenom'] ?? ''), 0, 1) . mb_substr((string) ($personne['nom'] ?? ''), 0, 1));
    return '<strong class="avatar-signataire avatar-signataire-initiales" aria-hidden="true">' . e($initiales) . '</strong>';
}

// ---------------------------------------------------------------------------------------------
// Photos de profil
// ---------------------------------------------------------------------------------------------

/**
 * Enregistre la photo envoyée par un champ <input type="file" name="photo">.
 * $prefixe : 'dut1' ou 'parrain'. Renvoie le chemin à stocker en base (« uploads/photos/… »),
 * null si aucun fichier n'a été envoyé. Lance une RuntimeException (message en français) si le fichier est refusé.
 */
function enregistrer_photo(?array $fichier, string $prefixe): ?string
{
    if ($fichier === null || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('La photo n’a pas pu être envoyée.');
    }
    if ($fichier['size'] > PHOTO_TAILLE_MAX) {
        throw new RuntimeException('La photo dépasse 2 Mo.');
    }
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
    if (!isset($extensions[$type])) {
        throw new RuntimeException('La photo doit être en JPG, PNG ou WebP.');
    }
    $nom = $prefixe . '_' . bin2hex(random_bytes(8)) . '.' . $extensions[$type];
    if (!move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../uploads/photos/' . $nom)) {
        throw new RuntimeException('La photo n’a pas pu être enregistrée.');
    }
    return 'uploads/photos/' . $nom;
}
