<?php
declare(strict_types=1);

/* Les appels : réserver un appel seul avec un formateur (31/12/2026, pour tout le monde), et pour le mentorat les appels de la
   classe et leurs replays. */

$compte = exiger_connexion();
$cohorte = cohorte_active($compte);
if ($cohorte === null) rediriger('/espace');
$video = formule_video($cohorte);                       // les vidéos seules : pas d'appels de classe, mais il peut en réserver un
$ferme = !$video && appels_fermes($cohorte);            // 2e paiement refusé depuis plus de 3 jours
$rdv = rdv_compte((int) $compte['id']);
$offres = (array) reglage('appels');
$lives = $video || $ferme ? [] : lives_cohorte((int) $cohorte['id']);
$maintenant = time();
$a_venir = array_values(array_filter($lives, static fn($l) => (int) $l['debut'] + (int) $l['duree'] * 60 > $maintenant));
$passes = array_reverse(array_values(array_filter($lives, static fn($l) => (int) $l['debut'] + (int) $l['duree'] * 60 <= $maintenant)));
$voir = (string) ($_GET['replay'] ?? '');
$replay = null;
if (ctype_digit($voir)) foreach ($passes as $l) if ((int) $l['id'] === (int) $voir && fichier_video($l['replay']) !== null) $replay = $l;
$salon = (string) ($cohorte['discord'] ?: reglage('discord'));

$titre = $video ? 'Appels' : 'Appels et replays';
page_debut($titre, ['zone' => 'app', 'courant' => 'lives']);
?>
    <p class="crumb"><?= e($cohorte['nom']) ?> · <?= e($cohorte['parcours_nom']) ?> avec <?= e($cohorte['formateur']) ?></p>
    <h1 class="h1-app"><?= $titre ?></h1>
    <?= annonce_html() ?>
<?php if ($replay !== null): ?>
    <section class="lesson mw-980" aria-labelledby="r-titre">
      <div class="lesson-main">
        <?= lecteur_html($compte, 'r', (int) $replay['id'], 'Replay : ' . $replay['titre']) ?>
        <div>
          <h2 id="r-titre">Replay · <?= e($replay['titre']) ?></h2>
          <p class="lecon-texte">Appel du <?= e(date_fr((int) $replay['debut'], true)) ?><?= $replay['replay_duree'] ? ', ' . e(duree_video((int) $replay['replay_duree'])) : '' ?>.</p>
          <div class="lecon-act"><a class="btn btn-line" href="/lives">Tous les appels</a></div>
        </div>
      </div>
    </section>
<?php endif; ?>
<?php foreach ($rdv as $r): ?>
    <section class="box rdv-box<?= $r['statut'] === 'paye' ? ' rdv-ok' : '' ?>" id="rdv-<?= (int) $r['id'] ?>" aria-label="Ton appel avec <?= e($r['formateur']) ?>">
<?php if ($r['statut'] === 'paye'): ?>
      <p class="eyebrow">Ton appel avec <?= e($r['formateur']) ?></p>
      <h2><?= e(date_fr((int) $r['debut'], true)) ?></h2>
      <p><?= (int) $r['duree'] ?> minutes, sur Discord, à l'heure de Paris. Connecte-toi quelques minutes avant.</p>
      <div class="row-act"><a class="btn btn-main m-0" href="<?= e((string) reglage('discord')) ?>" target="_blank" rel="noopener">Ouvrir le Discord</a><a class="btn btn-line m-0" href="/appel/agenda?id=<?= (int) $r['id'] ?>">Ajouter à mon agenda</a><?php if ((int) $r['debut'] > $maintenant + (int) reglage('appel_delai_heures', 24) * 3600): ?><a class="btn btn-line m-0" href="/appel?r=<?= (int) $r['id'] ?>">Changer d'horaire</a><?php endif; ?></div>
<?php elseif ($r['statut'] === 'a_placer'): ?>
      <p class="eyebrow">Ton appel avec <?= e($r['formateur']) ?>, déjà payé</p>
      <h2>Choisis ton horaire</h2>
      <p>Il ne reste que la date à choisir. Tu n'as rien à repayer.</p>
      <div class="row-act"><a class="btn btn-main m-0" href="/appel?r=<?= (int) $r['id'] ?>">Ouvrir le calendrier</a></div>
<?php else: ?>
      <p class="eyebrow">Pas encore payé</p>
      <h2><?= e(date_fr((int) $r['debut'], true)) ?></h2>
      <p>On te garde ce créneau avec <?= e($r['formateur']) ?> jusqu'à <?= e(heure_dite((int) $r['expire_le'])) ?>.</p>
      <div class="row-act"><a class="btn btn-main m-0" href="/appel?r=<?= (int) $r['id'] ?>">Finir ma réservation</a></div>
<?php endif; ?>
    </section>
<?php endforeach; ?>
<?php if ($offres !== []): ?>
    <h2 class="titre-section">Un appel seul avec ton formateur</h2>
    <p class="intro-app">Tu lui montres tes trades, tu poses tes questions, et vous reprenez ce qui bloque. Tu choisis le jour et l'heure, puis tu paies.</p>
    <div class="appel-offres">
