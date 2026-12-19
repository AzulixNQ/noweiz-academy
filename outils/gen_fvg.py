"""Génère app/fiches/fair-value-gap.php (Weizix, ICT module 7 « Fair Value Gap ») : son support de cours « Bloc 3 Module 7 » (18/12/2026).
La diapo est mise telle quelle, en images, dans la leçon : la fiche ne garde que le support."""
import sys, json
sys.path.insert(0, '/home/claude/fiches_gen')
sys.path.insert(0, '/home/claude/noweiz-academy/outils')
from svg import *
from gen_ob import bougie, zone, casse, php

# ------------------------------------------------------------------ schémas ----
# NB : y écran (plus petit = plus haut) ; .fs-tx impose 20 px : les schémas sont dessinés pour ce corps.
def trois(mirror):
    """trois bougies : la 1 (high), la 2 large, la 3 (low) ; la zone entre le high de la 1 et le low de la 3, prolongée vers la droite"""
    Y = lambda v: 30 + (v if mirror else 1 - v) * 340
    C = [(.20, .30, .10, .26), (.26, .86, .24, .82), (.80, .92, .56, .88)]     # (o, h, l, c) en 0..1, cas haussier
    X = [200, 300, 400]
    h1, l3 = Y(C[0][1]), Y(C[2][2])
    s = zone(X[0] - 20, 840, min(h1, l3), max(h1, l3))
    s += f'<line class="fs-lpd" x1="120" y1="{h1:.1f}" x2="{X[0] + 24}" y2="{h1:.1f}"/><line class="fs-lpd" x1="120" y1="{l3:.1f}" x2="{X[2] + 24}" y2="{l3:.1f}"/>'
    for x, (o, h, l, c) in zip(X, C):
        s += bougie(x, Y(o), Y(h), Y(l), Y(c), 40, 'fs-dn' if mirror else 'fs-up')
    for x, k in zip(X, '123'): s += text(x, 400 if not mirror else 22, k, 'fs-txm', 20, 'middle')
    n1, n3 = ('low 1', 'high 3') if mirror else ('high 1', 'low 3')
    s += text(112, h1 + 7, n1, 'fs-txm', 20, 'end') + text(112, l3 + 7, n3, 'fs-txm', 20, 'end')
    s += text(830, (h1 + l3) / 2 + 7, 'FVG baissier' if mirror else 'FVG haussier', 'fs-txa', 20, 'end')
    lab = ('FVG baissier : le low de la bougie 1 est au-dessus du high de la bougie 3 ; la zone entre les deux n’est couverte par aucune mèche' if mirror else
           'FVG haussier : le high de la bougie 1 est sous le low de la bougie 3 ; la zone entre les deux n’est couverte par aucune mèche')
    return svg(900, 420, s, lab)
def gap():
    """à gauche un gap de prix (clôture → ouverture suivante) ; à droite un FVG (dans trois bougies, sur les mèches)"""
    s = text(40, 36, 'Gap de prix', 'fs-txw', 20) + text(480, 36, 'Fair value gap', 'fs-txa', 20)
    s += bougie(120, 300, 250, 330, 260, 40, 'fs-up') + bougie(170, 285, 240, 310, 270, 40, 'fs-dn') + bougie(220, 268, 236, 290, 250, 40, 'fs-up')
    s += f'<line class="fs-lpd" x1="200" y1="250" x2="330" y2="250"/><line class="fs-lpd" x1="300" y1="160" x2="330" y2="160"/>'
    s += bougie(330, 160, 110, 175, 120, 40, 'fs-up') + bougie(380, 125, 80, 140, 95, 40, 'fs-up')
    s += text(240, 214, 'clôture → ouverture', 'fs-txm', 20, 'middle')
    s += text(220, 380, 'Entre deux bougies,', 'fs-txm', 20, 'middle') + text(220, 404, 'souvent à l’ouverture d’une séance', 'fs-txm', 20, 'middle')
    s += zone(560, 860, 140, 240)
    s += bougie(580, 300, 240, 330, 280, 40, 'fs-up') + bougie(660, 280, 120, 300, 130, 40, 'fs-up') + bougie(740, 132, 80, 140, 96, 40, 'fs-up')
    s += text(700, 380, 'Dans trois bougies,', 'fs-txm', 20, 'middle') + text(700, 404, 'lu sur leurs mèches', 'fs-txm', 20, 'middle')
    return svg(900, 420, s, 'À gauche, un gap de prix : un écart entre la clôture d’une bougie et l’ouverture de la suivante. À droite, un FVG : un espace à l’intérieur de trois bougies, lu sur leurs mèches')
