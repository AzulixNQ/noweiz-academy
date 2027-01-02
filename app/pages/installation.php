<?php
declare(strict_types=1);

/* « Pour commencer » (demande de Nojah, 2/01/2027) : les vidéos d'installation (le compte Rithmic, MotiveWave) et les fichiers à
   télécharger, sur une seule page. Les vidéos restent des leçons rangées dans un module : c'est lui qui décide quand elles s'ouvrent. */

$compte = exiger_connexion();
$cohorte = cohorte_active($compte);
$demande = is_string($_GET['l'] ?? null) && ctype_digit($_GET['l']) ? (int) $_GET['l'] : 0;
if ($demande > 0 && ($a = acces_lecon($compte, $demande)) !== null) $cohorte = $a['cohorte'];       // un lien vers une vidéo de l'autre parcours
if ($cohorte === null) rediriger('/espace');
$videos = installation_parcours((int) $cohorte['parcours_id']);
if ($videos === []) rediriger('/parcours');
if (acces_lecon($compte, (int) $videos[0]['id']) === null) {
    http_response_code(404);
    page_message('Pas encore ouvert', "Ces vidéos ne sont pas encore ouvertes pour toi.", "Elles s'ouvrent en même temps que ton premier module.", '/parcours', 'Revenir à mon parcours');
    exit;
}
$apercu = !empty($cohorte['apercu']);
$prog = progression($compte, $cohorte);
[, $vues] = vues_compte((int) $compte['id'], (int) $cohorte['parcours_id']);

$a_accepter = !conditions_a_jour($compte);
if (methode() === 'POST') {
    verifier_formulaire();
    if ($a_accepter) {
        if (champ_recu('conditions', 1) === '1') { conditions_accepter((int) $compte['id']); annoncer('conditions-acceptees'); }
        else annoncer('conditions-manque');
        rediriger('/installation' . ($demande > 0 ? '?l=' . $demande : ''));
    }
    $lid = (int) champ_recu('lecon', 12);
    foreach ($videos as $i => $l) {
        if ((int) $l['id'] !== $lid) continue;
        if (!$apercu) marquer_vue((int) $compte['id'], $lid);
        rediriger(isset($videos[$i + 1]) ? '/installation?l=' . (int) $videos[$i + 1]['id'] : '/parcours');
    }
    rediriger('/installation');
}

// La vidéo affichée : celle demandée, sinon la première pas encore vue.
$n = null;
foreach ($videos as $i => $l) if ((int) $l['id'] === $demande) $n = $i;
if ($n === null) foreach ($videos as $i => $l) if (!isset($vues[(int) $l['id']])) { $n = $i; break; }
$n ??= 0;
$l = $videos[$n];
$fichiers = ressources_ouvertes($prog, $cohorte) ? ressources_parcours((int) $cohorte['parcours_id']) : [];
$premier = $prog[0] ?? null;

page_debut('Pour commencer', ['zone' => 'app', 'courant' => 'parcours']);
?>
    <p class="crumb"><a href="/parcours">Mon parcours</a> / Pour commencer</p>
    <h1 class="h1-app">Installe ton poste</h1>
    <?= annonce_html() ?>
<?php if ($a_accepter): ?>
    <?= conditions_boite('/installation' . ($demande > 0 ? '?l=' . $demande : ''), 'Ouvrir les vidéos') ?>
<?php else: ?>
    <div class="lesson">
      <div class="lesson-main">
<?php if (fichier_video($l['video']) !== null): ?>
        <?= lecteur_html($compte, 'l', (int) $l['id'], 'Vidéo : ' . $l['titre']) ?>
<?php else: ?>
        <div class="player player-vide"><p>Cette vidéo n'est pas encore en ligne.</p></div>
<?php endif; ?>
<?php $diapos = diapos_lecon((int) $l['id']); if ($diapos): ?>
        <?= diapo_html($compte, (int) $l['id'], $diapos) ?>
<?php endif; ?>
        <div>
          <h2><?= $n + 1 ?>. <?= e($l['titre']) ?></h2>
<?php if (!empty($l['duree'])): ?>
          <p class="hint mt-4"><?= e(duree_video((int) $l['duree'])) ?></p>
<?php endif; ?>
<?php if (!empty($l['texte'])): ?>
          <p class="lecon-texte"><?= e($l['texte']) ?></p>
<?php endif; ?>
          <div class="lecon-act">
<?php if ($n > 0): ?>
            <a class="btn btn-line" href="/installation?l=<?= (int) $videos[$n - 1]['id'] ?>">Vidéo précédente</a>
<?php endif; ?>
            <form method="post" action="/installation">
              <?= champ_jeton() ?>
              <input type="hidden" name="lecon" value="<?= (int) $l['id'] ?>">
              <button type="submit" class="btn btn-main"><?= isset($videos[$n + 1]) ? 'Vidéo suivante' : 'C\'est fait, aller aux modules' ?></button>
            </form>
          </div>
        </div>
      </div>
      <aside class="lesson-side" aria-label="Pour commencer">
        <div class="mini">
          <p class="eyebrow">Pour commencer</p>
          <ol class="list">
<?php foreach ($videos as $i => $x): $vue = isset($vues[(int) $x['id']]); ?>
            <li<?= $i === $n ? ' class="cur"' : '' ?>><i class="ring<?= $vue ? ' full' : '' ?>"></i><span class="grow"><a href="/installation?l=<?= (int) $x['id'] ?>"<?= $i === $n ? ' aria-current="page"' : '' ?>><?= e($x['titre']) ?></a></span><small><?= $vue ? 'Vue' : ($x['duree'] ? e(duree_video((int) $x['duree'])) : '') ?></small></li>
<?php endforeach; ?>
          </ol>
        </div>
<?php foreach ($fichiers as $f): ?>
        <div class="mini">
          <p class="eyebrow">À télécharger</p>
          <b><?= e((string) $f['titre']) ?></b>
          <p><?= e(($f['note'] !== null ? $f['note'] . ' · ' : '') . taille_lisible((int) $f['taille'])) ?></p>
          <a class="btn btn-main btn-sm" href="/fichier?id=<?= (int) $f['id'] ?>" download aria-label="Télécharger <?= e((string) $f['titre']) ?>">Télécharger</a>
        </div>
<?php endforeach; ?>
<?php if ($premier !== null): ?>
        <div class="mini mini-dash">
          <p class="eyebrow">Ensuite</p>
          <b>Module <?= (int) $premier['numero'] ?> · <?= e($premier['titre']) ?></b>
          <p><?= $premier['ouvert'] ? '<a href="/module?id=' . (int) $premier['id'] . '">Ouvrir le module</a>' : e(texte_verrou($premier, $prog)) . '.' ?></p>
        </div>
<?php endif; ?>
      </aside>
    </div>
<?php endif; ?>
<?php
page_fin(['zone' => 'app']);