<?php foreach (lignes('SELECT * FROM parcours ORDER BY (id = ?) DESC, ordre, id', [$cohorte['parcours_id']]) as $p): foreach ($offres as $cle => $o): $o += ['cle' => (string) $cle]; $peut = appel_vendable($o) && creneaux((int) $p['id'], (int) $o['minutes']) !== []; ?>
      <article class="box appel-offre appel-<?= e((string) $p['cle']) ?>">
        <p class="eyebrow">Avec <?= e((string) $p['formateur']) ?>, <?= $p['cle'] === 'ict' ? 'ICT' : 'order flow' ?></p>
        <h3><?= e((string) $o['nom']) ?></h3>
        <p class="appel-prix"><?= e(euros((float) $o['prix'])) ?></p>
        <p>Sur Discord, seul avec lui.</p>
<?php if ($peut): ?>
        <a class="btn btn-main" href="/appel?p=<?= (int) $p['id'] ?>&amp;o=<?= e($o['cle']) ?>">Choisir mon horaire</a>
<?php else: ?>
        <p class="note-faint appel-bientot">Aucun créneau pour l'instant. Reviens bientôt.</p>
<?php if (peut_gerer($compte, (int) $p['id']) && dispos_parcours((int) $p['id']) === []): ?>
        <a class="btn btn-line" href="/formateur/appels?p=<?= (int) $p['id'] ?>">Donner les horaires</a>
<?php endif; ?>
<?php endif; ?>
      </article>
<?php endforeach; endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($ferme): ?>
    <h2 class="titre-section">Les appels de ta classe</h2>
    <section class="box mw-980"><h2>En pause</h2><p>Ton 2e paiement n'est pas passé. Dès qu'il est réglé, les appels et les replays se rouvrent.</p><div class="row-act"><a class="btn btn-main m-0" href="<?= e(lien_regler($cohorte['achat'])) ?>"><?= solde_possible() ? 'Payer le reste' : 'Changer ma carte sur Whop' ?></a></div></section>
<?php elseif (!$video): ?>
    <h2 class="titre-section">Les appels de ta classe</h2>
    <p class="intro-app">Ils se passent sur Discord avec <?= e($cohorte['formateur']) ?>, dans le salon de la classe. Le replay s'ajoute ici après chaque appel.</p>
<?php if ($lives === []): ?>
    <p class="msg msg-info mt-28" role="status">Aucun appel n'est encore prévu pour cette classe. Ils s'afficheront ici et dans ton calendrier.</p>
<?php endif; ?>
    <p class="cal-tous"><a class="btn btn-line btn-sm" href="/calendrier">Voir le calendrier</a></p>
<?php endif; ?>
<?php if ($a_venir !== []): ?>
    <h3 class="eyebrow mt-32">À venir</h3>
    <p class="cal-tous"><a class="btn btn-line btn-sm" href="/appel/agenda?classe=<?= (int) $cohorte['id'] ?>">Tout ajouter à mon agenda</a></p>
<?php foreach (array_filter([array_slice($a_venir, 0, 4), array_slice($a_venir, 4)]) as $n => $part): /* les quatre prochains, puis les autres repliés */ ?>
<?php if ($n === 1): ?>
    <details class="cal-suite"><summary>Les <?= count($part) ?> suivants</summary>
<?php endif; ?>
    <ol class="lives">
<?php foreach ($part as $l): ?>
      <li class="mod<?= $l === $a_venir[0] ? ' now' : '' ?>" id="appel-<?= (int) $l['id'] ?>">
        <span class="live-date"><?= e(date_fr((int) $l['debut'], true)) ?></span>
        <div class="mid"><h4><?= e($l['titre']) ?></h4><small><?= (int) $l['duree'] ?> min, sur Discord</small></div>
        <div class="end-side"><a class="btn btn-line btn-sm" href="<?= e((string) ($l['lien'] ?: $salon)) ?>" target="_blank" rel="noopener">Ouvrir le salon</a></div>
      </li>
<?php endforeach; ?>
    </ol>
<?php if ($n === 1): ?>
    </details>
<?php endif; ?>
<?php endforeach; ?>
<?php endif; ?>
<?php if ($passes !== []): ?>
    <h3 class="eyebrow mt-32">Déjà passés</h3>
    <ol class="lives">
<?php foreach ($passes as $l): ?>
      <li class="mod" id="appel-<?= (int) $l['id'] ?>">
        <span class="live-date"><?= e(date_fr((int) $l['debut'])) ?></span>
        <div class="mid"><h4><?= e($l['titre']) ?></h4><small><?= fichier_video($l['replay']) !== null ? 'Replay' . ($l['replay_duree'] ? ' · ' . e(duree_video((int) $l['replay_duree'])) : '') : 'Replay bientôt en ligne' ?></small></div>
        <div class="end-side"><?php if (fichier_video($l['replay']) !== null): ?><a class="btn btn-line btn-sm" href="/lives?replay=<?= (int) $l['id'] ?>">Voir le replay</a><?php endif; ?></div>
      </li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
<?php
page_fin(['zone' => 'app']);
