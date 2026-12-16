"""Génère app/fiches/change-of-character.php (Weizix, ICT module 5 « Change of Character ») : son support de cours « Bloc 2 Module 5 » (16/12/2026).
La diapo est mise telle quelle, en images, dans la leçon : la fiche ne garde que le support."""
import sys, json
sys.path.insert(0, '/home/claude/fiches_gen')
from svg import *

# ------------------------------------------------------------------ schémas ----
# NB : y écran (plus petit = plus haut) ; .fs-tx impose 20 px : les schémas sont dessinés pour ce corps.
def bougie(x, o, h, l, c, w=40, cls=None):
    cls = cls or ('fs-up' if c <= o else 'fs-dn')
    top, bot = min(o, c), max(o, c)
    return (f'<line class="{cls}" x1="{x}" y1="{h}" x2="{x}" y2="{l}" stroke-width="3"/>'
            f'<rect class="{cls}" x="{x - w / 2}" y="{top}" width="{w}" height="{max(3, bot - top)}"/>')
def croise(a, b, y):
    """x où le segment a→b passe le niveau y"""
    return a[0] + (y - a[1]) / (b[1] - a[1]) * (b[0] - a[0])
def points(P, k0=1, k1=None):
    return ''.join(f'<circle cx="{x}" cy="{y}" r="7" class="fs-p"/>' for x, y in P[k0:k1])
def casse(x, y): return f'<circle cx="{x:.1f}" cy="{y}" r="16" class="fs-warn"/>'

def choch_baissier():
    P = [(50, 380), (170, 260), (250, 320), (370, 170), (450, 240), (590, 70), (800, 390)]
    lv = P[4][1]; xb = croise(P[5], P[6], lv)
    s = f'<line class="fs-l" x1="{P[4][0]}" y1="{lv}" x2="860" y2="{lv}"/>'
    s += poly(zigzag(P[:6], 21, 2, 7), 'fs-pr') + poly(zigzag(P[5:], 22, 2, 7), 'fs-pra') + points(P, 1, 6)
    s += text(P[1][0], P[1][1] - 18, 'HH', 'fs-txm', 20, 'middle') + text(P[2][0], P[2][1] + 34, 'HL', 'fs-txm', 20, 'middle')
    s += text(P[3][0], P[3][1] - 18, 'HH', 'fs-txm', 20, 'middle')
    s += text(P[4][0], P[4][1] + 36, 'Dernier creux (HL)', 'fs-txa', 20, 'middle')
    s += text(P[5][0], P[5][1] - 18, 'Dernier sommet (HH)', 'fs-txa', 20, 'middle')
    s += casse(xb, lv) + text(xb + 26, lv - 16, 'CHoCH baissier', 'fs-txw', 20)
    return svg(900, 420, s, 'CHoCH baissier : en tendance haussière, le prix casse le dernier creux qui avait précédé le dernier sommet')
def choch_haussier():
    P = [(x, 450 - y) for x, y in [(50, 380), (170, 260), (250, 320), (370, 170), (450, 240), (590, 70), (800, 390)]]
    lv = P[4][1]; xb = croise(P[5], P[6], lv)
    s = f'<line class="fs-l" x1="{P[4][0]}" y1="{lv}" x2="860" y2="{lv}"/>'
    s += poly(zigzag(P[:6], 23, 2, 7), 'fs-pr') + poly(zigzag(P[5:], 24, 2, 7), 'fs-pra') + points(P, 1, 6)
    s += text(P[1][0], P[1][1] + 34, 'LL', 'fs-txm', 20, 'middle') + text(P[2][0], P[2][1] - 18, 'LH', 'fs-txm', 20, 'middle')
    s += text(P[3][0], P[3][1] + 34, 'LL', 'fs-txm', 20, 'middle')
    s += text(P[4][0], P[4][1] - 22, 'Dernier sommet (LH)', 'fs-txa', 20, 'middle')
    s += text(P[5][0], P[5][1] + 36, 'Dernier creux (LL)', 'fs-txa', 20, 'middle')
    s += casse(xb, lv) + text(xb + 26, lv + 34, 'CHoCH haussier', 'fs-txw', 20)
    return svg(900, 420, s, 'CHoCH haussier : en tendance baissière, le prix casse le dernier sommet qui avait précédé le dernier creux')
