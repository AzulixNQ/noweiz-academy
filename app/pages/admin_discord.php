<?php
declare(strict_types=1);

/* Brancher Discord : l'application (son numéro, son secret, son bot), le serveur, et le rôle de chaque formule (app/discord.php). */

$moi = exiger_admin();
$d = discord_reglages();
$err = [];

if (methode() === 'POST') {
    verifier_formulaire();
    $client = champ_recu('client', 25);
    $serveur = champ_recu('serveur', 25);
    $secret = is_string($_POST['secret'] ?? null) ? trim((string) $_POST['secret']) : '';       // pris tels quels, jamais réaffichés
    $bot = is_string($_POST['bot'] ?? null) ? trim((string) $_POST['bot']) : '';
    $roles = [];
    foreach (DISCORD_ROLES as $cle => $nom) {
        $r = champ_recu('role-' . $cle, 25);
        if ($r !== '' && !discord_numero($r)) $err['role-' . $cle] = 'Un numéro de rôle fait 17 à 20 chiffres.';
        $roles[$cle] = $r;
    }
    if (!discord_numero($client)) $err['client'] = 'Le numéro de l\'application fait 17 à 20 chiffres.';
    if (!discord_numero($serveur)) $err['serveur'] = 'Le numéro du serveur fait 17 à 20 chiffres.';
    if ($secret !== '' && !preg_match('/^[A-Za-z0-9_\-]{20,80}$/', $secret)) $err['secret'] = 'Ce secret n\'est pas complet.';
    if ($bot !== '' && !preg_match('/^[A-Za-z0-9_\-.]{50,120}$/', $bot)) $err['bot'] = 'Ce jeton de bot n\'est pas complet.';
    if ($secret === '' && empty($d['secret'])) $err['secret'] = 'Colle le secret de l\'application.';
    if ($bot === '' && empty($d['bot'])) $err['bot'] = 'Colle le jeton du bot.';
    $n = array_merge($d, ['client' => $client, 'serveur' => $serveur, 'roles' => $roles]);
    if ($secret !== '') $n['secret'] = smtp_chiffrer($secret);
    if ($bot !== '') $n['bot'] = smtp_chiffrer($bot);
    if ($err === []) {
        // le bot est-il sur le serveur, et les rôles existent-ils ?
        [$code, $liste] = discord_api('GET', '/guilds/' . $serveur . '/roles', ['Authorization: Bot ' . (string) smtp_dechiffrer((string) $n['bot'])]);
        if ($code === 401) $err['bot'] = 'Discord refuse ce jeton de bot.';
        elseif ($code !== 200) $err['serveur'] = 'Le bot n\'est pas sur ce serveur (ou Discord ne répond pas). Invite-le d\'abord, étape 3.';
        else {
            $existe = array_column($liste, 'name', 'id');
            foreach ($roles as $cle => $r) if ($r !== '' && !isset($existe[$r])) $err['role-' . $cle] = 'Ce rôle n\'existe pas sur le serveur.';
        }
    }
    if ($err === []) {
        $n['le'] = time();
        discord_garder($n);
        annoncer('discord-branche');
        rediriger('/admin/discord');
    }
    $d = array_merge($d, ['client' => $client, 'serveur' => $serveur, 'roles' => $roles]);
}

