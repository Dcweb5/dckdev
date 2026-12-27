# DCKDEV — site vitrine

Site vitrine de l'agence digitale DCKDEV : sites web et e-commerce, applications web et mobiles, chatbots IA, automatisations et CRM.

## Contenu principal

- `index.html`, `styles.css`, `app.js`, `mascot.js` : page vitrine, navigation et mascotte animée.
- `api/` et `admin/` : chatbot, formulaire de devis, CRM et administration.
- `mascotte/`, `logo/`, `references/` : assets de la mascotte, identité visuelle et sites de référence.
- `tests/` et `docs/` : tests automatisés et documentation du projet.

## Développement local

```sh
php -S 127.0.0.1:8777 -t .
```

Ouvrir ensuite `http://127.0.0.1:8777/`.

Les tests du site peuvent être lancés avec :

```sh
node tests/site.test.mjs
```

## Configuration privée

Copier `private/config.example.php` vers `private/config.php`, puis renseigner les clés et les accès côté serveur. Les fichiers `private/config.php` et `private/data/` ne sont pas versionnés.

Le déploiement sur cPanel est décrit dans [README-DEPLOYMENT.md](README-DEPLOYMENT.md).
