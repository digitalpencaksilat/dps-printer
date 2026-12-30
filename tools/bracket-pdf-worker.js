#!/usr/bin/env node
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const { randomUUID } = require('node:crypto');
const { pathToFileURL, fileURLToPath } = require('node:url');
const { chromium } = require('playwright');
const { PDFDocument } = require('pdf-lib');
const JSZip = require('jszip');

const repoRoot = path.resolve(__dirname, '..');
const JOB_ID = /^[a-f0-9]{32}$/;
const PART_FILE = /^part-[0-9]{4,}\.html$/;
const now = () => Math.floor(Date.now() / 1000);
const readJson = file => JSON.parse(fs.readFileSync(file, 'utf8'));
function atomicJson(file, value) {
  const tmp = `${file}.${randomUUID()}.tmp`;
  fs.writeFileSync(tmp, JSON.stringify(value), { mode: 0o660, flag: 'wx' });
  try { fs.renameSync(tmp, file); } finally { fs.rmSync(tmp, { force: true }); }
}
function regularFile(file) {
  if (!fs.lstatSync(file).isFile()) throw new Error(`Not a regular file: ${file}`);
}
function validateManifest(manifest, id) {
  if (!manifest || !JOB_ID.test(id) || manifest.version !== 1 || manifest.id !== id ||
      (manifest.kind === 'sertifikat'
        ? !((Number.isSafeInteger(manifest.owner_admin_id) && manifest.owner_admin_id > 0) ||
            (typeof manifest.owner_admin_id === 'string' && /^[1-9][0-9]*$/.test(manifest.owner_admin_id)))
        : !['string', 'number'].includes(typeof manifest.owner)) ||
      !Number.isInteger(manifest.created_at) || manifest.created_at < 0 ||
      !Array.isArray(manifest.parts) || !manifest.parts.length) {
    throw new Error('Invalid manifest header or empty parts');
  }
  const seen = new Set();
  for (const part of manifest.parts) {
    if (!part || typeof part.file !== 'string' || !PART_FILE.test(part.file) || typeof part.label !== 'string' || seen.has(part.file)) {
      throw new Error('Invalid or duplicate manifest part');
    }
    if (manifest.kind === 'sertifikat' && (!['tanding', 'seni'].includes(part.jenis) ||
        ![part.participant, part.contingent].every(name => typeof name === 'string' && name.trim()))) {
      throw new Error('Invalid certificate part');
    }
    seen.add(part.file);
  }
  if (manifest.base_url !== undefined) {
    const url = new URL(manifest.base_url);
    if (!['http:', 'https:'].includes(url.protocol) || !['localhost', '127.0.0.1'].includes(url.hostname) || url.username || url.password) {
      throw new Error('base_url must use localhost or 127.0.0.1');
    }
  }
  return manifest;
}
function within(parent, child) {
  const rel = path.relative(parent, child);
  return rel !== '..' && !rel.startsWith(`..${path.sep}`) && !path.isAbsolute(rel);
}
function resolveMissing(dir) {
  try { return fs.realpathSync(dir); }
  catch (error) {
    if (error.code !== 'ENOENT' || path.dirname(dir) === dir) throw error;
    // A dangling symlink is not a missing directory we can safely create.
    if (fs.lstatSync(dir, { throwIfNoEntry: false })) throw error;
    return path.join(resolveMissing(path.dirname(dir)), path.basename(dir));
  }
}
const localCertificateStorage = path.join(repoRoot, 'uploads/sertifikat-generate');
const certificateDenyWeb = '<IfModule authz_core_module>\nRequire all denied\n</IfModule>\n<IfModule !authz_core_module>\nDeny from all\n</IfModule>\n';

