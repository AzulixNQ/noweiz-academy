"""Génère app/fiches/theorie-de-dow.php (Weizix, ICT module 2) : sa diapo « Théorie de Dow » (12 pages) en vraies pages du site,
et son support de cours « Bloc 1 Module 2 » (13/12/2026)."""
import sys, json
sys.path.insert(0, '/home/claude/fiches_gen')
from svg import *

def page(k, t, s=None, corps='', cartes=None, n=None, cls=''):
    h = f'<p class="fp-k">{esc(k)}</p><h3 class="fp-t">{esc(t)}</h3>'
    if s: h += f'<p class="fp-s">{esc(s)}</p>'
    h += corps
    if cartes:
        h += f'<div class="fp-cartes" style="--n:{n or len(cartes)}">' + ''.join(f'<div class="fp-c{" warn" if len(c) > 2 and c[2] == "warn" else ""}"><b>{esc(c[0])}</b><span>{esc(c[1])}</span></div>' for c in cartes) + '</div>'
    return (cls, h)

# ------------------------------------------------------------------ schémas ----
def tendance(up=True, w=460, h=300, labels=True):
    P = [(30, 250), (110, 170), (160, 205), (250, 120), (300, 160), (390, 70), (430, 95)]
    if not up: P = [(x, h - y) for x, y in P]
    s = poly(zigzag(P, 7 if up else 8, 2, 6), 'fs-pra' if up else 'fs-pr')
    if labels:
        for i, (x, y) in enumerate(P[1:6], 1):
            haut = (i % 2 == 1) if up else (i % 2 == 0)
            if up: lab = ('HH' if i > 1 else 'H') if haut else 'HL'
            else: lab = ('LL' if i > 1 else 'L') if not haut else 'LH'
            s += f'<circle cx="{x}" cy="{y}" r="5" class="fs-p"/>' + pill(x, y - 28 if haut else y + 28, lab, size=14)
    return svg(w, h, s, 'Tendance haussière : sommets et creux de plus en plus hauts' if up else 'Tendance baissière : sommets et creux de plus en plus bas')
def deux_tendances():
    return ('<div class="fp-corps deux" style="grid-template-columns:1fr 1fr">'
            f'<div class="fp-c"><b>Haussière</b><div class="fp-fig">{tendance(True)}</div><span>Sommets et creux de plus en plus hauts.</span></div>'
            f'<div class="fp-c"><b>Baissière</b><div class="fp-fig">{tendance(False)}</div><span>Sommets et creux de plus en plus bas.</span></div></div>')
def impulsions():
    P = [(30, 330), (170, 190), (240, 250), (400, 110), (470, 170), (640, 40)]
    s = ''
    for i in range(len(P) - 1):
        cls = 'fs-pra' if i % 2 == 0 else 'fs-pr'
        s += poly(zigzag([P[i], P[i + 1]], 20 + i, 2, 6), cls)
    s += text(78, 286, 'Impulsion', 'fs-txa', 16, 'end') + text(240, 286, 'Retracement', 'fs-txm', 15, 'middle')
    return svg(680, 360, s, 'Une tendance haussière : des impulsions séparées par des retracements')
def phases():
    pts = [(30, 330), (70, 315), (100, 335), (140, 318), (170, 330), (200, 305), (250, 270), (300, 220), (350, 170), (400, 130), (440, 100), (470, 80), (500, 95), (530, 70), (560, 90), (590, 75)]
    s = '<rect class="fs-zone" x="20" y="20" width="200" height="340"/><rect class="fs-zone" x="220" y="20" width="230" height="340" style="opacity:.6"/><rect class="fs-zonew" x="450" y="20" width="170" height="340"/>'
    s += text(30, 46, '1. Accumulation', 'fs-txa', 15) + text(230, 46, '2. Participation', 'fs-txa', 15) + text(460, 46, '3. Excès', 'fs-txw', 15)
    s += poly(zigzag(pts, 31, 2, 6), 'fs-pra')
    s += text(30, 300, 'Achats discrets', 'fs-txm', 13) + text(232, 340, 'Les suiveurs entrent', 'fs-txm', 13) + text(460, 140, 'Euphorie', 'fs-txm', 13)
    return svg(640, 370, s, 'Les trois phases : accumulation, participation, excès')
