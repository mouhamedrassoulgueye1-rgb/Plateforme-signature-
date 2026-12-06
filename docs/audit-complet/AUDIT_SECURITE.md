# Audit sécurité — Plateforme Signature 2025

## Périmètre et méthode

Audit statique du dépôt (lecture seule). Vérifications effectuées :
- revue du code PHP/JS/SQL ;
- `php -l` sur tous les fichiers PHP (46/46 OK) ;
- recherche de patterns sensibles (`$_GET/$_POST`, SQL, uploads, sessions, CSRF) ;
- inspection de la configuration (`.gitignore`, `config/db.example.php`, absence de `config/db.php`).

Limites : pas d'exécution applicative avec base réelle, pas de test d'intrusion dynamique, pas de vérification du serveur de production/HTTPS réel.

## Synthèse

| Domaine | Niveau | Conclusion |
|---|---|---|
| Authentification / sessions | Moyen | Bases correctes (hash, session_regenerate, rôle), mais rate limiting session-only et logout GET. |
| Contrôle d'accès | Bon | `exiger_role()` systématique sur pages privées/API/exports. |
| SQLi | Bon | PDO préparé partout ; pas de concaténation utilisateur identifiée. |
| XSS | Bon / à confirmer | `e()` généralisé, JS échappe les données ; tests payload non exécutés. |
| CSRF | Moyen | POST sensibles protégés ; déconnexions non protégées. |
| Upload fichiers | Moyen/Élevé | Vérifications MIME/taille/nom aléatoire présentes, mais pas de durcissement stockage/exécution. |
| Données personnelles | Moyen | Exports exposent téléphones (attendu), pas de politique de minimisation/chiffrement au repos. |
| Déploiement | Élevé | Pas de durcissement serveur/HTTPS/headers documenté. |

## Constats détaillés

