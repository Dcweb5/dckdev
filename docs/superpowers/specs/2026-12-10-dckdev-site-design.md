# Refonte du site DCKDEV — spécification de design

**Date :** 2026-12-10  
**Statut :** Design approuvé en conversation ; spécification soumise à relecture utilisateur.

## Objectif

Transformer la maquette HTML actuelle en vitrine premium, immersive et responsive pour DCKDEV, agence de création digitale et d’automatisation IA. Le site doit présenter les offres, convertir les visiteurs via WhatsApp/email/Telegram et proposer un vrai chatbot DeepSeek dont les échanges sont conservés et consultables.

## Contexte existant

- Projet autonome situé dans `E:\SAAS\dckdev`, sans dépôt Git ni configuration de build.
- Page actuelle : `gemini-code-1796928126705.html`, avec styles et scripts inline, Tailwind/GSAP via CDN, six sections, un chatbot simulé et trois vidéos.
- `personnage.png` est disponible en 1086×1448 RGBA, avec transparence.
- `video_1.mp4`, `video_2.mp4` et `video_3.mp4` sont des H.264 1280×720 sans canal alpha.
- Hébergement cible : PHP/cPanel.

## Direction visuelle et parcours

### Identité

- Nom affiché : **DCKDEV**.
- Direction éditoriale premium : crème `#f4f3ef`, bleu cobalt accordé au costume, et pour le thème sombre un charbon bleuté `#151a25` avec surfaces montantes `#1e2431` — pas de noir pur, qui rend les grandes surfaces d’encre plates.
- Dans le thème sombre, le cobalt se dédouble : `--cobalt` (texte, filets, tracés, version claire `#9db4ff`) et `--cobalt-fill` (aplats pleins `#2f52c4` avec texte blanc), pour que les boutons et cartes cobalt restent lisibles.
- Titres éditoriaux larges, hiérarchie claire, accents lumineux discrets, surfaces vitrées réservées à la navigation et au chatbot.
- Thème clair/sombre commutable, choix mémorisé dans le navigateur.
- Supprimer les chiffres ou promesses non étayés de la maquette actuelle, dont le « 99/100 » de performance.

### Sections

1. **Hero** : navigation en pilule, statut de disponibilité, promesse concise, personnage, CTA vers services et contact.
2. **Web & Mobile** : sites, e-commerce, applications web et mobiles, cartes de livrables.
3. **Constellation des expertises** : scène épinglée sur desktop, huit services orbitaux reliés par des courbes dessinées sur canvas ; rotation de la constellation liée au scroll.
4. **Acquisition & contenu** : tunnels de vente, chatbots/connexion IA, création de contenu et gestion des réseaux sociaux.
5. **Gestion d’entreprise IA** : automatisations, CRM, tableaux de bord et assistants internes, présentés avec des widgets holographiques légers.
6. **Offres & footer** : trois offres modulaires sans tarifs imposés, livrables et CTA vers une demande d’audit ; footer monumental avec contacts.

Le chatbot reste disponible comme widget flottant sur toutes les sections. Tous les CTA d’offre ouvrent le widget avec le sujet correspondant prérempli.

### Personnage et animation

- Utiliser `personnage.png` comme personnage en pied dans un canvas HTML fixe sur desktop ; ne pas générer d’avatar IA ni appeler de service de génération.
- Le personnage peut être déplacé, mis à l’échelle et légèrement incliné selon la section et le scroll. Sa zone de clic accessible avance vers la section suivante.
- Une image unique ne permet pas une marche, une rotation corporelle, une pose assise ou un eye-tracking réel ; ces effets ne seront pas simulés comme s’ils existaient.
- Aucun élément `<video>` ne sera utilisé. Le canvas décoratif ne bloque pas les interactions ; un contrôle accessible séparé porte l’action de progression.
- Sur mobile, le personnage est intégré dans le flux de chaque section nécessaire plutôt que fixé au viewport.
- Respecter `prefers-reduced-motion` : désactiver l’épinglage et les mouvements importants, garder les sections et le contenu accessibles.

## Architecture applicative

- `index.html` : point d’entrée de déploiement, tout en conservant la maquette Gemini originale comme référence.
- `styles.css` : thèmes, composants, responsive et états réduits.
- `app.js` : thème, animations GSAP/ScrollTrigger, canvas du personnage, navigation, constellation et widget.
- `personnage.png` : personnage fourni, conservé à la racine du site.
- `api/chat.php` : API de chat DeepSeek et persistance des tours de conversation.
- `admin/` : authentification et interface de consultation des conversations.
- `config.example.php` et documentation de déploiement : exemples sans secret et instructions de configuration cPanel.

Le site reste sans framework frontend afin de conserver une installation simple et légère sur cPanel.

### Chatbot et DeepSeek