def retournement():
    pts = [(30, 300), (120, 190), (170, 235), (270, 120), (330, 200), (420, 150), (470, 260), (540, 300)]
    s = poly(zigzag(pts, 41, 2, 6), 'fs-pr')
    s += '<line class="fs-l" x1="330" y1="200" x2="560" y2="200"/>' + text(572, 196, 'Dernier creux', 'fs-txm', 15) + text(572, 216, 'important', 'fs-txm', 15)
    s += f'<circle cx="330" cy="200" r="6" class="fs-p"/><circle cx="448" cy="222" r="18" class="fs-warn"/>' + text(370, 300, 'Cassure sur clôture', 'fs-txw', 15, 'middle')
    return svg(700, 330, s, 'Une tendance haussière se retourne : le dernier creux important casse sur clôture')

DOW = [
    ('', '<p class="fp-k">Formation ICT / SMC · Module 2</p><h3 class="fp-t" style="font-size:clamp(34px,6.4cqw,6.4cqw);margin-top:auto">Théorie de Dow</h3>'
         '<p class="fp-s" style="margin:0 0 auto;font-size:clamp(16px,1.9cqw,1.9cqw)">Lire la structure du marché : tendances, sommets et creux.</p>'
         '<p class="fp-note">Document pédagogique, pas un conseil en investissement.</p>'),
    page('Origine', 'Charles Dow et ses six principes', None,
         '<div class="fp-corps trois" style="grid-template-rows:1fr 1fr">' + ''.join(
             f'<div class="fp-c grand"><span class="lettre" style="font-size:2.6cqw">{n}</span><b>{esc(t)}</b><span>{esc(d)}</span></div>' for n, t, d in [
             ('1', 'Le prix reflète tout', 'Les informations connues sont déjà dans le prix.'), ('2', 'Trois tendances', 'Primaire, secondaire et mineure.'),
             ('3', 'Trois phases', 'Accumulation, participation, excès.'), ('4', 'Confirmation', 'Les indices doivent aller dans le même sens.'),
             ('5', 'Le volume', 'Il doit confirmer la tendance en cours.'), ('6', 'Persistance', 'Une tendance continue jusqu’à un signal net de retournement.')]) + '</div>'),
    page('Lire la structure', 'Sommets et creux : trois contextes', None,
         '<div class="fp-corps trois">'
         '<div class="fp-c grand"><span class="lettre" style="font-size:3.4cqw">HH + HL</span><b>Tendance haussière</b><span>Des sommets de plus en plus hauts et des creux de plus en plus hauts.</span></div>'
         '<div class="fp-c grand"><span class="lettre" style="font-size:3.4cqw">LH + LL</span><b>Tendance baissière</b><span>Des sommets de plus en plus bas et des creux de plus en plus bas.</span></div>'
         '<div class="fp-c grand"><span class="lettre" style="font-size:3.4cqw">Range</span><b>Marché en range</b><span>Des sommets et des creux à peu près au même niveau : pas de direction claire.</span></div></div>'
         '<p class="fp-phrase">Pas de tendance claire ? <em>Pas de trade.</em> Ce qui compte, ce sont les sommets et les creux, pas la couleur des bougies.</p>'),
    page('Schéma', 'Tendance haussière et baissière', None, deux_tendances() + '<p class="fp-phrase">Pas de tendance claire ? C’est un <em>range</em> : pas de trade.</p>'),
    page('Les mouvements', 'Impulsion et retracement', None,
         f'<div class="fp-corps deux"><div class="fp-fig">{impulsions()}</div><div class="fp-cartes" style="--n:1">'
         '<div class="fp-c"><b>L’impulsion</b><span>Dans le sens de la tendance : le mouvement fort qui la fait avancer et crée un nouveau sommet (ou un nouveau creux en baisse).</span></div>'
         '<div class="fp-c"><b>Le retracement</b><span>Contre la tendance : la respiration du marché, un repli temporaire avant que la tendance reprenne.</span></div></div></div>'
         '<p class="fp-phrase">Une tendance haussière, c’est une <em>suite d’impulsions</em> séparées par des <em>retracements</em>.</p>'),
    page('Les échelles de temps', 'Trois tendances imbriquées', None,
         '<div class="fp-corps trois">'
         '<div class="fp-c grand"><b>Primaire</b><span>La grande direction du marché.</span><span>Plusieurs mois à plusieurs années (ordre de grandeur).</span></div>'
         '<div class="fp-c grand"><b>Secondaire</b><span>Les corrections au sein de la primaire.</span><span>Quelques semaines à quelques mois (ordre de grandeur).</span></div>'
         '<div class="fp-c grand"><b>Mineure</b><span>Les fluctuations de court terme.</span><span>Quelques jours à quelques semaines (ordre de grandeur).</span></div></div>'
         '<p class="fp-phrase">La structure est <em>fractale</em> : une tendance H4 contient des tendances M15. Toujours <em>d’abord le contexte</em> en haute unité de temps.</p>'),
    page('Le cycle d’une tendance', 'Les trois phases', None,
         '<div class="fp-corps trois">'
         '<div class="fp-c grand"><span class="lettre">1</span><b>Accumulation</b><span>Les investisseurs avertis achètent discrètement, le marché est encore calme.</span></div>'
         '<div class="fp-c grand"><span class="lettre">2</span><b>Participation</b><span>La tendance devient nette, les suiveurs de tendance entrent.</span></div>'
         '<div class="fp-c grand"><span class="lettre">3</span><b>Excès</b><span>Euphorie du grand public, les mieux informés commencent à distribuer.</span></div></div>'
         '<p class="fp-note">Exemple en tendance haussière. En baissière, c’est l’inverse.</p>'),
    page('Schéma', 'Les trois phases sur un graphique', 'Exemple haussier. En tendance baissière, le cycle est inversé.',
         f'<div class="fp-corps"><div class="fp-fig">{phases()}</div></div>'),
    page('Retournement et limites', 'Quand une tendance s’arrête', None,
         '<div class="fp-corps deux moyen">'
         '<div class="fp-c"><b>Le signal</b><span>En tendance haussière, le dernier creux important casse : une bougie clôture sous ce niveau, pas juste une mèche. Ce passage mène aux notions de BOS et de CHoCH.</span></div>'
         '<div class="fp-c warn"><b>Les limites</b><span>La théorie arrive tard, elle reste subjective (quel creux est « important » ?) et elle a été pensée pour les indices boursiers.</span></div></div>'
         '<p class="fp-phrase">Dow donne le <em>cadre</em>. La smart money et l’ICT donnent les <em>outils pour l’affiner</em>.</p>'),
    page('Schéma', 'Comment une tendance se retourne', None,
         f'<div class="fp-corps deux"><div class="fp-fig">{retournement()}</div><div class="fp-cartes" style="--n:1">'
         '<div class="fp-c"><b>Le signal</b><span>Le dernier creux important casse sur clôture, pas par une simple mèche.</span></div>'
         '<div class="fp-c"><b>Ensuite</b><span>Ce passage mène au BOS et au CHoCH, étudiés dans les modules suivants.</span></div></div></div>'),
    page('La carte du module', 'Comment les idées s’enchaînent', None,
         '<div class="fp-corps"><div class="fp-chaine">'
         '<div class="fp-c"><b>Principes</b><span>Le prix reflète tout, trois tendances.</span></div>'
         '<div class="fp-c"><b>Structure</b><span>HH et HL, LH et LL, ou range.</span></div>'
         '<div class="fp-c"><b>Mouvements</b><span>Impulsions et retracements, à plusieurs échelles.</span></div>'
         '<div class="fp-c"><b>Phases</b><span>Accumulation, participation, excès.</span></div>'
         '<div class="fp-c"><b>Retournement</b><span>Cassure du dernier creux ou sommet clé.</span></div>'
         '<div class="fp-c"><b>Suite du parcours</b><span>Liquidité, BOS et CHoCH.</span></div></div></div>'),
    ('plein', '<p class="fp-k">Module 2 · Théorie de Dow</p><h3 class="fp-t">La structure avant tout</h3><div class="fp-corps"><ol class="fp-retenir">'
              '<li>Haussier = HH + HL. Baissier = LH + LL. Sinon, c’est un range.</li><li>Impulsion dans le sens de la tendance, retracement contre elle.</li>'
              '<li>Toujours lire la haute unité de temps avant la basse.</li><li>Un retournement commence quand le dernier creux (ou sommet) clé casse sur clôture.</li></ol></div>'
              '<p class="fp-note">Contenu pédagogique : une interprétation du marché, pas une garantie. Le trading comporte un risque de perte en capital.</p>'),
]

