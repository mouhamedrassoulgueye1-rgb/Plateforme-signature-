<?php
/**
 * DUT1 – Accueil : compteur de signatures reçues, rang, bouton « Se faire signer », code QR,
 * accès rapides, aperçu du registre, « Mes informations ».
 */
require_once __DIR__ . '/../includes/init.php';
$moi = exiger_role('dut1');
require_once __DIR__ . '/chambres.php';
require_once __DIR__ . '/../includes/profil.php';

// « Mes informations » : enregistrement puis retour ici si tout est bon
$erreurs_profil = traiter_profil($pdo, 'dut1', $moi['id']);

$nb_signatures  = nb_signatures_filleul($pdo, $moi['id']);
$total_parrains = (int) $pdo->query('SELECT COUNT(*) FROM parrain WHERE statut_compte = \'actif\'')->fetchColumn();
$rang           = rang_filleul($pdo, $moi['id']);
$total_dut1     = nb_filleuls_actifs($pdo);
$restants       = max($total_parrains - $nb_signatures, 0);
$pourcentage    = $total_parrains > 0 ? (int) round(100 * $nb_signatures / $total_parrains) : 0;
// Le QR est lu par un autre téléphone : il lui faut l'adresse complète, avec le domaine
$url_qr         = url_absolue('parrain/valider.php?dut1=' . $moi['id']);

// Aperçu du registre : 5 lignes, signatures les plus récentes d'abord
$req = $pdo->prepare(
    'SELECT p.prenom, p.nom, p.type_parrain, p.chambre, p.photo, (s.id_parrain IS NOT NULL) AS a_signe
     FROM parrain p
     LEFT JOIN signature s ON s.id_parrain = p.id_parrain AND s.id_filleul = ?
     WHERE p.statut_compte = \'actif\'
     ORDER BY a_signe DESC, s.date_signature DESC, p.nom
     LIMIT 5'
);
$req->execute([$moi['id']]);
$apercu = $req->fetchAll();

