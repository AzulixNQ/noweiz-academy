<?php
declare(strict_types=1);

/* La porte d'entrée des messages de Whop (webhook) : un paiement, un refus, un remboursement. Pas une page à visiter.
   On vérifie la signature sur le texte exact reçu, on note l'identifiant du message pour ne pas le traiter deux fois, puis on
   traite. En cas d'erreur on répond 500 : Whop renvoie le même message pendant 3 jours. */

$repondre = static function (int $code, string $texte): void {
    http_response_code($code);
    header_remove('X-Powered-By');
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo $texte;
};

if (methode() !== 'POST') { header('Allow: POST'); $repondre(405, 'Cette adresse sert aux messages de Whop.'); return; }

$corps = (string) file_get_contents('php://input', false, null, 0, 1048576);
$id = (string) ($_SERVER['HTTP_WEBHOOK_ID'] ?? '');
$secret = whop_code('secret');
if ($secret === '') { $repondre(503, 'Pas encore branché.'); return; }
if (!whop_signe($secret, $id, (string) ($_SERVER['HTTP_WEBHOOK_TIMESTAMP'] ?? ''), (string) ($_SERVER['HTTP_WEBHOOK_SIGNATURE'] ?? ''), $corps)) {
    $repondre(401, 'Signature refusée.');
    return;
}
$message = json_decode($corps, true);
if (!is_array($message) || strlen($id) > 180) { $repondre(400, 'Message illisible.'); return; }

$deja = ligne('SELECT traite_le FROM messages_whop WHERE id = ?', [$id]);
if ($deja !== null && $deja['traite_le'] !== null) { $repondre(200, 'Déjà traité.'); return; }
if ($deja === null) {
    try {
        requete('INSERT INTO messages_whop (id, genre, recu_le, traite_le) VALUES (?, ?, ?, NULL)', [$id, mb_substr((string) ($message['type'] ?? ''), 0, 60), time()]);
    } catch (PDOException $e) { /* le même message vient d'arriver en double : le traitement supporte d'être rejoué */ }
}
try {
    whop_traiter($message);
    requete('UPDATE messages_whop SET traite_le = ? WHERE id = ?', [time(), $id]);
} catch (Throwable $e) {
    error_log('Message Whop ' . ($message['type'] ?? '?') . ' : ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    $repondre(500, 'À renvoyer.');
    return;
}
$repondre(200, 'Reçu.');
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
try { discord_rattraper(); } catch (Throwable $e) { error_log('Discord : ' . $e->getMessage()); }       // les rôles suivent les paiements
