# DCKDEV — résumé de conversation et état du projet

_Mise à jour : 23 décembre 2026. Document de reprise : ne contient aucun secret (pas de token, pas de mot de passe)._

## 1. Vue d’ensemble

DCKDEV est une agence digitale et IA. Le projet est une vitrine statique (HTML/CSS/JS) avec un backend PHP 8.1+, SQLite, DeepSeek, SMTP/IMAP, un espace admin, un chatbot commercial, un formulaire de devis/rendez-vous, un bot Telegram et un spot publicitaire motion design.

Le site est en production sur **https://dckdev.com** (hébergement LWS / cPanel, compte `c2792933c`).

- `dckdev.com` est un **domaine addon** : son document root réel est `/home/c2792933c/public_html/dckdev.com`.
- La racine `/home/c2792933c/public_html` appartient à **katuiscia.com** (restauré après une erreur de cible lors du déploiement).
- Administration : `https://dckdev.com/admin/login.php`.
- Le mot de passe admin temporaire doit être changé.
- Le fichier local d’identifiants cPanel a été supprimé ; le jeton API cPanel reste à révoquer dans **Sécurité → Gérer les jetons API** s’il est encore actif.
- `youbybeas.com` (autre domaine du compte) a été réparé le 26 décembre 2026 : sa racine `/` était interceptée par une ancienne application Passenger Node (`node: not found`), alors que `/index.php` fonctionnait. Ajout de `PassengerEnabled Off` et `DirectoryIndex index.php` dans `public_html/youbybeas.com/.htaccess` ; l’app Laravel est intacte et répond de nouveau. Les trois sites (`katuiscia.com`, `youbybeas.com`, `dckdev.com`) répondent 200.
- Images hero `youbybeas.com` (26/12/2026) : la vue `home.blade.php` référençait `images/products/sac 1.png` et `sac 2.jpg` avec des espaces, alors que les fichiers réels sont `sac-1.png` et `sac-2.jpg`. La vue a été corrigée ; sauvegarde dans `/home/c2792933c/backups/youbybeas-home.blade-20261226-0125.bak`. Les deux images répondent 200.

## 2. Identité et contenus

- Marque : `dckdev` (minuscules, logo courbes) ; couleurs : papier `#f4f3ef`, encre `#0b0f18`, cobalt `#244fca`, lime `#c9ff3b`.
- Typographies : Manrope (titres), DM Sans (textes), Georgia italique (accents éditoriaux).
- Slogan : **« Votre besoin, votre budget, nous réalisons. »**
- Accroche hero : « Vous avez un projet ? Votre site web, votre application, votre IA. »
- WhatsApp public : `15053175363` dans `site-config.js`.
- Telegram public : `@dckdev_bot`.
- Le chatbot s’appelle **Chris** (et non Jarvis). Le modèle **Jarvis** de la page Références reste un produit/démo distinct.
- Les modèles de la page Références sont des **démonstrations**, pas des réalisations clients.

## 3. Fonctionnalités livrées

### Site public

- Accueil, pages légales, Références, formulaire Devis.
- Page Références : 4 modèles interactifs (Le Comptoir, KAWA, Jarvis, LogiTrack) avec visionneuse plein écran, navigation, ouverture nouvel onglet.
- Cookies/consentement : pop-up, Google Fonts chargées après consentement, choix conservé 6 mois.
- Widget chat sur toutes les pages, injecté par `chat-widget.js` avec CTA « Devis & rendez-vous ».
- Thème clair/sombre, animations, portrait `personnage.png`, logo officiel et favicons.

### Chatbot Chris

- Agent commercial/marketing : qualifier, recommander, demander budget/contact, pousser vers rendez-vous ou devis.
- Réponses courtes : 2 phrases max, ~35 mots, une seule question par message, pas de Markdown.
- Contexte : 40 derniers messages + fiche prospect (nom, e-mail, téléphone, besoin, budget, délai, site, rendez-vous).
- Ne redemande pas une information déjà connue ; correction du bug « déjà répondu ».
- Mémoire structurée dans les tables `leads`, `appointments`, `follow_ups`.
- Directives permanentes stockées dans `agent_directives`, injectées dans le chat public et les e-mails de relance.
- Exemples de directives : « Mets en avant l’audit gratuit », « Ne propose plus de devis avant d’avoir demandé le budget ».
- API : `POST /api/chat.php` ; stockage SQLite ; purge à 90 jours.

