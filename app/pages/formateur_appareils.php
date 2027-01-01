<?php
declare(strict_types=1);

/* Les appareils des élèves, côté équipe : débloquer un nouvel appareil, ou libérer le compte d'un élève (app/appareils.php). */

$compte = exiger_formateur();

if (methode() === 'POST') {
    verifier_formulaire();
    $action = champ_recu('action', 20);
    if ($action === 'liberer') {
        $id = (int) champ_recu('compte', 12);
        if (suit_eleve($compte, $id)) { appareil_liberer($id); annoncer('appareil-libere'); }
    } else {
        $a = ligne("SELECT * FROM appareils WHERE id = ? AND statut = 'attente'", [(int) champ_recu('appareil', 12)]);
        if ($a !== null && suit_eleve($compte, (int) $a['compte_id'])) {
            if ($action === 'debloquer') { appareil_debloquer($a); annoncer('appareil-debloque'); }
            elseif ($action === 'refuser') { requete('DELETE FROM appareils WHERE id = ?', [$a['id']]); annoncer('appareil-refuse'); }
        }
    }
    rediriger('/formateur/appareils');
}

$attente = appareils_attente($compte);
$eleves = appareils_utilises($compte);
$fois = static fn(int $n): string => $n <= 1 ? 'son premier appareil' : 'déjà ' . $n . ' appareils depuis le début';

page_debut('Appareils', ['zone' => 'app', 'courant' => 'appareils']);
?>
    <p class="crumb"><a href="/formateur">Espace formateur</a> / Appareils</p>
    <h1 class="h1-app">Les appareils des élèves</h1>
    <?= annonce_html() ?>
    <p class="intro-app">Un élève n'a qu'un appareil : le premier où il se connecte. S'il en change, il attend ici que tu le débloques. Changer de navigateur ou effacer ses cookies compte aussi.</p>

    <h2 class="titre-section">À débloquer</h2>
<?php if ($attente === []): ?>
    <p class="note-faint mt-16">Personne n'attend.</p>
<?php else: ?>
    <ol class="lives appareils">
<?php foreach ($attente as $a): ?>
      <li class="mod">
        <div class="mid"><h3><?= e((string) $a['prenom']) ?> <small class="sous-inline"><?= e(masquer_email((string) $a['email'])) ?></small></h3>
          <small>Nouvel appareil : <b class="fort"><?= e((string) $a['nom']) ?></b>, demandé le <?= e(date_fr((int) $a['cree_le'], true)) ?></small>
<?php if ($a['actuel'] !== null): ?>
          <small>Aujourd'hui : <?= e((string) $a['actuel']) ?>, utilisé la dernière fois le <?= e(date_fr((int) $a['actuel_vu'])) ?> (<?= e($fois((int) $a['deja'])) ?>)</small>
<?php endif; ?>
        </div>
        <div class="end-side"><?= bouton_action('debloquer', 'Débloquer', ['appareil' => $a['id']], 'btn btn-main btn-sm', 'Débloquer le nouvel appareil de ' . $a['prenom']) ?><?= bouton_action('refuser', 'Refuser', ['appareil' => $a['id']], 'btn btn-line btn-sm', 'Refuser la demande de ' . $a['prenom']) ?></div>
      </li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>

    <h2 class="titre-section">Tous les élèves</h2>
<?php if ($eleves === []): ?>
    <p class="note-faint mt-16">Aucun élève pour l'instant.</p>
<?php else: ?>
    <section class="box mt-16 mw-980" aria-label="L'appareil de chaque élève">
      <p>« Libérer » ferme l'appareil actuel : le prochain où l'élève se connecte devient le sien. Pratique s'il a perdu ou changé son ordinateur.</p>
      <ul class="list liste-gestion">
<?php foreach ($eleves as $c): ?>
        <li><span class="grow"><?= e((string) $c['prenom']) ?> <small class="sous-inline"><?= e(masquer_email((string) $c['email'])) ?></small><small class="sous"><?= $c['nom'] !== null ? e((string) $c['nom']) . ', depuis le ' . e(date_fr((int) $c['debut_le'])) . ((int) $c['deja'] > 1 ? ' (' . e($fois((int) $c['deja'])) . ')' : '') : 'Pas encore d\'appareil' ?></small></span><?= $c['nom'] !== null ? bouton_action('liberer', 'Libérer', ['compte' => $c['id']], 'btn btn-line btn-xs', 'Libérer l\'appareil de ' . $c['prenom']) : '' ?></li>
<?php endforeach; ?>
      </ul>
    </section>
<?php endif; ?>
<?php
page_fin(['zone' => 'app']);
