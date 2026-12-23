"""Génère app/fiches/balanced-price-range.php (Weizix, ICT module 9 « Balanced Price Range ») : son support de cours « Bloc 3 Module 9 BPR » (21/12/2026).
La diapo est mise telle quelle, en images, dans la leçon : la fiche ne garde que le support."""
import sys
sys.path.insert(0, '/home/claude/fiches_gen')
sys.path.insert(0, '/home/claude/noweiz-academy/outils')
from svg import *
from gen_ob import bougie, zone, casse, php

# ------------------------------------------------------------------ schémas ----
# NB : y écran (plus petit = plus haut) ; .fs-tx impose 20 px : les schémas sont dessinés pour ce corps.
# le scénario de la vidéo (prix en points, plus haut = plus cher) : chute (FVG baissier 46–58, bougies 1 à 3), remontée (FVG haussier 50–62,
# bougies 5 à 7), BPR = 50–58, retour dans la zone (bougie 10), départ
C1 = [(72, 75, 68, 70), (70, 72, 58, 60), (60, 61, 40, 42), (42, 46, 34, 36), (36, 38, 28, 31), (31, 50, 30, 48), (48, 72, 47, 70),
      (70, 76, 62, 74), (74, 78, 70, 72), (72, 73, 64, 65), (65, 66, 55, 62), (62, 72, 61, 71), (71, 80, 70, 78), (78, 86, 77, 84)]
C1i = C1[:10] + [(65, 66, 42, 44), (44, 46, 36, 38), (38, 40, 30, 32), (32, 34, 26, 28)]
C0 = [(72, 75, 68, 70), (70, 72, 58, 60), (60, 61, 40, 42), (42, 46, 34, 36), (36, 38, 24, 26), (26, 32, 23, 31), (31, 50, 30, 48), (48, 54, 40, 52), (52, 56, 49, 54)]
def fvg(x0, x1, y0, y1):
    top, bot = min(y0, y1), max(y0, y1)
    return (f'<rect x="{x0:.1f}" y="{top:.1f}" width="{x1 - x0:.1f}" height="{bot - top:.1f}" fill="rgba(255,255,255,.07)"/>'
            f'<rect class="fs-l" x="{x0:.1f}" y="{top:.1f}" width="{x1 - x0:.1f}" height="{bot - top:.1f}"/>')
def bprz(x0, x1, y0, y1):
    top, bot = min(y0, y1), max(y0, y1)
    return f'<rect class="fs-va" x="{x0:.1f}" y="{top:.1f}" width="{x1 - x0:.1f}" height="{bot - top:.1f}"/><rect class="fs-lp" x="{x0:.1f}" y="{top:.1f}" width="{x1 - x0:.1f}" height="{bot - top:.1f}"/>'
def scene(C, x0, step, Y, xr, w=24, z2=(50, 62), bpr=True, mirror=False, labs=('FVG baissier', 'FVG haussier')):
    s = fvg(x0 + step - 18, xr, Y(46), Y(58)) + fvg(x0 + 5 * step - 18, xr, Y(z2[0]), Y(z2[1]))
    if bpr and z2 == (50, 62): s += bprz(x0 + 5 * step - 18, xr, Y(50), Y(58))
    for i, (o, h, l, c) in enumerate(C): s += bougie(x0 + i * step, Y(o), Y(h), Y(l), Y(c), w)
    hi_first = Y(58) < Y(z2[1])     # la zone 1 est-elle au-dessus à l'écran ?
    if labs[0]: s += text(xr, (min(Y(46), Y(58)) - 10) if hi_first else (max(Y(46), Y(58)) + 26), labs[0], 'fs-txm', 18, 'end')
    if labs[1]: s += text(xr, (max(Y(z2[0]), Y(z2[1])) + 26) if hi_first else (min(Y(z2[0]), Y(z2[1])) - 10), labs[1], 'fs-txm', 18, 'end')
    return s
