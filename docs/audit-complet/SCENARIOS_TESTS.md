# Scénarios de tests — Plateforme Signature 2025

Légende statut : **NON EXÉCUTÉ** (audit statique / pas d'environnement applicatif DB configuré), **EXÉCUTÉ** (vérification réalisée), **BLOQUÉ** (prérequis absent).

## Tests automatisés / statiques exécutés

| ID | Scénario | Préconditions | Actions | Résultat attendu | Résultat observé | Statut |
|---|---|---|---|---|---|---|
| T-00A | Lint syntaxe PHP | PHP installé | `php -l` sur tous les `*.php` | Aucune erreur de syntaxe | 46 fichiers PHP vérifiés, tous `No syntax errors detected` | EXÉCUTÉ |
| T-00B | Lint syntaxe JS | Node.js installé | `node --check` sur tous les `assets/js/*.js` | Aucune erreur de syntaxe | 8 fichiers JS vérifiés, tous OK (dont `qrcode.js` et `scanner.js` vides) | EXÉCUTÉ |
| T-00C | Présence config sensible | Dépôt local | Vérifier `config/db.php` | Absent du dépôt | `config/db.php` absent ; `config/db.example.php` présent ; `.gitignore` ignore `config/db.php` | EXÉCUTÉ |

## Tests fonctionnels manuels (à exécuter)

### Authentification / comptes

| ID | Scénario | Préconditions | Actions | Résultat attendu | Résultat observé | Statut |
|---|---|---|---|---|---|---|
| T-01 | Inscription DUT1 valide | Base initialisée, `config/db.php` configuré | Ouvrir `inscription/dut1.php`, saisir données valides + photo JPG/PNG/WebP < 2 Mo, valider | Compte créé, redirection vers connexion DUT1, message succès, ligne en table `filleul` avec mot de passe haché | Non exécuté (pas de DB configurée) | BLOQUÉ |
| T-02 | Inscription DUT1 sans photo | Idem | Soumettre sans photo | Refus côté client et serveur (`PHOTO_OBLIGATOIRE`) | Non exécuté | BLOQUÉ |
| T-03 | Doublon nom utilisateur inter-rôles | Compte `parrain` existant avec nom X | Inscrire DUT1 avec même nom utilisateur (casse différente) | Refus "déjà utilisé" | Vérifié par code (`nom_utilisateur_disponible()` interroge les 3 tables) ; runtime non exécuté | NON EXÉCUTÉ |
| T-04 | Connexion DUT1 valide/invalide | Compte DUT1 actif | Tester bon mot de passe, mauvais mot de passe, compte suspendu | Bon : session ouverte + accueil DUT1 ; mauvais/suspendu : message neutre | Non exécuté | BLOQUÉ |
| T-05 | Rate limit connexion | Accès page connexion | Entrer 5 mauvais mots de passe puis retenter | Blocage temporaire affiché | Vérifié par code (session) ; contournement par reset cookie à tester | NON EXÉCUTÉ |
| T-06 | Protection de rôle | Session DUT1 active | Ouvrir `parrain/accueil.php`, `admin/index.php`, API `dut1/signatures_api.php` en session parrain etc. | Redirection vers accueil du rôle ou 401 JSON pour API | Vérifié par code (`exiger_role()`, `exiger_dut1_api()`) ; runtime non exécuté | NON EXÉCUTÉ |
| T-07 | Déconnexion | Session active | Cliquer Déconnexion | Session vidée, redirection connexion du rôle, message info | Vérifié par code | NON EXÉCUTÉ |

### Signature (cœur métier)

| ID | Scénario | Préconditions | Actions | Résultat attendu | Résultat observé | Statut |
|---|---|---|---|---|---|---|
| T-10 | Signature via box (succès) | DUT1 connecté, parrain actif existant | DUT1 ouvre `dut1/signer.php`, parrain saisit ses identifiants valides | Insertion signature, flash succès, compteur DUT1 +1 | Non exécuté | BLOQUÉ |
| T-11 | Doublon box | Signature déjà existante pour même couple | Refaire la signature | Refus "Tu as déjà signé..." ; aucun doublon en base | Vérifié par code (PK composite + 1062) ; runtime non exécuté | NON EXÉCUTÉ |
| T-12 | Signature via QR (succès) | Parrain connecté, QR DUT1 affiché | Scanner QR / ouvrir `parrain/valider.php?dut1=<id>`, confirmer POST | Signature enregistrée, redirection accueil parrain, flash succès | Non exécuté | BLOQUÉ |
| T-13 | QR invalide / DUT1 inexistant | Parrain connecté | Ouvrir `parrain/valider.php?dut1=999999` | 404 + message "QR code invalide" | Vérifié par code | NON EXÉCUTÉ |
| T-14 | Auto-signature impossible | Même personne non prévue par rôle | Tenter de signer pour soi-même | Impossible car rôles séparés (parrain table ≠ filleul table) et flux impose rôle parrain | Vérifié par design/code ; pas de test runtime | NON EXÉCUTÉ |
| T-15 | Signature sur compte suspendu | Parrain ou DUT1 suspendu | Tenter signature box/QR | Refus avec message de suspension | Vérifié par code (`enregistrer_signature()` contrôle statuts) | NON EXÉCUTÉ |
| T-16 | Concurrence double clic | Deux POST quasi simultanés | Double-cliquer "Confirmer ma signature" / "Signer" | Une seule signature en DB ; deuxième reçoit doublon | Non exécuté | NON EXÉCUTÉ |
| T-17 | Scan QR caméra native | Smartphone réel, BASE_URL production HTTPS | Scanner le QR affiché avec caméra native | Ouvre URL publique valide vers `valider.php?dut1=...` | **Risque identifié** : QR encode URL relative (`/signature2027/...`) selon config actuelle | NON EXÉCUTÉ |

### Consultation / classement / exports

| ID | Scénario | Préconditions | Actions | Résultat attendu | Résultat observé | Statut |
|---|---|---|---|---|---|---|
| T-20 | Liste signatures DUT1 | DUT1 avec signatures | Ouvrir `dut1/signatures.php` | Nom, date, WhatsApp, rang, total, pagination/rafraîchissement | Vérifié par code/JS ; runtime non exécuté | NON EXÉCUTÉ |
| T-21 | API signatures DUT1 | Session DUT1 | GET `dut1/signatures_api.php` | JSON 200 avec nombre/rang/signataires ; 401 si non connecté ; 405 si POST | Vérifié par code | NON EXÉCUTÉ |
| T-22 | Classement égalités | Plusieurs DUT1 même nb signatures | Ouvrir `dut1/classement.php` / `admin/classement.php` | Même rang pour ex aequo, saut de rang suivant (dense rank par position) | Vérifié par code (`classement_filleuls()`) | NON EXÉCUTÉ |
| T-23 | Export DUT1 CSV | DUT1 connecté avec signatures | Ouvrir `dut1/telecharger.php` | CSV téléchargé, colonnes correctes, BOM UTF-8, valeurs formule neutralisées | Vérifié par code | NON EXÉCUTÉ |
| T-24 | Export parrain CSV | Parrain connecté | Ouvrir `parrain/telecharger.php` | CSV des DUT1 signés | Vérifié par code | NON EXÉCUTÉ |
| T-25 | Contrôle d'accès export | DUT1 connecté | Tenter `parrain/telecharger.php` et `admin/telechargements.php?fichier=dut1` | Accès refusé/redirigé | Vérifié par code (`exiger_role`) | NON EXÉCUTÉ |
| T-26 | Cohérence compteur/rang/liste | Données connues | Comparer accueil, signatures, classement, export | Même nombre et rang | **Incohérence potentielle** : accueil utilise "sur total parrains actifs", pas "objectif 120" | NON EXÉCUTÉ |

### Administration

| ID | Scénario | Préconditions | Actions | Résultat attendu | Résultat observé | Statut |
|---|---|---|---|---|---|---|
| T-30 | Connexion admin | Admin seedé en base | Se connecter via `admin/connexion.php` | Accès tableau de bord | Non exécuté | BLOQUÉ |
| T-31 | CRUD utilisateur | Admin connecté | Créer/modifier/suspendre/supprimer DUT1 et parrain | Opérations persistées, messages flash, contrôles CSRF | Vérifié par code ; runtime non exécuté | NON EXÉCUTÉ |
| T-32 | Reset mot de passe utilisateur | Admin connecté | Utiliser `admin/mot_de_passe.php` pour un utilisateur | Hash mis à jour, utilisateur peut se reconnecter | Vérifié par code | NON EXÉCUTÉ |
| T-33 | Ajout/retrait signature admin | Admin connecté | Ajouter puis retirer une signature | Compteurs mis à jour ; ajout refuse doublon | Vérifié par code (`enregistrer_signature()`, DELETE) | NON EXÉCUTÉ |
| T-34 | Export admin CSV | Admin connecté | Télécharger dut1/signataires/signatures/classement | Fichier CSV correct, colonnes attendues | Vérifié par code | NON EXÉCUTÉ |
| T-35 | Doublon nom utilisateur admin (race) | Admin connecté | Soumettre création/modif avec nom pris en concurrence | Message erreur propre | **Risque identifié** : 1062 non intercepté en admin | NON EXÉCUTÉ |

### Sécurité manuelle

| ID | Scénario | Préconditions | Actions | Résultat attendu | Résultat observé | Statut |
|---|---|---|---|---|---|---|
| T-40 | CSRF POST | Session active | Soumettre formulaire sans `csrf` ou token invalide | 400 "Formulaire expiré" | Vérifié par code (`verifier_csrf()`) | NON EXÉCUTÉ |
| T-41 | XSS nom/prénom/chambre | Admin ou inscription | Injecter `<script>alert(1)</script>` dans champs texte | Affiché échappé, pas d'exécution | Vérifié par code (`e()`), pas de test navigateur | NON EXÉCUTÉ |
| T-42 | Upload fichier non image | Formulaire photo | Envoyer PHP renommé `.jpg`, gros fichier, MIME invalide | Refus | MIME réel contrôlé ; pas de test polyglotte/runtime | NON EXÉCUTÉ |
| T-43 | Accès direct fichier upload | Fichier uploadé | Demander `/uploads/photos/<fichier>` | Accessible en image ; aucun script exécutable | **À vérifier selon serveur** ; pas de règle d'interdiction fournie | NON EXÉCUTÉ |
| T-44 | Session fixation | Avant/après login | Comparer ID session | ID changé après login | Vérifié par code (`session_regenerate_id(true)`) | NON EXÉCUTÉ |
| T-45 | Forçage ID inter-utilisateur | DUT1 A connecté | Appeler `parrain/signatures.php?dut1=<id autre>` sous parrain | Affiche seulement si ce parrain a signé ce DUT1 ; sinon 404 | Vérifié par code (requête filtrée par parrain) | NON EXÉCUTÉ |
| T-46 | Brute force sans cookie | Formulaire connexion | Répéter essais en réinitialisant cookies | Limite contournée (risque) | Vérifié par conception session-only | NON EXÉCUTÉ |

## Scénarios prioritaires avant production

1. Exécuter T-01 à T-07 sur base de test fraîche.
2. Exécuter T-10 à T-17 avec deux téléphones réels (box + QR caméra native).
3. Exécuter T-20 à T-26 pour valider cohérence des compteurs.
4. Exécuter T-40 à T-46 avec proxy/interception.
5. Exécuter un test de déploiement HTTPS réel (BASE_URL public absolu, cookies secure, redirection HTTP->HTTPS).
