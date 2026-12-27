# DCKDEV — Spot publicitaire « Votre besoin, votre budget »

**Durée :** 33 secondes  
**Formats :** 16:9 (1920×1080) et 9:16 (1080×1920)  
**Langue :** français  
**Style :** motion design éditorial, typographie cinétique, cobalt / encre / lime, grain léger, transitions par wipe plein cadre.

## Livrables

- `ad/dckdev-spot-16x9.mp4` — master 16:9, 1920×1080, H.264/AAC, 33 s.
- `ad/dckdev-spot-9x16.mp4` — version verticale, 1080×1920, H.264/AAC, 33 s.
- `ad/dckdev-spot-16x9-poster.jpg` et `ad/dckdev-spot-9x16-poster.jpg` — visuels de couverture.
- `ad/dckdev-spot.fr.srt` — sous-titres français du spot.
- `ad/final-sheet-16x9.jpg` et `ad/final-sheet-9x16.jpg` — planches de contrôle.

## Script et découpage

| Temps | Scène | Voix off | À l’écran |
|---|---|---|---|
| 0–5,2 s | Projet | « Vous avez une idée. Un besoin. Un délai. » | Portrait, grand disque cobalt, lignes « Une idée. / Un besoin. / Un délai. », tag « Idée — Système » |
| 5,2–12,4 s | Systèmes | « DCKDEV conçoit des sites web, des applications et des systèmes d’intelligence artificielle qui travaillent pour vous. » | « Sites web. Applications. IA. », maquettes de site, d’application et de chat Chris |
| 12,4–18,8 s | Intelligence | « SEO, chatbots, automatisations : nous transformons vos processus en croissance. » | « Votre agent IA répond, qualifie, relance. », orbe de services, liste SEO / Chris / automatisations, conversation Chris avec rendez-vous proposé |
| 18,8–23 s | Promesse | « Votre besoin, votre budget, nous réalisons. » | Slogan plein cadre sur fond cobalt, dernière ligne en lime et en serif italique |
| 23–27,5 s | Rencontre | « Prenez vingt minutes. Nous cadrons le reste. » | « Parlons de votre projet. », disque lime « 20 minutes », bouton « Devis & rendez-vous — dckdev.com », carte de créneaux |
| 27,5–33 s | DCKDEV | « DCKDEV. Parlons de votre projet. » | Bloc-marque blanc, symbole lime, dckdev.com, services, signature |

## Direction artistique

- **Couleurs :** encre `#0b0f18`, papier `#f4f3ef`, cobalt `#244fca`, lime `#c9ff3b`.
- **Typographies :** Manrope pour les titres, DM Sans pour les textes, Georgia italique pour les accents éditoriaux.
- **Logo :** fichiers officiels `logo/variants/` (bloc-marque noir/blanc, symbole lime).
- **Portrait :** `personnage.png` détouré.
- **Animation :** timeline JavaScript déterministe, rendue image par image avec Chromium, puis encodée avec FFmpeg.
- **Voix :** français, voix neural `fr-FR-YvesNeural` (Edge TTS).
- **Musique et sound design :** composition originale générée par `make_music.py` et `make_sfx.py`.
- **Montage audio :** `mix.wav` à −14 LUFS, voix dominante.

## Fichiers de production

- `ad/index.html` : composition complète et textes.
- `ad/styles.css` : direction artistique et adaptations verticales.
- `ad/script.js` : timeline et animations.
- `ad/render.js` : rendu des images (30 fps).
- `ad/make_voice.py`, `ad/make_voice_track.py` : voix off et assemblage.
- `ad/make_music.py`, `ad/make_sfx.py` : musique et effets.
- `ad/audio/mix.wav` : mix final.
- `ad/storyboard.md` : ce document.

## Régénérer le spot

```sh
# 1. Voix off
python ad/make_voice.py
python ad/make_voice_track.py

# 2. Musique et sound design
python ad/make_music.py
python ad/make_sfx.py

# 3. Mix final
ffmpeg -y -i ad/audio/voiceover.wav -i ad/audio/music.wav -i ad/audio/sfx.wav \
  -filter_complex "[0:a]volume=1.0[voice];[1:a]volume=0.27[music];[2:a]volume=0.35[sfx];[voice][music][sfx]amix=inputs=3:normalize=0,loudnorm=I=-14:TP=-2:LRA=9,alimiter=limit=0.8[out]" \
  -map "[out]" -ar 48000 -c:a pcm_s16le ad/audio/mix.wav

# 4. Images et encodage
node ad/render.js landscape
node ad/render.js vertical
ffmpeg -y -framerate 30 -start_number 0 -i ad/frames/landscape/frame_%05d.jpg -i ad/audio/mix.wav \
  -c:v libx264 -preset slow -crf 18 -pix_fmt yuv420p -movflags +faststart \
  -c:a aac -b:a 192k -ar 48000 -af "volume=-0.5dB" -shortest ad/dckdev-spot-16x9.mp4
ffmpeg -y -framerate 30 -start_number 0 -i ad/frames/vertical/frame_%05d.jpg -i ad/audio/mix.wav \
  -c:v libx264 -preset slow -crf 18 -pix_fmt yuv420p -movflags +faststart \
  -c:a aac -b:a 192k -ar 48000 -af "volume=-0.5dB" -shortest ad/dckdev-spot-9x16.mp4
```
