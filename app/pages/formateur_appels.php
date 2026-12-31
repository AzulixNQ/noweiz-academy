<?php
declare(strict_types=1);

/* Les appels payants, côté équipe : ses disponibilités (chaque semaine), ses jours fermés, les appels réservés. */

$compte = exiger_formateur();
$geres = parcours_geres($compte);
$pid = is_string($_GET['p'] ?? null) && ctype_digit($_GET['p']) ? (int) $_GET['p'] : (int) ($geres[0]['id'] ?? 0);
if (!peut_gerer($compte, $pid)) refuser_parcours();
$parcours = ligne('SELECT * FROM parcours WHERE id = ?', [$pid]);
$retour = '/formateur/appels?p=' . $pid;
$err = [];

if (methode() === 'POST') {
    verifier_formulaire();
    $action = champ_recu('action', 20);
    if ($action === 'dispo') {
        $jours = array_values(array_filter(array_map('intval', is_array($_POST['jours'] ?? null) ? $_POST['jours'] : []), static fn($j) => isset(JOURS_SEMAINE[$j])));
        $de = heure_minutes(champ_recu('de', 5));
        $a = heure_minutes(champ_recu('a', 5));
        if ($a === 0) $a = 1440;                      // « jusqu'à 00:00 » : jusqu'à minuit
        if ($jours === []) $err['dispo'] = 'Coche au moins un jour.';
        elseif ($de === null || $a === null) $err['dispo'] = 'Donne une heure de début et une heure de fin.';
        elseif ($a - $de < 60) $err['dispo'] = 'Il faut au moins une heure entre le début et la fin.';
        else {
            foreach (array_unique($jours) as $j) {
                // deux plages qui se touchent n'en font qu'une : pas de créneau en double
                foreach (lignes('SELECT * FROM dispos WHERE parcours_id = ? AND jour = ?', [$pid, $j]) as $d) {
                    if ((int) $d['de'] <= $a && (int) $d['a'] >= $de) { $de2 = min($de, (int) $d['de']); $a2 = max($a, (int) $d['a']); requete('DELETE FROM dispos WHERE id = ?', [$d['id']]); [$de_j, $a_j] = [$de2, $a2]; }
                }
                requete('INSERT INTO dispos (parcours_id, jour, de, a) VALUES (?, ?, ?, ?)', [$pid, $j, $de_j ?? $de, $a_j ?? $a]);
                unset($de_j, $a_j);
            }
            annoncer('dispo-ajoutee');
            rediriger($retour);
        }
    } elseif ($action === 'dispo-effacer') {
        requete('DELETE FROM dispos WHERE id = ? AND parcours_id = ?', [(int) champ_recu('dispo', 12), $pid]);
        annoncer('dispo-effacee');
        rediriger($retour);
    } elseif ($action === 'fermer') {
        $t = date_recue(champ_recu('jour', 10));
        if ($t === null || $t < strtotime('today')) $err['fermer'] = 'Donne une date à venir.';
        else {
            $j = date('Y-m-d', $t);
            if (!valeur('SELECT 1 FROM dispos_fermees WHERE parcours_id = ? AND jour = ?', [$pid, $j])) requete('INSERT INTO dispos_fermees (parcours_id, jour) VALUES (?, ?)', [$pid, $j]);
            annoncer('jour-ferme');
            rediriger($retour);
        }
    } elseif ($action === 'rouvrir') {
        requete('DELETE FROM dispos_fermees WHERE parcours_id = ? AND jour = ?', [$pid, champ_recu('jour', 10)]);
        annoncer('jour-rouvert');
        rediriger($retour);
    } elseif ($action === 'replacer') {
        $r = rdv_par_id((int) champ_recu('rdv', 12));
        if ($r !== null && (int) $r['parcours_id'] === $pid) { rdv_replacer($r); annoncer('rdv-a-placer'); }
        rediriger($retour);
    } else rediriger($retour);
}

$dispos = dispos_parcours($pid);
$fermes = jours_fermes($pid);
$rdv = lignes("SELECT r.*, c.prenom, c.discord FROM rendezvous r LEFT JOIN comptes c ON c.id = r.compte_id WHERE r.parcours_id = ? AND r.statut IN ('paye', 'a_placer') AND (r.debut IS NULL OR r.debut + r.duree * 60 > CAST(? AS INTEGER)) ORDER BY (r.debut IS NULL) DESC, r.debut", [$pid, time()]);
$faits = (int) valeur("SELECT COUNT(*) FROM rendezvous WHERE parcours_id = ? AND statut = 'paye' AND debut + duree * 60 <= CAST(? AS INTEGER)", [$pid, time()]);
$sans_prix = array_filter((array) reglage('appels'), static fn($o) => ($o['plan'][1] ?? '') === '') !== [];
$libres = array_sum(array_map('count', creneaux($pid, 60)));

page_debut('Appels payants', ['zone' => 'app', 'courant' => 'formateur']);
?>
    <p class="crumb"><a href="/formateur?p=<?= $pid ?>">Espace formateur</a> / Appels payants</p>
    <h1 class="h1-app">Les appels avec <?= e((string) $parcours['formateur']) ?></h1>
    <?= annonce_html() ?>
    <?= onglets_parcours($geres, $pid, '/formateur/appels') ?>
<?php if ($sans_prix || !vente_ouverte()): ?>
    <p class="msg msg-info" role="status"><?= $sans_prix ? 'Le prix de l\'appel n\'est pas encore créé chez Whop.' : 'La vente n\'est pas encore ouverte.' ?> Tu peux déjà donner tes horaires : les élèves les verront dès que c'est ouvert.</p>
