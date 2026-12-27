(() => {

/* Mascotte DCKDEV — module autonome, sans dépendance.
   mountMascot(el, { base, trackArea }) → fonction de nettoyage.
   Vidéos « alpha empilé » : couleur en haut, masque en bas (compatible Safari / iOS). */
const NAMES = ['idle', 'hover', 'click'];
const FADE = 0.2;           // durée des fondus (s)
const HOVER_PAUSE = 250;    // laisse le fondu de sortie se terminer (ms)

const VS = `attribute vec2 p; varying vec2 uv;
void main(){ uv = vec2(p.x*.5+.5, .5-p.y*.5); gl_Position = vec4(p,0.,1.); }`;

const FS = `precision mediump float; varying vec2 uv;
uniform sampler2D t0,t1,t2; uniform vec3 w; uniform vec2 size;
uniform vec4 eye0,eye1; uniform vec3 pup0,pup1;
vec4 unstack(sampler2D t){
  float y = clamp(uv.y, .001, .999)*.5;
  float a = texture2D(t, vec2(uv.x, y+.5)).r;
  a = clamp((a-.032)/.955, 0., 1.);
  return vec4(texture2D(t, vec2(uv.x, y)).rgb*a, a);
}
void pupil(inout vec4 c, vec4 e, vec3 p){
  vec2 px = uv*size;
  float inEye = 1.-smoothstep(.92, 1., length((px-e.xy)/e.zw));
  float d = length(px-p.xy);
  float m = (1.-smoothstep(p.z-1.2, p.z+1.2, d))*inEye;
  vec3 col = mix(vec3(.015), vec3(.11,.10,.10), smoothstep(.2,1.,d/p.z));
  float hl = 1.-smoothstep(p.z*.2, p.z*.3, length(px-p.xy-vec2(-.32,-.36)*p.z));
  float hl2 = 1.-smoothstep(p.z*.07, p.z*.13, length(px-p.xy-vec2(.34,.32)*p.z));
  col = mix(col, vec3(.97), max(hl, hl2*.6));
  c.rgb = mix(c.rgb, col*c.a, m);
}
void main(){
  vec4 c = vec4(0.);
  if(w.x>0.){ vec4 i = unstack(t0); pupil(i,eye0,pup0); pupil(i,eye1,pup1); c += i*w.x; }
  if(w.y>0.) c += unstack(t1)*w.y;
  if(w.z>0.) c += unstack(t2)*w.z*smoothstep(0., .03, uv.y);  // adoucit les oreilles hors cadre du saut
  gl_FragColor = c;
}`;

function mountMascot(root, opts = {}) {
  const base = opts.base ?? '/assets/mascot/';
  const src = n => opts.sources?.[n] ?? `${base}mascot-${n}.mp4`;
  const posterURL = opts.sources?.poster ?? `${base}mascot-poster.webp`;
  const area = opts.trackArea ?? root.closest('section') ?? document.body;
  const abort = new AbortController();
  const on = (t, e, f, o) => t.addEventListener(e, f, { ...o, signal: abort.signal });

  root.classList.add('dck-mascot');
  root.innerHTML = `<div class="dckm-stage">
      <img class="dckm-poster" alt="" draggable="false">
      <canvas class="dckm-canvas" aria-hidden="true"></canvas>
    </div>
    <button type="button" class="dckm-hit" aria-label="Saluer la mascotte DCKDEV"></button>`;
  const stage = root.querySelector('.dckm-stage');
  const poster = root.querySelector('.dckm-poster');
  const canvas = root.querySelector('canvas');
  const hit = root.querySelector('.dckm-hit');
  poster.src = posterURL;

  const cleanupDom = () => { abort.abort(); root.innerHTML = ''; root.classList.remove('dck-mascot', 'is-live'); };
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
    hit.remove();
    return () => { abort.abort(); };
  }

  const gl = canvas.getContext('webgl', { premultipliedAlpha: true, antialias: false });
  if (!gl) {
    hit.remove();
    return () => { abort.abort(); };
  }

  const sh = (type, code) => { const s = gl.createShader(type); gl.shaderSource(s, code); gl.compileShader(s); return s; };
  const prog = gl.createProgram();
  gl.attachShader(prog, sh(gl.VERTEX_SHADER, VS));
  gl.attachShader(prog, sh(gl.FRAGMENT_SHADER, FS));
  gl.linkProgram(prog);
  if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) {
    hit.remove();
    return () => { abort.abort(); };
  }
  gl.useProgram(prog);
  gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1,-1, 3,-1, -1,3]), gl.STATIC_DRAW);
  const loc = gl.getAttribLocation(prog, 'p');
  gl.enableVertexAttribArray(loc);
  gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);
  const U = n => gl.getUniformLocation(prog, n);
  const uW = U('w'), uSize = U('size'), uEye = [U('eye0'), U('eye1')], uPup = [U('pup0'), U('pup1')];

  const layers = NAMES.map((name, i) => {
    const v = document.createElement('video');
    Object.assign(v, { muted: true, defaultMuted: true, playsInline: true, loop: name === 'idle', preload: name === 'idle' ? 'auto' : 'none' });
    v.setAttribute('muted', ''); v.setAttribute('playsinline', ''); v.setAttribute('aria-hidden', 'true');
    v.className = 'dckm-video';
    v.src = src(name);
    root.appendChild(v);
    const tex = gl.createTexture();
    gl.activeTexture(gl.TEXTURE0 + i);
    gl.bindTexture(gl.TEXTURE_2D, tex);
    for (const p of [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T]) gl.texParameteri(gl.TEXTURE_2D, p, gl.CLAMP_TO_EDGE);
    for (const p of [gl.TEXTURE_MIN_FILTER, gl.TEXTURE_MAG_FILTER]) gl.texParameteri(gl.TEXTURE_2D, p, gl.LINEAR);
    gl.uniform1i(U('t' + i), i);
    const L = { name, v, tex, weight: i === 0 ? 1 : 0, ready: false, time: 0, failed: false };
    if (v.requestVideoFrameCallback) {
      const tick = (_, m) => { L.time = m.mediaTime; if (!abort.signal.aborted) v.requestVideoFrameCallback(tick); };
      v.requestVideoFrameCallback(tick);
    }
    on(v, 'error', () => { L.failed = true; if (state === name && i) toIdle(); });
    return L;
  });
  const [idle, hover, click] = layers;

  let state = 'idle', target = idle, token = 0, lastHoverEnd = 0;
  let eyes = opts.eyes ?? null, raf = 0, prev = 0, visible = true;
  if (!eyes) fetch(`${base}eyes.json`, { signal: abort.signal }).then(r => r.json()).then(j => (eyes = j)).catch(() => {});

  function toIdle() {
    token++;
    if (state === 'hover') lastHoverEnd = performance.now();
    state = 'idle'; target = idle;          // la boucle idle n'est jamais relancée
    root.dataset.state = state;
  }

  async function play(name) {
    const L = layers[NAMES.indexOf(name)];
    if (L.failed) return;
    const t = ++token;
    state = name; root.dataset.state = name;
    try {
      L.v.currentTime = 0;
      await L.v.play();
      if (t !== token) return;
      target = L;                            // le fondu démarre quand l'image est disponible
    } catch { if (t === token) toIdle(); }
  }

  const startIdle = () => idle.v.play().catch(() => {});   // lecture auto bloquée : l'affiche reste
  startIdle();
  on(window, 'pointerdown', () => { if (idle.v.paused) startIdle(); }, { passive: true });

  on(idle.v, 'playing', () => {
    const preload = () => [hover, click].forEach(L => { if (L.v.preload !== 'auto') { L.v.preload = 'auto'; L.v.load(); } });
    (window.requestIdleCallback ?? (f => setTimeout(f, 300)))(preload);
  }, { once: true });

  on(hit, 'pointerenter', e => {
    if (e.pointerType !== 'mouse' || state !== 'idle') return;
    if (performance.now() - lastHoverEnd < HOVER_PAUSE) return;
    play('hover');
  });
  // la souris s'éloigne : le survol s'arrête aussitôt, fondu vers le suivi du regard
  on(hit, 'pointerleave', e => { if (e.pointerType === 'mouse' && state === 'hover') toIdle(); });
  on(hit, 'click', () => { if (state !== 'click') play('click'); });   // anti-répétition

  /* ---------- Regard ---------- */
  let pointer = null, releaseTimer = 0, tilt = null, origin = null;
  const gaze = { x: 0, y: 0 };
  const track = e => { clearTimeout(releaseTimer); pointer = { x: e.clientX, y: e.clientY }; };
  const release = e => {
    clearTimeout(releaseTimer);
    if (e.pointerType === 'mouse') pointer = null;
    else releaseTimer = setTimeout(() => (pointer = null), 1200);
  };
  on(area, 'pointermove', track, { passive: true });
  on(area, 'pointerdown', track, { passive: true });
  on(area, 'pointerleave', release);
  on(area, 'pointercancel', release);
  on(area, 'pointerup', e => { if (e.pointerType !== 'mouse') release(e); });

  // Mobile : inclinaison de l'appareil (sans demande d'autorisation sur iOS)
  if (matchMedia('(pointer: coarse)').matches && window.DeviceOrientationEvent) {
    on(window, 'deviceorientation', e => {
      if (e.gamma == null) return;
      origin ??= { g: e.gamma, b: e.beta };
      tilt = { x: clamp((e.gamma - origin.g) / 25), y: clamp((e.beta - origin.b) / 25) };
    });
    on(window, 'orientationchange', () => (origin = null));
  }

  function clamp(v) { return Math.max(-1, Math.min(1, v)); }

  function gazeTarget() {
    if (!pointer) return tilt ?? { x: 0, y: 0 };
    const c = canvas.getBoundingClientRect(), a = area.getBoundingClientRect();
    const ex = c.left + c.width * 0.5, ey = c.top + c.height * 0.475;   // entre les deux yeux
    const dx = pointer.x - ex, dy = pointer.y - ey;
    // amplitude maximale atteinte aux bords de la section, dans les 9 zones
    let x = clamp(dx / Math.max(160, dx < 0 ? ex - a.left : a.right - ex) * 1.35);
    let y = clamp(dy / Math.max(160, dy < 0 ? ey - a.top : a.bottom - ey) * 1.35);
    const len = Math.hypot(x, y);
    if (len > 1.15) { x *= 1.15 / len; y *= 1.15 / len; }
    return { x, y };
  }

  /* ---------- Rendu ---------- */
  function frame(now) {
    raf = requestAnimationFrame(frame);
    const dt = Math.min(0.05, (now - prev) / 1000 || 0.016);
    prev = now;

    const g = gazeTarget(), k = 1 - Math.exp(-dt * 10);
    gaze.x += (g.x - gaze.x) * k;
    gaze.y += (g.y - gaze.y) * k;
    stage.style.transform = `rotate(${(gaze.x * 1.8).toFixed(3)}deg) translateY(${(gaze.y * 2).toFixed(2)}px)`;

    // retour à idle un peu avant la fin, pour un fondu sans image figée
    if (state !== 'idle' && target.name === state) {
      const v = target.v;
      if (v.ended || (v.duration && v.currentTime > v.duration - FADE)) toIdle();
    }

    for (const [i, L] of layers.entries()) {
      if (L.v.readyState >= 2 && (L === target || L.weight > 0)) {
        gl.activeTexture(gl.TEXTURE0 + i);
        gl.bindTexture(gl.TEXTURE_2D, L.tex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, L.v);
        L.ready = true;
      }
    }
    if (!idle.ready || !eyes) return;

    if (target.ready && !target.v.seeking) {
      for (const L of layers) L.weight = L === target ? Math.min(1, L.weight + dt / FADE) : Math.max(0, L.weight - dt / FADE);
    }
    for (const L of [hover, click]) if (L !== target && L.weight === 0 && !L.v.paused && state !== L.name) L.v.pause();
    const sum = layers.reduce((s, L) => s + L.weight, 0) || 1;

    const size = Math.min(eyes.w, Math.round(canvas.clientWidth * Math.min(2, devicePixelRatio || 1)));
    if (size && canvas.width !== size) { canvas.width = size; canvas.height = Math.round(size * eyes.h / eyes.w); gl.viewport(0, 0, canvas.width, canvas.height); }

    const t = idle.v.requestVideoFrameCallback ? idle.time : idle.v.currentTime;
    const E = eyes.frames[Math.floor(t * eyes.fps + 0.5) % eyes.frames.length];
    const amount = Math.min(1, Math.hypot(gaze.x, gaze.y));
    E.forEach(([cx, cy, rx, ry, px, py, pr], i) => {
      // position de repos = pupilles d'origine ; les deux yeux suivent la même direction
      const ox = (px - cx) * (1 - amount) + gaze.x * (rx - pr) * 0.88;
      const oy = (py - cy) * (1 - amount) + gaze.y * (ry - pr) * 0.82;
      gl.uniform4f(uEye[i], cx, cy, rx, ry);
      gl.uniform3f(uPup[i], cx + ox, cy + oy, pr);
    });
    gl.uniform2f(uSize, eyes.w, eyes.h);
    gl.uniform3f(uW, idle.weight / sum, hover.weight / sum, click.weight / sum);
    gl.drawArrays(gl.TRIANGLES, 0, 3);
    root.classList.add('is-live');
  }

  /* ---------- Pause hors écran / onglet masqué ---------- */
  function sync() {
    const run = visible && !document.hidden;
    if (run && !raf) { prev = 0; startIdle(); if (state !== 'idle') target.v.play().catch(toIdle); raf = requestAnimationFrame(frame); }
    if (!run && raf) { cancelAnimationFrame(raf); raf = 0; layers.forEach(L => L.v.pause()); }
  }
  const io = new IntersectionObserver(([e]) => { visible = e.isIntersecting; sync(); });
  io.observe(root);
  on(document, 'visibilitychange', sync);
  on(canvas, 'webglcontextlost', () => { root.classList.remove('is-live'); cancelAnimationFrame(raf); raf = 0; visible = false; layers.forEach(L => L.v.pause()); io.disconnect(); });
  root.dataset.state = state;
  raf = requestAnimationFrame(frame);

  return () => {
    cancelAnimationFrame(raf); raf = 0;
    clearTimeout(releaseTimer);
    io.disconnect();
    layers.forEach(L => { L.v.pause(); L.v.removeAttribute('src'); L.v.load(); gl.deleteTexture(L.tex); });
    cleanupDom();
  };
}

const root = document.getElementById('hero-mascot');
if (root && !root.classList.contains('dck-mascot')) {
  mountMascot(root, { base: 'mascotte/' });
}
})();
