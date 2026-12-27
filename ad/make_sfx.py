from pathlib import Path
import wave
import numpy as np

ROOT = Path(__file__).parent
AUDIO = ROOT / 'audio'
AUDIO.mkdir(exist_ok=True)

SR = 48000
DURATION = 33.0
N = int(SR * DURATION)
rng = np.random.default_rng(23)
left = np.zeros(N)
right = np.zeros(N)

def pan_gains(pan):
    angle = (max(-1, min(1, pan)) + 1) * np.pi / 4
    return np.cos(angle), np.sin(angle)

def add(signal, start, gain=1.0, pan=0.0):
    idx = int(round(start * SR))
    if idx >= N or idx + len(signal) <= 0:
        return
    if idx < 0:
        signal = signal[-idx:]
        idx = 0
    m = min(len(signal), N - idx)
    if m <= 0:
        return
    gl, gr = pan_gains(pan)
    left[idx:idx + m] += signal[:m] * gl * gain
    right[idx:idx + m] += signal[:m] * gr * gain

def whoosh(duration=0.95):
    length = int(duration * SR)
    tau = np.arange(length) / SR
    noise = rng.standard_normal(length)
    # moving average high-pass-ish
    smooth = np.convolve(noise, np.ones(8) / 8, mode='same')
    high = noise - smooth
    env = np.sin(np.pi * tau / duration) ** 2.4
    return high * env

def impact(strength=1.0):
    length = int(0.55 * SR)
    tau = np.arange(length) / SR
    freq = 38 + 70 * np.exp(-tau * 18)
    phase = 2 * np.pi * np.cumsum(freq) / SR
    boom = np.sin(phase) * np.exp(-tau * 6.5)
    click = rng.standard_normal(length) * np.exp(-tau * 75) * 0.16
    return np.tanh((boom + click) * 1.4) * 0.5 * strength

def pop(freq=720, strength=1.0):
    length = int(0.14 * SR)
    tau = np.arange(length) / SR
    env = np.exp(-tau * 38) * np.minimum(1, tau / 0.003)
    signal = np.sin(2 * np.pi * freq * tau) * 0.6 + np.sin(2 * np.pi * freq * 1.5 * tau) * 0.2
    return signal * env * 0.28 * strength

def sparkle(strength=1.0):
    length = int(0.5 * SR)
    tau = np.arange(length) / SR
    env = np.exp(-tau * 12)
    signal = np.zeros(length)
    for freq, amp in [(1046.5, 0.5), (1318.5, 0.35), (1568, 0.3), (2093, 0.16)]:
        signal += np.sin(2 * np.pi * freq * tau + rng.random() * 6.28) * amp
    return signal * env * 0.15 * strength

# transitions: whoosh + impact
transitions = [
    (5.2, 0.7, 0.38),
    (12.4, 0.8, 0.42),
    (18.8, 1.0, 0.55),
    (23.0, 0.75, 0.4),
    (27.5, 1.0, 0.62),
]
for index, (time, whoosh_gain, impact_gain) in enumerate(transitions):
    # sweep crosses around the wipe center
    add(whoosh(0.95), time - 0.48, whoosh_gain, -0.25 if index % 2 == 0 else 0.25)
    add(impact(impact_gain), time, 1.0, 0.0)

# service cards
for time, freq in [(6.06, 620), (7.62, 780), (9.28, 560)]:
    add(pop(freq, 0.7), time, 1.0, 0.2)
# AI nodes / list
for time, freq in [(13.35, 600), (14.35, 760), (15.35, 840), (16.35, 680)]:
    add(pop(freq, 0.45), time, 1.0, -0.15)
# chat bubbles in AI scene
for time, freq in [(13.24, 930), (13.84, 820), (14.44, 930), (15.04, 820)]:
    add(pop(freq, 0.28), time, 1.0, 0.25)
# CTA disc and calendar
add(pop(520, 0.6), 24.35, 1.0, 0.2)
add(pop(700, 0.45), 25.0, 1.0, -0.2)
# final brand ping
add(sparkle(0.8), 27.62, 1.0, 0.0)

# limit and write
stereo = np.stack([left, right], axis=1)
peak = max(1.0, float(np.abs(stereo).max()))
stereo = np.tanh(stereo / peak * 1.15) / 1.15
pcm = (np.clip(stereo, -1, 1) * 32767).astype(np.int16)
with wave.open(str(AUDIO / 'sfx.wav'), 'wb') as handle:
    handle.setnchannels(2)
    handle.setsampwidth(2)
    handle.setframerate(SR)
    handle.writeframes(pcm.tobytes())
print('sfx built', (AUDIO / 'sfx.wav').stat().st_size)
