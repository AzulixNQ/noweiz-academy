"""Génère app/fiches/inverted-fvg.php (Weizix, ICT module 8 « Inverted FVG ») : son support de cours « Bloc 3 Module 8 » (19/12/2026).
La diapo est mise telle quelle, en images, dans la leçon : la fiche ne garde que le support."""
import sys
sys.path.insert(0, '/home/claude/fiches_gen')
sys.path.insert(0, '/home/claude/noweiz-academy/outils')
from svg import *
from gen_ob import bougie, zone, casse, php

# ------------------------------------------------------------------ schémas ----
# NB : y écran (plus petit = plus haut) ; .fs-tx impose 20 px : les schémas sont dessinés pour ce corps.
# le scénario de la vidéo (prix en points 0 → 100) : FVG haussier (bougies 1 à 3, zone 34–46), descente, clôture sous la zone (8), retest (11), rejet
SC = [(30, 34, 24, 32), (32, 66, 30, 63), (63, 72, 46, 70), (70, 74, 62, 64), (64, 66, 52, 54), (54, 56, 44, 45), (45, 47, 36, 38),
      (38, 40, 24, 27), (27, 29, 20, 22), (22, 33, 21, 31), (31, 40, 30, 38), (38, 39, 26, 28), (28, 29, 16, 18), (18, 20, 10, 12)]
def ifvg(mirror):
    Y = lambda p: 30 + ((p - 6) / 72 if mirror else 1 - (p - 6) / 72) * 340
    X = lambda i: 110 + i * 50
    s = zone(X(0) - 20, 860, min(Y(34), Y(46)), max(Y(34), Y(46)))
    for i, (o, h, l, c) in enumerate(SC):
        s += bougie(X(i), Y(o), Y(h), Y(l), Y(c), 26)
    s += casse(X(7), Y(SC[7][3]), 14)
    n1, n2, n3 = Y(80), Y(8), Y(56)
    s += text(X(1) + 22, n1 + 7, '1  FVG baissier' if mirror else '1  FVG haussier', 'fs-txa', 20)
    s += text(X(7) + 22, n2 + 7, '2  clôture au-dessus de la zone' if mirror else '2  clôture sous la zone', 'fs-txa', 20)
    s += text(X(10) + 22, n3 + 7, '3  retest', 'fs-txa', 20)
    s += text(850, (Y(34) + Y(46)) / 2 + 7, 'IFVG haussier' if mirror else 'IFVG baissier', 'fs-txw', 20, 'end')
    lab = ('IFVG haussier : un FVG baissier est traversé, une bougie clôture au-dessus de la zone, puis le prix revient la tester par le haut : elle sert de support' if mirror else
           'IFVG baissier : un FVG haussier est traversé, une bougie clôture sous la zone, puis le prix revient la tester par le bas : elle sert de résistance')
    return svg(900, 420, s, lab)
def validation():
    """trois cas dans un FVG haussier : corps sous la zone (inversion), mèche seule (test), retour au 50 % (FVG respecté)"""
    s = ''
    for k, (x0, titre, sous) in enumerate([(30, 'Corps sous la zone', 'inversion'), (320, 'Mèche seule', 'un test, pas une inversion'), (610, 'Retour au 50 %', 'le FVG est respecté')]):
        s += zone(x0, x0 + 260, 170, 250)
        if k == 2: s += f'<line class="fs-lp" x1="{x0}" y1="210" x2="{x0 + 260}" y2="210" stroke-width="2" stroke-dasharray="6 5"/>'
        C = [(90, 80, 130, 120), (120, 110, 160, 152), (152, 146, 190, 182)]
        if k == 0: C += [(182, 176, 300, 290), (290, 282, 330, 318)]
        elif k == 1: C += [(182, 176, 310, 220), (220, 150, 226, 160)]
        else: C += [(182, 176, 214, 196), (196, 110, 200, 118)]
        for i, (o, h, l, c) in enumerate(C): s += bougie(x0 + 40 + i * 46, o, h, l, c, 24)
        if k == 0: s += casse(x0 + 40 + 3 * 46, 290, 12)
        s += text(x0, 36, titre, 'fs-txa' if k == 0 else 'fs-txw', 20) + text(x0, 390, sous, 'fs-txm', 20)
    s += text(614, 204, '50 %', 'fs-txm', 18)
    return svg(900, 420, s, 'Trois cas dans un FVG haussier : un corps clôture sous la zone, c’est une inversion ; seule la mèche dépasse, c’est un test ; le prix repart du niveau des 50 %, le FVG est respecté')
