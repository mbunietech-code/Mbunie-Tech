/**
 * LOCAL DEVELOPMENT ONLY. A throwaway stand-in for the backend so the dashboard
 * can be used before the real API exists. Data lives in memory and is lost on
 * restart. It listens on this machine only. Never deploy it.
 */
import { randomBytes } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { createServer } from 'node:http';

const read = (path) => JSON.parse(readFileSync(new URL(path, import.meta.url), 'utf8'));
const schema = read('./schema.json');
const defaults = read('../../backend/database/content/default-site.json');
const content = structuredClone(defaults);
const history = {};
const uploads = new Map();
const sessions = new Set();
const activity = [];
let password = 'demo-password';
let nextId = 1;

const me = { id: 1, name: 'Demo Admin', email: 'admin@example.test', permissions: ['website.manage', 'messages.view', 'messages.manage', 'users.view', 'users.manage', 'roles.manage'] };
const roles = [{ id: 1, name: 'System administrator' }, { id: 2, name: 'Marketing' }];
const users = [{ id: 1, name: me.name, email: me.email, status: 'active', roles: [roles[0]], lastLoginAt: new Date().toISOString() }];
const messages = [{ id: 1, name: 'Sample Visitor', email: 'visitor@example.test', service: 'Web Application Development', message: 'This is sample data from the mock server.', status: 'new', notes: null, createdAt: new Date().toISOString() }];
const applications = [{ id: 1, name: 'Sample Applicant', email: 'applicant@example.test', phone: '+255 700 000 000', role: 'Engineering', portfolio: 'https://github.com/example', message: 'This is a sample application stored by the mock server.', status: 'new', notes: null, cvName: 'sample-cv.pdf', createdAt: new Date().toISOString() }];
const ideas = [{ id: 1, name: 'Sample Founder', email: 'founder@example.test', phone: null, category: 'Product idea', title: 'Smart water meter alerts', description: 'This is a sample idea stored by the mock server.', status: 'new', notes: null, attachmentName: 'concept-note.pdf', createdAt: new Date().toISOString() }];
let nextApplicationId = 2;
let nextIdeaId = 2;

const field = (raw, name) => {
  const text = raw.toString('utf8');
  const start = text.indexOf(`name="${name}"`);
  if (start < 0) return '';
  const after = text.indexOf('\r\n\r\n', start);
  if (after < 0) return '';
  const end = text.indexOf('\r\n--', after + 4);
  return text.slice(after + 4, end < 0 ? undefined : end);
};
const fileName = (raw, name) => {
  const m = raw.toString('utf8').match(new RegExp(`name="${name}"; filename="([^"]*)"`));
  return m?.[1] ?? '';
};

const log = (action) => activity.unshift({ id: nextId++, action, user: me.name, createdAt: new Date().toISOString() });
const paged = (list, page = 1) => ({ data: list.slice((page - 1) * 20, page * 20), meta: { currentPage: page, lastPage: Math.max(1, Math.ceil(list.length / 20)), total: list.length } });
const envelope = (key) => ({ key, data: content[key], updatedAt: history[key]?.[0]?.createdAt ?? null, updatedBy: history[key] ? me.name : null });

