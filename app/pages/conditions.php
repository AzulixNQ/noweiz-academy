<?php
declare(strict_types=1);

/* Les conditions d'utilisation : surtout le compte personnel (un seul appareil, 1/01/2027) et l'interdiction
   d'enregistrer ou de partager les cours. Demandé par Louis le 6/12/2026 ; articles de loi ajoutés le 31/12 (liste de Weizix).
   Changer le fond : changer aussi « conditions_version » dans app/config.php, pour que les élèves les acceptent de nouveau. */

page_debut("Conditions d'utilisation");
$nom = (string) reglage('nom');
?>
<main class="wrap page texte" id="contenu">
  <h1 class="h1">Conditions d'utilisation</h1>
  <p class="intro">Les règles pour suivre la formation <?= e($nom) ?>. Tu les acceptes en cochant la case, avant ton premier module.</p>

  <h2>Ton compte est personnel</h2>
  <ul>
    <li>Ton compte est à toi seul : il ne se prête pas, ne se partage pas et ne se revend pas.</li>
    <li><b>Un seul appareil</b> : ton compte marche sur l'ordinateur ou le téléphone où tu te connectes la première fois, et sur aucun autre. Changer de navigateur ou effacer ses cookies compte comme un nouvel appareil.</li>
    <li><b>Tu changes d'appareil ?</b> Connecte-toi sur le nouveau : l'équipe reçoit ta demande et te débloque. L'ancien est alors fermé. Des changements répétés peuvent être refusés.</li>
    <li>Garde ton mot de passe pour toi. Si tu penses que quelqu'un d'autre l'utilise, change-le depuis « Mon compte » et préviens-nous.</li>
  </ul>

  <h2>Les cours restent dans l'Academy</h2>
  <ul>
    <li>Les vidéos, les replays des appels, les quiz, les textes et les supports sont réservés aux élèves inscrits, pour leur usage personnel.</li>
    <li>Ton prénom et ton e-mail s'affichent sur chaque vidéo : une copie qui circule montre d'où elle vient.</li>
    <li><b>Il est interdit de les enregistrer</b> (enregistrement ou capture d'écran, téléchargement, photo ou film de l'écran), <b>de les copier, de les partager, de les diffuser ou de les revendre</b>, en tout ou en partie, où que ce soit : réseaux sociaux, Discord, Telegram, sites de partage, groupes privés.</li>
    <li>Ces contenus appartiennent à <?= e($nom) ?> et à leurs auteurs.</li>
  </ul>

  <h2>Ce que dit la loi</h2>
  <ul>
    <li><b>Copier ou diffuser un cours sans accord est illicite</b>, en entier comme en partie (article L122-4 du Code de la propriété intellectuelle).</li>
    <li><b>C'est une contrefaçon</b> (article L335-3), punie de 3&nbsp;ans d'emprisonnement et de 300&nbsp;000&nbsp;€ d'amende (article L335-2).</li>
    <li><b>Entrer dans le site ou dans un compte sans y avoir droit</b> est puni de 3&nbsp;ans d'emprisonnement et de 100&nbsp;000&nbsp;€ d'amende, et de 5&nbsp;ans et 150&nbsp;000&nbsp;€ si des données sont modifiées ou effacées (article 323-1 du Code pénal).</li>
  </ul>

  <h2>Si ces règles ne sont pas respectées</h2>
  <ul>
    <li><?= e($nom) ?> peut fermer le compte concerné tout de suite, <b>sans remboursement</b>, et le retirer de la classe et du Discord.</li>
    <li>Il peut aussi porter plainte et demander réparation.</li>
  </ul>

  <h2>Le trading</h2>
  <p>Le trading comporte un risque de perte. <?= e($nom) ?> est une formation : Nojah et Weizix y partagent leur méthode, pas des conseils en investissement. Plus de détails dans les <a href="/mentions-legales">mentions légales</a>. Pour l'achat, vois les <a href="/conditions-de-vente">conditions de vente</a>.</p>

  <h2>Une question ?</h2>
  <p>Par e-mail : <a href="mailto:<?= e((string) reglage('contact')) ?>"><?= e((string) reglage('contact')) ?></a>, ou sur le <a href="<?= e((string) reglage('discord')) ?>" target="_blank" rel="noopener">Discord</a>.</p>

  <p><a class="btn btn-line" href="/">Revenir au site</a></p>
</main>
<?php
page_fin();
