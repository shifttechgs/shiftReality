/**
 * Hero v2: a triangular tunnel (the logo's shape) lined with our visitors'
 * photos, flying forward fast and slowly rolling, so the walls spiral past;
 * at its far end, a triangle of light. One WebGL2 full-screen shader: each
 * pixel's ray finds the wall it hits, and the photo tile there (one atlas
 * of 16 photos, 4 × 4, see images/walk/photo-atlas-*.webp).
 *
 * Same face as stairwell.js, so walk.js drives either: resize(w, h) and
 * render(depth, ax, ay), (ax, ay) being where the vanishing point sits (px).
 * It keeps its own clock (ownClock): depth only adds the scroll's warp.
 * Returns null without WebGL2; walk.js then falls back to the stairwell.
 */

const SPEED  = 0.7;     // tunnel units a second (a photo tile is TILE long): one passes about every 2.5s (2.6 → 1.4 → 1.0 → 0.7, slowed 2026-12-17)
const WARP   = 4;       // units flown per unit of scroll depth (walk.js's floors): about 6 photos over the whole pin (was 12)
const ROLL   = 20;      // seconds per full turn of the tunnel
const TILE   = 1.73;    // a tile's length along the tunnel (square with the 2 across each wall)
const FOV    = 0.95;    // how wide the camera sees
const STEER  = 0.12;    // how far the pointer moves the vanishing point (share of the screen)
const BANK   = 0.22;    // …and how far the tunnel leans as it's steered sideways (radians at full)
const EASE   = 0.06;    // how fast the steering follows, per frame
const UP     = 0.25;    // it steers up only this share of the way it steers down
const DRAG   = 0.35;    // phones: a sideways drag this share of the screen steers it all the way
const TONE   = 0.22;    // how far the photos lean to the brand's blue
const GRID   = 4;       // the atlas: GRID × GRID photos

const VERT = `#version 300 es
in vec2 p;
void main() { gl_Position = vec4(p, 0.0, 1.0); }`;

const FRAG = `#version 300 es
precision highp float;
uniform vec2 uRes;      // drawing buffer, px
uniform vec2 uVp;       // vanishing point, px from the top left
uniform float uScale;   // px per css px
uniform float uTravel;
uniform float uRoll;
uniform sampler2D uAtlas;
out vec4 outColor;

const float GRID = ${GRID.toFixed(1)};
const float TILE = ${TILE};
const float TONE = ${TONE};
const vec3 NAVY  = vec3(0.024, 0.043, 0.122);    // #060B1F
const vec3 FRAME = vec3(0.047, 0.078, 0.2);      // #0C1433
const vec3 LIGHT = vec3(0.78, 0.84, 0.98);       // the portal's light

float hash(vec3 q) { return fract(sin(dot(q, vec3(12.9898, 78.233, 37.719))) * 43758.5453); }

void main() {
    vec2 frag = vec2(gl_FragCoord.x, uRes.y - gl_FragCoord.y);
    vec2 p = (frag - uVp) / (0.5 * uRes.y) * ${FOV};
    p.y = -p.y;
    float c = cos(uRoll), s = sin(uRoll);
    p = mat2(c, s, -s, c) * p;

    // The three walls, inradius 1: floor (apex up), then the two slopes
    vec2 n0 = vec2(0.0, -1.0), n1 = vec2(0.8660254, 0.5), n2 = vec2(-0.8660254, 0.5);
    float d0 = dot(n0, p), d1 = dot(n1, p), d2 = dot(n2, p);
    float dm = max(d0, max(d1, d2));
    vec2 n = n0; float wall = 0.0;
    if (d1 >= dm) { n = n1; wall = 1.0; }
    if (d2 >= dm) { n = n2; wall = 2.0; }

    float t = 1.0 / max(dm, 1e-4);                 // how far along the tunnel the ray meets it
    vec2 hit = p * t;
    float across = dot(hit, vec2(-n.y, n.x)) / 3.4641016 + 0.5;   // 0–1 across the wall
    float along  = (t + uTravel) / TILE;

    // The tile: 2 across each wall, one TILE long; framed by a thin navy edge
    vec2 cont = vec2(across * 2.0, along);
    vec2 cell = floor(cont), f = fract(cont);
    float id = floor(hash(vec3(wall, cell)) * GRID * GRID);
    vec2 slot = vec2(mod(id, GRID), floor(id / GRID));
    // the photo stands up across the wall, its width along the tunnel
    vec2 inCell = vec2(f.y, 1.0 - f.x) * 0.96 + 0.02;
    vec2 uv = (slot + inCell) / GRID;
    vec2 gx = dFdx(cont.yx) * 0.96 / GRID, gy = dFdy(cont.yx) * 0.96 / GRID;
    vec3 col = textureGrad(uAtlas, uv, vec2(gx.x, -gx.y), vec2(gy.x, -gy.y)).rgb;

    float lum = dot(col, vec3(0.299, 0.587, 0.114));
    col = mix(col, lum * vec3(0.72, 0.84, 1.18), TONE);

    vec2 fw = fwidth(cont) * 1.5;
    vec2 edge = smoothstep(vec2(0.0), fw + 0.025, f) * smoothstep(vec2(0.0), fw + 0.025, 1.0 - f);
    col = mix(FRAME, col, edge.x * edge.y);

    // Close by, it darkens (the walls rush past); far off it fades into the light
    col *= mix(0.55, 1.0, smoothstep(0.9, 2.6, t));
    float far = smoothstep(5.0, 34.0, t);
    col = mix(col, mix(NAVY, LIGHT, 0.55), far);
    float r = length(p);
    col += LIGHT * exp(-r * 9.0) * 0.85;             // the portal's glow

    outColor = vec4(col, 1.0);
}`;