SUPPORT = '''<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#dow-c1">Origine de la théorie de Dow et ses structures</a></li>
<li><a href="#dow-c2">Sur quelles unités de temps peut-on appliquer cette théorie ?</a></li>
</ol></nav>
<h3 id="dow-c1">Chapitre 1 · Origine de la théorie de Dow et ses structures</h3>
<h4>1.1 Apparition de cette théorie</h4>
<p>Charles Henry Dow (1851–1902) était un journaliste financier américain, cofondateur de Dow Jones &amp; Company et du Wall Street Journal. Il est également à l’origine de plusieurs indices boursiers, dont le célèbre Dow Jones Industrial Average.</p>
<p>À travers ses éditoriaux, il a posé les premiers fondements d’une méthode d’analyse des marchés basée sur l’étude des tendances et des mouvements du prix.</p>
<p>Ses travaux ont ensuite été repris, structurés et approfondis par d’autres auteurs, notamment William Peter Hamilton et Robert Rhea. C’est ainsi qu’est née la célèbre théorie de Dow.</p>
<p>Bien qu’elle remonte à plus d’un siècle, cette théorie reste une référence majeure de l’analyse technique. Elle constitue notamment l’une des bases de la lecture moderne de la structure du marché, dont s’inspirent également les approches ICT et SMC.</p>
<h4>1.2 La structure d’une tendance haussière</h4>
<p>Selon la théorie de Dow, une tendance haussière se caractérise par une succession de sommets de plus en plus élevés (Higher High, HH) et de creux de plus en plus hauts (Higher Low, HL).</p>
<p>Chaque nouveau sommet dépasse le précédent, tandis que chaque nouveau creux se forme au-dessus du creux précédent. Le marché évolue ainsi par vagues successives, alternant des phases de hausse et de retracement, tout en conservant une dynamique globale ascendante.</p>
<p>Ces mouvements se décomposent en deux phases qui alternent au cours de la tendance :</p>
<ul>
<li><b>l’impulsion (ou flux)</b> : le mouvement qui suit la direction de la tendance et permet au prix de former un nouveau sommet ;</li>
<li><b>le retracement (ou correction, reflux)</b> : le mouvement temporaire à l’opposé de la tendance, qui conduit à la formation d’un nouveau creux.</li>
</ul>
<p>L’alternance de ces deux mouvements permet au marché de progresser par vagues successives tout en conservant sa direction générale.</p>
{{FIG_HAUSSE}}
<h4>1.3 La tendance baissière et le range</h4>
<p>La tendance baissière fonctionne selon le principe inverse. Elle se caractérise par une succession de sommets de plus en plus bas (Lower High, LH) et de creux de plus en plus bas (Lower Low, LL).</p>
<p>Dans cette configuration, les impulsions se dirigent vers le bas, dans le sens de la tendance, tandis que les retracements correspondent à des mouvements temporaires à la hausse, à contre-tendance.</p>
<p>Il arrive également que le marché ne présente aucune direction clairement définie. Les sommets et les creux évoluent alors autour de niveaux relativement similaires. Cette configuration est appelée range, ou marché latéral. Charles Dow faisait déjà référence à ces périodes d’indécision, qu’il désignait sous le terme de « lignes ».</p>
<p>Contrairement aux tendances haussières et baissières, un range ne présente pas de progression directionnelle claire.</p>
<h4>1.4 Comment identifier un sommet et un creux ?</h4>
<p>Un sommet (swing high) correspond à un point haut du graphique, encadré de chaque côté par des points dont les niveaux sont inférieurs. À l’inverse, un creux (swing low) désigne un point bas entouré de points plus élevés. Ces points de structure peuvent être identifiés sur toutes les unités de temps (timeframes).</p>
<p>Une question importante se pose toutefois lors de leur identification : faut-il se baser sur les mèches ou sur les prix de clôture ?</p>
<p>Dans la théorie de Dow, l’analyse repose principalement sur les prix de clôture. En revanche, les approches ICT et SMC accordent une attention particulière aux mèches, notamment parce qu’elles permettent d’identifier les zones où la liquidité est susceptible d’être balayée.</p>
<div class="encadre retenir"><b>À retenir</b>
<p>Quelle que soit la convention choisie, il est essentiel de conserver la même méthode tout au long de son analyse. Mélanger les mèches et les clôtures sans règle précise risque de rendre tes lectures incohérentes et difficilement comparables.</p></div>
<h3 id="dow-c2">Chapitre 2 · Sur quelles unités de temps peut-on appliquer cette théorie ?</h3>
<p>Cette logique de lecture s’applique à toutes les unités de temps (timeframes). Un graphique en 4 heures et un graphique en 15 minutes reposent sur les mêmes principes d’identification des sommets et des creux.</p>
<p>Mieux encore, ces différentes unités de temps sont étroitement liées et s’imbriquent les unes dans les autres. Ainsi, un retracement baissier observé sur une unité de temps supérieure peut, lorsqu’on l’observe sur une unité de temps inférieure, révéler une tendance baissière complète, avec ses propres impulsions et retracements.</p>
<p>C’est ce principe qui explique pourquoi la structure du marché doit toujours être analysée en tenant compte de plusieurs unités de temps.</p>
<p>Cette caractéristique a une conséquence importante que nous retrouverons tout au long de cette formation : plusieurs lectures du marché peuvent être correctes simultanément, même si elles semblent contradictoires.</p>
<div class="encadre exemple"><b>Exemple</b>
<p>Un trader peut identifier une tendance haussière sur le graphique H4 et observer, en parallèle, une tendance baissière sur le M15. Ces deux observations peuvent être justes, car elles correspondent simplement à des mouvements évoluant sur des unités de temps différentes.</p></div>
<p>C’est pourquoi l’analyse se réalise toujours de haut en bas : on commence par étudier l’unité de temps supérieure afin de déterminer la tendance générale et le contexte du marché, puis on descend progressivement vers les unités inférieures pour affiner l’analyse et identifier les opportunités d’exécution.</p>
<h4>Comment une tendance se retourne-t-elle ?</h4>
<p>Selon le dernier principe de la théorie de Dow, une tendance est considérée comme valide tant qu’aucun élément ne vient remettre sa continuité en question.</p>
<p>Concrètement, une tendance haussière commence à être remise en cause lorsque le prix casse le dernier creux significatif (Higher Low, HL). Cette cassure interrompt alors la succession de creux de plus en plus hauts qui caractérisait jusqu’ici la tendance.</p>
<p>Ce principe constitue le fondement de deux notions essentielles que nous étudierons dans les prochains modules : le Break of Structure (BOS), qui permet d’identifier la poursuite d’une tendance, et le Change of Character (CHoCH), qui signale les premiers indices d’un possible changement de direction du marché.</p>
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li>Tendance haussière = HH + HL. Tendance baissière = LH + LL. Sinon, c’est un range.</li>
<li>Une tendance alterne impulsions (dans le sens) et retracements (contre le sens).</li>
<li>La structure du marché peut se lire sur toutes les unités de temps, et elles s’emboîtent.</li>
<li>Une tendance est présumée continuer tant que le dernier creux (ou sommet) nécessaire à sa continuation n’est pas cassé.</li>
</ul></div>
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 2</p>'''
fig = f'<figure>{tendance(True, 460, 300)}<figcaption>Figure 1. La tendance haussière : des sommets (HH) et des creux (HL) de plus en plus hauts.</figcaption></figure>'
SUPPORT = SUPPORT.replace('{{FIG_HAUSSE}}', fig)

