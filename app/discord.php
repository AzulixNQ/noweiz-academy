<?php
declare(strict_types=1);

/* Le lien avec Discord (demande de Nojah, 31/12/2026 : « quand il paye, ça demande leur log Discord, comme ça après paiement ils ont
   le rôle instant »). L'élève clique sur « Connecter mon Discord », Discord lui demande son accord, et le bot de l'Academy l'ajoute au
   serveur avec le bon rôle. Remboursé, suspendu, ou 2e paiement refusé depuis trop longtemps : le rôle se retire tout seul.

   Il faut une application Discord (gratuite), créée par Nojah sur discord.com/developers. Ses codes se collent sur /admin/discord,
   chiffrés comme ceux de Whop, jamais réaffichés. Sans elle, rien ne change : le lien d'invitation du serveur reste affiché. */

const DISCORD_ROLES = [
    'video-of' => 'Vidéos order flow',
    'video-ict' => 'Vidéos ICT',
    'mentorat-of' => 'Mentorat order flow',
    'mentorat-ict' => 'Mentorat ICT',
];

function discord_reglages(): array
{
    $v = valeur("SELECT valeur FROM reglages WHERE cle = 'discord'");
    $d = is_string($v) ? json_decode($v, true) : null;
    return is_array($d) ? $d : [];
}

function discord_garder(array $d): void
{
    $j = (string) json_encode($d);
    if (valeur("SELECT 1 FROM reglages WHERE cle = 'discord'")) requete("UPDATE reglages SET valeur = ? WHERE cle = 'discord'", [$j]);
    else requete("INSERT INTO reglages (cle, valeur) VALUES ('discord', ?)", [$j]);
}

/** Un numéro Discord (serveur, rôle, application, compte) : 17 à 20 chiffres. */
function discord_numero(string $n): bool
{
    return (bool) preg_match('/^\d{17,20}$/', $n);
}

function discord_pret(): bool
{
    static $v = null;
    if ($v !== null) return $v;
    $d = discord_reglages();
    return $v = !empty($d['client']) && !empty($d['serveur']) && !empty($d['secret']) && !empty($d['bot']);
}

function discord_api_base(): string
{
    return rtrim((string) (getenv('NA_DISCORD_API') ?: 'https://discord.com/api/v10'), '/');
}

/** Un appel à Discord : [code HTTP, réponse décodée]. Jamais d'exception pour un refus : c'est à l'appelant de décider. */
function discord_api(string $methode, string $chemin, array $entetes, ?string $corps = null): array
{
    $h = curl_init(discord_api_base() . $chemin);
    curl_setopt_array($h, [
        CURLOPT_CUSTOMREQUEST => $methode, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6,
        CURLOPT_HTTPHEADER => array_merge(['Accept: application/json', 'User-Agent: NoweizAcademy (https://academy.noweiz.com, 1.0)'], $entetes),
    ] + ($corps !== null ? [CURLOPT_POSTFIELDS => $corps] : []));
    $r = curl_exec($h);
    $code = (int) curl_getinfo($h, CURLINFO_RESPONSE_CODE);
    curl_close($h);
    $j = is_string($r) && $r !== '' ? json_decode($r, true) : null;
    return [$code, is_array($j) ? $j : []];
}

function discord_bot(string $methode, string $chemin, ?array $corps = null): array
{
    $bot = (string) smtp_dechiffrer((string) (discord_reglages()['bot'] ?? ''));
    $e = ['Authorization: Bot ' . $bot];
    if ($corps !== null) $e[] = 'Content-Type: application/json';
    elseif ($methode !== 'GET') $e[] = 'Content-Length: 0';
    return discord_api($methode, $chemin, $e, $corps !== null ? (string) json_encode($corps) : ($methode === 'PUT' ? '' : null));
}

/** L'adresse où Discord demande son accord à l'élève. $etat : un code lié à sa connexion, revérifié au retour. */
function discord_adresse(string $etat): string
{
    return 'https://discord.com/oauth2/authorize?' . http_build_query([
        'client_id' => (string) discord_reglages()['client'], 'response_type' => 'code', 'redirect_uri' => url_site('/discord'),
        'scope' => 'identify guilds.join', 'state' => $etat, 'prompt' => 'consent',
    ], '', '&', PHP_QUERY_RFC3986);
}

function discord_etat(array $compte): string
{
    return substr(hash_hmac('sha256', 'discord|' . $compte['id'] . '|' . $compte['session_id'], sel()), 0, 40);
}

