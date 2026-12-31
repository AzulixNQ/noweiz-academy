<?php
declare(strict_types=1);

/* Les appels seul avec un formateur (demande de Nojah, 31/12/2026) : une heure à 49,99 €, l'élève choisit son créneau dans un
   calendrier, puis il paie sur Whop. L'équipe donne ses disponibilités dans l'espace formateur (/formateur/appels).

   Un rendez-vous passe par ces états :
   - « garde » : créneau choisi, pas encore payé ; il est gardé 30 minutes (réglage appel_garde_minutes), puis il redevient libre ;
   - « paye » : Whop a confirmé le paiement ;
   - « a_placer » : payé, mais sans créneau (il a été pris entre-temps, ou l'équipe a dû l'annuler) : l'élève en choisit un autre, sans repayer ;
   - « annule » : créneau rendu ; « rembourse » : remboursé sur Whop.

   Le paiement retrouve son rendez-vous par l'adresse e-mail : elle est déjà remplie et bloquée sur la page de Whop. */

const JOURS_SEMAINE = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
const MOIS_FR = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

function appel_offre(string $cle): ?array
{
    $o = ((array) reglage('appels'))[$cle] ?? null;
    return is_array($o) ? $o + ['cle' => $cle] : null;
}

/** L'offre d'appel d'un plan Whop, ou null. */
function appel_du_plan(string $plan): ?array
{
    if ($plan !== '') foreach ((array) reglage('appels') as $cle => $o) if (($o['plan'][0] ?? '') === $plan) return $o + ['cle' => (string) $cle];
    return null;
}

/** Peut-on réserver et payer cette offre ? Le prix doit exister chez Whop, et la vente être ouverte. */
function appel_vendable(array $o): bool
{
    return preg_match('/^ch_[A-Za-z0-9]+$/', (string) ($o['plan'][1] ?? '')) === 1 && vente_ouverte();
}

function appel_lien_paiement(array $o, string $email): string
{
    return 'https://whop.com/checkout/' . $o['plan'][1] . '/?' . http_build_query(['email' => $email, 'email.disabled' => '1'], '', '&', PHP_QUERY_RFC3986);
}

/* ---------- les disponibilités ---------- */

function dispos_parcours(int $parcours_id): array
{
    return lignes('SELECT * FROM dispos WHERE parcours_id = ? ORDER BY jour, de', [$parcours_id]);
}

function jours_fermes(int $parcours_id): array
{
    return array_column(lignes('SELECT jour FROM dispos_fermees WHERE parcours_id = ? AND jour >= ? ORDER BY jour', [$parcours_id, date('Y-m-d')]), 'jour');
}

function heure_minutes(string $h): ?int
{
    return preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $h, $m) ? (int) $m[1] * 60 + (int) $m[2] : ($h === '24:00' ? 1440 : null);
}

function minutes_heure(int $m): string
{
    return sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
}

/** « 18 h », « 18 h 30 » */
function heure_dite(int $ts): string
{
    return (int) date('G', $ts) . ' h' . (date('i', $ts) !== '00' ? ' ' . date('i', $ts) : '');
}

/** Ce qui occupe déjà un formateur : rendez-vous payés ou gardés, et appels de classe. [[début, fin], …] */
function occupe(int $parcours_id, int $du, int $au, ?int $sauf = null): array
{
    $o = [];
    foreach (lignes("SELECT id, debut, duree FROM rendezvous WHERE parcours_id = ? AND debut IS NOT NULL AND debut < CAST(? AS INTEGER) AND debut > CAST(? AS INTEGER) AND (statut = 'paye' OR (statut = 'garde' AND expire_le > CAST(? AS INTEGER)))",
        [$parcours_id, $au, $du - 86400, time()]) as $r) {
        if ($sauf !== null && (int) $r['id'] === $sauf) continue;
        $o[] = [(int) $r['debut'], (int) $r['debut'] + (int) $r['duree'] * 60];
    }
    foreach (lignes('SELECT l.debut, l.duree FROM lives l JOIN cohortes c ON c.id = l.cohorte_id WHERE c.parcours_id = ? AND c.essai = 0 AND l.debut < CAST(? AS INTEGER) AND l.debut > CAST(? AS INTEGER)', [$parcours_id, $au, $du - 86400]) as $l) {
        $o[] = [(int) $l['debut'], (int) $l['debut'] + (int) $l['duree'] * 60];
    }
    return $o;
}

