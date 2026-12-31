<?php
declare(strict_types=1);

/* Réserver un appel seul avec un formateur : le calendrier, puis le paiement sur Whop (app/appels.php).
     /appel?p=1&o=1h           le mois ; &j=2027-01-12 : les heures de ce jour ; &m=2027-02 : un autre mois
     /appel?r=12               un créneau gardé (à payer), un appel payé à placer, ou un changement d'horaire */

$compte = exiger_connexion();
$delai = (int) reglage('appel_delai_heures', 24);

$r = null;
if (isset($_GET['r'])) {
    $r = is_string($_GET['r']) && ctype_digit($_GET['r']) ? rdv_par_id((int) $_GET['r']) : null;
    // le rendez-vous est à lui, ou à son adresse (payé avant d'avoir un compte)
    if ($r !== null && $r['compte_id'] === null && $r['email'] === normaliser_email((string) $compte['email'])) { requete('UPDATE rendezvous SET compte_id = ? WHERE id = ?', [$compte['id'], $r['id']]); $r = rdv_par_id((int) $r['id']); }
    if ($r === null || (int) $r['compte_id'] !== (int) $compte['id']) rediriger('/lives');
    if ($r['statut'] === 'garde' && (int) $r['expire_le'] <= time()) { annoncer('rdv-rendu'); rediriger('/appel?p=' . (int) $r['parcours_id'] . '&o=' . rawurlencode((string) $r['offre'])); }
    if (!in_array($r['statut'], ['garde', 'a_placer', 'paye'], true)) rediriger('/lives');
    if ($r['statut'] === 'paye' && (int) $r['debut'] <= time() + $delai * 3600) rediriger('/lives');       // trop tard pour changer
}
$o = appel_offre($r !== null ? (string) $r['offre'] : (is_string($_GET['o'] ?? null) ? $_GET['o'] : (string) array_key_first((array) reglage('appels'))));
$parcours = $r !== null ? ligne('SELECT * FROM parcours WHERE id = ?', [$r['parcours_id']]) : (is_string($_GET['p'] ?? null) && ctype_digit($_GET['p']) ? ligne('SELECT * FROM parcours WHERE id = ?', [(int) $_GET['p']]) : null);
if ($o === null || $parcours === null || ($r === null && !appel_vendable($o))) rediriger('/lives');
$placer = $r !== null && $r['statut'] !== 'garde';                 // déjà payé : on choisit seulement l'heure
$base = $placer ? '/appel?r=' . (int) $r['id'] : '/appel?p=' . (int) $parcours['id'] . '&o=' . rawurlencode($o['cle']);
$minutes = $r !== null ? (int) $r['duree'] : (int) $o['minutes'];

if (methode() === 'POST') {
    verifier_formulaire();
    if ($r !== null && $r['statut'] === 'garde') {                 // rendre le créneau
        requete("UPDATE rendezvous SET statut = 'annule' WHERE id = ? AND statut = 'garde'", [$r['id']]);
        annoncer('rdv-rendu');
        rediriger('/appel?p=' . (int) $parcours['id'] . '&o=' . rawurlencode($o['cle']));
    }
    $debut = (int) champ_recu('debut', 12);
    if ($placer) {
        if (!rdv_placer($r, $debut)) { annoncer('creneau-pris'); rediriger($base); }
        annoncer('rdv-place');
        rediriger('/lives');
    }
    if (champ_recu('accord', 1) !== '1') { annoncer('rdv-accord'); rediriger($base . '&j=' . date('Y-m-d', $debut)); }
    $id = rdv_garder($compte, (int) $parcours['id'], $o, $debut, texte_recu('sujet', 600, true));
    if ($id === null) { annoncer('creneau-pris'); rediriger($base); }
    rediriger('/appel?r=' . $id);
}

page_debut('Réserver un appel', ['zone' => 'app', 'courant' => 'lives']);
?>
    <p class="crumb"><a href="/lives">Appels</a> / Avec <?= e((string) $parcours['formateur']) ?></p>
<?php if ($r !== null && $r['statut'] === 'garde'): ?>
    <h1 class="h1-app">Paie pour confirmer</h1>
    <?= annonce_html() ?>
    <section class="box box-wide achat-box appel-recap" aria-labelledby="ap-r">
      <p class="eyebrow"><?= e((string) $o['nom']) ?> avec <?= e((string) $r['formateur']) ?></p>
      <h2 id="ap-r"><?= e(date_fr((int) $r['debut'], true)) ?></h2>
      <p class="box-text">Heure de Paris, sur Discord. On te garde ce créneau jusqu'à <?= e(heure_dite((int) $r['expire_le'])) ?>.</p>
      <p class="box-text">Garde l'adresse <?= e((string) $r['email']) ?> sur la page de paiement : c'est elle qui relie ton paiement à ce créneau.</p>
      <div class="row-act">
        <a class="btn btn-main m-0" href="<?= e(appel_lien_paiement($o, (string) $r['email'])) ?>">Payer <?= e(euros((float) $o['prix'])) ?></a>
        <form method="post" action="/appel?r=<?= (int) $r['id'] ?>" class="form-bouton"><?= champ_jeton() ?><button type="submit" class="btn btn-line m-0">Choisir une autre heure</button></form>
      </div>
    </section>
<?php
    page_fin(['zone' => 'app']);
    exit;
endif;

