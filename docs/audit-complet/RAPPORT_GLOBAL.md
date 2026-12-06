# Rapport global d'audit — Plateforme Signature 2025

## 1. Présentation du projet

**Projet :** Plateforme Signature 2027 (dossier `Plateforme-signature-`).  
**Stack observée :** PHP 8 (test syntaxe en 8.4.24), MySQL/MariaDB (schéma SQL fourni), HTML/CSS/JS vanilla, PDO.  
**Type :** application web de collecte de signatures entre DUT1 et parrains/marraines/Mames, avec espace administrateur.

Le code implémente trois espaces : DUT1, parrain/marraine/Mame, administrateur. La logique métier centrale est la signature d'un parrain pour un DUT1, avec anti-doublon et consultation des compteurs/listes/exports.

## 2. Périmètre de l'audit

Audit en **lecture seule** réalisé sur l'ensemble du dépôt présent localement.

Éléments audités :
- code PHP (`includes/`, `inscription/`, `connexion/`, `dut1/`, `parrain/`, `admin/`, `espace/`, `index.php`) ;
- JavaScript (`assets/js/`) ;
- schéma et données de test SQL (`sql/signature2027.sql`, `sql/donnees_test.sql`) ;
- configuration/exploitation (`config/db.example.php`, `.gitignore`, `README.md`, `CONTRIBUTING.md`, `evolution.md`, `commentaire.md`) ;
- état Git local.

Éléments non modifiés (conforme à la demande) : aucun fichier projet, aucune base, aucune config, aucun commit.

## 3. Méthodologie

1. Exploration de l'arborescence et de l'état Git.
2. Lecture des fichiers socles (`includes/init.php`, `auth.php`, `fonctions.php`, `signatures.php`, `header/footer`).
3. Revue des flux métier : inscription, connexion, box signature, QR/validation, listes, classements, téléchargements, admin.
4. Revue sécurité : auth/session, SQLi, XSS, CSRF, upload, contrôle d'accès, exposition données.
5. Revue qualité/architecture : duplication, conventions, cohérence, fichiers morts.
6. Vérifications non destructives exécutées :
   - `php -l` sur tous les fichiers PHP : **46/46 OK**.
   - `node --check` sur tous les JS : **8/8 OK**.
   - présence de `config/db.php` : **absent**.
7. Production des livrables demandés dans `docs/audit-complet/`.

## 4. Limites de l'audit

- Aucune base MySQL configurée/exécutée pendant l'audit (`config/db.php` absent). Les tests runtime DB n'ont pas été lancés.
- Aucun navigateur/mobile réel utilisé (responsive non confirmé visuellement).
- Aucun serveur de production audité (HTTPS, headers, permissions, PHP config réelle non vérifiables).
- L'état Git local contient des modifications non commitées : l'audit porte sur le **working tree** actuel, pas uniquement sur `HEAD`.

## 5. État général

### Constats structurants

- **Architecture globale cohérente** : point d'entrée commun `includes/init.php`, fonctions utilitaires centralisées, auth centralisée, logique signature centralisée (`includes/signatures.php`), templates communs header/footer.
- **Bonnes bases sécurité** : PDO préparé, hash de mots de passe, CSRF sur POST sensibles, contrôle de rôle serveur, anti-doublon signature en DB.
- **Écart majeur de livrabilité** : `git status` montre 8 fichiers modifiés non commités :
  - `dut1/accueil.php`
  - `dut1/signer.php`
  - `dut1/telecharger.php`
  - `parrain/accueil.php`
  - `parrain/scanner.php`
  - `parrain/signatures.php`
  - `parrain/telecharger.php`
  - `parrain/valider.php`
- **Documentation obsolète** : `evolution.md` indique encore Équipe 3/4 incomplètes (0%/20%), alors que ces fichiers contiennent des implémentations dans le working tree.

Conclusion d'état : le code local semble proche d'un MVP fonctionnel, mais il n'est pas proprement figé/livré en tant que version terminée.

## 6. Résultats fonctionnels

