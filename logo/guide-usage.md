# dckdev — guide d'usage du logo

## Le principe

Un **d** et un **k** partagent **une seule hampe**. Le ventre du d à gauche, les deux bras du k à droite.
Deux lettres, un seul dessin : la marque dit le nom sans l'écrire.

Construction (grille de 4, unité = 4) : épaisseur de trait 48, ventre extérieur r=78 centré sur (100,164),
contre-poinçon r=30, hampe de x=156 à x=204, bras du k de part et d'autre de y=140.

## Les fichiers

| Fichier | Usage |
|---|---|
| `dckdev-symbol.svg` | symbole seul (en-tête, réseaux, vidéo) |
| `dckdev-symbol-square.svg` | symbole sur canvas carré (avatar, partage) |
| `dckdev-wordmark.svg` | le nom seul, en courbes (pied de page, signatures) |
| `dckdev-lockup-horizontal.svg` | symbole + nom, version principale |
| `dckdev-lockup-vertical.svg` | symbole au-dessus du nom (formats carrés) |
| `dckdev-favicon.svg` | version simplifiée pour les très petites tailles |
| `variants/` | noir, blanc, negatif, lime, carré, icône — SVG + PNG 512/1024 |
| `web/` | favicon.ico, PNG 16/32/48/180/192/512, maskable, manifeste, extrait `<head>` |
| `presentation/dckdev-presentation.html` | planche de présentation (5 planches, à ouvrir au navigateur) |

Les lettres du mot-symbole sont des **courbes** (aucun texte vivant) : elles s'ouvrent partout, sans la police.

## Couleurs

| Rôle | Valeur | Usage |
|---|---|---|
| Encre | `#161616` | marque sur fond clair, texte |
| Lime | `#c9ff3b` | accent, tuile d'icône, appels à l'action |
| Papier | `#f7f7f4` | fonds clairs |
| Noir profond | `#0a0a0a` | fonds sombres (site, vidéo) |

Une seule couleur suffit toujours : la marque fonctionne en encre, en blanc, en lime, ou en négatif.

## Taille minimale

- Symbole complet (d + k) : **24 px** / **8 mm** de haut.
- En dessous, utiliser la **version simplifiée** (`dckdev-favicon.svg`) : le k disparaît, le ventre du d s'élargit.
- Bloc-marque horizontal : **120 px** de large en écran, **30 mm** en impression.

## Zone de respiration

Laisser autour de la marque un espace vide au moins égal à **la moitié de l'épaisseur de la hampe**
(soit 24 unités de la grille). Aucun texte, filet ou bord d'image ne doit entrer dans cette zone.

## À éviter

- Étirer, incliner ou déformer la marque ; modifier le rapport entre le ventre et le k.
- Changer l'épaisseur d'un seul élément : la hampe, le ventre et les bras font 48.
- Poser la marque sur une photo chargée sans halo ni aplat intermédiaire.
- Recomposer le monogramme depuis une police : seul le fichier fait foi.
- Utiliser le vert lime sur un fond clair pour du petit texte (contraste insuffisant sur papier).

## Typographie

**Manrope ExtraBold**, interlettrage −8/1000 em pour le mot-symbole. Manrope est sous licence SIL Open Font
License : l'usage dans un logo est autorisé, et les courbes sont déjà tracées dans les fichiers livrés.
Texte courant : **DM Sans** (site) en Regular/Medium.

## Mise en œuvre sur le site

L'extrait à coller dans le `<head>` est dans `web/head-snippet.html`. Le manifeste `web/site.webmanifest`
décrit le nom, les icônes et la couleur de thème.

Le site généré (`node src/build.mjs`) reprend automatiquement :

| Élément du site | Source |
|---|---|
| Marque de l'en-tête et du pied de page (SVG en ligne, `fill="currentColor"`) | `assets/logo.svg` |
| `dist/favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, `icon-192/512.png`, `maskable-512.png`, `site.webmanifest` | copiés depuis `logo/web/` |

Le nom s'écrit **dckdev** (une seule unité, en minuscules) dans tous les textes, titres de page et balises.
Domaine de référence : `https://dckdev.com` (`SITE_URL` du générateur).

## Limites

Je ne peux pas garantir la disponibilité de la marque : **faites une recherche d'antériorité** (bases de
marques INPI/EUIPO, recherche d'images inversée) avant de déposer. Le nom de domaine `dckdev` reste à réserver.
