"""Génère app/fiches/liquidite.php (Weizix, ICT module 3 « Liquidité ») : son support de cours « Bloc 1 Module 3 » (14/12/2026).
La diapo est mise telle quelle, en images, dans la leçon : la fiche ne garde que le support."""
import sys, json, math
sys.path.insert(0, '/home/claude/fiches_gen')
from svg import *

# ------------------------------------------------------------------ schémas ----
def bougie(x, o, h, l, c, w=46, cls=None):
    cls = cls or ('fs-up' if c <= o else 'fs-dn')  # y écran : plus petit = plus haut
    top, bot = min(o, c), max(o, c)
    return (f'<line class="{cls}" x1="{x}" y1="{h}" x2="{x}" y2="{l}" stroke-width="3"/>'
            f'<rect class="{cls}" x="{x - w / 2}" y="{top}" width="{w}" height="{max(3, bot - top)}"/>')
# NB : .fs-tx impose 20 px (la feuille de style l'emporte sur l'attribut) : les schémas sont dessinés pour ce corps.
def swings():
    s = text(220, 40, 'Swing low : le V', 'fs-txa', 20, 'middle')
    s += bougie(130, 120, 100, 160, 145) + bougie(220, 160, 148, 230, 180) + bougie(310, 190, 125, 205, 135)
    s += '<line class="fs-l" x1="70" y1="230" x2="370" y2="230"/><circle cx="220" cy="230" r="7" class="fs-p"/>'
    s += text(220, 272, 'Le plus bas des trois', 'fs-txm', 20, 'middle') + text(220, 304, 'Dessous : la SSL', 'fs-txa', 20, 'middle')
    o = 460
    s += text(o + 220, 40, 'Swing high : le V inversé', 'fs-txa', 20, 'middle')
    s += bougie(o + 130, 205, 165, 220, 175) + bougie(o + 220, 165, 90, 175, 130) + bougie(o + 310, 140, 118, 200, 190)
    s += f'<line class="fs-l" x1="{o + 70}" y1="90" x2="{o + 370}" y2="90"/><circle cx="{o + 220}" cy="90" r="7" class="fs-p"/>'
    s += text(o + 220, 272, 'Le plus haut des trois', 'fs-txm', 20, 'middle') + text(o + 220, 304, 'Au-dessus : la BSL', 'fs-txa', 20, 'middle')
    return svg(900, 330, s, 'Un swing low et un swing high sur trois bougies')
def equal_highs():
    lv = 150
    P = [(40, 360), (190, lv), (290, 260), (420, lv + 2), (520, 250), (640, 80), (700, 290), (800, 360)]
    s = f'<line class="fs-l" x1="130" y1="{lv}" x2="700" y2="{lv}"/>'
    s += poly(zigzag(P[:6], 3, 2, 7), 'fs-pr') + poly(zigzag(P[5:], 4, 2, 7), 'fs-pra')
    s += ''.join(f'<circle cx="{x}" cy="{y}" r="7" class="fs-p"/>' for x, y in (P[1], P[3]))
    s += text(40, 60, 'Equal highs : tout le monde voit le même niveau', 'fs-txm', 20)
    s += '<circle cx="640" cy="80" r="18" class="fs-warn"/>' + text(672, 74, 'Balayage :', 'fs-txw', 20) + text(672, 100, 'les stops sont pris', 'fs-txw', 20)
    s += text(860, 396, 'Puis le prix repart dans l’autre sens', 'fs-txm', 20, 'end')
    return svg(900, 420, s, 'Deux sommets au même niveau, puis un balayage au-dessus : les stops sont pris')
