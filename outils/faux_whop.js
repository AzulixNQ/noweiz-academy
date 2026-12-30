/* Un faux Whop pour les essais : il répond comme l'API (abonnement, annulation, lien de paiement) et signe des messages comme le vrai.
   Rien ne sort de cette machine. Utilisé par outils/essais_paiement.js. */
const http = require('http'), crypto = require('crypto');
const SECRET = 'ws_' + '0123456789abcdef'.repeat(4), CLE = 'cle_essai_' + 'a1b2c3d4'.repeat(4);
const etat = { adhesions: {}, liens: [], annulations: [], panne: false };
function api(port) {
  const s = http.createServer((q, r) => {
    let corps = ''; q.on('data', d => corps += d); q.on('end', () => {
      const rep = (c, o) => { r.writeHead(c, { 'Content-Type': 'application/json' }); r.end(JSON.stringify(o)); };
      if (q.headers.authorization !== 'Bearer ' + CLE) return rep(401, { error: { code: 'unauthorized' } });
      if (etat.panne) return rep(503, { error: { code: 'panne' } });
      const u = new URL(q.url, 'http://x'); let m;
      if (q.method === 'GET' && u.pathname === '/memberships') return rep(u.searchParams.get('account_id') === 'biz_viMeJ2qeGYAdmH' ? 200 : 403, { data: [] });
      if (q.method === 'GET' && (m = u.pathname.match(/^\/memberships\/(mem_\w+)$/))) return etat.adhesions[m[1]] ? rep(200, etat.adhesions[m[1]]) : rep(404, {});
      if (q.method === 'POST' && (m = u.pathname.match(/^\/memberships\/(mem_\w+)\/cancel$/))) { etat.annulations.push(m[1]); etat.adhesions[m[1]].status = 'canceled'; return rep(200, etat.adhesions[m[1]]); }
      if (q.method === 'POST' && u.pathname === '/checkout_configurations') { const c = JSON.parse(corps); etat.liens.push(c); return rep(201, { id: 'ch_essai' + etat.liens.length, purchase_url: 'https://whop.com/checkout/ch_essai' + etat.liens.length + '/' }); }
      rep(404, {});
    });
  });
  return new Promise(ok => s.listen(port, '127.0.0.1', () => ok(s)));
}
function signer(corps, id, heure, secret) { return 'v1,' + crypto.createHmac('sha256', secret || SECRET).update(id + '.' + heure + '.' + corps).digest('base64'); }
async function envoyer(url, type, data, o = {}) {
  const id = o.id || 'msg_' + crypto.randomBytes(10).toString('hex'), heure = String(o.heure || Math.floor(Date.now() / 1000));
  const corps = JSON.stringify({ id, type, api_version: 'v1', api_version_date: '2026-12-23', timestamp: new Date().toISOString(), account_id: o.compte || 'biz_viMeJ2qeGYAdmH', data });
  const r = await fetch(url + '/whop', { method: 'POST', headers: { 'content-type': 'application/json', 'webhook-id': id, 'webhook-timestamp': heure, 'webhook-signature': o.signature || signer(corps, id, heure, o.secret) }, body: corps });
  return { code: r.status, texte: await r.text(), id };
}
module.exports = { SECRET, CLE, etat, api, signer, envoyer };
