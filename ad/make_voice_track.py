from pathlib import Path
import subprocess

ROOT = Path(__file__).parent
VOICE = ROOT / 'voice'
AUDIO = ROOT / 'audio'
AUDIO.mkdir(exist_ok=True)

segments = [
    ('01_hook.mp3', 0.35),
    ('02_services.mp3', 5.55),
    ('03_ai.mp3', 12.75),
    ('04_slogan.mp3', 19.15),
    ('05_cta.mp3', 23.35),
    ('06_brand.mp3', 27.85),
]

inputs = []
for name, _ in segments:
    inputs.extend(['-i', str(VOICE / name)])

filters = []
for index, (name, start) in enumerate(segments):
    delay = int(round(start * 1000))
    filters.append(f'[{index}:a]aresample=48000,aformat=channel_layouts=stereo,adelay={delay}|{delay}[a{index}]')
mix_inputs = ''.join(f'[a{index}]' for index in range(len(segments)))
filters.append(f'{mix_inputs}amix=inputs={len(segments)}:normalize=0,apad,atrim=0:33[loud]')
filters.append('[loud]loudnorm=I=-16:TP=-1.5:LRA=7[out]')

command = ['ffmpeg', '-y', '-v', 'error'] + inputs + [
    '-filter_complex', ';'.join(filters),
    '-map', '[out]',
    '-ar', '48000',
    '-c:a', 'pcm_s16le',
    str(AUDIO / 'voiceover.wav'),
]
subprocess.run(command, check=True)
print('voiceover built', (AUDIO / 'voiceover.wav').stat().st_size)
