<?php
declare(strict_types=1);

page_debut('Confidentialité');
$test = (bool) reglage('test');
?>
<main class="wrap page texte" id="contenu">
  <h1 class="h1">Ce que le site garde sur toi</h1>
  <p class="intro">Le strict nécessaire pour te prévenir de l'ouverture et faire marcher ton compte. Rien n'est vendu ni partagé, et il n'y a pas de publicité.</p>

  <h2 id="liste-attente">La liste d'attente</h2>
  <ul>
    <li><b>Ce qu'on garde</b> : ton prénom, ton e-mail, le parcours qui t'intéresse, la date de ton inscription et celle de ta confirmation.</li>
    <li><b>Pourquoi</b> : t'écrire au sujet de l'ouverture de la formation (la date, ta place prioritaire, les prix). Rien d'autre.</li>
    <li><b>Sur quelle base</b> : ton accord, donné en cochant la case du formulaire puis en cliquant sur le lien de confirmation. Tu peux le retirer quand tu veux.</li>
    <li><b>Combien de temps</b> : une inscription jamais confirmée est effacée au bout de 7 jours. Une inscription confirmée est gardée jusqu'à ta désinscription, et au plus tard 3 ans.</li>
    <li><b>Te désinscrire</b> : le lien en bas de chaque e-mail. Ton adresse est alors effacée, tout de suite.</li>
  </ul>

  <h2>Ton compte</h2>
  <ul>
    <li><b>Ton prénom, ton e-mail et ton pseudo Discord</b> (si tu le donnes) : pour t'identifier, t'écrire au sujet de ton compte et t'ouvrir le salon de ta classe.</li>
    <li><b>Ton mot de passe</b>, sous une forme brouillée : personne ne peut le lire, pas même l'équipe.</li>
    <li><b>Les certificats que tu ajoutes</b> (payouts, comptes validés) : pour garder une trace de tes résultats. Seuls toi et l'équipe des formateurs les voyez. Tu peux les effacer quand tu veux.</li>
    <li><b>Ton compte Discord</b>, si tu le connectes : son numéro et ton pseudo, pour te donner ton rôle et le retirer. Discord te demande ton accord ; on ne voit ni tes messages, ni tes amis, ni tes serveurs.</li>
    <li><b>La date où tu as accepté les conditions d'utilisation</b>, et leur version. L'équipe la voit.</li>
    <li><b>Les dates</b> de création du compte et de ta dernière visite.</li>
    <li><b>Tes connexions en cours</b>, pour te garder connecté <?= (int) reglage('session_jours') ?> jours sur un appareil.</li>
    <li><b>Ton appareil</b> : un numéro au hasard gardé dans ton navigateur, son nom (par exemple « Chrome sur Windows ») et les dates où il a servi. C'est ce qui réserve ton compte à une seule personne. L'équipe voit le nom et les dates, pas le numéro ni le matériel.</li>
    <li><b>Les tentatives ratées</b> (connexion, inscriptions trop nombreuses), sous une forme qui ne permet pas de retrouver ton e-mail ni ton adresse IP, pendant un jour au plus : elles servent à bloquer les robots.</li>
  </ul>
  <p>Le site t'écrit seulement pour ton compte : confirmer ton adresse, choisir un nouveau mot de passe, te prévenir d'un changement de mot de passe ou d'adresse. Tu peux voir et corriger tes informations, et <b>supprimer ton compte</b>, à tout moment depuis « Mon compte » : tout est effacé tout de suite, sauf la trace de tes achats (ci-dessous).</p>

  <h2>Tes achats</h2>
  <ul>
    <li><b>Ce que le site garde</b> : l'adresse e-mail donnée au paiement, ce que tu as acheté, les dates et les montants payés, et la date à laquelle tu as demandé l'ouverture de tes vidéos. C'est ce qui ouvre ton accès et prouve la vente : la loi demande de garder les pièces de comptabilité 10&nbsp;ans, même si tu supprimes ton compte.</li>
    <li><b>Tes appels</b> : la date, la durée, et ce que tu as écrit vouloir travailler. Seule l'équipe des formateurs le voit.</li>
    <li><b>Une rétractation</b> : ton nom, ton e-mail, l'achat et la date de ta demande, gardés comme preuve.</li>
    <li><b>Ce que le site ne voit jamais</b> : ton numéro de carte ni tes coordonnées bancaires. Le paiement se fait chez Whop, qui a sa propre <a href="https://whop.com/privacy" target="_blank" rel="noopener">politique de confidentialité</a>.</li>
  </ul>

  <h2 id="temoins">Les cookies</h2>
  <ul>
    <li><b>Nécessaires</b> : un pour ta connexion, un pour reconnaître ton appareil, un pour protéger les formulaires, un pour afficher un message d'une page à la suivante, un pour te souvenir de ton choix sur cette page. Sans eux, le site ne marche pas : ils sont toujours là.</li>
    <li><b>Mesure des visites</b>, seulement si tu acceptes : Cloudflare Web Analytics compte les visites par page, pays, navigateur et site d'origine. Aucun cookie, aucun identifiant : on ne peut pas te reconnaître ni te suivre d'un site à l'autre.</li>
  </ul>
  <p>Ton choix est gardé 6&nbsp;mois. Tu peux en changer quand tu veux : <a href="#temoins" data-temoins>gérer les cookies</a>.</p>

  <h2>Qui y a accès</h2>
  <p>L'équipe de <?= e((string) reglage('nom')) ?>. Les informations sont gardées chez OVHcloud, l'hébergeur du site, en France ; les e-mails partent de ses serveurs. OVHcloud n'a pas le droit de s'en servir pour son propre compte.</p>

  <h2>Tes droits</h2>
  <p>Tu peux demander à voir tes informations, à les corriger, à les faire effacer, à en limiter l'usage, à les récupérer, ou retirer ton accord. Pour toute demande, écris-nous à <a href="mailto:<?= e((string) reglage('contact')) ?>"><?= e((string) reglage('contact')) ?></a> ou sur le <a href="<?= e((string) reglage('discord')) ?>" target="_blank" rel="noopener">Discord</a> ; la réponse arrive sous un mois. Si elle ne te convient pas, tu peux saisir la CNIL sur <a href="https://www.cnil.fr/fr/plaintes" target="_blank" rel="noopener">cnil.fr</a>.</p>

<?php $ed = (array) reglage('editeur'); if ($test): ?>
  <p class="msg msg-info">Le nom du responsable des données sera indiqué ici avant l'ouverture au public.</p>
<?php elseif (trim((string) ($ed['nom'] ?? '')) === ''): ?>
  <h2>Qui est responsable de ces données</h2>
  <p>La société qui éditera le site, en cours de création : son nom et son adresse seront indiqués ici dès son immatriculation. Pour toute demande dès maintenant : <a href="mailto:<?= e((string) reglage('contact')) ?>"><?= e((string) reglage('contact')) ?></a>.</p>
<?php else: ?>
  <h2>Qui est responsable de ces données</h2>
  <p><?= e((string) $ed['nom']) ?><?= ($ed['adresse'] ?? '') !== '' ? ', ' . e((string) $ed['adresse']) : '' ?>. Contact : <a href="mailto:<?= e((string) reglage('contact')) ?>"><?= e((string) reglage('contact')) ?></a>.</p>
<?php endif; ?>
  <p><a class="btn btn-line" href="/">Revenir au site</a></p>
</main>
<?php
page_fin();