function validate(fields, data, path, errors) {
  for (const [name, f] of Object.entries(fields)) {
    const value = data?.[name];
    const at = `${path}.${name}`;
    if (f.type === 'group') validate(f.fields, value, at, errors);
    else if (f.type === 'list') (value ?? []).forEach((item, i) => validate(f.fields, item, `${at}.${i}`, errors));
    else if (f.type === 'slug' && !value) {
      const slug = String(data[f.from] ?? '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
      if (slug) data[name] = slug; else errors[at] = [`${f.label} is required.`];
    } else if (f.required && String(value ?? '').trim() === '') errors[at] = [`${f.label} is required.`];
  }
}

function save(key, data, note = null) {
  (history[key] ??= []).unshift({ id: nextId++, createdAt: new Date().toISOString(), user: me.name, note, data: content[key] });
  history[key].length = Math.min(history[key].length, 30);
  content[key] = data;
  log(`website.published (${key})`);
}

createServer(async (req, res) => {
  const url = new URL(req.url, 'http://localhost');
  const send = (status, body, headers = {}) => {
    res.writeHead(status, { 'Content-Type': 'application/json', ...headers });
    res.end(body === undefined ? '' : JSON.stringify(body));
  };

  const chunks = [];
  let size = 0;
  for await (const chunk of req) {
    if ((size += chunk.length) > 4 * 1024 * 1024) return send(413, { message: 'Too large.' });
    chunks.push(chunk);
  }
  const raw = Buffer.concat(chunks);
  let body = {};
  if (req.headers['content-type']?.startsWith('application/json')) {
    try { body = JSON.parse(raw.toString() || '{}'); } catch { return send(400, { message: 'Bad JSON.' }); }
  }

  const cookies = Object.fromEntries((req.headers.cookie ?? '').split(';').map((c) => c.trim().split('=')));
  const route = `${req.method} ${url.pathname}`;
  let m;

  if (route === 'GET /api/site') return send(200, { ...content, products: { ...content.products, items: content.products.items.filter((p) => p.published) } });
  if (route === 'POST /api/contact') {
    messages.unshift({ id: nextId++, name: String(body.name), email: String(body.email), service: String(body.service), message: String(body.message), status: 'new', notes: null, createdAt: new Date().toISOString() });
    return send(201, { received: true });
  }
  if (route === 'POST /api/careers/apply') {
    if (!content.careers?.enabled) return send(404, { message: 'Applications are closed.' });
    const name = field(raw, 'name');
    const email = field(raw, 'email');
    const cvName = fileName(raw, 'cv');
    if (name.length < 2 || !email || !cvName) return send(422, { message: 'Check the highlighted fields.', errors: { cv: ['Attach your CV as a PDF, DOC or DOCX file up to 5 MB.'] } });
    if (!field(raw, 'website')) {
      applications.unshift({ id: nextApplicationId++, name, email, phone: field(raw, 'phone') || null, role: field(raw, 'role'), portfolio: field(raw, 'portfolio') || null, message: field(raw, 'message'), status: 'new', notes: null, cvName, createdAt: new Date().toISOString() });
    }
    return send(201, { received: true });
  }
  if (route === 'POST /api/ideas/submit') {
    if (!content.ideas?.enabled) return send(404, { message: 'Idea submissions are closed.' });
    const name = field(raw, 'name');
    const email = field(raw, 'email');
    const title = field(raw, 'title');
    const description = field(raw, 'description');
    if (name.length < 2 || !email || title.length < 3 || description.length < 30) return send(422, { message: 'Check the highlighted fields.', errors: { description: ['Describe the idea in a few sentences.'] } });
    if (!field(raw, 'website')) {
      ideas.unshift({ id: nextIdeaId++, name, email, phone: field(raw, 'phone') || null, category: field(raw, 'category'), title, description, status: 'new', notes: null, attachmentName: fileName(raw, 'attachment') || null, createdAt: new Date().toISOString() });
    }
    return send(201, { received: true });
  }
  if (req.method === 'GET' && (m = url.pathname.match(/^\/uploads\/([a-f0-9]+\.\w+)$/)) && uploads.has(m[1])) {
    const file = uploads.get(m[1]);
    res.writeHead(200, { 'Content-Type': file.type, 'X-Content-Type-Options': 'nosniff' });
    return res.end(file.data);
  }
  if (route === 'GET /api/admin/csrf') return send(204, undefined, { 'Set-Cookie': `XSRF-TOKEN=${randomBytes(16).toString('hex')}; Path=/; SameSite=Lax` });
  if (!url.pathname.startsWith('/api/admin/')) return send(404, { message: 'Not found.' });
  if (req.method !== 'GET' && (!cookies['XSRF-TOKEN'] || req.headers['x-xsrf-token'] !== cookies['XSRF-TOKEN'])) return send(419, { message: 'CSRF token mismatch.' });
  if (route === 'POST /api/admin/login') {
    if (body.email !== me.email || body.password !== password) return send(422, { errors: { email: ['These details do not match an active account.'] } });
    const id = randomBytes(24).toString('hex');
    sessions.add(id);
    return send(200, { user: me }, { 'Set-Cookie': `mock_session=${id}; Path=/; HttpOnly; SameSite=Lax` });
  }
  if (!sessions.has(cookies.mock_session)) return send(401, { message: 'Unauthenticated.' });

  if (route === 'GET /api/admin/me') return send(200, { user: me });
  if (route === 'POST /api/admin/logout') { sessions.delete(cookies.mock_session); return send(204); }
  if (route === 'PUT /api/admin/password') {
    if (body.current_password !== password) return send(422, { errors: { current_password: ['The current password is wrong.'] } });
    if (String(body.password).length < 12 || body.password !== body.password_confirmation) return send(422, { errors: { password: ['Use at least 12 characters and repeat it exactly.'] } });
    password = body.password;
    return send(204);
  }
  if (route === 'GET /api/admin/overview') return send(200, {
    counts: { newMessages: messages.filter((x) => x.status === 'new').length, newApplications: applications.filter((x) => x.status === 'new').length, newIdeas: ideas.filter((x) => x.status === 'new').length, services: content.services.items.length, projects: content.projects.items.length, products: content.products.items.length },
    recentMessages: messages.slice(0, 5), recentActivity: activity.slice(0, 10),
  });
  if (route === 'GET /api/admin/schema') return send(200, schema);

  if ((m = url.pathname.match(/^\/api\/admin\/content\/(\w+)(?:\/(versions|reset)(?:\/(\d+)\/restore)?)?$/))) {
    const [, key, action, version] = m;
    if (!Object.hasOwn(schema.sections, key)) return send(404, { message: 'Unknown section.' });
    if (req.method === 'GET' && !action) return send(200, envelope(key));
    if (req.method === 'GET' && action === 'versions') return send(200, { versions: (history[key] ?? []).map(({ data, ...v }) => v) });
    if (req.method === 'PUT' && !action) {
      const errors = {};
      validate(schema.sections[key].fields, body.data, 'data', errors);
      if (Object.keys(errors).length) return send(422, { message: 'Check the highlighted fields.', errors });
      save(key, body.data);
      return send(200, envelope(key));
    }
    if (req.method === 'POST' && action === 'reset') { save(key, structuredClone(defaults[key]), 'Reset to original'); return send(200, envelope(key)); }
    if (req.method === 'POST' && version) {
      const found = history[key]?.find((v) => v.id === Number(version));
      if (!found) return send(404, { message: 'Version not found.' });
      save(key, structuredClone(found.data), 'Restored an earlier version');
      return send(200, envelope(key));
    }
  }

  if (route === 'POST /api/admin/media') {
    const boundary = req.headers['content-type']?.match(/boundary=(.+)$/)?.[1];
    const start = raw.indexOf('\r\n\r\n');
    const type = raw.subarray(0, start).toString().match(/Content-Type: (image\/(png|jpeg|webp))/i);
    if (!boundary || start < 0 || !type) return send(422, { errors: { file: ['Upload a PNG, JPG or WebP picture.'] } });
    const data = raw.subarray(start + 4, raw.lastIndexOf(`\r\n--${boundary}`));
    const name = `${randomBytes(12).toString('hex')}.${type[2].toLowerCase()}`;
    uploads.set(name, { type: type[1].toLowerCase(), data });
    log('website.picture_uploaded');
    return send(201, { url: `/uploads/${name}` });
  }

  const status = url.searchParams.get('status');
  const q = (url.searchParams.get('q') ?? '').toLowerCase();
  const page = Math.max(1, Number(url.searchParams.get('page')) || 1);
  const matching = () => messages.filter((x) => (status ? x.status === status : x.status !== 'spam') && `${x.name} ${x.email} ${x.message}`.toLowerCase().includes(q));
  if (route === 'GET /api/admin/messages') return send(200, paged(matching(), page));
  if (route === 'GET /api/admin/messages/export') {
    const cell = (v) => `"${String(v ?? '').replace(/^[=+\-@]/, "'$&").replaceAll('"', '""')}"`;
    res.writeHead(200, { 'Content-Type': 'text/csv', 'Content-Disposition': 'attachment; filename="website-messages.csv"' });
    return res.end(matching().map((x) => [x.createdAt, x.name, x.email, x.service, x.status, x.message].map(cell).join(',')).join('\n'));
  }
  if (req.method === 'PUT' && (m = url.pathname.match(/^\/api\/admin\/messages\/(\d+)$/))) {
    const found = messages.find((x) => x.id === Number(m[1]));
    if (!found) return send(404, { message: 'Not found.' });
    Object.assign(found, { status: body.status, notes: body.notes || null });
    log('message.updated');
    return send(200, found);
  }

  if (route === 'GET /api/admin/applications') {
    const matching = applications.filter((x) => (status ? x.status === status : x.status !== 'spam') && `${x.name} ${x.email} ${x.role} ${x.message}`.toLowerCase().includes(q));
    return send(200, paged(matching, page));
  }
  if (req.method === 'GET' && (m = url.pathname.match(/^\/api\/admin\/applications\/(\d+)\/cv$/))) {
    const found = applications.find((x) => x.id === Number(m[1]));
    if (!found) return send(404, { message: 'Not found.' });
    res.writeHead(200, { 'Content-Type': 'application/pdf', 'Content-Disposition': `attachment; filename="${found.cvName || 'cv.pdf'}"` });
    return res.end(`Mock CV file for ${found.name}`);
  }
  if (req.method === 'PUT' && (m = url.pathname.match(/^\/api\/admin\/applications\/(\d+)$/))) {
    const found = applications.find((x) => x.id === Number(m[1]));
    if (!found) return send(404, { message: 'Not found.' });
    Object.assign(found, { status: body.status, notes: body.notes || null });
    log('application.updated');
    return send(200, found);
  }

  if (route === 'GET /api/admin/ideas') {
    const matching = ideas.filter((x) => (status ? x.status === status : x.status !== 'spam') && `${x.name} ${x.email} ${x.category} ${x.title} ${x.description}`.toLowerCase().includes(q));
    return send(200, paged(matching, page));
  }
  if (req.method === 'GET' && (m = url.pathname.match(/^\/api\/admin\/ideas\/(\d+)\/attachment$/))) {
    const found = ideas.find((x) => x.id === Number(m[1]));
    if (!found) return send(404, { message: 'Not found.' });
    res.writeHead(200, { 'Content-Type': 'application/pdf', 'Content-Disposition': `attachment; filename="${found.attachmentName || 'attachment.pdf'}"` });
    return res.end(`Mock attachment for ${found.title}`);
  }
  if (req.method === 'PUT' && (m = url.pathname.match(/^\/api\/admin\/ideas\/(\d+)$/))) {
    const found = ideas.find((x) => x.id === Number(m[1]));
    if (!found) return send(404, { message: 'Not found.' });
    Object.assign(found, { status: body.status, notes: body.notes || null });
    log('idea.updated');
    return send(200, found);
  }

  if (route === 'GET /api/admin/roles') return send(200, { data: roles });
  if (route === 'GET /api/admin/users') return send(200, paged(users.filter((u) => `${u.name} ${u.email}`.toLowerCase().includes(q)), page));
  const link = () => `${req.headers.origin ?? 'http://localhost:4200'}/invitation/mock-${randomBytes(8).toString('hex')}`;
  if (route === 'POST /api/admin/users') {
    if (users.some((u) => u.email === body.email)) return send(422, { errors: { email: ['That email already has an account.'] } });
    const user = { id: nextId++, name: String(body.name), email: String(body.email), status: 'invited', roles: [], lastLoginAt: null };
    users.push(user);
    log('user.invited');
    return send(201, { user, inviteLink: link() });
  }
  if ((m = url.pathname.match(/^\/api\/admin\/users\/(\d+)\/(status|roles|invite)$/))) {
    const user = users.find((u) => u.id === Number(m[1]));
    if (!user) return send(404, { message: 'Not found.' });
    if (req.method === 'POST' && m[2] === 'invite') return send(200, { inviteLink: link() });
    if (user.id === me.id) return send(403, { message: 'You cannot change your own account.' });
    if (req.method === 'PUT' && m[2] === 'status') user.status = body.status;
    if (req.method === 'PUT' && m[2] === 'roles') user.roles = roles.filter((r) => body.roles.includes(r.id));
    log(`user.${m[2]}_changed`);
    return send(200, user);
  }

  return send(404, { message: 'Not found.' });
}).listen(8010, '127.0.0.1', () => console.log(`Mock API on http://127.0.0.1:8010\nSign in at /admin with ${me.email} / ${password}`));
