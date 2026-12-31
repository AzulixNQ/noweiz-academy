<?php
declare(strict_types=1);

/* « Connecter mon Discord » : on envoie l'élève chez Discord, qui le ramène ici avec un code valable une fois (app/discord.php). */

$compte = exiger_connexion();
if (!discord_pret()) rediriger('/espace');
$etat = discord_etat($compte);

if (isset($_GET['error'])) { annoncer('discord-refuse'); rediriger('/espace'); }
$code = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
if ($code === '') {
    if (isset($_GET['etape'])) {                    // juste après la création du compte : la dernière étape, qu'on peut passer
        page_debut('Ton Discord', ['zone' => 'app', 'courant' => 'espace']);
        ?>
    <p class="crumb">Dernière étape</p>
    <h1 class="h1-app">Connecte ton Discord</h1>
    <?= annonce_html() ?>
    <div class="formes">
      <section class="box" aria-label="Connecter Discord">
        <p>Ton rôle arrive tout de suite, et tes salons s'ouvrent. On ne voit que ton pseudo Discord, ni tes messages ni tes serveurs.</p>
        <div class="row-act"><a class="btn btn-main m-0" href="/discord">Connecter mon Discord</a><a class="btn btn-line m-0" href="/espace">Plus tard</a></div>
      </section>
    </div>
<?php
        page_fin(['zone' => 'app']);
        exit;
    }
    header('Location: ' . discord_adresse($etat), true, 303);
    exit;
}
$recu = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
if (!hash_equals($etat, $recu) || !preg_match('/^[A-Za-z0-9_\-]{10,200}$/', $code)) { annoncer('discord-echec'); rediriger('/espace'); }

$d = discord_reglages();
[$http, $j] = discord_api('POST', '/oauth2/token', ['Content-Type: application/x-www-form-urlencoded'], http_build_query([
    'grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => url_site('/discord'),
    'client_id' => (string) $d['client'], 'client_secret' => (string) smtp_dechiffrer((string) $d['secret']),
]));
$jeton = (string) ($j['access_token'] ?? '');
if ($http !== 200 || $jeton === '') { annoncer('discord-echec'); rediriger('/espace'); }
[$http, $moi] = discord_api('GET', '/users/@me', ['Authorization: Bearer ' . $jeton]);
$uid = (string) ($moi['id'] ?? '');
if ($http !== 200 || !discord_numero($uid)) { annoncer('discord-echec'); rediriger('/espace'); }

// Un compte Discord sert à un seul élève : sinon un seul achat donnerait le rôle à plusieurs personnes.
if (valeur('SELECT 1 FROM comptes WHERE discord_id = ? AND id <> ?', [$uid, $compte['id']])) { annoncer('discord-pris'); rediriger('/espace'); }
// Il change de compte Discord : on retire les rôles de l'ancien.
if ($compte['discord_id'] !== null && $compte['discord_id'] !== $uid) {
    foreach (array_filter(explode(',', (string) $compte['discord_roles'])) as $r) discord_bot('DELETE', '/guilds/' . $d['serveur'] . '/members/' . $compte['discord_id'] . '/roles/' . $r);
}
$pseudo = mb_substr((string) ($moi['username'] ?? ''), 0, 40);
requete('UPDATE comptes SET discord_id = ?, discord_roles = NULL, discord = ? WHERE id = ?', [$uid, $pseudo !== '' ? $pseudo : $compte['discord'], $compte['id']]);
$r = discord_accorder(compte_par_id((int) $compte['id']), $jeton);
if ($r !== '') {
    courriel_equipe('Discord : un rôle à donner à la main', [$compte['prenom'] . ' (' . $compte['email'] . ', Discord : ' . $pseudo . ') a connecté son Discord, mais le bot n\'a pas pu lui donner son rôle.', 'Vérifie que le rôle du bot est au-dessus des rôles des élèves, dans les réglages du serveur.']);
    annoncer('discord-sans-role');
} else annoncer('discord-relie');
rediriger('/espace');
