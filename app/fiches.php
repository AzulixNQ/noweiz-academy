<?php
declare(strict_types=1);

/* Les fiches intégrées au site (12/12/2026) : la diapo d'une leçon refaite en vraies pages HTML aux couleurs de l'Academy
   (nettes à toutes les tailles, en colonne sur téléphone) et, s'il y en a un, le support de cours à lire sous la leçon.
   Le contenu est dans app/fiches/<clé>.php : il fait partie du site, comme une page. Le choix de la fiche d'une leçon est
   rangé dans le dossier de données (<données>/fiches/<leçon>), comme sa diapo. */

const FICHE_CLE = '/^[a-z0-9-]{2,40}$/';

/** Le contenu d'une fiche : ['titre' => …, 'diapo' => [html d'une page, …], 'support' => html|null], ou null. */
function fiche_donnees(string $cle): ?array
{
    static $cache = [];
    if (!preg_match(FICHE_CLE, $cle)) return null;
    if (array_key_exists($cle, $cache)) return $cache[$cle];
    $f = RACINE . '/app/fiches/' . $cle . '.php';
    $d = is_file($f) ? require $f : null;
    return $cache[$cle] = is_array($d) && isset($d['titre']) ? $d : null;
}

/** Les fiches qu'on peut choisir pour une leçon : clé → titre. */
function fiches_disponibles(): array
{
    $out = [];
    foreach (glob(RACINE . '/app/fiches/*.php') ?: [] as $f) {
        $cle = basename($f, '.php');
        $d = fiche_donnees($cle);
        if ($d !== null) $out[$cle] = (string) $d['titre'];
    }
    asort($out);
    return $out;
}

function fichier_fiche(int $lecon_id): string
{
    return dossier_donnees() . '/fiches/' . $lecon_id;
}

/** La fiche choisie pour une leçon (sa clé), ou null. */
function fiche_lecon(int $lecon_id): ?string
{
    $f = fichier_fiche($lecon_id);
    if (!is_file($f)) return null;
    $cle = trim((string) file_get_contents($f));
    return fiche_donnees($cle) !== null ? $cle : null;
}

/** Choisit la fiche d'une leçon (null ou '' : plus de fiche). */
function fiche_choisir(int $lecon_id, ?string $cle): void
{
    $f = fichier_fiche($lecon_id);
    if ($cle === null || $cle === '' || fiche_donnees($cle) === null) {
        if (is_file($f)) @unlink($f);
        return;
    }
    if (!is_dir(dirname($f))) @mkdir(dirname($f), 0700, true);
    file_put_contents($f, $cle, LOCK_EX);
}

/** La diapo de la fiche, juste sous la vidéo (mêmes flèches, points, clavier et plein écran que la diapo en images). */
function fiche_diapo_html(string $cle, int $lecon_id): string
{
    $d = fiche_donnees($cle);
    $pages = $d['diapo'] ?? [];
    if (!$pages) return '';
    $n = count($pages);
    $h = '<section class="diapo diapo-fiche" aria-labelledby="fiche-t' . $lecon_id . '" data-diapo data-fiche="' . e($cle) . '">'
       . '<div class="diapo-tete"><h2 class="diapo-titre" id="fiche-t' . $lecon_id . '">La diapo de la leçon</h2>'
       . '<span class="diapo-num" data-diapo-num aria-live="polite">' . $n . ' pages</span></div>'
       . '<div class="diapo-cadre fiche-cadre" data-diapo-cadre><div class="diapo-piste" data-diapo-piste tabindex="0" aria-label="Pages de la diapo">';
    foreach ($pages as $i => $p) {
        $plein = str_starts_with($p, '<!--plein-->') ? ' plein' : '';
        $h .= '<figure class="diapo-page fiche-page' . $plein . '" role="group" aria-label="Page ' . ($i + 1) . ' sur ' . $n . '"><div class="fp">' . $p
            . '<img class="fp-logo" src="/assets/img/logo-nw-64.png" alt="" width="64" height="64" loading="lazy"></div></figure>';
    }
    $h .= '</div><button type="button" class="diapo-fl diapo-prec" data-diapo-prec aria-label="Page précédente" hidden>‹</button>'
        . '<button type="button" class="diapo-fl diapo-suiv" data-diapo-suiv aria-label="Page suivante" hidden>›</button></div>'
        . '<div class="diapo-pied" data-diapo-pied hidden><div class="diapo-points" data-diapo-points></div>'
        . '<button type="button" class="btn btn-line diapo-plein" data-diapo-plein>Plein écran</button></div></section>';
    return $h;
}

/** Le support de cours de la fiche, à lire sous la leçon (repliable). */
function fiche_support_html(string $cle, int $lecon_id): string
{
    $d = fiche_donnees($cle);
    if (empty($d['support'])) return '';
    return '<details class="support" id="support-' . $lecon_id . '" open><summary><span class="support-k">Support de cours</span>'
         . '<span class="support-t">' . e((string) ($d['support_titre'] ?? $d['titre'])) . '</span><span class="support-v">Replier</span></summary>'
         . '<div class="support-corps">' . $d['support'] . '</div></details>';
}
