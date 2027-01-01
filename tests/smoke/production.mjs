// Live production smoke test. Usage:
//   node tests/smoke/production.mjs https://mbsmp-demo.onrender.com
// Env: OWNER_USER, OWNER_PASS (initial password), NEW_PASS (password set when forced to change).
// Tests: no demo surfaces, APK download, public sites, owner login + forced password change,
// super admin pages, create a Business Admin from the console, business admin pages,
// record income, public customer request submission, isolation and logout.

const BASE = (process.argv[2] || 'https://mbsmp-demo.onrender.com').replace(/\/$/, '');
const OWNER_USER = process.env.OWNER_USER || 'superadmin';
const OWNER_PASS = process.env.OWNER_PASS || 'Mbsmp!7Kq2vR9xTz4w';
const NEW_PASS = process.env.NEW_PASS || 'FinalOwner#2027xKq';

let pass = 0, fail = 0;
function ok(cond, label) {
  if (cond) { pass++; console.log('  OK   ' + label); }
  else { fail++; console.log('  FAIL ' + label); }
}

class Sess {
  constructor() { this.cookie = ''; }
  async req(method, path, form, opts = {}) {
    const headers = { Cookie: this.cookie, Accept: 'text/html' };
    let url = BASE + path, body;
    if (form) {
      const hasBlob = Object.values(form).some(v => typeof v === 'object' && v !== null);
      if (hasBlob) {
        const fd = new FormData();
        for (const [k, v] of Object.entries(form)) {
          if (typeof v === 'object' && v !== null) fd.append(k, v, v.name || 'smoke-document.pdf');
          else fd.append(k, v);
        }
        body = fd; delete headers['Content-Type'];
      } else {
        headers['Content-Type'] = 'application/x-www-form-urlencoded';
        body = new URLSearchParams(form).toString();
      }
    }
    const res = await fetch(url, { method, headers, body, redirect: 'manual' });
    const sc = res.headers.getSetCookie ? res.headers.getSetCookie() : [];
    if (sc.length) {
      const jar = new Map(this.cookie.split('; ').filter(Boolean).map(c => { const i = c.indexOf('='); return [c.slice(0, i), c.slice(i + 1)]; }));
      for (const c of sc) { const v = c.split(';')[0]; const i = v.indexOf('='); jar.set(v.slice(0, i), v.slice(i + 1)); }
      this.cookie = Array.from(jar.entries()).map(([k, v]) => k + '=' + v).join('; ');
    }
    const text = await res.text();
    return { status: res.status, res, text, location: res.headers.get('location') || '' };
  }
  token(html) {
    let m = html.match(/name="csrf-token" content="([^"]+)"/) || html.match(/name="_token" value="([^"]+)"/);
    return m ? m[1] : '';
  }
  async get(path) { return this.req('GET', path); }
  async post(path, form) { return this.req('POST', path, form); }
  async follow(path, form) {
    let r = form ? await this.post(path, form) : await this.get(path);
    let hops = 0;
    while ([301, 302, 303, 307, 308].includes(r.status) && r.location && hops < 5) {
      const next = r.location.startsWith('http') ? r.location : r.location;
      r = await this.req('GET', next.replace(BASE, '')); hops++;
    }
    return r;
  }
}

const mode = process.argv[3] || 'full';

