<?php
declare(strict_types=1);

/* Fiche « Fibonacci et zone OTE, module 10 (Weizix) : support de cours » : générée le 22/12/2026 (gen_ote.py). La diapo de Weizix est mise telle quelle, en images, dans la leçon ; la fiche ne garde que le support. */

return [
    'titre' => "Fibonacci et zone OTE, module 10 (Weizix) : support de cours",
    'diapo' => [],
    'support_titre' => "Module 10 · Fibonacci et zone OTE",
    'support' => <<<'HTML'
<h3 id="ote-avant">Avant d’entamer la lecture</h3>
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
<figure><svg viewBox="0 0 900 420" role="img" aria-label="À gauche, le bon tracé : du point 1 (le plus ancien) au point 2 (le plus récent), sur la jambe importante. À droite, l’erreur classique : un petit swing sans rapport avec la vraie jambe du mouvement." preserveAspectRatio="xMidYMid meet"><text class="fs-tx fs-txa" x="30.0" y="30.0" font-size="18" text-anchor="start">Bon tracé : de gauche à droite</text><text class="fs-tx fs-txw" x="480.0" y="30.0" font-size="18" text-anchor="start">Erreur : un petit swing</text><rect class="fs-va" x="50.0" y="240.7" width="295.0" height="44.7"/><line class="fs-l" x1="50.0" y1="80.0" x2="345.0" y2="80.0"/><text class="fs-tx fs-txm" x="353.0" y="87.0" font-size="20" text-anchor="start">0</text><line class="fs-l" x1="50.0" y1="210.0" x2="345.0" y2="210.0"/><text class="fs-tx fs-txm" x="353.0" y="217.0" font-size="20" text-anchor="start">0,5</text><line class="fs-lpd" x1="50.0" y1="240.7" x2="345.0" y2="240.7"/><text class="fs-tx fs-txa" x="353.0" y="247.7" font-size="20" text-anchor="start">0,618</text><line class="fs-lpd" x1="50.0" y1="285.4" x2="345.0" y2="285.4"/><text class="fs-tx fs-txa" x="353.0" y="292.4" font-size="20" text-anchor="start">0,79</text><line class="fs-l" x1="50.0" y1="340.0" x2="345.0" y2="340.0"/><text class="fs-tx fs-txm" x="353.0" y="347.0" font-size="20" text-anchor="start">1</text><polyline class="fs-pr" points="42.0,303.6 60.0,340.0 87.0,267.2 99.0,293.2 129.0,204.8 141.0,228.2 180.0,80.0 210.0,178.8 225.0,158.0 264.0,263.3 294.0,184.0 309.0,204.8 342.0,100.8"/><circle cx="60.0" cy="340.0" r="8" class="fs-p"/><circle cx="180.0" cy="80.0" r="8" class="fs-p"/><text class="fs-tx fs-txa" x="58.0" y="372.0" font-size="18" text-anchor="middle">1</text><text class="fs-tx fs-txa" x="180.0" y="64.0" font-size="18" text-anchor="middle">2</text><line class="fs-lp" x1="100.0" y1="396.0" x2="244.0" y2="396.0"/><polygon points="250.0,396.0 238.3,401.7 238.3,390.3" class="fs-p"/><text class="fs-tx fs-tx" x="262.0" y="402.0" font-size="18" text-anchor="start">du plus ancien au plus récent</text><rect class="fs-zonew" x="560.0" y="259.4" width="240.0" height="15.2"/><line class="fs-warn" x1="560.0" y1="204.8" x2="800.0" y2="204.8" stroke-width="1.6" stroke-dasharray="7 7"/><line class="fs-warn" x1="560.0" y1="293.2" x2="800.0" y2="293.2" stroke-width="1.6" stroke-dasharray="7 7"/><polyline class="fs-pr" points="492.0,303.6 510.0,340.0 537.0,267.2 549.0,293.2 579.0,204.8 591.0,228.2 630.0,80.0 660.0,178.8 675.0,158.0 714.0,263.3 744.0,184.0 759.0,204.8 792.0,100.8"/><circle cx="549.0" cy="293.2" r="8" class="fs-warn"/><circle cx="579.0" cy="204.8" r="8" class="fs-warn"/><text class="fs-tx fs-txw" x="553.0" y="327.2" font-size="18" text-anchor="middle">1</text><text class="fs-tx fs-txw" x="571.0" y="190.8" font-size="18" text-anchor="end">2</text><text class="fs-tx fs-txw" x="870.0" y="402.0" font-size="18" text-anchor="end">La vraie jambe est ignorée</text></svg><figcaption>Figure 1. À gauche, le bon tracé (point 1 puis point 2, de gauche à droite). À droite, l’erreur classique : un petit swing sans rapport avec la vraie jambe.</figcaption></figure>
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
<figure><svg viewBox="0 0 900 420" role="img" aria-label="À gauche, un fibo haussier : du swing low (1) au swing high (2), le prix revient dans l’OTE, dans la partie basse. À droite, un fibo baissier : du swing high (1) au swing low (2), le prix revient dans l’OTE, dans la partie haute." preserveAspectRatio="xMidYMid meet"><text class="fs-tx fs-txa" x="30.0" y="30.0" font-size="18" text-anchor="start">Haussier : du swing low au swing high</text><text class="fs-tx fs-txa" x="480.0" y="30.0" font-size="18" text-anchor="start">Baissier : du swing high au swing low</text><rect class="fs-va" x="50.0" y="254.5" width="300.0" height="43.0"/><line class="fs-l" x1="50.0" y1="100.0" x2="350.0" y2="100.0"/><text class="fs-tx fs-txm" x="358.0" y="107.0" font-size="20" text-anchor="start">0</text><line class="fs-l" x1="50.0" y1="225.0" x2="350.0" y2="225.0"/><text class="fs-tx fs-txm" x="358.0" y="232.0" font-size="20" text-anchor="start">0,5</text><line class="fs-lpd" x1="50.0" y1="254.5" x2="350.0" y2="254.5"/><text class="fs-tx fs-txa" x="358.0" y="261.5" font-size="20" text-anchor="start">0,618</text><line class="fs-l" x1="50.0" y1="276.2" x2="350.0" y2="276.2"/><text class="fs-tx fs-txa" x="358.0" y="283.2" font-size="20" text-anchor="start">0,705</text><line class="fs-lpd" x1="50.0" y1="297.5" x2="350.0" y2="297.5"/><text class="fs-tx fs-txa" x="358.0" y="304.5" font-size="20" text-anchor="start">0,79</text><line class="fs-l" x1="50.0" y1="350.0" x2="350.0" y2="350.0"/><text class="fs-tx fs-txm" x="358.0" y="357.0" font-size="20" text-anchor="start">1</text><polyline class="fs-pr" points="42.0,315.0 60.0,350.0 87.0,280.0 99.0,305.0 129.0,220.0 141.0,242.5 180.0,100.0 210.0,195.0 225.0,175.0 264.0,276.2 294.0,200.0 309.0,220.0 342.0,120.0"/><circle cx="60.0" cy="350.0" r="8" class="fs-p"/><circle cx="180.0" cy="100.0" r="8" class="fs-p"/><circle cx="264.0" cy="276.2" r="8" class="fs-p"/><text class="fs-tx fs-txa" x="74.0" y="378.0" font-size="18" text-anchor="middle">1</text><text class="fs-tx fs-txa" x="180.0" y="86.0" font-size="18" text-anchor="middle">2</text><text class="fs-tx fs-tx" x="50.0" y="405.0" font-size="18" text-anchor="start">OTE dans le discount : achat</text><rect class="fs-va" x="500.0" y="136.5" width="300.0" height="43.0"/><line class="fs-l" x1="500.0" y1="334.0" x2="800.0" y2="334.0"/><text class="fs-tx fs-txm" x="808.0" y="341.0" font-size="20" text-anchor="start">0</text><line class="fs-l" x1="500.0" y1="209.0" x2="800.0" y2="209.0"/><text class="fs-tx fs-txm" x="808.0" y="216.0" font-size="20" text-anchor="start">0,5</text><line class="fs-lpd" x1="500.0" y1="179.5" x2="800.0" y2="179.5"/><text class="fs-tx fs-txa" x="808.0" y="186.5" font-size="20" text-anchor="start">0,618</text><line class="fs-l" x1="500.0" y1="157.8" x2="800.0" y2="157.8"/><text class="fs-tx fs-txa" x="808.0" y="164.8" font-size="20" text-anchor="start">0,705</text><line class="fs-lpd" x1="500.0" y1="136.5" x2="800.0" y2="136.5"/><text class="fs-tx fs-txa" x="808.0" y="143.5" font-size="20" text-anchor="start">0,79</text><line class="fs-l" x1="500.0" y1="84.0" x2="800.0" y2="84.0"/><text class="fs-tx fs-txm" x="808.0" y="91.0" font-size="20" text-anchor="start">1</text><polyline class="fs-pr" points="492.0,119.0 510.0,84.0 537.0,154.0 549.0,129.0 579.0,214.0 591.0,191.5 630.0,334.0 660.0,239.0 675.0,259.0 714.0,157.8 744.0,234.0 759.0,214.0 792.0,314.0"/><circle cx="510.0" cy="84.0" r="8" class="fs-p"/><circle cx="630.0" cy="334.0" r="8" class="fs-p"/><circle cx="714.0" cy="157.8" r="8" class="fs-p"/><text class="fs-tx fs-txa" x="524.0" y="70.0" font-size="18" text-anchor="middle">1</text><text class="fs-tx fs-txa" x="630.0" y="366.0" font-size="18" text-anchor="middle">2</text><text class="fs-tx fs-tx" x="500.0" y="405.0" font-size="18" text-anchor="start">OTE dans le premium : vente</text></svg><figcaption>Figure 2. Fibo haussier à gauche, fibo baissier à droite. Dans les deux cas, le prix revient dans l’OTE avant de repartir.</figcaption></figure>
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
<figure><svg viewBox="0 0 900 420" role="img" aria-label="Le niveau 0,5 sépare le premium (au-dessus, cher) du discount (en dessous, bon marché). Sur un mouvement haussier, la zone OTE, entre 0,618 et 0,79, est dans le discount." preserveAspectRatio="xMidYMid meet"><rect x="120" y="50.0" width="520" height="160.0" fill="rgba(255,255,255,.06)"/><rect class="fs-va" x="120.0" y="247.8" width="520.0" height="55.0"/><line class="fs-l" x1="120.0" y1="50.0" x2="640.0" y2="50.0"/><text class="fs-tx fs-txm" x="648.0" y="57.0" font-size="20" text-anchor="start">0</text><line class="fs-l" x1="120.0" y1="210.0" x2="640.0" y2="210.0"/><text class="fs-tx fs-txm" x="648.0" y="217.0" font-size="20" text-anchor="start">0,5</text><line class="fs-lpd" x1="120.0" y1="247.8" x2="640.0" y2="247.8"/><text class="fs-tx fs-txa" x="648.0" y="254.8" font-size="20" text-anchor="start">0,618</text><line class="fs-l" x1="120.0" y1="275.6" x2="640.0" y2="275.6"/><text class="fs-tx fs-txa" x="648.0" y="282.6" font-size="20" text-anchor="start">0,705</text><line class="fs-lpd" x1="120.0" y1="302.8" x2="640.0" y2="302.8"/><text class="fs-tx fs-txa" x="648.0" y="309.8" font-size="20" text-anchor="start">0,79</text><line class="fs-l" x1="120.0" y1="370.0" x2="640.0" y2="370.0"/><text class="fs-tx fs-txm" x="648.0" y="377.0" font-size="20" text-anchor="start">1</text><polyline class="fs-pr" points="121.2,325.2 150.0,370.0 193.2,280.4 212.4,312.4 260.4,203.6 279.6,232.4 342.0,50.0 390.0,171.6 414.0,146.0 476.4,275.6 524.4,178.0 548.4,203.6 601.2,75.6"/><text class="fs-tx fs-tx" x="135.0" y="80.0" font-size="18" text-anchor="start">PREMIUM : cher</text><text class="fs-tx fs-txm" x="628.0" y="356.0" font-size="18" text-anchor="end">DISCOUNT : bon marché</text><text class="fs-tx fs-txm" x="720.0" y="217.0" font-size="18" text-anchor="start">équilibre</text><text class="fs-tx fs-txa" x="720.0" y="282.6" font-size="18" text-anchor="start">zone OTE</text><circle cx="476.4" cy="275.6" r="8" class="fs-p"/></svg><figcaption>Figure 3. Le 0,5 sépare le premium (en haut) du discount (en bas). L’OTE d’un mouvement haussier est dans le discount.</figcaption></figure>
<p>La logique est simple : on cherche à acheter bas et à vendre haut, plutôt que de prendre position à n’importe quel prix.</p>
<div class="encadre attention"><b>Avertissement</b>
<p>Ce document est fourni à des fins pédagogiques uniquement. Il ne constitue ni un conseil en investissement, ni une recommandation, ni une promesse de gain. Les exemples chiffrés sont fictifs. Le trading, en particulier avec effet de levier, comporte un risque élevé de perte en capital, pouvant dépasser le capital engagé selon l’instrument. Ne risque que des sommes que tu peux te permettre de perdre.</p></div>
<p class="pied">Support de cours de Weizix · Formation ICT / SMC · Module 10</p>
HTML,
];
