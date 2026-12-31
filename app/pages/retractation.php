<?php
declare(strict_types=1);

/* « Renoncer à un achat » : la fonctionnalité de rétractation en ligne (articles L221-21 et D221-5 du Code de la consommation,
   obligatoire depuis le 19 juin 2026). Deux temps : on remplit, on relit et on confirme. L'acheteur reçoit tout de suite un accusé
   avec le contenu, la date et l'heure ; l'équipe rembourse sur Whop. */

$compte = compte_courant();
$achats = [];
if ($compte !== null) {
    foreach (achats_compte((int) $compte['id']) as $a) $achats[] = (offre((string) $a['offre'])['nom'] ?? $a['offre']) . ', du ' . date_fr((int) $a['cree_le']);
    foreach (rdv_compte((int) $compte['id']) as $r) if ($r['statut'] !== 'garde') $achats[] = 'Un appel avec ' . $r['formateur'] . ', payé le ' . date_fr((int) $r['paye_le']);
}
$v = ['nom' => '', 'email' => (string) ($compte['email'] ?? ''), 'achat' => $achats[0] ?? ''];
$err = [];
$erreur = '';
$etape = 1;
$fait = null;

if (methode() === 'POST') {
    verifier_formulaire();
    foreach (['nom' => 120, 'email' => 190, 'achat' => 300] as $k => $max) $v[$k] = texte_recu($k, $max);
    $cle_ip = cle_limite('retractation', adresse_visiteur());
    if ($v['nom'] === '') $err['nom'] = 'Écris ton nom.';
    $m = verifier_email($v['email']);
    if ($m !== '') $err['email'] = $m;
    if ($v['achat'] === '') $err['achat'] = 'Dis à quel achat tu renonces.';
    if ($err === [] && champ_recu('etape', 1) === '2') {
        if (essais($cle_ip, 3600) >= 5) $erreur = 'Trop de demandes depuis cette connexion. Écris-nous : ' . reglage('contact') . '.';
        else {
            noter_essai($cle_ip);
            $quand = time();
            requete('INSERT INTO retractations (compte_id, nom, email, achat, recu_le) VALUES (?, ?, ?, ?, ?)', [$compte['id'] ?? null, $v['nom'], normaliser_email($v['email']), $v['achat'], $quand]);
            $fait = $quand;
            courriel_retractation($v, $quand, $compte);
        }
    }
    if ($err === []) $etape = 2;
}

page_debut('Renoncer à un achat');
?>
<main class="auth" id="contenu">
  <div class="lights" aria-hidden="true"></div>
  <section class="join auth-card" aria-labelledby="titre">
<?php if ($fait !== null): ?>
    <h1 id="titre">Ta demande est enregistrée</h1>
    <p class="auth-text">Reçue le <?= e(date_fr($fait, true)) ?>. On t'en envoie la preuve par e-mail, à <?= e($v['email']) ?>. Si ton droit court encore, tu es remboursé sous 14 jours, par le même moyen de paiement.</p>
    <a class="btn btn-main btn-full" href="/">Revenir au site</a>
<?php elseif ($etape === 2): ?>
    <h1 id="titre">Relis, puis confirme</h1>
    <?= $erreur !== '' ? bloc_message('err', $erreur) : '' ?>
    <dl class="fiche">
      <div><dt>Nom</dt><dd><?= e($v['nom']) ?></dd></div>
      <div><dt>E-mail</dt><dd><?= e($v['email']) ?></dd></div>
      <div><dt>Achat</dt><dd><?= e($v['achat']) ?></dd></div>
    </dl>
    <form method="post" action="/retractation">
      <?= champ_jeton() ?><input type="hidden" name="etape" value="2">
<?php foreach ($v as $k => $x): ?>
      <input type="hidden" name="<?= $k ?>" value="<?= e($x) ?>">
<?php endforeach; ?>
      <button type="submit" class="btn btn-main btn-full">Confirmer la rétractation</button>
    </form>
    <p class="auth-under"><a href="/retractation">Corriger</a></p>
<?php else: ?>
    <h1 id="titre">Renoncer à un achat</h1>
    <p class="auth-text">Tu as 14 jours après ton achat, sans motif à donner. Ce droit s'arrête pour les vidéos que tu as demandé à ouvrir tout de suite, et pour un appel déjà fait.</p>
    <form method="post" action="/retractation" novalidate>
      <?= champ_jeton() ?><input type="hidden" name="etape" value="1">
      <?= champ('nom', 'Ton nom et ton prénom', ['valeur' => $v['nom'], 'erreur' => $err['nom'] ?? '', 'autocomplete' => 'name', 'max' => 120]) ?>
      <?= champ('email', 'L\'e-mail de ton achat', ['type' => 'email', 'valeur' => $v['email'], 'erreur' => $err['email'] ?? '', 'autocomplete' => 'email', 'inputmode' => 'email', 'max' => 190]) ?>
      <?= champ('achat', 'L\'achat auquel tu renonces', ['valeur' => $v['achat'], 'erreur' => $err['achat'] ?? '', 'autocomplete' => 'off', 'placeholder' => 'Par exemple : les vidéos order flow, le 5 janvier', 'max' => 300]) ?>
      <button type="submit" class="btn btn-main btn-full">Continuer</button>
    </form>
<?php endif; ?>
  </section>
</main>
<?php
page_fin();