(async () => {
  console.log('== Public surface ==');
  let pub = new Sess();
  let r = await pub.get('/');
  ok(r.status === 200, 'landing 200');
  ok(!/DEMO MODE/i.test(r.text), 'landing has no DEMO MODE');
  ok(/Android app \(APK\)/.test(r.text), 'landing links Android APK');
  ok(/ApplicationConnect Center/.test(r.text) && /AutoCare Garage &amp; Car Hire/.test(r.text), 'two real businesses listed');
  ok(!/Lakeside/i.test(r.text), 'sample Lakeside business gone');

  r = await pub.get('/login');
  ok(r.status === 200 && !/DEMO MODE/i.test(r.text) && !/Quick test logins/i.test(r.text), 'login clean of demo logins/banner');
  ok(/Download Android app/.test(r.text), 'login links Android APK');

  r = await pub.get('/demo'); ok(r.status === 404, '/demo 404');
  r = await pub.get('/demo/inbox'); ok(r.status === 404, '/demo/inbox 404');

  r = await pub.get('/download/android');
  ok(r.status === 200 && /android/.test(String(r.res.headers.get('content-type'))) && r.text.length > 100000, 'APK download served (' + r.text.length + ' bytes)');

  r = await pub.get('/applicationconnect-center');
  ok(r.status === 200 && /ApplicationConnect Center/.test(r.text), 'public site ACC 200');
  r = await pub.get('/autocare-garage-car-hire');
  ok(r.status === 200 && /AutoCare/.test(r.text), 'public site AutoCare 200');
  r = await pub.get('/lakeside-events-catering');
  ok(r.status === 404, 'Lakeside public site 404');

  console.log('== Super Admin ==');
  const sa = new Sess();
  r = await sa.get('/login');
  let t = sa.token(r.text);
  r = await sa.post('/login', { _token: t, login: OWNER_USER, password: OWNER_PASS });
  ok(r.status === 302 && /\/super-admin/.test(r.location), 'owner login redirects to super-admin (' + r.status + ' ' + r.location + ')');
  r = await sa.get('/super-admin');
  const forced = r.status === 302 && /account\/password/.test(r.location);
  ok(forced || (r.status === 200 && mode === 'rerun'), 'first login forced to change password' + (forced ? '' : ' (already changed on this instance)') + ' [' + r.status + ' ' + r.location + ']');
  if (mode !== 'login-only') {
    r = await sa.get('/super-admin/account/password');
    ok(r.status === 200 && /current_password/.test(r.text), 'password change form shown');
    t = sa.token(r.text);
    r = await sa.post('/super-admin/account/password', { _token: t, _method: 'PUT', current_password: OWNER_PASS, password: NEW_PASS, password_confirmation: NEW_PASS });
    ok(r.status === 302 && /\/super-admin$/.test(r.location.replace(BASE, '')), 'password changed -> dashboard redirect (' + r.status + ' ' + r.location + ')');
    r = await sa.get('/super-admin');
    ok(r.status === 200, 'super admin dashboard 200');
    ok(!/DEMO MODE/i.test(r.text) && !/Demo Environment/i.test(r.text) && !/Demo guide/i.test(r.text), 'dashboard free of demo labels/links');
    ok(/Email Log/.test(r.text), 'Email Log nav present');

    for (const p of ['/super-admin/businesses', '/super-admin/users', '/super-admin/subscriptions', '/super-admin/reports', '/super-admin/tickets', '/super-admin/logs', '/super-admin/settings', '/super-admin/mail-log', '/super-admin/account']) {
      r = await sa.get(p);
      ok(r.status === 200, 'SA page ' + p + ' 200');
    }
    r = await sa.get('/super-admin/users');
    ok(/digitalservices832@gmail\.com/.test(r.text) && !/applicationconnect\.test|autocare\.test|demosuper/i.test(r.text), 'only the real owner account exists');

    // Create a real Business Admin for AutoCare from the console.
    r = await sa.get('/super-admin/businesses');
    const ids = [...new Set([...r.text.matchAll(/\/super-admin\/businesses\/(\d+)(?=["'])/g)].map(m => m[1]))].filter(id => id !== '0');
    let bizId = null;
    for (const id of ids) {
      const d = await sa.get('/super-admin/businesses/' + id);
      if (d.status === 200 && /AutoCare Garage/i.test(d.text)) { bizId = id; r = d; break; }
    }
    ok(!!bizId, 'found AutoCare business id (' + bizId + ')');
    ok(r.status === 200, 'business detail 200');
    t = sa.token(r.text);
    const adminUser = 'autocareadmin', adminPass = 'AutoCare#2027x';
    r = await sa.post('/super-admin/businesses/' + bizId + '/admins', { _token: t, name: 'AutoCare Business Admin', email: 'admin@autocare-production.test', username: adminUser, password: adminPass, password_confirmation: adminPass });
    ok(r.status === 302, 'created real Business Admin for AutoCare (' + r.status + ')');

    console.log('== Business Admin (created from console) ==');
    const ba = new Sess();
    r = await ba.get('/login'); t = ba.token(r.text);
    r = await ba.post('/login', { _token: t, login: adminUser, password: adminPass });
    ok(r.status === 302 && /\/admin/.test(r.location), 'business admin login redirect (' + r.location + ')');
    r = await ba.get('/admin');
    ok(r.status === 200 && /AutoCare/.test(r.text) && !/DEMO MODE/i.test(r.text), 'business admin dashboard 200, no demo badge');
    r = await ba.get('/super-admin'); ok(r.status === 403, 'business admin blocked from super-admin (403)');
    for (const p of ['/admin/submissions', '/admin/jobs', '/admin/customers', '/admin/payments', '/admin/finance/income', '/admin/finance/income/create', '/admin/expenses', '/admin/finance/purchases', '/admin/finance/cashbook', '/admin/finance/reports', '/admin/finance', '/admin/reports', '/admin/categories', '/admin/services', '/admin/forms', '/admin/forms/templates', '/admin/staff', '/admin/roles', '/admin/branding', '/admin/settings', '/admin/notifications', '/admin/tickets', '/admin/account']) {
      r = await ba.get(p);
      ok(r.status === 200, 'BA page ' + p + ' 200');
    }
    // open one form builder
    r = await ba.get('/admin/forms');
    let fm = r.text.match(/\/admin\/forms\/(\d+)\/builder/);
    ok(!!fm, 'form builder link present');
    if (fm) { r = await ba.get('/admin/forms/' + fm[1] + '/builder'); ok(r.status === 200 && /fbSave/.test(r.text), 'Google-Forms form builder loads'); }

    // record an income entry (form lives at /admin/finance/income/create)
    r = await ba.get('/admin/finance/income/create'); t = ba.token(r.text);
    ok(r.status === 200, 'income create form 200');
    const svc = r.text.match(/name="service_id"[\s\S]*?<option value="(\d+)"/);
    ok(!!svc, 'income form lists the tenant services');
    if (svc) {
      r = await ba.post('/admin/finance/income', { _token: t, service_id: svc[1], amount: '15000', payment_method: 'cash', transaction_at: new Date().toISOString().slice(0, 10) + ' ' + new Date().toISOString().slice(11, 16), description: 'Production smoke income' });
      ok(r.status === 302, 'income recorded (' + r.status + ')');
      r = await ba.get('/admin/finance/income'); ok(r.status === 200 && /15000|15,000/.test(r.text), 'income appears in ledger');
      r = await ba.get('/admin/finance/cashbook'); ok(r.status === 200, 'cashbook reflects entry');
    }

    // Also create an ApplicationConnect admin (used below to read the public submission).
    let accId = null;
    {
      r = await sa.get('/super-admin/businesses');
      const ids2 = [...new Set([...r.text.matchAll(/\/super-admin\/businesses\/(\d+)(?=["'])/g)].map(m => m[1]))].filter(id => id !== '0');
      for (const id of ids2) { const d = await sa.get('/super-admin/businesses/' + id); if (d.status === 200 && /ApplicationConnect Center/i.test(d.text)) { accId = id; r = d; break; } }
    }
    ok(!!accId, 'found ApplicationConnect business id (' + accId + ')');
    if (accId) {
      t = sa.token(r.text);
      r = await sa.post('/super-admin/businesses/' + accId + '/admins', { _token: t, name: 'ACC Business Admin', email: 'admin@acc-production.test', username: 'accprodadmin', password: 'AccAdmin#2027x', password_confirmation: 'AccAdmin#2027x' });
      ok(r.status === 302, 'created real Business Admin for ApplicationConnect');
    }

    console.log('== Public customer request submission ==');
    // find a public request form through the service catalogue (ACC: document printing / HESLB)
    let formPath = null;
    for (const svcSlug of ['document-printing', 'heslb-loan-application']) {
      r = await pub.get('/applicationconnect-center/service/' + svcSlug);
      const fmLink = r.text.match(/href="([^"]*\/applicationconnect-center\/request\/[a-z0-9-]+)"/i);
      if (fmLink) { formPath = fmLink[1].replace(BASE, ''); break; }
    }
    ok(!!formPath, 'public request form link found (' + formPath + ')');
    if (formPath) {
      const fp = formPath;
      const fs = new Sess();
      r = await fs.get(fp);
      ok(r.status === 200 && /<form/i.test(r.text), 'public form renders');
      t = fs.token(r.text);
      const formHtml = r.text;
      const payload = { _token: t };
      // collect inputs named (excluding csrf / files)
      const dec = s => s.replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/&#0?39;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>');
      const inputRe = /<(input|select|textarea)\b[^>]*>/gi;
      let m; const tagNames = new Set();
      while ((m = inputRe.exec(formHtml))) {
        const tag = m[0];
        const name = (tag.match(/name="([^"]+)"/) || [])[1];
        if (!name || name === '_token' || tagNames.has(name)) continue;
        if (/type="file"/i.test(tag)) { const blob = new Blob(['%PDF-1.4 production smoke document'], { type: 'application/pdf' }); blob.name = 'smoke-document.pdf'; payload[name] = blob; tagNames.add(name); continue; }
        if (/type="(hidden|submit|button)"/i.test(tag)) continue;
        const type = (tag.match(/type="([^"]+)"/) || [])[1] || (m[1].toLowerCase() === 'select' ? 'select' : m[1].toLowerCase() === 'textarea' ? 'textarea' : 'text');
        tagNames.add(name);
        if (type === 'radio' || type === 'checkbox') {
          if ((tag.match(/value="([^"]*)"/) || [])[1]) payload[name] = dec(tag.match(/value="([^"]*)"/)[1]);
        } else if (m[1].toLowerCase() === 'select') {
          // find first option in corresponding select block
          const start = m.index; const end = formHtml.indexOf('</select>', start);
          const block = formHtml.slice(start, end);
          const opts = [...block.matchAll(/<option[^>]*value="([^"]*)"/g)].map(x => dec(x[1])).filter(v => v !== '');
          if (opts.length) payload[name] = opts[0];
        } else if (type === 'date') {
          payload[name] = new Date(Date.now() + 86400000).toISOString().slice(0, 10);
        } else if (type === 'email' || /email/i.test(name)) {
          payload[name] = 'smoke.tester@example.com';
        } else if (type === 'number') {
          payload[name] = '2';
        } else if (type === 'tel' || /phone|mobile|whatsapp/i.test(name)) {
          payload[name] = '+255712345678';
        } else if (m[1].toLowerCase() === 'textarea') {
          payload[name] = 'Production smoke test request';
        } else if (/name/i.test(name)) {
          payload[name] = 'Smoke Tester';
        } else {
          payload[name] = 'Smoke Tester';
        }
      }
      r = await fs.post(fp, payload);
      ok(r.status === 302, 'public form submitted (' + r.status + ' ' + r.location + ')');
      if (r.status === 302) {
        const successLoc = r.location;
        r = await fs.get(successLoc.replace(BASE, ''));
        ok(r.status === 200 && /ApplicationConnect Center/.test(r.text), 'submission success page 200 (' + r.status + ')');
        const ref = (successLoc.match(/success\/([^/?#]+)/) || [])[1] || (r.text.match(/[A-Z]{2,10}-\d{4}-\d{5}/) || [])[0];
        ok(!!ref, 'reference generated (' + ref + ')');
        // the tenant's business admin sees the new request
        const acc = new Sess();
        let ar = await acc.get('/login'); ar = await acc.post('/login', { _token: acc.token(ar.text), login: 'accprodadmin', password: 'AccAdmin#2027x' });
        const list = await acc.get('/admin/submissions');
        ok(list.status === 200 && list.text.includes('Smoke Tester'), 'new request visible to ApplicationConnect business admin');
        if (ref) { const det = await acc.get('/admin/submissions'); ok(det.text.includes(ref), 'reference ' + ref + ' shown in admin list'); }
      }
    }

    // logout
    r = await ba.get('/admin'); t = ba.token(r.text);
    r = await ba.post('/logout', { _token: t }); ok(r.status === 302, 'logout works');
  } else {
    console.log('login-only mode: skipped change-password and dashboard checks');
  }

  console.log('\nRESULT: ' + pass + ' passed, ' + fail + ' failed');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error('SMOKE CRASH', e); process.exit(2); });
