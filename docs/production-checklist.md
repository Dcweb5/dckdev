# DCKDEV — checklist de mise en production cPanel & lancement marketing

Mise à jour : 20 décembre 2026.

## 0. Déploiement effectué le 20 décembre 2026

- Site en production : `https://dckdev.com`.
- Document root réel : `/home/c2792933c/public_html/dckdev.com` (domaine addon), pas la racine `public_html`.
- Sauvegarde pré-déploiement : `/home/c2792933c/backups/dckdev-pre-deploy-20261220-212613.tar.gz`.
- `.htaccess` DCKDEV : `PassengerEnabled Off`, protection de `private/`, blocage des anciens scripts et archives.
- Cron actifs : relances IA H:05, purge quotidienne 03:15, rapport Telegram 08:30 (heure serveur).
- Webhook Telegram : `https://dckdev.com/api/telegram-webhook.php`.
- L’espace d’administration répond sur `https://dckdev.com/admin/login.php` (le mot de passe admin temporaire doit être changé).

## 1. Bloquants avant d’ouvrir le site

### Secrets et fichiers à ne jamais publier

- `code.txt` a été supprimé et ses API ont été placées dans `private/config.php` (protégé par `private/.htaccess`). Ne jamais téléverser `code.txt` ni exposer `private/config.php`. Si les secrets ont circulé ailleurs, **révoquer et régénérer** la clé DeepSeek, le mot de passe de `bonjour@dckdev.com` et le token du bot Telegram, puis mettre à jour `config.php`.
- Exclure du déploiement : `.verify/`, `docs/`, `tests/`, `code.txt`, `gemini-code-*.html`, `video_*.mp4`, `logo/work/`, `logo/presentation/`, `logo/concepts/`, `README-DEPLOYMENT.md`.
- À téléverser pour le logo : `logo/dckdev-symbol.svg` (utilisé comme masque du wordmark) et les fichiers déjà copiés à la racine (`favicon.*`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `maskable-512.png`, `site.webmanifest`).

### Configuration PHP

`private/config.php` a été créé à partir de `code.txt` : il contient la clé DeepSeek, les paramètres SMTP/IMAP, le bot Telegram, le hash du mot de passe admin et un mot de passe administrateur temporaire (à changer). `private/config.example.php` a été complété avec la même structure.

- Idéalement, placer ce fichier hors de `public_html` et pointer `DCKDEV_CONFIG_PATH` vers lui.
- Vérifier que `private/.htaccess` est en place et que `/private/config.php`, `/private/data/*.sqlite` renvoient bien une erreur HTTP.
- Donner au compte PHP les droits d’écriture sur `private/data/` (dossier créé automatiquement au premier appel du chatbot).
- Tester le chat en ligne. Le fichier `private/cacert.pem` est configuré via `curl_cainfo` dans `config.php` pour que PHP cURL valide le certificat DeepSeek ; le chatbot a répondu correctement au test local.

### Coordonnées publiques

Dans `site-config.js` :

- e-mail : `bonjour@dckdev.com` (déjà mis à jour) ;
- `whatsappNumber` : `15053175363` (format international sans `+`) ;
- `telegramUsername` : `dckdev_bot` (déduit du bot Telegram fourni dans `code.txt` via l’API Telegram). Le bot Chris est relié au chat administrateur configuré et refuse les autres chats ; vérifier qu’il reçoit bien les rapports et les directives.

Les pages légales et la page Références renvoient vers les liens de l’accueil ; mettre aussi à jour les mentions d’éditeur (adresse, hébergeur, autorité de contrôle) si nécessaire, et faire relire les documents par un professionnel du droit.

### cPanel / serveur

- PHP 8.1+ avec `curl`, `PDO` et `pdo_sqlite`.
- HTTPS actif (AutoSSL), redirection HTTP → HTTPS et choix `www` / apex, cohérents avec le domaine `https://dckdev.com`.
- Tâches cron : `php /home/COMPTE/public_html/api/purge-expired.php` (quotidienne), `php /home/COMPTE/public_html/api/follow-up.php` (horaire ou quotidienne) pour les relances IA automatiques et `php /home/COMPTE/public_html/api/telegram-report.php` (quotidienne) pour le rapport Telegram.
- Bot Telegram : après déploiement, lancer `php api/telegram-setup.php --webhook` pour le nom, le logo, les commandes et le webhook sécurisé. En local, `php api/telegram-poll.php` prend le relais sans webhook public.
- Vérifier que l’API chat, l’admin et la purge fonctionnent en ligne, et consulter les logs d’erreur PHP.
- Test de sécurité : `/admin/` protégé par mot de passe, `/api/chat.php` en POST uniquement, en-têtes HTTP, sauvegarde du fichier SQLite.
- Bonne pratique : sauvegardes automatiques de `private/data/dckdev.sqlite` et de `private/config.php` (hors public).
- Le site n’envoie aucun e-mail actuellement. Pour des notifications ou séquences e-mail, prévoir un service SMTP (les paramètres de `code.txt` ne sont pas branchés dans le code).
- Ajouter SPF, DKIM et DMARC sur `dckdev.com` avant toute campagne e-mail.

