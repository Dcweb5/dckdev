# Déploiement DCKDEV sur cPanel

## État du déploiement — 20 décembre 2026

- Résumé de conversation et état du projet : `docs/resume-conversation.md`.
- Site en ligne : `https://dckdev.com`
- `dckdev.com` est un **domaine addon** : son document root réel est `/home/c2792933c/public_html/dckdev.com`, et non la racine `/home/c2792933c/public_html` (qui appartient à `katuiscia.com`).
- Sauvegarde créée avant déploiement : `/home/c2792933c/backups/dckdev-pre-deploy-20261220-212613.tar.gz`.
- Ancienne application Laravel/Passenger neutralisée dans le document root DCKDEV via `.htaccess` (`PassengerEnabled Off`), anciens scripts de maintenance et archives bloqués.
- Tâches cron ajoutées : relances IA toutes les heures à H:05, purge quotidienne à 03:15, rapport Telegram quotidien à 08:30 (heure du serveur).
- Webhook Telegram actif sur `https://dckdev.com/api/telegram-webhook.php` ; le mode polling local ne doit pas être relancé tant que le webhook est en place.

## 1. Prérequis cPanel

- PHP 8.1 ou plus récent.
- Extensions PHP `curl`, `PDO` et `pdo_sqlite` activées.
- Apache avec `mod_rewrite`/`.htaccess` actif pour protéger le dossier privé.
- Une clé API DeepSeek créée depuis le compte DeepSeek de l’agence.

Vérifie les extensions dans cPanel → **Select PHP Version → Extensions**. La vitrine se charge même si le chatbot n’est pas encore configuré ; dans ce cas, il affiche un état de configuration et les liens de contact.

## 2. Fichiers publics et privés

1. Téléverse `index.html`, `references.html`, `onboarding.html`, le dossier `references/` (modèles, captures, frames, polices et vendor locaux), les pages légales (`politique-de-confidentialite.html`, `conditions-generales.html`, `conditions-utilisation-applications.html`, `confidentialite-applications.html`, `politique-cookies.html`), `styles.css`, `site-config.js`, `app.js`, `mascot.js`, `cookie-consent.js`, `shared.js`, `chat-widget.js`, `mascotte/mascot-idle.mp4`, `mascotte/mascot-hover.mp4`, `mascotte/mascot-click.mp4`, `mascotte/mascot-poster.webp`, `mascotte/eyes.json`, `personnage.png`, `sitemap.xml`, `robots.txt`, `.htaccess`, le dossier `logo/` (au minimum `dckdev-symbol.svg` pour le wordmark), les favicons/manifeste à la racine (`favicon.*`, `apple-touch-icon.png`, `icon-192.png`, `icon-512.png`, `maskable-512.png`, `site.webmanifest`), `api/` et `admin/` dans `public_html`. Ne téléverse jamais `code.txt`, `.verify/`, `docs/`, `tests/`, `scripts/`, `ad/` (sources et rendus du spot publicitaire), `video_*.mp4`, `gemini-code-*.html`, les sources originales du dossier `mascotte/` (`Blue_bunny_monster_animation_seq*.mp4`, `Animate_furry_bunny_monster_hover_*.mp4`, `Character_eye_tracking_animation_*.mp4`, `Mascotte bleue bondissante aux oreilles de lapin.png`, `apercu-mascotte-dckdev.html`) ni `references/Coffee scroll 3D.zip` (archive source déjà intégrée).
2. Crée un dossier `private` protégé par `.htaccess`. Idéalement, place-le en dehors de `public_html` et configure `DCKDEV_CONFIG_PATH` dans l’environnement PHP-FPM/cPanel. Si cPanel ne permet pas cette variable, conserve `public_html/private/` : le `.htaccess` fourni bloque l’accès HTTP.
3. `private/config.php` a été créé localement à partir de `code.txt` (DeepSeek, SMTP/IMAP, Telegram, hash admin). Ne le commite pas tel quel : régénère les secrets exposés, puis téléverse-le uniquement dans le dossier `private` protégé. `private/config.example.php` donne la structure complète.
4. Dans `config.php`, vérifie `deepseek_api_key`, `deepseek_api_url` (`https://api.deepseek.com/chat/completions`), `deepseek_model` (`deepseek-chat`) et `curl_cainfo` (bundle `private/cacert.pem` fourni). Le mot de passe administrateur temporaire est à remplacer après la première connexion.
5. Le chemin SQLite par défaut est `private/data/dckdev.sqlite`. Le PHP crée le dossier et la base lors du premier accès. Assure-toi que le compte PHP peut écrire dans `private/`.

La clé et le chemin de base de données ne sont jamais renvoyés au navigateur. Les conversations sont envoyées à DeepSeek et conservées jusqu’à 90 jours ; le widget affiche cet avis avant l’échange.

Le endpoint applique aussi une limite légère de 12 messages par minute et par session de navigateur, sans enregistrer d’adresse IP.

## 3. Mot de passe administrateur

Génère un hash dans le terminal cPanel, sans mettre le mot de passe dans le code :

```sh
read -s -p 'Mot de passe admin : ' DCKDEV_ADMIN_PASSWORD; echo
export DCKDEV_ADMIN_PASSWORD
php -r '$p=getenv("DCKDEV_ADMIN_PASSWORD"); if (!$p) {fwrite(STDERR,"DCKDEV_ADMIN_PASSWORD manquant\n"); exit(1);} echo password_hash($p, PASSWORD_DEFAULT), PHP_EOL;'
unset DCKDEV_ADMIN_PASSWORD
```

