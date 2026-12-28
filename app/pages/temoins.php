<?php
declare(strict_types=1);

/* Le choix du bandeau des cookies (sans JavaScript ; avec, assets/temoins.js le fait dans la page). Gardé 6 mois. */

if (methode() !== 'POST') rediriger('/confidentialite#temoins');
verifier_formulaire();
$choix = champ_recu('choix', 3) === 'oui' ? 'oui' : 'non';
setcookie('na_temoins', $choix, ['expires' => time() + 180 * 86400, 'path' => '/', 'secure' => site_securise(), 'httponly' => false, 'samesite' => 'Lax']);
$retour = champ_recu('retour', 60);
rediriger(preg_match('#^/[a-z0-9/-]*$#', $retour) && !str_starts_with($retour, '//') ? $retour : '/');