def meche_cloture():
    lv = 230
    dn = [(130, 122, 160, 152), (150, 142, 180, 172), (170, 162, 200, 192)]
    s = f'<line class="fs-l" x1="30" y1="{lv}" x2="420" y2="{lv}"/><line class="fs-l" x1="480" y1="{lv}" x2="870" y2="{lv}"/>'
    s += text(30, 40, 'Mèche sous le creux : balayage', 'fs-txw', 20) + text(480, 40, 'Clôture sous le creux : CHoCH', 'fs-txa', 20)
    for i, c in enumerate(dn): s += bougie(80 + i * 64, *c) + bougie(530 + i * 64, *c)
    s += bougie(272, 192, 186, 300, 214) + bougie(336, 214, 160, 220, 168)  # la mèche passe dessous, le corps clôture au-dessus, puis rebond
    s += casse(272, 294)
    s += bougie(722, 192, 186, 280, 264) + bougie(786, 264, 258, 318, 306)  # le corps clôture dessous, puis suite
    s += text(30, lv - 12, 'dernier creux', 'fs-txm', 20) + text(480, lv - 12, 'dernier creux', 'fs-txm', 20)
    s += text(30, 362, 'La mèche passe sous le creux,', 'fs-txm', 20) + text(30, 388, 'le corps clôture au-dessus', 'fs-txm', 20)
    s += text(480, 362, 'Le corps clôture sous', 'fs-txm', 20) + text(480, 388, 'le creux', 'fs-txm', 20)
    return svg(900, 410, s, 'À gauche, une mèche sous le creux puis une clôture au-dessus : un balayage. À droite, une clôture sous le creux : un CHoCH')
def retracement():
    P = [(50, 380), (190, 240), (290, 300), (440, 130), (600, 282), (820, 60)]
    lv = P[2][1]
    s = f'<line class="fs-l" x1="{P[2][0]}" y1="{lv}" x2="860" y2="{lv}"/>'
    s += poly(zigzag(P[:4], 31, 2, 7), 'fs-pr') + poly(zigzag(P[3:5], 32, 2, 7), 'fs-pr') + poly(zigzag(P[4:], 33, 2, 7), 'fs-pra')
    s += points(P, 1, 4) + f'<circle cx="{P[4][0]}" cy="{P[4][1]}" r="9" class="fs-pv"/>'
    s += text(P[1][0], P[1][1] - 18, 'HH', 'fs-txm', 20, 'middle')
    s += text(P[2][0], P[2][1] + 36, 'Creux de structure (HL)', 'fs-txa', 20, 'middle')
    s += text(P[3][0], P[3][1] - 18, 'Dernier sommet', 'fs-txa', 20, 'middle')
    s += text(P[4][0], lv + 36, 'Retracement profond,', 'fs-txm', 20, 'middle') + text(P[4][0], lv + 62, 'mais le creux tient', 'fs-txm', 20, 'middle')
    s += text(P[5][0], P[5][1] - 16, 'La hausse reprend', 'fs-txa', 20, 'end')
    return svg(900, 400, s, 'Un retracement profond qui ne casse pas le creux de structure : la tendance haussière continue, ce n’est pas un CHoCH')
def sequence():
    P = [(30, 390), (140, 260), (210, 320), (320, 180), (390, 240), (500, 60), (610, 300), (690, 180), (830, 400)]
    l1, l2 = P[4][1], P[6][1]
    x1, x2 = croise(P[5], P[6], l1), croise(P[7], P[8], l2)
    s = (f'<line class="fs-l" x1="{P[4][0]}" y1="{l1}" x2="700" y2="{l1}"/>'
         f'<line class="fs-l" x1="{P[6][0]}" y1="{l2}" x2="880" y2="{l2}"/>')
    s += poly(zigzag(P[:6], 41, 2, 7), 'fs-pr') + poly(zigzag(P[5:], 42, 2, 7), 'fs-pra') + points(P, 1, 8)
    s += text(P[4][0], P[4][1] + 34, 'HL', 'fs-txm', 20, 'middle')
    s += text(P[5][0], P[5][1] - 18, 'Dernier HH', 'fs-txa', 20, 'middle')
    s += casse(x1, l1) + text(x1 - 22, l1 + 32, '1. CHoCH', 'fs-txw', 20, 'end')
    s += text(P[7][0], P[7][1] - 18, '2. Sommet plus bas (LH)', 'fs-txa', 20, 'middle')
    s += casse(x2, l2) + text(x2 - 22, l2 + 32, '3. BOS baissier', 'fs-txw', 20, 'end')
    return svg(900, 420, s, 'La séquence complète : CHoCH sous le dernier creux, retracement vers un sommet plus bas, puis BOS baissier qui confirme')
