"""Génère app/fiches/break-of-structure.php (Weizix, ICT module 4 « Break of Structure ») : son support de cours « Bloc 2 Module 4 » (15/12/2026).
La diapo est mise telle quelle, en images, dans la leçon : la fiche ne garde que le support."""
import sys, json
sys.path.insert(0, '/home/claude/fiches_gen')
from svg import *

# ------------------------------------------------------------------ schémas ----
def bougie(x, o, h, l, c, w=40, cls=None):
    cls = cls or ('fs-up' if c <= o else 'fs-dn')  # y écran : plus petit = plus haut
    top, bot = min(o, c), max(o, c)
    return (f'<line class="{cls}" x1="{x}" y1="{h}" x2="{x}" y2="{l}" stroke-width="3"/>'
            f'<rect class="{cls}" x="{x - w / 2}" y="{top}" width="{w}" height="{max(3, bot - top)}"/>')
# NB : .fs-tx impose 20 px (la feuille de style l'emporte sur l'attribut) : les schémas sont dessinés pour ce corps.
def bos_haussier():
    P = [(60, 380), (220, 220), (320, 300), (480, 130), (580, 230), (760, 40)]
    lv = P[3][1]; xb = P[4][0] + (P[4][1] - lv) / (P[4][1] - P[5][1]) * (P[5][0] - P[4][0])
    s = f'<line class="fs-l" x1="{P[3][0]}" y1="{lv}" x2="820" y2="{lv}"/>'
    s += poly(zigzag(P[:5], 11, 2, 7), 'fs-pr') + poly(zigzag(P[4:], 12, 2, 7), 'fs-pra')
    s += ''.join(f'<circle cx="{x}" cy="{y}" r="7" class="fs-p"/>' for x, y in P[1:6])
    s += text(P[1][0], P[1][1] - 18, 'HH', 'fs-txm', 20, 'middle') + text(P[2][0], P[2][1] + 34, 'HL', 'fs-txm', 20, 'middle')
    s += text(P[3][0] - 10, P[3][1] - 18, 'Dernier sommet cassé', 'fs-txa', 20, 'end') + text(P[4][0], P[4][1] + 34, 'HL', 'fs-txm', 20, 'middle')
    s += text(P[5][0], P[5][1] - 14, 'Nouveau HH', 'fs-txa', 20, 'middle')
    s += f'<circle cx="{xb:.1f}" cy="{lv}" r="16" class="fs-warn"/>' + text(xb + 26, lv + 40, 'BOS', 'fs-txw', 20)
    return svg(900, 410, s, 'BOS haussier : le prix casse le dernier sommet et forme un nouveau sommet plus haut')
def bos_baissier():
    P = [(60, 40), (220, 200), (320, 120), (480, 290), (580, 190), (760, 380)]
    lv = P[3][1]; xb = P[4][0] + (lv - P[4][1]) / (P[5][1] - P[4][1]) * (P[5][0] - P[4][0])
    s = f'<line class="fs-l" x1="{P[3][0]}" y1="{lv}" x2="820" y2="{lv}"/>'
    s += poly(zigzag(P[:5], 13, 2, 7), 'fs-pr') + poly(zigzag(P[4:], 14, 2, 7), 'fs-pra')
    s += ''.join(f'<circle cx="{x}" cy="{y}" r="7" class="fs-p"/>' for x, y in P[1:6])
    s += text(P[1][0], P[1][1] + 34, 'LL', 'fs-txm', 20, 'middle') + text(P[2][0], P[2][1] - 18, 'LH', 'fs-txm', 20, 'middle')
    s += text(P[3][0] - 10, P[3][1] + 34, 'Dernier creux cassé', 'fs-txa', 20, 'end') + text(P[4][0], P[4][1] - 18, 'LH', 'fs-txm', 20, 'middle')
    s += text(P[5][0] - 14, P[5][1] + 6, 'Nouveau LL', 'fs-txa', 20, 'end')
    s += f'<circle cx="{xb:.1f}" cy="{lv}" r="16" class="fs-warn"/>' + text(xb + 26, lv - 24, 'BOS', 'fs-txw', 20)
    return svg(900, 410, s, 'BOS baissier : le prix casse le dernier creux et forme un nouveau creux plus bas')
