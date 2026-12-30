<?php
declare(strict_types=1);

/* Les paiements, pour l'administrateur : brancher Whop (le secret du webhook, et la clé d'API si on veut) et suivre les achats. */

$moi = exiger_admin();
$err = [];
$ACCES = ['member:basic:read', 'member:email:read', 'member:manage', 'membership:cancel', 'plan:basic:read', 'checkout_configuration:create', 'checkout_configuration:basic:read'];
$MESSAGES = ['payment.succeeded', 'payment.failed', 'membership.updated', 'refund.created', 'refund.updated', 'dispute.created'];

if (methode() === 'POST') {
    verifier_formulaire();
    $action = champ_recu('action', 20);
    if ($action === 'brancher') {
        // Pris tels quels : jamais réaffichés, jamais dans un journal.
        $secret = is_string($_POST['secret'] ?? null) ? trim((string) $_POST['secret']) : '';
        $cle = is_string($_POST['cle'] ?? null) ? trim((string) $_POST['cle']) : '';
        if ($secret === '' && $cle === '') $err['secret'] = 'Colle au moins un des deux codes.';
        if ($secret !== '' && !preg_match('/^ws_[A-Za-z0-9_\-]{16,200}$/', $secret)) $err['secret'] = 'Ce n\'est pas le secret du webhook : il commence par « ws_ ».';
        if ($cle !== '' && !preg_match('/^[A-Za-z0-9_\-.]{20,300}$/', $cle)) $err['cle'] = 'Cette clé n\'est pas complète.';
        elseif ($cle !== '') {
            try {
                whop_api('GET', '/memberships?account_id=' . rawurlencode((string) reglage('whop.compte')) . '&first=1', null, $cle);
            } catch (Throwable $e) {
                $err['cle'] = 'Whop refuse cette clé pour le compte « Noweiz Academy ». Vérifie qu\'elle vient de ce compte et que tous les droits de la liste sont cochés.';
            }
        }
        if ($err === []) {
            if ($secret !== '') whop_garder('secret', $secret);
            if ($cle !== '') whop_garder('cle', $cle);
            annoncer('whop-branche');
            rediriger('/admin/paiement');
        }
    } elseif (in_array($action, ['renvoyer', 'suspendre', 'rouvrir'], true)) {
        $a = achat_par_id((int) champ_recu('achat', 12));
        if ($a !== null && $action === 'renvoyer' && $a['compte_id'] === null && $a['statut'] === 'actif') {
            courriel_achat_invitation($a, achat_lien($a));
            annoncer('achat-renvoye');
        } elseif ($a !== null && $action === 'suspendre' && $a['statut'] === 'actif') {
            requete("UPDATE achats SET statut = 'suspendu' WHERE id = ?", [$a['id']]);
            annoncer('achat-suspendu');
        } elseif ($a !== null && $action === 'rouvrir' && $a['statut'] === 'suspendu') {
            requete("UPDATE achats SET statut = 'actif' WHERE id = ?", [$a['id']]);
            annoncer('achat-rouvert');
        }
        rediriger('/admin/paiement');
    }
}

$codes = whop_codes();
$pret = !empty($codes['secret']);
$dernier = ligne("SELECT genre, recu_le FROM messages_whop WHERE genre <> 'fait' ORDER BY recu_le DESC LIMIT 1");
$attente = (int) valeur("SELECT COUNT(*) FROM messages_whop WHERE traite_le IS NULL AND genre <> 'fait'");
$achats = lignes('SELECT a.*, c.prenom, c.email AS compte_email FROM achats a LEFT JOIN comptes c ON c.id = a.compte_id ORDER BY a.cree_le DESC, a.id DESC LIMIT 300');
$bouton = static fn(string $action, string $libelle, array $a): string => '<form method="post" action="/admin/paiement">' . champ_jeton()
    . '<input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="achat" value="' . (int) $a['id'] . '">'
    . '<button type="submit" class="btn btn-line btn-xs">' . e($libelle) . '</button></form>';
$etat = static function (array $a): string {
    if ($a['statut'] === 'rembourse') return 'Remboursé, accès fermé';
    if ($a['statut'] === 'suspendu') return 'Suspendu';
    if (achat_complet($a)) return (int) $a['a_annuler'] === 1 ? 'Payé, prélèvement à annuler' : 'Payé';
    if ($a['refuse_le'] !== null) return '2e paiement refusé le ' . date_fr((int) $a['refuse_le']);
    return achat_payes($a) . ' sur ' . (int) $a['requis'] . ($a['prochain_le'] !== null ? ', suite le ' . date_fr((int) $a['prochain_le']) : '');
};

page_debut('Paiements', ['zone' => 'app', 'courant' => 'paiement']);
?>
    <p class="crumb">Administration</p>
    <h1 class="h1-app">Paiements</h1>
    <?= annonce_html() ?>
    <div class="formes">
      <section class="box" aria-labelledby="p-etat">
        <p class="eyebrow" id="p-etat">Aujourd'hui</p>
        <h2><?= $pret ? 'Whop est branché' : 'Whop n\'est pas encore branché' ?></h2>
        <dl class="fiche">
          <div><dt>Secret du webhook</dt><dd><?= !empty($codes['secret']) ? 'Enregistré le ' . e(date_fr((int) $codes['secret_le'])) : 'À coller' ?></dd></div>
          <div><dt>Clé d'API</dt><dd><?= !empty($codes['cle']) ? 'Enregistrée le ' . e(date_fr((int) $codes['cle_le'])) : 'Pas encore collée (facultative)' ?></dd></div>
          <div><dt>Dernier message de Whop</dt><dd><?= $dernier !== null ? e(date_fr((int) $dernier['recu_le'], true)) . ' (' . e((string) $dernier['genre']) . ')' : 'Aucun pour l\'instant' ?></dd></div>
        </dl>