<?php endif; ?>
    <div class="formes">
      <section class="box" aria-labelledby="fa-r">
        <h2 id="fa-r"><?= $rdv === [] ? 'Aucun appel réservé' : count($rdv) . ' appel' . (count($rdv) > 1 ? 's' : '') . ' à venir' ?></h2>
<?php if ($rdv === []): ?>
        <p>Les appels payés s'affichent ici. Tu reçois aussi un e-mail à chaque réservation.<?= $faits > 0 ? ' Déjà faits : ' . $faits . '.' : '' ?></p>
<?php else: ?>
        <ul class="list liste-gestion rdv-liste">
<?php foreach ($rdv as $r): ?>
          <li>
            <span class="grow"><b><?= $r['debut'] !== null ? e(date_fr((int) $r['debut'], true)) : 'Horaire à choisir par l\'élève' ?></b>
              <small class="sous"><?= e((string) ($r['prenom'] ?? 'Sans compte')) ?>, <?= e((string) $r['email']) ?><?= !empty($r['discord']) ? ', Discord : ' . e((string) $r['discord']) : '' ?>, <?= (int) $r['duree'] ?> min</small>
<?php if ($r['sujet'] !== null): ?>              <small class="sous">« <?= e((string) $r['sujet']) ?> »</small>
<?php endif; ?></span>
<?php if ($r['debut'] !== null): ?>
            <a class="btn btn-line btn-xs" href="/appel/agenda?id=<?= (int) $r['id'] ?>">Agenda</a>
            <?= bouton_action('replacer', 'Je ne peux pas', ['rdv' => $r['id']], 'btn btn-line btn-xs', 'Demander un autre horaire à ' . ($r['prenom'] ?? $r['email'])) ?>
<?php endif; ?>
          </li>
<?php endforeach; ?>
        </ul>
        <p class="hint">« Je ne peux pas » rend le créneau et demande à l'élève d'en choisir un autre, sans repayer. Pour rembourser, passe par Whop : le créneau se libère tout seul.</p>
<?php endif; ?>
      </section>

      <section class="box" aria-labelledby="fa-d">
        <h2 id="fa-d">Tes horaires, chaque semaine</h2>
        <p><?= $dispos === [] ? 'Donne les heures où tu peux faire des appels : le calendrier des élèves se remplit tout seul.' : 'Dans les ' . (int) reglage('appel_horizon_jours', 30) . ' prochains jours : ' . $libres . ' heure' . ($libres > 1 ? 's' : '') . ' libre' . ($libres > 1 ? 's' : '') . '. Un élève réserve au plus tard ' . (int) reglage('appel_delai_heures', 24) . ' heures avant.' ?></p>
<?php if ($dispos !== []): ?>
        <ul class="list liste-gestion">
<?php foreach ($dispos as $d): ?>
          <li><span class="grow"><?= JOURS_SEMAINE[(int) $d['jour']] ?>, de <?= minutes_heure((int) $d['de']) ?> à <?= (int) $d['a'] === 1440 ? 'minuit' : minutes_heure((int) $d['a']) ?></span><?= bouton_action('dispo-effacer', 'Retirer', ['dispo' => $d['id']], 'btn btn-line btn-xs', 'Retirer ' . JOURS_SEMAINE[(int) $d['jour']] . ' de ' . minutes_heure((int) $d['de']) . ' à ' . minutes_heure((int) $d['a'])) ?></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
<?php if (isset($err['dispo'])): ?><?= bloc_message('err', $err['dispo']) ?><?php endif; ?>
        <form method="post" action="<?= $retour ?>">
          <?= champ_jeton() ?><input type="hidden" name="action" value="dispo">
          <fieldset class="jours"><legend>Les jours</legend>
<?php foreach (JOURS_SEMAINE as $j => $n): ?>
            <label class="heure"><input type="checkbox" name="jours[]" value="<?= $j ?>"><span><?= $n ?></span></label>
<?php endforeach; ?>
          </fieldset>
          <div class="champs-2">
            <div class="field"><label for="fa-de">De (heure de Paris)</label><input class="input" type="time" id="fa-de" name="de" value="18:00" step="1800" required></div>
            <div class="field"><label for="fa-a">À</label><input class="input" type="time" id="fa-a" name="a" value="21:00" step="1800" required></div>
          </div>
          <button type="submit" class="btn btn-main">Ajouter ces horaires</button>
        </form>
      </section>

      <section class="box" aria-labelledby="fa-f">
        <h2 id="fa-f">Un jour où tu n'es pas là</h2>
<?php if ($fermes !== []): ?>
        <ul class="list liste-gestion">
<?php foreach ($fermes as $j): ?>
          <li><span class="grow"><?= e(JOURS_SEMAINE[(int) date('N', (int) strtotime($j))] . ' ' . date_fr((int) strtotime($j))) ?></span><?= bouton_action('rouvrir', 'Rouvrir', ['jour' => $j], 'btn btn-line btn-xs', 'Rouvrir le ' . date_fr((int) strtotime($j))) ?></li>
<?php endforeach; ?>
        </ul>
<?php endif; ?>
<?php if (isset($err['fermer'])): ?><?= bloc_message('err', $err['fermer']) ?><?php endif; ?>
        <form method="post" action="<?= $retour ?>" class="copie">
          <?= champ_jeton() ?><input type="hidden" name="action" value="fermer">
          <label class="cache" for="fa-jour">Jour à fermer</label><input class="input" type="date" id="fa-jour" name="jour" min="<?= date('Y-m-d') ?>" required>
          <button type="submit" class="btn btn-line">Fermer ce jour</button>
        </form>
        <p class="hint">Les appels déjà réservés ce jour-là ne bougent pas : utilise « Je ne peux pas » si besoin.</p>
      </section>
    </div>
<?php
page_fin(['zone' => 'app']);