def sweep_choch():
    P = [(40, 370), (180, 160), (290, 270), (420, 162), (500, 220), (590, 100), (800, 400)]
    lv = P[4][1]; xb = croise(P[5], P[6], lv)
    s = f'<line class="fs-lpd" x1="{P[1][0]}" y1="161" x2="640" y2="161"/><line class="fs-l" x1="{P[4][0]}" y1="{lv}" x2="860" y2="{lv}"/>'
    s += poly(zigzag(P[:6], 51, 2, 7), 'fs-pr') + poly(zigzag(P[5:], 52, 2, 7), 'fs-pra') + points(P, 1, 6)
    s += text(300, 140, 'Sommets égaux : Buy Side Liquidity', 'fs-txa', 20, 'middle')
    s += casse(P[5][0], P[5][1]) + text(P[5][0] + 24, P[5][1] - 20, '1. Balayage de la liquidité', 'fs-txw', 20)
    s += text(P[4][0], P[4][1] + 36, 'Dernier creux (HL)', 'fs-txm', 20, 'middle')
    s += casse(xb, lv) + text(xb + 24, lv - 16, '2. CHoCH', 'fs-txw', 20)
    return svg(900, 420, s, 'Le prix balaie la liquidité au-dessus des sommets égaux, puis casse le dernier creux par le corps : un CHoCH')
def fig(svg_, n, cap): return f'<figure>{svg_}<figcaption>Figure {n}. {esc(cap)}</figcaption></figure>'

