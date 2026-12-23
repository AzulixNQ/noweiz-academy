"""Génère app/fiches/fibonacci-ote.php (Weizix, ICT module 10 « Fibonacci et zone OTE ») : son support de cours « Bloc 4 Module 10 » (22/12/2026).
La diapo est mise telle quelle, en images, dans la leçon : la fiche ne garde que le support."""
import sys
sys.path.insert(0, '/home/claude/fiches_gen')
sys.path.insert(0, '/home/claude/noweiz-academy/outils')
from svg import *
from gen_ob import php
import re
_fl = arrow
def arrow(*k, **o): return re.sub(r' style="fill:var\(--fc\)"', ' class="fs-p"', _fl(*k, **o))   # pas de style en ligne

# ------------------------------------------------------------------ schémas ----
# NB : y écran (plus petit = plus haut) ; .fs-tx impose 20 px : les schémas sont dessinés pour ce corps.
N = {0: '0', .5: '0,5', .618: '0,618', .705: '0,705', .79: '0,79', 1: '1'}
# une jambe : p = 0 (départ, niveau 1) → 100 (arrivée, niveau 0), puis le retour dans l'OTE et la reprise ; x de 0 à 1
IMP = [(0, 0), (.09, 28), (.13, 18), (.23, 52), (.27, 43), (.40, 100)]
RET = [(.40, 100), (.50, 62), (.55, 70), (.68, 29.5)]
REP = [(.68, 29.5), (.78, 60), (.83, 52), (.94, 92)]
def jambe(x0, w, Y, avant=((-.06, 14),), suite=True):
    P = list(avant) + IMP + RET[1:] + (REP[1:] if suite else [])
    return poly([(x0 + x * w, Y(p)) for x, p in P])
def fibo(xa, xb, Y1, Y0, lv=(0, .5, .618, .705, .79, 1), warn=False, labs=True, ote=True):
    y = lambda L: Y0 + (Y1 - Y0) * L
    s = ''
    if ote:
        a, b = sorted((y(.618), y(.79)))
        s += f'<rect class="{"fs-zonew" if warn else "fs-va"}" x="{xa:.1f}" y="{a:.1f}" width="{xb - xa:.1f}" height="{b - a:.1f}"/>'
    for L in lv:
        s += f'<line class="{"fs-warn" if warn else ("fs-lpd" if L in (.618, .79) else "fs-l")}" x1="{xa:.1f}" y1="{y(L):.1f}" x2="{xb:.1f}" y2="{y(L):.1f}"' + (' stroke-width="1.6" stroke-dasharray="7 7"' if warn else '') + '/>'
        if labs: s += text(xb + 8, y(L) + 7, N[L], 'fs-txw' if warn else ('fs-txa' if L in (.618, .705, .79) else 'fs-txm'), 20)
    return s, y
def pt(x, y, warn=False): return f'<circle cx="{x:.1f}" cy="{y:.1f}" r="8" class="{"fs-warn" if warn else "fs-p"}"/>'
def trace():
    """le bon tracé (1 → 2, de gauche à droite) et l'erreur : un petit swing sans importance"""
    s = text(30, 30, 'Bon tracé : de gauche à droite', 'fs-txa') + text(480, 30, 'Erreur : un petit swing', 'fs-txw')
    Y = lambda p: 340 - p / 100 * 260
    f, y = fibo(50, 345, Y(0), Y(100), lv=(0, .5, .618, .79, 1)); x0, w = 60, 300
    s += f + jambe(x0, w, Y) + pt(x0, Y(0)) + pt(x0 + .4 * w, Y(100)) + text(x0 - 2, Y(0) + 32, '1', 'fs-txa', anchor='middle') + text(x0 + .4 * w, Y(100) - 16, '2', 'fs-txa', anchor='middle')
    s += arrow(100, 396, 250, 396) + text(262, 402, 'du plus ancien au plus récent', 'fs-tx')
    x0, w = 510, 300; f2, _ = fibo(560, 800, Y(18), Y(52), lv=(0, 1), warn=True, labs=False)
    s += f2 + jambe(x0, w, Y) + pt(x0 + .13 * w, Y(18), True) + pt(x0 + .23 * w, Y(52), True)
    s += text(x0 + .13 * w + 4, Y(18) + 34, '1', 'fs-txw', anchor='middle') + text(x0 + .23 * w - 8, Y(52) - 14, '2', 'fs-txw', anchor='end') + text(870, 402, 'La vraie jambe est ignorée', 'fs-txw', anchor='end')
    return svg(900, 420, s, 'À gauche, le bon tracé : du point 1 (le plus ancien) au point 2 (le plus récent), sur la jambe importante. À droite, l’erreur classique : un petit swing sans rapport avec la vraie jambe du mouvement.')
