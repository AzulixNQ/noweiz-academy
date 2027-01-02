<?php
declare(strict_types=1);

/* Le calendrier des appels (demande de Weizix, 1/01/2027) : un mois, avec les appels de la classe et les appels réservés seul avec un
   formateur. Le même dessin pour l'élève et pour l'équipe, sur /calendrier, et dans l'espace formateur.
   Un événement : ['debut' => heure, 'duree' => minutes, 'titre' => …, 'genre' => 'classe' ou 'seul', 'lien' => adresse ou '']. */

/** Le mois demandé dans l'adresse (?mois=2027-02), sinon celui du prochain événement ou de la première heure libre, sinon le mois en cours. */
function mois_calendrier(array $evts, array $libres = []): string
{
    $m = $_GET['mois'] ?? null;
    if (is_string($m) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $m)) return $m;
    $l = array_key_first($libres);
    foreach ($evts as $x) if ((int) $x['debut'] + (int) $x['duree'] * 60 > time()) return $l === null ? date('Y-m', (int) $x['debut']) : min(date('Y-m', (int) $x['debut']), substr((string) $l, 0, 7));
    return $l === null ? date('Y-m') : substr((string) $l, 0, 7);
}

/** $base : l'adresse de la page, sans le mois. $jour : pour l'équipe, l'adresse qui prépare un appel ce jour-là (le jour est ajouté au bout).
    $libres : les heures libres de chaque jour, ['2027-01-12' => [['n' => 3, 'nom' => 'Nojah', 'lien' => …], …], …]. */
function calendrier_html(array $evts, string $base, ?string $jour = null, array $libres = []): string
{
    usort($evts, static fn($a, $b) => (int) $a['debut'] <=> (int) $b['debut']);
    $mois = mois_calendrier($evts, $libres);
    $premier = new DateTimeImmutable($mois . '-01');
    $par_jour = [];
    foreach ($evts as $x) $par_jour[date('Y-m-d', (int) $x['debut'])][] = $x;
    $joint = str_contains($base, '?') ? '&' : '?';
    $aller = static fn(string $m): string => e($base . $joint . 'mois=' . $m . '#calendrier');
    $nom = MOIS_FR[(int) $premier->format('n')];
    $h = '<section class="box cal" id="calendrier" aria-labelledby="cal-t"><div class="agenda-tete"><h3 id="cal-t">' . $nom . ' ' . $premier->format('Y') . '</h3><span class="agenda-fl">'
        . '<a class="btn btn-line btn-sm btn-carre" href="' . $aller($premier->modify('-1 month')->format('Y-m')) . '" aria-label="Mois précédent">‹</a>'
        . '<a class="btn btn-line btn-sm btn-carre" href="' . $aller($premier->modify('+1 month')->format('Y-m')) . '" aria-label="Mois suivant">›</a></span></div>'
        . '<table class="cal-grille"><thead><tr>';
    foreach (JOURS_SEMAINE as $n) $h .= '<th scope="col"><abbr title="' . $n . '">' . mb_substr($n, 0, 3) . '</abbr></th>';
    $h .= '</tr></thead><tbody>';
    $nb = (int) $premier->format('t');
    $vide = (int) $premier->format('N') - 1;
    $auj = date('Y-m-d');
    for ($c = 0; $c < $vide + $nb; $c += 7) {
        $h .= '<tr>';
        for ($k = $c; $k < $c + 7; $k++) {
            $n = $k - $vide + 1;
            if ($n < 1 || $n > $nb) { $h .= '<td class="cal-hors"></td>'; continue; }
            $d = $mois . '-' . sprintf('%02d', $n);
            $liste = $par_jour[$d] ?? [];
            $dit = $n . ' ' . mb_strtolower($nom);
            $h .= '<td class="' . trim(($d === $auj ? 'cal-auj ' : '') . ($d < $auj ? 'cal-passe ' : '') . ($liste !== [] ? 'cal-plein' : '')) . '"' . ($d === $auj ? ' aria-current="date"' : '') . '>';
            $h .= $jour !== null && $d >= $auj
                ? '<a class="cal-no" href="' . e($jour . $d) . '#programmer" aria-label="Programmer un appel le ' . $dit . '">' . $n . '</a>'
                : '<span class="cal-no">' . $n . '</span>';
            foreach ($liste as $x) {
                $dedans = '<b>' . e(heure_dite((int) $x['debut'])) . '</b> <span>' . e((string) $x['titre']) . '</span>';
                $cl = 'cal-ev cal-' . ($x['genre'] === 'seul' ? 'seul' : 'classe');
                $bulle = e(date_fr((int) $x['debut'], true) . ' : ' . $x['titre'] . ', ' . (int) $x['duree'] . ' min');
                $h .= ($x['lien'] ?? '') !== '' ? '<a class="' . $cl . '" href="' . e((string) $x['lien']) . '" title="' . $bulle . '">' . $dedans . '</a>' : '<span class="' . $cl . '" title="' . $bulle . '">' . $dedans . '</span>';
            }
            foreach ($libres[$d] ?? [] as $x) {
                $n_libres = (int) $x['n'];
                $h .= '<a class="cal-ev cal-libre" href="' . e((string) $x['lien']) . '" title="' . e($n_libres . ' heure' . ($n_libres > 1 ? 's' : '') . ' libre' . ($n_libres > 1 ? 's' : '') . ' avec ' . $x['nom'] . ', le ' . $dit) . '"><b>' . $n_libres . '<span> libre' . ($n_libres > 1 ? 's' : '') . '</span></b> <span>' . e((string) $x['nom']) . '</span></a>';
            }
            $h .= '</td>';
        }
        $h .= '</tr>';
    }
    $h .= '</tbody></table>';
    $genres = array_unique(array_column($evts, 'genre'));
    $noms = ['classe' => 'Appel de la classe', 'seul' => 'Appel seul avec le formateur', 'libre' => 'Heures libres pour un appel seul'];
    if ($libres !== []) $genres[] = 'libre';
    if (count($genres) > 1 || $libres !== []) {
        $h .= '<p class="cal-legende">';
        foreach ($noms as $g => $n) if (in_array($g, $genres, true)) $h .= '<span><i class="cal-point cal-' . $g . '" aria-hidden="true"></i>' . $n . '</span>';
        $h .= '</p>';
    }
    return $h . '<p class="hint">' . ($jour !== null ? 'Touche un jour pour y programmer un appel. ' : '') . 'Les heures sont celles de Paris.</p></section>';
}

