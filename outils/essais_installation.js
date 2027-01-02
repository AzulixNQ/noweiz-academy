/* Les essais du 2/01/2027 : les vidéos d'installation (« Pour commencer »), la page Calendrier, les supports de Weizix sans dessin d'exemple.
     node outils/essais_installation.js [captures]        (captures dans NA_CAPTURES) */
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const fs = require('fs'), os = require('os'), path = require('path'), crypto = require('crypto');
const PORT = 8771, URL = 'http://127.0.0.1:' + PORT, racine = path.resolve(__dirname, '..');
const D = fs.mkdtempSync(path.join(os.tmpdir(), 'na-ins-'));
const captures = process.argv[2] === 'captures' ? (process.env.NA_CAPTURES || path.join(D, 'captures')) : null;
let ok = 0; const rates = [];
const verif = (c, q) => { if (c) ok++; else { rates.push(q); console.log('  RATÉ : ' + q); } };
const pause = ms => new Promise(r => setTimeout(r, ms)), mdp = () => 'essai ' + crypto.randomBytes(9).toString('base64url');
const env = Object.assign({}, process.env, { NA_URL: URL, NA_COURRIER: 'fichier', NA_DONNEES: D });
const base = q => JSON.parse(execFileSync('php', ['-r', "$p=new PDO('sqlite:'.getenv('NA_DONNEES').'/academy.sqlite');$p->setAttribute(3,2);$p->exec('PRAGMA busy_timeout=3000');$r=$p->query($argv[1]);echo json_encode($r->columnCount()?$r->fetchAll(2):$r->rowCount());", q], { env }).toString());
const chemin = p => new (require('url').URL)(p.url()).pathname;
(async () => {
  const serveur = spawn('php', ['-S', '127.0.0.1:' + PORT, 'outils/serveur.php'], { cwd: racine, env, stdio: 'ignore' });
  for (let i = 0; i < 50; i++) { try { if ((await fetch(URL + '/sante')).ok) break; } catch (e) {} await pause(100); }
  const nav = await chromium.launch(), erreurs = [];
  const fenetre = async o => { const c = await nav.newContext(Object.assign({ viewport: { width: 1280, height: 900 }, locale: 'fr-FR', reducedMotion: 'reduce' }, o || {})); await c.addCookies([{ name: 'na_temoins', value: 'non', url: URL }]); const p = await c.newPage(); p.on('pageerror', e => erreurs.push(e.message)); return p; };
  const texte = p => p.evaluate(() => document.body.innerText.replace(/[\u00a0\u202f]/g, ' '));
  const photo = async (p, nom, sel) => { if (!captures) return; fs.mkdirSync(captures, { recursive: true }); const f = path.join(captures, nom + '.png'); if (sel) await p.locator(sel).first().screenshot({ path: f }); else await p.screenshot({ path: f, fullPage: true }); };
  const envoyer = (p, s) => Promise.all([p.waitForNavigation(), p.locator(s).first().click()]);
  const large = async (p, q) => verif(await p.evaluate(() => document.documentElement.scrollWidth) <= p.viewportSize().width + 1, q + ' : rien ne dépasse en largeur');
  const inscrire = async (p, prenom, email) => { await p.fill('#c-prenom', prenom); await p.fill('#c-email', email); await p.fill('#c-mdp', mdp()); await envoyer(p, 'button[type=submit].btn-main'); };
  try {
    const alice = await fenetre(); await alice.goto(URL + '/inscription'); await inscrire(alice, 'Alice', 'alice@exemple.fr');
    const inviter = async (note, role, acces) => { await alice.goto(URL + '/admin'); await alice.fill('#c-note', note); await alice.selectOption('#c-role', role); if (acces) await alice.selectOption('#c-acces', acces); await envoyer(alice, 'form:has(input[value=inviter]) button[type=submit]'); return alice.inputValue('#lien-invitation'); };
    const pid = Object.fromEntries(base('SELECT id, cle FROM parcours').map(p => [p.cle, p.id])), auj = Math.floor(Date.now() / 1000), J = 86400;
    for (const [n, t, b] of [[1, "L'AMT", 1], [2, 'Le volume profile', 1], [3, 'Gestion de prop firm', 3]]) base(`INSERT INTO modules (parcours_id, numero, titre, cree_le, bloc) VALUES (${pid.of}, ${n}, '${t.replace(/'/g, "''")}', 1, ${b})`);
    base(`INSERT INTO modules (parcours_id, numero, titre, cree_le, bloc) VALUES (${pid.ict}, 1, 'Order Block', 1, 1)`);
    const mod = Object.fromEntries(base('SELECT id, titre FROM modules').map(m => [m.titre, m.id]));
    const L = [['Ton compte Rithmic', 302], ['Installer MotiveWave', 265], ["L'AMT, la théorie des enchères", 400]];
    L.forEach(([t, d], i) => base(`INSERT INTO lecons (module_id, numero, titre, duree, cree_le) VALUES (${mod["L'AMT"]}, ${i + 1}, '${t.replace(/'/g, "''")}', ${d}, 1)`));
    base(`INSERT INTO lecons (module_id, numero, titre, cree_le) VALUES (${mod['Le volume profile']}, 1, 'Le profil', 1)`);
    const lec = Object.fromEntries(base('SELECT id, titre FROM lecons').map(l => [l.titre, l.id])), R = lec['Ton compte Rithmic'], W = lec['Installer MotiveWave'], A = lec["L'AMT, la théorie des enchères"];
    base(`INSERT INTO cohortes (parcours_id, nom, debut, places, essai, cree_le, formule) VALUES (${pid.of}, 'Classe 1', ${auj - J}, 20, 0, 1, 'mentorat'), (${pid.of}, 'Classe 2', ${auj + 9 * J}, 20, 0, 1, 'mentorat'), (${pid.ict}, 'Classe A', ${auj - J}, 20, 0, 1, 'mentorat')`);
    const cl = Object.fromEntries(base('SELECT id, nom FROM cohortes').map(c => [c.nom, c.id]));
    const noj = await fenetre(), lea = await fenetre(), tom = await fenetre(), zoe = await fenetre();
    await noj.goto(await inviter('Nojah', 'formateur')); await inscrire(noj, 'Noj', 'noj@exemple.fr'); base(`INSERT INTO equipe (compte_id, parcours_id, cree_le) SELECT id, ${pid.of}, 1 FROM comptes WHERE email='noj@exemple.fr'`);
    await lea.goto(await inviter('Léa', 'eleve', 'c:' + cl['Classe 1'])); await inscrire(lea, 'Léa', 'lea@exemple.fr');
    await tom.goto(await inviter('Tom', 'eleve', 'c:' + cl['Classe A'])); await inscrire(tom, 'Tom', 'tom@exemple.fr');
    await zoe.goto(await inviter('Zoé', 'eleve', 'c:' + cl['Classe 2'])); await inscrire(zoe, 'Zoé', 'zoe@exemple.fr');

    console.log('A. Sans vidéo marquée, rien ne change');
    await lea.goto(URL + '/parcours'); let t = await texte(lea);
    verif(!t.includes('Pour commencer') && t.includes('3 leçons'), 'trois leçons dans L\'AMT, pas de bloc en plus');
    await lea.goto(URL + '/installation'); verif(chemin(lea) === '/parcours', 'la page d\'installation n\'existe pas encore');

    console.log('B. Nojah marque ses deux vidéos');
    for (const id of [R, W]) { await noj.goto(URL + '/formateur/lecon?id=' + id); await noj.check('input[name=demarrer]'); await envoyer(noj, 'form:has(input[value=modifier]) button[type=submit]'); verif(await noj.isChecked('input[name=demarrer]'), 'la case reste cochée'); }
    verif(base('SELECT COUNT(*) n FROM lecons WHERE demarrer = 1')[0].n == 2 && base(`SELECT titre, duree FROM lecons WHERE id=${R}`)[0].duree == 302, 'seulement ces deux-là, sans rien perdre');
    await noj.goto(URL + '/formateur/module?id=' + mod["L'AMT"]); t = await texte(noj); verif(t.includes('Ton compte Rithmic') && (t.match(/dans « Pour commencer »/g) || []).length === 2, 'il les retrouve dans le module, avec où elles s\'affichent');
    await noj.goto(URL + '/formateur?p=' + pid.of); verif((await texte(noj)).includes('1 leçon · 0 vidéo'), 'le module ne compte plus que sa leçon');
    await noj.goto(URL + '/parcours'); t = await texte(noj); verif(t.indexOf('Pour commencer') > 0 && t.indexOf('Pour commencer') < t.indexOf('Bloc 1') && t.includes('Ton compte Rithmic') && t.includes('Installer MotiveWave'), 'il les voit tout en haut de « Mon parcours »'); await photo(noj, 'noj-parcours');
    await noj.goto(URL + '/espace'); verif((await texte(noj)).includes('Installer MotiveWave'), 'et sur son tableau de bord'); await photo(noj, 'noj-espace');

    console.log('C. L\'élève');
    await lea.goto(URL + '/espace'); t = await texte(lea); verif(t.includes('Installe ton poste') && t.includes('0 leçon sur 1') && t.includes('sur 3'), 'son tableau de bord commence par l\'installation, sans compter de module en plus'); await photo(lea, 'eleve-espace');
    await lea.goto(URL + '/parcours'); t = await texte(lea); verif(t.includes('Vidéo · 5 min 02') || /Vidéo · 5/.test(t), 'la durée est dite'); verif(t.includes('1 leçon') && !t.includes('3 leçons'), 'L\'AMT n\'a plus que sa leçon'); verif(await lea.locator('.mods-installation .mod.now').count() === 1, 'la première est mise en avant'); await photo(lea, 'eleve-parcours');
    await envoyer(lea, '.mods-installation a'); verif(chemin(lea) === '/installation' && (await texte(lea)).includes('Les règles de la formation'), 'les conditions d\'abord, comme pour un module');
    await lea.check('input[name=conditions]'); await envoyer(lea, '.conditions-box button'); t = await texte(lea); verif(chemin(lea) === '/installation' && t.includes('1. Ton compte Rithmic') && t.includes('Ensuite'), 'puis la vidéo demandée'); await photo(lea, 'eleve-installation');
    await envoyer(lea, '.lecon-act button'); verif((await texte(lea)).includes('2. Installer MotiveWave') && base('SELECT COUNT(*) n FROM vues')[0].n == 1, '« Vidéo suivante » note la première et passe à la deuxième');
    await envoyer(lea, '.lecon-act button'); verif(chemin(lea) === '/parcours' && (await texte(lea)).includes('Revoir'), 'après la dernière, retour au parcours');
    await lea.goto(URL + '/espace'); t = await texte(lea); verif(!t.includes('Installe ton poste') && t.includes('0 leçon sur 1'), 'tout vu : le tableau de bord ne les montre plus, et elles ne comptent pas comme des leçons du module');
    await lea.goto(URL + '/module?id=' + mod["L'AMT"]); t = await texte(lea); verif(t.includes('Leçon 1 · L\'AMT') && !t.includes('Ton compte Rithmic'), 'le module commence par l\'AMT'); await photo(lea, 'eleve-module');
    await lea.goto(URL + '/module?id=' + mod["L'AMT"] + '&l=' + W); verif(chemin(lea) === '/installation' && (await texte(lea)).includes('2. Installer MotiveWave'), 'un ancien lien mène au bon endroit');
    await envoyer(lea, '.lecon-act button'); await lea.goto(URL + '/module?id=' + mod["L'AMT"]); await envoyer(lea, '.lecon-act button'); await lea.goto(URL + '/espace'); verif((await texte(lea)).includes('Module 2') , 'le module sans quiz se valide avec sa seule leçon');
    await lea.goto(URL + '/installation?l=' + A); verif((await texte(lea)).includes('1. Ton compte Rithmic'), 'une leçon de module ne s\'ouvre pas ici');

    console.log('D. Qui n\'y a pas droit');
    await tom.goto(URL + '/parcours'); verif(!(await texte(tom)).includes('Pour commencer'), 'le parcours ICT n\'a pas ce bloc'); await tom.goto(URL + '/installation?l=' + R); verif(chemin(tom) === '/parcours', 'un élève de l\'ICT ne l\'ouvre pas');
    await zoe.goto(URL + '/parcours'); t = await texte(zoe); verif(t.includes('S\'ouvre avec ton premier module') && await zoe.locator('.mods-installation a').count() === 0, 'avant le départ de la classe : annoncé, fermé'); verif((await zoe.goto(URL + '/installation')).status() === 404, 'et la page est fermée');

    console.log('E. Le calendrier');
    await noj.goto(URL + '/espace'); await envoyer(noj, '.side-nav a[href="/calendrier"]'); t = await texte(noj); verif(t.includes("n'a pas encore donné ses horaires") && t.includes('Donner les horaires') && await noj.locator('#calendrier').count() === 1, 'dans le menu ; l\'équipe voit qu\'il manque les horaires'); await photo(noj, 'noj-calendrier-vide');
    await lea.goto(URL + '/calendrier'); t = await texte(lea); verif(t.includes('Rien de prévu') && !t.includes('Donner les horaires') && await lea.locator('#calendrier a.cal-no').count() === 0, 'l\'élève voit un calendrier vide, sans bouton d\'équipe');
    await envoyer(noj, 'a:has-text("Donner les horaires")'); for (const j of [2, 4]) await noj.locator(`input[name="jours[]"][value="${j}"]`).check({ force: true }); await noj.fill('#fa-de', '18:00'); await noj.fill('#fa-a', '21:00'); await envoyer(noj, 'form:has(input[value=dispo]) button[type=submit]');
    base(`INSERT INTO lives (cohorte_id, titre, debut, duree, cree_le) VALUES (${cl['Classe 1']}, 'Premier appel', ${auj + 3 * J}, 60, 1)`);
    await noj.goto(URL + '/calendrier'); t = await texte(noj); verif(!t.includes("n'a pas encore donné") && await noj.locator('#calendrier .cal-libre').count() >= 2 && t.includes('3 libres') && t.includes('Heures libres pour un appel seul'), 'ses heures libres s\'affichent'); await photo(noj, 'noj-calendrier');
    const jour = await noj.locator('#calendrier a.cal-no').first().getAttribute('href'); await Promise.all([noj.waitForNavigation(), noj.locator('#calendrier a.cal-no').first().click()]); verif(chemin(noj) === '/formateur' && await noj.inputValue('#lv-jour') === /j=([\d-]+)/.exec(jour)[1], 'toucher un jour prépare un appel de classe');
    await lea.goto(URL + '/calendrier?mois=' + new Date((auj + 3 * J) * 1000).toLocaleDateString('en-CA', { timeZone: 'Europe/Paris' }).slice(0, 7)); verif((await texte(lea)).includes('Premier appel') && await lea.locator('.cal-libre').count() === 0, 'l\'élève voit l\'appel de sa classe ; pas d\'heures libres tant que la vente est fermée'); await photo(lea, 'eleve-calendrier');
    await alice.goto(URL + '/calendrier'); verif(await alice.locator('#calendrier').count() === 1, 'l\'administrateur aussi');

    console.log('F. Au téléphone, et les supports de Weizix');
    const mob = await fenetre({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2, storageState: await noj.context().storageState() });
    for (const [c, n] of [['/parcours', 'parcours'], ['/espace', 'espace'], ['/installation', 'installation'], ['/calendrier', 'calendrier']]) { await mob.goto(URL + c); await large(mob, n + ' au téléphone'); await photo(mob, 'tel-' + n); }
    for (const [f, n] of [['order-block', 5], ['fair-value-gap', 4], ['inverted-fvg', 4], ['balanced-price-range', 4]]) { const s = execFileSync('php', ['-r', `echo json_encode(require 'app/fiches/${f}.php');`], { cwd: racine }).toString(), x = JSON.parse(s); verif((x.support.match(/<figure>/g) || []).length === n && !x.support.includes('L’exemple fictif :') && x.support.includes('Exemple fictif') && x.support.includes('Avertissement') && (x.support.match(/<figure>/g) || []).length === (x.support.match(/<\/figure>/g) || []).length, f + ' : plus de dessin d\'exemple à la fin, le texte reste'); }
    const ob = await fenetre(); fs.mkdirSync(path.join(D, 'fiches'), { recursive: true }); base(`INSERT INTO lecons (module_id, numero, titre, cree_le) VALUES (${mod['Order Block']}, 1, 'L''order block', 1)`); const lob = base("SELECT id FROM lecons WHERE titre='L''order block'")[0].id; fs.writeFileSync(path.join(D, 'fiches', String(lob)), 'order-block');
    await ob.context().addCookies(await alice.context().cookies()); await ob.goto(URL + '/module?id=' + mod['Order Block'] + '&c=' + cl['Classe A']); if (await ob.locator('.conditions-box').count()) { await ob.check('input[name=conditions]'); await envoyer(ob, '.conditions-box button'); }
    verif(await ob.locator('.support figure').count() === 5, 'le support s\'affiche sans le dernier dessin'); await photo(ob, 'support-ob', '.support');
  } catch (e) { rates.push('ARRÊT : ' + e.message.split('\n')[0]); console.log(e); }
  verif(erreurs.length === 0, 'aucune erreur de script : ' + erreurs.slice(0, 3).join(' | '));
  const journal = path.join(D, 'erreurs.log'); verif(!fs.existsSync(journal) || fs.readFileSync(journal, 'utf8').trim() === '', 'aucune erreur du serveur : ' + (fs.existsSync(journal) ? fs.readFileSync(journal, 'utf8').slice(0, 400) : ''));
  console.log(`\n${ok} vérifications réussies, ${rates.length} ratée(s)`); rates.forEach(r => console.log(' - ' + r));
  await nav.close(); serveur.kill(); process.exit(rates.length ? 1 : 0);
})();
