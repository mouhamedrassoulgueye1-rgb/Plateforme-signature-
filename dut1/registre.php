<?php
/**
 * DUT1 – Registre des parrains et Mames : qui a signé pour moi, qui reste, où les trouver.
 * Même présentation que « Mes signatures » et « Classement » (classes classement-… et signatures-dut1-…).
 *
 * Filtres (formulaire GET, fonctionnent sans JavaScript) :
 *   statut   = tous | restants | signes   (onglets ; l'ancien ?non_signes=1 vaut « restants »)
 *   pavillon › etage › chambre            (listes en cascade, envoyées dès qu'on change une valeur)
 * La recherche par nom et la pagination se font dans le navigateur (assets/js/registre.js).
 */
require_once __DIR__ . '/../includes/init.php';
$moi = exiger_role('dut1');
require_once __DIR__ . '/chambres.php';

$req = $pdo->prepare(
    'SELECT p.prenom, p.nom, p.type_parrain, p.chambre, p.photo, (s.id_parrain IS NOT NULL) AS a_signe
     FROM parrain p
     LEFT JOIN signature s ON s.id_parrain = p.id_parrain AND s.id_filleul = ?
     WHERE p.statut_compte = \'actif\'
     ORDER BY a_signe, p.nom, p.prenom'
);
$req->execute([$moi['id']]);
$registre = $req->fetchAll();
$arbre    = construire_arbre($registre);        // ajoute aussi $ligne['info']

// Chiffres du haut : toujours sur tout le registre, quels que soient les filtres
$total   = count($registre);
$signes  = count(array_filter($registre, fn(array $r): bool => (bool) $r['a_signe']));
$restant = $total - $signes;
$pct     = $total > 0 ? (int) round($signes * 100 / $total) : 0;

// Filtres : chaque valeur est vérifiée contre l'arbre (une valeur inconnue est ignorée)
$statut = (string) ($_GET['statut'] ?? (!empty($_GET['non_signes']) ? 'restants' : 'tous'));
if (!in_array($statut, ['tous', 'restants', 'signes'], true)) {
    $statut = 'tous';
}
$pavillon = (string) ($_GET['pavillon'] ?? '');
$etage    = (string) ($_GET['etage'] ?? '');
$chambre  = (string) ($_GET['chambre'] ?? '');
if ($pavillon !== '' && !isset($arbre[$pavillon])) {
    $pavillon = '';
}
if ($etage !== '' && ($pavillon === '' || !isset($arbre[$pavillon][$etage]))) {
    $etage = '';
}
if ($chambre !== '' && ($etage === '' || !ctype_digit($chambre) || !in_array((int) $chambre, $arbre[$pavillon][$etage], true))) {
    $chambre = '';
}

$affiches = array_values(array_filter($registre, function (array $r) use ($pavillon, $etage, $chambre, $statut): bool {
    $i = $r['info'];
    return ($pavillon === '' || $i['pavillon'] === $pavillon)
        && ($etage === '' || $i['etage'] === $etage)
        && ($chambre === '' || (string) $i['chambre'] === $chambre)
        && ($statut === 'tous' || ($statut === 'signes') === (bool) $r['a_signe']);
}));
$n = count($affiches);
$filtre_lieu = $pavillon !== '';

/** Adresse du registre avec un autre statut, en gardant le lieu choisi. */
$lien_statut = fn(string $s): string => url('dut1/registre.php?' . http_build_query(array_filter(
    ['statut' => $s === 'tous' ? '' : $s, 'pavillon' => $pavillon, 'etage' => $etage, 'chambre' => $chambre],
    fn($v) => $v !== ''
)));