def sens():
    """haussier (du swing low au swing high) et baissier (du swing high au swing low)"""
    s = text(30, 30, 'Haussier : du swing low au swing high', 'fs-txa') + text(480, 30, 'Baissier : du swing high au swing low', 'fs-txa')
    for k, (X0, mir) in enumerate([(50, False), (500, True)]):
        Y = (lambda p: 84 + p / 100 * 250) if mir else (lambda p: 350 - p / 100 * 250)
        x0, w = X0 + 10, 300; f, y = fibo(X0, X0 + 300, Y(0), Y(100))
        s += f + jambe(x0, w, Y) + pt(x0, Y(0)) + pt(x0 + .4 * w, Y(100)) + pt(x0 + .68 * w, Y(29.5))
        s += text(x0 + 14, Y(0) + (-14 if mir else 28), '1', 'fs-txa', anchor='middle') + text(x0 + .4 * w, Y(100) + (32 if mir else -14), '2', 'fs-txa', anchor='middle')
        s += text(X0, 405, 'OTE dans le premium : vente' if mir else 'OTE dans le discount : achat', 'fs-tx')
    return svg(900, 420, s, 'À gauche, un fibo haussier : du swing low (1) au swing high (2), le prix revient dans l’OTE, dans la partie basse. À droite, un fibo baissier : du swing high (1) au swing low (2), le prix revient dans l’OTE, dans la partie haute.')
def premium():
    Y = lambda p: 370 - p / 100 * 320
    f, y = fibo(120, 640, Y(0), Y(100))
    s = f'<rect x="120" y="{y(0):.1f}" width="520" height="{y(.5) - y(0):.1f}" fill="rgba(255,255,255,.06)"/>' + f + jambe(150, 480, Y)
    s += text(135, y(0) + 30, 'PREMIUM : cher', 'fs-tx')
    s += text(628, y(1) - 14, 'DISCOUNT : bon marché', 'fs-txm', anchor='end') + text(720, y(.5) + 7, 'équilibre', 'fs-txm') + text(720, y(.705) + 7, 'zone OTE', 'fs-txa') + pt(150 + .68 * 480, Y(29.5))
    return svg(900, 420, s, 'Le niveau 0,5 sépare le premium (au-dessus, cher) du discount (en dessous, bon marché). Sur un mouvement haussier, la zone OTE, entre 0,618 et 0,79, est dans le discount.')
def fig(svg_, n, cap): return f'<figure>{svg_}<figcaption>Figure {n}. {esc(cap)}</figcaption></figure>'

