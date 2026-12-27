from pathlib import Path
import wave
import numpy as np

ROOT = Path(__file__).parent
AUDIO = ROOT / 'audio'
AUDIO.mkdir(exist_ok=True)

SR = 48000
DURATION = 33.0
N = int(SR * DURATION)
TIME = np.arange(N, dtype=np.float64) / SR
rng = np.random.default_rng(11)

# ---------- helpers ----------
def midi(n):
    return 440.0 * 2 ** ((n - 69) / 12)

def pan_gains(pan):
    pan = max(-1.0, min(1.0, pan))
    angle = (pan + 1) * np.pi / 4
    return np.cos(angle), np.sin(angle)

def add(bus_left, bus_right, small_left, small_right, start, gain=1.0):
    idx = int(round(start * SR))
    if idx >= N:
        return
    m = min(len(small_left), N - idx)
    if m <= 0:
        return
    bus_left[idx:idx + m] += small_left[:m] * gain
    bus_right[idx:idx + m] += small_right[:m] * gain

def add_mono(bus_left, bus_right, signal, start, gain=1.0, pan=0.0):
    gl, gr = pan_gains(pan)
    add(bus_left, bus_right, signal * gl, signal * gr, start, gain)

def envelope(length, attack=0.02, release=0.08, hold=1.0):
    env = np.ones(length, dtype=np.float64) * hold
    a = min(int(attack * SR), length // 2)
    r = min(int(release * SR), length // 2)
    if a > 0:
        env[:a] = np.linspace(0, 1, a)
    if r > 0:
        env[-r:] *= np.linspace(1, 0, r)
    return env

def pad_note(freq, duration, gain=0.5):
    length = int(duration * SR)
    tau = np.arange(length) / SR
    attack = 0.55
    release = 0.85
    env = envelope(length, attack=attack, release=release)
    # warm detuned pad
    signal = (
        np.sin(2 * np.pi * freq * tau) * 0.55
        + np.sin(2 * np.pi * freq * 1.003 * tau + 0.7) * 0.25
        + np.sin(2 * np.pi * freq * 0.997 * tau + 1.9) * 0.2
        + np.sin(2 * np.pi * freq * 2 * tau + 0.4) * 0.08
    )
    signal *= env
    signal *= 0.9 + 0.1 * np.sin(2 * np.pi * 0.11 * tau + 0.4)
    return signal * gain

def bass_note(freq, duration, gain=0.7):
    length = int(duration * SR)
    tau = np.arange(length) / SR
    env = np.exp(-tau * 4.8) * np.minimum(1.0, tau / 0.012)
    signal = (
        np.sin(2 * np.pi * freq * tau) * 0.78
        + np.sin(2 * np.pi * freq * 2 * tau) * 0.22
        + np.sign(np.sin(2 * np.pi * freq * tau)) * 0.045
    )
    return signal * env * gain

def pluck_note(freq, duration=0.55, gain=0.04):
    length = int(duration * SR)
    tau = np.arange(length) / SR
    env = np.exp(-tau * 9.5) * np.minimum(1.0, tau / 0.004)
    signal = (
        np.sin(2 * np.pi * freq * tau) * 0.62
        + np.sin(2 * np.pi * freq * 2 * tau) * 0.24
        + np.sin(2 * np.pi * freq * 3 * tau) * 0.1
    )
    return signal * env * gain

def kick():
    length = int(0.34 * SR)
    tau = np.arange(length) / SR
    freq = 46 + 92 * np.exp(-tau * 26)
    phase = 2 * np.pi * np.cumsum(freq) / SR
    body = np.sin(phase) * np.exp(-tau * 8.5)
    click = np.exp(-tau * 80) * (rng.standard_normal(length) * 0.012)
    return np.tanh((body * 0.85 + click) * 1.35) * 0.55

def clap():
    length = int(0.24 * SR)
    tau = np.arange(length) / SR
    noise = rng.standard_normal(length)
    # cheap band shaping
    noise = np.convolve(noise, np.array([0.08, 0.2, 0.32, 0.2, 0.08]), mode='same')
    env = np.exp(-tau * 25) * np.minimum(1.0, tau / 0.004)
    return noise * env * 0.22

def hat(open_hat=False):
    length = int((0.12 if open_hat else 0.045) * SR)
    tau = np.arange(length) / SR
    noise = rng.standard_normal(length)
    noise = np.diff(noise, prepend=noise[0])
    env = np.exp(-tau * (28 if not open_hat else 55))
    return noise * env * (0.12 if not open_hat else 0.08)

def riser(duration=1.4, gain=0.12):
    length = int(duration * SR)
    tau = np.arange(length) / SR
    white = rng.standard_normal(length)
    # high-pass and gentle swell
    white = np.diff(white, prepend=white[0])
    env = (tau / duration) ** 2.2
    return white * env * gain

# ---------- buses ----------
pad_left = np.zeros(N)
pad_right = np.zeros(N)
bass_bus = np.zeros(N)
arp_left = np.zeros(N)
arp_right = np.zeros(N)
kick_bus = np.zeros(N)
clap_bus = np.zeros(N)
hat_bus = np.zeros(N)
shimmer_left = np.zeros(N)
shimmer_right = np.zeros(N)

# ---------- harmony ----------
chords = [
    ([48, 52, 55, 59, 62], 36, 'C'),
    ([43, 47, 50, 55, 57], 31, 'G'),
    ([45, 48, 52, 55, 59], 33, 'Am'),
    ([41, 45, 48, 52, 55], 29, 'F'),
]

for bar in range(16):
    start = bar * 2.0
    if start >= 28.0:
        break
    chord, root, name = chords[bar % 4]
    # pad chord (slight overlap)
    for i, note in enumerate(chord):
        signal = pad_note(midi(note), 2.65, gain=0.68)
        pan = [-0.5, 0.35, -0.15, 0.55, 0.08][i % 5]
        add_mono(pad_left, pad_right, signal, start, 1.0, pan)
    # high shimmer
    if bar >= 2:
        for i, note in enumerate(chord[2:]):
            signal = pad_note(midi(note + 24), 2.25, gain=0.075)
            add_mono(shimmer_left, shimmer_right, signal, start + 0.15, 1.0, [-0.3, 0.4, -0.7][i % 3])
    # bass pulse groove (8th notes)
    if start >= 4.0:
        for step in range(8):
            if step in (1, 3, 6):
                continue
            tstart = start + step * 0.25
            if tstart >= 27.5:
                continue
            note = root + (12 if step == 7 else 0)
            signal = bass_note(midi(note), 0.42, gain=0.7)
            add_mono(bass_bus, bass_bus, signal, tstart, 1.0, 0.0)
    # arp melody (16th notes, sparse)
    if start >= 4.0:
        pattern = [0, 2, 4, 1, 3, 2, 4, 2, 0, 3, 1, 4, 2, 3, 4, 1]
        for step, note_index in enumerate(pattern):
            tstart = start + step * 0.125
            if tstart >= 27.5:
                continue
            note = chord[note_index] + 24 + (12 if step % 8 == 5 else 0)
            signal = pluck_note(midi(note), 0.5, gain=0.034)
            pan = 0.35 * np.sin(step * 1.7 + bar)
            add_mono(arp_left, arp_right, signal, tstart, 1.0, pan)

# final pad chord after 27.5
for i, note in enumerate([48, 52, 55, 59, 62, 67]):
    signal = pad_note(midi(note), 5.5, gain=0.72)
    add_mono(pad_left, pad_right, signal, 27.5, 1.0, [-0.5, 0.35, -0.15, 0.55, 0.08, 0.4][i % 6])
    signal_hi = pad_note(midi(note + 12), 5.0, gain=0.16)
    add_mono(shimmer_left, shimmer_right, signal_hi, 27.6, 1.0, [-0.2, 0.5, 0.0, -0.6, 0.3, 0.7][i % 6])
signal = bass_note(midi(36), 3.6, gain=0.45)
add_mono(bass_bus, bass_bus, signal, 27.5, 1.0, 0.0)

# ---------- drums ----------
kick_sample = kick()
for beat in range(int(27.5 / 0.5) + 1):
    tstart = beat * 0.5
    if tstart < 4.0 or tstart > 27.5:
        continue
    add_mono(kick_bus, kick_bus, kick_sample, tstart, 1.0, 0.0)
    if beat % 4 == 3:
        add_mono(kick_bus, kick_bus, kick_sample, tstart + 0.16, 0.28, 0.0)

for beat in range(int(27.5 / 0.5) + 1):
    tstart = beat * 0.5
    if tstart < 8.0 or tstart > 27.5:
        continue
    if beat % 4 in (1, 3):
        add_mono(clap_bus, clap_bus, clap(), tstart, 1.0, 0.0)

for step in range(int(27.5 / 0.125) + 1):
    tstart = step * 0.125
    if tstart < 8.0 or tstart > 27.5:
        continue
    if step % 4 == 2:
        sample = hat(open_hat=True)
        add_mono(hat_bus, hat_bus, sample, tstart, 0.8, 0.25)
    elif step % 2 == 1:
        sample = hat()
        add_mono(hat_bus, hat_bus, sample, tstart, 0.55, -0.25)

# extra risers into key transitions
for start, gain in [(4.6, 0.08), (11.4, 0.07), (17.5, 0.09), (22.0, 0.08), (26.4, 0.10)]:
    sample = riser(1.3, gain)
    add_mono(shimmer_left, shimmer_right, sample, start, 1.0, 0.0)

# ---------- sidechain / mixing ----------
duck = np.ones(N)
for beat in range(int(27.5 / 0.5) + 1):
    tstart = beat * 0.5
    if tstart < 4.0 or tstart > 27.5:
        continue
    idx = int(tstart * SR)
    end = min(N, idx + int(0.32 * SR))
    local = (np.arange(end - idx) / SR) / 0.32
    duck[idx:end] = np.minimum(duck[idx:end], 1.0 - 0.22 * np.exp(-local * 8))

# subtle section dynamics
section = np.ones(N)
section[TIME < 4.0] = 0.62
section[(TIME >= 4.0) & (TIME < 8.0)] = 0.82
section[(TIME >= 8.0) & (TIME < 18.8)] = 1.0
section[(TIME >= 18.8) & (TIME < 23.0)] = 0.88
section[(TIME >= 23.0) & (TIME < 27.5)] = 1.0
section[TIME >= 27.5] = 0.9

pad_left *= duck * section * 0.60
pad_right *= duck * section * 0.60
shimmer_left *= duck * section * 0.55
shimmer_right *= duck * section * 0.55
bass_bus *= duck * section * 0.62
arp_left *= duck * section * 0.72
arp_right *= duck * section * 0.72
kick_bus *= 0.82
clap_bus *= 0.65
hat_bus *= 0.75

# stereo echo for arp
echo_left = np.zeros(N)
echo_right = np.zeros(N)
delay1 = int(0.375 * SR)
delay2 = int(0.75 * SR)
echo_left[delay1:] += arp_right[:-delay1] * 0.28
echo_right[delay1:] += arp_left[:-delay1] * 0.28
echo_left[delay2:] += arp_left[:-delay2] * 0.12
echo_right[delay2:] += arp_right[:-delay2] * 0.12
arp_left += echo_left
arp_right += echo_right

left = pad_left + bass_bus + arp_left + kick_bus + clap_bus + hat_bus + shimmer_left
right = pad_right + bass_bus + arp_right + kick_bus + clap_bus + hat_bus + shimmer_right

# gentle high-pass to remove DC / rumble
left -= left.mean()
right -= right.mean()

# fades
left[:int(0.25 * SR)] *= np.linspace(0, 1, int(0.25 * SR))
right[:int(0.25 * SR)] *= np.linspace(0, 1, int(0.25 * SR))
left[-int(1.2 * SR):] *= np.linspace(1, 0, int(1.2 * SR))
right[-int(1.2 * SR):] *= np.linspace(1, 0, int(1.2 * SR))

# normalize to a healthy headroom
peak = max(np.abs(left).max(), np.abs(right).max())
scale = 0.68 / peak
left *= scale
right *= scale

# soft limit
left = np.tanh(left * 1.08) / 1.08
right = np.tanh(right * 1.08) / 1.08

stereo = np.stack([left, right], axis=1)
pcm = (np.clip(stereo, -1, 1) * 32767).astype(np.int16)
with wave.open(str(AUDIO / 'music.wav'), 'wb') as handle:
    handle.setnchannels(2)
    handle.setsampwidth(2)
    handle.setframerate(SR)
    handle.writeframes(pcm.tobytes())
print('music built', (AUDIO / 'music.wav').stat().st_size)
