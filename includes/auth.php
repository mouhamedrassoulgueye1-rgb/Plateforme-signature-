<?php
/**
 * Comptes et sessions. Trois rôles, toujours écrits ainsi : 'dut1', 'parrain', 'admin'.
 *
 * Contenu de la session une fois connecté (ne pas en inventer d'autres) :
 *   $_SESSION['utilisateur'] = ['role' => 'dut1', 'id' => 12, 'nom_utilisateur' => 'awa.ndiaye',
 *                               'prenom' => 'Awa', 'nom' => 'Ndiaye'];
 */

/** Table, clé primaire, page de connexion et page d'accueil de chaque rôle. */
const ROLES = [
    'dut1'    => ['table' => 'filleul',        'id' => 'id_filleul', 'connexion' => 'connexion/dut1.php',    'accueil' => 'dut1/accueil.php'],
    'parrain' => ['table' => 'parrain',        'id' => 'id_parrain', 'connexion' => 'connexion/parrain.php', 'accueil' => 'parrain/accueil.php'],
    'admin'   => ['table' => 'administrateur', 'id' => 'id_admin',   'connexion' => 'admin/connexion.php',   'accueil' => 'admin/index.php'],
];

/**
 * Vérifie un nom d'utilisateur et un mot de passe pour un rôle.
 * Renvoie la ligne de la base (sans le mot de passe) si tout est bon, null sinon.
 * Un compte suspendu par l'admin est refusé.
 * Utilisée par la connexion (Équipe 2), la box de signature (Équipe 3) et l'admin (Équipe 6).
 */
function verifier_identifiants(PDO $pdo, string $role, string $nom_utilisateur, string $mot_de_passe): ?array
{
    $r = ROLES[$role];
    $req = $pdo->prepare('SELECT * FROM ' . $r['table'] . ' WHERE nom_utilisateur = ?');
    $req->execute([normaliser_nom_utilisateur($nom_utilisateur)]);
    $ligne = $req->fetch();
    if (!$ligne || !password_verify($mot_de_passe, $ligne['mot_de_passe'])) {
        return null;
    }
    if (($ligne['statut_compte'] ?? 'actif') !== 'actif') {
        return null;
    }
    unset($ligne['mot_de_passe']);
    $ligne['id'] = (int) $ligne[$r['id']];
    return $ligne;
}

/** Ouvre la session après une connexion réussie. $utilisateur : résultat de verifier_identifiants(). */
function ouvrir_session(string $role, array $utilisateur): void
{
    session_regenerate_id(true);
    $_SESSION['utilisateur'] = [
        'role'            => $role,
        'id'              => (int) $utilisateur['id'],
        'nom_utilisateur' => $utilisateur['nom_utilisateur'],
        'prenom'          => $utilisateur['prenom'],
        'nom'             => $utilisateur['nom'],
    ];
}

/** Utilisateur connecté, ou null. */
function utilisateur(): ?array
{
    return $_SESSION['utilisateur'] ?? null;
}

/**
 * Protège une page : à mettre juste après init.php, par ex. $moi = exiger_role('dut1');
 * Personne n'est connecté : redirige vers la page de connexion du rôle. Connecté avec un autre rôle : vers son accueil.
 */
function exiger_role(string $role): array
{
    global $pdo;
    $u = utilisateur();
    if ($u === null) {
        // Visiteur sans le lien de cet espace : la page « n'existe pas » (on ne révèle pas sa page de connexion)
        if ($role !== 'admin' && !acces_espace($role)) {
            page_introuvable();
        }
        flash('erreur', 'Connecte-toi pour accéder à cette page.');
        rediriger(ROLES[$role]['connexion']);
    }
    if ($u['role'] !== $role) {
        // Connecté avec un autre rôle : même réponse qu'une adresse inexistante, rien n'indique que la page existe
        page_introuvable();
    }
    // Le compte a pu être suspendu ou supprimé par l'admin depuis la connexion : on vérifie à chaque page
    $r = ROLES[$role];
    $colonne = $role === 'admin' ? '1' : 'statut_compte';
    $req = $pdo->prepare('SELECT ' . $colonne . ' FROM ' . $r['table'] . ' WHERE ' . $r['id'] . ' = ?');
    $req->execute([$u['id']]);
    $statut = $req->fetchColumn();
    if ($statut === false || ($role !== 'admin' && $statut !== 'actif')) {
        fermer_session();
        flash('erreur', 'Ton compte n’est plus actif. Contacte l’administration.');
        rediriger($r['connexion']);
    }
    // Toute personne connectée reçoit l'accès durable à son espace (comptes déjà connectés lors de la
    // mise en ligne des espaces cachés : ils gardent leur page de connexion même après la fin de la session)
    if ($role !== 'admin') {
        $cookie = $_COOKIE[cookie_acces_nom($role)] ?? null;
        if (!is_string($cookie) || !hash_equals(cookie_acces_valeur($role), $cookie)) {
            accorder_acces($role);
        }
    }
    return $u;
}

/**
 * Déconnexion complète : efface tout le contenu de la session et change son identifiant (l'ancien est détruit).
 * La session reste ouverte, vide : on peut appeler flash() juste après (pas de session_start() à refaire).
 */
function fermer_session(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}