## 2. Avant la campagne marketing

### Mesure et consentement

- Ajouter un outil de mesure (GA4, Matomo ou Plausible) et définir les conversions : message chatbot envoyé, clic WhatsApp/e-mail/Telegram, ouverture d’un modèle, clic « Parlons projet ».
- Mettre à jour la politique cookies et le pop-up : aujourd’hui une seule catégorie optionnelle existe (Google Fonts). Tout traceur d’audience/publicité doit avoir sa catégorie et son consentement avant chargement.
- Installer Search Console + Bing Webmaster Tools et soumettre `sitemap.xml` (ajouté le 14/12/2026). Ajouter balises canonical et Open Graph/Twitter quand l’URL de production définitive sera figée.
- Ajouter, si utile, une fiche Google Business Profile, un numéro WhatsApp Business et un e-mail professionnel opérationnel.

### Offre et preuve

- La page Références présente des **modèles de démonstration** (Le Comptoir, KAWA en scroll 3D, Jarvis, LogiTrack), pas des réalisations clients. Le mentionner dans les supports marketing pour rester exact.
- Produire de vraies preuves : captures de projets livrés, témoignages, chiffres vérifiés, études de cas. Ne pas présenter les modèles comme des clients.
- Fixer l’offre : prix ou fourchettes, périmètre des formules, délais, modalités de paiement, processus de démarrage, garanties.
- Prévoir une landing page par intention de campagne, un moyen de rendez-vous (Calendly ou WhatsApp) et un suivi des demandes (CRM ou tableur + relances).

### Acquisition

- Définir l’audience, le budget, les canaux (Google Ads, Meta, LinkedIn, TikTok), les mots-clés et les exclusions.
- Créer les créatifs et vidéos à partir des modèles et de la marque, avec des UTM cohérents.
- Préparer une séquence e-mail de suivi et une réponse WhatsApp rapide.
- Mesurer avant de dépenser : taggage, consentement, test de soumission de lead de bout en bout.

## 3. Fichiers ajoutés pour ce lot

- `onboarding.html` — formulaire de devis / rendez-vous en 4 étapes.
- `admin/` — tableau de bord, conversations, prospects, rendez-vous, relances IA.
- `api/lead.php`, `api/crm.php`, `api/mailer.php`, `api/follow-up-service.php`, `api/follow-up.php` — stockage des prospects, SMTP et relances personnalisées.
- `api/telegram-service.php`, `api/telegram-webhook.php`, `api/telegram-setup.php`, `api/telegram-poll.php`, `api/telegram-report.php`, `admin/telegram.php` — bot Telegram Chris : rapports, directives, relances et webhook.
- `private/telegram-profile.jpg` — logo envoyé au bot via `setMyProfilePhoto`.
- `references.html` — galerie des 4 modèles et visionneuse plein écran.
- `references/le-comptoir.html` — application mobile de commande à table.
- `references/kawa.html` — expérience café en scroll 3D (frames dans `references/kawa-frames/`, polices dans `references/kawa-fonts.css`).
- `references/jarvis.html` — tableau de bord d’automatisation.
- `references/tableau_de_bord.html` — tableau de bord logistique LogiTrack.
- `references/vendor/`, `references/fonts/`, `references/images/`, `references/demo-fonts.css` — dépendances locales des modèles.
- `references/captures/*.webp` — aperçus des cartes.
- `sitemap.xml` — plan de site (domaine `dckdev.com` à confirmer).
- Icônes/favicon et `site.webmanifest` à la racine.
- `.htaccess` racine — bloque `code.txt`, les dossiers de travail (`ad/`, `docs/`, `tests/`, `.verify/`) et ajoute les en-têtes de sécurité de base.
- `ad/` — sources et rendus du spot publicitaire 33 s (16:9 et 9:16) ; ne pas téléverser en production.
