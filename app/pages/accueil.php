<?php
declare(strict_types=1);

/* L'accueil : la page de présentation de la formation (site fermé) et la liste d'attente.
   Le formulaire marche sans JavaScript : il est envoyé ici, puis la page revient avec « C'est presque fini ». */

$err = [];
$v = ['prenom' => '', 'email' => '', 'parcours' => 'pack'];
$envoye = false;
$alerte = '';

if (methode() === 'POST') {
    verifier_formulaire();
    $v['prenom'] = champ_recu('prenom', 80);
    $v['email'] = champ_recu('email', 190);
    $p = champ_recu('parcours', 10);
    $v['parcours'] = isset(PARCOURS[$p]) ? $p : 'pack';

    $m = verifier_prenom($v['prenom']);
    if ($m !== '') $err['prenom'] = $m;
    $m = verifier_email($v['email']);
    if ($m !== '') $err['email'] = $m;
    if (champ_recu('accord', 5) === '') $err['accord'] = 'Coche la case : sans ton accord, on ne peut pas t\'écrire à l\'ouverture.';

    $cle_ip = cle_limite('liste-ip', adresse_visiteur());
    if (champ_recu('site', 200) !== '') {
        // Le champ piège est rempli : un robot. Même réponse qu'une vraie inscription, rien n'est gardé.
        annoncer('liste-envoyee');
        rediriger('/#liste');
    } elseif (empty($err) && essais($cle_ip, 3600) >= 10) {
        $alerte = 'Trop d\'inscriptions depuis ta connexion. Réessaie dans ' . attente_minutes($cle_ip, 3600) . ' min.';
    } elseif (empty($err)) {
        noter_essai($cle_ip);
        if (liste_inscrire($v['prenom'], normaliser_email($v['email']), $v['parcours'])) {
            annoncer('liste-envoyee');
            rediriger('/#liste');
        }
        $alerte = "L'e-mail de confirmation n'est pas parti. Réessaie dans un instant ; si ça continue, préviens-nous sur Discord.";
    }
} else {
    $a = annonce();
    if ($a !== null && $a[0] === 'liste-envoyee') $envoye = true;
    elseif ($a !== null && ($t = texte_annonce($a[0], $a[1])) !== null) $GLOBALS['na_annonce'] = bloc_message($t[0], $t[1]);
}

$nom = (string) reglage('nom');
$compte = compte_courant();
$inscrits = liste_nombre();
$montrer_compteur = $inscrits >= (int) reglage('compteur_min');
$ouverture = (string) reglage('ouverture');
$fin = $ouverture !== '' ? strtotime($ouverture) : false;
$annee = reglage('compteur') === 'annee';
$prix = (bool) reglage('prix_visibles');
$titre = $nom . " : l'order flow avec Nojah, l'ICT avec Weizix";
$desc = "L'order flow et l'ICT en vidéo, module par module, seul ou avec un mentorat. " . (vente_ouverte() ? 'La formation est ouverte.' : 'Ouverture ' . ouverture_txt() . ". Inscris-toi sur la liste d'attente.");
/* 28/12/2026 (liste de Nojah et Weizix) : deux formules. Les vidéos seules, sans accompagnement ; le mentorat, avec.
   Les prix sont dans app/config.php. « lancement » : le prix de l'ouverture, affiché avec celui qui le remplacera ensuite. */
$tarifs = (array) reglage('tarifs');
$euros = static fn($n): string => str_replace(' ', '&nbsp;', number_format((float) $n, 2, ',', ' ')) . '&nbsp;€';
$ouvert = vente_ouverte();      // la date est passée, Whop est branché et le vendeur est connu (app/paiement.php)
$acheter = static function (string $formule, string $p) use ($ouvert, $euros): string {
    $cle = $formule . '-' . $p;
    $classe = $formule === 'mentorat' || $p === 'pack' ? 'bouton-vert' : 'bouton-verre';
    $lien = lien_paiement($cle, 'une');
    if (!$ouvert || $lien === '') return '<a class="bouton ' . $classe . '" href="#liste" data-parcours="wl-p-' . $p . '">Être prévenu à l\'ouverture</a>';
    $deux = lien_paiement($cle, 'deux');
    return '<a class="bouton ' . $classe . '" href="' . e($lien) . '" rel="noopener">' . ($formule === 'mentorat' ? 'Prendre le mentorat' : 'Prendre les vidéos') . '</a>'
        . ($deux !== '' ? '<a class="offre-2x" href="' . e($deux) . '" rel="noopener">ou payer 2&nbsp;×&nbsp;' . $euros(offre($cle)['echeance'] ?? 0) . '</a>' : '<span class="offre-2x offre-2x-vide" aria-hidden="true">&nbsp;</span>');
};
/** Avant l'ouverture, sous le prix : « ou 2 × 374,99 € » (au-dessus de 500 €). Après, c'est le lien sous le bouton. */
$en_deux = static function (string $cle) use ($euros, $ouvert): string {
    $o = offre($cle);
    return $ouvert || empty($o['echeance']) ? '' : '<span class="offre-deux">ou 2&nbsp;×&nbsp;' . $euros($o['echeance']) . '</span>';
};
$aria = static fn(string $c): string => isset($err[$c]) ? ' aria-invalid="true" aria-describedby="wl-' . $c . '-err"' : '';

/* Le footprint d'exemple du haut de page, tel qu'il s'affiche sans animation (les six premières bougies de assets/footprint.js).
   Chaque bougie : ses niveaux de prix (ligne 1 = le plus haut), puis ventes × achats. Les chiffres sont inventés, et c'est écrit
   sur la page. Marques : a = les acheteurs dominent, v = les vendeurs dominent, f = les achats absorbés. o / c : ouverture, clôture. */
