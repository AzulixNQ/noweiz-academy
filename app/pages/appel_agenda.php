<?php
declare(strict_types=1);

/* Le rendez-vous à ajouter à son agenda (.ics) : l'élève le sien, l'équipe ceux de son parcours. */

$compte = exiger_connexion();
$r = is_string($_GET['id'] ?? null) && ctype_digit($_GET['id']) ? rdv_par_id((int) $_GET['id']) : null;
if ($r === null || $r['statut'] !== 'paye' || ((int) $r['compte_id'] !== (int) $compte['id'] && !peut_gerer($compte, (int) $r['parcours_id']))) rediriger('/lives');
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="appel-noweiz.ics"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo rdv_ics($r);
