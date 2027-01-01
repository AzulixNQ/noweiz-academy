<?php
declare(strict_types=1);

/* Les conditions de vente (28/12/2026, revues le 31/12 avec la liste de Weizix). À faire relire par un professionnel avant la première
   vente. Elles se complètent toutes seules avec le vendeur (app/config.php, « editeur »). Changer le fond : changer aussi
   « conditions_version ». Articles vérifiés le 31/12/2026. */

page_debut('Conditions de vente');
$nom = (string) reglage('nom');
$contact = (string) reglage('contact');
$ed = (array) reglage('editeur');
$vendeur = implode(', ', array_filter([trim((string) ($ed['nom'] ?? '')), trim((string) ($ed['forme'] ?? '')), trim((string) ($ed['immatriculation'] ?? '')), trim((string) ($ed['adresse'] ?? '')), trim((string) ($ed['telephone'] ?? ''))]));
$t = (array) reglage('tarifs');
$eur = static fn($n): string => str_replace(' ', '&nbsp;', number_format((float) $n, 2, ',', ' ')) . '&nbsp;€';
$ecrire = '<a href="mailto:' . e($contact) . '">' . e($contact) . '</a>';
$appels = (array) reglage('appels');
?>
<main class="wrap page texte" id="contenu">
  <h1 class="h1">Conditions de vente</h1>
  <p class="intro">Ce que tu achètes, comment tu paies, et tes droits.</p>
<?php if (!vente_ouverte()): ?>
  <p class="msg msg-info">Rien n'est encore en vente : ces conditions s'appliqueront à l'ouverture.</p>
<?php endif; ?>

  <h2>Qui vend</h2>
  <p><?= $vendeur !== '' ? e($vendeur) . '. ' : 'Voir les <a href="/mentions-legales">mentions légales</a>. ' ?>Contact : <?= $ecrire ?>.</p>

  <h2>Ce que tu achètes</h2>
  <p class="encart"><b>C'est l'un ou l'autre : les vidéos, ou le mentorat.</b> Ton accès commence à la date de ton paiement.</p>
  <ul>
    <li><b>Les vidéos</b> : tous les modules du parcours choisi (order flow, ICT ou les deux), avec leurs quiz, sans accompagnement.</li>
    <li><b>Le mentorat</b> : les mêmes vidéos, et l'accompagnement d'une classe de <?= (int) reglage('places_classe', 20) ?>&nbsp;personnes au plus : des appels sur Discord avec le formateur, leurs replays, et des réponses à tes questions. Les appels commencent à la date de départ de ta classe, indiquée avant l'achat.</li>
<?php foreach ($appels as $o): ?>
    <li><b><?= e((string) $o['nom']) ?> seul avec un formateur</b>, en plus et seulement si tu le veux : tu choisis le jour et l'heure avant de payer.</li>
<?php endforeach; ?>
    <li><b>Un compte, un appareil</b> : ton compte marche sur un seul ordinateur ou téléphone, celui où tu te connectes la première fois. Tu peux en changer en le demandant à l'équipe, sans frais.</li>
    <li>L'accès est personnel et reste ouvert tant que le site existe. Les règles d'usage sont dans les <a href="/conditions">conditions d'utilisation</a>.</li>
  </ul>

<?php if (reglage('prix_visibles')): ?>
  <h2>Les prix</h2>
  <div class="table-prix">
    <table>
      <thead><tr><th scope="col">Formule</th><th scope="col">En une fois</th><th scope="col">En 2&nbsp;fois, sans frais</th></tr></thead>
      <tbody>
<?php foreach (['video' => 'Vidéos', 'mentorat' => 'Mentorat'] as $f => $fn): foreach (['of' => 'order flow', 'ict' => 'ICT', 'pack' => 'le pack'] as $p => $pn): $ech = (float) (offre($f . '-' . $p)['echeance'] ?? 0); ?>
        <tr><th scope="row"><?= $fn ?>, <?= $pn ?></th><td><?= $eur($t[$f][$p]['prix']) ?></td><td><?= $ech > 0 ? '2&nbsp;×&nbsp;' . $eur($ech) : 'Non' ?></td></tr>
