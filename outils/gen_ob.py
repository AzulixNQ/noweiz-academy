"""Génère app/fiches/order-block.php (Weizix, ICT module 6 « Order Block ») : son support de cours « Bloc 3 Module 6 » (17/12/2026).
La diapo est mise telle quelle, en images, dans la leçon : la fiche ne garde que le support."""
import sys, json
sys.path.insert(0, '/home/claude/fiches_gen')
from svg import *

# ------------------------------------------------------------------ schémas ----
# NB : y écran (plus petit = plus haut) ; .fs-tx impose 20 px : les schémas sont dessinés pour ce corps.
def bougie(x, o, h, l, c, w=34, cls=None):
    cls = cls or ('fs-up' if c <= o else 'fs-dn')
    top, bot = min(o, c), max(o, c)
    return (f'<line class="{cls}" x1="{x}" y1="{h}" x2="{x}" y2="{l}" stroke-width="3"/>'
            f'<rect class="{cls}" x="{x - w / 2}" y="{top}" width="{w}" height="{max(3, bot - top)}"/>')
def zone(x0, x1, y0, y1, cls='fs-zone'):
    return (f'<rect class="{cls}" x="{x0:.1f}" y="{y0:.1f}" width="{x1 - x0:.1f}" height="{y1 - y0:.1f}"/>'
            f'<rect class="fs-lpd" x="{x0:.1f}" y="{y0:.1f}" width="{x1 - x0:.1f}" height="{y1 - y0:.1f}"/>')
def casse(x, y, r=16): return f'<circle cx="{x:.1f}" cy="{y}" r="{r}" class="fs-warn"/>'

# bougies normalisées (0 = bas, 1 = haut) : baisse, dernière bougie baissière (n° 6), impulsion qui casse le sommet (.80), retour dans la zone, rebond
OB1 = [(.70, .74, .66, .72), (.72, .80, .70, .78), (.78, .79, .64, .66), (.66, .68, .55, .57), (.57, .62, .55, .60), (.60, .61, .48, .50),
       (.50, .52, .36, .39), (.39, .58, .38, .56), (.56, .74, .55, .72), (.72, .90, .71, .88), (.88, .92, .82, .84), (.84, .85, .70, .72),
       (.72, .73, .58, .60), (.60, .61, .45, .48), (.48, .62, .44, .60), (.60, .78, .59, .76), (.76, .95, .75, .93)]
def ob_schema(mirror):
    X = lambda i: 60 + i * 48; Y = lambda v: 30 + (v if mirror else 1 - v) * 360
    s = ''
    o, h, l, c = OB1[6]; zt, zb = sorted((Y(h), Y(l)))
    s += zone(X(6) - 22, 860, zt, zb)
    ly = Y(OB1[1][1]); s += f'<line class="fs-l" x1="{X(1) - 16}" y1="{ly}" x2="{X(10) + 20}" y2="{ly}"/>'
    for i, (o, h, l, c) in enumerate(OB1):
        s += bougie(X(i), Y(o), Y(h), Y(l), Y(c), 26, 'fs-up' if i == 6 else None)
    s += casse(X(9), ly) + text(X(9) - 24, ly + (32 if mirror else -14), 'Cassure', 'fs-txw', 20, 'end')
    s += text(X(1) - 16, ly + (30 if mirror else -14), 'Creux' if mirror else 'Sommet', 'fs-txm', 20)
    s += text(X(6) - 22, zb + 30 if not mirror else zt - 14, 'Order block', 'fs-txa', 20)
    s += text(X(14) + 20, Y(.30), 'Résistance si le prix revient' if mirror else 'Support si le prix revient', 'fs-txm', 20, 'middle')
    lab = ('Bearish order block : la dernière bougie haussière avant une forte baisse qui casse un creux' if mirror else
           'Bullish order block : la dernière bougie baissière avant une forte hausse qui casse un sommet')
    return svg(900, 420, s, lab)
