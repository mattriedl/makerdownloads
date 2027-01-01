// STL viewer: spin and zoom a model in the browser (WebGL), with its size and volume.
import { $, setupDropzone, showError } from './common.js';
import { parseStl, stlStats } from './stlparse.js';

const VS = `attribute vec3 p; attribute vec3 n; uniform mat4 mvp; uniform mat3 nm; varying float l;
void main(){ gl_Position = mvp * vec4(p,1.0); vec3 N = normalize(nm * n); l = 0.35 + 0.65 * max(dot(N, normalize(vec3(0.4,0.6,0.7))), 0.0) + 0.15 * max(dot(N, normalize(vec3(-0.6,-0.2,0.3))), 0.0); }`;
const FS = `precision mediump float; varying float l; uniform vec3 c; void main(){ gl_FragColor = vec4(c * l, 1.0); }`;

// Small matrix helpers (column-major 4x4).
const mul = (a, b) => { const o = new Float32Array(16); for (let i = 0; i < 4; i++) for (let j = 0; j < 4; j++) { let s = 0; for (let k = 0; k < 4; k++) s += a[k * 4 + j] * b[i * 4 + k]; o[i * 4 + j] = s; } return o; };
const perspective = (fov, aspect, near, far) => { const f = 1 / Math.tan(fov / 2); return new Float32Array([f / aspect, 0, 0, 0, 0, f, 0, 0, 0, 0, (far + near) / (near - far), -1, 0, 0, (2 * far * near) / (near - far), 0]); };
const rotX = (a) => new Float32Array([1, 0, 0, 0, 0, Math.cos(a), Math.sin(a), 0, 0, -Math.sin(a), Math.cos(a), 0, 0, 0, 0, 1]);
const rotZ = (a) => new Float32Array([Math.cos(a), Math.sin(a), 0, 0, -Math.sin(a), Math.cos(a), 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]);
const translate = (x, y, z) => new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1]);

