# Plan de corrections — Plateforme Signature 2025

## Priorisation

- **Indispensable avant de considérer le projet comme terminé** : bloque la conformité, la sécurité de base, ou la fiabilité de la signature.
- **Important à corriger** : réduit un risque réel ou une incohérence notable.
- **Amélioration facultative** : confort, dette technique, qualité.

## 1. Indispensable avant de considérer le projet comme terminé

| Priorité | Fichiers concernés | Description | Risque si non corrigé | Dépendances | Critère de validation |
|---|---|---|---|---|---|
| P1 | Dépôt Git (working tree), `evolution.md`, fichiers modifiés listés par `git status` | Commiter/valider proprement les 8 fichiers modifiés (`dut1/accueil.php`, `dut1/signer.php`, `dut1/telecharger.php`, `parrain/accueil.php`, `parrain/scanner.php`, `parrain/signatures.php`, `parrain/telecharger.php`, `parrain/valider.php`) après revue. Mettre à jour `evolution.md` qui déclare encore Équipe 3/4 incomplètes. | Le "projet terminé" n'existe pas dans l'historique versionné ; déploiement depuis `main` reproduira une version incomplète. | Revue PR/merge | `git status` propre ; fonctionnalités présentes sur la branche déployée ; `evolution.md` aligné. |
| P1 | `config/db.example.php`, `includes/fonctions.php`, `dut1/accueil.php`, `dut1/signatures.php`, `assets/js/signatures_dut1.js` | Introduire une URL publique absolue pour les liens QR/partage (ex. `APP_URL`/`BASE_URL_PUBLIC` incluant `https://domaine`) et l'utiliser pour le QR. Conserver `BASE_URL` interne pour les chemins applicatifs si besoin. | Le QR encode actuellement un chemin relatif (`/signature2027/...`) ; scan caméra native sur téléphone peut échouer en conditions réelles. | Config déploiement | QR scanné par caméra native ouvre `https://.../parrain/valider.php?dut1=ID` ; confirmation fonctionne. |
| P1 | Serveur (Apache/Nginx), nouveau fichier de config à fournir (`.htaccess` ou doc), `uploads/` | Interdire l'exécution de scripts dans `uploads/photos/` ; définir permissions minimales ; empêcher le listage. | Risque d'exécution de contenu uploadé en cas de mauvaise config serveur. | Hébergement cible | Un fichier `.php` placé dans `uploads/photos/` n'est pas exécuté ; seules images servies. |
| P1 | Déploiement (doc + config) | Documenter et appliquer : HTTPS obligatoire, HSTS, cookie secure, `display_errors=Off`, `log_errors=On`, compte MySQL dédié, sauvegarde DB, secret/config hors dépôt. | Exposition d'erreurs, interception sessions, compromission DB. | Accès serveur | Checklist de déploiement validée ; HTTP redirige vers HTTPS ; aucun détail technique exposé en erreur. |
| P1 | `parrain/scanner.php`, `dut1/accueil.php`, `assets/js/qrcode.js`, `assets/js/scanner.js` | Finaliser la stratégie QR/scanner : soit externaliser les scripts inline vers `assets/js/qrcode.js`/`scanner.js`, soit retirer les fichiers vides et mettre à jour le README. Ajouter SRI/CSP ou servir les libs localement. | Dépendance CDN sans intégrité ; code mort/confusion maintenance ; panne hors-ligne. | Choix libs | Une seule source de vérité ; scanner/QR fonctionne sans erreur console ; dépendances contrôlées. |
| P1 | Tests manuels DB/app | Exécuter les scénarios T-01..T-07, T-10..T-17, T-20..T-26, T-30..T-35 sur base de test fraîche puis sur staging. | Bugs fonctionnels non détectés (inscription, signature, export, rôles). | Base/config locale ou staging | Rapport de test avec statuts PASS/FAIL et preuves. |

## 2. Important à corriger

