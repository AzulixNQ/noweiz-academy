<?php
declare(strict_types=1);

/* Une page de la diapo d'une leçon, pour la balise image de la page de la leçon. Même protection que les vidéos :
   lien signé (ce compte, cette connexion, quelques heures), accès à la leçon revérifié, servie seulement à une balise image du site. */

$refus = static function (int $code): void {
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo $code === 404 ? 'Image introuvable.' : 'Accès refusé.';
};

$compte = compte_courant();
$l = (string) ($_GET['l'] ?? '');
$n = (string) ($_GET['n'] ?? '');
$expire = (string) ($_GET['e'] ?? '');
$sig = (string) ($_GET['s'] ?? '');
$dest = (string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '');
$site = (string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');

if ($compte === null || !ctype_digit($l) || !ctype_digit($n) || (int) $n < 1 || (int) $n > 99 || !ctype_digit($expire) || !preg_match('/^[a-f0-9]{40}$/', $sig)) {
    $refus(403);
    return;
}
if ((int) $expire < time() || !hash_equals(signature_video($compte, 'd', (int) $l * 100 + (int) $n, (int) $expire), $sig)) {
    $refus(403);
    return;
}
if (($dest !== '' && $dest !== 'image') || ($site !== '' && $site !== 'same-origin')) {
    $refus(403);
    return;
}
$a = acces_lecon($compte, (int) $l);
if ($a === null && in_array($compte['role'], ['admin', 'formateur'], true)) $a = cible_envoi($compte, 'lecon', (int) $l);
if ($a === null) {
    $refus(403);
    return;
}
$pages = diapos_lecon((int) $l);
$f = $pages[(int) $n - 1] ?? null;
if ($f === null) {
    $refus(404);
    return;
}
servir_image(dossier_diapos((int) $l) . '/' . $f);
