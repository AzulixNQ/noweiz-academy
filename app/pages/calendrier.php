<?php
declare(strict_types=1);

/* Le calendrier, sur sa page (2/01/2027). Un élève y voit les appels de sa classe, ses appels réservés et les heures encore libres avec
   chaque formateur ; un clic sur un jour libre mène à la réservation. L'équipe y voit tous les appels du parcours et ses heures
   libres ; un clic sur un jour y prépare un appel de classe. */

$compte = exiger_connexion();
$cohorte = cohorte_active($compte);
if ($cohorte === null) rediriger('/espace');
$pid = (int) $cohorte['parcours_id'];
$equipe = !empty($cohorte['apercu']) && peut_gerer($compte, $pid);
$video = formule_video($cohorte);
$lives = $video || appels_fermes($cohorte) ? [] : lives_cohorte((int) $cohorte['id']);
$offre = null;
foreach ((array) reglage('appels') as $cle => $o) { $offre = $o + ['cle' => (string) $cle]; break; }

$libres = [];
$sans_horaires = dispos_parcours($pid) === [];
if ($offre !== null) {
    foreach (lignes('SELECT * FROM parcours ORDER BY (id = ?) DESC, ordre, id', [$pid]) as $p) {
        if ($equipe ? (int) $p['id'] !== $pid : !appel_vendable($offre)) continue;
        foreach (creneaux((int) $p['id'], (int) $offre['minutes']) as $j => $heures) {
            $libres[$j][] = ['n' => count($heures), 'nom' => (string) $p['formateur'], 'lien' => $equipe ? '/formateur/appels?p=' . $pid : '/appel?p=' . (int) $p['id'] . '&o=' . rawurlencode($offre['cle']) . '&j=' . $j . '#heures'];
        }
    }
}
$evts = $equipe ? evenements_parcours($pid) : evenements_eleve($lives, rdv_compte((int) $compte['id']));
$a_venir = array_filter($lives, static fn($l) => (int) $l['debut'] + (int) $l['duree'] * 60 > time());

page_debut('Calendrier', ['zone' => 'app', 'courant' => 'calendrier']);
?>
    <p class="crumb"><?= e($cohorte['nom']) ?> · <?= e($cohorte['parcours_nom']) ?> avec <?= e($cohorte['formateur']) ?></p>
    <h1 class="h1-app">Calendrier</h1>
    <?= annonce_html() ?>
<?php if ($equipe): ?>
    <p class="intro-app">Tous les appels du parcours : ceux de tes classes, ceux qu'un élève a réservés, et tes heures encore libres.</p>
<?php if ($sans_horaires): ?>
    <div class="msg msg-info msg-act" role="status">
      <p><?= e((string) $cohorte['formateur']) ?> n'a pas encore donné ses horaires : les élèves ne peuvent pas réserver d'appel d'une heure.</p>
      <a class="btn btn-main btn-sm" href="/formateur/appels?p=<?= $pid ?>">Donner les horaires</a>
    </div>
<?php endif; ?>
<?php else: ?>
    <p class="intro-app"><?= $video ? 'Tes appels réservés' : 'Les appels de ta classe, tes appels réservés' ?> et les heures libres pour un appel seul avec ton formateur.</p>
<?php if ($libres === [] && $evts === []): ?>
    <p class="msg msg-info mt-28" role="status">Rien de prévu pour l'instant. Les dates s'afficheront ici dès qu'elles sont fixées.</p>
<?php endif; ?>
<?php endif; ?>
    <?= calendrier_html($evts, '/calendrier', $equipe ? '/formateur?p=' . $pid . '&j=' : null, $libres) ?>

    <div class="row-act mt-24">
<?php if ($equipe): ?>
      <a class="btn btn-line m-0" href="/formateur/appels?p=<?= $pid ?>">Mes horaires et mes appels</a>
      <a class="btn btn-line m-0" href="/formateur?p=<?= $pid ?>#programmer">Programmer un appel de classe</a>
<?php else: ?>
      <a class="btn btn-line m-0" href="/lives"><?= $video ? 'Mes appels' : 'Appels et replays' ?></a>
<?php if ($a_venir !== []): ?>
      <a class="btn btn-line m-0" href="/appel/agenda?classe=<?= (int) $cohorte['id'] ?>">Tout ajouter à mon agenda</a>
<?php endif; ?>
<?php endif; ?>
    </div>
<?php
page_fin(['zone' => 'app']);
