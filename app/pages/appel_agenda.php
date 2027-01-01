<?php
declare(strict_types=1);

/* Le rendez-vous à ajouter à son agenda (.ics) : l'élève le sien, l'équipe ceux de son parcours. */

$compte = exiger_connexion();

// les appels à venir de sa classe (mentorat), en une fois
if (is_string($_GET['classe'] ?? null)) {
    $c = null;
    foreach (cohortes_visibles($compte) as $x) if ((int) $x['id'] === (int) $_GET['classe']) $c = $x;
    if ($c === null || formule_video($c) || appels_fermes($c)) rediriger('/lives');
    $evts = [];
    foreach (lives_cohorte((int) $c['id']) as $l) if ((int) $l['debut'] > time()) $evts[] = ['id' => 'classe-' . (int) $l['id'], 'debut' => $l['debut'], 'duree' => $l['duree'], 'titre' => 'Appel ' . $c['nom'] . ' : ' . $l['titre']];
    if ($evts === []) rediriger('/lives');
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="appels-noweiz.ics"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    echo agenda_ics($evts);
    exit;
}
$r = is_string($_GET['id'] ?? null) && ctype_digit($_GET['id']) ? rdv_par_id((int) $_GET['id']) : null;
if ($r === null || $r['statut'] !== 'paye' || ((int) $r['compte_id'] !== (int) $compte['id'] && !peut_gerer($compte, (int) $r['parcours_id']))) rediriger('/lives');
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="appel-noweiz.ics"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo rdv_ics($r);