- Le navigateur envoie uniquement le message et un identifiant opaque de conversation à `api/chat.php`.
- Le backend charge l’historique de SQLite, construit les messages de contexte DCKDEV, appelle l’API DeepSeek et renvoie la réponse.
- URL, modèle et clé API sont configurables côté serveur ; aucune clé ne figure dans le HTML/JS.
- Ne jamais accepter du navigateur des messages `system` arbitraires ; valider le JSON, borner la longueur et la quantité d’historique, appliquer un délai réseau et traiter proprement les erreurs/quotas.
- Limiter les appels à 12 messages par minute et par session de navigateur ; ne pas enregistrer d’adresse IP.
- Afficher un état d’attente, les réponses dans l’ordre, une erreur de service compréhensible et les liens de contact comme solution de repli.
- Échapper le texte utilisateur rendu dans l’interface ; ne pas injecter les messages utilisateur via `innerHTML`.
- La clé DeepSeek est fournie séparément lors du déploiement et reste dans une configuration privée.

### Persistance SQLite et espace admin

- Tables `conversations` et `messages`, avec identifiant opaque, rôle, contenu et dates de création.
- Sauvegarder les conversations complètes ; ne pas enregistrer l’adresse IP. Les coordonnées ne sont enregistrées que si l’utilisateur les fournit dans son message.
- Afficher avant le premier échange un avis indiquant que les messages sont transmis à DeepSeek et conservés jusqu’à 90 jours.
- Purger les conversations âgées de plus de 90 jours par tâche cron cPanel, avec purge défensive lors d’une requête si possible.
- Espace `/admin` protégé par mot de passe hashé, session sécurisée et actions protégées contre les requêtes intersites ; liste, recherche, détail, export CSV et suppression.
- Placer base et secrets hors du webroot si cPanel le permet. Sinon, bloquer strictement l’accès HTTP au répertoire de données/configuration.
- Prérequis hébergeur : PHP 8.1+ (à confirmer), cURL et PDO SQLite activés. Si SQLite ou DeepSeek n’est pas configuré, échouer sans exposer de secret ni casser la vitrine.

### Coordonnées

WhatsApp, email et Telegram sont des placeholders modifiables regroupés dans la configuration du site. Chaque lien ouvre le canal correspondant avec un message de demande d’audit prérempli lorsque le canal le permet. Aucun envoi SMTP n’est prévu dans cette phase.

## États et cas d’erreur

- Chargement de page : le contenu reste utilisable avant l’initialisation des animations.
- Canvas/animations indisponibles : afficher le PNG comme image de remplacement dans le flux.
- API ou DeepSeek indisponible : conserver le texte saisi si possible, afficher un message clair et proposer les contacts.
- Clé absente ou extension PHP manquante : état de configuration contrôlé ; aucune stack trace ni secret dans la réponse publique.
- SQLite indisponible : ne pas prétendre que le message a été sauvegardé ; signaler l’indisponibilité au chatbot et inviter à utiliser les contacts.
- Admin : refuser l’accès sans session valide, échapper les contenus affichés et confirmer les suppressions.

## Vérification et critères d’acceptation

1. Six sections dans l’ordre convenu, ancres/nav/CTA cohérents et affichage adapté desktop et mobile.
2. Thème clair/sombre fonctionnel et persistant ; navigation clavier et `prefers-reduced-motion` pris en charge.
3. Aucun `<video>` ; le PNG transparent reste détouré et le canvas ne capte pas les clics hors de sa zone de contrôle.
4. Les cartes de la constellation peuvent être sélectionnées et restent lisibles sur petit écran. En rotation, un service qui passe derrière le personnage est bien occulté par lui : le portrait reste toujours au premier plan, les nœuds dessous.
5. Le widget affiche la réponse DeepSeek via PHP, gère les erreurs et préremplit le sujet depuis les offres.
6. La conversation survit à un rechargement selon l’identifiant de session et est effectivement enregistrée dans SQLite.
7. La purge 90 jours, l’auth admin, la recherche, l’export CSV et la suppression sont vérifiables.
8. La clé API et le fichier SQLite ne sont pas téléchargeables depuis le web ; le rendu n’injecte pas de contenu utilisateur comme HTML.
9. Un mode de test sans clé permet de vérifier le front et les états d’erreur ; la validation réelle DeepSeek nécessite une clé valide et l’hébergement PHP configuré.

## Éléments hors périmètre

- Animation corporelle réelle (marche, spin, posture assise) ou génération d’images/vidéos par IA.
- Paiement, CRM externe, envoi SMTP et publication automatique sur les réseaux sociaux.
- Tarifs chiffrés, coordonnées réelles ou affirmations commerciales non fournies par l’utilisateur.
- Déploiement sur cPanel sans accès au compte d’hébergement et à la clé DeepSeek.