$bougies = [
    1 => ['o' => 11, 'c' => 8, 'n' => [8 => [12, 48], 9 => [31, 140, 'a'], 10 => [44, 168, 'a'], 11 => [58, 96], 12 => [40, 22]]],
    2 => ['o' => 9, 'c' => 6, 'n' => [6 => [9, 61], 7 => [22, 154, 'a'], 8 => [36, 188, 'a'], 9 => [51, 120], 10 => [47, 35]]],
    3 => ['o' => 7, 'c' => 3, 'n' => [3 => [18, 97, 'a'], 4 => [27, 176, 'a'], 5 => [39, 203, 'a'], 6 => [62, 110], 7 => [55, 41], 8 => [30, 26]]],
    4 => ['o' => 3, 'c' => 2, 'n' => [1 => [212, 1240, 'f'], 2 => [187, 980, 'f'], 3 => [96, 310, 'a'], 4 => [74, 122], 5 => [60, 58]]],
    5 => ['o' => 2, 'c' => 7, 'n' => [2 => [44, 12], 3 => [201, 63, 'v'], 4 => [244, 71, 'v'], 5 => [190, 88, 'v'], 6 => [133, 90], 7 => [97, 104]]],
    6 => ['o' => 7, 'c' => 8, 'n' => [6 => [28, 9], 7 => [76, 31, 'v'], 8 => [64, 52], 9 => [22, 18]]],
];
$nb = static fn(int $n): string => number_format($n, 0, ',', "\u{202F}");
$absorbes = $bougies[4]['n'][1][1] + $bougies[4]['n'][2][1];
$certificats = count(glob(RACINE . '/assets/img/certificats/*.webp') ?: []);   // les payouts seulement ; les autres (challenge, vérification…) sont dans « autres »