def comblements():
    s = ''
    for k, (x0, titre, sous, fond) in enumerate([(30, 'Partiel', 'le prix repart', 205), (320, '50 %', 'le prix repart', 250), (610, 'Total', 'clôture au-delà : invalidé', 330)]):
        s += zone(x0, x0 + 260, 200, 300)
        s += f'<line class="fs-lp" x1="{x0}" y1="250" x2="{x0 + 260}" y2="250" stroke-width="2" stroke-dasharray="6 5"/>'
        if k < 2: s += poly(zigzag([(x0 + 20, 60), (x0 + 130, fond), (x0 + 240, 60)], 81 + k, 2, 7), 'fs-pr')
        else:
            s += poly(zigzag([(x0 + 20, 60), (x0 + 150, 300)], 83, 2, 7), 'fs-pr') + bougie(x0 + 170, 296, 290, 350, 342, 26, 'fs-dn')
            s += casse(x0 + 170, 330, 20)
        s += text(x0, 36, titre, 'fs-txa' if k < 2 else 'fs-txw', 20) + text(x0, 396, sous, 'fs-txm', 20)
    s += text(574, 243, '50 %', 'fs-txm', 20, 'end')
    return svg(900, 420, s, 'Trois retours dans un FVG haussier : comblement partiel, le prix repart ; réaction au niveau des 50 %, le prix repart ; comblement total, une bougie clôture sous la zone et le FVG est invalidé')
def exemple():
    # l'exemple fictif en H1 : prix de 1,0835 (bas) à 1,0915 (haut)
    Y = lambda p: 30 + (1.0915 - p) / (1.0915 - 1.0835) * 360
    s = zone(210, 860, Y(1.0864), Y(1.0852))
    s += f'<line class="fs-lp" x1="210" y1="{Y(1.0858):.1f}" x2="860" y2="{Y(1.0858):.1f}" stroke-width="2" stroke-dasharray="6 5"/>'
    s += f'<line class="fs-l" x1="100" y1="{Y(1.0880):.1f}" x2="560" y2="{Y(1.0880):.1f}"/>'
    s += f'<line class="fs-lpd" x1="300" y1="{Y(1.0905):.1f}" x2="860" y2="{Y(1.0905):.1f}"/>'
    s += f'<line class="fs-warn" x1="210" y1="{Y(1.0842):.1f}" x2="860" y2="{Y(1.0842):.1f}" stroke-dasharray="8 6"/>'
    C = [(1.0858, 1.0860, 1.0844, 1.0847), (1.0847, 1.0852, 1.0843, 1.0850), (1.0850, 1.0886, 1.0849, 1.0884), (1.0884, 1.0892, 1.0864, 1.0888),
         (1.0888, 1.0890, 1.0872, 1.0875), (1.0875, 1.0877, 1.0860, 1.0863), (1.0863, 1.0878, 1.0857, 1.0876)]
    for i, (o, h, l, c) in enumerate(C):
        x = 130 + i * 78; s += bougie(x, Y(o), Y(h), Y(l), Y(c), 30)
    for i, k in ((1, '1'), (2, '2'), (3, '3')): s += text(130 + i * 78, 404, k, 'fs-txm', 20, 'middle')
    s += casse(130 + 2 * 78, Y(1.0880)) + text(100, Y(1.0880) - 12, 'Sommet', 'fs-txm', 20)
    s += text(860, Y(1.0905) - 12, 'Objectif 1,0905 (equal highs)', 'fs-txa', 20, 'end')
    s += text(860, Y(1.0864) - 12, 'FVG 1,0852–1,0864', 'fs-txa', 20, 'end')
    s += text(860, Y(1.0842) + 28, 'Stop 1,0842', 'fs-txw', 20, 'end')
    s += f'<circle cx="{130 + 6 * 78 - 14}" cy="{Y(1.0858):.1f}" r="8" class="fs-p"/>' + text(130 + 6 * 78 - 14, Y(1.0852) + 30, 'Entrée 1,0858 (50 %)', 'fs-tx', 20, 'middle')
    return svg(900, 420, s, 'Exemple fictif en H1 : FVG haussier 1,0852–1,0864, cassure du sommet, entrée au 50 % à 1,0858, stop 1,0842, objectif 1,0905')
def fig(svg_, n, cap): return f'<figure>{svg_}<figcaption>Figure {n}. {esc(cap)}</figcaption></figure>'