def contexte():
    # cas baissier de sa diapo : sommets égaux, sweep, order block, impulsion qui casse le creux, retour
    P = [(40, 380), (220, 140), (330, 250), (470, 142), (560, 220), (660, 70), (860, 400)]
    lv = P[4][1]; xb = P[5][0] + (lv - P[5][1]) / (P[6][1] - P[5][1]) * (P[6][0] - P[5][0])
    s = f'<line class="fs-l" x1="{P[1][0]}" y1="141" x2="700" y2="141"/><line class="fs-l" x1="{P[4][0]}" y1="{lv}" x2="880" y2="{lv}"/>'
    s += zone(642, 880, 62, 120)
    s += poly(zigzag(P[:6], 61, 2, 7), 'fs-pr') + poly(zigzag(P[5:], 62, 2, 7), 'fs-pra')
    s += text(330, 126, 'Sommets égaux', 'fs-txm', 20, 'middle') + casse(P[5][0], P[5][1]) + text(P[5][0] - 24, P[5][1] - 16, '1. Sweep', 'fs-txw', 20, 'end')
    s += text(700, 100, 'Order block', 'fs-txa', 20)
    s += text(780, 320, '2. Impulsion', 'fs-txa', 20, 'end')
    s += casse(xb, lv) + text(xb - 24, lv + 34, '3. Cassure du creux', 'fs-txw', 20, 'end')
    return svg(900, 420, s, 'Le contexte d’un order block baissier : sweep des sommets égaux, impulsion, puis cassure du creux')
def conventions():
    s = ''
    for k, (x, titre, sous) in enumerate([(150, 'Corps seul', 'Stop proche'), (450, 'Bougie entière', 'Stop éloigné'), (750, '50 % du corps', 'Repère d’entrée')]):
        O, C, Hh, L = 120, 260, 70, 320
        if k == 0: s += zone(x - 80, x + 80, O, C)
        elif k == 1: s += zone(x - 80, x + 80, Hh, L)
        else: s += zone(x - 80, x + 80, O, C, 'fs-zone') + f'<line class="fs-lp" x1="{x - 100}" y1="{(O + C) / 2}" x2="{x + 100}" y2="{(O + C) / 2}" stroke-width="4"/>'
        s += bougie(x, O, Hh, L, C, 50, 'fs-dn')
        s += text(x, 366, titre, 'fs-txa', 20, 'middle') + text(x, 394, sous, 'fs-txm', 20, 'middle')
    return svg(900, 410, s, 'Trois façons de tracer la zone : le corps seul, la bougie entière avec ses mèches, ou le niveau des 50 % du corps')
def mitigation():
    s = zone(40, 420, 250, 310) + zone(480, 860, 250, 310)
    s += poly(zigzag([(40, 60), (160, 130), (220, 100), (300, 270), (330, 285), (360, 268), (420, 60)], 71, 2, 7), 'fs-pr')
    s += poly(zigzag([(480, 60), (600, 130), (660, 100), (740, 275)], 72, 2, 7), 'fs-pr')
    s += bougie(780, 282, 276, 352, 344, 26, 'fs-dn') + poly(zigzag([(780, 350), (860, 395)], 73, 1, 7), 'fs-pr')
    s += casse(780, 340, 20)
    s += text(40, 36, 'Respecté', 'fs-txa', 20) + text(480, 36, 'Invalidé', 'fs-txw', 20)
    s += text(40, 340, 'Le prix touche la zone et repart', 'fs-txm', 20) + text(480, 410, 'Clôture au-delà de la zone', 'fs-txm', 20)
    return svg(900, 420, s, 'À gauche, le prix touche la zone et repart : l’order block est respecté. À droite, une bougie clôture sous la zone : il est invalidé')