/** Les rôles que ce compte doit avoir aujourd'hui, d'après ses classes : la liste des numéros, triée. */
function discord_roles_voulus(int $compte_id): array
{
    $regles = (array) (discord_reglages()['roles'] ?? []);
    $out = [];
    foreach (lignes('SELECT i.achat_id, c.formule, p.cle FROM inscriptions i JOIN cohortes c ON c.id = i.cohorte_id JOIN parcours p ON p.id = c.parcours_id WHERE i.compte_id = ? AND c.essai = 0', [$compte_id]) as $i) {
        $a = $i['achat_id'] !== null ? achat_par_id((int) $i['achat_id']) : null;
        if ($a !== null && ($a['statut'] !== 'actif' || appels_fermes(['achat' => $a]))) continue;
        $r = (string) ($regles[($i['formule'] === 'video' ? 'video-' : 'mentorat-') . $i['cle']] ?? '');
        if (discord_numero($r)) $out[$r] = true;
    }
    $out = array_map('strval', array_keys($out));
    sort($out, SORT_STRING);
    return $out;
}

/**
 * Met les rôles d'un compte à jour sur le serveur. $jeton : l'accord que l'élève vient de donner, qui permet de l'ajouter au serveur
 * s'il n'y est pas. Renvoie '' si tout va bien, sinon ce qui a manqué ('absent' : il n'est pas sur le serveur ; 'refus' : Discord dit non).
 */
function discord_accorder(array $compte, ?string $jeton = null): string
{
    $uid = (string) ($compte['discord_id'] ?? '');
    if (!discord_pret() || !discord_numero($uid)) return 'refus';
    $serveur = (string) discord_reglages()['serveur'];
    $veut = discord_roles_voulus((int) $compte['id']);
    $avait = array_values(array_filter(explode(',', (string) ($compte['discord_roles'] ?? ''))));
    $base = '/guilds/' . $serveur . '/members/' . $uid;
    if ($jeton !== null) {
        [$code] = discord_bot('PUT', $base, ['access_token' => $jeton] + ($veut !== [] ? ['roles' => $veut] : []));
        if ($code !== 201 && $code !== 204) return 'refus';                  // 201 : ajouté avec ses rôles ; 204 : il y était déjà
        if ($code === 201) $avait = $veut;
        else $avait = [];
    }
    $refus = false;
    foreach (array_diff($veut, $avait) as $r) {
        [$code] = discord_bot('PUT', $base . '/roles/' . $r);
        if ($code === 404) return 'absent';
        if ($code !== 204) $refus = true;
    }
    foreach (array_diff($avait, $veut) as $r) {
        [$code] = discord_bot('DELETE', $base . '/roles/' . $r);
        if ($code !== 204 && $code !== 404) $refus = true;                   // 404 : il a quitté le serveur, plus rien à retirer
    }
    if ($refus) return 'refus';
    requete('UPDATE comptes SET discord_roles = ? WHERE id = ?', [implode(',', $veut), $compte['id']]);
    return '';
}

/** Les rôles en retard : un achat arrivé, remboursé ou suspendu, un délai dépassé. Quelques comptes à la fois, sans jamais bloquer la page. */
function discord_rattraper(int $max = 5): void
{
    if (!discord_pret()) return;
    foreach (lignes("SELECT * FROM comptes WHERE discord_id IS NOT NULL ORDER BY id DESC") as $c) {
        if (implode(',', discord_roles_voulus((int) $c['id'])) === (string) ($c['discord_roles'] ?? '')) continue;
        if ($max-- <= 0) return;
        try { $r = discord_accorder($c); if ($r !== '') error_log('Discord : rôles du compte ' . $c['id'] . ' pas mis à jour (' . $r . ').'); }
        catch (Throwable $e) { error_log('Discord : ' . $e->getMessage()); }
    }
}

/** L'encadré « connecte ton Discord », tant que l'élève ne l'a pas fait. Vide si le lien n'est pas branché ou pas utile. */
function discord_encadre(array $compte): string
{
    if (!discord_pret() || $compte['discord_id'] !== null || discord_roles_voulus((int) $compte['id']) === []) return '';
    return '<section class="box box-wide achat-box" aria-labelledby="dc-t"><p class="eyebrow">Une minute, et c\'est fait</p>'
        . '<h2 id="dc-t">Connecte ton Discord</h2>'
        . '<p class="box-text">Tu reçois ton rôle tout de suite, et tes salons s\'ouvrent. On ne voit que ton pseudo Discord, ni tes messages ni tes serveurs.</p>'
        . '<div class="row-act"><a class="btn btn-main m-0" href="/discord">Connecter mon Discord</a></div></section>';
}
