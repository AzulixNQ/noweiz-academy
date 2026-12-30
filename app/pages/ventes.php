<?php
declare(strict_types=1);

/* Les conditions de vente (28/12/2026). Projet à faire relire par un professionnel avant la première vente : elles se complètent
   toutes seules avec la société (app/config.php, « editeur »). */

page_debut('Conditions de vente');
$nom = (string) reglage('nom');
$contact = (string) reglage('contact');
$ed = (array) reglage('editeur');
$societe = trim((string) ($ed['nom'] ?? ''));
$t = (array) reglage('tarifs');
$eur = static fn($n): string => str_replace(' ', '&nbsp;', number_format((float) $n, 2, ',', ' ')) . '&nbsp;€';
?>
<main class="wrap page texte" id="contenu">
  <h1 class="h1">Conditions de vente</h1>
  <p class="intro">Ce que tu achètes, comment tu paies, et tes droits.</p>
<?php if ($societe === ''): ?>
  <p class="msg msg-info">Rien n'est encore en vente. Le nom de la société, son adresse et le médiateur seront ajoutés ici avant la première vente.</p>
<?php endif; ?>

  <h2>Qui vend</h2>
  <p><?= $societe !== '' ? e($societe) . (($ed['forme'] ?? '') !== '' ? ', ' . e((string) $ed['forme']) : '') . (($ed['immatriculation'] ?? '') !== '' ? ', ' . e((string) $ed['immatriculation']) : '') . (($ed['adresse'] ?? '') !== '' ? ', ' . e((string) $ed['adresse']) : '') . '. ' : 'La société qui édite le site : voir les <a href="/mentions-legales">mentions légales</a>. ' ?>Contact : <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a>.</p>

  <h2>Ce que tu achètes</h2>
  <ul>
    <li><b>Les vidéos</b> : l'accès à tous les modules du parcours choisi (order flow, ICT ou les deux), avec leurs quiz, sans accompagnement.</li>
    <li><b>Le mentorat</b> : les mêmes vidéos, et l'accompagnement d'une classe : des appels sur Discord avec le formateur, leurs replays, des réponses aux questions et un appel seul avec lui à la fin de la classe.</li>
    <li>L'accès est personnel et reste ouvert tant que le site existe. Les règles d'usage sont dans les <a href="/conditions">conditions d'utilisation</a>.</li>
  </ul>

  <h2>Les prix</h2>
<?php if (reglage('prix_visibles')): ?>
  <ul>
    <li><b>Les vidéos</b> : <?= $eur($t['video']['of']['prix']) ?> l'order flow, <?= $eur($t['video']['ict']['prix']) ?> l'ICT, <?= $eur($t['video']['pack']['prix']) ?> les deux.</li>
    <li><b>Le mentorat</b> : <?= $eur($t['mentorat']['of']['prix']) ?> l'order flow, <?= $eur($t['mentorat']['ict']['prix']) ?> l'ICT, <?= $eur($t['mentorat']['pack']['prix']) ?> les deux.</li>
  </ul>
<?php endif; ?>
  <p>Le prix payé est celui affiché au moment de la commande, taxes comprises.<?= ($ed['tva'] ?? '') !== '' ? ' ' . e((string) $ed['tva']) . '.' : '' ?></p>

  <h2>Payer</h2>
  <p>En une fois, ou en 2&nbsp;fois sans frais pour tout ce qui coûte plus de 500&nbsp;€. Le paiement se fait sur la page de Whop, notre prestataire de paiement : le site ne voit jamais ton numéro de carte.</p>
  <p>En 2&nbsp;fois :</p>
  <ul>
    <li><b>Le premier paiement</b> ouvre le module&nbsp;1 de chaque parcours acheté, et les appels de ta classe si tu as pris le mentorat.</li>
    <li><b>Le second</b> est prélevé 30&nbsp;jours après, du même montant. Il ouvre tous les autres modules.<?= solde_possible() ? ' Tu peux le payer plus tôt depuis ton espace : tout s\'ouvre, et le prélèvement prévu est annulé.' : '' ?></li>
    <li><b>S'il est refusé</b>, on te prévient par e-mail. Le module&nbsp;1 reste ouvert, les autres attendent. Avec le mentorat, les appels et les replays se ferment <?= (int) reglage('refus_jours') ?>&nbsp;jours après le refus. Tout se rouvre dès que tu as payé. Aucun frais de retard.</li>
  </ul>
<?php if (reglage('prix_visibles')): $ech = static fn(string $k): string => '2&nbsp;×&nbsp;' . $eur(offre($k)['echeance'] ?? 0); ?>
  <p>Les montants : <?= $ech('video-of') ?> pour l'order flow et <?= $ech('video-pack') ?> pour le pack en vidéo ; <?= $ech('mentorat-of') ?>, <?= $ech('mentorat-ict') ?> et <?= $ech('mentorat-pack') ?> pour le mentorat order flow, ICT et le pack.</p>
<?php endif; ?>

  <h2>Recevoir l'accès</h2>
  <p>Après le paiement, tu reçois un e-mail avec le lien pour créer ton compte. Dans ton espace, un bouton ouvre tes vidéos tout de suite. Le mentorat commence à la date de départ de ta classe, indiquée avant l'achat.</p>

  <h2>Changer d'avis</h2>
  <ul>
    <li>Tu as 14&nbsp;jours après l'achat pour changer d'avis, sans donner de raison. Écris-nous à <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a> : tu es remboursé sous 14&nbsp;jours, par le même moyen de paiement.</li>
    <li>Pour ouvrir les vidéos avant la fin de ces 14&nbsp;jours, tu nous le demandes dans ton espace, avec le bouton « Ouvrir mes vidéos », et tu reconnais que ce droit s'arrête pour elles. On te le confirme par e-mail. Sans demande, elles s'ouvrent toutes seules au bout de 14&nbsp;jours.</li>
    <li>Pour le mentorat, si tu changes d'avis après le début des appels, tu paies seulement la part déjà faite.</li>
  </ul>

  <h2>Ce que la formation ne promet pas</h2>
  <p>Le trading comporte un risque de perte. La formation transmet une méthode : elle ne donne ni signaux ni conseils en investissement, et ne garantit ni gain ni réussite à un challenge de prop firm.</p>

  <h2>Tes garanties</h2>
  <p>La loi te protège si les vidéos ne marchent pas ou ne correspondent pas à ce qui est décrit : c'est la garantie légale de conformité des contenus numériques. Écris-nous, on corrige ; si ce n'est pas possible, tu peux demander une baisse du prix ou un remboursement.</p>

  <h2>En cas de désaccord</h2>
  <p>Écris-nous d'abord à <a href="mailto:<?= e($contact) ?>"><?= e($contact) ?></a>. <?= ($ed['mediateur'] ?? '') !== '' ? 'Si on ne trouve pas de solution, tu peux saisir gratuitement le médiateur de la consommation : ' . e((string) $ed['mediateur']) . '.' : 'Si on ne trouve pas de solution, tu pourras saisir gratuitement un médiateur de la consommation : son nom sera indiqué ici avant la première vente.' ?> Le droit français s'applique.</p>

  <p><a class="btn btn-line" href="/">Revenir au site</a></p>
</main>
<?php
page_fin();