function certificateStorage(configured, queue) {
  const requested = path.resolve(configured);
  const storage = resolveMissing(requested);
  if (requested === localCertificateStorage && storage === path.join(fs.realpathSync(repoRoot), 'uploads/sertifikat-generate') &&
      !within(queue, storage) && !within(storage, queue)) {
    const deny = path.join(storage, '.htaccess');
    regularFile(deny);
    if (fs.readFileSync(deny, 'utf8') !== certificateDenyWeb) throw new Error('Certificate storage requires its Apache access deny rule');
    return storage;
  }
  const web = fs.realpathSync(path.dirname(repoRoot));
  if ([requested, storage].some(dir => within(web, dir) || within(dir, web) ||
      within(queue, dir) || within(dir, queue))) {
    throw new Error('Certificate storage must be separate from the web and queue directories');
  }
  fs.mkdirSync(storage, { recursive: true, mode: 0o770 });
  return storage;
}
function uniqueName(display, used, extension = '', limit = 55) {
  let stem = Array.from(display.normalize('NFC').replace(/[<>:"/\\|?*\p{Cc}\p{Cf}]/gu, '_')
    .trim().replace(/^[. ]+|[. ]+$/g, '')).slice(0, limit).join('').replace(/[. ]+$/, '');
  if (!stem) stem = 'Unnamed';
  if (/^(con|prn|aux|nul|com[0-9\u00b9\u00b2\u00b3]|lpt[0-9\u00b9\u00b2\u00b3])(?:\.|$)/i.test(stem)) stem = `_${stem}`;
  let name = `${stem}${extension}`;
  for (let suffix = 2; used.has(name.toUpperCase()); suffix++) name = `${stem}-${suffix}${extension}`;
  used.add(name.toUpperCase());
  return name;
}

async function renderCertificates({ browser, dir, manifest, timeout, storage, checkStopping, progress }) {
  const destination = path.join(storage, manifest.id);
  const requireNewDestination = () => {
    if (fs.lstatSync(destination, { throwIfNoEntry: false })) throw new Error('Certificate result already exists');
  };
  requireNewDestination();
  const staging = fs.mkdtempSync(path.join(storage, `.building-${manifest.id}-`));
  try {
    const zip = new JSZip();
    const folders = new Map();
    const usedFolders = new Set();
    const files = [];
    for (const part of manifest.parts) {
      checkStopping();
      const pdf = await renderPart(browser, dir, part, timeout, true);
      if (!folders.has(part.contingent)) {
        folders.set(part.contingent, { folder: uniqueName(part.contingent, usedFolders), used: new Set() });
      }
      const { folder, used } = folders.get(part.contingent);
      const id = files.length + 1;
      const participant = uniqueName(part.participant, new Set()).replace(/\s+/g, '-');
      const contingent = folder.replace(/\s+/g, '-');
      const jenis = part.jenis === 'tanding' ? 'Tanding' : 'Seni';
      const name = uniqueName(`Sertifikat-${contingent}-${participant}-${jenis}`, used, '.pdf', 130);
      fs.writeFileSync(path.join(staging, `${id}.pdf`), pdf, { mode: 0o660 });
      zip.file(`${folder}/${name}`, pdf);
      files.push({ id, name, folder, participant: part.participant, contingent: part.contingent, jenis: part.jenis });
      progress(part);
    }
    checkStopping();
    const archive = await zip.generateAsync({ type: 'nodebuffer' });
    checkStopping();
    fs.writeFileSync(path.join(staging, 'result.zip'), archive, { mode: 0o660 });
    atomicJson(path.join(staging, 'result.json'), { owner_admin_id: manifest.owner_admin_id, files });
    fs.chmodSync(staging, 0o770);
    requireNewDestination();
    fs.renameSync(staging, destination);
  } finally {
    fs.rmSync(staging, { recursive: true, force: true });
  }
}
function allowedUrl(value, jobDir) {
  try {
    const url = new URL(value);
    if (['data:', 'about:'].includes(url.protocol)) return true;
    if (['http:', 'https:'].includes(url.protocol)) {
      return ['localhost', '127.0.0.1'].includes(url.hostname) && !url.username && !url.password;
    }
    if (url.protocol !== 'file:') return false;
    const file = fs.realpathSync(fileURLToPath(url));
    const relative = path.relative(fs.realpathSync(jobDir), file);
    return relative !== '' && !relative.startsWith(`..${path.sep}`) && relative !== '..' && !path.isAbsolute(relative);
  } catch { return false; }
}

async function renderPart(browser, jobDir, part, timeout, preservePageMargins = false) {
  const context = await browser.newContext({ serviceWorkers: 'block' });
  const errors = [];
  try {
    await context.route('**/*', async route => {
      const url = route.request().url();
      if (!allowedUrl(url, jobDir)) {
        errors.push(`Blocked non-local or unsafe asset: ${url}`);
        await route.abort();
      } else await route.continue();
    });
    // WebSockets are not covered by HTTP routing.
    await context.routeWebSocket('**/*', socket => {
      errors.push(`Blocked WebSocket: ${socket.url()}`);
      socket.close();
    });
    const page = await context.newPage();
    page.setDefaultTimeout(timeout);
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
    page.on('requestfailed', request => errors.push(`Asset request failed: ${request.url()}`));
    page.on('response', response => { if (response.status() >= 400) errors.push(`Asset HTTP ${response.status()}: ${response.url()}`); });
    await page.emulateMedia({ media: 'print' });
    await page.goto(pathToFileURL(path.join(jobDir, part.file)).href, { waitUntil: 'load', timeout });
    await page.waitForFunction(() => window.__bracketPdfReady === true || Boolean(window.__bracketPdfError), null, { timeout });
    const renderError = await page.evaluate(() => window.__bracketPdfError || null);
    if (renderError) throw new Error(String(renderError));
    await page.waitForFunction(() => Array.from(document.images).every(image => image.complete) &&
      (!document.fonts || document.fonts.status === 'loaded'), null, { timeout });
    const missing = await page.evaluate(() => Array.from(document.images)
      .filter(image => !image.naturalWidth).map(image => image.currentSrc || image.src));
    errors.push(...missing.map(url => `Missing image: ${url}`));
    if (errors.length) throw new Error(errors.join('; '));
    // Brackets use full-bleed pages; score sheets retain their CSS print margins.
    if (!preservePageMargins) {
      await page.addStyleTag({ content: '@page { margin: 0 !important; } @media print { html, body { margin: 0 !important; } }' });
    }
    // Refit after final print rules and assets, rather than relying on earlier layout.
    await page.evaluate(() => {
      if (document.querySelector('[data-seni-print-page]')) window.BracketPrintEnhancer.enhanceForPrint();
    });
    const pdf = await page.pdf({ format: 'A4', landscape: true, margin: { top: '0', right: '0', bottom: '0', left: '0' }, preferCSSPageSize: true, printBackground: true, timeout });
    if (errors.length) throw new Error(errors.join('; '));
    return pdf;
  } catch (error) {
    throw new Error(`${part.file} (${part.label}): ${error.message}${errors.length ? `; ${errors.join('; ')}` : ''}`);
  } finally { await context.close(); }
}

async function runWorker({ root = path.resolve(repoRoot, 'application/cache/bracket_pdf_jobs'), poll = 1000, timeout = 60000, once = false,
  storage = process.env.DPS_CERTIFICATE_STORAGE || localCertificateStorage } = {}) {
  process.umask(0o007);
  fs.mkdirSync(root, { recursive: true, mode: 0o770 });
  root = fs.realpathSync(root);
  const lock = path.join(root, '.worker-lock');
  try { fs.mkdirSync(lock); } catch (error) {
    if (error.code !== 'EEXIST') throw error;
    // Never steal a lock on age alone: a stalled renderer may still be alive.
    const owner = readJson(path.join(lock, 'owner.json'));
    if (owner.hostname !== os.hostname() || !Number.isInteger(owner.pid) || owner.pid <= 0) throw new Error('Worker lock requires manual inspection');
    try { process.kill(owner.pid, 0); throw new Error('Another worker is running'); }
    catch (probe) { if (probe.code !== 'ESRCH') throw probe; }
    fs.rmSync(lock, { recursive: true });
    fs.mkdirSync(lock);
  }
  atomicJson(path.join(lock, 'owner.json'), { pid: process.pid, hostname: os.hostname() });
  let stopping = false;
  let browser;
  const stop = () => { stopping = true; };
  process.on('SIGINT', stop);
  process.on('SIGTERM', stop);
  const heartbeat = () => atomicJson(path.join(root, 'worker.json'), { updated_at: now(), pid: process.pid });
  heartbeat();
  const timer = setInterval(heartbeat, 5000);
  try {
    do {
      for (const entry of fs.readdirSync(root, { withFileTypes: true }).sort((a, b) => a.name.localeCompare(b.name))) {
        if (stopping) break;
        if (!entry.isDirectory() || !JOB_ID.test(entry.name)) continue;
        const dir = path.join(root, entry.name);
        const statusFile = path.join(dir, 'status.json');
        let status;
        try { regularFile(statusFile); status = readJson(statusFile); } catch { continue; }
        if (['completed', 'failed'].includes(status.state)) {
          if (Number.isInteger(status.updated_at) && now() - status.updated_at > 86400) fs.rmSync(dir, { recursive: true });
          continue;
        }
        const claim = path.join(dir, '.claim');
        const report = (state, completed, total, message) => atomicJson(statusFile, { state, completed, total, message, updated_at: now() });
        if (fs.existsSync(claim)) {
          // Exclusive root ownership proves the previous compliant worker is gone.
          report('failed', Number.isInteger(status.completed) ? status.completed : 0, Number.isInteger(status.total) ? status.total : 0, 'Abandoned worker claim; create a new job to retry');
          continue;
        }
        if (status.state !== 'queued') continue;
        fs.mkdirSync(claim);
        let completed = 0;
        let total = 0;
        try {
          regularFile(path.join(dir, 'manifest.json'));
          const manifest = validateManifest(readJson(path.join(dir, 'manifest.json')), entry.name);
          total = manifest.parts.length;
          for (const part of manifest.parts) regularFile(path.join(dir, part.file));
          const certificate = manifest.kind === 'sertifikat';
          let certificateDir;
          if (certificate) {
            regularFile(path.join(dir, 'certificate-background.png'));
            certificateDir = certificateStorage(storage, root);
          }
          report('processing', completed, total, 'Starting PDF rendering');
          if (!browser || !browser.isConnected()) browser = await chromium.launch({ headless: true });
          const checkStopping = () => {
            if (stopping) throw new Error('Worker shutdown interrupted job; create a new job to retry');
          };
          const progress = part => report('processing', ++completed, total, `Rendered ${part.label}`);
          if (certificate) {
            await renderCertificates({ browser, dir, manifest, timeout, storage: certificateDir, checkStopping, progress });
            report('completed', completed, total, 'Certificate PDFs and ZIP ready');
            continue;
          }
          const merged = await PDFDocument.create();
          for (const part of manifest.parts) {
            checkStopping();
            const source = await PDFDocument.load(await renderPart(browser, dir, part, timeout, ['nilai_tanding', 'nilai_seni'].includes(manifest.kind)));
            for (const page of await merged.copyPages(source, source.getPageIndices())) merged.addPage(page);
            progress(part);
          }
          fs.writeFileSync(path.join(dir, 'result.pdf.tmp'), await merged.save(), { mode: 0o660 });
          fs.renameSync(path.join(dir, 'result.pdf.tmp'), path.join(dir, 'result.pdf'));
          report('completed', completed, total, 'PDF ready');
        } catch (error) {
          report('failed', completed, total, error.message);
          console.error(`${entry.name}: ${error.message}`);
        }
      }
      if (!once && !stopping) await new Promise(resolve => setTimeout(resolve, poll));
    } while (!once && !stopping);
  } finally {
    clearInterval(timer);
    if (browser) await browser.close();
    fs.rmSync(path.join(root, 'worker.json'), { force: true });
    fs.rmSync(lock, { recursive: true });
    process.off('SIGINT', stop);
    process.off('SIGTERM', stop);
  }
}

if (require.main === module) {
  const options = {};
  for (let i = 2; i < process.argv.length; i++) {
    const flag = process.argv[i];
    if (flag === '--once') options.once = true;
    else if (['--root', '--poll-ms', '--timeout-ms'].includes(flag)) {
      const value = process.argv[++i];
      if (!value) throw new Error(`Missing value for ${flag}`);
      if (flag === '--root') options.root = path.resolve(value);
      else {
        if (!/^\d+$/.test(value) || Number(value) < 1) throw new Error(`Invalid ${flag}`);
        options[flag === '--poll-ms' ? 'poll' : 'timeout'] = Number(value);
      }
    } else throw new Error(`Unknown option: ${flag}`);
  }
  runWorker(options).catch(error => { console.error(error.message); process.exitCode = 1; });
}
module.exports = { validateManifest, allowedUrl, runWorker, renderPart };