$pret = discord_pret() && $err === [];
$relies = (int) valeur('SELECT COUNT(*) FROM comptes WHERE discord_id IS NOT NULL');
page_debut('Discord', ['zone' => 'app', 'courant' => 'discord']);
?>
    <p class="crumb">Administration</p>
    <h1 class="h1-app">Discord</h1>
    <?= annonce_html() ?>
    <div class="formes">
      <section class="box" aria-labelledby="d-e">
        <h2 id="d-e"><?= $pret ? 'Discord est branché' : 'Le rôle automatique, dès le paiement' ?></h2>
        <p><?= $pret
            ? $relies . ' élève' . ($relies > 1 ? 's ont' : ' a') . ' connecté son Discord. Le rôle arrive tout seul, et se retire après un remboursement ou un 2e paiement refusé.'
            : 'Une fois branché : l\'élève paie, crée son compte, clique sur « Connecter mon Discord », et il a son rôle dans la seconde. Un remboursement, et le rôle se retire tout seul.' ?></p>
      </section>
      <section class="box" aria-labelledby="d-b">
        <h2 id="d-b"><?= $pret ? 'Changer un réglage' : 'Brancher Discord' ?></h2>
        <ol class="etapes-whop">
          <li>Va sur <a href="https://discord.com/developers/applications" target="_blank" rel="noopener">discord.com/developers</a>, puis « New Application ». Nom : Noweiz Academy.</li>
          <li>Menu « OAuth2 » : copie « Client ID », clique sur « Reset Secret » et copie le secret. Dans « Redirects », ajoute cette adresse.
            <div class="copie"><input class="input" id="adresse-discord" type="text" readonly value="<?= e(url_site('/discord')) ?>" aria-label="Adresse de retour"><button type="button" class="btn btn-line" data-copier="adresse-discord" hidden>Copier</button></div></li>
          <li>Menu « Bot » : « Reset Token », copie le jeton. Puis « OAuth2 », « URL Generator » : coche « bot », puis « Manage Roles » et « Create Instant Invite ». Ouvre l'adresse obtenue et ajoute le bot au serveur.</li>
          <li>Sur le serveur, « Paramètres », « Rôles » : glisse le rôle du bot au-dessus des rôles des élèves. Sans ça, Discord refuse.</li>
          <li>Active « Mode développeur » (Discord, « Paramètres », « Avancés »), puis clic droit sur le serveur et sur chaque rôle, « Copier l'identifiant ». Colle tout ici.</li>
        </ol>
        <form method="post" action="/admin/discord" novalidate autocomplete="off">
          <?= champ_jeton() ?>
          <div class="two">
            <?= champ('client', 'Client ID', ['valeur' => (string) ($d['client'] ?? ''), 'erreur' => $err['client'] ?? '', 'autocomplete' => 'off', 'inputmode' => 'numeric', 'max' => 25]) ?>
            <?= champ('serveur', 'Identifiant du serveur', ['valeur' => (string) ($d['serveur'] ?? ''), 'erreur' => $err['serveur'] ?? '', 'autocomplete' => 'off', 'inputmode' => 'numeric', 'max' => 25]) ?>
          </div>
          <div class="two">
            <?= champ('secret', 'Secret de l\'application' . (!empty($d['secret']) ? ' (déjà enregistré)' : ''), ['type' => 'password', 'erreur' => $err['secret'] ?? '', 'autocomplete' => 'new-password', 'max' => 90]) ?>
            <?= champ('bot', 'Jeton du bot' . (!empty($d['bot']) ? ' (déjà enregistré)' : ''), ['type' => 'password', 'erreur' => $err['bot'] ?? '', 'autocomplete' => 'new-password', 'max' => 130]) ?>
          </div>
<?php foreach (array_chunk(DISCORD_ROLES, 2, true) as $deux): ?>
          <div class="two">
<?php foreach ($deux as $cle => $nom): ?>
            <?= champ('role-' . $cle, 'Rôle : ' . $nom, ['valeur' => (string) ($d['roles'][$cle] ?? ''), 'erreur' => $err['role-' . $cle] ?? '', 'autocomplete' => 'off', 'inputmode' => 'numeric', 'max' => 25, 'facultatif' => true]) ?>
<?php endforeach; ?>
          </div>
<?php endforeach; ?>
          <button type="submit" class="btn btn-main">Enregistrer</button>
        </form>
        <p class="hint">Le secret et le jeton sont gardés chiffrés et ne sont plus jamais affichés. Ne les envoie à personne, même pas sur Discord.</p>
      </section>
    </div>
<?php
page_fin(['zone' => 'app']);
