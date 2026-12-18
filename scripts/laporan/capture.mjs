// node capture.mjs <jobs.json> <outdir>
// jobs: [{ name, email|null, path, width, height, js?, wait? }] — logs in through the real form per job.
import { spawn } from 'node:child_process';
import { writeFileSync, readFileSync, mkdtempSync } from 'node:fs';
import { join } from 'node:path';
import { tmpdir } from 'node:os';

const [jobsFile, outdir] = process.argv.slice(2);
const BASE = process.env.BASE ?? 'https://sipinjam-fik.vercel.app';
const jobs = JSON.parse(readFileSync(jobsFile, 'utf8'));
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

for (const job of jobs) {
  const chrome = spawn('/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', ['--headless=new', '--remote-debugging-port=9333', `--user-data-dir=${mkdtempSync(join(process.env.SCRATCH ?? tmpdir(), 'c-'))}`, '--hide-scrollbars', 'about:blank'], { stdio: 'ignore' });
  let target;
  for (let i = 0; i < 60 && !target; i++) { await sleep(200); try { target = (await (await fetch('http://127.0.0.1:9333/json')).json()).find((t) => t.type === 'page'); } catch {} }
  const ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((r) => ws.addEventListener('open', r));
  let id = 0; const pending = new Map(); const errors = [];
  ws.addEventListener('message', (e) => {
    const m = JSON.parse(e.data);
    if (m.id && pending.has(m.id)) { pending.get(m.id)(m); pending.delete(m.id); }
    if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.exception?.description?.split('\n')[0] ?? m.params.exceptionDetails.text);
  });
  const send = (method, params = {}) => new Promise((r) => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
  const evaluate = async (expression) => (await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true })).result?.result?.value;
  await send('Runtime.enable'); await send('Page.enable');
  const mobile = job.width < 600;
  await send('Emulation.setDeviceMetricsOverride', { width: job.width, height: job.height, deviceScaleFactor: 2, mobile });
  if (mobile) await send('Emulation.setTouchEmulationEnabled', { enabled: true });

  await send('Page.navigate', { url: `${BASE}/panduan` }); await sleep(1500);
  await evaluate(job.keepOnboarding ? "localStorage.removeItem('sipinjam.onboarding.v1'); localStorage.setItem('isOpen', JSON.stringify(window.innerWidth >= 1024))" : "localStorage.setItem('sipinjam.onboarding.v1','done'); localStorage.setItem('isOpen', JSON.stringify(window.innerWidth >= 1024))");
  if (job.email) {
    await send('Page.navigate', { url: `${BASE}/masuk` }); await sleep(1500);
    await evaluate(`document.getElementById('email').value=${JSON.stringify(job.email)}; document.getElementById('password').value='password'; document.querySelector('form[action$="/masuk"]').submit(); 'ok'`);
    await sleep(3000);
  }
  await send('Page.navigate', { url: `${BASE}${job.path}` }); await sleep(job.wait ?? 3500);
  if (job.js) { const v = await evaluate(job.js); await sleep(job.after ?? 1500); if (v !== undefined) console.log('  js:', JSON.stringify(v)); }
  const where = await evaluate('location.pathname + location.search');
  const shot = await send('Page.captureScreenshot', { format: 'png' });
  writeFileSync(join(outdir, `${job.name}.png`), Buffer.from(shot.result.data, 'base64'));
  console.log(`${job.name} ← ${where}${errors.length ? ' | ERR ' + errors.join('; ') : ''}`);
  ws.close(); chrome.kill(); await sleep(800);
}
