<?php
/**
 * PARRAIN / MAME – Les DUT1 pour lesquels j'ai signé.
 *   signatures.php            → la liste (chaque ligne mène à la fiche)
 *   signatures.php?dut1=12    → fiche d'un DUT1 (réservée à ceux pour qui CE signataire a signé)
 */
require_once __DIR__ . '/../includes/init.php';
$moi = exiger_role('parrain');

$fiche_demandee = isset($_GET['dut1']);
$fiche = null;
$liste = [];

if ($fiche_demandee) {
    $req = $pdo->prepare(
        'SELECT f.id_filleul, f.prenom, f.nom, f.telephone, f.photo, s.date_signature,
                (SELECT COUNT(*) FROM signature WHERE id_filleul = f.id_filleul) AS nb_recues
         FROM signature s JOIN filleul f ON f.id_filleul = s.id_filleul
         WHERE s.id_parrain = ? AND f.id_filleul = ?'
    );
    $req->execute([$moi['id'], (int) $_GET['dut1']]);
    $fiche = $req->fetch() ?: null;
    if ($fiche === null) {
        http_response_code(404);
    }
} else {
    $req = $pdo->prepare(
        'SELECT f.id_filleul, f.prenom, f.nom, f.photo, s.date_signature
         FROM signature s JOIN filleul f ON f.id_filleul = s.id_filleul
         WHERE s.id_parrain = ? ORDER BY s.date_signature DESC'
    );
    $req->execute([$moi['id']]);
    $liste = $req->fetchAll();
}
$n = count($liste);

$titre_page = $fiche_demandee ? 'Fiche du DUT1' : 'Mes signatures';
$bandeau = $fiche_demandee
    ? ['titre' => 'Fiche du DUT1', 'texte' => 'Une personne pour qui vous avez signé.']
    : ['titre' => 'Mes signatures', 'texte' => 'Les DUT1 pour qui vous avez signé.'];
require __DIR__ . '/../includes/header.php';
?>
<div class="classement-page espace-page">
<?php if ($fiche_demandee): ?>
    <section class="espace-carte espace-centre">
        <?php if ($fiche === null): ?>
            <h2 class="espace-carte-titre">Fiche introuvable</h2>
            <div class="alerte alerte-erreur" role="alert">Vous n’avez pas signé pour cette personne, ou elle n’existe pas.</div>
        <?php else: ?>
            <?= html_avatar($fiche, 96) ?>
            <h2 class="espace-carte-titre"><?= e($fiche['prenom'] . ' ' . $fiche['nom']) ?></h2>
            <dl class="espace-fiche">
                <dt>Vous avez signé le</dt><dd><?= e((new DateTime($fiche['date_signature']))->format('d/m/Y à H:i')) ?></dd>
                <dt>Signatures reçues</dt><dd><?= e($fiche['nb_recues']) ?></dd>
                <?php if ((string) $fiche['telephone'] !== ''): ?>
                    <dt>Téléphone</dt><dd><?= e('+' . $fiche['telephone']) ?></dd>
                <?php endif; ?>
            </dl>
            <?php if ((string) $fiche['telephone'] !== ''): ?>
                <a class="btn" href="<?= e(lien_whatsapp($fiche['telephone'])) ?>" target="_blank" rel="noopener">Écrire sur WhatsApp</a>
            <?php endif; ?>
        <?php endif; ?>
        <a class="espace-retour" href="<?= e(url('parrain/signatures.php')) ?>">← Retour à mes signatures</a>
    </section>
<?php else: ?>
    <section class="espace-carte" aria-labelledby="titre-liste">
        <h2 class="espace-carte-titre" id="titre-liste"><?= e($n) ?> <?= $n > 1 ? 'DUT1 signés' : 'DUT1 signé' ?></h2>
        <?php if ($liste): ?>
            <ul class="espace-liste">
                <?php foreach ($liste as $f): ?>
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
            <div class="espace-pied">
                <a class="btn btn-secondaire" href="<?= e(url('parrain/telecharger.php')) ?>">Télécharger la liste (CSV)</a>
                <a class="btn" href="<?= e(url('parrain/scanner.php')) ?>">Scanner un autre QR code</a>
            </div>
        <?php else: ?>
            <div class="espace-vide">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1-4L17 4a2.1 2.1 0 0 1 3 3L8 19z"/><path d="M14 7l3 3"/></svg>
                Vous n’avez encore signé pour aucun DUT1.
                <a class="btn" href="<?= e(url('parrain/scanner.php')) ?>">Scanner un QR code</a>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