### Points conformes (preuves code)

- Inscription DUT1 avec champs requis + photo obligatoire (`inscription/dut1.php`, `inscription/fonctions_inscription.php`).
- Inscription parrain avec type/chambre/téléphone/mot de passe (`inscription/parrain.php`).
- Connexion/déconnexion par rôle (`connexion/*.php`, `admin/connexion.php`, `admin/deconnexion.php`).
- Signature via box DUT1 (`dut1/signer.php`) avec vérification identifiants parrain + `enregistrer_signature()`.
- Signature via QR avec confirmation POST (`parrain/valider.php`) et scanner (`parrain/scanner.php`).
- Anti-doublon de signature par PK composite `(id_parrain,id_filleul)` + gestion erreur 1062 (`sql/signature2027.sql`, `includes/signatures.php`).
- Listes, compteurs, classement, API JSON DUT1 (`dut1/signatures.php`, `dut1/classement.php`, `dut1/signatures_api.php`, `dut1/classement_api.php`).
- Exports DUT1/parrain/admin CSV (`dut1/telecharger.php`, `parrain/telecharger.php`, `admin/telechargements.php`).
- Administration complète de base : dashboard, CRUD utilisateurs, suspension, reset mot de passe, gestion signatures, exports, libellés (`admin/*.php`).

### Écarts / points partiels

- Le cahier mentionne "Niveau" et "Signature" pour parrain ; l'implémentation utilise `type_parrain` et `chambre` et ne stocke pas de signature manuscrite/image.
- Accueil DUT1 affiche la progression "sur total parrains actifs" (`dut1/accueil.php`), alors que l'objectif 120 est utilisé ailleurs (`OBJECTIF_SIGNATURES`).
- QR code encodé avec URL relative (`url()` basée sur `BASE_URL`), ce qui peut casser le scan caméra native en déploiement réel.
- `assets/js/qrcode.js` et `assets/js/scanner.js` sont vides alors que le README les annonce et que le code est inline dans les pages PHP.
- `evolution.md` ne reflète pas l'état du working tree.

## 7. Résultats techniques

- **Syntaxe :** aucun erreur PHP/JS détectée.
- **Architecture :** séparation raisonnable includes/pages/assets/sql ; logique signature centralisée ; conventions globalement cohérentes.
- **Duplication :** `html_avatar()` dupliqué dans pages parrain et aussi défini dans `dut1/chambres.php` ; helpers CSV dupliqués (`parrain/telecharger.php`) ; logique de libellé type dupliquée (`libelle_type_parrain` vs `libelle_type`).
- **Robustesse :** création/modification admin n'intercepte pas les doublons SQL 1062 (contrairement à l'inscription).
- **Dette :** scripts QR/scanner inline et fichiers JS dédiés vides ; doc d'évolution obsolète.

## 8. Résultats de sécurité

### Points solides
- `password_hash()` / `password_verify()`.
- Session `httponly`, `samesite=Lax`, `secure` conditionnel, régénération d'ID à login.
- PDO préparé avec émulation désactivée.
- CSRF sur formulaires POST sensibles.
- `exiger_role()` et contrôle de statut compte en base à chaque accès protégé.
- Upload photo avec contrôle MIME réel, taille, extension, nom aléatoire.
- Anti-doublon signature garanti en base.

### Points à risque / manques
- **Élevé :** absence de durcissement de stockage/exécution pour `uploads/photos/` (pas de règle serveur fournie).
- **Élevé :** absence de configuration de déploiement sécurité (HTTPS forcé, headers, display_errors off, etc.).
- **Moyen :** rate limiting seulement en session (contournable).
- **Moyen :** dépendances CDN QR/scanner sans SRI, disponibilité externe.
- **Moyen :** admin sans capture 1062 / politique mot de passe max 72 non alignée.
- **Faible :** déconnexion en GET sans CSRF, message de signature révélant "compte suspendu".

Voir `AUDIT_SECURITE.md` pour le détail.

## 9. Résultats UX/UI

