/* Un faux Discord pour les essais : échange du code, profil, ajout au serveur, rôles. Rien ne sort de cette machine. */
const http = require('http');
const S = '1234567890123456789', APP = '2234567890123456789', SECRET = 'secret_essai_' + 'a1b2'.repeat(5), BOT = 'jeton.bot.' + 'x9y8z7w6'.repeat(7);
const ROLES = { 'video-of': '3000000000000000001', 'video-ict': '3000000000000000002', 'mentorat-of': '3000000000000000003', 'mentorat-ict': '3000000000000000004' };
const etat = { membres: {}, comptes: {}, refus: false, appels: 0 };      // comptes : code → { id, username }
function api(port) {
  const s = http.createServer((q, r) => {
    let corps = ''; q.on('data', d => corps += d); q.on('end', () => {
      etat.appels++;
      const rep = (c, o) => { r.writeHead(c, { 'Content-Type': 'application/json' }); r.end(o === undefined ? '' : JSON.stringify(o)); };
      const u = new URL(q.url, 'http://x'), a = q.headers.authorization || ''; let m;
      if (q.method === 'POST' && u.pathname === '/oauth2/token') {
        const f = new URLSearchParams(corps), c = etat.comptes[f.get('code')];
        return c && f.get('client_id') === APP && f.get('client_secret') === SECRET && f.get('redirect_uri').endsWith('/discord') ? rep(200, { access_token: 'acces_' + c.id, token_type: 'Bearer' }) : rep(400, { error: 'invalid_grant' });
      }
      if (u.pathname === '/users/@me') { const c = Object.values(etat.comptes).find(x => a === 'Bearer acces_' + x.id); return c ? rep(200, c) : rep(401, {}); }
      if (a !== 'Bot ' + BOT) return rep(401, {});
      if (u.pathname === '/guilds/' + S + '/roles') return rep(200, Object.entries(ROLES).map(([name, id]) => ({ id, name })));
      if ((m = u.pathname.match(/^\/guilds\/(\d+)\/members\/(\d+)$/)) && q.method === 'PUT' && m[1] === S) {
        const j = JSON.parse(corps); if (j.access_token !== 'acces_' + m[2]) return rep(403, {});
        if (etat.refus) return rep(403, {});
        if (etat.membres[m[2]]) return rep(204);
        etat.membres[m[2]] = new Set(j.roles || []); return rep(201, {});
      }
      if ((m = u.pathname.match(/^\/guilds\/(\d+)\/members\/(\d+)\/roles\/(\d+)$/)) && m[1] === S) {
        if (etat.refus) return rep(403, {});
        const x = etat.membres[m[2]]; if (!x) return rep(404, {});
        if (q.method === 'PUT') x.add(m[3]); else if (q.method === 'DELETE') x.delete(m[3]); return rep(204);
      }
      rep(404, {});
    });
  });
  return new Promise(ok => s.listen(port, '127.0.0.1', () => ok(s)));
}
module.exports = { S, APP, SECRET, BOT, ROLES, etat, api };