def bpr2():
    """BPR haussier et BPR baissier côte à côte"""
    s = ''
    for k, (x0, mir) in enumerate([(30, False), (480, True)]):
        Y = (lambda p: 40 + (p - 22) / 70 * 330) if mir else (lambda p: 40 + (1 - (p - 22) / 70) * 330)
        s += scene(C1[:9], x0 + 20, 30, Y, x0 + 400, 18, mirror=mir, labs=('FVG haussier', 'FVG baissier') if mir else ('FVG baissier', 'FVG haussier'))
        s += text(x0 + 390, (Y(50) + Y(58)) / 2 + 7, 'BPR', 'fs-txa', 20, 'end')
        s += text(x0, 400, 'BPR baissier : résistance possible' if mir else 'BPR haussier : support possible', 'fs-txa', 20)
    return svg(900, 420, s, 'À gauche, une chute puis une remontée : le BPR est haussier (support possible). À droite, une hausse puis une chute : le BPR est baissier (résistance possible). La zone jaune est la partie commune aux deux FVG.')
def condition():
    s = text(30, 30, 'Chevauchement : BPR', 'fs-txa', 20) + text(480, 30, 'Aucune zone commune : pas de BPR', 'fs-txw', 20)
    Y = lambda p: 50 + (1 - (p - 20) / 62) * 320
    s += scene(C1[:9], 50, 30, Y, 430, 18) + text(420, (Y(50) + Y(58)) / 2 + 7, 'BPR', 'fs-txa', 20, 'end')
    s += scene(C0, 500, 30, Y, 880, 18, z2=(32, 40), bpr=False)
    s += f'<line class="fs-warn" x1="800" y1="{Y(40):.1f}" x2="800" y2="{Y(46):.1f}"/>' + text(815, (Y(40) + Y(46)) / 2 + 7, 'écart', 'fs-txw', 18)
    return svg(900, 420, s, 'À gauche, les deux FVG partagent des niveaux de prix : c’est un BPR. À droite, le FVG haussier se forme entièrement sous le FVG baissier : aucun niveau en commun, pas de BPR.')
def trace():
    """l'exemple chiffré du support : FVG baissier 1,0860–1,0872, FVG haussier 1,0864–1,0876, BPR 1,0864–1,0872"""
    Y = lambda p: 30 + (1.0880 - p) / 0.0024 * 340
    s = fvg(120, 680, Y(1.0872), Y(1.0860)) + fvg(320, 680, Y(1.0876), Y(1.0864)) + bprz(320, 680, Y(1.0872), Y(1.0864))
    for p, cls in [(1.0876, 'fs-txm'), (1.0872, 'fs-txa'), (1.0864, 'fs-txa'), (1.0860, 'fs-txm')]:
        s += f'<line class="fs-l" x1="100" y1="{Y(p):.1f}" x2="700" y2="{Y(p):.1f}"/>' + text(712, Y(p) + 7, f'{p:.4f}'.replace('.', ','), cls, 20)
    s += text(130, Y(1.0860) + 28, 'FVG baissier : 12 pips', 'fs-txm', 18) + text(330, Y(1.0876) - 10, 'FVG haussier : 12 pips', 'fs-txm', 18)
    s += text(500, (Y(1.0872) + Y(1.0864)) / 2 + 7, 'BPR : 8 pips', 'fs-txa', 20, 'middle')
    s += text(100, 400, 'Du plus haut des bords bas (1,0864) au plus bas des bords hauts (1,0872)', 'fs-tx', 18)
    return svg(900, 420, s, 'Le tracé : le BPR va du plus haut des deux bords inférieurs (1,0864) au plus bas des deux bords supérieurs (1,0872). Il est plus étroit que chacun des FVG.')
def respect():
    s = text(30, 30, 'Respecté', 'fs-txa', 20) + text(480, 30, 'Invalidé', 'fs-txw', 20)
    Y = lambda p: 50 + (1 - (p - 22) / 68) * 320
    s += scene(C1, 40, 28, Y, 430, 16, labs=('', '')) + text(425, (Y(50) + Y(58)) / 2 + 7, 'BPR', 'fs-txa', 18, 'end')
    s += scene(C1i, 490, 28, Y, 880, 16, labs=('', '')) + casse(490 + 10 * 28, Y(44), 12) + text(875, (Y(50) + Y(58)) / 2 + 7, 'BPR', 'fs-txa', 18, 'end')
    s += text(30, 400, 'Le prix touche la zone et repart', 'fs-txm', 18) + text(480, 400, 'Un corps clôture sous la zone', 'fs-txw', 18)
    return svg(900, 420, s, 'À gauche, le prix revient dans le BPR, s’y enfonce un peu et repart : il est respecté. À droite, une bougie clôture avec son corps sous la zone : le BPR est invalidé.')
