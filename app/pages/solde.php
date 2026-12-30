<?php
declare(strict_types=1);

/* Payer le reste d'un paiement en 2 fois, sans attendre le prélèvement. La page prépare un lien de paiement Whop pour cet achat ;
   quand il est payé, Whop prévient le site : tout s'ouvre et le prélèvement prévu est annulé (app/paiement.php). */

$compte = exiger_connexion();
$id = (string) ($_GET['a'] ?? '');
$a = ctype_digit($id) ? achat_par_id((int) $id) : null;
if ($a === null || (int) $a['compte_id'] !== (int) $compte['id'] || $a['statut'] !== 'actif' || $a['facon'] !== 'deux') rediriger('/espace');

if (!solde_possible() && !achat_complet($a)) rediriger('/espace');      // sans la clé d'API de Whop, le reste part au prélèvement prévu

$lien = '';
$bientot = false;
if (!achat_complet($a)) {
    try {
        // L'état du moment, demandé à Whop : le prélèvement est peut-être en train de partir.
        if ($a['adhesion'] !== null) {
            $m = whop_api('GET', '/memberships/' . rawurlencode((string) $a['adhesion']));
            $fin = whop_date($m['current_period_end'] ?? null);
            if (($m['status'] ?? '') === 'active') {
                if ((int) ($m['split_pay_current_payments'] ?? 0) >= (int) $a['requis']) $bientot = true;      // déjà encaissé : le message arrive
                elseif ($fin !== null && $fin - time() < JOUR) $bientot = true;
            }
            if ($fin !== null && $fin > time() && ($m['status'] ?? '') === 'active') { requete('UPDATE achats SET prochain_le = ? WHERE id = ?', [$fin, $a['id']]); $a = achat_par_id((int) $a['id']); }
        }
        if (!$bientot) $lien = achat_lien_solde($a);
    } catch (Throwable $e) {
        error_log('Reste à payer, achat ' . $a['id'] . ' : ' . $e->getMessage());
    }
}
if (achat_complet($a)) { annoncer('achat-complet'); rediriger('/espace'); }

$o = offre((string) $a['offre']);
$reste = euros(achat_reste($a));
page_debut('Payer le reste', ['zone' => 'app', 'courant' => 'espace']);
?>
    <p class="crumb"><a href="/espace">Mon espace</a></p>
    <h1 class="h1-app">Payer le reste</h1>
    <div class="formes">
      <section class="box" aria-labelledby="s-t">
        <h2 id="s-t"><?= e($o['nom'] ?? '') ?></h2>
        <dl class="fiche">
          <div><dt>Déjà payé</dt><dd><?= e(euros(achat_payes($a) * (float) ($o['echeance'] ?? 0))) ?></dd></div>
          <div><dt>Il reste</dt><dd><?= e($reste) ?></dd></div>
<?php if ($a['prochain_le'] !== null && $a['refuse_le'] === null): ?>
          <div><dt>Prélèvement prévu</dt><dd>le <?= e(date_fr((int) $a['prochain_le'])) ?></dd></div>
<?php endif; ?>
        </dl>
<?php if ($bientot): ?>
        <p class="msg msg-info" role="status">Ton 2e paiement part tout seul dans moins de 24 heures. Tu n'as rien à faire : tout s'ouvre dès qu'il est passé.</p>
        <a class="btn btn-line" href="/espace">Revenir à mon espace</a>
<?php elseif ($lien !== ''): ?>
        <p>Dès que c'est payé, tous tes modules s'ouvrent et <?= $a['refuse_le'] === null ? 'le prélèvement prévu est annulé' : 'les essais sur ton ancienne carte s\'arrêtent' ?>. Whop t'enverra aussi un e-mail d'annulation : c'est normal, il parle de ce prélèvement, pas de ta formation.</p>
        <a class="btn btn-main" href="<?= e($lien) ?>" rel="noopener">Payer <?= e($reste) ?></a>
        <p class="hint">Le paiement se fait sur la page de Whop : on ne voit jamais ta carte. Utilise la même adresse e-mail que la première fois si on te la demande.</p>
<?php else: ?>
        <p class="msg msg-err" role="alert">La page de paiement ne répond pas. Réessaie dans un instant, ou écris-nous à <a href="mailto:<?= e((string) reglage('contact')) ?>"><?= e((string) reglage('contact')) ?></a>.</p>
        <a class="btn btn-line" href="/espace">Revenir à mon espace</a>
<?php endif; ?>
      </section>
    </div>
<?php
page_fin(['zone' => 'app']);
