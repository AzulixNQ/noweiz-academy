<?php
declare(strict_types=1);

/* Les certificats : ceux que l'élève ajoute au fil du temps (payouts, comptes validés), et celui de fin de parcours, quand tous
   les modules sont validés (une page à imprimer ou à enregistrer en PDF). */

$compte = exiger_connexion();
$cohorte = cohorte_active($compte);
if ($cohorte === null) rediriger('/espace');
$erreur = '';
$v = ['titre' => '', 'jour' => ''];
if (methode() === 'POST') {
    verifier_formulaire();
    $action = champ_recu('action', 20);
    if ($action === 'ajouter') {
        $v = ['titre' => champ_recu('titre', 80), 'jour' => champ_recu('jour', 10)];
        if ($v['titre'] === '') $erreur = 'Donne un nom à ton certificat (par exemple : « Payout Topstep »).';
        elseif (count(certificats_compte((int) $compte['id'])) >= 60) $erreur = '60 certificats au plus : efface-en un pour en ajouter un autre.';
        else {
            [$fichier, $erreur] = certificat_recu();
            if ($fichier !== null) {
                $jour = date_recue($v['jour']);
                requete('INSERT INTO certificats (compte_id, titre, fichier, obtenu_le, cree_le) VALUES (?, ?, ?, ?, ?)', [$compte['id'], $v['titre'], $fichier, $jour, time()]);
                annoncer('certificat-ajoute');
                rediriger('/certificat#tes-certificats');
            }
        }
    } elseif ($action === 'effacer') {
        $c = ligne('SELECT * FROM certificats WHERE id = ? AND compte_id = ?', [(int) champ_recu('certificat', 12), $compte['id']]);
        if ($c !== null) { certificat_effacer($c); annoncer('certificat-efface'); }
        rediriger('/certificat#tes-certificats');
    }
}
$miens = certificats_compte((int) $compte['id']);
$prog = progression($compte, $cohorte);
$nb = count($prog);
$valides = nombre_valides($prog);
$pret = $nb > 0 && $valides === $nb && empty($cohorte['apercu']);
$fin = 0;
if ($pret) $fin = (int) valeur('SELECT MAX(q.fait_le) FROM quiz q JOIN modules m ON m.id = q.module_id WHERE q.compte_id = ? AND m.parcours_id = ?', [$compte['id'], $cohorte['parcours_id']]);

page_debut('Certificats', ['zone' => 'app', 'courant' => 'certificat']);
?>
    <p class="crumb no-print"><?= e($cohorte['nom']) ?> · <?= e($cohorte['parcours_nom']) ?></p>
    <h1 class="h1-app no-print">Tes certificats</h1>
    <?= annonce_html() ?>
    <?= $erreur !== '' ? bloc_message('err', $erreur) : '' ?>
    <section class="no-print" id="tes-certificats" aria-label="Tes certificats">
      <p class="intro-app">Un payout, un compte validé&nbsp;? Garde tes certificats ici, au fur et à mesure. Seuls toi et tes formateurs les voyez.</p>
<?php if ($miens !== []): ?>
      <ul class="certs">
<?php foreach ($miens as $c): $pdf = str_ends_with((string) $c['fichier'], '.pdf'); $quand = $c['obtenu_le'] ?: $c['cree_le']; ?>
        <li class="cert-carte">
          <a class="cert-vue" href="/certificat/fichier?id=<?= (int) $c['id'] ?>"<?= $pdf ? '' : ' target="_blank" rel="noopener"' ?>><?php if ($pdf): ?><span class="cert-pdf">PDF</span><?php else: ?><img src="/certificat/fichier?id=<?= (int) $c['id'] ?>" alt="" loading="lazy" decoding="async"><?php endif; ?></a>
          <div class="cert-bas"><span><b><?= e((string) $c['titre']) ?></b><small><?= e(date_fr((int) $quand)) ?></small></span><?= bouton_action('effacer', 'Effacer', ['certificat' => $c['id']], 'btn btn-line btn-sm', 'Effacer le certificat ' . $c['titre']) ?></div>
        </li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
      <section class="box mt-16 mw-980" aria-labelledby="ct-t">
        <h2 id="ct-t">Ajouter un certificat</h2>
        <form method="post" action="/certificat" enctype="multipart/form-data">
          <?= champ_jeton() ?><input type="hidden" name="action" value="ajouter">
          <div class="champs-3">
            <div class="field"><label for="ct-titre">Son nom</label><input class="input" id="ct-titre" name="titre" maxlength="80" required placeholder="Payout Topstep" value="<?= e($v['titre']) ?>"></div>
            <div class="field"><label for="ct-jour">Obtenu le <span class="opt-note">(facultatif)</span></label><input class="input" type="date" id="ct-jour" name="jour" value="<?= e($v['jour']) ?>"></div>
            <div class="field"><label for="ct-fichier">Le fichier</label><input class="input" type="file" id="ct-fichier" name="fichier" required accept="image/png,image/jpeg,image/webp,application/pdf"></div>
          </div>
          <p class="hint">Une image (PNG, JPEG, WebP) ou un PDF, 8 Mo au plus. Cache ton adresse et tes numéros de compte avant de l'envoyer.</p>
          <button type="submit" class="btn btn-main">Ajouter</button>
        </form>
      </section>
    </section>
    <h2 class="titre-section no-print">Ton certificat de fin de parcours</h2>
<?php if (!$pret): ?>
    <p class="intro-app"><?= !empty($cohorte['apercu'])
        ? 'Aperçu : le certificat se débloque pour un élève quand il a validé tous les modules.'
        : 'Il se débloque quand les ' . $nb . ' modules sont validés. Tu en as validé ' . $valides . '.' ?></p>
    <div class="lecon-act"><a class="btn btn-main" href="/parcours">Voir mon parcours</a></div>
<?php else: ?>
    <div class="lecon-act no-print"><a class="btn btn-main" href="#" data-imprimer>Imprimer ou enregistrer en PDF</a></div>
    <article class="cert" aria-label="Certificat">
      <p><?= e((string) reglage('nom')) ?> certifie que</p>
      <p class="cert-nom"><?= e($compte['prenom']) ?></p>
      <p>a suivi et validé les <?= $nb ?> modules du parcours <b><?= e($cohorte['parcours_nom']) ?></b> avec <?= e($cohorte['formateur']) ?>, <?= e($cohorte['nom']) ?>.</p>
      <div class="cert-pied"><span>Validé le <?= e(date_fr($fin ?: time())) ?></span><span>Formation, pas un diplôme d'État</span></div>
    </article>
<?php endif; ?>
<?php
page_fin(['zone' => 'app']);