### S-01 — Rate limiting d'authentification contournable (session)
- **Gravité : Moyen**
- **Fichiers :** `connexion/fonctions_connexion.php:10-45`, `dut1/signer.php:19-36`, `admin/connexion.php:10-42`
- **Constat :** Les compteurs d'échecs sont stockés dans `$_SESSION` (`echecs_connexion`, `signer_echecs`, `admin_essais`). Un attaquant peut réinitialiser sa session (nouveau cookie) pour continuer les essais.
- **Impact :** Brute-force/enumeration de mot de passe facilité (surtout sur la box signature où le nom d'utilisateur parrain peut être deviné).
- **Preuve :** pas de stockage IP/compte en base, pas de délai côté serveur persistant.
- **Recommandation :** compteur persistant par identifiant+IP (table/Redis), délai exponentiel, journalisation, CAPTCHA après seuil si nécessaire.

### S-02 — Absence de protection anti-exécution dans `uploads/photos`
- **Gravité : Élevé**
- **Fichiers :** `includes/fonctions.php:190-211`, `.gitignore:4-7`, dossier `uploads/photos/` (contient `.gitkeep`)
- **Constat :** L'upload vérifie MIME/taille/extension générée, mais le dépôt ne fournit aucune règle serveur empêchant l'exécution/interprétation de fichiers dans `uploads/`. Les fichiers sont servis depuis un chemin web (`uploads/photos/...`).
- **Impact :** Si le serveur est mal configuré (ou si un fichier polyglotte est déposé), risque d'exécution ou de livraison de contenu actif.
- **Preuve :** aucun `.htaccess`/`web.config`/règle Nginx dans le dépôt ; `enregistrer_photo()` fait seulement MIME + extension.
- **Recommandation :** interdire l'exécution PHP dans `uploads/`, idéalement servir via script de lecture ou stocker hors webroot, ré-encoder les images côté serveur.

### S-03 — Déconnexions en GET sans CSRF
- **Gravité : Faible**
- **Fichiers :** `connexion/deconnexion.php`, `admin/deconnexion.php`, `includes/header.php:63`, `admin/fonctions_admin.php:177-179`
- **Constat :** La déconnexion est déclenchée par un simple lien GET.
- **Impact :** Logout CSRF (déconnexion forcée). Pas d'impact sur intégrité des données.
- **Recommandation :** passer en POST avec `champ_csrf()`/`verifier_csrf()`.

### S-04 — Pas de limite 72 caractères sur les mots de passe côté administration
- **Gravité : Moyen**
- **Fichiers :** `admin/fonctions_admin.php:81-92`, `admin/mot_de_passe.php:56-65`, `admin/utilisateur_creer.php:70-71`
- **Constat :** L'inscription limite à 72 (`inscription/fonctions_inscription.php:50-53`) mais l'admin utilise `admin_erreur_mot_de_passe()` qui vérifie seulement le minimum 8 et la confirmation.
- **Impact :** Avec bcrypt, les caractères au-delà de 72 bytes sont ignorés ; comportement inattendu et politique de mot de passe incohérente.
- **Preuve :** `mot_de_passe_valide()` contrôle uniquement `mb_strlen($mdp) >= 8` (`includes/fonctions.php:126-130`).
- **Recommandation :** appliquer la même règle min 8 / max 72 côté admin (et documenter).

### S-05 — Création/modification admin non protégée contre la course au doublon de nom d'utilisateur
- **Gravité : Moyen**
- **Fichiers :** `admin/utilisateur_creer.php:30-42`, `admin/utilisateur_modifier.php:34-56`, `admin/fonctions_admin.php:60-65`, `includes/fonctions.php:115-124`
- **Constat :** L'unicité est vérifiée par lecture préalable (`nom_utilisateur_disponible()`), puis `INSERT/UPDATE` est exécuté sans intercepter PDO erreur 1062. L'inscription publique intercepte bien 1062 (`inscription/fonctions_inscription.php:95-100`).
- **Impact :** En cas de collision concurrente (ou doublon inter-table non couvert par une contrainte DB), exception PDO remontée => erreur 500 / fuite potentielle selon config PHP.
- **Preuve :** `admin/utilisateur_creer.php` n'a pas de `try/catch` autour de l'`execute()`.
- **Recommandation :** envelopper `INSERT/UPDATE` avec capture 1062 comme dans l'inscription ; ajouter contrainte d'unicité globale si nécessaire.

### S-06 — QR code encode une URL relative (impact sécurité/usabilité)
- **Gravité : Moyen** (sécurité opérationnelle)
- **Fichiers :** `dut1/accueil.php:14,47,82-90`, `includes/fonctions.php:31-35`, `config/db.example.php:12-13`
- **Constat :** `url()` préfixe `BASE_URL` (ex. `/signature2027`). Le QR encode donc `/signature2027/parrain/valider.php?dut1=...`, sans schéma ni hôte.
- **Impact :** Le scan par caméra native peut ne pas ouvrir la bonne ressource ; les utilisateurs peuvent être incités à utiliser des contournements non sûrs. L'app scanner interne contourne le problème en extrayant l'id (`parrain/scanner.php:47-60`).
- **Recommandation :** générer une URL absolue canonique (`https://domaine/...`) via configuration d'URL publique.

### S-07 — Fuites d'information limitées sur les erreurs d'authentification box signature
- **Gravité : Faible**
- **Fichiers :** `dut1/signer.php:35`
- **Constat :** Le message indique "Nom d’utilisateur ou mot de passe incorrect, ou compte suspendu."
- **Impact :** Permet de distinguer un cas "suspendu" d'autres erreurs selon contexte (faible). Les pages de connexion utilisent un message plus neutre.
- **Recommandation :** harmoniser avec un message neutre.

### S-08 — Absence de durcissement HTTP / en-têtes de sécurité
- **Gravité : Élevé** (en production)
- **Fichiers :** dépôt global ; aucun `.htaccess`, `nginx.conf`, `public/.htaccess` ; `includes/init.php` gère seulement cookie session.
- **Constat :** Pas de configuration visible pour HSTS, CSP, X-Content-Type-Options, X-Frame-Options/Frame-Ancestors, Referrer-Policy, Permissions-Policy, redirection HTTPS forcée.
- **Impact :** Exposition accrue au clickjacking, injection de scripts tiers, downgrade HTTP, sniffing MIME.
- **Recommandation :** ajouter la configuration serveur (ou headers PHP) et forcer HTTPS en production.

### S-09 — Exposition de données personnelles dans les exports
- **Gravité : Moyen**
- **Fichiers :** `dut1/telecharger.php`, `parrain/telecharger.php`, `admin/telechargements.php`, `admin/utilisateur_voir.php`
- **Constat :** Les exports contiennent noms/prénoms/téléphones/dates. C'est conforme au besoin fonctionnel, mais sans mesure de traçabilité.
- **Impact :** Risque RGPD/vie privée en cas de compte compromis (surtout admin).
- **Recommandation :** limiter les colonnes au strict nécessaire, journaliser les exports admin, ajouter politique d'accès/retention.

### S-10 — Dépendances JS tiers chargées depuis CDN
- **Gravité : Moyen**
- **Fichiers :** `dut1/accueil.php:81`, `parrain/scanner.php:29`
- **Constat :** `qrcodejs` et `html5-qrcode` sont chargés depuis `cdnjs.cloudflare.com` sans SRI.
- **Impact :** Risque supply-chain côté navigateur, dépendance disponibilité réseau.
- **Recommandation :** versionner localement les libs, ou ajouter SRI + CSP stricte.

### S-11 — Absence de contrôle de cohérence "DUT1 doit avoir une photo" en modification admin
- **Gravité : Faible**
- **Fichiers :** `admin/utilisateur_modifier.php:18-36,88-100`, `includes/fonctions.php:18-19`
- **Constat :** L'UI signale l'absence de photo pour un DUT1 existant, mais ne bloque pas l'enregistrement si aucune photo n'est fournie et qu'il n'en avait pas.
- **Impact :** Comptes DUT1 sans photo possibles (incohérence métier).
- **Recommandation :** refuser l'enregistrement d'un DUT1 sans photo (sauf migration explicitement gérée).

### S-12 — Pas de protection de stockage/permissions documentée
- **Gravité : Moyen**
- **Fichiers :** dépôt, `README.md`, `config/db.example.php`
- **Constat :** Pas d'instruction sur permissions `uploads/`, désactivation `display_errors`, compte MySQL dédié, sauvegardes, rotation secrets.
- **Impact :** Mauvaise mise en production probable.
- **Recommandation :** ajouter section déploiement sécurisé.

## Points positifs observés

- Mots de passe hachés avec `password_hash()` et vérifiés avec `password_verify()` (`inscription/fonctions_inscription.php:82`, `includes/auth.php:29`).
- Session régénérée à la connexion (`includes/auth.php:43`) et à la fermeture (`includes/auth.php:97`).
- Cookies de session `httponly`, `samesite=Lax`, `secure` conditionnel HTTPS (`includes/init.php:21-26`).
- Requêtes SQL préparées PDO avec `EMULATE_PREPARES=false` (`includes/init.php:36-39`).
- CSRF présent sur les formulaires POST sensibles (`includes/fonctions.php:74-98`).
- Vérification de rôle côté serveur sur pages, API et téléchargements (`exiger_role()`).
- Anti-doublon de signature garanti en base par clé primaire composite (`sql/signature2027.sql:42-51`) et géré en application (`includes/signatures.php:26-39`).
- Upload photo : MIME réel via `finfo`, taille max, extension whitelist, nom aléatoire (`includes/fonctions.php:190-211`).
- La liste des signataires DUT1 expose un lien WhatsApp, pas le numéro brut dans l'API (`dut1/signatures_fonctions.php:34-36`).
- `admin_supprimer_photo()` limite la suppression au dossier `uploads/photos/` (`admin/fonctions_admin.php:95-103`).

## Conclusion sécurité

Le socle applicatif présente de bonnes pratiques essentielles (PDO préparé, CSRF POST, hash mot de passe, contrôle de rôle, contrainte DB anti-doublon). Cependant, des manques de durcissement (rate limiting session-only, uploads sans protection d'exécution serveur, absence de headers/HTTPS documentés, CDN sans SRI, incohérences admin) empêchent de qualifier la sécurité comme "prête production" sans mesures complémentaires.