$titre_page = 'Accueil';
$bandeau = ['titre' => 'Bienvenue ' . $moi['prenom'] . ' !', 'texte' => 'Faites-vous signer par vos parrains, marraines et Mames.'];
require __DIR__ . '/../includes/header.php';
?>
<div class="classement-page espace-page">

    <div class="signatures-dut1-kpis">
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-blue" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1-4L17 4a2.1 2.1 0 0 1 3 3L8 19z"/><path d="M14 7l3 3"/></svg>
            </span>
            <div><strong><?= e($nb_signatures) ?></strong><span><?= $nb_signatures > 1 ? 'Signatures reçues' : 'Signature reçue' ?></span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-gold" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0z"/><path d="M7 6H4v2a3 3 0 0 0 3 3M17 6h3v2a3 3 0 0 1-3 3"/></svg>
            </span>
            <div><strong><?= $rang === 1 ? '1er' : e($rang) . 'e' ?></strong><span>Rang sur <?= e($total_dut1) ?> DUT1</span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-green" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><path d="M8.5 12.5l2.3 2.3 4.7-5"/></svg>
            </span>
            <div><strong><?= e($pourcentage) ?> %</strong><span>Des parrains et Mames</span></div>
        </div>
        <div class="signatures-dut1-kpi">
            <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0M17 11h4M19 9v4"/></svg>
            </span>
            <div><strong><?= e($restants) ?></strong><span>Restent à signer</span></div>
        </div>
    </div>

    <div class="espace-grille">
        <section class="espace-carte espace-action" aria-labelledby="titre-signer">
            <h2 class="espace-carte-titre" id="titre-signer">Ma progression</h2>
            <div class="espace-progression">
                <div class="espace-progression-chiffres">
                    <strong><?= e($nb_signatures) ?></strong>
                    <span>sur <?= e($total_parrains) ?> parrains, marraines et Mames</span>
                </div>
                <div class="espace-barre" role="progressbar" aria-valuemin="0" aria-valuemax="<?= e(max($total_parrains, 1)) ?>" aria-valuenow="<?= e($nb_signatures) ?>" aria-label="Signatures reçues">
                    <span style="width: <?= e(min($pourcentage, 100)) ?>%"></span>
                </div>
            </div>
            <p class="espace-texte">Deux façons de signer : ton parrain ou ta Mame scanne ton code QR avec son téléphone, ou il saisit ses identifiants directement sur le tien.</p>
            <div class="espace-boutons">
                <a class="btn" href="<?= e(url('dut1/signer.php')) ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18h2"/></svg>
                    Se faire signer sur mon téléphone
                </a>
                <a class="btn btn-secondaire" href="<?= e(url('dut1/registre.php?statut=restants')) ?>">Qui n’a pas encore signé ?</a>
            </div>
        </section>

        <section class="espace-carte espace-qr" aria-labelledby="titre-qr">
            <h2 class="espace-carte-titre" id="titre-qr">Mon code QR</h2>
            <div class="espace-qr-cadre"><div id="accueil-dut1-qr" data-url="<?= e($url_qr) ?>"></div></div>
            <p class="espace-texte">Ton parrain ou ta Mame le scanne avec son téléphone pour signer.</p>
        </section>
    </div>

    <section class="espace-carte" aria-labelledby="titre-raccourcis">
        <h2 class="espace-carte-titre" id="titre-raccourcis">Accès rapides</h2>
        <nav class="espace-raccourcis" aria-label="Accès rapides">
            <a class="espace-raccourci" href="<?= e(url('dut1/registre.php')) ?>">
                <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h11l3 3v13H5z"/><path d="M8 10h8M8 14h8M8 18h5"/></svg></span>
                Registre
            </a>
            <a class="espace-raccourci" href="<?= e(url('dut1/signatures.php')) ?>">
                <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20l1-4L17 4a2.1 2.1 0 0 1 3 3L8 19z"/></svg></span>
                Mes signatures
            </a>
            <a class="espace-raccourci" href="<?= e(url('dut1/classement.php')) ?>">
                <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-gold" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 20V10M12 20V4M18 20v-7"/></svg></span>
                Classement
            </a>
            <a class="espace-raccourci" href="<?= e(url('dut1/telecharger.php')) ?>">
                <span class="signatures-dut1-kpi-icon signatures-dut1-kpi-icon-purple" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg></span>
                Télécharger (CSV)
            </a>
        </nav>
    </section>

    <section class="espace-carte" aria-labelledby="titre-apercu">
        <h2 class="espace-carte-titre" id="titre-apercu">Aperçu du registre <a href="<?= e(url('dut1/registre.php')) ?>">Voir tout le registre</a></h2>
        <?php if ($apercu): ?>
            <div class="registre-head" aria-hidden="true"><span>Nom</span><span>Type</span><span>Chambre</span><span>Statut</span></div>
            <ul class="registre-lignes">
                <?php foreach ($apercu as $r): ?>
                    <li class="registre-ligne">
                        <span class="registre-personne">
                            <?php if (!empty($r['photo'])): ?>
                                <img class="registre-avatar" src="<?= e(url($r['photo'])) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="registre-avatar registre-avatar-initiales" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['prenom'], 0, 1) . mb_substr($r['nom'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong>
                        </span>
                        <span class="registre-type"><?= e(libelle_type($r['type_parrain'])) ?></span>
                        <span class="registre-chambre"><?= e(analyser_chambre($r['chambre'])['affiche']) ?></span>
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
        <?php else: ?>
            <p class="espace-vide">Aucun parrain ni Mame inscrit pour l’instant.</p>
        <?php endif; ?>
    </section>
</div>

<?php afficher_profil($pdo, 'dut1', $moi['id'], $erreurs_profil); ?>

<!-- Code QR : bibliothèque qrcodejs. Script court laissé ici faute de fichier JS dédié ; à déplacer dans assets/js/qrcode.js si le groupe l'exige. -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    'use strict';
    var conteneur = document.getElementById('accueil-dut1-qr');
    if (!conteneur) { return; }
    var adresse = conteneur.dataset.url || '';
    if (typeof QRCode === 'undefined') { conteneur.textContent = adresse; return; }
    new QRCode(conteneur, { text: adresse, width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M });
}());
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
