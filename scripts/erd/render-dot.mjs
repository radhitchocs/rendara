// node render_dot.mjs <in.dot> <out.png> <scale> : Graphviz (viz.js WASM) di Chrome headless
import { spawn } from 'node:child_process';
import { mkdtempSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { tmpdir } from 'node:os';
const [input, output, scale = '2'] = process.argv.slice(2);
const work = mkdtempSync(join(process.env.SCRATCH ?? tmpdir(), 'gv-'));
const html = join(work, 'erd.html');
writeFileSync(html, `<!doctype html><meta charset="utf-8"><body style="margin:0;background:#fff">
<div id="out"></div>
<script type="module">
import { instance } from 'https://cdn.jsdelivr.net/npm/@viz-js/viz@3.4.0/+esm';
const viz = await instance();
const svg = viz.renderSVGElement(${JSON.stringify(readFileSync(input, 'utf8'))});
document.getElementById('out').appendChild(svg);
window.__done = true;
</script>`);
const chrome = spawn('/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', ['--headless=new', '--remote-debugging-port=9333', '--allow-file-access-from-files', `--user-data-dir=${join(work, 'p')}`, 'about:blank'], { stdio: 'ignore' });
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
let t; for (let i = 0; i < 60 && !t; i++) { await sleep(200); try { t = (await (await fetch('http://127.0.0.1:9333/json')).json()).find((x) => x.type === 'page'); } catch {} }
const ws = new WebSocket(t.webSocketDebuggerUrl); await new Promise((r) => ws.addEventListener('open', r));
let id = 0; const p = new Map(); const errs = [];
ws.addEventListener('message', (e) => { const m = JSON.parse(e.data); if (m.id && p.has(m.id)) { p.get(m.id)(m); p.delete(m.id); } if (m.method === 'Runtime.exceptionThrown') errs.push(m.params.exceptionDetails.exception?.description); });
const send = (method, params = {}) => new Promise((r) => { const i = ++id; p.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async (expression) => (await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true })).result?.result?.value;
await send('Runtime.enable'); await send('Page.enable'); await send('Page.navigate', { url: 'file://' + html });
for (let i = 0; i < 80 && !(await ev('window.__done === true')); i++) await sleep(250);
if (errs.length) console.log('ERR', errs.join('\n'));
const size = await ev('(() => { const b = document.querySelector("#out svg").getBoundingClientRect(); return { w: Math.ceil(b.width), h: Math.ceil(b.height) }; })()');
writeFileSync(output.replace(/\.png$/, '.svg'), await ev('document.querySelector("#out svg").outerHTML'));
await send('Emulation.setDeviceMetricsOverride', { width: size.w, height: size.h, deviceScaleFactor: Number(scale), mobile: false });
await sleep(300);
const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true });
writeFileSync(output, Buffer.from(shot.result.data, 'base64'));
console.log(output.split('/').pop(), size.w + 'x' + size.h, 'ratio', (size.w / size.h).toFixed(2));
ws.close(); chrome.kill();
