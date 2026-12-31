<?php
declare(strict_types=1);

/* Le téléchargement d'un fichier du parcours (app/ressources.php). */

$compte = exiger_connexion();
$id = (string) ($_GET['id'] ?? '');
$r = ctype_digit($id) ? acces_ressource($compte, (int) $id) : null;
$f = $r !== null ? fichier_ressource($r) : null;
if ($f === null) {
    http_response_code(404);
    page_message('Fichier fermé', "Ce fichier n'est pas ouvert pour toi.", "Il s'ouvre avec tes vidéos, ou il n'existe plus.", '/parcours', 'Revenir à mon parcours');
    exit;
}
servir_ressource($r, $f);