def php(titre, pages, support=None, support_titre=None):
    out = ['<?php', 'declare(strict_types=1);', '', f'/* Fiche « {titre} » : générée le 13/12/2026 (gen_dow.py). La diapo en vraies pages, aux couleurs de l\'Academy. */', '',
           'return [', f"    'titre' => {json.dumps(titre, ensure_ascii=False)},", "    'diapo' => ["]
    for cls, h in pages:
        if cls: h = f'<!--{cls}-->' + h
        out.append("        <<<'HTML'\n" + h + "\nHTML,")
    out.append('    ],')
    if support:
        out.append(f"    'support_titre' => {json.dumps(support_titre, ensure_ascii=False)},")
        out.append("    'support' => <<<'HTML'\n" + support + "\nHTML,")
    out.append('];')
    return '\n'.join(out) + '\n'
open('/home/claude/noweiz-academy/app/fiches/theorie-de-dow.php', 'w').write(php('Théorie de Dow, module 2 (Weizix)', DOW, SUPPORT, 'Module 2 · Théorie de Dow'))
def apercu(pages, f, support, st):
    html = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css"><link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
    html += '<section class="diapo diapo-fiche" data-diapo><div class="diapo-tete"><h2 class="diapo-titre">La diapo de la leçon</h2><span class="diapo-num" data-diapo-num></span></div><div class="diapo-cadre fiche-cadre" data-diapo-cadre><div class="diapo-piste" data-diapo-piste tabindex="0">'
    for cls, h in pages: html += f'<figure class="diapo-page fiche-page {cls}"><div class="fp">{h}<img class="fp-logo" src="../assets/img/logo-nw-64.png" alt=""></div></figure>'
    html += '</div><button type="button" class="diapo-fl diapo-prec" data-diapo-prec hidden>‹</button><button type="button" class="diapo-fl diapo-suiv" data-diapo-suiv hidden>›</button></div><div class="diapo-pied" data-diapo-pied hidden><div class="diapo-points" data-diapo-points></div><button type="button" class="btn btn-line diapo-plein" data-diapo-plein>Plein écran</button></div></section>'
    html += f'<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">{st}</span><span class="support-v">Replier</span></summary><div class="support-corps">' + support + '</div></details>'
    html += '</main><script src="../assets/diapo.js"></script></body></html>'
    open(f'/home/claude/noweiz-academy/outils/apercu_{f}.html', 'w').write(html)
apercu(DOW, 'dow', SUPPORT, 'Module 2 · Théorie de Dow')
print('ok', len(DOW), 'pages')