| Priorité | Fichiers concernés | Description | Risque si non corrigé | Dépendances | Critère de validation |
|---|---|---|---|---|---|
| P2 | `admin/utilisateur_creer.php`, `admin/utilisateur_modifier.php` | Capturer `PDOException` erreur 1062 (doublon nom utilisateur) comme dans `inscription/fonctions_inscription.php`. | Erreur 500 sur collision concurrente/modification. | Aucune | Soumission d'un nom d'utilisateur déjà pris renvoie un message de champ propre. |
| P2 | `admin/fonctions_admin.php`, `admin/utilisateur_creer.php`, `admin/mot_de_passe.php` | Harmoniser la politique mot de passe admin avec l'inscription : min 8, max 72 caractères. | Incohérence, troncature bcrypt silencieuse. | Aucune | Mot de passe > 72 refusé côté admin. |
| P2 | `connexion/fonctions_connexion.php`, `dut1/signer.php`, `admin/connexion.php` | Remplacer le rate limiting session-only par une limitation persistante (IP + identifiant + fenêtre temporelle). | Brute-force facilité en supprimant cookies. | Table/cache | Après N échecs, blocage même avec nouvelle session/cookie. |
| P2 | `dut1/accueil.php`, `includes/signatures.php` (ou doc produit) | Aligner l'indicateur de progression : soit "sur X parrains actifs", soit "sur objectif 120", mais de façon cohérente avec signatures/classement. | Confusion utilisateur (métriques différentes selon pages). | Décision produit | Même définition de "objectif/progression" sur accueil, signatures, classement. |
| P2 | `admin/fonctions_admin.php` | Valider nom/prénom avec la même règle que l'inscription (regex caractères autorisés, cohérence longueur). | Données incohérentes créées par admin. | Aucune | Admin ne peut pas créer un nom/prénom invalide. |
| P2 | `includes/fonctions.php` ou serveur | Ajouter durcissement upload : ré-encodage image (GD/Imagick) si dispo, refuser SVG, vérifier dimensions, stocker nom interne. | Fichier malformé/polyglotte conservé. | Extension PHP image | Upload d'image valide ré-encodé ; SVG/script refusé. |
| P2 | En-têtes HTTP (serveur ou bootstrap) | Ajouter CSP, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `X-Frame-Options: DENY`/`frame-ancestors`, `Permissions-Policy`. | Surface XSS/clickjacking augmentée. | Config serveur | Headers présents en réponse. |
| P2 | `includes/init.php`, config | Gérer explicitement `session.cookie_secure`, `session.cookie_httponly`, `session.use_strict_mode`, durée session. | Session moins robuste selon config PHP par défaut. | Déploiement | Configuration session vérifiée en staging. |
| P2 | `.gitignore` / doc | Ajouter règles pour éventuels backups/dumps locaux (`*.sql` de dump hors `sql/` versionné, `.env`, exports). | Risque de commit accidentel de données sensibles. | Aucune | Fichiers sensibles simulés ignorés par Git. |

## 3. Améliorations facultatives

| Priorité | Fichiers concernés | Description | Risque si non corrigé | Dépendances | Critère de validation |
|---|---|---|---|---|---|
| P3 | `parrain/accueil.php`, `parrain/valider.php`, `parrain/signatures.php`, `dut1/chambres.php` | Centraliser `html_avatar()` dans un include commun pour éviter la duplication. | Dette technique/faible risque de divergence. | Aucune | Une seule définition d'avatar. |
| P3 | `dut1/accueil.php`, `dut1/registre.php`, `dut1/telecharger.php` | Utiliser `libelle_type()` commun au lieu de `libelle_type_parrain()` local, ou faire déléguer l'un à l'autre. | Incohérence de nommage. | Aucune | Un seul helper de libellé utilisé. |
| P3 | `parrain/telecharger.php` | Réutiliser les helpers CSV (`securiser_cellule_csv`, `formater_telephone_csv`) de `dut1/chambres.php` ou d'un include commun. | Duplication/incohérence export. | Refactor léger | Un seul formatage CSV partagé. |
| P3 | `admin/telechargements.php` | Harmoniser la sanitisation CSV (`\t`, `\r`) et le format téléphone Excel. | Incohérence mineure à l'ouverture Excel. | Aucune | Exports admin et DUT1/parrain alignés. |
| P3 | `connexion/deconnexion.php`, `admin/deconnexion.php` | Passer la déconnexion en POST+CSRF. | Logout CSRF mineur. | Changement UI | Lien/formulaire POST fonctionne. |
| P3 | Formulaires sensibles | Désactiver les boutons submit après envoi sur inscription/signer/valider/admin. | Doubles soumissions accidentelles. | JS léger | Double clic ne déclenche qu'une requête utile. |
| P3 | `admin/` | Ajouter journal d'audit (qui a créé/suspendu/supprimé/reset/exporté). | Traçabilité limitée en incident. | Table audit | Action admin visible en historique. |
| P3 | `README.md` | Ajouter section production (HTTPS, BASE_URL public, permissions, sauvegarde, mise à jour, rollback). | Erreurs de déploiement. | Aucune | Procédure reproductible. |
| P3 | Tests | Ajouter tests d'intégration PHP (PHPUnit/Pest) sur auth/signature/exports. | Régressions non détectées. | Environnement test | Suite minimale CI verte. |

## Ordre d'exécution recommandé

1. Geler le périmètre et commiter les 8 fichiers modifiés après revue.
2. Corriger URL publique QR + config déploiement.
3. Durcir `uploads/` et headers serveur.
4. Corriger les bugs admin (1062, politique mot de passe).
5. Renforcer rate limiting.
6. Exécuter les tests manuels bloqués.
7. Traiter les améliorations de cohérence.