$libres = creneaux((int) $parcours['id'], $minutes, $placer ? (int) $r['id'] : null);
$jour = is_string($_GET['j'] ?? null) && isset($libres[$_GET['j']]) ? $_GET['j'] : null;
$mois = is_string($_GET['m'] ?? null) && preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $_GET['m']) ? $_GET['m'] : substr($jour ?? (string) (array_key_first($libres) ?? date('Y-m-d')), 0, 7);
$tous_mois = array_values(array_unique(array_map(static fn($d) => substr($d, 0, 7), array_keys($libres))));
$premier = new DateTimeImmutable($mois . '-01');
$avant = null; $apres = null;
foreach ($tous_mois as $x) { if ($x < $mois) $avant = $x; elseif ($x > $mois && $apres === null) $apres = $x; }
?>
    <h1 class="h1-app"><?= $placer ? ($r['statut'] === 'paye' ? 'Change ton horaire' : 'Choisis ton horaire') : e((string) $o['nom']) . ' avec ' . e((string) $parcours['formateur']) ?></h1>
    <?= annonce_html() ?>
    <p class="intro-app"><?= $placer
        ? ($r['statut'] === 'paye' ? 'Aujourd\'hui : ' . e(date_fr((int) $r['debut'], true)) . '. ' : '') . 'Tu n\'as rien à repayer. Les heures sont celles de Paris.'
        : e(euros((float) $o['prix'])) . ', sur Discord. Choisis un jour, puis une heure (heure de Paris).' ?></p>
<?php if ($libres === []): ?>
    <p class="msg msg-info mt-28" role="status">Aucun créneau libre dans les <?= (int) reglage('appel_horizon_jours', 30) ?> prochains jours. Écris-nous : <?= e((string) reglage('contact')) ?>.</p>
<?php else: ?>
    <div class="agenda">
      <section class="box agenda-mois" aria-labelledby="ag-m">
        <div class="agenda-tete">
          <h2 id="ag-m"><?= MOIS_FR[(int) $premier->format('n')] ?> <?= e($premier->format('Y')) ?></h2>
          <span class="agenda-fl">
<?php foreach ([[$avant, '‹', 'Mois précédent'], [$apres, '›', 'Mois suivant']] as [$x, $f, $dit]): ?>
<?php if ($x !== null): ?>            <a class="btn btn-line btn-sm btn-carre" href="<?= e($base . '&m=' . $x) ?>" aria-label="<?= $dit ?>"><?= $f ?></a>
<?php else: ?>            <span class="btn btn-line btn-sm btn-carre agenda-non" aria-hidden="true"><?= $f ?></span>
<?php endif; ?>
<?php endforeach; ?>
          </span>
        </div>
        <table class="agenda-grille">
          <thead><tr><?php foreach (JOURS_SEMAINE as $n): ?><th scope="col"><abbr title="<?= $n ?>"><?= mb_substr($n, 0, 3) ?></abbr></th><?php endforeach; ?></tr></thead>
          <tbody>
<?php
    $nb = (int) $premier->format('t'); $vide = (int) $premier->format('N') - 1;
    for ($c = 0; $c < $vide + $nb; $c += 7) {
        echo '            <tr>';
        for ($k = $c; $k < $c + 7; $k++) {
            $n = $k - $vide + 1;
            if ($n < 1 || $n > $nb) { echo '<td></td>'; continue; }
            $d = $mois . '-' . sprintf('%02d', $n);
            $q = count($libres[$d] ?? []);
            echo '<td>' . ($q > 0
                ? '<a href="' . e($base . '&j=' . $d) . '#heures"' . ($d === $jour ? ' aria-current="date"' : '') . ' aria-label="' . $n . ' ' . mb_strtolower(MOIS_FR[(int) $premier->format('n')]) . ', ' . $q . ' heure' . ($q > 1 ? 's' : '') . ' libre' . ($q > 1 ? 's' : '') . '">' . $n . '</a>'
                : '<span>' . $n . '</span>') . '</td>';
        }
        echo "</tr>\n";
    }
?>
          </tbody>
        </table>
        <p class="hint">Les jours en couleur ont encore de la place.</p>
      </section>
      <section class="box agenda-heures" id="heures" aria-labelledby="ag-h">
<?php if ($jour === null): ?>
        <h2 id="ag-h">Choisis un jour</h2>
        <p>Les heures libres s'affichent ici.</p>
<?php else: ?>
        <h2 id="ag-h"><?= e(JOURS_SEMAINE[(int) date('N', (int) strtotime($jour))] . ' ' . date_fr((int) strtotime($jour))) ?></h2>
        <form method="post" action="<?= e($base) ?>">
          <?= champ_jeton() ?>
          <fieldset class="heures"><legend class="cache">L'heure de ton appel</legend>
<?php foreach ($libres[$jour] as $n => $t): ?>
            <label class="heure"><input type="radio" name="debut" value="<?= (int) $t ?>" required><span><?= e(heure_dite((int) $t)) ?></span></label>
<?php endforeach; ?>
          </fieldset>
<?php if (!$placer): ?>
          <div class="field"><label for="ap-sujet">Ce que tu veux travailler <span class="opt-note">(facultatif)</span></label><textarea class="input" id="ap-sujet" name="sujet" rows="3" maxlength="600" placeholder="Par exemple : mes entrées après une absorption"></textarea></div>
          <label class="achat-accord"><input type="checkbox" name="accord" value="1" required> <span>Je demande que l'appel ait lieu à cette date, même avant la fin de mes 14&nbsp;jours, et je reconnais qu'une fois l'appel fait je ne pourrai plus changer d'avis. J'accepte les <a href="/conditions-de-vente" target="_blank" rel="noopener">conditions de vente</a>.</span></label>
<?php endif; ?>
          <button type="submit" class="btn btn-main"><?= $placer ? 'Valider cet horaire' : 'Réserver et payer ' . e(euros((float) $o['prix'])) ?></button>
        </form>
<?php endif; ?>
      </section>
    </div>
<?php endif; ?>
<?php
page_fin(['zone' => 'app']);