/** Les créneaux libres d'un formateur : ['2027-01-12' => [heure de début, …], …], à l'heure de Paris. */
function creneaux(int $parcours_id, int $minutes, ?int $sauf = null): array
{
    $dispos = dispos_parcours($parcours_id);
    if ($dispos === []) return [];
    $o = (string) reglage('ouverture');
    $tot = max(time() + (int) reglage('appel_delai_heures', 24) * 3600, $o !== '' ? (int) strtotime($o) : 0);
    $nb = (int) reglage('appel_horizon_jours', 30);
    $jour = new DateTimeImmutable('today');
    $fin = $jour->modify('+' . ($nb + 1) . ' days')->getTimestamp();
    $pris = occupe($parcours_id, time(), $fin, $sauf);
    $fermes = array_flip(jours_fermes($parcours_id));
    $out = [];
    for ($i = 0; $i <= $nb; $i++, $jour = $jour->modify('+1 day')) {
        $cle = $jour->format('Y-m-d');
        if (isset($fermes[$cle])) continue;
        foreach ($dispos as $d) {
            if ((int) $d['jour'] !== (int) $jour->format('N')) continue;
            for ($m = (int) $d['de']; $m + $minutes <= (int) $d['a']; $m += $minutes) {
                $t = $jour->setTime(intdiv($m, 60), $m % 60)->getTimestamp();       // setTime suit l'heure d'été
                if ($t < $tot) continue;
                foreach ($pris as [$a, $b]) if ($t < $b && $t + $minutes * 60 > $a) continue 2;
                $out[$cle][$t] = $t;
            }
        }
        if (isset($out[$cle])) { sort($out[$cle]); }
    }
    return $out;
}

function creneau_libre(int $parcours_id, int $debut, int $minutes, ?int $sauf = null): bool
{
    return in_array($debut, creneaux($parcours_id, $minutes, $sauf)[date('Y-m-d', $debut)] ?? [], true);
}

/* ---------- les rendez-vous ---------- */

function rdv_par_id(int $id): ?array
{
    return ligne('SELECT r.*, p.nom AS parcours_nom, p.formateur FROM rendezvous r JOIN parcours p ON p.id = r.parcours_id WHERE r.id = ?', [$id]);
}

/** Les rendez-vous d'un élève encore utiles : à venir, à payer, ou à placer. */
function rdv_compte(int $compte_id): array
{
    return lignes("SELECT r.*, p.nom AS parcours_nom, p.formateur FROM rendezvous r JOIN parcours p ON p.id = r.parcours_id WHERE r.compte_id = ? AND (r.statut = 'a_placer' OR (r.statut = 'paye' AND r.debut + r.duree * 60 > CAST(? AS INTEGER)) OR (r.statut = 'garde' AND r.expire_le > CAST(? AS INTEGER))) ORDER BY r.debut",
        [$compte_id, time(), time()]);
}

/** Garde un créneau pour un élève, le temps de payer. Renvoie son numéro, ou null s'il vient d'être pris. */
function rdv_garder(array $compte, int $parcours_id, array $o, int $debut, string $sujet): ?int
{
    bloc_debut();
    try {
        // un seul créneau gardé à la fois : choisir une autre heure rend la précédente
        requete("UPDATE rendezvous SET statut = 'annule' WHERE compte_id = ? AND statut = 'garde'", [$compte['id']]);
        if (!creneau_libre($parcours_id, $debut, (int) $o['minutes'])) { bloc_fin(); return null; }
        requete("INSERT INTO rendezvous (parcours_id, compte_id, email, offre, debut, duree, sujet, statut, expire_le, accord_le, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, 'garde', ?, ?, ?)",
            [$parcours_id, $compte['id'], normaliser_email((string) $compte['email']), $o['cle'], $debut, $o['minutes'], $sujet !== '' ? $sujet : null, time() + (int) reglage('appel_garde_minutes', 30) * 60, time(), time()]);
        $id = (int) base()->lastInsertId();
        bloc_fin();
        return $id;
    } catch (Throwable $e) {
        bloc_annuler();
        throw $e;
    }
}