def contexte():
    s = text(30, 36, 'Dans le sens de la tendance', 'fs-txa', 20) + text(480, 36, 'Contre la tendance', 'fs-txw', 20)
    # continuation : tendance baissière, rebond (FVG haussier) invalidé, retest, la baisse continue
    s += zone(220, 430, 200, 236)
    s += poly(zigzag([(40, 80), (110, 150), (150, 120), (210, 270), (270, 186), (300, 300), (340, 236), (420, 370)], 91, 2, 7), 'fs-pr')
    s += casse(300, 300, 12) + text(30, 400, 'Continuation : la baisse se prolonge', 'fs-txm', 20)
    # retournement : tendance haussière, FVG haussier invalidé avec la cassure du creux clé (CHoCH)
    s += zone(700, 880, 150, 186)
    s += f'<line class="fs-lpd" x1="600" y1="226" x2="880" y2="226"/>' + text(596, 222, 'creux clé', 'fs-txm', 20, 'end')
    s += poly(zigzag([(490, 360), (550, 270), (590, 310), (650, 226), (690, 250), (740, 120), (780, 160), (810, 270), (850, 190), (880, 320)], 92, 2, 7), 'fs-pr')
    s += casse(810, 270, 12) + text(820, 300, 'CHoCH', 'fs-txa', 20) + text(480, 400, 'Retournement : premier signe baissier', 'fs-txm', 20)
    return svg(900, 420, s, 'À gauche, en tendance baissière, le FVG haussier d’un rebond est invalidé et la baisse continue. À droite, en tendance haussière, l’invalidation d’un FVG haussier avec la cassure du creux clé (CHoCH) annonce un possible retournement')
def exemple():
    # l'exemple fictif en H1 : prix de 1,0810 (bas) à 1,0895 (haut)
    Y = lambda p: 30 + (1.0895 - p) / (1.0895 - 1.0810) * 360
    s = zone(160, 860, Y(1.0882), Y(1.0870))
    s += f'<line class="fs-warn" x1="160" y1="{Y(1.0886):.1f}" x2="860" y2="{Y(1.0886):.1f}" stroke-dasharray="8 6"/>'
    s += f'<line class="fs-lpd" x1="420" y1="{Y(1.0820):.1f}" x2="860" y2="{Y(1.0820):.1f}"/>'
    C = [(1.0850, 1.0872, 1.0848, 1.0870), (1.0870, 1.0890, 1.0866, 1.0888), (1.0888, 1.0893, 1.0882, 1.0886), (1.0886, 1.0888, 1.0874, 1.0876),
         (1.0876, 1.0878, 1.0859, 1.0861), (1.0861, 1.0864, 1.0852, 1.0855), (1.0855, 1.0868, 1.0853, 1.0866), (1.0866, 1.0868, 1.0846, 1.0848),
         (1.0848, 1.0850, 1.0830, 1.0833), (1.0833, 1.0836, 1.0821, 1.0824)]
    for i, (o, h, l, c) in enumerate(C):
        x = 130 + i * 72; s += bougie(x, Y(o), Y(h), Y(l), Y(c), 28)
    s += casse(130 + 4 * 72, Y(1.0861), 12)
    s += text(860, Y(1.0870) + 28, 'FVG 1,0870–1,0882', 'fs-txa', 20, 'end')
    s += text(860, Y(1.0886) - 12, 'Stop 1,0886', 'fs-txw', 20, 'end')
    s += text(860, Y(1.0820) + 28, 'Objectif 1,0820 (equal lows)', 'fs-txa', 20, 'end')
    s += f'<circle cx="{130 + 6 * 72}" cy="{Y(1.0868):.1f}" r="8" class="fs-p"/>' + text(130 + 6 * 72 + 16, Y(1.0868) - 14, 'Entrée 1,0868', 'fs-tx', 20)
    s += text(130 + 4 * 72, Y(1.0861) + 40, 'clôture 1,0861', 'fs-txm', 20, 'middle')
    return svg(900, 420, s, 'Exemple fictif en H1 : FVG haussier 1,0870–1,0882, clôture à 1,0861 sous la zone (IFVG baissier), retest à 1,0868, entrée à la vente, stop 1,0886, objectif 1,0820')