$titre_page = 'Registre';
$bandeau = ['titre' => 'Registre', 'texte' => 'Tous les parrains, marraines et Mames : qui a signé pour toi, qui reste, et où les trouver.'];
$scripts_page = ['assets/js/registre.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="classement-page registre-page">

    <nav class="classement-liens" aria-label="Registre, signatures et classement">
        <a class="classement-lien" href="<?= e(url('dut1/registre.php')) ?>" aria-current="page">Registre</a>
        <a class="classement-lien" href="<?= e(url('dut1/signatures.php')) ?>">Mes signatures</a>
        <a class="classement-lien" href="<?= e(url('dut1/classement.php')) ?>">Classement</a>
    </nav>

    <!-- Résumé -->
    <div class="signatures-dut1-kpis">
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-6 6.5-6s6.5 2.5 6.5 6"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c2.8 0 4.5 2 4.5 5"/></svg>
            </span>
            <div><strong><?= e($total) ?></strong><span>Parrains et Mames</span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
            </span>
            <div><strong><?= e($signes) ?></strong><span>Ont signé pour toi</span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-gold" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <div><strong><?= e($restant) ?></strong><span>Restent à voir</span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg>
            </span>
            <div><strong><?= e($pct) ?> %</strong><span>Progression</span></div>
        </div>
    </div>

    <!-- Onglets de statut + recherche -->
    <div class="registre-barre">
        <nav class="classement-tabs" aria-label="Filtrer par statut">
            <?php foreach (['tous' => ['Tous', $total], 'restants' => ['Pas encore signé', $restant], 'signes' => ['Ont signé', $signes]] as $cle => [$libelle, $nb]): ?>
                <a class="classement-tab<?= $statut === $cle ? ' classement-tab-active' : '' ?>" href="<?= e($lien_statut($cle)) ?>"<?= $statut === $cle ? ' aria-current="page"' : '' ?>>
                    <?= e($libelle) ?> <span class="registre-pastille"><?= e($nb) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="classement-search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/></svg>
            <input id="registre-recherche" type="search" placeholder="Rechercher un nom…" autocomplete="off" aria-label="Rechercher un parrain ou une Mame">
        </div>
    </div>

    <!-- Lieu : pavillon › étage › chambre -->
    <form class="registre-lieu" id="registre-lieu" method="get" action="<?= e(url('dut1/registre.php')) ?>">
        <?php if ($statut !== 'tous'): ?><input type="hidden" name="statut" value="<?= e($statut) ?>"><?php endif; ?>
        <span class="registre-lieu-titre">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
            Où les trouver
        </span>
        <label class="registre-select">
            <span>Pavillon</span>
            <select name="pavillon" data-reinitialise="etage chambre">
                <option value="">Tous</option>
                <?php foreach (array_keys($arbre) as $pav): ?>
                    <option value="<?= e($pav) ?>"<?= $pav === $pavillon ? ' selected' : '' ?>><?= $pav === '?' ? 'Non reconnu' : e($pav) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="registre-select">
            <span>Étage</span>
            <select name="etage" data-reinitialise="chambre"<?= $pavillon === '' ? ' disabled' : '' ?>>
                <option value="">Tous</option>
                <?php foreach ($pavillon !== '' ? array_keys($arbre[$pavillon]) : [] as $et): ?>
                    <option value="<?= e($et) ?>"<?= $et === $etage ? ' selected' : '' ?>><?= e($et === ETAGE_AUCUN ? 'Sans étage' : $et) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="registre-select">
            <span>Chambre</span>
            <select name="chambre"<?= $etage === '' ? ' disabled' : '' ?>>
                <option value="">Toutes</option>
                <?php foreach ($etage !== '' ? $arbre[$pavillon][$etage] : [] as $ch): ?>
                    <option value="<?= e($ch) ?>"<?= (string) $ch === $chambre ? ' selected' : '' ?>><?= e($ch) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <noscript><button class="btn" type="submit">Filtrer</button></noscript>
        <?php if ($filtre_lieu): ?>
            <a class="registre-effacer" href="<?= e(url('dut1/registre.php' . ($statut !== 'tous' ? '?statut=' . $statut : ''))) ?>">Effacer le lieu</a>
        <?php endif; ?>
    </form>

    <!-- Tableau -->
    <section class="classement-board registre-board" id="registre"
             data-par-page="12" aria-label="Registre des parrains et Mames">
        <div class="registre-head" aria-hidden="true">
            <span>Personne</span><span>Type</span><span>Chambre</span><span>Statut</span>
        </div>
        <ul class="registre-lignes" id="registre-lignes">
            <?php foreach ($affiches as $r): ?>
                <li class="registre-ligne<?= $r['a_signe'] ? ' registre-ligne-signe' : '' ?>"
                    data-recherche="<?= e(mb_strtolower($r['prenom'] . ' ' . $r['nom'] . ' ' . $r['nom'] . ' ' . $r['prenom'])) ?>">
                    <span class="registre-personne">
                        <?php if (!empty($r['photo'])): ?>
                            <img class="registre-avatar" src="<?= e(url($r['photo'])) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="registre-avatar registre-avatar-initiales" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['prenom'], 0, 1) . mb_substr($r['nom'], 0, 1))) ?></span>
                        <?php endif; ?>
                        <strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong>
                    </span>
                    <span class="registre-type"><?= e(libelle_type($r['type_parrain'])) ?></span>
                    <span class="registre-chambre"><?= e($r['info']['affiche']) ?></span>
                    <span class="registre-statut">
                        <?php if ($r['a_signe']): ?>
                            <span class="registre-badge registre-badge-ok">A signé</span>
                        <?php else: ?>
                            <span class="registre-badge">Pas encore</span>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="classement-empty" id="registre-vide"<?= $n > 0 ? ' hidden' : '' ?>>
            <?= $total === 0 ? 'Aucun parrain ni Mame inscrit pour l’instant.' : 'Personne ne correspond à ces filtres.' ?>
        </p>
        <div class="classement-board-foot">
            <nav class="classement-pager" id="registre-pages" aria-label="Pagination"></nav>
            <span class="classement-total" id="registre-total"><?= e($n) ?> <?= $n > 1 ? 'personnes' : 'personne' ?></span>
        </div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
