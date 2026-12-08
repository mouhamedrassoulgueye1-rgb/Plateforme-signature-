<?php
/** PARRAIN / MAME – Accueil : nombre de signatures données, bouton « Scanner un QR code », dernières signatures, mode d'emploi. */
require_once __DIR__ . '/../includes/init.php';
$moi = exiger_role('parrain');
require_once __DIR__ . '/../includes/profil.php';

// « Mes informations » : enregistrement puis retour ici si tout est bon
$erreurs_profil = traiter_profil($pdo, 'parrain', $moi['id']);

$nb          = nb_signatures_parrain($pdo, $moi['id']);   // calculé à chaque affichage, jamais stocké
$total_dut1  = nb_filleuls_actifs($pdo);
$restants    = max($total_dut1 - $nb, 0);
$pourcentage = $total_dut1 > 0 ? (int) round(100 * $nb / $total_dut1) : 0;

$req = $pdo->prepare(
    'SELECT f.id_filleul, f.prenom, f.nom, f.photo, s.date_signature
     FROM signature s JOIN filleul f ON f.id_filleul = s.id_filleul
     WHERE s.id_parrain = ? ORDER BY s.date_signature DESC LIMIT 5'
);
$req->execute([$moi['id']]);
$dernieres = $req->fetchAll();
$derniere  = $dernieres ? (new DateTime($dernieres[0]['date_signature']))->format('d/m/Y') : '–';

$titre_page = 'Accueil';
$bandeau = ['titre' => 'Bienvenue ' . $moi['prenom'] . ' !', 'texte' => $nb === 0 ? 'Scannez le QR code d’un DUT1 pour signer.' : 'Merci pour votre engagement auprès de la promo !'];
require __DIR__ . '/../includes/header.php';
?>
<div class="classement-page espace-page">

    <div class="signatures-dut1-kpis">
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1-4L17 4a2.1 2.1 0 0 1 3 3L8 19z"/><path d="M14 7l3 3"/></svg>
            </span>
            <div><strong><?= e($nb) ?></strong><span><?= $nb > 1 ? 'DUT1 signés' : 'DUT1 signé' ?></span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><path d="M8.5 12.5l2.3 2.3 4.7-5"/></svg>
            </span>
            <div><strong><?= e($pourcentage) ?> %</strong><span>De la promo</span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0M17 11h4M19 9v4"/></svg>
            </span>
            <div><strong><?= e($restants) ?></strong><span>DUT1 restants</span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-gold" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v3M16 2v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/></svg>
            </span>
            <div><strong><?= e($derniere) ?></strong><span>Dernière signature</span></div>
        </div>
    </div>

    <div class="espace-grille">
        <section class="espace-carte espace-action" aria-labelledby="titre-signer">
            <h2 class="espace-carte-titre" id="titre-signer">Signer pour un DUT1</h2>
            <div class="espace-progression">
                <div class="espace-progression-chiffres">
                    <strong><?= e($nb) ?></strong>
                    <span>sur <?= e($total_dut1) ?> DUT1</span>
                </div>
                <div class="espace-barre" role="progressbar" aria-valuemin="0" aria-valuemax="<?= e(max($total_dut1, 1)) ?>" aria-valuenow="<?= e($nb) ?>" aria-label="DUT1 signés">
                    <span style="width: <?= e(min($pourcentage, 100)) ?>%"></span>
                </div>
            </div>
            <div class="espace-boutons">
                <a class="btn btn-large" href="<?= e(url('parrain/scanner.php')) ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3"/><path d="M8 8h3v3H8zM13 13h3v3h-3zM13 8h3M8 13v3"/></svg>
                    Scanner un QR code
                </a>
            </div>
        </section>

        <section class="espace-carte" aria-labelledby="titre-comment">
            <h2 class="espace-carte-titre" id="titre-comment">Comment signer ?</h2>
            <ol class="espace-etapes">
                <li>Demandez au DUT1 d’afficher son code QR (page « Accueil » de son espace).</li>
                <li>Scannez-le avec « Scanner un QR code » ou avec l’appareil photo de votre téléphone.</li>
                <li>Vérifiez la personne puis confirmez votre signature.</li>
            </ol>
        </section>
    </div>

    <section class="espace-carte" aria-labelledby="titre-dernieres">
        <h2 class="espace-carte-titre" id="titre-dernieres">Dernières signatures
            <?php if ($dernieres): ?><a href="<?= e(url('parrain/signatures.php')) ?>">Voir toutes mes signatures</a><?php endif; ?>
        </h2>
        <?php if ($dernieres): ?>
            <ul class="espace-liste">
                <?php foreach ($dernieres as $f): ?>
                    <li class="espace-ligne">
                        <?= html_avatar($f) ?>
                        <span class="espace-ligne-texte">
                            <strong><?= e($f['prenom'] . ' ' . $f['nom']) ?></strong>
                            <small>Signé le <?= e((new DateTime($f['date_signature']))->format('d/m/Y à H:i')) ?></small>
                        </span>
                        <a class="espace-ligne-lien" href="<?= e(url('parrain/signatures.php?dut1=' . (int) $f['id_filleul'])) ?>">Voir la fiche</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="espace-vide">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1-4L17 4a2.1 2.1 0 0 1 3 3L8 19z"/><path d="M14 7l3 3"/></svg>
                Vous n’avez encore signé pour aucun DUT1. Votre première signature apparaîtra ici.
            </div>
        <?php endif; ?>
    </section>
</div>

<?php afficher_profil($pdo, 'parrain', $moi['id'], $erreurs_profil); ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