/** Les appels d'une classe pour le calendrier de l'élève, avec ses propres appels réservés (le formateur de chacun est dit). */
function evenements_eleve(array $lives, array $rdv): array
{
    $l = [];
    foreach ($lives as $x) $l[] = ['debut' => (int) $x['debut'], 'duree' => (int) $x['duree'], 'titre' => (string) $x['titre'], 'genre' => 'classe', 'lien' => '/lives#appel-' . (int) $x['id']];
    foreach ($rdv as $x) if ($x['statut'] === 'paye') $l[] = ['debut' => (int) $x['debut'], 'duree' => (int) $x['duree'], 'titre' => 'Avec ' . $x['formateur'], 'genre' => 'seul', 'lien' => '/lives#rdv-' . (int) $x['id']];
    return $l;
}

/** Tous les appels d'un parcours pour l'équipe : ceux de chaque classe, et ceux réservés (payés). */
function evenements_parcours(int $parcours_id): array
{
    $l = [];
    foreach (lignes('SELECT l.*, c.nom AS classe FROM lives l JOIN cohortes c ON c.id = l.cohorte_id WHERE c.parcours_id = ? ORDER BY l.debut', [$parcours_id]) as $x) {
        $l[] = ['debut' => (int) $x['debut'], 'duree' => (int) $x['duree'], 'titre' => $x['classe'] . ' · ' . $x['titre'], 'genre' => 'classe', 'lien' => '/formateur/cohorte?id=' . (int) $x['cohorte_id'] . '#lives'];
    }
    foreach (lignes("SELECT r.*, c.prenom FROM rendezvous r LEFT JOIN comptes c ON c.id = r.compte_id WHERE r.parcours_id = ? AND r.statut = 'paye' AND r.debut IS NOT NULL", [$parcours_id]) as $x) {
        $l[] = ['debut' => (int) $x['debut'], 'duree' => (int) $x['duree'], 'titre' => (string) ($x['prenom'] ?? 'Appel réservé'), 'genre' => 'seul', 'lien' => '/formateur/appels?p=' . $parcours_id];
    }
    return $l;
}

/** Des appels au format agenda (.ics) : [['id', 'debut', 'duree', 'titre'], …]. */
function agenda_ics(array $evts): string
{
    $t = static fn(int $x): string => gmdate('Ymd\THis\Z', $x);
    $e = static fn(string $s): string => str_replace(["\\", ';', ',', "\r", "\n"], ['\\\\', '\\;', '\\,', '', '\\n'], $s);
    $l = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Noweiz Academy//FR'];
    foreach ($evts as $x) {
        array_push($l, 'BEGIN:VEVENT', 'UID:' . $x['id'] . '@academy.noweiz.com', 'DTSTAMP:' . $t(time()), 'DTSTART:' . $t((int) $x['debut']), 'DTEND:' . $t((int) $x['debut'] + (int) $x['duree'] * 60),
            'SUMMARY:' . $e((string) $x['titre']), 'LOCATION:Discord', 'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $e((string) $x['titre']), 'TRIGGER:-PT1H', 'END:VALARM', 'END:VEVENT');
    }
    $l[] = 'END:VCALENDAR';
    $l[] = '';
    return implode("\r\n", $l);
}