def exemple():
    # l'exemple fictif en H1 : prix de 1,0820 (bas) à 1,0920 (haut)
    Y = lambda p: 30 + (1.0920 - p) / (1.0920 - 1.0820) * 360
    s = zone(250, 860, Y(1.0850), Y(1.0838))
    s += f'<line class="fs-l" x1="120" y1="{Y(1.0885):.1f}" x2="700" y2="{Y(1.0885):.1f}"/>'
    s += f'<line class="fs-lpd" x1="268" y1="{Y(1.0910):.1f}" x2="860" y2="{Y(1.0910):.1f}"/>'
    s += f'<line class="fs-warn" x1="268" y1="{Y(1.0829):.1f}" x2="860" y2="{Y(1.0829):.1f}" stroke-dasharray="8 6"/>'
    C = [(1.0880, 1.0886, 1.0858, 1.0862), (1.0862, 1.0866, 1.0840, 1.0844), (1.0850, 1.0853, 1.0832, 1.0838), (1.0838, 1.0904, 1.0837, 1.0902),
         (1.0902, 1.0908, 1.0880, 1.0884), (1.0884, 1.0887, 1.0862, 1.0865), (1.0865, 1.0868, 1.0846, 1.0852), (1.0852, 1.0880, 1.0850, 1.0876)]
    for i, (o, h, l, c) in enumerate(C):
        x = 130 + i * 78; s += bougie(x, Y(o), Y(h), Y(l), Y(c), 30, 'fs-up' if i == 2 else None)
    s += casse(364, Y(1.0885)) + text(120, Y(1.0885) - 12, 'Sommet 1,0885', 'fs-txm', 20)
    s += text(860, Y(1.0910) - 12, 'Objectif 1,0910 (equal highs)', 'fs-txa', 20, 'end')
    s += text(860, Y(1.0850) - 36, 'Order block', 'fs-txa', 20, 'end') + text(860, Y(1.0850) - 12, '1,0838–1,0850', 'fs-txa', 20, 'end')
    s += text(860, Y(1.0829) + 28, 'Stop 1,0829', 'fs-txw', 20, 'end')
    s += f'<circle cx="598" cy="{Y(1.0848):.1f}" r="8" class="fs-p"/>' + text(612, Y(1.0848) + 30, 'Entrée 1,0848', 'fs-tx', 20)
    return svg(900, 420, s, 'Exemple fictif en H1 : order block 1,0838–1,0850, cassure du sommet 1,0885, entrée 1,0848, stop 1,0829, objectif 1,0910')
def fig(svg_, n, cap): return f'<figure>{svg_}<figcaption>Figure {n}. {esc(cap)}</figcaption></figure>'

