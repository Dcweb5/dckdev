import asyncio
from pathlib import Path
import edge_tts

OUT = Path(__file__).parent / "voice"
OUT.mkdir(exist_ok=True)

VOICE = "fr-FR-YvesNeural"
RATE = "+4%"
PITCH = "-2Hz"

LINES = [
    ("01_hook", "Vous avez une idée. Un besoin. Un délai."),
    ("02_services", "DCKDEV conçoit des sites web, des applications et des systèmes d’intelligence artificielle qui travaillent pour vous."),
    ("03_ai", "SEO, chatbots, automatisations : nous transformons vos processus en croissance."),
    ("04_slogan", "Votre besoin, votre budget, nous réalisons."),
    ("05_cta", "Prenez vingt minutes. Nous cadrons le reste."),
    ("06_brand", "DCKDEV. Parlons de votre projet."),
]

async def main():
    for name, text in LINES:
        communicate = edge_tts.Communicate(text, VOICE, rate=RATE, pitch=PITCH)
        await communicate.save(str(OUT / f"{name}.mp3"))
        print("generated", name)

asyncio.run(main())
