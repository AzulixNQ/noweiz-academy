<?php
declare(strict_types=1);

/* Le certificat ajouté par un élève : lui seul et l'équipe du site peuvent l'ouvrir. */

$compte = exiger_connexion();
$id = (string) ($_GET['id'] ?? '');
$c = ctype_digit($id) ? ligne('SELECT * FROM certificats WHERE id = ?', [(int) $id]) : null;
$droit = $c !== null && ((int) $c['compte_id'] === (int) $compte['id'] || in_array($compte['role'], ['admin', 'formateur'], true));
$f = $droit ? fichier_certificat($c) : null;
if ($f === null) {
    http_response_code(404);
    page_message('Certificat introuvable', "Ce certificat n'existe pas.", 'Il a peut-être été effacé.', '/certificat', 'Revenir à mes certificats');
    exit;
}
$ext = pathinfo($f, PATHINFO_EXTENSION);
header_remove('X-Powered-By');
header('Content-Type: ' . ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp', 'pdf' => 'application/pdf'][$ext]);
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($ext === 'pdf' ? 'attachment' : 'inline') . '; filename="certificat-' . (int) $c['id'] . '.' . $ext . '"');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
header('Cross-Origin-Resource-Policy: same-origin');
header('Content-Length: ' . filesize($f));
if (methode() !== 'HEAD') readfile($f);