if (!headers_sent()) {
    entetes_securite();
    // Le formulaire est en bas de page : son jeton (qui pose un témoin au premier passage) doit exister avant que la page parte.
    jeton_formulaire();
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($titre) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (reglage('test')): ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<meta name="theme-color" content="#050606">
<meta name="color-scheme" content="dark">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($titre) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e(url_site('/')) ?>">
<meta property="og:image" content="<?= e(url_site('/assets/img/partage.png?v=2')) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="canonical" href="<?= e(url_site('/')) ?>">
<link rel="icon" href="/assets/img/logo-nw-64.png" type="image/png" sizes="64x64">
<link rel="apple-touch-icon" href="/assets/img/logo-nw-180.png">
<link rel="preload" href="/assets/fonts/nojah-sans.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(version_fichier('/assets/v2.css')) ?>">
<script src="<?= e(version_fichier('/assets/rubans.js')) ?>" defer></script>
<script src="<?= e(version_fichier('/assets/footprint.js')) ?>" defer></script>
<script src="<?= e(version_fichier('/assets/v2.js')) ?>" defer></script>
<script src="<?= e(version_fichier('/assets/fermee.js')) ?>" defer></script>
<?php if (is_array(reglage('omegga')) && !empty(reglage('omegga')['visible'])): ?>
<script src="<?= e(version_fichier('/assets/omegga.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(version_fichier('/assets/temoins.js')) ?>" defer></script>
<?= mesure_html() ?>
</head>
<body>
<svg class="sprite" aria-hidden="true" focusable="false">
<symbol id="i-telegram" viewBox="0 0 24 24"><path d="M21.2 3.6 2.9 10.7c-.9.4-.9 1.6 0 1.9l4.5 1.6 1.7 5.3c.3.8 1.3 1 1.9.4l2.6-2.5 4.5 3.3c.7.5 1.7.1 1.9-.7l2.9-14.8c.2-1-.8-1.9-1.7-1.6Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="m7.6 14 10-7.1-7.8 8.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></symbol>
  <symbol id="i-discord" viewBox="0 0 24 24"><path d="M8.3 6.4A15 15 0 0 1 12 6c1.3 0 2.5.1 3.7.4 1.8 2.5 2.7 5.3 2.6 8.6a12.7 12.7 0 0 1-4 2l-.9-1.6M8.3 6.4c-1.8 2.5-2.7 5.3-2.6 8.6a12.7 12.7 0 0 0 4 2l.9-1.6M7.6 14.7c2.9 1.5 5.9 1.5 8.8 0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9.7" cy="11.6" r="1.25" fill="currentColor"/><circle cx="14.3" cy="11.6" r="1.25" fill="currentColor"/></symbol>
  <symbol id="i-tiktok" viewBox="0 0 24 24"><path d="M14 3.5v11a3.8 3.8 0 1 1-3.8-3.8M14 3.5c.5 2.5 2.2 4.2 4.8 4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></symbol>
  <symbol id="i-instagram" viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3.9" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="17.2" cy="6.8" r="1.05" fill="currentColor"/></symbol>
</svg>
<a class="saut" href="#contenu">Aller au contenu</a>
<canvas id="rubans" aria-hidden="true"></canvas>
<div class="grain" aria-hidden="true"></div>

<div class="page">
<header class="haut">
  <div class="cadre haut-in">
    <a class="marque" href="#haut"><img src="/assets/img/logo-nw.png" alt="" width="32" height="32"><?= e($nom) ?></a>
<?php if (reglage('test')): ?>
    <span class="etiquette">Version de test</span>
<?php endif; ?>
    <nav class="haut-nav" aria-label="Sections de la page">
      <a href="#payouts">Les payouts</a>
      <a href="#rythme">Le rythme</a>
      <a href="#parcours">Les vidéos</a>
      <a href="#mentorat">Le mentorat</a>
      <a href="#apercu">L'espace élève</a>
      <a href="#formateurs">Les formateurs</a>
    </nav>
    <a class="bouton bouton-verre bouton-petit haut-discord" href="<?= e((string) reglage('discord')) ?>" target="_blank" rel="noopener"><svg class="reseau-ico" aria-hidden="true"><use href="#i-discord"/></svg>Discord</a>
<?php if ($compte !== null): ?>
    <a class="bouton bouton-verre bouton-petit" href="/espace">Mon espace</a>
<?php elseif ($ouvert): ?>
    <a class="bouton bouton-vert bouton-petit" href="/connexion">Se connecter</a>
<?php else: ?>
    <a class="bouton bouton-vert bouton-petit" href="#liste">Liste d'attente</a>
<?php endif; ?>
  </div>
</header>

<main id="contenu">
<?php $ann = annonce_html(); if ($ann !== ''): ?>
  <div class="cadre annonce-haut"><?= $ann ?></div>
<?php endif; ?>
  <section class="hero" id="haut">
    <div class="cadre">
      <div class="hero-grille">
        <div class="hero-texte">
          <div class="hero-pastilles">
            <p class="etat"><i class="pouls" aria-hidden="true"></i><?= $ouvert ? 'La formation est ouverte' : 'La liste d\'attente est ouverte' ?></p>
            <a class="etat etat-discord" href="<?= e((string) reglage('discord')) ?>" target="_blank" rel="noopener"><svg class="reseau-ico" aria-hidden="true"><use href="#i-discord"/></svg>Rejoindre le Discord</a>
          </div>
          <h1 class="titre"><span>L'order flow</span> <span>avec Nojah,</span> <span class="deux">l'ICT</span> <span class="deux">avec Weizix.</span></h1>
          <p class="chapo">Des vidéos pas à pas, un quiz pour valider chaque module, et tu avances à ton rythme. Envie d'être suivi&nbsp;? Avec le mentorat, tu rejoins une classe, tu fais des appels avec ton formateur et il répond à tes questions.</p>
<?php if ($ouvert): ?>
<?php elseif ($fin === false): ?>
          <p class="sous-actions" id="ouverture">Ouverture en 2027. La date exacte sera annoncée d'abord aux inscrits de la liste d'attente.</p>
<?php else: ?>
          <div class="compteur" id="compteur" role="timer" aria-label="Temps restant avant l'ouverture" data-fin="<?= (int) $fin ?>">
            <p class="compteur-titre"><?= $annee ? 'Ouverture en ' . e(date('Y', $fin)) . '. Il reste' : 'La formation ouvre dans' ?></p>
            <div class="compteur-rang">
<?php $r = max(0, $fin - time()); foreach ([['t-j', intdiv($r, 86400), 'jours'], ['t-h', intdiv($r % 86400, 3600), 'heures'], ['t-m', intdiv($r % 3600, 60), 'minutes'], ['t-s', $r % 60, 'secondes']] as [$id, $n, $u]): ?>
              <div class="compteur-case"><b id="<?= $id ?>"><?= sprintf('%02d', $n) ?></b><span><?= $u ?></span></div>
<?php endforeach; ?>
            </div>
            <p class="compteur-note"><?= $annee ? 'avant ' . e(date('Y', $fin)) . '. La date exacte sera annoncée d\'abord aux inscrits de la liste d\'attente.' : 'Ouverture ' . e(ouverture_txt()) . (date('H:i', $fin) !== '00:00' ? ', heure de Paris' : '') . '. Les inscrits de la liste d\'attente sont prévenus en premier.' ?></p>
          </div>
<?php endif; ?>
          <div class="actions">
<?php if ($ouvert): ?>
            <a class="bouton bouton-vert" href="#parcours">Voir les vidéos</a>
            <a class="bouton bouton-verre" href="#mentorat">Voir le mentorat</a>
<?php else: ?>
            <a class="bouton bouton-vert" href="#liste">M'inscrire sur la liste d'attente</a>
<?php endif; ?>
          </div>
<?php $reseaux = (array) reglage('reseaux'); if ($reseaux): ?>
          <ul class="reseaux" aria-label="Nos réseaux">
<?php foreach ($reseaux as [$ic, $nomr, $lien]): ?>
            <li><a href="<?= e((string) $lien) ?>" target="_blank" rel="noopener"><svg class="reseau-ico" aria-hidden="true"><use href="#i-<?= e((string) $ic) ?>"/></svg><span><?= e((string) $nomr) ?></span></a></li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
        </div>

        <div class="scene-fp">
          <i class="foyer" data-foyer aria-hidden="true"></i>
          <div class="relief" data-relief>
            <figure class="fp verre" data-footprint aria-labelledby="fp-titre">
              <div class="fp-haut">
                <h2 id="fp-titre">Le footprint, niveau par niveau</h2>
                <span class="etiquette">Exemple illustratif</span>
                <span class="fp-cours"><i class="pouls" aria-hidden="true"></i>Bougie en cours</span>
              </div>
              <canvas class="fp-toile" aria-hidden="true"></canvas>
              <div class="fp-grille" aria-hidden="true">
                <p class="fp-note"><b>Absorption</b><span><?= e($nb($absorbes)) ?> achats sur deux niveaux, et le prix ne passe pas.</span></p>
<?php foreach ($bougies as $k => $b): foreach ($b['n'] as $l => $c):
    $marque = $c[2] ?? '';
?>
                <span class="fp-c l<?= $l ?> k<?= $k ?><?= $k === 6 ? ' vif' : '' ?>"><i<?= $marque === 'v' ? ' class="vente"' : '' ?>><?= e($nb($c[0])) ?></i><i<?= $marque === 'a' ? ' class="achat"' : ($marque === 'f' ? ' class="fort"' : '') ?>><?= e($nb($c[1])) ?></i></span>
<?php endforeach; ?>
                <i class="fp-corps k<?= $k ?> l<?= min($b['o'], $b['c']) ?> h<?= abs($b['o'] - $b['c']) + 1 ?> <?= $b['c'] < $b['o'] ? 'monte' : 'baisse' ?>"></i>
<?php endforeach; ?>
<?php for ($l = 1; $l <= 12; $l++): ?>
                <span class="fp-prix l<?= $l ?> k7"><?= e(number_format(24315.0 - ($l - 1) * 0.5, 2, ',', "\u{202F}")) ?></span>
<?php endfor; ?>
              </div>
              <div class="fp-pied" aria-hidden="true">
<?php foreach ($bougies as $k => $b):
    $d = 0;
    foreach ($b['n'] as $c) $d += $c[1] - $c[0];
?>
                <span class="k<?= $k ?> <?= $d >= 0 ? 'plus' : 'moins' ?>"><?= ($d > 0 ? '+' : ($d < 0 ? "\u{2212}" : '')) . e($nb(abs($d))) ?></span>
<?php endforeach; ?>
                <span class="fp-prix k7">Delta</span>
              </div>
              <figcaption class="fp-legende">À gauche les ventes, à droite les achats, niveau de prix par niveau de prix. En vert, là où les acheteurs dominent ; en blanc, les vendeurs. Les chiffres de cet exemple sont inventés.</figcaption>
            </figure>
            <p class="carte carte-lecture verre" data-lecture aria-hidden="true"><small>Ce qu'on y lit</small><b>Absorption</b><span><?= e($nb($absorbes)) ?> achats sur deux niveaux, et le prix ne passe pas.</span></p>
            <p class="carte carte-cvd verre" aria-hidden="true"><small>Delta cumulé</small><b data-cvd>0</b><canvas data-cvd-courbe></canvas></p>
          </div>
        </div>
      </div>

      <dl class="faits verre" id="bref">
        <div><dt>Pas à pas</dt><dd>des vidéos courtes, un module à la fois</dd></div>
        <div><dt>2 parcours</dt><dd>l'order flow, l'ICT, ou les deux ensemble</dd></div>
        <div><dt>70&nbsp;%</dt><dd>au quiz d'un module pour ouvrir le suivant</dd></div>
        <div><dt>2 formules</dt><dd>les vidéos seules, ou le mentorat avec ta classe</dd></div>
        <div><dt><?= $certificats ?> certificats</dt><dd>de payout de Nojah et Weizix, <a href="#payouts">à vérifier un par un</a></dd></div>
      </dl>
    </div>
  </section>

  <section class="payouts" id="payouts" aria-labelledby="payouts-titre">
    <div class="cadre">
      <div class="payouts-in verre">
        <div class="payouts-tete">
          <h2 class="titre-2" id="payouts-titre">Leurs payouts, preuves à l'appui.</h2>
          <p class="payouts-total"><b class="gain">44&nbsp;035&nbsp;$</b><span>reçus en 20&nbsp;payouts, chez 3&nbsp;prop firms</span></p>
        </div>
        <ul class="payouts-firmes">
          <li><span>Lucid Trading</span><b>31&nbsp;491&nbsp;$</b><small>13 payouts</small></li>
          <li><span>Topstep</span><b>6&nbsp;627&nbsp;$</b><small>5 payouts</small></li>
          <li><span>FTMO</span><b>5&nbsp;917&nbsp;$</b><small>2 payouts, statut Bronze</small></li>
        </ul>
        <div class="maxx">
          <div class="maxx-texte">
            <p class="maxx-tag">Sur invitation seulement</p>
            <h3>Choisis pour LucidMaxx.</h3>
            <p>C'est un programme de Lucid Trading qu'on ne peut pas demander : la prop firm choisit elle-même ses traders, d'après leurs résultats.</p>
          </div>
          <figure class="maxx-preuve"><img src="<?= e(version_fichier('/assets/img/lucidmaxx.webp')) ?>" width="618" height="268" loading="lazy" decoding="async" alt="L'invitation de Lucid Trading, en anglais : « Your cooldown is over. You've earned LucidMaxx. »"><figcaption>L'invitation reçue de Lucid Trading</figcaption></figure>
        </div>
      </div>
    </div>
    <div class="wall" id="wall" aria-hidden="true"></div>
    <div class="cadre payouts-pied">
      <p>Nojah et Weizix tradent ensemble, sur les mêmes comptes : les certificats sont au nom de Nojah ou de Noweiz. Ces résultats passés ne promettent aucun gain.</p>
      <p><a href="<?= e((string) reglage('hub')) ?>#payouts-titre" target="_blank" rel="noopener">Voir chaque preuve en grand sur Noweiz HUB</a></p>
    </div>
  </section>

  <section class="parcours" id="rythme" data-chemin data-avance="7" aria-labelledby="parcours-titre">
    <div class="parcours-colle">
      <div class="cadre parcours-in">
        <div class="parcours-tete">
          <h2 class="titre-2" id="parcours-titre"><span>Tes vidéos,</span> <span>un module à la fois.</span></h2>
          <p class="parcours-texte">À chaque module, des vidéos courtes, puis un quiz. À 70&nbsp;% de bonnes réponses, le module suivant s'ouvre. Tu t'arrêtes et tu reprends quand tu veux.</p>
        </div>
        <ol class="chemin">
<?php foreach (['Vidéos', 'Quiz', 'Vidéos', 'Quiz', 'Vidéos', 'Quiz', '…', 'Certificat'] as $etape): /* 8 étapes : le ruban lumineux passe par 8 points (rubans.js) ; la durée des formations n'est pas encore fixée */ ?>
          <li class="etape"><i class="noeud" data-noeud aria-hidden="true"></i><span class="etape-nom"><?= e($etape) ?></span></li>
<?php endforeach; ?>
        </ol>
        <p class="parcours-fin verre">Et à la fin : ton certificat, et l'accès aux cours à vie.</p>
      </div>
    </div>
  </section>

  <section class="bloc" id="parcours" aria-labelledby="prix-titre">
    <div class="cadre">
      <div class="bloc-tete">
        <h2 class="titre-2" id="prix-titre"><span>Les vidéos,</span> <span>à ton rythme.</span></h2>
        <p class="bloc-texte">Toute la formation, sans accompagnement : tu suis les vidéos seul, quand tu veux. Pas d'appel ni de réponse personnelle ici, c'est le rôle du <a href="#mentorat">mentorat</a>. Au-dessus de 500&nbsp;€, tu peux payer en 2&nbsp;fois, sans frais.</p>
      </div>
      <div class="offres">
<?php foreach ([
    'of' => ['offre-of', 'Avec Nojah', '<i class="point point-of" aria-hidden="true"></i>', 'Order flow', "Lire qui achète et qui vend, en direct : carnet d'ordres, footprint, absorption, volume profile, VWAP.",
        ['Tous les modules order flow, en vidéo', 'Un quiz par module', 'La psychologie et la gestion de prop firm', 'Certificat de fin de parcours']],
    'ict' => ['offre-ict', 'Avec Weizix', '<i class="point point-ict" aria-hidden="true"></i>', 'ICT', 'La liquidité, la structure du marché et les déséquilibres de prix (fair value gaps).',
        ['Tous les modules ICT, en vidéo', 'Un quiz par module', 'La psychologie et la gestion de prop firm', 'Certificat de fin de parcours']],
    'pack' => ['offre-pack', 'Avec Nojah et Weizix', '<span class="points"><i class="point point-of" aria-hidden="true"></i><i class="point point-ict" aria-hidden="true"></i></span>', 'Le pack', 'Les deux parcours, pour lire le même marché de deux façons.',
        ["Tout l'order flow et tout l'ICT", 'Tous les quiz des deux parcours', 'La psychologie et la gestion de prop firm', 'Deux certificats']],
] as $p => [$cl, $qui, $points, $nomo, $texte, $liste]): ?>
        <article class="offre <?= $cl ?> verre">
          <p class="offre-qui"><?= $points ?><?= e($qui) ?></p>
          <h3><?= e($nomo) ?></h3>
          <p class="offre-texte"><?= e($texte) ?></p>
          <ul class="offre-liste">
<?php foreach ($liste as $x): ?>
            <li><?= e($x) ?></li>
<?php endforeach; ?>
          </ul>
<?php if ($prix): $t = (array) ($tarifs['video'][$p] ?? []); ?>
          <p class="offre-prix"><b><?= $euros($t['prix'] ?? 0) ?></b><?php
            if (!empty($t['ensuite'])): ?><span class="offre-lancement"><em>Prix de lancement</em>, puis <?= $euros($t['ensuite']) ?></span><?php endif;
            if ($p === 'pack'): $e = $tarifs['video']['of']['prix'] + $tarifs['video']['ict']['prix'] - $t['prix']; ?><span class="offre-lancement"><em><?= $euros($e) ?> de moins</em> que séparément</span><?php endif; ?><?= $en_deux('video-' . $p) ?></p>
<?php else: ?>
          <p class="offre-prix offre-prix-bientot"><b>Prix annoncé bientôt</b><span>d'abord aux inscrits de la liste d'attente</span></p>
<?php endif; ?>
          <?= $acheter('video', $p) ?>

        </article>
<?php endforeach; ?>
      </div>
<?php $tva = trim((string) reglage('editeur.tva', '')); if ($prix && $tva !== ''): ?>
      <p class="prix-tva"><?= e($tva) ?>.</p>
<?php endif; ?>
<?php /* 31/12/2026 (Weizix) : un encadré rouge pour les vidéos payées en 2 fois. Pas pour le mentorat : ses modules s'ouvrent au rythme de la classe. */
      $of = modules_en_deux('of'); $ict = modules_en_deux('ict'); ?>
      <div class="alerte-2x" role="note">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.2 2.6 19.6a1 1 0 0 0 .9 1.5h17a1 1 0 0 0 .9-1.5L12 3.2Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M12 9.6v5M12 17.8v.1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <div>
          <p class="alerte-2x-titre">Vidéos payées en 2&nbsp;fois : tout ne s'ouvre pas d'un coup</p>
          <p>Le premier paiement ouvre seulement la première moitié des modules<?= $of[1] > 1 ? ' : ' . $of[0] . '&nbsp;sur&nbsp;' . $of[1] . ' en order flow' . ($ict[1] > 1 ? ', plus ' . $ict[0] . '&nbsp;sur&nbsp;' . $ict[1] . ' en ICT avec le pack' : '') : '' ?>. La suite s'ouvre au second paiement, 30&nbsp;jours après. Payé en une fois, tu as tous les modules.</p>
<?php /* 1/01/2027 (Weizix). Le paiement en avance passe par la clé d'API de Whop : vente ouverte sans elle, on ne le promet pas. */ if (solde_possible() || !vente_ouverte()): ?>
          <p class="alerte-2x-avant"><b>Tu ne veux pas attendre ?</b> Tu peux faire ton second paiement avant les 30&nbsp;jours, quand tu veux, depuis ton espace : tout s'ouvre aussitôt.</p>
<?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <section class="bloc bloc-mentorat" id="mentorat" aria-labelledby="mentorat-titre">
    <div class="cadre">
      <div class="mento">
        <i class="mento-lueur" aria-hidden="true"></i>
        <div class="mento-tete">
          <div>
            <p class="mento-tag">Avec accompagnement</p>
            <h2 class="titre-2" id="mentorat-titre"><span>Le mentorat :</span> <span class="mento-vif">tu n'apprends plus seul.</span></h2>
          </div>
          <p class="mento-texte">Toute la formation en vidéo, et ton formateur avec toi : tu lui montres tes trades, il te dit ce qui va et ce qui ne va pas.</p>
        </div>
        <ul class="mento-plus">
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h7A2.5 2.5 0 0 1 16 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-7A2.5 2.5 0 0 1 4 16.5zM16 10.5l4.5-2.6v8.2L16 13.5"/></svg><b>Des appels en direct</b><span>Sur Discord, avec ton formateur et ta classe.</span></li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5.5h14a1.5 1.5 0 0 1 1.5 1.5v8a1.5 1.5 0 0 1-1.5 1.5h-7L7.5 20v-3.5H5A1.5 1.5 0 0 1 3.5 15V7A1.5 1.5 0 0 1 5 5.5zM9.8 9.7a2.25 2.25 0 1 1 3.2 2.05c-.7.3-1 .7-1 1.35M12 14.6v.01"/></svg><b>Tes questions, ses réponses</b><span>Tu ne restes pas bloqué sur un module.</span></li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8.5 11.5a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM15.7 11.2a2.5 2.5 0 1 0 0-5M3 18.5c.5-3 2.7-4.7 5.5-4.7s5 1.7 5.5 4.7M16 14.2c2.5 0 4.400 1.5 4.9 4.3"/></svg><b>Ta classe</b><span>Un départ commun, et vous avancez ensemble.</span></li>
          <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM5.5 19.5c.6-3.3 3.2-5.2 6.5-5.2s5.9 1.9 6.5 5.2"/></svg><b><?= (int) reglage('places_classe', 20) ?>&nbsp;personnes au plus</b><span>Une petite classe : il a le temps de te répondre.</span></li>
        </ul>
        <div class="mento-offres">
<?php foreach (['of' => ['Order flow', 'Avec Nojah'], 'ict' => ['ICT', 'Avec Weizix'], 'pack' => ['Le pack', 'Avec Nojah et Weizix']] as $p => [$nomo, $qui]): ?>
          <article class="mento-offre<?= $p === 'pack' ? ' mento-pack' : '' ?>">
            <p class="offre-qui"><?= e($qui) ?></p>
            <h3><?= e($nomo) ?></h3>
<?php if ($prix): $t = (array) ($tarifs['mentorat'][$p] ?? []); ?>
            <p class="offre-prix"><b><?= $euros($t['prix'] ?? 0) ?></b><span class="offre-lancement"><?php if ($p === 'pack'): $e = $tarifs['mentorat']['of']['prix'] + $tarifs['mentorat']['ict']['prix'] - $t['prix']; ?><em><?= $euros($e) ?> de moins</em> que séparément<?php else: ?>vidéos et accompagnement compris<?php endif; ?></span><?= $en_deux('mentorat-' . $p) ?></p>
<?php else: ?>
            <p class="offre-prix offre-prix-bientot"><b>Prix annoncé bientôt</b></p>
<?php endif; ?>
            <?= $acheter('mentorat', $p) ?>

          </article>
<?php endforeach; ?>
        </div>
        <p class="mento-note">En 2&nbsp;fois, sans frais : le second paiement est prélevé 30&nbsp;jours après le premier. Le mentorat t'aide à appliquer la méthode : il ne donne pas de signaux et ne promet aucun gain.<?= $prix && $tva !== '' ? ' ' . e($tva) . '.' : '' ?></p>
      </div>
    </div>
  </section>

  <section class="bloc" id="apercu" aria-labelledby="apercu-titre">
    <div class="cadre">
      <div class="bloc-tete">
        <h2 class="titre-2" id="apercu-titre"><span>Ton espace élève.</span></h2>
        <p class="bloc-texte">Tout est au même endroit : ton module en cours, ta progression et tes certificats.</p>
      </div>
      <div class="tabs onglets" role="group" aria-label="Écran à afficher" hidden>
        <button type="button" class="onglet" aria-pressed="true" data-shot="espace">Tableau de bord</button>
        <button type="button" class="onglet" aria-pressed="false" data-shot="modules">Mon parcours</button>
        <button type="button" class="onglet" aria-pressed="false" data-shot="module">Un module</button>
      </div>
      <figure class="ecran verre">
        <img id="shot-img" src="/assets/img/apercu-espace.webp" width="1440" height="900" loading="lazy" decoding="async" alt="Aperçu du tableau de bord de l'élève : le module en cours et la progression.">
      </figure>
      <p class="ecran-note"><span id="shot-cap">Le tableau de bord : où tu en es, d'un coup d'œil.</span> Les noms, les titres et les chiffres de l'aperçu sont des exemples.</p>
    </div>
  </section>

  <section class="bloc" id="formateurs" aria-labelledby="formateurs-titre">
    <div class="cadre">
      <div class="bloc-tete">
        <h2 class="titre-2" id="formateurs-titre"><span>Les formateurs.</span></h2>
      </div>
      <div class="formateurs">
        <article class="formateur formateur-of verre">
          <h3>Nojah</h3>
          <dl>
            <div><dt>Sa méthode</dt><dd>L'order flow</dd></div>
            <div><dt>Son marché</dt><dd>Le Nasdaq, en futures : NQ et MNQ</dd></div>
            <div><dt>Comptes funded</dt><dd>Lucid Trading, Topstep et FTMO, tradés avec Weizix</dd></div>
          </dl>
        </article>
        <article class="formateur formateur-ict verre">
          <h3>Weizix</h3>
          <dl>
            <div><dt>Sa méthode</dt><dd>L'ICT (Inner Circle Trader)</dd></div>
            <div><dt>L'ICT, en bref</dt><dd>La liquidité, la structure du marché et les déséquilibres de prix (fair value gaps)</dd></div>
            <div><dt>Comptes funded</dt><dd>Lucid Trading, Topstep et FTMO, tradés avec Nojah</dd></div>
          </dl>
        </article>
      </div>
    </div>
  </section>

  <section class="bloc" id="trade" aria-labelledby="trade-titre">
    <div class="cadre">
      <div class="bloc-tete">
        <h2 class="titre-2" id="trade-titre"><span>Un trade</span> <span>en direct.</span></h2>
        <p class="bloc-texte">Nojah, le 18 décembre, sur le NQ : un achat lu dans le DOM, de l'entrée jusqu'à l'objectif.</p>
      </div>
      <figure class="ecran trade verre" data-trade>
        <video src="/assets/video/trade-direct.mp4" poster="/assets/img/trade-direct.webp" width="1920" height="1080" muted loop playsinline preload="metadata" aria-label="Un trade de Nojah en direct sur le NQ : achat à 28 027, stop de 10,75 points, objectif à 28 060 touché."></video>
        <button type="button" class="trade-son" data-trade-son aria-pressed="false"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z" fill="currentColor"/><path class="trade-onde" d="M15.5 9a4 4 0 0 1 0 6M18 6.5a7.5 7.5 0 0 1 0 11" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path class="trade-muet" d="m16 9.5 5 5m0-5-5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg><span>Activer le son</span></button>
      </figure>
      <p class="ecran-note">Achat à 28&nbsp;027, stop à 10,75 points, objectif à 28&nbsp;060 (3 fois le risque) : touché. Un trade parmi d'autres, pas une promesse de résultat.</p>
    </div>
  </section>

<?php $om = reglage('omegga'); if (is_array($om) && !empty($om['visible'])): ?>
  <section class="bloc" id="omegga" aria-labelledby="omegga-titre">
    <div class="cadre">
      <div class="partenaire verre">
        <i class="partenaire-lueur" aria-hidden="true"></i>
        <div class="partenaire-tete">
          <p class="partenaire-tag"><img src="/assets/img/omegga-symbole.svg" width="22" height="20" alt=""><b>Notre partenaire</b></p>
          <h2 class="titre-2" id="omegga-titre"><span>Omegga,</span> <span>le terminal order flow.</span></h2>
        </div>
        <div class="partenaire-texte">
          <p class="bloc-texte">Le footprint, le CVD, la VWAP, les profils de volume, le TPO et l'absorption, dans un seul terminal pour le NQ et le MNQ. Il tourne sur ton PC, avec Quantower et tes propres données Rithmic.</p>
          <div class="code-promo">
            <p class="code-promo-remise"><b>−10&nbsp;%</b><span>à vie avec le code</span></p>
            <p class="code-promo-code"><?= e((string) $om['code']) ?></p>
          </div>
          <ul class="partenaire-prix" aria-label="Prix par mois avec le code">
            <li><span>Basic</span><b>17,99&nbsp;€</b><s>19,99&nbsp;€</s></li>
            <li><span>Pro</span><b>35,99&nbsp;€</b><s>39,99&nbsp;€</s></li>
            <li><span>Max</span><b>53,99&nbsp;€</b><s>59,99&nbsp;€</s></li>
          </ul>
          <p class="partenaire-note">Par mois avec le code, sur chaque renouvellement. Aussi à l'année.</p>
          <a class="bouton bouton-vert" href="/omegga">Découvrir Omegga</a>
          <p class="partenaire-mention">Partenaire. Omegga est édité par Azulix : Noweiz touche une commission sur les abonnements pris depuis ce site ou avec le code. C'est un outil d'analyse, pas un service de signaux ni un conseil en investissement. Le trading de contrats à terme comporte un risque élevé de perte.</p>
        </div>
        <figure class="partenaire-ecran om" data-omegga aria-labelledby="om-titre">
          <div class="om-haut">
            <h3 class="om-nom" id="om-titre">Omegga en action</h3>
            <span class="etiquette">Exemple illustratif</span>
            <span class="om-direct"><i class="pouls" aria-hidden="true"></i>NQ</span>
          </div>
          <div class="om-onglets" role="group" aria-label="Choisir l'écran d'Omegga">
            <button type="button" data-scene="0" aria-pressed="true"><span>DOM</span><i aria-hidden="true"></i></button>
            <button type="button" data-scene="1" aria-pressed="false"><span>Scanner</span><i aria-hidden="true"></i></button>
            <button type="button" data-scene="2" aria-pressed="false"><span>Gros trades</span><i aria-hidden="true"></i></button>
          </div>
          <canvas class="om-toile" aria-hidden="true"></canvas>
          <img class="om-capture" src="/assets/img/omegga-apercu.webp" width="1600" height="900" loading="lazy" decoding="async" alt="Omegga : deux graphiques du NQ (1 minute et 200 ticks) avec les jambes du marché et le CVD, et le TPO.">
          <p class="carte om-lecture verre" data-om-lecture aria-live="polite"><small>Ce qu'on y voit</small><b>Les acheteurs montent</b><span>Ils prennent les ventes, niveau après niveau.</span></p>
          <figcaption class="om-legende"><span class="om-legende-vif">Le DOM, le scanner et les gros trades d'Omegga, dessinés pour l'exemple : les chiffres sont inventés.</span><span class="om-legende-fixe">Capture d'Omegga, avec des données simulées.</span></figcaption>
        </figure>
      </div>
    </div>
  </section>
<?php endif; ?>

  <section class="bloc" id="questions" aria-labelledby="questions-titre">
    <div class="cadre questions">
      <div class="bloc-tete">
        <h2 class="titre-2" id="questions-titre"><span>Questions</span> <span>fréquentes.</span></h2>
      </div>
      <div class="faq">
<?php if ($ouvert): ?>
        <details open><summary>Comment je commence ?</summary><p>Tu prends ta formation, tu paies sur la page de Whop, et tu reçois un e-mail avec le lien pour créer ton compte. Tes vidéos sont dedans.</p></details>
<?php else: ?>
        <details open><summary>Quand ouvre la formation ?</summary><p><?= $annee || $fin === false ? "En 2027. La date exacte sera annoncée d'abord aux inscrits de la liste d'attente." : e(ucfirst(ouverture_txt())) . (date('H:i', $fin) !== '00:00' ? ', heure de Paris' : '') . ". Les inscrits de la liste d'attente sont prévenus en premier." ?></p></details>
<?php endif; ?>
        <details><summary>Les vidéos ou le mentorat : quelle différence ?</summary><p>Avec les vidéos, tu suis toute la formation seul, à ton rythme, sans accompagnement. Avec le mentorat, tu as les mêmes vidéos, et en plus ta classe, des appels sur Discord avec ton formateur, et des réponses à tes questions. Une classe, c'est <?= (int) reglage('places_classe', 20) ?>&nbsp;personnes au plus.</p></details>
        <details><summary>Je peux avoir un appel seul avec Nojah ou Weizix ?</summary><p>Oui, en plus de ta formation : <?= $euros((float) (reglage('appels')['1h']['prix'] ?? 0)) ?> l'heure. Tu choisis ton jour et ton heure dans un calendrier, depuis ton espace.</p></details>
<?php if ($prix): ?>
        <details><summary>Combien ça coûte ?</summary><p>Les vidéos : <?= $euros($tarifs['video']['of']['prix']) ?> l'order flow, <?= $euros($tarifs['video']['ict']['prix']) ?> l'ICT, <?= $euros($tarifs['video']['pack']['prix']) ?> les deux. Le mentorat, vidéos comprises : <?= $euros($tarifs['mentorat']['of']['prix']) ?> l'order flow, <?= $euros($tarifs['mentorat']['ict']['prix']) ?> l'ICT, <?= $euros($tarifs['mentorat']['pack']['prix']) ?> les deux.</p></details>
<?php else: ?>
        <details><summary>Combien ça coûte ?</summary><p>Les prix seront annoncés d'abord aux inscrits de la liste d'attente, avant l'ouverture.</p></details>
<?php endif; ?>
        <details><summary>Je peux payer en plusieurs fois ?</summary><p>Oui, en 2&nbsp;fois et sans frais, pour tout ce qui coûte plus de 500&nbsp;€. Le premier paiement ouvre la première moitié des modules (et les appels, avec le mentorat). Le second part 30&nbsp;jours après et ouvre la suite.<?= solde_possible() ? ' Tu ne veux pas attendre ? Tu le paies quand tu veux depuis ton espace.' : '' ?></p></details>
        <details><summary>Je peux regarder sur plusieurs appareils ?</summary><p>Non : ton compte marche sur un seul appareil, celui où tu te connectes la première fois. Choisis celui où tu veux travailler. Tu en changes ? Connecte-toi sur le nouveau, et l'équipe te débloque.</p></details>
        <details><summary>Je garde l'accès après la formation ?</summary><p>Oui, à vie : les vidéos et les quiz. Avec le mentorat, les replays des appels aussi.</p></details>
        <details><summary>Et les lives ?</summary><p>Ils se passent sur <a href="https://www.tiktok.com/@nojahonorderflow" target="_blank" rel="noopener">TikTok</a>, ouverts à tout le monde. Discord sert aux appels du mentorat.</p></details>
        <details><summary>Je rate un appel du mentorat ?</summary><p>Son replay est ajouté à ton espace.</p></details>
<?php if (!$ouvert): ?>
        <details><summary>À quoi sert la liste d'attente ?</summary><p>Tu laisses ton e-mail et on te prévient à l'ouverture, avant tout le monde.</p></details>
<?php endif; ?>
        <details><summary>Comment vous joindre ?</summary><p>Par e-mail à <a href="mailto:<?= e((string) reglage('contact')) ?>"><?= e((string) reglage('contact')) ?></a>, ou sur le <a href="<?= e((string) reglage('discord')) ?>" target="_blank" rel="noopener">Discord</a>.</p></details>
        <details><summary>Que faites-vous de mon e-mail ?</summary><p>On s'en sert seulement pour t'écrire au sujet de l'ouverture. Tu peux te désinscrire quand tu veux, avec le lien en bas de chaque e-mail. Le détail est sur la page <a href="/confidentialite#liste-attente">Confidentialité</a>.</p></details>
      </div>
    </div>
  </section>

<?php if (!$ouvert): ?>
  <section class="bloc bloc-fin" aria-labelledby="liste-titre">
    <div class="cadre">
      <div class="inscription verre" id="liste"<?= !empty($err) || $alerte !== '' ? ' data-erreur' : '' ?>>
        <i class="inscription-lueur" aria-hidden="true"></i>
<?php if ($envoye): ?>
        <div class="inscription-texte">
          <h2 class="titre-2" tabindex="-1" id="liste-titre"><span>Plus qu'une étape :</span> <span>confirme ton adresse.</span></h2>
          <p class="bloc-texte">On vient de t'envoyer un e-mail. Ouvre-le et clique sur « Confirmer mon inscription » : c'est ce qui te met sur la liste.</p>
        </div>
        <div class="inscription-form">
          <ol class="apres">
            <li>Pas d'e-mail dans 5 minutes ? Regarde dans les <b>indésirables</b> ou l'onglet <b>Promotions</b>.</li>
            <li>Le lien marche pendant <?= e(duree_lisible((int) reglage('confirmation_heures') * 60)) ?>.</li>
            <li>En attendant, rejoins le Discord : c'est là qu'on fait les annonces.</li>
          </ol>
          <a class="bouton bouton-vert bouton-plein" href="<?= e((string) reglage('discord')) ?>" target="_blank" rel="noopener">Rejoindre le Discord</a>
        </div>
<?php else: ?>
        <div class="inscription-texte">
          <h2 class="titre-2" id="liste-titre">Inscris-toi sur la liste d'attente</h2>
          <ul class="avantages">
            <li>Tu es prévenu en premier, avant les réseaux.</li>
            <li>Tu connais la date d'ouverture avant tout le monde.</li>
            <li>Un e-mail à l'ouverture, rien d'autre.</li>
          </ul>
<?php if ($montrer_compteur): ?>
          <p class="inscrits"><i class="pouls" aria-hidden="true"></i><span><b><?= e(number_format($inscrits, 0, ',', "\u{202F}")) ?></b> inscrits</span></p>
<?php endif; ?>
        </div>
        <form class="inscription-form" id="wl-form" method="post" action="/#liste" novalidate>
          <?= champ_jeton() ?>
          <div class="champ">
            <label for="wl-prenom">Ton prénom</label>
            <input class="saisie" id="wl-prenom" name="prenom" type="text" autocomplete="given-name" maxlength="60" placeholder="Prénom" required value="<?= e($v['prenom']) ?>"<?= $aria('prenom') ?>>
            <p class="err" id="wl-prenom-err"<?= isset($err['prenom']) ? '' : ' hidden' ?>><?= e($err['prenom'] ?? 'Écris ton prénom.') ?></p>
          </div>
          <div class="champ">
            <label for="wl-email">Ton e-mail</label>
            <input class="saisie" id="wl-email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="190" placeholder="toi@exemple.fr" required autocapitalize="none" autocorrect="off" spellcheck="false" value="<?= e($v['email']) ?>"<?= $aria('email') ?>>
            <p class="err" id="wl-email-err"<?= isset($err['email']) ? '' : ' hidden' ?>><?= e($err['email'] ?? "Cette adresse n'est pas complète. Exemple : toi@exemple.fr") ?></p>
          </div>
          <fieldset class="choix">
            <legend>Le parcours qui t'intéresse</legend>
            <div class="pastilles">
              <label class="pastille pastille-of"><input type="radio" name="parcours" id="wl-p-of" value="of"<?= $v['parcours'] === 'of' ? ' checked' : '' ?>><span><i class="point point-of" aria-hidden="true"></i>Order flow</span></label>
              <label class="pastille pastille-ict"><input type="radio" name="parcours" id="wl-p-ict" value="ict"<?= $v['parcours'] === 'ict' ? ' checked' : '' ?>><span><i class="point point-ict" aria-hidden="true"></i>ICT</span></label>
              <label class="pastille"><input type="radio" name="parcours" id="wl-p-pack" value="pack"<?= $v['parcours'] === 'pack' ? ' checked' : '' ?>><span>Les deux</span></label>
            </div>
          </fieldset>
          <div class="piege" aria-hidden="true">
            <label for="wl-site">Laisse ce champ vide</label>
            <input id="wl-site" name="site" type="text" tabindex="-1" autocomplete="off">
          </div>
          <label class="accord" for="wl-accord">
            <input type="checkbox" id="wl-accord" name="accord" value="1" required<?= isset($err['accord']) ? ' aria-invalid="true" aria-describedby="wl-accord-err"' : '' ?>>
            <span>J'accepte de recevoir les e-mails de <?= e($nom) ?> sur l'ouverture. <a href="/confidentialite#liste-attente">Ce qu'on fait de ton e-mail</a></span>
          </label>
          <p class="err" id="wl-accord-err"<?= isset($err['accord']) ? '' : ' hidden' ?>>Coche la case : sans ton accord, on ne peut pas t'écrire à l'ouverture.</p>
          <button type="submit" class="bouton bouton-vert bouton-plein" id="wl-envoi">M'inscrire sur la liste</button>
          <p class="err" id="wl-envoi-err" role="alert"<?= $alerte !== '' ? '' : ' hidden' ?>><?= e($alerte) ?></p>
        </form>
<?php endif; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
</main>

<footer class="pied">
  <div class="cadre pied-in">
    <p>Le trading comporte un risque de perte. Cette formation ne promet aucun gain : Nojah et Weizix y partagent leur méthode, pas des conseils en investissement.</p>
<?php if ($reseaux): ?>
    <ul class="reseaux reseaux-pied" aria-label="Nos réseaux">
<?php foreach ($reseaux as [$ic, $nomr, $lien]): ?>
      <li><a href="<?= e((string) $lien) ?>" target="_blank" rel="noopener" aria-label="<?= e((string) $nomr) ?>"><svg class="reseau-ico" aria-hidden="true"><use href="#i-<?= e((string) $ic) ?>"/></svg></a></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
    <p class="pied-liens"><a href="mailto:<?= e((string) reglage('contact')) ?>">Nous écrire</a><a href="/conditions-de-vente">Conditions de vente</a><a href="/conditions">Conditions d'utilisation</a><a href="/confidentialite">Confidentialité</a><a href="/confidentialite#temoins" data-temoins>Gérer les cookies</a><a href="/mentions-legales">Mentions légales</a><a href="<?= $compte !== null ? '/espace' : '/connexion' ?>" class="pale"><?= $compte !== null ? 'Mon espace' : 'Se connecter' ?></a></p>
  </div>
</footer>
</div>
<?= bandeau_temoins() ?>
</body>
</html>