def fig(svg_, n, cap): return f'<figure>{svg_}<figcaption>Figure {n}. {esc(cap)}</figcaption></figure>'

SUPPORT = f'''<h3 id="ifvg-avant">Avant d’entamer la lecture</h3>
<p>Dans le module précédent, tu as découvert le Fair Value Gap (FVG), une zone de déséquilibre sur laquelle le prix peut revenir réagir.</p>
<p>Mais il arrive que le prix traverse cette zone avec force, sans la respecter. Dans ce cas, le FVG perd sa validité initiale et peut même changer de rôle. C’est ce qu’on appelle un Inverted Fair Value Gap (IFVG).</p>
<p>Le principe est simple : une zone qui agissait comme un support peut devenir une résistance après sa cassure, et inversement. L’IFVG repose sur cette même logique de polarité, appliquée aux zones de déséquilibre.</p>
<h4>Objectifs du module</h4>
<p>À la fin de ce module, tu sauras :</p>
<ul>
<li>définir un IFVG haussier et baissier ;</li>
<li>expliquer pourquoi la zone change de rôle ;</li>
<li>valider une inversion avec la règle du corps, et la distinguer d’un simple comblement ;</li>
<li>faire la différence entre une inversion qui prolonge la tendance et une qui annonce un retournement.</li>
</ul>
<div class="encadre attention"><b>Rappel important</b>
<p>Comme pour toutes les zones de ce cours, l’IFVG repose sur une interprétation du comportement du prix. Une zone inversée peut elle aussi être traversée à nouveau. Le trading comporte un risque de perte en capital.</p></div>
<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#ifvg-c1">Qu’est-ce qu’un IFVG ?</a></li>
<li><a href="#ifvg-c2">Valider et juger un IFVG</a></li>
</ol></nav>
<h3 id="ifvg-c1">Chapitre 1 · Qu’est-ce qu’un IFVG ?</h3>
<h4>1.1 Définition</h4>
<p>Un Inverted Fair Value Gap (IFVG, ou « FVG inversé ») apparaît lorsqu’un FVG est traversé par le prix et qu’une bougie clôture avec son corps de l’autre côté de la zone. Le FVG est alors considéré comme invalidé et change de polarité : une ancienne résistance peut devenir un support, et inversement. La zone conserve ainsi son importance, mais joue désormais le rôle opposé.</p>
<h4>1.2 L’IFVG baissier</h4>
<p>Un FVG haussier est initialement censé agir comme un support. Mais si le prix traverse la zone à la baisse et qu’une bougie clôture avec son corps en dessous, le FVG est invalidé. Lors d’un retour du prix par le bas, cette même zone peut alors agir comme une résistance. Elle devient ainsi un <b>IFVG baissier</b>.</p>
{fig(ifvg(False), 1, 'IFVG baissier : le FVG haussier est cassé par une clôture sous la zone, puis retesté par le bas : la zone sert de résistance.')}
<h4>1.3 L’IFVG haussier</h4>
<p>Le principe inverse s’applique également. Lorsqu’un FVG baissier est traversé à la hausse et qu’une bougie clôture avec son corps au-dessus de la zone, il est considéré comme invalidé. La zone peut alors changer de polarité et agir comme un support lors d’un retour du prix. On parle dans ce cas d’un <b>IFVG haussier</b>.</p>
{fig(ifvg(True), 2, 'IFVG haussier : le FVG baissier est cassé par une clôture au-dessus de la zone, puis retesté par le haut : la zone sert de support.')}
<h3 id="ifvg-c2">Chapitre 2 · Valider et juger un IFVG</h3>
<h4>2.1 Le corps de la bougie fait foi, pas la mèche</h4>
<p>Comme pour le BOS et le CHoCH, un IFVG n’est validé que lorsque le corps de la bougie clôture entièrement de l’autre côté du gap. Une simple traversée par la mèche ne suffit pas.</p>
<p>Si la mèche dépasse la zone, mais que le corps clôture à l’intérieur ou revient du côté initial du gap, il ne s’agit pas d’une inversion. Cela correspond simplement à un test de la zone, voire à un sweep de liquidité.</p>
<h4>2.2 Bien distinguer le respect du FVG et son inversion</h4>
<p>Il est important de ne pas confondre ces deux situations. Lorsque le prix pénètre dans le FVG, puis repart dans sa direction initiale, que ce soit après un comblement partiel ou au niveau des 50 %, le FVG est considéré comme <b>respecté</b>.</p>
<p>En revanche, il y a <b>inversion</b> uniquement lorsque le corps d’une bougie traverse entièrement la zone et clôture de l’autre côté. C’est ce franchissement qui invalide le FVG et change sa polarité : la zone joue désormais le rôle opposé.</p>
{fig(validation(), 3, 'Un corps qui clôture de l’autre côté : inversion. Une mèche seule : un test. Un retour au 50 % : le FVG est respecté.')}
<h4>2.3 Le retest de la zone inversée</h4>
<p>Une fois l’inversion confirmée, on attend que le prix revienne tester la zone depuis le côté opposé. C’est à ce moment-là que l’on recherche une éventuelle opportunité d’entrée.</p>
<p>Cependant, si le prix traverse à nouveau la zone et qu’une bougie clôture avec son corps de l’autre côté, l’IFVG est à son tour invalidé. Il faut donc garder à l’esprit qu’une zone inversée n’offre aucune garantie de réaction et peut, elle aussi, être cassée.</p>
<h4>2.4 Continuation ou retournement ?</h4>
<p>C’est ici que l’analyse devient plus subtile : une inversion n’a pas toujours la même signification. Son interprétation dépend du contexte de marché et surtout de la tendance dans laquelle elle apparaît.</p>
<ul>
<li><b>Dans le sens de la tendance</b> : en tendance baissière, un FVG haussier correspondant à un rebond est invalidé. Il devient alors un IFVG baissier, qui peut servir de résistance et favoriser la poursuite de la baisse. On parle ici de continuation.</li>
<li><b>À contre-tendance</b> : en tendance haussière, l’invalidation d’un FVG haussier, accompagnée de la cassure d’un creux clé (CHoCH, module 5), peut signaler les premiers signes d’un retournement baissier.</li>
</ul>
{fig(contexte(), 4, 'Continuation dans le sens de la tendance, ou premier signe de retournement avec un CHoCH.')}
<p>L’IFVG prend donc davantage de sens lorsqu’il est cohérent avec la structure du marché. Son inversion vient alors confirmer un mouvement que la structure commence déjà à révéler.</p>
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li>L’inversion n’est validée que par un corps qui clôture de l’autre côté du gap.</li>
<li>Un comblement partiel n’est pas une inversion : le FVG est alors respecté.</li>
<li>Le sens de l’inversion (continuation ou retournement) dépend de la tendance dans laquelle elle se produit.</li>
</ul></div>
<div class="encadre exemple"><b>Exemple fictif d’un IFVG baissier en H1</b>
<p>Un FVG haussier se forme entre 1,0870 et 1,0882 pendant une hausse. Le prix revient ensuite dans cette zone, puis une bougie baissière clôture à 1,0861, sous 1,0870 : le FVG est invalidé, c’est un IFVG baissier.</p>
<p>Le prix remonte tester la zone et touche 1,0868. Entrée à la vente à 1,0868, stop à 1,0886 (au-dessus de la zone, soit 18 pips de risque), objectif à 1,0820 (equal lows, soit 48 pips). Le rapport gain/risque est d’environ 2,7.</p>
<p>Si une bougie clôture au-dessus de 1,0886, le scénario est invalidé. Les niveaux sont inventés.</p></div>
{fig(exemple(), 5, 'L’exemple fictif : le FVG haussier, la clôture sous la zone, le retest, l’entrée à la vente, le stop au-dessus de la zone et l’objectif sur les equal lows.')}
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 8</p>'''

if __name__ == '__main__':
    out = php('Inverted FVG, module 8 (Weizix) : support de cours', SUPPORT, 'Module 8 · Inverted FVG').replace('(gen_ob.py)', '(gen_ifvg.py)').replace('le 17/12/2026', 'le 19/12/2026')
    open('/home/claude/noweiz-academy/app/fiches/inverted-fvg.php', 'w').write(out)
    html = ('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            '<link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css">'
            '<link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
            '<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">Module 8 · Inverted FVG</span><span class="support-v">Replier</span></summary>'
            '<div class="support-corps">' + SUPPORT + '</div></details></main></body></html>')
    open('/home/claude/noweiz-academy/outils/apercu_ifvg.html', 'w').write(html)
    print('ok', len(SUPPORT))