export function createPhotoTunnel(canvas, src) {
    const gl = canvas.getContext('webgl2', { antialias: false, alpha: false, preserveDrawingBuffer: true });
    if (!gl) return null;

    const shader = (type, code) => {
        const sh = gl.createShader(type);
        gl.shaderSource(sh, code);
        gl.compileShader(sh);
        if (!gl.getShaderParameter(sh, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(sh));
        return sh;
    };
    let prog;
    try {
        prog = gl.createProgram();
        gl.attachShader(prog, shader(gl.VERTEX_SHADER, VERT));
        gl.attachShader(prog, shader(gl.FRAGMENT_SHADER, FRAG));
        gl.linkProgram(prog);
        if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(prog));
    } catch (e) {
        console.warn('photo tunnel:', e);
        return null;
    }
    gl.useProgram(prog);

    // One triangle over the whole screen
    const buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    const loc = gl.getAttribLocation(prog, 'p');
    gl.enableVertexAttribArray(loc);
    gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);

    const u = Object.fromEntries(['uRes', 'uVp', 'uScale', 'uTravel', 'uRoll', 'uAtlas']
        .map((k) => [k, gl.getUniformLocation(prog, k)]));

    // The atlas, mipmapped (the far tiles are tiny)
    let ready = false;
    const tex = gl.createTexture();
    const img = new Image();
    img.decoding = 'async';
    img.onload = () => {
        gl.bindTexture(gl.TEXTURE_2D, tex);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, img);
        gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        const aniso = gl.getExtension('EXT_texture_filter_anisotropic');
        if (aniso) gl.texParameterf(gl.TEXTURE_2D, aniso.TEXTURE_MAX_ANISOTROPY_EXT, Math.min(8, gl.getParameter(aniso.MAX_TEXTURE_MAX_ANISOTROPY_EXT)));
        ready = true;
    };
    img.src = src;

    // Steering: the mouse moves the vanishing point toward it (back to the
    // middle when it leaves the window); on touch, a sideways drag that starts
    // on the hero steers it, gliding back when let go. Vertical swipes still
    // scroll (touch-action: pan-y on the stage)
    const aim = { x: 0, y: 0 }, at = { x: 0, y: 0 };
    const clamp1 = (v) => Math.max(-1, Math.min(1, v));
    let touch = null;   // { id, x0, a0 } while a finger steers
    const hero = canvas.parentElement;
    window.addEventListener('pointermove', (e) => {
        if (e.pointerType === 'mouse') {
            aim.x = clamp1((e.clientX / window.innerWidth - 0.5) * 2);
            // upward only a little: the bright portal mustn't rise under the white menu
            aim.y = Math.max(-UP, clamp1((e.clientY / window.innerHeight - 0.5) * 2));
        } else if (touch && e.pointerId === touch.id) {
            aim.x = clamp1(touch.a0 + (e.clientX - touch.x0) / (window.innerWidth * DRAG));
        }
    }, { passive: true });
    document.documentElement.addEventListener('mouseleave', () => { aim.x = 0; aim.y = 0; });
    hero?.addEventListener('pointerdown', (e) => {
        if (e.pointerType !== 'mouse') touch = { id: e.pointerId, x0: e.clientX, a0: aim.x };
    }, { passive: true });
    const letGo = (e) => { if (touch && e.pointerId === touch.id) { touch = null; aim.x = 0; aim.y = 0; } };
    window.addEventListener('pointerup', letGo, { passive: true });
    window.addEventListener('pointercancel', letGo, { passive: true });

    let w = 0, h = 0, dpr = 1;
    // its own clock, which stands still while paused
    let clock = 0, lastNow = performance.now(), paused = false;

    return {
        ownClock: true,
        get ready() { return ready; },
        setPaused(on) { paused = on; },
        /** What the hero's horizon line follows (walk.js): how far the current photo
            has come (0–1, one per photo passing), the vanishing point's x (css px)
            and how far it's banking (−1…1) */
        state: { phase: 0, vp: 0, bank: 0 },

        resize(width, height) {
            w = width;
            h = height;
            // phones draw smaller: the shader runs per pixel
            dpr = Math.min(window.devicePixelRatio || 1, width > 900 ? 1.5 : 1.25);
            canvas.width = Math.round(w * dpr);
            canvas.height = Math.round(h * dpr);
            gl.viewport(0, 0, canvas.width, canvas.height);
        },

        render(depth, ax, ay) {
            if (!ready) return;
            const now = performance.now();
            if (!paused) clock += Math.min(0.1, (now - lastNow) / 1000);   // a long gap (hidden tab) isn't a jump
            lastNow = now;
            const sec = clock;
            at.x += (aim.x - at.x) * EASE;
            at.y += (aim.y - at.y) * EASE;
            const vx = (ax + at.x * STEER * w) * dpr, vy = (ay + at.y * STEER * h) * dpr;
            gl.uniform2f(u.uRes, canvas.width, canvas.height);
            gl.uniform2f(u.uVp, vx, vy);
            gl.uniform1f(u.uScale, dpr);
            const travel = sec * SPEED + depth * WARP;
            this.state.phase = (travel / TILE) % 1;
            this.state.vp = vx / dpr;
            this.state.bank = at.x;
            gl.uniform1f(u.uTravel, travel);
            gl.uniform1f(u.uRoll, (sec / ROLL) * Math.PI * 2 + at.x * BANK);
            gl.uniform1i(u.uAtlas, 0);
            gl.activeTexture(gl.TEXTURE0);
            gl.bindTexture(gl.TEXTURE_2D, tex);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        },
    };
}