<?php $manque = vente_manque(); if ($manque !== []): ?>
        <h3>Il manque pour vendre</h3>
        <ul class="etapes-whop"><?php foreach ($manque as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
        <p class="hint">Tant que cette liste n'est pas vide, les boutons de l'accueil mènent à la liste d'attente.</p>
<?php else: ?>
        <p class="msg msg-ok" role="status">Tout est prêt : les boutons de l'accueil mènent au paiement.</p>
<?php endif; ?>
<?php if (trim((string) reglage('editeur.mediateur', '')) === ''): ?>
        <p class="msg msg-info" role="status">Obligatoire aussi pour vendre à des particuliers : le nom d'un médiateur de la consommation, dans les conditions de vente. Il manque encore.</p>
<?php endif; ?>
<?php if ($attente > 0): ?>
        <p class="msg msg-err" role="status"><?= $attente ?> message<?= $attente > 1 ? 's' : '' ?> pas encore traité<?= $attente > 1 ? 's' : '' ?>. Whop les renvoie tout seul pendant 3 jours ; si ça dure, préviens Louis.</p>
<?php endif; ?>
      </section>

      <section class="box" aria-labelledby="p-brancher">
        <h2 id="p-brancher"><?= $pret ? 'Changer un code' : 'Brancher Whop' ?></h2>
        <ol class="etapes-whop">
          <li>Sur Whop, compte « Noweiz Academy », ouvre <a href="https://whop.com/dashboard/developer" target="_blank" rel="noopener">Développeur</a>, puis « Create webhook ».
            <div class="copie"><input class="input" id="adresse-whop" type="text" readonly value="<?= e(url_site('/whop')) ?>" aria-label="Adresse du webhook"><button type="button" class="btn btn-line" data-copier="adresse-whop" hidden>Copier</button></div>
            <small>Colle cette adresse, coche <?= e(implode(', ', $MESSAGES)) ?>, laisse la version la plus récente, puis copie le secret (il commence par « ws_ »).</small></li>
          <li>Colle ce secret ici. Il suffit pour vendre : c'est lui qui ouvre l'accès des élèves quand ils ont payé.</li>
          <li>Facultatif, maintenant ou plus tard : au même endroit, crée une clé d'API avec ces droits et colle-la ici. Elle ajoute le bouton « Payer le reste maintenant » pour les élèves qui paient en 2 fois.
            <small><?= e(implode(', ', $ACCES)) ?></small></li>
          <li>Les codes sont gardés chiffrés et ne sont plus jamais affichés. Ne les envoie à personne, même pas sur Discord.</li>
        </ol>
        <form method="post" action="/admin/paiement" novalidate autocomplete="off">
          <?= champ_jeton() ?><input type="hidden" name="action" value="brancher">
          <div class="two">
            <?= champ('secret', 'Secret du webhook', ['type' => 'password', 'erreur' => $err['secret'] ?? '', 'autocomplete' => 'new-password', 'max' => 260]) ?>
            <?= champ('cle', 'Clé d\'API (facultatif)', ['type' => 'password', 'erreur' => $err['cle'] ?? '', 'autocomplete' => 'new-password', 'max' => 320]) ?>
          </div>
          <button type="submit" class="btn <?= $pret ? 'btn-line' : 'btn-main' ?>">Enregistrer</button>
        </form>
      </section>

      <section class="box" aria-labelledby="p-achats">
        <h2 id="p-achats"><?= count($achats) ?> achat<?= count($achats) > 1 ? 's' : '' ?></h2>
<?php if ($achats === []): ?>
        <p>Les achats s'afficheront ici, avec l'état des paiements en 2 fois.</p>
<?php else: ?>
        <div class="table-box">
          <table>
            <thead><tr><th scope="col">Élève</th><th scope="col">Offre</th><th scope="col">Acheté le</th><th scope="col">Paiement</th><th scope="col">Vidéos</th><th scope="col"><span class="cache">Action</span></th></tr></thead>
            <tbody>
<?php foreach ($achats as $a): ?>
              <tr>
                <th scope="row"><?= e((string) ($a['prenom'] ?? 'Pas encore de compte')) ?><small class="sous"><?= e((string) ($a['compte_email'] ?? $a['email'])) ?></small></th>
                <td><?= e((string) (offre((string) $a['offre'])['nom'] ?? $a['offre'])) ?><small class="sous"><?= $a['facon'] === 'deux' ? 'en 2 fois' : 'en une fois' ?></small></td>
                <td><?= e(date_fr((int) $a['cree_le'])) ?></td>
                <td><?= e($etat($a)) ?></td>
                <td><?= $a['accord_le'] !== null ? 'Ouvertes le ' . e(date_fr((int) $a['accord_le'])) : (time() < achat_fin_delai($a) ? 'Pas encore demandées' : 'Ouvertes') ?></td>
                <td class="td-act"><?php
                  if ($a['statut'] === 'actif' && $a['compte_id'] === null) echo $bouton('renvoyer', 'Renvoyer le lien', $a);
                  elseif ($a['statut'] === 'actif') echo $bouton('suspendre', 'Suspendre', $a);
                  elseif ($a['statut'] === 'suspendu') echo $bouton('rouvrir', 'Rouvrir', $a);
                ?></td>
              </tr>
<?php endforeach; ?>
            </tbody>
          </table>
        </div>
<?php endif; ?>
      </section>
    </div>
<?php
page_fin(['zone' => 'app']);