/** Un rendez-vous déjà payé reçoit un (autre) créneau. Faux si le créneau vient d'être pris. */
function rdv_placer(array $r, int $debut): bool
{
    bloc_debut();
    try {
        $ok = creneau_libre((int) $r['parcours_id'], $debut, (int) $r['duree'], (int) $r['id']);
        if ($ok) requete("UPDATE rendezvous SET debut = ?, statut = 'paye' WHERE id = ? AND statut IN ('a_placer', 'paye')", [$debut, $r['id']]);
        bloc_fin();
    } catch (Throwable $e) {
        bloc_annuler();
        throw $e;
    }
    if ($ok) rdv_confirmer(rdv_par_id((int) $r['id']), true);
    return $ok;
}

/** Un paiement d'appel est arrivé (webhook de Whop). Rejoué, il ne change rien. */
function rdv_paiement(array $o, string $pid, string $email, float $montant, int $quand): void
{
    if (valeur('SELECT 1 FROM rendezvous WHERE paiement_id = ?', [$pid])) return;
    bloc_debut();
    try {
        // le dernier créneau choisi avec cette adresse, même si les 30 minutes sont passées
        $r = ligne("SELECT * FROM rendezvous WHERE email = ? AND offre = ? AND paiement_id IS NULL AND statut IN ('garde', 'annule') AND cree_le > CAST(? AS INTEGER) ORDER BY (statut = 'garde') DESC, id DESC LIMIT 1", [$email, $o['cle'], $quand - 86400]);
        if ($r !== null) {
            $libre = true;
            foreach (occupe((int) $r['parcours_id'], (int) $r['debut'], (int) $r['debut'] + (int) $r['duree'] * 60, (int) $r['id']) as [$a, $b]) if ((int) $r['debut'] < $b && (int) $r['debut'] + (int) $r['duree'] * 60 > $a) $libre = false;
            requete('UPDATE rendezvous SET statut = ?, debut = ?, paiement_id = ?, montant = ?, paye_le = ?, expire_le = NULL WHERE id = ?',
                [$libre ? 'paye' : 'a_placer', $libre ? $r['debut'] : null, $pid, $montant, $quand, $r['id']]);
        } else {
            // payé sans passer par le calendrier (un lien partagé) : on le garde, l'élève ou l'équipe le place
            $c = compte_par_email($email);
            $p = $c !== null ? (int) (cohortes_visibles($c)[0]['parcours_id'] ?? 0) : 0;
            requete("INSERT INTO rendezvous (parcours_id, compte_id, email, offre, debut, duree, statut, paiement_id, montant, paye_le, cree_le) VALUES (?, ?, ?, ?, NULL, ?, 'a_placer', ?, ?, ?, ?)",
                [$p ?: (int) valeur('SELECT id FROM parcours ORDER BY ordre, id LIMIT 1'), $c['id'] ?? null, $email, $o['cle'], $o['minutes'], $pid, $montant, $quand, time()]);
        }
        bloc_fin();
    } catch (Throwable $e) {
        bloc_annuler();
        throw $e;
    }
    $r = rdv_par_id((int) valeur('SELECT id FROM rendezvous WHERE paiement_id = ?', [$pid]));
    if ($r['statut'] === 'paye') rdv_confirmer($r, false);
    else courriel_rdv_a_placer($r);
}

/** Un appel remboursé en entier : le créneau redevient libre. Vrai si ce paiement était celui d'un appel. */
function rdv_remboursement(string $pid, float $rendu): bool
{
    $r = ligne('SELECT * FROM rendezvous WHERE paiement_id = ?', [$pid]);
    if ($r === null) return false;
    if ($rendu + 0.01 < (float) $r['montant'] || $r['statut'] === 'rembourse') return true;
    requete("UPDATE rendezvous SET statut = 'rembourse' WHERE id = ?", [$r['id']]);
    courriel_equipe('Un appel remboursé', [$r['email'] . ' : ' . euros($rendu) . ' rendus.' . ($r['debut'] !== null ? ' Le créneau du ' . date_fr((int) $r['debut'], true) . ' est de nouveau libre.' : '')], 'Voir les appels', url_site('/formateur/appels?p=' . (int) $r['parcours_id']));
    return true;
}

/** L'équipe rend le créneau d'un appel payé : l'élève en choisit un autre, sans repayer. */
function rdv_replacer(array $r): void
{
    if ($r['statut'] !== 'paye') return;
    requete("UPDATE rendezvous SET statut = 'a_placer', debut = NULL WHERE id = ?", [$r['id']]);
    courriel_rdv_a_placer(rdv_par_id((int) $r['id']), (int) $r['debut']);
}