def ligne_tendance():
    # ligne de (60, 380) à (760, 128) : y = 380 - 0.36 (x - 60)
    L = lambda x: 380 - .36 * (x - 60)
    P = [(60, L(60)), (170, 250), (240, L(240)), (360, 170), (430, L(430)), (550, 80), (610, L(610) + 70), (700, 40), (840, 10)]
    s = f'<line class="fs-lpd" x1="40" y1="{L(40):.1f}" x2="800" y2="{L(800):.1f}"/>'
    s += poly(zigzag(P[:6], 6, 2, 7), 'fs-pr') + poly(zigzag(P[5:], 7, 2, 7), 'fs-pra')
    s += ''.join(f'<circle cx="{x}" cy="{y:.1f}" r="7" class="fs-p"/>' for x, y in P[0:5:2])
    s += text(90, 420, 'Trois touches : la ligne est validée', 'fs-txa', 20)
    s += f'<circle cx="610" cy="{L(610) + 70:.1f}" r="18" class="fs-warn"/>' + text(645, L(610) + 78, 'Balayage sous la ligne,', 'fs-txw', 20) + text(645, L(610) + 104, 'puis reprise', 'fs-txw', 20)
    s += text(40, 40, 'Les acheteurs placent leurs stops sous la ligne', 'fs-txm', 20)
    return svg(900, 440, s, 'Le prix casse brièvement la ligne de tendance, prend les stops placés dessous, puis repart')
def range_():
    hi, lo = 140, 300
    s = f'<rect class="fs-zone" x="40" y="{hi}" width="560" height="{lo - hi}"/>'
    s += f'<line class="fs-l" x1="40" y1="{hi}" x2="760" y2="{hi}"/><line class="fs-l" x1="40" y1="{lo}" x2="760" y2="{lo}"/>'
    P = [(40, 230), (100, hi + 8), (160, lo - 8), (220, hi + 6), (280, lo - 4), (340, hi + 8), (400, lo - 6), (460, hi + 12), (530, 80), (620, lo - 6), (660, 360), (780, 190)]
    s += poly(zigzag(P[:8], 8, 2, 7), 'fs-pr') + poly(zigzag(P[7:], 9, 2, 7), 'fs-pra')
    s += text(40, hi - 16, 'Au-dessus : buy side liquidity', 'fs-txa', 20) + text(40, lo + 34, 'En dessous : sell side liquidity', 'fs-txa', 20)
    s += '<circle cx="530" cy="80" r="18" class="fs-warn"/>' + text(562, 60, '1. Le prix prend', 'fs-txw', 20) + text(562, 86, 'les ordres du haut', 'fs-txw', 20)
    s += '<circle cx="660" cy="360" r="18" class="fs-warn"/>' + text(692, 368, '2. Puis ceux du bas', 'fs-txw', 20)
    return svg(900, 400, s, 'Dans un range, les deux extrémités sont des réserves de liquidité')
def interne_externe():
    hi, lo = 70, 370
    s = f'<line class="fs-lpd" x1="30" y1="{hi}" x2="870" y2="{hi}"/><line class="fs-lpd" x1="30" y1="{lo}" x2="870" y2="{lo}"/>'
    P = [(70, 345), (150, 250), (200, 295), (280, 215), (330, 262), (410, 190), (460, 236), (540, 160), (590, 205), (680, 82), (760, 260)]
    s += poly(zigzag(P, 10, 2, 7), 'fs-pr')
    for k in (2, 4, 6, 8): x, y = P[k]; s += f'<circle cx="{x}" cy="{y}" r="7" class="fs-pv"/>'
    for k in (1, 3, 5, 7): x, y = P[k]; s += f'<circle cx="{x}" cy="{y}" r="7" class="fs-p"/>'
    s += text(30, hi - 20, 'Externe : au-dessus du plus haut du range', 'fs-txa', 20)
    s += text(30, lo + 36, 'Externe : sous le plus bas du range', 'fs-txa', 20)
    s += text(620, 318, 'Interne : derrière les', 'fs-txm', 20) + text(620, 344, 'petits swing points', 'fs-txm', 20)
    return svg(900, 420, s, 'La liquidité externe se trouve aux extrémités du range, la liquidité interne derrière les petits swing points')
def fig(svg_, n, cap): return f'<figure>{svg_}<figcaption>Figure {n}. {esc(cap)}</figcaption></figure>'