def meche_cloture():
    lv = 170
    up = [(250, 228, 262, 236), (236, 214, 246, 220), (220, 198, 230, 204)]
    s = f'<line class="fs-l" x1="30" y1="{lv}" x2="420" y2="{lv}"/><line class="fs-l" x1="480" y1="{lv}" x2="870" y2="{lv}"/>'
    s += text(30, 40, 'Mèche au-dessus : balayage', 'fs-txw', 20) + text(480, 40, 'Clôture au-dessus : BOS', 'fs-txa', 20)
    for i, c in enumerate(up): s += bougie(80 + i * 64, *c) + bougie(530 + i * 64, *c)
    s += bougie(272, 204, 110, 210, 190) + bougie(336, 190, 186, 262, 254)  # mèche au-delà, clôture sous le niveau, puis baisse
    s += '<circle cx="272" cy="116" r="16" class="fs-warn"/>'
    s += bougie(722, 204, 136, 210, 146) + bougie(786, 146, 96, 152, 104)  # corps au-delà, puis suite
    s += text(30, 310, 'La mèche dépasse, le corps', 'fs-txm', 20) + text(30, 336, 'clôture sous le niveau', 'fs-txm', 20)
    s += text(480, 310, 'Le corps clôture au-dessus', 'fs-txm', 20) + text(480, 336, 'du niveau', 'fs-txm', 20)
    s += text(30, lv - 10, 'dernier sommet', 'fs-txm', 20) + text(480, lv - 10, 'dernier sommet', 'fs-txm', 20)
    return svg(900, 360, s, 'À gauche, une mèche qui dépasse le sommet puis une clôture dessous : un balayage. À droite, une clôture au-dessus du sommet : un BOS')
def fig(svg_, n, cap): return f'<figure>{svg_}<figcaption>Figure {n}. {esc(cap)}</figcaption></figure>'