function rdv_confirmer(array $r, bool $change): void
{
    courriel_rdv($r, $change);
    $c = $r['compte_id'] !== null ? compte_par_id((int) $r['compte_id']) : null;
    courriel_equipe(($change ? 'Appel déplacé : ' : 'Appel réservé : ') . date_fr((int) $r['debut'], true), array_values(array_filter([
        ($c['prenom'] ?? $r['email']) . ' (' . $r['email'] . (!empty($c['discord']) ? ', Discord : ' . $c['discord'] : '') . ') a un appel de ' . (int) $r['duree'] . ' minutes avec ' . $r['formateur'] . ', le ' . date_fr((int) $r['debut'], true) . ' (heure de Paris).',
        $r['sujet'] !== null ? 'Ce qu\'il veut travailler : ' . $r['sujet'] : null,
    ])), 'Voir les appels', url_site('/formateur/appels?p=' . (int) $r['parcours_id']));
}

/** Le rendez-vous au format agenda (.ics). */
function rdv_ics(array $r): string
{
    $t = static fn(int $x): string => gmdate('Ymd\THis\Z', $x);
    $e = static fn(string $s): string => str_replace(["\\", ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $s);
    return implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Noweiz Academy//FR', 'BEGIN:VEVENT', 'UID:appel-' . (int) $r['id'] . '@academy.noweiz.com',
        'DTSTAMP:' . $t(time()), 'DTSTART:' . $t((int) $r['debut']), 'DTEND:' . $t((int) $r['debut'] + (int) $r['duree'] * 60),
        'SUMMARY:' . $e('Appel avec ' . $r['formateur']), 'LOCATION:Discord', 'DESCRIPTION:' . $e(reglage('nom') . ', sur Discord : ' . reglage('discord')),
        'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $e('Appel avec ' . $r['formateur']), 'TRIGGER:-PT1H', 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR', '']);
}

/* ---------- les e-mails ---------- */

function courriel_rdv(array $r, bool $change): bool
{
    [$t, $h] = gabarit_courriel(
        $change ? 'Ton nouvel horaire est noté' : 'Ton appel est réservé',
        ['Rendez-vous le ' . date_fr((int) $r['debut'], true) . ' (heure de Paris) avec ' . $r['formateur'] . ', pour ' . (int) $r['duree'] . ' minutes, sur Discord.',
         'Prépare tes questions et tes captures, et connecte-toi au Discord quelques minutes avant.',
         'En réservant, tu as demandé que l\'appel ait lieu à cette date, même avant la fin de tes 14 jours, et tu as reconnu qu\'une fois l\'appel fait tu ne pourrais plus changer d\'avis.'],
        'Voir mon appel',
        url_site('/lives'),
        'Un empêchement ? Change d\'horaire depuis ton espace, au plus tard ' . (int) reglage('appel_delai_heures', 24) . ' heures avant.'
    );
    return envoyer_courriel((string) $r['email'], ($change ? 'Nouvel horaire : ' : 'Ton appel : ') . date_fr((int) $r['debut'], true), $t, $h);
}

function courriel_rdv_a_placer(array $r, ?int $avant = null): bool
{
    [$t, $h] = gabarit_courriel(
        'Choisis ton horaire',
        [$avant !== null
            ? $r['formateur'] . ' ne peut pas faire l\'appel du ' . date_fr($avant, true) . '. Choisis un autre horaire, tu n\'as rien à repayer.'
            : 'Ton paiement est bien arrivé, mais ton appel n\'a pas encore d\'horaire : celui que tu voulais vient d\'être pris, ou aucun n\'était choisi. Choisis-en un, tu n\'as rien à repayer.'],
        'Choisir mon horaire',
        url_site('/appel?r=' . (int) $r['id']),
        'Aucun horaire ne te va ? Réponds à cet e-mail, on trouvera une solution ou on te rembourse.'
    );
    if ($avant === null) courriel_equipe('Un appel payé, sans horaire', [$r['email'] . ' a payé un appel de ' . (int) $r['duree'] . ' minutes, mais son créneau n\'était plus libre (ou il n\'en avait pas choisi). On lui a envoyé le calendrier.'], 'Voir les appels', url_site('/formateur/appels?p=' . (int) $r['parcours_id']));
    return envoyer_courriel((string) $r['email'], 'Choisis l\'horaire de ton appel', $t, $h);
}
