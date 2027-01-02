<?php
declare(strict_types=1);

$compte = exiger_connexion();
$cohorte = cohorte_active($compte);
if ($cohorte === null) rediriger('/espace');
$prog = progression($compte, $cohorte);
$apercu = !empty($cohorte['apercu']);
$libre = videos_libres($cohorte);        // un mentorat acheté n'a pas de calendrier non plus : seuls les appels suivent la classe
// L'autre parcours, quand l'élève ne l'a pas : montré fermé, avec son cadenas. Ses modules ne s'ouvrent pas (acces_module).
$fermes = [];
$ouverts = array_map(static fn($c) => (int) $c['parcours_id'], cohortes_visibles($compte));
foreach (lignes('SELECT * FROM parcours ORDER BY ordre, id') as $p) if (!in_array((int) $p['id'], $ouverts, true)) $fermes[] = $p;
$cadenas = '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="10" height="7" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></svg>';

$fichiers = ressources_parcours((int) $cohorte['parcours_id']);      // 31/12 : le template MotiveWave de Nojah, en haut à droite
$ouvrir_fichiers = $fichiers !== [] && ressources_ouvertes($prog, $cohorte);

page_debut('Mon parcours', ['zone' => 'app', 'courant' => 'parcours']);
?>
    <div class="parcours-tete<?= $fichiers !== [] ? ' avec-fichiers' : '' ?>">
    <div class="parcours-tete-texte">
    <p class="crumb"><?= e($cohorte['nom']) ?><?= formule_video($cohorte) ? '' : ' · départ le ' . e(date_fr((int) $cohorte['debut'])) ?></p>
    <h1 class="h1-app">Mon parcours : <?= e(mb_strtoupper($cohorte['parcours_nom']) === $cohorte['parcours_nom'] ? $cohorte['parcours_nom'] : mb_strtolower($cohorte['parcours_nom'])) ?></h1>
    <?= annonce_html() ?>
    <p class="intro-app"><?= $apercu
        ? 'Aperçu : tous les modules sont ouverts pour toi.'
        : ($libre
            ? (achat_limite($cohorte['achat'] ?? null) === 'paiement' ? 'La première moitié des modules est à toi ; la suite s\'ouvre avec ton 2e paiement. ' : '') . 'Tu avances à ton rythme : le quiz d\'un module (' . quiz_seuil() . ' % de bonnes réponses) ouvre le suivant.'
            : 'Un module s\'ouvre chaque semaine pour ta classe, une fois le quiz du module précédent validé (' . quiz_seuil() . ' % de bonnes réponses).') ?></p>
    </div>
<?php if ($fichiers !== []): ?>
    <section class="fichiers" aria-labelledby="fi-t">
      <h2 id="fi-t">À télécharger</h2>
      <ul>
<?php foreach ($fichiers as $f): $peut = $ouvrir_fichiers && conditions_a_jour($compte); ?>
        <li>
          <span class="grow"><b><?= e((string) $f['titre']) ?></b><small><?= e(($f['note'] !== null ? $f['note'] . ' · ' : '') . taille_lisible((int) $f['taille'])) ?></small></span>
<?php if ($peut): ?>
          <a class="btn btn-main btn-sm" href="/fichier?id=<?= (int) $f['id'] ?>" download aria-label="Télécharger <?= e((string) $f['titre']) ?>">Télécharger</a>
<?php else: ?>
          <small class="fichier-ferme"><?= $cadenas ?><?= $ouvrir_fichiers ? 'S\'ouvre avec ton premier module' : 'S\'ouvre avec tes vidéos' ?></small>
<?php endif; ?>
        </li>
<?php endforeach; ?>
      </ul>
    </section>
<?php endif; ?>
    </div>
<?php if ($prog === []): ?>
    <p class="msg msg-info mt-28" role="status">Les modules de ce parcours ne sont pas encore en ligne.</p>
<?php else: ?>
    <?= installation_html($compte, $cohorte, $prog) ?>

<?php foreach (par_blocs($prog) as $bloc): ?>
    <h2 class="bloc-titre"><span>Bloc <?= (int) $bloc['numero'] ?></span><?= e($bloc['nom']) ?></h2>
    <ol class="mods">
<?php foreach ($bloc['modules'] as $m):
    $classe = $m['etat'] === 'verrouille' ? ' lock' : ((!$m['valide'] && $m['ouvert'] && !$apercu) ? ' now' : '');
    $details = (int) $m['nb_lecons'] . ' leçon' . ($m['nb_lecons'] > 1 ? 's' : '') . ((int) $m['nb_questions'] > 0 ? ' · 1 quiz' : '');
?>
      <li class="mod<?= $classe ?>">
        <span class="no"><?= sprintf('%02d', (int) $m['numero']) ?></span>
        <div class="mid"><h3><?= e($m['titre']) ?></h3><small><?= e($details) ?></small></div>
        <div class="end-side">
<?php if ($m['etat'] === 'verrouille'): ?>
          <?= $cadenas ?><span><?= e(texte_verrou($m, $prog)) ?></span>
<?php elseif ($m['valide']): ?>
          <span><?= $m['quiz'] !== null ? 'Quiz validé · ' . (int) $m['quiz']['note'] . '/' . (int) $m['quiz']['total'] : 'Validé' ?></span>
          <a class="btn btn-line btn-sm" href="/module?id=<?= (int) $m['id'] ?>">Revoir</a>
<?php else: ?>
          <span><?= $apercu ? 'Aperçu' : (int) $m['vues'] . ' leçon' . ($m['vues'] > 1 ? 's' : '') . ' sur ' . (int) $m['nb_lecons'] . ((int) $m['nb_questions'] > 0 ? ($m['quiz'] !== null ? ' · quiz à refaire' : ' · quiz à faire') : '') ?></span>
          <a class="btn <?= $apercu ? 'btn-line' : 'btn-main' ?> btn-sm" href="/module?id=<?= (int) $m['id'] ?>"><?= $apercu ? 'Ouvrir' : ($m['vues'] > 0 ? 'Continuer' : 'Commencer') ?></a>
<?php endif; ?>
        </div>
      </li>
<?php endforeach; ?>
    </ol>
<?php endforeach; ?>
<?php endif; ?>
<?php foreach ($fermes as $p): ?>
    <a class="parcours-ferme" href="/debloquer?p=<?= (int) $p['id'] ?>">
      <?= $cadenas ?>
      <span class="grow"><b>Parcours <?= e((string) $p['nom']) ?>, avec <?= e((string) $p['formateur']) ?></b><small>Il ne fait pas partie de ton accès.</small></span>
      <span class="btn btn-line btn-sm">Débloquer</span>
    </a>
<?php endforeach; ?>
<?php
page_fin(['zone' => 'app']);