<?php endforeach; endforeach; ?>
<?php foreach ($appels as $o): ?>
        <tr><th scope="row"><?= e((string) $o['nom']) ?></th><td><?= $eur($o['prix']) ?></td><td>Non</td></tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p>Le prix payé est celui affiché au moment de la commande<?= ($ed['tva'] ?? '') !== '' ? '. ' . e((string) $ed['tva']) : ', taxes comprises' ?>.</p>
<?php endif; ?>

  <h2>Payer</h2>
  <p>Le paiement se fait chez <b>Whop</b>, notre prestataire de paiement : le site ne voit jamais ton numéro de carte ni tes coordonnées bancaires.</p>
  <p><b>En 2&nbsp;fois, sans frais</b>, pour ce qui coûte plus de 500&nbsp;€ :</p>
  <ul>
    <li><b>Au premier paiement</b>, tu reçois la première moitié des modules de ta formation, et les appels de ta classe si tu as pris le mentorat.</li>
    <li><b>Au second</b>, prélevé 30&nbsp;jours après et du même montant, tu reçois la suite.<?= solde_possible() ? ' Tu peux le payer plus tôt depuis ton espace : tout s\'ouvre, et le prélèvement prévu est annulé.' : '' ?></li>
    <li><b>S'il est refusé</b>, on te prévient par e-mail. Tu gardes la première moitié, la suite attend. Avec le mentorat, les appels et les replays se ferment <?= (int) reglage('refus_jours') ?>&nbsp;jours après le refus. Tout se rouvre dès que tu as payé, sans frais de retard.</li>
  </ul>

  <h2>Recevoir l'accès</h2>
  <p>Après le paiement, tu reçois un e-mail avec le lien pour créer ton compte. Tu y coches deux cases : « j'ai lu et j'accepte les conditions », et « je veux mes vidéos tout de suite ». Tes vidéos s'ouvrent aussitôt.</p>

  <h2>Changer d'avis</h2>
  <ul>
    <li><b>Tu as 14&nbsp;jours</b> après l'achat pour te rétracter, sans motif (article L221-18 du Code de la consommation). Passé ce délai, ce n'est plus possible.</li>
    <li><b>Comment faire</b> : le lien « <a href="/retractation">Renoncer à un achat ici</a> », en bas de chaque page (article L221-21), un e-mail à <?= $ecrire ?>, ou le formulaire ci-dessous. Tu es remboursé sous 14&nbsp;jours, par le même moyen de paiement (article L221-24).</li>
    <li><b>Les appels</b> sont un service : ceux qui ont eu lieu à ta demande pendant ces 14&nbsp;jours restent dus (article L221-25), et un appel seul entièrement fait ne se rembourse plus (article L221-28, 1°).</li>
  </ul>
  <div class="encart encart-loi">
    <p><b>Une fois tes vidéos ouvertes, pas de remboursement pour un changement d'avis.</b></p>
    <p>Conformément à l'article L221-28 (13°) du Code de la consommation, le droit de rétractation ne peut pas être exercé pour un contenu numérique fourni immédiatement après l'achat lorsque le client :</p>
    <ul>
      <li>demande un accès immédiat au contenu ;</li>
      <li>reconnaît expressément qu'il perd ainsi son droit de rétractation.</li>
    </ul>
    <p>C'est ce que tu fais en cochant « je veux mes vidéos tout de suite ». On t'en envoie la confirmation par e-mail. Si tu ne coches pas cette case, tes vidéos s'ouvrent à la fin des 14&nbsp;jours et tu gardes ton droit jusque-là.</p>
  </div>
  <details class="formulaire-type">
    <summary>Le formulaire de rétractation</summary>
    <p>À recopier et à envoyer à <?= $ecrire ?>, si tu veux te rétracter par écrit :</p>
    <p>À l'attention de <?= e($vendeur !== '' ? $vendeur : $nom) ?>, <?= e($contact) ?> :<br>Je vous notifie par la présente ma rétractation du contrat portant sur la prestation ci-dessous :<br>Commandée le :<br>Nom du consommateur :<br>Adresse du consommateur :<br>Date :<br>Signature (seulement si ce formulaire est envoyé sur papier) :</p>
  </details>

  <h2>Ce que la formation ne promet pas</h2>
  <p>Le trading comporte un risque de perte. La formation transmet une méthode : elle ne donne ni signaux ni conseils en investissement, et ne garantit ni gain ni réussite à un challenge de prop firm.</p>

  <h2>Tes garanties</h2>
  <p>Les vidéos sont couvertes par la garantie légale de conformité des contenus numériques (articles L224-25-12 à L224-25-26 du Code de la consommation).</p>
  <details class="formulaire-type">
    <summary>Le texte complet de la garantie</summary>
    <p>Le consommateur a droit à la mise en œuvre de la garantie légale de conformité en cas d'apparition d'un défaut de conformité durant un délai de deux ans à compter de la fourniture du contenu numérique ou du service numérique. Durant ce délai, le consommateur n'est tenu d'établir que l'existence du défaut de conformité et non la date d'apparition de celui-ci.</p>
    <p>La garantie légale de conformité emporte obligation de fournir toutes les mises à jour nécessaires au maintien de la conformité du contenu numérique ou du service numérique durant deux ans.</p>
    <p>La garantie légale de conformité donne au consommateur droit à la mise en conformité du contenu numérique ou du service numérique sans retard injustifié suivant sa demande, sans frais et sans inconvénient majeur pour lui.</p>
    <p>Le consommateur peut obtenir une réduction du prix en conservant le contenu numérique ou le service numérique, ou il peut mettre fin au contrat en se faisant rembourser intégralement contre renoncement au contenu numérique ou au service numérique, si :</p>
    <ul>
      <li>1° le professionnel refuse de mettre le contenu numérique ou le service numérique en conformité ;</li>
      <li>2° la mise en conformité du contenu numérique ou du service numérique est retardée de manière injustifiée ;</li>
      <li>3° la mise en conformité du contenu numérique ou du service numérique ne peut intervenir sans frais imposés au consommateur ;</li>
      <li>4° la mise en conformité du contenu numérique ou du service numérique occasionne un inconvénient majeur pour le consommateur ;</li>
      <li>5° la non-conformité du contenu numérique ou du service numérique persiste en dépit de la tentative de mise en conformité du professionnel restée infructueuse.</li>
    </ul>
    <p>Le consommateur a également droit à une réduction du prix ou à la résolution du contrat lorsque le défaut de conformité est si grave qu'il justifie que la réduction du prix ou la résolution du contrat soit immédiate. Dans ces cas, le consommateur n'est pas tenu de demander la mise en conformité du contenu numérique ou du service numérique au préalable.</p>
    <p>Dans les cas où le défaut de conformité est mineur, le consommateur n'a droit à l'annulation du contrat que si le contrat ne prévoit pas le paiement d'un prix.</p>
    <p>Toute période d'indisponibilité du contenu numérique ou du service numérique en vue de sa remise en conformité suspend la garantie qui restait à courir jusqu'à la fourniture du contenu numérique ou du service numérique de nouveau conforme.</p>
    <p>Ces droits résultent de l'application des articles L. 224-25-1 à L. 224-25-31 du code de la consommation.</p>
    <p>Le professionnel qui fait obstacle de mauvaise foi à la mise en œuvre de la garantie légale de conformité encourt une amende civile d'un montant maximal de 300 000 euros, qui peut être porté jusqu'à 10 % du chiffre d'affaires moyen annuel (article L. 242-18-1 du code de la consommation).</p>
    <p>Le consommateur bénéficie également de la garantie légale des vices cachés en application des articles 1641 à 1649 du code civil, pendant une durée de deux ans à compter de la découverte du défaut. Cette garantie donne droit à une réduction de prix si le contenu numérique ou le service numérique est conservé, ou à un remboursement intégral contre renoncement au contenu numérique ou au service numérique.</p>
  </details>

  <h2>En cas de désaccord</h2>
  <p>Écris-nous d'abord à <?= $ecrire ?>. Si on ne trouve pas de solution, tu peux saisir gratuitement un médiateur de la consommation (article L612-1 du Code de la consommation)<?= ($ed['mediateur'] ?? '') !== '' ? ' : ' . e((string) $ed['mediateur']) : '' ?>. Le droit français s'applique.</p>

  <p><a class="btn btn-line" href="/">Revenir au site</a></p>
</main>
<?php
page_fin();