- Structure commune claire (header/bandeau/footer, messages flash).
- Formulaires avec labels, messages d'erreur, aide.
- JS améliore l'usage (validation inscription, toggle mot de passe, polling classement/signatures, partage lien).
- Accessibilité partielle : labels/`aria-live`/`aria-label` présents sur plusieurs composants.
- **Non vérifié visuellement** : responsive réel mobile/tablette/desktop, contrastes, navigation clavier complète, comportement sur petits écrans.

## 10. Résultats des performances

- Requêtes principales simples et indexées naturellement par PK/FK/UNIQUE.
- Classement/rang calculés par agrégation SQL (`COUNT/GROUP BY`) ; acceptable à petite échelle.
- Risque de coût croissant : calcul de rang et classement complet à chaque affichage/API (polling 30s). Acceptable pour petit volume, à surveiller.
- Aucun problème N+1 évident majeur identifié dans les pages principales.
- CDN externes ajoutent une dépendance réseau.

## 11. Résultats du déploiement

- `README.md` couvre l'installation locale XAMPP.
- `config/db.example.php` fourni, `config/db.php` non versionné.
- `.gitignore` couvre config/db.php et uploads/photos.
- **Manques production :** pas de procédure HTTPS, pas de config serveur, pas de gestion headers sécurité, pas de checklist permissions/sauvegarde/monitoring.
- **Livrabilité Git :** modifications critiques non commitées (bloquant pour considérer le projet "terminé").

## 12. Liste des problèmes (synthèse)

| ID | Gravité | Résumé |
|---|---|---|
| P-01 | Critique | Fonctionnalités clés Équipe 3/4 présentes dans le working tree mais non commitées (état non livrable). |
| P-02 | Élevé | QR code basé sur URL relative (`BASE_URL` locale) : risque d'échec en scan caméra réelle. |
| P-03 | Élevé | Dossier `uploads/photos` sans durcissement anti-exécution documenté/fourni. |
| P-04 | Élevé | Absence de guide/config de déploiement sécurisé (HTTPS, headers, erreurs PHP, permissions). |
| P-05 | Moyen | Rate limiting authentification/signature stocké en session uniquement. |
| P-06 | Moyen | Admin création/modification ne gère pas les doublons nom utilisateur (1062). |
| P-07 | Moyen | Politique mot de passe admin non alignée (pas de max 72). |
| P-08 | Moyen | Incohérence de métrique de progression (total parrains actifs vs objectif 120). |
| P-09 | Moyen | Dépendances JS CDN sans SRI (`qrcodejs`, `html5-qrcode`) et fichiers JS dédiés vides. |
| P-10 | Faible | Déconnexion en GET sans CSRF. |
| P-11 | Faible | Duplication helpers (`html_avatar`, CSV, libellés). |
| P-12 | Faible | Documentation `evolution.md` obsolète. |

Le détail complet est dans `MATRICE_CONFORMITE.md`, `AUDIT_SECURITE.md` et `PLAN_CORRECTIONS.md`.

## 13. Conclusion générale

Le projet possède une base technique sérieuse et une grande partie des fonctionnalités demandées est effectivement implémentée dans le code présent. Les contrôles essentiels (rôles, PDO préparé, CSRF POST, hash mot de passe, contrainte anti-doublon de signature) sont en place.

Cependant, le projet ne peut pas être considéré comme terminé de manière fiable : des flux cœur (DUT1/parrain) ne sont pas commitées dans Git, le QR risque de ne pas fonctionner en conditions réelles avec l'URL actuelle, et les conditions minimales de durcissement production (uploads, HTTPS/headers, procédure de déploiement, tests runtime) ne sont pas démontrées.

## 14. Verdict final

**NON : des corrections importantes sont nécessaires.**

Le projet n'est pas "prêt production" en l'état audité. Il peut devenir proche du prêt après : validation/commit des modifications en cours, correction du lien QR public absolu, durcissement upload/déploiement, correction des points admin/rate limiting, puis exécution complète des scénarios de test sur environnement réel.
