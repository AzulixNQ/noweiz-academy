<?php
declare(strict_types=1);

/* « Débloquer ce parcours » (13/12/2026) : la page du parcours grisé en haut de la colonne (celui que l'élève n'a pas).
   Ce qu'il contient (les modules), avec qui, et comment l'ajouter : nous écrire sur le Discord. */

$compte = exiger_connexion();
$pid = isset($_GET['p']) && is_string($_GET['p']) && ctype_digit($_GET['p']) ? (int) $_GET['p'] : 0;
$p = $pid > 0 ? ligne('SELECT * FROM parcours WHERE id = ?', [$pid]) : null;
if ($p === null) rediriger('/parcours');
// déjà accessible (inscrit, ou formateur en aperçu) : on y va
foreach (cohortes_visibles($compte) as $c) {
    if ((int) $c['parcours_id'] === $pid) rediriger('/parcours?c=' . (int) $c['id']);
}
$modules = array_values(array_filter(modules_parcours($pid), static fn($m) => empty($m['essai'])));
$discord = (string) reglage('discord');
$nom = (string) $p['nom'];
$cadenas = '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="10" height="7" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></svg>';

page_debut('Débloquer le parcours ' . $nom, ['zone' => 'app', 'courant' => 'debloquer']);
?>
    <p class="crumb">Parcours <?= e($nom) ?> · avec <?= e((string) $p['formateur']) ?></p>
    <h1 class="h1-app">Débloquer le parcours <?= e($nom) ?></h1>
    <p class="intro-app">Ce parcours ne fait pas encore partie de ton accès. Écris-nous pour l'ajouter : il apparaîtra en haut de ta colonne, à côté de ton parcours actuel.</p>
    <div class="row-act mt-24">
      <a class="btn btn-main m-0" href="mailto:<?= e((string) reglage('contact')) ?>?subject=<?= rawurlencode('Débloquer le parcours ' . $nom) ?>">Nous écrire par e-mail</a>
      <a class="btn btn-line m-0" href="<?= e($discord) ?>" target="_blank" rel="noopener">Sur le Discord</a>
      <a class="btn btn-line m-0" href="/parcours">Revenir à mon parcours</a>
    </div>
<?php if ($modules === []): ?>
    <p class="msg msg-info mt-28" role="status"><?= e((string) $p['formateur']) ?> prépare les modules de ce parcours : ils s'afficheront ici.</p>
<?php else: ?>
    <h2 class="mt-28">Au programme</h2>
<?php foreach (par_blocs($modules) as $bloc): ?>
    <h3 class="bloc-titre"><span>Bloc <?= (int) $bloc['numero'] ?></span><?= e($bloc['nom']) ?></h3>
    <ol class="mods">
<?php foreach ($bloc['modules'] as $m):
    $details = (int) $m['nb_lecons'] . ' leçon' . ($m['nb_lecons'] > 1 ? 's' : '') . ((int) $m['nb_questions'] > 0 ? ' · 1 quiz' : '');
?>
      <li class="mod lock">
        <span class="no"><?= sprintf('%02d', (int) $m['numero']) ?></span>
        <div class="mid"><h4><?= e($m['titre']) ?></h4><small><?= e(trim((string) ($m['resume'] ?? '')) !== '' ? $m['resume'] : $details) ?></small></div>
        <div class="end-side"><?= $cadenas ?><span><?= e($details) ?></span></div>
      </li>
<?php endforeach; ?>
    </ol>
<?php endforeach; ?>
<?php endif; ?>
<?php
page_fin(['zone' => 'app']);