SUPPORT = f'''<h3 id="fvg-avant">Avant d’entamer la lecture</h3>
<p>Dans le module précédent, tu as découvert l’order block, une zone d’intérêt identifiable à partir d’une seule bougie. Nous allons maintenant aborder un deuxième concept : le Fair Value Gap (FVG), qui se forme à partir de trois bougies et traduit un déséquilibre créé par un mouvement de prix particulièrement rapide.</p>
<p>Sa définition est simple, ce qui le rend relativement facile à identifier sur un graphique. Cependant, comme pour les order blocks, tous les FVG ne présentent pas le même intérêt. L’essentiel est donc d’apprendre à distinguer les plus pertinents et à comprendre comment les exploiter.</p>
<h4>Objectifs du module</h4>
<p>À la fin de ce module, tu sauras :</p>
<ul>
<li>définir un FVG haussier et baissier ;</li>
<li>le distinguer d’un gap de prix ;</li>
<li>tracer la zone et savoir quand elle est comblée ou invalidée ;</li>
<li>utiliser le niveau de 50 % comme repère.</li>
</ul>
<div class="encadre attention"><b>Rappel important</b>
<p>Le principe du FVG repose sur l’idée que le prix a tendance à revenir sur certaines zones de déséquilibre, où les échanges ont été limités, afin de les « rééquilibrer ». Ce comportement n’est pas systématique : de nombreux FVG ne sont jamais revisités.</p>
<p>Comme toute approche de trading, son utilisation comporte un risque de perte en capital.</p></div>
<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#fvg-c1">Qu’est-ce qu’un Fair Value Gap ?</a></li>
<li><a href="#fvg-c2">Tracer, combler et juger un FVG</a></li>
</ol></nav>
<h3 id="fvg-c1">Chapitre 1 · Qu’est-ce qu’un Fair Value Gap ?</h3>
<h4>1.1 Définition</h4>
<p>Le Fair Value Gap (FVG), que l’on peut traduire par « écart de juste valeur », correspond à une <b>zone de prix non couverte par les mèches de trois bougies consécutives</b>.</p>
<p>Il se forme lorsqu’un mouvement particulièrement rapide fait apparaître un espace entre la première et la troisième bougie, laissant une zone où les échanges ont été déséquilibrés. On parle alors d’<i>imbalance</i>, ou déséquilibre de marché.</p>
<h4>1.2 Le FVG haussier</h4>
<p>Lors d’un mouvement haussier rapide, la bougie centrale (bougie 2) se distingue par son corps large, signe d’une forte impulsion acheteuse.</p>
<p>On identifie un <b>FVG haussier</b> lorsque le plus haut (high) de la bougie 1 se situe en dessous du plus bas (low) de la bougie 3. La zone comprise entre ces deux niveaux n’est alors traversée par aucune mèche, ce qui met en évidence un déséquilibre de prix.</p>
{fig(trois(False), 1, 'FVG haussier : le high de la bougie 1 est sous le low de la bougie 3.')}
<h4>1.3 Le FVG baissier</h4>
<p>Lors d’un mouvement baissier rapide, le principe est inversé. On identifie un <b>FVG baissier</b> lorsque le plus bas (low) de la bougie 1 se situe au-dessus du plus haut (high) de la bougie 3.</p>
<p>L’espace entre ces deux niveaux n’est alors couvert par aucune mèche, révélant ainsi un déséquilibre en faveur des vendeurs.</p>
{fig(trois(True), 2, 'FVG baissier : le low de la bougie 1 est au-dessus du high de la bougie 3.')}
<div class="encadre retenir"><b>La règle des trois bougies</b>
<ul>
<li>FVG haussier : le high de la bougie 1 est inférieur au low de la bougie 3.</li>
<li>FVG baissier : le low de la bougie 1 est supérieur au high de la bougie 3.</li>
</ul></div>
<h4>1.4 Ne pas confondre le FVG avec un gap de prix</h4>
<p>Il est important de ne pas confondre le FVG avec un gap de prix classique, qui correspond à un écart entre la clôture d’une bougie et l’ouverture de la suivante, notamment lors de l’ouverture d’une nouvelle séance.</p>
<p>Le FVG se distingue par le fait qu’il se forme à l’intérieur de trois bougies consécutives et s’identifie à partir de leurs mèches.</p>
{fig(gap(), 3, 'Un gap de prix se forme entre deux bougies ; un FVG, à l’intérieur de trois bougies, sur leurs mèches.')}
<h3 id="fvg-c2">Chapitre 2 · Tracer, combler et juger un FVG</h3>
<h4>2.1 Tracer la zone</h4>
<p>Pour un FVG haussier, la zone se situe entre le high de la bougie 1 et le low de la bougie 3. À l’inverse, pour un FVG baissier, elle se trouve entre le low de la bougie 1 et le high de la bougie 3.</p>
<p>Une fois identifiée, cette zone est prolongée vers la droite sur le graphique afin de suivre son évolution jusqu’à ce que le prix revienne éventuellement la tester.</p>
<h4>2.2 Comblement partiel, 50 % et comblement total</h4>
<p>Lorsque le prix revient dans la zone du FVG, plusieurs scénarios peuvent se produire :</p>
<ul>
<li><b>comblement partiel</b> : le prix pénètre dans la zone du FVG, puis repart sans la traverser entièrement ;</li>
<li><b>réaction au niveau des 50 %</b> : le prix atteint le milieu de la zone avant de repartir. Ce niveau, appelé <i>midpoint</i>, sert de repère d’entrée à certains traders ;</li>
<li><b>comblement total</b> : le prix traverse l’intégralité du FVG et une bougie clôture au-delà de la zone. Le FVG est alors considéré comme invalidé.</li>
</ul>
{fig(comblements(), 4, 'Partiel ou 50 % : le prix repart. Total, avec une clôture de l’autre côté : le FVG est invalidé.')}
<h4>2.3 Tous les FVG ne présentent pas le même intérêt</h4>
<div class="tableau"><table>
<thead><tr><th scope="col">Critère</th><th scope="col">Ce qu’on regarde</th></tr></thead>
<tbody>
<tr><th scope="row">Taille</th><td>Un FVG significatif par rapport aux bougies voisines. Un tout petit espace, perdu dans un range, est peu intéressant.</td></tr>
<tr><th scope="row">Force du mouvement</th><td>La bougie centrale est large et franche : un déplacement réel.</td></tr>
<tr><th scope="row">Contexte</th><td>Le FVG suit une prise de liquidité et accompagne une cassure de structure par exemple (BOS ou CHoCH).</td></tr>
<tr><th scope="row">Lien avec un order block</th><td>Un order block qui laisse un FVG derrière lui est généralement jugé de meilleure qualité.</td></tr>
</tbody></table></div>
<div class="encadre attention"><b>Aucun critère ne donne une probabilité</b>
<p>Ces critères permettent de sélectionner les FVG les plus pertinents, mais ne garantissent en aucun cas leur réussite. Même un FVG qui répond à l’ensemble des critères peut échouer. Il est donc essentiel de toujours prévoir un stop-loss afin de limiter les pertes en cas de scénario défavorable.</p></div>
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li>Le FVG se trace du high de la bougie 1 au low de la bougie 3 (haussier), ou du low de la bougie 1 au high de la bougie 3 (baissier).</li>
<li>Partiel ou 50 % : le prix repart. Total, avec une clôture de l’autre côté : le FVG est invalidé.</li>
<li>Filtre les FVG : taille, force du mouvement, contexte, zone non comblée.</li>
</ul></div>
<div class="encadre exemple"><b>Exemple fictif d’un FVG haussier en H1</b>
<p>Le prix balaie un creux, puis trois bougies se forment. La bougie 1 a un high à 1,0852. La bougie 2 est large et haussière. La bougie 3 a un low à 1,0864. Le FVG haussier s’étend donc de 1,0852 à 1,0864 (12 pips). Son niveau de 50 % est à 1,0858.</p>
<p>Le mouvement casse le dernier sommet. Le prix revient ensuite jusqu’à 1,0858. Entrée à 1,0858, stop à 1,0842 (sous le FVG et la bougie 1, soit 16 pips de risque), objectif à 1,0905 (equal highs, soit 47 pips).</p>
<p>Le rapport gain/risque est d’environ 2,9.</p>
<p>Si une bougie clôture sous 1,0842, le scénario est invalidé. Les niveaux sont inventés.</p></div>
{fig(exemple(), 5, 'L’exemple fictif : le FVG entre le high de la bougie 1 et le low de la bougie 3, la cassure du sommet, l’entrée au 50 %, le stop sous la zone et l’objectif sur les equal highs.')}
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 7</p>'''

if __name__ == '__main__':
    out = php('Fair Value Gap, module 7 (Weizix) : support de cours', SUPPORT, 'Module 7 · Fair Value Gap').replace('(gen_ob.py)', '(gen_fvg.py)').replace('le 17/12/2026', 'le 19/12/2026')
    open('/home/claude/noweiz-academy/app/fiches/fair-value-gap.php', 'w').write(out)
    html = ('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            '<link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css">'
            '<link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
            '<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">Module 7 · Fair Value Gap</span><span class="support-v">Replier</span></summary>'
            '<div class="support-corps">' + SUPPORT + '</div></details></main></body></html>')
    open('/home/claude/noweiz-academy/outils/apercu_fvg.html', 'w').write(html)
    print('ok', len(SUPPORT))