SUPPORT = f'''<h3 id="liq-avant">Avant d’entamer la lecture</h3>
<p>Dans le module 1, tu as découvert que les gros acteurs du marché ont besoin de contreparties pour exécuter leurs ordres. Pour les trouver, ils s’intéressent aux zones où les ordres des autres traders sont regroupés : c’est là que se concentre la liquidité.</p>
<p>Dans le module 2, tu as appris à analyser la structure du marché à travers ses sommets et ses creux. Ce troisième module fait le lien entre ces deux notions. Tu vas apprendre à identifier précisément les zones de liquidité, à comprendre pourquoi et comment le prix vient les chercher, puis à utiliser ces informations pour définir tes objectifs de prix et positionner tes protections.</p>
<p>La liquidité est l’un des piliers fondamentaux de l’approche ICT/SMC. Elle permet de mieux comprendre les mouvements du prix et les zones vers lesquelles il est susceptible de se diriger. C’est aussi une notion indispensable pour aborder les prochains concepts, comme le BOS, le CHoCH, les Order Blocks ou encore les Fair Value Gaps.</p>
<h4>Objectifs du module</h4>
<p>À la fin de ce module, tu sauras :</p>
<ul>
<li>définir un swing point (high et low), et savoir où se cache la liquidité derrière eux ;</li>
<li>distinguer la buy side liquidity de la sell side liquidity ;</li>
<li>reconnaître les différentes liquidités : equal highs et lows, lignes de tendance et ranges ;</li>
<li>comprendre la liquidité interne et externe.</li>
</ul>
<div class="encadre attention"><b>Rappel important</b>
<p>Comme pour les modules précédents, il est essentiel de garder à l’esprit que les intentions attribuées aux grands acteurs du marché reposent sur une interprétation du comportement du prix. Il ne s’agit pas d’une observation directe de leurs ordres ou de leurs décisions.</p>
<p>Les zones de liquidité permettent d’identifier des niveaux où le prix est susceptible de réagir, mais elles ne garantissent en aucun cas un retournement. Elles doivent être considérées comme des zones d’intérêt et non comme des signaux certains.</p>
<p>Enfin, n’oublie pas que le trading comporte un risque de perte en capital.</p></div>
<nav class="sommaire" aria-label="Sommaire du support"><ol>
<li><a href="#liq-c1">Qu’est-ce que la liquidité ?</a></li>
<li><a href="#liq-c2">Les swing points : où se cache la liquidité</a></li>
<li><a href="#liq-c3">Les grandes réserves de liquidité</a></li>
<li><a href="#liq-c4">Liquidité interne et externe</a></li>
</ol></nav>
<h3 id="liq-c1">Chapitre 1 · Qu’est-ce que la liquidité ?</h3>
<h4>1.1 Une définition</h4>
<p>Dans son sens général, la liquidité d’un marché correspond à sa capacité à permettre l’achat ou la vente d’un actif sans provoquer de variation importante de son prix.</p>
<p>En ICT/SMC, le terme prend une signification plus spécifique : il désigne les zones de prix où se concentrent les ordres en attente, notamment les ordres stop et les ordres limites.</p>
<p>Plus les ordres sont nombreux à un niveau donné, plus la liquidité y est importante. À l’inverse, lorsqu’une zone contient peu d’ordres, le prix a tendance à la traverser plus rapidement, car il rencontre moins de contreparties.</p>
<h4>1.2 Qu’est-ce qui pousse le prix à aller chercher la liquidité ?</h4>
<p>Souviens-toi du module 1 : lorsqu’un acteur institutionnel souhaite acheter une quantité importante, il ne peut pas exécuter tous ses ordres instantanément sans risquer de faire monter le prix contre lui. Pour réaliser ses achats dans de bonnes conditions, il a besoin de suffisamment de vendeurs en face de lui.</p>
<p>Selon le modèle ICT/SMC, ces contreparties se trouvent notamment dans les zones où les ordres sont concentrés : les zones de liquidité.</p>
<p>Le prix peut donc se diriger vers ces zones, non pas par hasard, mais parce qu’elles représentent des endroits où les gros acteurs sont susceptibles de trouver les contreparties nécessaires à l’exécution de leurs ordres.</p>
<h4>1.3 Les ordres stop : le moteur de la liquidité</h4>
<p>Un élément technique est essentiel pour comprendre le fonctionnement de la liquidité : un stop loss est un ordre conditionnel qui, une fois son niveau atteint, se déclenche et devient un ordre au marché.</p>
<p>Concrètement :</p>
<ul>
<li>un trader acheteur (position longue) place généralement son stop loss sous son prix d’entrée. Lorsqu’il est déclenché, il génère un ordre de vente ;</li>
<li>un trader vendeur (position courte) place généralement son stop loss au-dessus de son prix d’entrée. Lorsqu’il est déclenché, il génère un ordre d’achat ;</li>
<li>les traders qui anticipent une cassure placent également des ordres d’achat au-dessus des résistances et des ordres de vente sous les supports.</li>
</ul>
<p>Lorsque le prix atteint ces niveaux, les différents ordres peuvent se déclencher et générer un afflux d’ordres d’achat ou de vente.</p>
<p>Ces concentrations d’ordres représentent des zones importantes de liquidité. Elles peuvent notamment attirer l’attention des gros acteurs à la recherche de contreparties pour exécuter leurs transactions.</p>
<p>C’est pourquoi les zones où se concentrent les stop loss et les ordres de cassure constituent des niveaux particulièrement intéressants à surveiller dans l’approche ICT/SMC.</p>
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li>La liquidité correspond aux concentrations d’ordres à certains niveaux de prix, notamment les stop loss et les ordres stop entry (buy stop et sell stop).</li>
<li>Un stop est un ordre qui se déclenche : le stop d’un acheteur est une vente, celui d’un vendeur est un achat.</li>
<li>Le prix est attiré vers ces zones parce que les gros acteurs y trouvent des contreparties.</li>
</ul></div>
<h3 id="liq-c2">Chapitre 2 · Les swing points : où se cache la liquidité</h3>
<p>La majeure partie de la liquidité se concentre au-delà des swing highs et des swing lows, autrement dit derrière les sommets et les creux clairement identifiables sur le graphique.</p>
<p>Pour bien comprendre où se situent ces zones de liquidité, il est donc essentiel de savoir repérer et identifier précisément ces points de structure avant d’aller plus loin.</p>
<h4>2.1 Identifier et comprendre les swing highs et les swing lows</h4>
<p>La méthode la plus simple pour identifier un swing high ou un swing low consiste à observer trois bougies consécutives :</p>
<ul>
<li>un <b>swing low</b> se forme lorsque la bougie centrale présente un plus bas (low) inférieur à celui des deux bougies qui l’entourent. Les trois bougies forment ainsi une structure en V, avec le point le plus bas au centre ;</li>
<li>un <b>swing high</b> se forme à l’inverse, lorsque la bougie centrale présente un plus haut (high) supérieur à celui des deux bougies qui l’entourent. La structure obtenue ressemble alors à un V inversé.</li>
</ul>
{fig(swings(), 1, 'Un swing low et un swing high sur trois bougies. Les stops s’accumulent derrière ces extrêmes.')}
<div class="encadre attention"><b>Attention à ne pas confondre avec les HL et LH</b>
<p>Les notions de HL (Higher Low) et de LH (Lower High), vues dans le module 2, servent à analyser la structure du marché en comparant plusieurs sommets et creux entre eux. Elles permettent notamment d’identifier la direction de la tendance.</p>
<p>Ici, la logique est différente : un swing high ou un swing low correspond simplement à une configuration locale de trois bougies, définie par la position de leur plus haut ou de leur plus bas. Ainsi, un swing low peut aussi bien correspondre à un HL (Higher Low) qu’à un LL (Lower Low), selon sa position dans la structure globale du marché.</p></div>
<h4>2.2 Ce qui se cache derrière un swing point</h4>
<p>Derrière chaque swing low se trouvent généralement les stop loss des traders acheteurs, ainsi que les ordres de vente des traders de cassure. Lorsqu’ils sont déclenchés, ces stops génèrent des ordres de vente : c’est ce qu’on appelle la <b>sell side liquidity (SSL)</b>.</p>
<p>À l’inverse, au-dessus de chaque swing high se concentrent généralement les stop loss des traders vendeurs et les achats de cassure. Leur déclenchement génère des ordres d’achat : c’est la <b>buy side liquidity (BSL)</b>.</p>
<p>Ces deux types de liquidité sont essentiels pour comprendre les mouvements du prix.</p>
<div class="encadre retenir"><b>À retenir</b>
<ul>
<li>Swing low = bougie au low plus bas que ses deux voisines (V). Swing high = bougie au high plus haut que ses deux voisines (V inversé).</li>
<li>La liquidité se trouve derrière eux : sous les swing lows, au-dessus des swing highs.</li>
<li>Plus le swing point est visible et important, plus la liquidité est importante.</li>
</ul></div>
<h3 id="liq-c3">Chapitre 3 · Les grandes réserves de liquidité</h3>
<p>Les swing points ne sont pas les seules zones où se concentre la liquidité. Il existe plusieurs autres types de réserves de liquidité que nous allons découvrir dans ce chapitre.</p>
<p>Voici les principales, présentées sous forme de liste. Il ne s’agit pas d’un classement par ordre d’importance : leur pertinence dépend du contexte de marché et de l’unité de temps (timeframe) analysée.</p>
<h4>3.1 Les equal highs et lows</h4>
<p>Lorsque le prix forme deux sommets ou plus à un niveau similaire, on parle d’equal highs (EQH). À l’inverse, lorsque plusieurs creux se situent sensiblement au même niveau, on parle d’equal lows (EQL).</p>
<p>Ces configurations sont facilement repérables sur un graphique, car elles forment des zones de résistance ou de support visibles par de nombreux traders. Beaucoup y positionnent leurs ordres, notamment leurs stop loss et leurs ordres d’entrée en cassure.</p>
<p>Cette concentration d’ordres crée des réserves de liquidité importantes, ce qui fait des equal highs et des equal lows des zones particulièrement intéressantes à surveiller dans l’approche ICT/SMC.</p>
{fig(equal_highs(), 2, 'Deux sommets au même niveau, puis un balayage au-dessus : les stops sont pris.')}
<p>En pratique, les sommets et les creux ne se situent que rarement exactement au même prix. Une légère différence de niveau est donc tout à fait acceptable. On parle alors de niveaux approximativement égaux (<i>relative equal highs</i> / <i>relative equal lows</i>).</p>
<h4>3.2 Les lignes de tendance</h4>
<p>Une ligne de tendance confirmée par plusieurs points de contact devient un niveau de référence que de nombreux traders surveillent.</p>
<p>Sur une tendance haussière, les acheteurs placent généralement leurs stop loss sous la ligne de tendance. À l’inverse, sur une tendance baissière, les vendeurs positionnent leurs stops au-dessus de celle-ci.</p>
<p>Plus une ligne de tendance est testée, plus elle attire l’attention des traders. Cela peut entraîner une concentration d’ordres autour de cette zone, créant ainsi une réserve de liquidité.</p>
<p>Le prix peut alors venir balayer ces niveaux en déclenchant les ordres présents, avant de poursuivre son mouvement initial.</p>
{fig(ligne_tendance(), 3, 'Le prix casse brièvement la ligne de tendance, prend les stops placés dessous, puis repart.')}
<h4>3.3 Les ranges : « seek and destroy »</h4>
<p>Un range (zone de consolidation) concentre généralement de la liquidité à ses deux extrémités : au-dessus de sa borne haute et sous sa borne basse.</p>
<p>Dans ce type de configuration, le prix peut venir chercher la liquidité d’un premier côté, puis se diriger vers l’autre extrémité avant de prendre une direction plus marquée.</p>
<p>En ICT, ce comportement est parfois désigné par l’expression « seek and destroy » (chercher et balayer). Elle décrit ces séquences durant lesquelles le prix vient successivement récupérer la liquidité présente de chaque côté du range.</p>
{fig(range_(), 4, 'Dans un range, les deux extrémités sont des réserves de liquidité.')}
<h3 id="liq-c4">Chapitre 4 · Liquidité interne et externe</h3>
<h4>4.1 Deux niveaux de lecture</h4>
<p>Lorsqu’un marché évolue dans un range de grande amplitude, on distingue généralement deux catégories de liquidité. Même si les définitions peuvent légèrement varier selon les sources, le principe reste le même :</p>
<ul>
<li><b>la liquidité externe</b> (external liquidity) : elle se situe aux extrémités du range, c’est-à-dire au-dessus de son plus haut (range high) et sous son plus bas (range low) ;</li>
<li><b>la liquidité interne</b> (internal liquidity) : elle se trouve à l’intérieur du range, derrière les différents swing highs et swing lows de moindre importance que le prix forme au cours de ses déplacements.</li>
</ul>
{fig(interne_externe(), 5, 'La liquidité externe se trouve aux extrémités du range, la liquidité interne derrière les petits swing points.')}
<h4>4.2 Pourquoi faire cette distinction ?</h4>
<p>Le prix évolue souvent d’une zone de liquidité à une autre. Lorsqu’il se déplace du bas vers le haut d’un range, il peut récupérer progressivement une partie de la liquidité interne située sur son chemin, avant d’atteindre la liquidité externe.</p>
<p>Comprendre cette dynamique permet d’éviter deux erreurs fréquentes :</p>
<ul>
<li><b>confondre un objectif intermédiaire avec l’objectif final</b> : un petit swing high ou swing low situé à l’intérieur du range ne représente pas nécessairement la destination finale du prix ;</li>
<li><b>anticiper la fin d’un mouvement trop tôt</b> : tant que la liquidité externe située aux extrémités du range n’a pas été atteinte, le prix peut encore poursuivre son déplacement vers cette zone.</li>
</ul>
<p>L’objectif est donc de toujours replacer les zones de liquidité dans le contexte global du marché afin de distinguer les cibles intermédiaires des objectifs majeurs.</p>
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 3</p>'''

