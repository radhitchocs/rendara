/**
 * Render docs/erd.mmd → docs/erd.svg & docs/erd.png memakai Mermaid (CDN) di Chrome headless.
 *   node scripts/erd/render.mjs [path-chrome]
 */
import { spawn } from 'node:child_process';
import { mkdtempSync, readFileSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';

const root = resolve(import.meta.dirname, '../..');
const chromePath = process.argv[2] ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const source = readFileSync(join(root, 'docs/erd.mmd'), 'utf8');
const work = mkdtempSync(join(tmpdir(), 'erd-'));
const html = join(work, 'erd.html');
writeFileSync(html, `<!doctype html><meta charset="utf-8"><body style="margin:0;background:#fff">
<div id="out"></div>
<script type="module">
import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@11.4.1/dist/mermaid.esm.min.mjs';
mermaid.initialize({ startOnLoad: false, theme: 'neutral', er: { layoutDirection: 'TB', useMaxWidth: false }, fontFamily: 'Helvetica, Arial, sans-serif' });
const { svg } = await mermaid.render('erd', ${JSON.stringify(source)});
document.getElementById('out').innerHTML = svg;
window.__done = true;
</script>`);

const port = 9444;
const chrome = spawn(chromePath, ['--headless=new', `--remote-debugging-port=${port}`, `--user-data-dir=${join(work, 'profile')}`, '--disable-gpu', 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let target;
for (let i = 0; i < 40 && !target; i += 1) {
    await sleep(250);
    try { target = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, { method: 'PUT' })).json(); } catch {}
}
const ws = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((r) => ws.addEventListener('open', r));
let id = 0; const pending = new Map();
ws.addEventListener('message', (e) => { const m = JSON.parse(e.data); if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); } });
const send = (method, params = {}) => new Promise((r) => { id += 1; pending.set(id, r); ws.send(JSON.stringify({ id, method, params })); });
const evaluate = async (expression) => (await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true })).result?.result?.value;

await send('Page.enable');
await send('Page.navigate', { url: `file://${html}` });
for (let i = 0; i < 60 && !(await evaluate('window.__done === true')); i += 1) await sleep(250);

const svg = await evaluate('document.querySelector("#out svg").outerHTML');
const size = await evaluate('(() => { const b = document.querySelector("#out svg").getBBox(); return { w: Math.ceil(b.width + 40), h: Math.ceil(b.height + 40) }; })()');
writeFileSync(join(root, 'docs/erd.svg'), svg);
await send('Emulation.setDeviceMetricsOverride', { width: size.w, height: size.h, deviceScaleFactor: 1.5, mobile: false });
const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
writeFileSync(join(root, 'docs/erd.png'), Buffer.from(shot.result.data, 'base64'));
console.log(`wrote docs/erd.svg & docs/erd.png (${size.w}×${size.h})`);
ws.close();
chrome.kill();
await sleep(800);
try { rmSync(work, { recursive: true, force: true }); } catch { /* profil Chrome masih ditutup */ }