export default function init(root) {
    const canvas = $('[data-preview]', root);
    const stats = $('[data-stats]', root);
    const gl = canvas.getContext('webgl', { antialias: true });
    if (!gl) { showError(root, "Your browser can't show 3D graphics (WebGL is off or unsupported), so the model can't be displayed."); return; }

    const compile = (type, src) => { const s = gl.createShader(type); gl.shaderSource(s, src); gl.compileShader(s); return s; };
    const prog = gl.createProgram();
    gl.attachShader(prog, compile(gl.VERTEX_SHADER, VS));
    gl.attachShader(prog, compile(gl.FRAGMENT_SHADER, FS));
    gl.linkProgram(prog);
    gl.useProgram(prog);
    const loc = { p: gl.getAttribLocation(prog, 'p'), n: gl.getAttribLocation(prog, 'n'), mvp: gl.getUniformLocation(prog, 'mvp'), nm: gl.getUniformLocation(prog, 'nm'), c: gl.getUniformLocation(prog, 'c') };
    const posBuf = gl.createBuffer(); const normBuf = gl.createBuffer();
    gl.enable(gl.DEPTH_TEST);

    let model = null; // { count, center, radius }
    let yaw = -0.6; let pitch = -1.0; let zoom = 1;

    const draw = () => {
        const ratio = window.devicePixelRatio || 1;
        const w = canvas.clientWidth; const h = canvas.clientHeight;
        if (canvas.width !== Math.round(w * ratio)) { canvas.width = Math.round(w * ratio); canvas.height = Math.round(h * ratio); }
        gl.viewport(0, 0, canvas.width, canvas.height);
        gl.clearColor(0.95, 0.96, 0.97, 1);
        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        if (!model) return;
        const dist = (model.radius * 2.6) / zoom;
        const view = mul(translate(0, 0, -dist), mul(rotX(pitch), rotZ(yaw)));
        const mv = mul(view, translate(-model.center[0], -model.center[1], -model.center[2]));
        const mvp = mul(perspective(0.75, w / h, dist / 100, dist * 10), mv);
        gl.uniformMatrix4fv(loc.mvp, false, mvp);
        gl.uniformMatrix3fv(loc.nm, false, new Float32Array([mv[0], mv[1], mv[2], mv[4], mv[5], mv[6], mv[8], mv[9], mv[10]]));
        gl.uniform3fv(loc.c, [0.2, 0.55, 0.85]);
        gl.drawArrays(gl.TRIANGLES, 0, model.count * 3);
    };

    const load = (mesh) => {
        const s = stlStats(mesh);
        const normals = new Float32Array(mesh.count * 9);
        const p = mesh.positions;
        for (let i = 0; i < mesh.count; i++) {
            const o = i * 9;
            const ux = p[o + 3] - p[o]; const uy = p[o + 4] - p[o + 1]; const uz = p[o + 5] - p[o + 2];
            const vx = p[o + 6] - p[o]; const vy = p[o + 7] - p[o + 1]; const vz = p[o + 8] - p[o + 2];
            let nx = uy * vz - uz * vy; let ny = uz * vx - ux * vz; let nz = ux * vy - uy * vx;
            const len = Math.hypot(nx, ny, nz) || 1; nx /= len; ny /= len; nz /= len;
            for (let k = 0; k < 3; k++) { normals[o + k * 3] = nx; normals[o + k * 3 + 1] = ny; normals[o + k * 3 + 2] = nz; }
        }
        gl.bindBuffer(gl.ARRAY_BUFFER, posBuf); gl.bufferData(gl.ARRAY_BUFFER, p, gl.STATIC_DRAW);
        gl.enableVertexAttribArray(loc.p); gl.vertexAttribPointer(loc.p, 3, gl.FLOAT, false, 0, 0);
        gl.bindBuffer(gl.ARRAY_BUFFER, normBuf); gl.bufferData(gl.ARRAY_BUFFER, normals, gl.STATIC_DRAW);
        gl.enableVertexAttribArray(loc.n); gl.vertexAttribPointer(loc.n, 3, gl.FLOAT, false, 0, 0);
        model = { count: mesh.count, center: s.min.map((v, i) => (v + s.max[i]) / 2), radius: Math.max(1e-6, Math.hypot(...s.size) / 2) };
        zoom = 1;
        const f = (v) => v.toLocaleString(undefined, { maximumFractionDigits: 1 });
        const cm3 = s.volume / 1000;
        stats.replaceChildren(...[
            `Size: ${f(s.size[0])} × ${f(s.size[1])} × ${f(s.size[2])} (model units, usually mm)`,
            `${s.count.toLocaleString()} triangles, surface area ${f(s.area / 100)} cm²`,
            `Volume: ${f(cm3)} cm³, about ${f(cm3 * 1.24)} g if printed solid in PLA (1.24 g/cm³). Real prints with infill use less.`,
        ].map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
        draw();
    };

    setupDropzone($('[data-drop]', root), async ([file]) => {
        showError(root, '');
        try {
            if (file.size > 200 * 1024 * 1024) throw new Error('That file is over 200 MB, too big to open in a browser tab.');
            const mesh = parseStl(await file.arrayBuffer());
            if (!mesh.count) throw new Error('No triangles found in that file.');
            root.querySelector('[data-workspace]').hidden = false;
            load(mesh);
        } catch (error) { showError(root, error.message); }
    });

    let drag = null;
    canvas.addEventListener('pointerdown', (e) => { drag = { x: e.clientX, y: e.clientY }; canvas.setPointerCapture(e.pointerId); });
    canvas.addEventListener('pointermove', (e) => {
        if (!drag) return;
        yaw += (e.clientX - drag.x) * 0.01; pitch += (e.clientY - drag.y) * 0.01;
        pitch = Math.max(-Math.PI, Math.min(0, pitch));
        drag = { x: e.clientX, y: e.clientY };
        draw();
    });
    canvas.addEventListener('pointerup', () => { drag = null; });
    canvas.addEventListener('wheel', (e) => { e.preventDefault(); zoom = Math.max(0.2, Math.min(20, zoom * (e.deltaY < 0 ? 1.1 : 0.9))); draw(); }, { passive: false });
    root.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', () => { zoom = Math.max(0.2, Math.min(20, zoom * Number(b.dataset.zoom))); draw(); }));
    $('[data-reset]', root)?.addEventListener('click', () => { yaw = -0.6; pitch = -1.0; zoom = 1; draw(); });
    window.addEventListener('resize', draw);
}