SUPPORT = f'''<h3 id="choch-avant">Avant d’entamer la lecture</h3>
<p>Dans le module précédent, tu as découvert le BOS, un signal qui confirme la poursuite d’une tendance. Ici, nous allons aborder son opposé : le CHoCH (Change of Character), qui représente le premier indice d’un possible retournement de tendance.</p>
<p>Ces deux notions sont complémentaires et permettent, lorsqu’elles sont combinées, de mieux comprendre et interpréter la structure du marché.</p>
<p>Le CHoCH constitue également le point de départ des prochains modules : une fois qu’un potentiel retournement est identifié, l’objectif est de repérer des zones d’entrée précises, comme les Order Blocks et les Fair Value Gaps, afin de saisir les opportunités de trading.</p>
<h4>Objectifs du module</h4>
<p>À la fin de ce module, tu sauras :</p>
<ul>
<li>expliquer le CHoCH et indiquer quel niveau est cassé (tendance haussière comme baissière) ;</li>
<li>valider correctement un CHoCH avec la règle du corps ;</li>
<li>faire la différence entre le CHoCH et un simple retracement ;</li>
<li>reconnaître la séquence complète : CHoCH, retracement, puis BOS dans le nouveau sens.</li>
</ul>
<div class="encadre attention"><b>Rappel important</b>
<p>Un CHoCH constitue un premier indice de retournement, mais ne garantit en aucun cas un changement de tendance. De nombreux CHoCH échouent et le marché peut finalement reprendre sa direction initiale.</p>
<p>Il est donc essentiel de ne pas considérer ce signal comme une confirmation à lui seul. Le trading comporte un risque de perte en capital.</p></div>
<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#choch-c1">Qu’est-ce qu’un CHoCH ?</a></li>
<li><a href="#choch-c2">Valider un CHoCH</a></li>
<li><a href="#choch-c3">CHoCH, BOS et liquidité</a></li>
</ol></nav>
<h3 id="choch-c1">Chapitre 1 · Qu’est-ce qu’un CHoCH ?</h3>
<h4>1.1 Définition</h4>
<p>Le CHoCH (Change of Character, ou « changement de caractère ») représente le premier indice d’un potentiel retournement de tendance. Il apparaît lorsque le prix franchit un swing point significatif dans la direction opposée à la tendance actuelle.</p>
<p>Cette cassure traduit un changement dans la dynamique du marché : les acheteurs ou les vendeurs, jusqu’alors dominants, commencent à perdre le contrôle au profit du camp opposé.</p>
<div class="encadre attention"><b>Un signe, pas un retournement acquis</b>
<p>Lorsqu’un CHoCH apparaît, la nouvelle tendance n’est pas encore confirmée. On ne dispose pas encore d’une succession de sommets et de creux caractéristiques de cette nouvelle direction. Le marché montre simplement les premiers signes d’un possible changement de dynamique, devenant potentiellement baissier (ou haussier).</p>
<p>C’est l’évolution du prix dans les mouvements suivants qui permettra de confirmer, ou non, ce retournement.</p></div>
<h4>1.2 Le CHoCH baissier</h4>
<p>Dans une tendance haussière, le prix enchaîne des sommets de plus en plus hauts (HH) et des creux de plus en plus hauts (HL).</p>
<p>Un <b>CHoCH baissier</b> apparaît lorsque le prix casse le dernier creux supérieur (HL) ayant précédé la formation du dernier sommet. Cette cassure marque une rupture dans la structure haussière, car la succession de creux de plus en plus hauts est interrompue.</p>
{fig(choch_baissier(), 1, 'CHoCH baissier : le prix casse le creux qui avait soutenu la dernière hausse.')}
<h4>1.3 Le CHoCH haussier</h4>
<p>Dans une tendance baissière, le principe est inversé : le prix forme des sommets de plus en plus bas (LH) et des creux de plus en plus bas (LL).</p>
<p>Un <b>CHoCH haussier</b> apparaît lorsque le prix casse le dernier sommet inférieur (LH) ayant précédé la formation du dernier creux. Cette cassure signale une possible rupture de la structure baissière et un début de retournement vers la hausse.</p>
{fig(choch_haussier(), 2, 'CHoCH haussier : le prix casse le sommet qui avait précédé la dernière baisse.')}
<h4>1.4 Quel niveau doit être cassé exactement ?</h4>
<p>Comme pour le BOS, il est essentiel d’identifier le bon niveau de structure. Le niveau à surveiller correspond au dernier swing point significatif qui soutenait la tendance en cours :</p>
<ul>
<li>en tendance haussière : le dernier creux (HL) formé avant le dernier sommet (HH) ;</li>
<li>en tendance baissière : le dernier sommet (LH) formé avant le dernier creux (LL).</li>
</ul>
<div class="encadre retenir"><b>À retenir</b>
<p>Le CHoCH est le premier signe d’un possible retournement de tendance. Il apparaît lorsque le prix casse un swing point important dans la direction opposée à la tendance en cours.</p>
<ul>
<li>En tendance haussière : le prix casse le creux qui soutenait la hausse, signalant un CHoCH baissier.</li>
<li>En tendance baissière : le prix casse le sommet qui précédait la baisse, signalant un CHoCH haussier.</li>
</ul>
<p>Attention : cette cassure ne confirme pas encore un retournement. Elle indique simplement que le marché pourrait changer de direction et devenir potentiellement baissier ou haussier.</p></div>
<h3 id="choch-c2">Chapitre 2 · Valider un CHoCH</h3>
<h4>2.1 Le corps compte, pas la mèche !</h4>
<p>La règle de validation est identique à celle du BOS : une cassure est considérée comme valide uniquement lorsque le corps de la bougie clôture au-delà du niveau concerné.</p>
<p>Si seule la mèche dépasse le creux, mais que la bougie clôture au-dessus, il s’agit d’un sweep de liquidité (vu dans le module 3). Le prix est simplement allé récupérer les stops placés sous ce niveau, sans confirmer une véritable cassure.</p>
{fig(meche_cloture(), 3, 'À gauche, une mèche sous le creux : balayage. À droite, une clôture sous le creux : CHoCH.')}
<h4>2.2 Un CHoCH n’est pas un simple retracement</h4>
<p>Dans une tendance haussière, le prix effectue régulièrement des corrections, parfois importantes. Cependant, tant que le dernier creux qui soutient la tendance n’est pas cassé, la structure reste haussière.</p>
<p>Il s’agit alors d’un simple retracement et non d’un CHoCH. Même lorsqu’il est particulièrement profond, un retracement ne suffit donc pas à signaler un potentiel retournement de tendance.</p>
{fig(retracement(), 4, 'Le prix retrace, mais ne casse pas le creux : la tendance haussière continue.')}
<h3 id="choch-c3">Chapitre 3 · CHoCH, BOS et liquidité</h3>
<h4>3.1 La séquence complète</h4>
<p>Un CHoCH ne doit pas être analysé isolément. Il s’inscrit dans une séquence de mouvements qu’il est important de comprendre pour identifier et confirmer un retournement de tendance.</p>
<ol>
<li><b>CHoCH</b> : le prix casse le dernier creux (HL) en tendance haussière. C’est le premier signe d’un possible retournement baissier.</li>
<li><b>Retracement</b> : le prix remonte, mais ne parvient pas à atteindre son précédent sommet. Il forme alors un sommet plus bas (LH), caractéristique d’un affaiblissement de la structure haussière.</li>
<li><b>BOS baissier</b> : le prix repart à la baisse et casse le creux formé après le CHoCH. Cette nouvelle cassure confirme la mise en place d’une structure baissière et signale la poursuite du mouvement dans cette direction.</li>
</ol>
{fig(sequence(), 5, 'Le CHoCH ouvre la possibilité d’un retournement, le BOS dans le nouveau sens le confirme.')}
<h4>3.2 Comment distinguer un BOS d’un CHoCH ?</h4>
<div class="tableau"><table>
<thead><tr><th scope="col"></th><th scope="col">BOS</th><th scope="col">CHoCH</th></tr></thead>
<tbody>
<tr><th scope="row">Direction de la cassure</th><td>Dans le sens de la tendance</td><td>Dans le sens opposé à la tendance</td></tr>
<tr><th scope="row">Ce qu’il signale</th><td>La tendance continue</td><td>Un retournement est possible</td></tr>
<tr><th scope="row">Niveau cassé</th><td>Dernier sommet (haussier) ou dernier creux (baissier)</td><td>Creux (en hausse) ou sommet (en baisse) qui soutenait la tendance</td></tr>
<tr><th scope="row">Conséquence sur la structure</th><td>Nouveau HH ou nouveau LL</td><td>Interruption de la série de HL ou de LH</td></tr>
<tr><th scope="row">Certitude</th><td>Plutôt forte si la cassure tient</td><td>Faible tant que la nouvelle tendance n’est pas confirmée</td></tr>
</tbody></table></div>
<h4>3.3 Le lien avec la liquidité</h4>
<p>Rappelle-toi le module 3 : le prix va souvent chercher la liquidité disponible avant d’amorcer un retournement. C’est pourquoi un CHoCH apparaît fréquemment juste après un sweep de liquidité. Par exemple, le prix vient récupérer la <i>Buy Side Liquidity</i> située au-dessus de sommets égaux, avant de repartir à la baisse et de casser le dernier creux (HL).</p>
<p>Le sweep de liquidité peut ainsi précéder le retournement, tandis que le CHoCH en constitue le premier signal visible.</p>
<p>On retrouve ici la logique du modèle AMD étudié au module 1 : la phase de manipulation (sweep de liquidité) précède généralement une phase d’expansion dans la direction opposée. Le CHoCH permet alors de repérer l’un des premiers signes de ce changement de dynamique.</p>
{fig(sweep_choch(), 6, 'Balayage de la liquidité au-dessus des sommets égaux, puis CHoCH : le creux est cassé par le corps.')}
<div class="encadre exemple"><b>Exemple fictif sur une paire de devises en H1</b>
<p>La tendance est haussière. Le dernier sommet est à 1,0935, le creux qui l’a précédé à 1,0860. Le prix monte balayer les sommets avec une mèche à 1,0942, puis chute.</p>
<p>Une bougie clôture à 1,0852, sous 1,0860 : c’est un CHoCH baissier. Le prix descend jusqu’à 1,0830.</p>
<p>Il retrace ensuite jusqu’à 1,0885 (sommet plus bas que 1,0935), puis une bougie clôture à 1,0824, sous 1,0830 : c’est un BOS baissier qui confirme le retournement. Le trader qui cherche à vendre ne le fait pas sur le CHoCH lui-même, mais sur le retracement vers une zone d’intérêt. Les niveaux sont inventés.</p></div>
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 5</p>'''

def php(titre, support, support_titre):
    return '\n'.join(['<?php', 'declare(strict_types=1);', '',
        f'/* Fiche « {titre} » : générée le 16/12/2026 (gen_choch.py). La diapo de Weizix est mise telle quelle, en images, dans la leçon ; la fiche ne garde que le support. */', '',
        'return [', f"    'titre' => {json.dumps(titre, ensure_ascii=False)},", "    'diapo' => [],",
        f"    'support_titre' => {json.dumps(support_titre, ensure_ascii=False)},",
        "    'support' => <<<'HTML'\n" + support + "\nHTML,", '];']) + '\n'
if __name__ == '__main__':
    open('/home/claude/noweiz-academy/app/fiches/change-of-character.php', 'w').write(php('Change of Character, module 5 (Weizix) : support de cours', SUPPORT, 'Module 5 · Change of Character'))
    html = ('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            '<link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css">'
            '<link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
            '<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">Module 5 · Change of Character</span><span class="support-v">Replier</span></summary>'
            '<div class="support-corps">' + SUPPORT + '</div></details></main></body></html>')
    open('/home/claude/noweiz-academy/outils/apercu_choch.html', 'w').write(html)
    print('ok', len(SUPPORT))