Copie le hash imprimé dans `admin_password_hash` de `private/config.php`, puis supprime le hash du presse-papiers ou de l’historique utilisé pour le transfert. L’espace d’administration se trouve à `/admin/`.

## 4. Purge des conversations expirées

Le endpoint de chat supprime aussi les conversations expirées lors de ses appels. Pour la purge régulière même en l’absence de nouveaux visiteurs, ajoute une tâche quotidienne dans **cPanel → Cron Jobs** :

```sh
php /home/COMPTE/public_html/api/purge-expired.php
```

Remplace `COMPTE` par le nom du compte cPanel. Le script refuse toute exécution HTTP et peut uniquement être lancé en ligne de commande.

Pour les relances automatiques des prospects ayant laissé un e-mail sans réserver de rendez-vous, ajoute aussi une tâche (toutes les heures ou quotidienne) :

```sh
php /home/COMPTE/public_html/api/follow-up.php
```

Le script génère un e-mail personnalisé via DeepSeek et l’envoie par SMTP. Il traite au maximum deux relances automatiques par prospect ; les relances après absence sont déclenchées depuis l’administration.

Pour le rapport quotidien Telegram, ajoute aussi :

```sh
php /home/COMPTE/public_html/api/telegram-report.php
```

## 5. Bot Telegram Chris

Le bot `@dckdev_bot` utilise le token et le chat administrateur de `private/config.php` (`telegram.token`, `telegram.chat`, `telegram.webhook_secret`). Il accepte uniquement le ou les chats configurés. Ne communique jamais le token.

Après déploiement, configure le nom, la description, les commandes et le logo, puis active le webhook HTTPS :

```sh
php api/telegram-setup.php --webhook
```

La commande utilise `site_url` et envoie aussi le secret webhook. Le endpoint est `api/telegram-webhook.php` ; il refuse les requêtes sans en-tête secret. Pour mettre à jour uniquement le nom, les commandes et le logo sans webhook :

```sh
php api/telegram-setup.php
```

En local, pour connecter le bot sans webhook public pendant le développement, lance `php api/telegram-poll.php`. Ce mode supprime le webhook Telegram et consomme les messages entrants ; ne le laisse pas tourner en même temps que le webhook de production.

Le propriétaire peut écrire directement au bot :

- `/rapport` : rapport commercial ;
- `/prospects [recherche]` : prospects et statuts ;
- `/rdv` : prochains rendez-vous ;
- `/relances` : relances et absences à traiter ;
- `/relance` ou `/relance <nom>` : envoie les relances IA ou relance un prospect ;
- `/directive <texte>` : ajoute une directive permanente ;
- `/directives` et `/effacer_directives` : gestion des directives ;
- `/aide` : liste complète.

Les directives sont stockées dans la table SQLite `agent_directives`, injectées dans le prompt du chat public et dans la génération des relances IA. Le logo du bot est envoyé avec `setMyProfilePhoto` depuis `private/telegram-profile.jpg`.

## 6. Coordonnées publiques

Dans `site-config.js`, vérifie les trois valeurs de `DCKDEV_CONTACTS` : `whatsappNumber` au format international sans `+` ni espaces (positionné sur `15053175363`), `email` (déjà positionné sur `bonjour@dckdev.com`), et `telegramUsername` sans `@` (positionné sur `dckdev_bot`). Ce sont des coordonnées publiques utilisées par les liens de contact ; ne mets pas de secret dans cet objet.

`code.txt` a été supprimé ; les secrets sont désormais uniquement dans `private/config.php`. Si les clés ont été partagées ailleurs, régénère-les. Voir `docs/production-checklist.md` pour la liste complète des points bloquants avant mise en ligne.

## 7. Vérifications après mise en ligne

- Ouvre la vitrine et vérifie ses six sections en ordinateur et mobile.
- Vérifie que l’icône de chat apparaît sur l’accueil, les pages légales, Références et Devis.
- Ouvre chaque page légale et vérifie que le pop-up cookies s’affiche à la première visite, que « Tout accepter » charge Google Fonts et que « Tout refuser » utilise les polices système. Le bouton « Gérer les cookies » du pied de page doit rouvrir les préférences.
- Ouvre le chatbot : l’agent Chris doit poser une seule question à la fois, retenir les informations déjà données et garder des réponses courtes.
- Teste le formulaire `/onboarding.html` avec un rendez-vous puis sans rendez-vous, et confirme que les prospects et rendez-vous apparaissent dans `admin/leads.php` et `admin/appointments.php`.
- Dans l’administration, vérifie le tableau de bord, la fiche prospect, la gestion des rendez-vous (statut, lien Meet), la relance IA et l’envoi de confirmation.
- Envoie un échange de test et confirme qu’il apparaît dans `/admin/conversations.php`.
- Ouvre `/admin/telegram.php`, vérifie le bot, les commandes et les directives actives.
- Depuis Telegram, envoie `/rapport`, `/directive Test de directive`, puis `/directives`.
- Vérifie l’export CSV, puis teste la suppression depuis l’interface.
- Vérifie que `/private/config.php` et le fichier `.sqlite` ne sont pas accessibles par HTTP.
- Utilise une conversation de test non sensible ; elle sera supprimée après 90 jours ou par le bouton de suppression admin.

## Tests locaux

Depuis la racine du projet :

```sh
node --test tests/site.test.mjs
php tests/chat-store-test.php
php tests/chat-api-test.php
php tests/admin-test.php
php tests/rate-limit-test.php
php tests/crm-test.php
php tests/telegram-test.php
php -S 127.0.0.1:8000 -t .
```

Sans `private/config.php`, le front-end reste utilisable et l’API renvoie un message JSON de configuration manquante plutôt que d’exposer une erreur serveur.