SUPPORT = f'''<h3 id="ote-avant">Avant d’entamer la lecture</h3>
<p>Tu sais désormais analyser la structure du marché, identifier les zones de liquidité et repérer les zones clés comme les Order Blocks, les FVG ou encore les BPR. Mais une question essentielle reste à résoudre : où se situe le meilleur point d’entrée ?</p>
<p>Entrer trop tôt, c’est risquer de subir un retracement plus important avant que le mouvement ne se fasse. Entrer trop tard, c’est prendre le risque de manquer une bonne partie du mouvement.</p>
<p>C’est là qu’intervient l’outil Fibonacci. Il permet de mesurer le retracement d’une impulsion et d’identifier les niveaux où le prix se trouve en zone de prime (Premium) ou de discount (Discount). Dans cette logique, la zone OTE (Optimal Trade Entry) permet de cibler une zone de retracement privilégiée par l’approche ICT pour rechercher des entrées à fort potentiel.</p>
<h4>Objectifs du module</h4>
<p>À la fin de ce module, tu sauras :</p>
<ul>
<li>placer correctement un Fibonacci ;</li>
<li>retenir la règle principale (on déroule le fibo de la gauche vers la droite) ;</li>
<li>connaître la zone OTE ;</li>
<li>comprendre les notions de premium, de discount et d’équilibre.</li>
</ul>
<div class="encadre attention"><b>Rappel important</b>
<p>Ce document explique une méthode d’analyse. Une zone OTE n’est pas une garantie : le prix peut la traverser sans réagir. Le trading comporte un risque de perte en capital.</p></div>
<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#ote-c1">Comprendre à quoi sert le Fibonacci</a></li>
<li><a href="#ote-c2">Placer correctement son Fibonacci</a></li>
<li><a href="#ote-c3">La zone OTE et son utilisation</a></li>
</ol></nav>
<h3 id="ote-c1">Chapitre 1 · Comprendre à quoi sert le Fibonacci</h3>
<h4>1.1 À quoi sert le Fibonacci en trading ?</h4>
<p>Le marché évolue rarement en ligne droite. Après un mouvement haussier ou baissier, le prix marque souvent une pause et effectue un retracement, c’est-à-dire qu’il revient sur une partie du mouvement précédent avant de potentiellement reprendre sa direction initiale.</p>
<p>L’outil Fibonacci permet de mesurer ce retracement en identifiant différents niveaux exprimés en pourcentage de l’impulsion précédente. Ces niveaux aident à repérer les zones où le prix pourrait réagir et offrent ainsi des repères pour anticiper des points d’entrée potentiels.</p>
<h4>1.2 Le Swing High et le Swing Low</h4>
<p>Pour tracer un Fibonacci, tu as besoin de deux points de référence qui délimitent le mouvement à mesurer :</p>
<ul>
<li>le <b>Swing High</b> : le sommet d’un mouvement, identifiable par un point haut entouré de prix plus bas ;</li>
<li>le <b>Swing Low</b> : le creux d’un mouvement, identifiable par un point bas entouré de prix plus hauts.</li>
</ul>
<p>Ces deux extrêmes permettent de définir l’impulsion sur laquelle tu vas appliquer ton Fibonacci. Ils correspondent souvent aux points à l’origine d’une cassure de structure (BOS) ou d’un changement de caractère (CHoCH).</p>
<h4>1.3 Les niveaux à connaître</h4>
<div class="tableau"><table>
<thead><tr><th>Niveau</th><th>Rôle</th><th>À retenir</th></tr></thead>
<tbody>
<tr><td>0</td><td>Un des deux bouts du mouvement</td><td>Départ du retracement (le swing qui vient d’être formé)</td></tr>
<tr><td>0,5</td><td>Équilibre</td><td>Sépare le premium et le discount</td></tr>
<tr><td>0,618</td><td>Début de l’OTE</td><td>Bord « peu profond » de la zone d’entrée</td></tr>
<tr><td>0,705</td><td>Milieu de l’OTE</td><td>Niveau très regardé, point d’entrée idéal</td></tr>
<tr><td>0,786 (ou 0,79)</td><td>Fin de l’OTE</td><td>Bord « profond » de la zone d’entrée</td></tr>
<tr><td>1</td><td>L’autre bout du mouvement</td><td>Si le prix le casse, le scénario est invalidé</td></tr>
</tbody></table></div>
<div class="encadre retenir"><b>À retenir</b>
<p>Un fibo mesure un retracement. Il se trace sur une jambe précise, entre un swing low et un swing high.</p></div>
<h3 id="ote-c2">Chapitre 2 · Placer correctement son Fibonacci</h3>
<h4>2.1 La règle fondamentale pour placer un fibo</h4>
<p>Le Fibonacci se trace toujours dans le sens chronologique du marché : tu pars du point le plus ancien, situé à gauche du graphique, pour rejoindre le point le plus récent, situé à droite.</p>
<p>Il ne faut jamais inverser cet ordre. Si ton premier point se trouve à droite du second, ton Fibonacci est tracé à l’envers et tes niveaux seront inversés.</p>
<p>Retiens une règle simple : toujours tracer ton Fibonacci de gauche à droite, du point de départ au point d’arrivée du mouvement.</p>
{fig(trace(), 1, 'À gauche, le bon tracé (point 1 puis point 2, de gauche à droite). À droite, l’erreur classique : un petit swing sans rapport avec la vraie jambe.')}
<h4>2.2 Fibo haussier : du swing low au swing high</h4>
<p>Lorsqu’un marché effectue une impulsion haussière, tu attends un retracement baissier pour chercher une opportunité d’achat :</p>
<ul>
<li>point 1 : le Swing Low, qui correspond au point de départ de l’impulsion ;</li>
<li>point 2 : le Swing High, qui marque le sommet de cette impulsion ;</li>
<li><b>zone OTE</b> : elle se situe dans la partie basse de l’impulsion haussière, appelée zone de Discount. C’est dans cette zone que tu recherches une opportunité d’achat.</li>
</ul>
<p>L’objectif est donc d’attendre que le prix revienne dans une zone plus favorable avant de se positionner à l’achat, plutôt que de poursuivre le mouvement à la hausse.</p>
<h4>2.3 Fibo baissier : du swing high au swing low</h4>
<p>La logique est exactement la même, mais dans le sens inverse. Lorsqu’un marché effectue une impulsion baissière, tu attends un retracement haussier pour rechercher une opportunité de vente :</p>
<ul>
<li>point 1 : le Swing High, qui correspond au point de départ de l’impulsion ;</li>
<li>point 2 : le Swing Low, qui marque le creux de cette impulsion ;</li>
<li><b>zone OTE</b> : elle se situe dans la partie haute de l’impulsion baissière, appelée zone de Premium. C’est dans cette zone que tu recherches une opportunité de vente.</li>
</ul>
<p>L’objectif est donc d’attendre que le prix remonte vers une zone plus favorable avant de se positionner à la vente, plutôt que de vendre directement après une forte baisse.</p>
{fig(sens(), 2, 'Fibo haussier à gauche, fibo baissier à droite. Dans les deux cas, le prix revient dans l’OTE avant de repartir.')}
<h4>2.4 Comment choisir les deux points de ton Fibonacci ?</h4>
<p>Pour tracer correctement ton Fibonacci, tu dois simplement repérer le début et la fin du dernier mouvement qui a cassé la structure du marché.</p>
<ul>
<li>Repère la cassure de structure (BOS ou CHoCH). C’est le mouvement que tu vas chercher à mesurer.</li>
<li>Trouve le point de départ : repère le dernier creux avant une impulsion haussière, ou le dernier sommet avant une impulsion baissière.</li>
<li>Trouve le point d’arrivée : repère le sommet atteint pour une impulsion haussière, ou le creux atteint pour une impulsion baissière.</li>
<li>Prends toujours les extrêmes des mèches, pas seulement les corps des bougies.</li>
</ul>
<div class="encadre retenir"><b>À retenir</b>
<p>Pour bien placer ton fibo :</p>
<ol>
<li>repère le swing low et le swing high de la jambe importante ;</li>
<li>trace toujours de gauche vers la droite ;</li>
<li>mèche à mèche, sur les extrêmes ;</li>
<li>mets à jour ton tracé si un nouvel extrême se forme.</li>
</ol></div>
<h3 id="ote-c3">Chapitre 3 · La zone OTE et son utilisation</h3>
<h4>3.1 Qu’est-ce que la zone OTE ?</h4>
<p>OTE signifie Optimal Trade Entry, que l’on peut traduire par « entrée de trade optimale ». Sur le Fibonacci, elle correspond à la zone comprise entre les niveaux 0,618 et 0,79, avec le niveau 0,705 comme point central.</p>
<p>Pourquoi cette zone est-elle intéressante dans l’approche ICT ? Elle permet de rechercher une entrée avec plusieurs avantages :</p>
<ul>
<li><b>un meilleur prix d’entrée</b> : tu achètes plus bas dans une impulsion haussière ou tu vends plus haut dans une impulsion baissière ;</li>
<li><b>un stop-loss plus proche</b> : tu peux placer ton invalidation au-delà du dernier sommet ou creux qui définit ton mouvement ;</li>
<li><b>un meilleur rapport gain/risque</b> : tu risques relativement peu par rapport au potentiel de gain visé.</li>
</ul>
<h4>3.2 Premium, discount et équilibre</h4>
<p>Le niveau 0,5 (50 %) du Fibonacci représente le milieu du scénario. Il divise le mouvement en deux zones :</p>
<ul>
<li><b>premium</b> (au-dessus de 0,5) : le prix est considéré comme relativement cher. C’est une zone où l’on privilégie les ventes ;</li>
<li><b>discount</b> (en dessous de 0,5) : le prix est considéré comme relativement bon marché. C’est une zone où l’on privilégie les achats.</li>
</ul>
{fig(premium(), 3, 'Le 0,5 sépare le premium (en haut) du discount (en bas). L’OTE d’un mouvement haussier est dans le discount.')}
<p>La logique est simple : on cherche à acheter bas et à vendre haut, plutôt que de prendre position à n’importe quel prix.</p>
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 10</p>'''

if __name__ == '__main__':
    out = php('Fibonacci et zone OTE, module 10 (Weizix) : support de cours', SUPPORT, 'Module 10 · Fibonacci et zone OTE').replace('(gen_ob.py)', '(gen_ote.py)').replace('le 17/12/2026', 'le 22/12/2026')
    open('/home/claude/noweiz-academy/app/fiches/fibonacci-ote.php', 'w').write(out)
    html = ('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            '<link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css">'
            '<link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
            '<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">Module 10 · Fibonacci et zone OTE</span><span class="support-v">Replier</span></summary>'
            '<div class="support-corps">' + SUPPORT + '</div></details></main></body></html>')
    open('/home/claude/noweiz-academy/outils/apercu_ote.html', 'w').write(html)
    print('ok', len(SUPPORT))
