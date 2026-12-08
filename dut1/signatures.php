<?php
require_once __DIR__ . '/../includes/init.php';
$moi = exiger_role('dut1');
require_once __DIR__ . '/signatures_fonctions.php';

// Équipe 5 : liste des signatures reçues par le DUT1 connecté (nombre, rang, signataires).
// Les données sont passées au JavaScript (assets/js/signatures_dut1.js) par data-donnees,
// puis rafraîchies toutes les 30 secondes par l'API signatures_api.php.
$donnees = lire_donnees_signatures($pdo, $moi['id']);

$titre_page = 'Mes signatures';
$bandeau = ['titre' => $titre_page, 'texte' => 'Les parrains et Mames qui ont signé pour toi.'];
require __DIR__ . '/../includes/header.php';
?>
<div class="classement-page signatures-dut1" id="signatures-dut1"
     data-api="<?= e(url('dut1/signatures_api.php')) ?>"
     data-donnees="<?= e(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>"
     data-lien-signature="<?= e(url('parrain/valider.php?dut1=' . $moi['id'])) ?>">

    <nav class="classement-liens" aria-label="Classement et signatures">
        <a class="classement-lien" href="<?= e(url('dut1/classement.php')) ?>">Classement</a>
        <a class="classement-lien" href="<?= e(url('dut1/signatures.php')) ?>" aria-current="page">Mes signatures</a>
        <button class="signatures-dut1-partager" id="signatures-dut1-partager" type="button">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.4 11l7.2-4.9M8.4 13l7.2 4.9"/></svg>
            Partager mon lien
        </button>
    </nav>

    <div class="signatures-dut1-kpis">
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1-4L17 4a2.1 2.1 0 0 1 3 3L8 19z"/><path d="M14 7l3 3"/></svg>
            </span>
            <div>
                <strong id="signatures-dut1-recues">–</strong>
                <span>Signatures reçues</span>
            </div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/></svg>
            </span>
            <div>
                <strong id="signatures-dut1-objectif">–</strong>
                <span id="signatures-dut1-objectif-libelle">Objectif atteint</span>
            </div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-gold" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4v2a3 3 0 0 0 3 3M17 6h3v2a3 3 0 0 1-3 3"/></svg>
            </span>
            <div>
                <strong id="signatures-dut1-rang">–</strong>
                <span id="signatures-dut1-rang-libelle">Rang</span>
            </div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v3M16 2v3M4 9h16M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/></svg>
            </span>
            <div>
                <strong id="signatures-dut1-derniere">–</strong>
                <span>Dernière signature</span>
            </div>
        </div>
    </div>

    <div class="signatures-dut1-layout">
        <section class="classement-board">
            <div class="signatures-dut1-head">
                <span>Nom</span><span>Date</span><span>WhatsApp</span>
            </div>
            <div id="signatures-dut1-lignes" class="signatures-dut1-rows"></div>
            <div class="classement-board-foot">
                <nav class="classement-pager" id="signatures-dut1-pages" aria-label="Pagination"></nav>
                <span class="classement-total" id="signatures-dut1-total"></span>
            </div>
        </section>
    </div>

    <p class="petit" id="signatures-dut1-etat" aria-live="polite"></p>
</div>
<script src="<?= e(url_fichier('assets/js/signatures_dut1.js')) ?>"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