### Formulaire Devis & rendez-vous

- `onboarding.html`, 4 étapes : projet/besoin, budget/délai, coordonnées, rendez-vous visio ou devis.
- Crée un prospect + éventuellement un rendez-vous dans SQLite via `POST /api/lead.php`.
- Champs : type de projet, besoin, budget, délai, site existant, nom, e-mail, téléphone, entreprise, créneau, type de rendez-vous, consentement.
- Anti-spam : honeypot + rate limit. Créneaux : 09:00, 10:00, 11:00, 14:00, 15:00, 16:00, 17:00 (Africa/Douala).
- Formulaire accessible via le menu « Devis », le hero et le chat.

### CRM / administration

- `admin/` : tableau de bord, conversations, prospects, rendez-vous, Telegram.
- Auth par session PHP `DCKDEV_ADMIN`, CSRF, login par mot de passe, export CSV, suppression de conversation.
- Prospects : recherche, filtres source/statut, fiche, statut, notes, historique des relances.
- Rendez-vous : filtres, statut, date/heure, lien Meet, notes, relances.
- Relances IA :
  - `no_booking` : automatique après 24 h, jusqu’à 2 relances, puis +7 jours.
  - `no_show` / `appointment_followup` : déclenchées par l’admin.
  - `appointment_confirm` : confirmation de rendez-vous avec lien Meet.
  - DeepSeek génère l’e-mail ; fallback déterministe si l’IA échoue ; envoi SMTP.
- CLI : `api/follow-up.php` ; rapport Telegram : `api/telegram-report.php` ; purge : `api/purge-expired.php`.

### Bot Telegram Chris

- Bot `@dckdev_bot`, nom « Chris — DCKDEV », logo envoyé via `setMyProfilePhoto`, commandes configurées.
- Chat admin autorisé uniquement (config `telegram.chat`), secret webhook.
- Commandes : `/rapport`, `/prospects`, `/rdv`, `/relances`, `/relance`, `/relance <nom|#id>`, `/relance absents`, `/directive`, `/directives`, `/effacer_directives`, `/aide`.
- Webhook de production actif : `https://dckdev.com/api/telegram-webhook.php`.
- Le mode polling local (`api/telegram-poll.php`) ne doit pas tourner en même temps que le webhook.
- Le bot a traité avec succès des directives de test en production ; elles ont été effacées.

### Spot publicitaire

- Spot motion design 33 s, 30 fps, H.264/AAC, voix off française, musique et sound design originaux.
- Livrables :
  - `ad/dckdev-spot-16x9.mp4` (1920×1080)
  - `ad/dckdev-spot-9x16.mp4` (1080×1920)
  - posters et sous-titres `ad/dckdev-spot.fr.srt`
  - storyboard `ad/storyboard.md`.
- Scènes : projet → systèmes (sites/apps/IA) → intelligence (Chris, SEO, automatisations) → promesse → rendez-vous 20 minutes → signature DCKDEV.
- Le dossier `ad/` est exclu de la production et bloqué par `.htaccess`.

## 4. Production cPanel

- Domaine : `https://dckdev.com`.
- Docroot : `/home/c2792933c/public_html/dckdev.com`.
- Sauvegarde pré-déploiement : `/home/c2792933c/backups/dckdev-pre-deploy-20261220-212613.tar.gz` (≈ 156 Mo).
- `.htaccess` DCKDEV :
  - `DirectoryIndex index.html index.php`
  - `PassengerEnabled Off` (ancienne application Laravel/Passenger)
  - blocage des anciens scripts de maintenance et archives root
  - blocage de `ad/`, `docs/`, `tests/`, `scripts/`, `.verify/`
  - protection de `private/` via son `.htaccess`
  - cache long pour les assets, compression.
