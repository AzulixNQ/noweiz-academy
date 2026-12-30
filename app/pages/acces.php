<?php
declare(strict_types=1);

/* « Ouvrir mes vidéos » : l'élève le demande lui-même et renonce à ses 14 jours pour elles. On garde la date, et on lui en envoie la
   confirmation par e-mail (la loi demande les deux). */

$compte = exiger_connexion();
if (methode() !== 'POST') rediriger('/espace');
verifier_formulaire();
$a = achat_par_id((int) champ_recu('achat', 12));
if ($a === null || (int) $a['compte_id'] !== (int) $compte['id'] || $a['statut'] !== 'actif') rediriger('/espace');
if (champ_recu('accord', 1) !== '1') { annoncer('accord-manque'); rediriger('/espace'); }
if (requete('UPDATE achats SET accord_le = ? WHERE id = ? AND accord_le IS NULL', [time(), $a['id']])->rowCount() === 1) {
    courriel_achat_accord($compte, achat_par_id((int) $a['id']));
    annoncer('videos-ouvertes');
}
rediriger('/espace');