def php(titre, support, support_titre):
    return '\n'.join(['<?php', 'declare(strict_types=1);', '',
        f'/* Fiche « {titre} » : générée le 14/12/2026 (gen_liq.py). La diapo de Weizix est mise telle quelle, en images, dans la leçon ; la fiche ne garde que le support. */', '',
        'return [', f"    'titre' => {json.dumps(titre, ensure_ascii=False)},", "    'diapo' => [],",
        f"    'support_titre' => {json.dumps(support_titre, ensure_ascii=False)},",
        "    'support' => <<<'HTML'\n" + support + "\nHTML,", '];']) + '\n'
if __name__ == '__main__':
    open('/home/claude/noweiz-academy/app/fiches/liquidite.php', 'w').write(php('Liquidité, module 3 (Weizix) : support de cours', SUPPORT, 'Module 3 · Liquidité'))
    html = ('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            '<link rel="stylesheet" href="../assets/maquette.css"><link rel="stylesheet" href="../assets/comptes.css"><link rel="stylesheet" href="../assets/v2-app.css">'
            '<link rel="stylesheet" href="../assets/fiche.css"><style>body{padding:24px}</style></head><body><main style="max-width:1100px;margin:auto">'
            '<details class="support" open><summary><span class="support-k">Support de cours</span><span class="support-t">Module 3 · Liquidité</span><span class="support-v">Replier</span></summary>'
            '<div class="support-corps">' + SUPPORT + '</div></details></main></body></html>')
    open('/home/claude/noweiz-academy/outils/apercu_liquidite.html', 'w').write(html)
    print('ok', len(SUPPORT))