- Fichiers privés dans le docroot : `private/config.php`, `private/cacert.pem`, `private/telegram-profile.jpg`, `private/data/dckdev.sqlite`.
- Cron ajoutés (heure serveur) :
  - `5 * * * *` : `api/follow-up.php`
  - `15 3 * * *` : `api/purge-expired.php`
  - `30 8 * * *` : `api/telegram-report.php`
  - binaire vérifié : `/usr/local/bin/php` (PHP 8.4.29, curl/pdo_sqlite/zip/openssl).
- Vérifications effectuées : accueil, index, Références, onboarding, pages légales, admin login, API, protection de `private/config.php`, webhook Telegram, chat DeepSeek, cron listés. Aucun prospect/directive de test laissé en production.
- `katuiscia.com` a été restauré depuis la sauvegarde et répond en 200 ; il n’a pas été modifié lors du correctif `youbybeas.com` du 26/12/2026.
- `youbybeas.com` : sauvegarde du `.htaccess` avant correctif dans `/home/c2792933c/backups/youbybeas-htaccess-20261226-0105.bak` ; correctif : `PassengerEnabled Off` + `DirectoryIndex index.php` en tête de `public_html/youbybeas.com/.htaccess`.

## 5. Architecture et fichiers clés

- `index.html`, `styles.css`, `app.js`, `shared.js`, `cookie-consent.js`, `site-config.js`, `chat-widget.js`
- `onboarding.html`, `references.html`, pages légales
- `api/` : `chat.php`, `chat-service.php`, `chat-store.php`, `lead.php`, `crm.php`, `mailer.php`, `follow-up-service.php`, `follow-up.php`, `purge-expired.php`, `telegram-service.php`, `telegram-webhook.php`, `telegram-setup.php`, `telegram-poll.php`, `telegram-report.php`
- `admin/` : `login.php`, `auth.php`, `layout.php`, `index.php`, `conversations.php`, `leads.php`, `appointments.php`, `telegram.php`, `relance.php`, `delete.php`, `export.php`
- `private/` (non versionné) : configuration et données
- `ad/` : sources et rendus du spot
- `scripts/cpanel-deploy.php` : outil de déploiement cPanel
- `tests/` : tests locaux
- `README-DEPLOYMENT.md`, `docs/production-checklist.md`

## 6. Points de vigilance

- Ne jamais exposer `private/config.php` ni les secrets (DeepSeek, SMTP/IMAP, Telegram, hash admin).
- Changer le mot de passe admin temporaire.
- Révoquer le jeton API cPanel utilisé pour le déploiement s’il est encore actif.
- Ne pas relancer le polling Telegram en production.
- Le document root de `dckdev.com` est le sous-dossier `public_html/dckdev.com`, pas `public_html`.
- Le `.htaccess` de DCKDEV contient `PassengerEnabled Off` ; ne pas le retirer sans savoir pourquoi (l’ancienne application Passenger reprendrait la main).
- Les relances automatiques nécessitent le cron `api/follow-up.php` et le SMTP configuré.
- Le formulaire et le CRM utilisent SQLite : sauvegarder `private/data/dckdev.sqlite`.
- En cas de cache LWS/Varnish qui renvoie d’anciennes 404 pour une URL nouvellement créée, tester avec `?cb=...` ; l’entrée expire ou se purge via cPanel (Fastest Cache).
- Le bot Telegram reste lié au chat admin configuré ; ne pas partager le token.

## 7. Compétence cPanel

Une compétence globale de déploiement cPanel via API a été créée dans :

`C:\Users\KEV Dev\.agents\skills\cpanel-api-deploy\`

Elle contient la méthode de préflight, sauvegarde, release, extraction, permissions, cron, pièges rencontrés (domaines addon, API UAPI/API2, Passenger, cache) et des scripts réutilisables. L’invoquer pour un autre projet : `cpanel-api-deploy`.

## 8. Tests locaux

```sh
node tests/site.test.mjs
php tests/chat-store-test.php
php tests/chat-api-test.php
php tests/admin-test.php
php tests/rate-limit-test.php
php tests/crm-test.php
php tests/telegram-test.php
```

Le serveur local peut être relancé avec `php -S 127.0.0.1:8765 -t .` depuis la racine.