SUPPORT = f'''<h3 id="bos-avant">Avant d’entamer la lecture</h3>
<p>Dans le module 2, tu as appris à analyser la structure du marché et à identifier les tendances à travers les sommets et les creux. Dans le module 3, tu as découvert comment repérer les zones de liquidité et comprendre leur rôle dans les mouvements du prix.</p>
<p>Ce nouveau module te permet de réunir ces connaissances en abordant l’un des événements les plus fréquents dans la structure du marché : le Break of Structure (BOS).</p>
<p>Ce module sera volontairement court, car le BOS est un concept relativement simple à comprendre, mais essentiel pour la suite de ta formation. Il constitue notamment une base indispensable pour aborder les deux prochains modules :</p>
<ul>
<li>le <b>CHoCH</b> (Change of Character), qui permet de repérer les premiers signes d’un possible changement de direction du marché ;</li>
<li>les <b>zones d’entrée</b>, notamment les Order Blocks et les Fair Value Gaps (FVG), que nous apprendrons à identifier et à exploiter dans le contexte d’un BOS.</li>
</ul>
<h4>Objectifs du module</h4>
<p>À la fin de ce module, tu sauras :</p>
<ul>
<li>définir le BOS et dire quel niveau est cassé (tendance haussière ou baissière) ;</li>
<li>faire la différence entre une cassure par le corps (BOS) et une mèche (sweep de liquidité) ;</li>
<li>distinguer une tendance comme une série de BOS séparés par des retracements.</li>
</ul>
<div class="encadre attention"><b>Rappel important</b>
<p>Un BOS indique que la structure du marché suggère une poursuite de la tendance en cours, mais ne garantit en aucun cas que le mouvement va continuer. Il s’agit d’un élément d’analyse permettant d’interpréter le comportement du prix, et non d’un signal infaillible.</p>
<p>Garde toujours à l’esprit que le trading comporte un risque de perte en capital.</p></div>
<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#bos-c1">Qu’est-ce qu’un BOS ?</a></li>
<li><a href="#bos-c2">Reconnaître un BOS valide</a></li>
</ol></nav>
<h3 id="bos-c1">Chapitre 1 · Qu’est-ce qu’un BOS ?</h3>
<h4>1.1 Définition</h4>
<p>Le BOS (Break of Structure), que l’on peut traduire par « cassure de structure », se produit lorsque le prix franchit un swing point important dans le sens de la tendance en cours.</p>
<p>Cette cassure indique une possible continuation de la tendance et se traduit par la formation d’un nouveau sommet plus haut que le précédent en tendance haussière, ou d’un nouveau creux plus bas en tendance baissière.</p>
<p>En d’autres termes, le BOS permet de confirmer que la structure du marché continue d’évoluer dans le sens de la tendance actuelle.</p>
<h4>1.2 Le BOS haussier</h4>
<p>Dans une tendance haussière, le marché évolue en formant des sommets de plus en plus hauts (HH, Higher High) et des creux de plus en plus hauts (HL, Higher Low).</p>
<p>Un <b>BOS haussier</b> se produit lorsque le prix casse le dernier sommet (HH) en dépassant son niveau précédent. Cette cassure entraîne la formation d’un nouveau sommet plus haut et confirme ainsi la poursuite de la structure haussière.</p>
{fig(bos_haussier(), 1, 'BOS haussier : le prix casse le dernier sommet et en forme un nouveau, plus haut.')}
<h4>1.3 Le BOS baissier</h4>
<p>Dans une tendance baissière, le mécanisme est inversé : le marché forme des sommets de plus en plus bas (LH, Lower High) et des creux de plus en plus bas (LL, Lower Low).</p>
<p>Un <b>BOS baissier</b> se produit lorsque le prix casse le dernier creux (LL) en passant sous son niveau précédent. Cette cassure entraîne la formation d’un nouveau creux plus bas et confirme ainsi la poursuite de la structure baissière.</p>
{fig(bos_baissier(), 2, 'BOS baissier : le prix casse le dernier creux et en forme un nouveau, plus bas.')}
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li><b>BOS</b> (Break of Structure) : cassure du dernier swing point significatif dans le sens de la tendance en cours.</li>
<li><b>BOS haussier</b> : le prix dépasse le dernier sommet et forme un nouveau HH (Higher High).</li>
<li><b>BOS baissier</b> : le prix casse le dernier creux et forme un nouveau LL (Lower Low).</li>
<li>Le BOS signale une poursuite de la tendance en cours, et non un retournement de marché.</li>
</ul></div>
<h3 id="bos-c2">Chapitre 2 · Reconnaître un BOS valide</h3>
<h4>2.1 Le corps compte, pas la mèche !</h4>
<p>Pour qu’une cassure soit considérée comme un véritable BOS, le corps de la bougie doit clôturer au-delà du swing point concerné.</p>
<p>Si le prix dépasse simplement le niveau avec sa mèche, mais revient clôturer en dessous (dans le cas d’une cassure haussière), il ne s’agit pas d’un BOS, mais d’un <i>liquidity sweep</i>. Cela signifie que le prix est venu chercher les ordres stop loss placés au-dessus du sommet, sans parvenir à clôturer au-dessus de ce niveau.</p>
{fig(meche_cloture(), 3, 'À gauche, une mèche qui dépasse : balayage. À droite, une clôture au-dessus du niveau : BOS.')}
<h4>2.2 BOS interne et externe</h4>
<p>Comme pour l’analyse de la liquidité, il est possible de distinguer deux types de BOS :</p>
<ul>
<li><b>le BOS de structure principale</b> (External BOS) : il correspond à la cassure des swing points majeurs, généralement visibles sur les unités de temps supérieures (High Timeframes) ;</li>
<li><b>le BOS de structure interne</b> (Internal BOS) : il concerne la cassure de petits swing points situés à l’intérieur d’un mouvement plus large.</li>
</ul>
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li><b>La clôture avant tout</b> : pour valider un BOS, le corps de la bougie doit clôturer au-delà du swing point. Une simple mèche ne suffit pas.</li>
<li><b>Ne pas confondre cassure et balayage</b> : si le prix dépasse un niveau avec sa mèche, puis revient clôturer de l’autre côté, il s’agit d’un sweep de liquidité, et non d’un BOS.</li>
<li><b>Une cassure n’est pas infaillible</b> : même après un BOS validé, le prix peut revenir en arrière. Il est donc important d’observer son comportement après la cassure.</li>
<li><b>Reste cohérent dans ton analyse</b> : définis tes critères de validation d’un BOS et applique-les systématiquement pour éviter de changer de méthode à chaque situation.</li>
</ul></div>
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 4</p>'''

def php(titre, support, support_titre):
    return '\n'.join(['<?php', 'declare(strict_types=1);', '',
        f'/* Fiche « {titre} » : générée le 15/12/2026 (gen_bos.py). La diapo de Weizix est mise telle quelle, en images, dans la leçon ; la fiche ne garde que le support. */', '',
        'return [', f"    'titre' => {json.dumps(titre, ensure_ascii=False)},", "    'diapo' => [],",
        f"    'support_titre' => {json.dumps(support_titre, ensure_ascii=False)},",
        "    'support' => <<<'HTML'\n" + support + "\nHTML,", '];']) + '\n'
if __name__ == '__main__':
    open('/home/claude/noweiz-academy/app/fiches/break-of-structure.php', 'w').write(php('Break of Structure, module 4 (Weizix) : support de cours', SUPPORT, 'Module 4 · Break of Structure'))
    html = ('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            '<link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css">'
            '<link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
            '<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">Module 4 · Break of Structure</span><span class="support-v">Replier</span></summary>'
            '<div class="support-corps">' + SUPPORT + '</div></details></main></body></html>')
    open('/home/claude/noweiz-academy/outils/apercu_bos.html', 'w').write(html)
    print('ok', len(SUPPORT))