def exemple():
    Y = lambda p: 30 + (1.0920 - p) / 0.0080 * 350
    s = fvg(150, 860, Y(1.0872), Y(1.0860)) + fvg(330, 860, Y(1.0876), Y(1.0864)) + bprz(330, 860, Y(1.0872), Y(1.0864))
    C = [(1.0884, 1.0888, 1.0878, 1.0880), (1.0880, 1.0882, 1.0872, 1.0873), (1.0873, 1.0874, 1.0854, 1.0856), (1.0856, 1.0860, 1.0853, 1.0854),
         (1.0854, 1.0864, 1.0853, 1.0862), (1.0862, 1.0884, 1.0861, 1.0882), (1.0882, 1.0890, 1.0876, 1.0888), (1.0888, 1.0889, 1.0874, 1.0876),
         (1.0876, 1.0877, 1.0868, 1.0874), (1.0874, 1.0890, 1.0873, 1.0888), (1.0888, 1.0905, 1.0886, 1.0902), (1.0902, 1.0916, 1.0900, 1.0912)]
    for i, (o, h, l, c) in enumerate(C): s += bougie(130 + i * 58, Y(o), Y(h), Y(l), Y(c), 26)
    s += f'<line class="fs-warn" x1="150" y1="{Y(1.0852):.1f}" x2="860" y2="{Y(1.0852):.1f}" stroke-dasharray="8 6"/>'
    s += f'<line class="fs-lpd" x1="150" y1="{Y(1.0915):.1f}" x2="860" y2="{Y(1.0915):.1f}"/>'
    s += f'<circle cx="{130 + 8 * 58}" cy="{Y(1.0868):.1f}" r="8" class="fs-p"/>' + text(130 + 8 * 58 - 14, Y(1.0860) + 30, 'Entrée 1,0868', 'fs-tx', 20, 'end')
    s += text(860, Y(1.0852) + 28, 'Stop 1,0852', 'fs-txw', 20, 'end') + text(860, Y(1.0915) - 12, 'Objectif 1,0915 (equal highs)', 'fs-txa', 20, 'end')
    s += text(860, (Y(1.0872) + Y(1.0864)) / 2 + 7, 'BPR 1,0864–1,0872', 'fs-txa', 18, 'end')
    return svg(900, 420, s, 'Exemple fictif en H1 : FVG baissier 1,0860–1,0872, FVG haussier 1,0864–1,0876, BPR haussier 1,0864–1,0872 ; retour à 1,0869, entrée 1,0868, stop 1,0852, objectif 1,0915')
def fig(svg_, n, cap): return f'<figure>{svg_}<figcaption>Figure {n}. {esc(cap)}</figcaption></figure>'