SUPPORT = f'''<h3 id="ob-avant">Avant d’entamer la lecture</h3>
<p>Tu sais désormais analyser la structure du marché (modules 2, 4 et 5) et identifier les zones de liquidité (module 3). Il te reste maintenant une dernière étape pour passer à l’action : déterminer où entrer en position.</p>
<p>C’est là qu’interviennent les zones d’intérêt (POI), dont la première que nous allons étudier est l’Order Block.</p>
<p>Le principe est simple : après une cassure de structure, le prix revient souvent tester la zone à l’origine du mouvement avant de poursuivre dans la même direction. Cette zone correspond à l’Order Block.</p>
<p>Dans ce module, tu vas apprendre à identifier un Order Block, à le tracer correctement, à évaluer sa qualité et à l’utiliser dans ton analyse tout en évitant les pièges les plus courants.</p>
<h4>Objectifs du module</h4>
<p>À la fin de ce module, tu sauras :</p>
<ul>
<li>définir un bullish et un bearish order block ;</li>
<li>comprendre le contexte dans lequel il se forme (sweep de liquidité, etc.) ;</li>
<li>tracer la zone et savoir quand celle-ci est mitigée ou invalidée ;</li>
<li>juger la qualité d’un order block.</li>
</ul>
<div class="encadre attention"><b>Rappel important</b>
<p>L’order block repose sur une hypothèse : celle que de gros acteurs ont placé des ordres à cet endroit.</p>
<p>On ne peut pas le vérifier, on l’interprète à partir du comportement du prix. Aucune zone n’est garantie : le prix peut la traverser. Le trading comporte un risque de perte en capital.</p></div>
<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#ob-c1">Qu’est-ce qu’un Order Block ?</a></li>
<li><a href="#ob-c2">Tracer et juger un Order Block</a></li>
</ol></nav>
<h3 id="ob-c1">Chapitre 1 · Qu’est-ce qu’un Order Block ?</h3>
<h4>1.1 Définition</h4>
<p>Un Order Block (OB) correspond à la <b>dernière bougie de sens opposé avant un mouvement impulsif qui provoque une cassure de structure</b>.</p>
<p>Selon ce modèle d’analyse, cette zone représente un secteur où les acteurs institutionnels auraient pu placer leurs ordres avant que le prix ne se déplace fortement.</p>
<p>Lorsque le prix revient dans cette zone, il peut réagir à nouveau, notamment si des ordres y sont encore présents.</p>
<h4>1.2 Le bullish Order Block</h4>
<p>Le <b>Bullish Order Block</b> correspond à la dernière bougie baissière précédant un mouvement haussier impulsif qui entraîne la cassure d’un sommet.</p>
<p>Le prix poursuit ensuite sa progression à la hausse. Si le marché revient tester cette zone par la suite, celle-ci peut agir comme un support et favoriser une nouvelle réaction haussière.</p>
{fig(ob_schema(False), 1, 'Bullish order block : la dernière bougie baissière avant la hausse qui casse le sommet.')}
<h4>1.3 Le bearish Order Block</h4>
<p>Le <b>Bearish Order Block</b> fonctionne à l’inverse : il correspond à la dernière bougie haussière précédant un mouvement baissier impulsif qui entraîne la cassure d’un creux.</p>
<p>Le prix poursuit ensuite sa baisse. Si le marché revient tester cette zone ultérieurement, celle-ci peut agir comme une résistance et favoriser une nouvelle réaction baissière.</p>
{fig(ob_schema(True), 2, 'Bearish order block : la dernière bougie haussière avant la baisse qui casse le creux.')}
<h4>1.4 Le contexte pour accompagner un Order Block</h4>
<p>Pour identifier un Order Block pertinent, trois éléments sont à prendre en compte :</p>
<ol>
<li><b>Une prise de liquidité</b> (module 3) : le prix vient balayer un sommet ou un creux, souvent juste avant la formation de l’Order Block.</li>
<li><b>Un mouvement impulsif</b> : le prix quitte la zone avec force et rapidité, en formant de grandes bougies. Ce mouvement est appelé déplacement (<i>Displacement</i>).</li>
<li><b>Une cassure de structure</b> : le mouvement impulsif provoque la cassure d’un swing point important. Selon le contexte, il s’agit d’un BOS (poursuite de tendance, module 4) ou d’un CHoCH (possible retournement, module 5).</li>
</ol>
{fig(contexte(), 3, 'Sweep des sommets égaux, impulsion, puis cassure du creux : le contexte d’un order block baissier.')}
<h3 id="ob-c2">Chapitre 2 · Tracer et juger un Order Block</h3>
<h4>2.1 Comment délimiter un Order Block ?</h4>
<p>Pour tracer un Order Block, il faut d’abord choisir quelle partie de la bougie servira à définir la zone. Il n’existe pas de convention universelle : plusieurs méthodes sont utilisées selon les traders.</p>
<ul>
<li><b>le corps de la bougie uniquement</b> (de l’ouverture à la clôture) : permet d’obtenir une zone plus étroite et un niveau d’entrée plus précis, avec un stop potentiellement plus proche ;</li>
<li><b>la bougie entière, mèches comprises</b> : permet de définir une zone plus large, qui englobe toute l’amplitude de la bougie. Le stop peut alors être placé plus loin ;</li>
<li><b>le niveau des 50 % du corps</b> : certains traders utilisent le milieu du corps comme repère pour affiner leur zone d’entrée.</li>
</ul>
{fig(conventions(), 4, 'Corps seul, bougie entière ou 50 % du corps : trois conventions pour tracer la zone.')}
<h4>2.2 La mitigation et l’invalidation d’un Order Block</h4>
<p>Lorsque le prix revient dans la zone d’un Order Block, on dit que le prix le <b>mitige</b>. Deux scénarios peuvent alors se produire :</p>
<ul>
<li><b>l’Order Block est respecté</b> : le prix entre dans la zone, réagit et repart dans la direction initiale du mouvement. La zone joue alors son rôle de support ou de résistance ;</li>
<li><b>l’Order Block est invalidé</b> : le prix traverse entièrement la zone et clôture au-delà, de l’autre côté. L’Order Block ne joue alors plus son rôle de protection et ne doit plus être considéré comme une zone valide.</li>
</ul>
<p>Il est donc important de surveiller la réaction du prix lorsqu’il revient tester un Order Block pour évaluer s’il reste exploitable.</p>
{fig(mitigation(), 5, 'Respecté : le prix touche la zone et repart. Invalidé : une bougie clôture au-delà de la zone.')}
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li>Trace la zone avec une convention constante : corps seul, bougie entière, ou 50 %.</li>
<li>Mitigé = le prix est revenu dans la zone. Invalidé = le prix clôture au-delà de la zone.</li>
<li>Qualité d’un Order Block : sweep, mouvement impulsif, cassure de structure, zone non mitigée, accord avec l’unité de temps supérieure.</li>
</ul></div>
<div class="encadre exemple"><b>Exemple fictif d’un bullish order block en H1</b>
<p>Le prix sweep un creux, puis une dernière bougie baissière s’inscrit entre 1,0838 (clôture) et 1,0850 (ouverture), avec un plus bas à 1,0832. C’est l’order block, tracé sur le corps : zone 1,0838–1,0850.</p>
<p>Une bougie haussière large clôture ensuite à 1,0902, au-dessus du dernier sommet (1,0885) : cassure de structure.</p>
<p>Le prix revient jusqu’à 1,0846. Entrée à 1,0848, stop à 1,0829 (sous la bougie, soit 19 pips de risque), objectif à 1,0910 (equal highs, soit 62 pips).</p>
<p>Le rapport gain/risque est d’environ 3,3.</p>
<p>Si une bougie clôture sous 1,0829, le scénario est invalidé et le stop protège le capital. Les niveaux sont inventés.</p></div>
{fig(exemple(), 6, 'L’exemple fictif : la zone tracée sur le corps, la cassure du sommet, l’entrée au retour, le stop sous la bougie et l’objectif sur les equal highs.')}
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 6</p>'''

def php(titre, support, support_titre):
    return '\n'.join(['<?php', 'declare(strict_types=1);', '',
        f'/* Fiche « {titre} » : générée le 17/12/2026 (gen_ob.py). La diapo de Weizix est mise telle quelle, en images, dans la leçon ; la fiche ne garde que le support. */', '',
        'return [', f"    'titre' => {json.dumps(titre, ensure_ascii=False)},", "    'diapo' => [],",
        f"    'support_titre' => {json.dumps(support_titre, ensure_ascii=False)},",
        "    'support' => <<<'HTML'\n" + support + "\nHTML,", '];']) + '\n'
if __name__ == '__main__':
    open('/home/claude/noweiz-academy/app/fiches/order-block.php', 'w').write(php('Order Block, module 6 (Weizix) : support de cours', SUPPORT, 'Module 6 · Order Block'))
    html = ('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            '<link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css">'
            '<link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
            '<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">Module 6 · Order Block</span><span class="support-v">Replier</span></summary>'
            '<div class="support-corps">' + SUPPORT + '</div></details></main></body></html>')
    open('/home/claude/noweiz-academy/outils/apercu_ob.html', 'w').write(html)
    print('ok', len(SUPPORT))