SUPPORT = f'''<h3 id="bpr-avant">Avant d’entamer la lecture</h3>
<p>Dans les deux modules précédents, tu as découvert le Fair Value Gap (FVG) ainsi que sa version inversée, l’Inverted Fair Value Gap (IFVG). Ce module aborde une configuration particulière : le Balanced Price Range (BPR), qui apparaît lorsque deux FVG de sens opposés se chevauchent.</p>
<p>Le mécanisme est simple : le prix traverse rapidement une zone dans une première direction, créant un FVG, puis effectue un mouvement rapide dans le sens opposé, formant un second FVG qui vient chevaucher le premier. La zone de chevauchement entre ces deux FVG constitue le BPR.</p>
<h4>Objectifs du module</h4>
<p>À la fin de ce module, tu sauras :</p>
<ul>
<li>définir un BPR haussier et baissier ;</li>
<li>vérifier la condition essentielle pour être en présence d’un BPR ;</li>
<li>expliquer le terme de changement de délivrance du prix ;</li>
<li>tracer la zone et savoir quand elle est respectée ou invalidée ;</li>
<li>faire la différence entre un BPR et un IFVG.</li>
</ul>
<div class="encadre attention"><b>Rappel important</b>
<p>Comme toutes les zones de ce cours, le BPR repose sur une interprétation du comportement du prix : on suppose que de gros acteurs se placent à cet endroit, mais on ne peut pas le vérifier. Le trading comporte un risque de perte en capital.</p></div>
<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#bpr-c1">Comment définir un BPR ?</a></li>
<li><a href="#bpr-c2">Tracer, valider et juger un BPR</a></li>
</ol></nav>
<h3 id="bpr-c1">Chapitre 1 · Comment définir un BPR ?</h3>
<h4>1.1 Définition</h4>
<p>Un Balanced Price Range (BPR) correspond à la zone où deux Fair Value Gaps (FVG) de sens opposés se chevauchent, après s’être formés successivement. Il se crée lorsqu’un premier FVG apparaît (par exemple baissier), puis qu’un mouvement dans la direction opposée génère un second FVG qui recouvre au moins partiellement le premier. Seule la zone commune aux deux FVG est considérée comme le BPR.</p>
<h4>1.2 Le BPR haussier</h4>
<p>Le prix effectue une forte baisse, créant un FVG baissier. Il repart ensuite brusquement à la hausse et forme un FVG haussier qui chevauche le premier. La zone de chevauchement constitue alors un BPR haussier, susceptible de jouer le rôle de support lors d’un éventuel retour du prix pour la tester.</p>
<h4>1.3 Le BPR baissier</h4>
<p>C’est le scénario inverse : le prix effectue une forte hausse, formant un FVG haussier. Il repart ensuite brusquement à la baisse et crée un FVG baissier qui chevauche le premier. La zone commune forme alors un BPR baissier, susceptible de jouer le rôle de résistance lorsque le prix revient la tester.</p>
{fig(bpr2(), 1, 'BPR haussier (une chute puis une remontée) et BPR baissier (une hausse puis une chute) : la zone jaune est la partie commune aux deux FVG.')}
<h4>1.4 La condition du chevauchement</h4>
<p>La simple présence de deux FVG de sens opposés ne suffit pas à former un BPR. Il est indispensable que leurs zones se chevauchent, c’est-à-dire qu’elles partagent une partie commune au même niveau de prix. Si les deux FVG sont distincts et ne présentent aucune zone de chevauchement, aucun BPR ne se forme.</p>
{fig(condition(), 2, 'Deux FVG de sens opposé ne suffisent pas : sans niveau de prix en commun, pas de BPR.')}
<h4>1.5 Un changement de délivrance du prix</h4>
<p>En ICT, la notion de Price Delivery (délivrance du prix) désigne la direction dans laquelle le marché évolue pour aller chercher la liquidité : vers le haut, en direction de la liquidité acheteuse (Buy-Side Liquidity), ou vers le bas, en direction de la liquidité vendeuse (Sell-Side Liquidity).</p>
<p>Un BPR met en évidence un changement de cette dynamique : après avoir évolué dans une première direction, le prix repart brusquement dans le sens opposé, traversant rapidement une même zone dans les deux directions et créant ainsi deux FVG qui se chevauchent.</p>
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li>BPR = zone commune à deux FVG de sens opposé qui se chevauchent.</li>
<li>Le BPR est haussier si le dernier FVG est haussier, baissier s’il est baissier (convention courante).</li>
<li>Il témoigne d’un changement de délivrance du prix : le prix a changé de sens en repassant vite dans la même zone.</li>
</ul></div>
<h3 id="bpr-c2">Chapitre 2 · Tracer, valider et juger un BPR</h3>
<h4>2.1 Tracer correctement la zone</h4>
<p>Commence par identifier et tracer chacun des deux FVG à l’aide de la règle des trois bougies (module 7). Le BPR correspond ensuite à la zone de chevauchement entre les deux gaps : il est délimité par le plus haut des deux bords inférieurs et le plus bas des deux bords supérieurs.</p>
<p>Cette zone est généralement plus étroite que les FVG pris individuellement, ce qui permet de définir un stop-loss plus précis. Prolonge le BPR vers la droite sur le graphique jusqu’à ce que le prix revienne le tester.</p>
{fig(trace(), 3, 'Le tracé du BPR sur l’exemple chiffré : il est plus étroit que chacun des deux FVG.')}
<h4>2.2 Respecté ou invalidé</h4>
<p>Comme pour un Order Block ou un FVG, deux scénarios peuvent se produire lorsque le prix revient tester un BPR :</p>
<ul>
<li>le BPR est <b>respecté</b> : le prix entre en contact avec la zone, puis repart dans la direction opposée sans la traverser complètement ;</li>
<li>le BPR est <b>invalidé</b> : une bougie clôture avec son corps au-delà de la zone. Le BPR ne joue alors plus son rôle de support ou de résistance.</li>
</ul>
{fig(respect(), 4, 'Respecté : le prix touche la zone et repart. Invalidé : un corps clôture de l’autre côté.')}
<h4>2.3 La différence entre BPR et IFVG (module 8)</h4>
<p>Les deux notions sont proches, et on les voit souvent ensemble : quand un FVG est invalidé par un mouvement violent, ce mouvement laisse parfois un second FVG de sens opposé qui chevauche le premier. Mais elles ne désignent pas la même chose.</p>
<div class="tableau"><table>
<thead><tr><th></th><th>IFVG (module 8)</th><th>BPR</th></tr></thead>
<tbody>
<tr><td>Nombre de FVG</td><td>Un seul</td><td>Deux, de sens opposé</td></tr>
<tr><td>Ce qui crée la zone</td><td>L’invalidation du FVG par un corps</td><td>Le chevauchement des deux FVG</td></tr>
<tr><td>Zone retenue</td><td>Le FVG entier</td><td>Seulement la partie commune</td></tr>
<tr><td>Idée</td><td>La zone change de rôle</td><td>Le prix a changé de sens en repassant vite dans la zone</td></tr>
</tbody></table></div>
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li>Le BPR se trace sur la partie commune des deux FVG.</li>
<li>Respecté : le prix repart. Invalidé : un corps clôture de l’autre côté.</li>
<li>Le BPR concerne deux FVG de sens opposé ; l’IFVG vient d’un seul FVG invalidé.</li>
</ul></div>
<div class="encadre exemple"><b>Exemple fictif d’un BPR haussier en H1</b>
<p>Une baisse rapide laisse un FVG baissier entre 1,0872 et 1,0860. Le prix repart ensuite violemment vers le haut et laisse un FVG haussier entre 1,0864 et 1,0876. Les deux se chevauchent entre 1,0864 et 1,0872 (8 pips) : c’est le BPR haussier.</p>
<p>Le prix revient dans la zone jusqu’à 1,0868. Entrée à 1,0868, stop à 1,0852 (sous les deux FVG, soit 16 pips de risque), objectif à 1,0915 (equal highs, soit 47 pips). Le rapport gain/risque est d’environ 2,9.</p>
<p>Si une bougie clôture sous 1,0852, le scénario est invalidé. Les niveaux sont inventés.</p></div>
{fig(exemple(), 5, 'L’exemple fictif : les deux FVG, le BPR, le retour dans la zone, l’entrée, le stop sous les deux FVG et l’objectif sur les equal highs.')}
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 9</p>'''

if __name__ == '__main__':
    out = php('Balanced Price Range, module 9 (Weizix) : support de cours', SUPPORT, 'Module 9 · Balanced Price Range').replace('(gen_ob.py)', '(gen_bpr.py)').replace('le 17/12/2026', 'le 21/12/2026')
    open('/home/claude/noweiz-academy/app/fiches/balanced-price-range.php', 'w').write(out)
    html = ('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            '<link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css">'
            '<link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
            '<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">Module 9 · Balanced Price Range</span><span class="support-v">Replier</span></summary>'
            '<div class="support-corps">' + SUPPORT + '</div></details></main></body></html>')
    open('/home/claude/noweiz-academy/outils/apercu_bpr.html', 'w').write(html)
    print('ok', len(SUPPORT))
