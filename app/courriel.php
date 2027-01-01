<?php
declare(strict_types=1);

/* Les e-mails automatiques : bienvenue et confirmation de l'adresse, mot de passe oublié, alertes de sécurité.
   Chaque e-mail part en deux versions (texte et HTML). Il part par la boîte e-mail du site si elle est branchée
   (app/smtp.php, page /admin/courriel), sinon par l'hébergement. En essai (transport « fichier »), rien ne part :
   l'e-mail est écrit dans le dossier de données. */

function envoyer_courriel(string $a, string $sujet, string $texte, string $html, array $en_plus = []): bool
{
    if (!filter_var($a, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $a . $sujet . implode('', $en_plus))) return false;
    $expediteur = (string) reglage('courriel.expediteur');
    $retours = (string) (reglage('courriel.retours') ?: $expediteur);
    $nom = (string) reglage('courriel.nom');

    if (reglage('courriel.transport') === 'fichier') {
        $dossier = dossier_donnees() . '/courriels';
        if (!is_dir($dossier)) mkdir($dossier, 0700, true);
        $fichier = sprintf('%s/%s-%s.json', $dossier, number_format(microtime(true), 4, '', ''), bin2hex(random_bytes(3)));
        return file_put_contents($fichier, json_encode(['a' => $a, 'sujet' => $sujet, 'texte' => $texte, 'html' => $html, 'entetes' => $en_plus], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false;
    }

    $limite = 'na-' . bin2hex(random_bytes(12));
    $corps = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($texte))
           . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
           . "--$limite--\r\n";
    $sujet_code = mb_encode_mimeheader($sujet, 'UTF-8', 'B');
    $entetes = static function (string $de) use ($nom, $limite, $en_plus): array {
        $e = [
            'From: ' . mb_encode_mimeheader($nom, 'UTF-8', 'B') . ' <' . $de . '>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $limite . '"',
            'Auto-Submitted: auto-generated',
            'X-Auto-Response-Suppress: All',
        ];
        foreach ($en_plus as $x) $e[] = $x;
        return $e;
    };

    // D'abord par la boîte e-mail du site, si elle est branchée (/admin/courriel) : l'e-mail est alors signé comme ceux du webmail.
    $smtp = smtp_actif();
    if ($smtp !== null) {
        $erreur = null;
        if (smtp_envoyer($smtp, $smtp['utilisateur'], $a, message_smtp($smtp['utilisateur'], $a, $sujet_code, $entetes($smtp['utilisateur']), $corps), $erreur)) {
            smtp_noter_succes();
            return true;
        }
        smtp_noter_erreur((string) $erreur);
        error_log('Envoi par la boîte refusé (' . $sujet . ') : ' . $erreur);
        // et on continue : l'e-mail part par l'hébergement, comme avant
    }

    try {
        $ok = @mail($a, $sujet_code, $corps, implode("\r\n", $entetes($expediteur)), '-f' . $retours);
        if (!$ok) $ok = @mail($a, $sujet_code, $corps, implode("\r\n", $entetes($expediteur)));
    } catch (Throwable $e) {
        $ok = false;
    }
    if (!$ok) error_log('E-mail non parti : ' . $sujet);
    return $ok;
}

/** Le message complet pour un envoi par la boîte : là, c'est à nous d'écrire la date, le destinataire et l'objet. */
function message_smtp(string $de, string $a, string $sujet_code, array $entetes, string $corps): string
{
    $domaine = (string) (substr((string) strrchr($de, '@'), 1) ?: 'localhost');
    return implode("\r\n", array_merge([
        'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domaine . '>',
        'To: <' . $a . '>',
        'Subject: ' . $sujet_code,
    ], $entetes)) . "\r\n\r\n" . $corps;
}

/** Met en forme un e-mail : un titre, des paragraphes, un bouton, une note. Renvoie [texte, html]. */
function gabarit_courriel(string $titre, array $paragraphes, ?string $bouton = null, ?string $lien = null, string $note = ''): array
{
    $nom = (string) reglage('nom');
    $pied = "Une question ? Réponds simplement à cet e-mail, ou écris-nous sur le Discord : " . reglage('discord');

    $texte = $titre . "\n\n" . implode("\n\n", $paragraphes);
    if ($lien !== null) $texte .= "\n\n" . $bouton . " :\n" . $lien;
    if ($note !== '') $texte .= "\n\n" . $note;
    $texte .= "\n\n-- \n" . $nom . "\n" . $pied . "\n";

    /* La version HTML reprend le site : un bandeau noir avec l'icône et le nom, le filet qui va du vert citron (Nojah) au blanc
       (Weizix) comme dans l'icône, puis le message sur fond blanc et le bouton vert du site.
       Des tableaux plutôt que des blocs : c'est ce qu'Outlook sait afficher. Si les images sont bloquées, il ne manque que
       l'icône : le nom est du texte. */
    $h = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $police = "font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;";
    $discord = (string) reglage('discord');
    // La ligne grise qu'affiche la boîte de réception sous l'objet : la première phrase utile, pas « Bonjour Louis, ».
    $apercu = '';
    foreach ($paragraphes as $p) if (!preg_match('/^(Bonjour|Bienvenue)\b/u', $p)) { $apercu = $p; break; }

    $html = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
          . '<meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . $h($titre) . '</title></head>'
          . '<body style="margin:0;padding:0;background:#f4f4f2;-webkit-text-size-adjust:100%;">'
          . '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">' . $h($apercu) . str_repeat('&#847;&zwnj;&nbsp;', 40) . '</div>'
          . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f4f2;"><tr><td align="center" style="padding:32px 14px;">'
          . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">'
          // le bandeau
          . '<tr><td style="background:#0B0B0C;border-radius:16px 16px 0 0;padding:18px 26px;">'
          . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
          . '<td style="vertical-align:middle;padding-right:12px;"><img src="' . $h(url_site('/assets/img/courriel-icone.png')) . '" width="30" height="30" alt="" style="display:block;border:0;"></td>'
          . '<td style="vertical-align:middle;' . $police . 'font-size:18px;line-height:1;font-weight:700;letter-spacing:-0.02em;color:#ffffff;">' . $h($nom) . '</td>'
          . '</tr></table></td></tr>'
          // le filet vert citron → blanc
          . '<tr><td style="height:3px;line-height:3px;font-size:0;background:#C6F432;background-image:linear-gradient(90deg,#C6F432 0%,#C6F432 30%,#ffffff 100%);">&nbsp;</td></tr>'
          // le message
          . '<tr><td style="background:#ffffff;border:1px solid #e3e3df;border-top:0;border-radius:0 0 16px 16px;padding:30px 26px 28px;' . $police . 'color:#0B0B0C;">'
          . '<h1 style="margin:0 0 18px;font-size:24px;line-height:1.25;font-weight:700;letter-spacing:-0.025em;color:#0B0B0C;">' . $h($titre) . '</h1>';
    foreach ($paragraphes as $p) $html .= '<p style="margin:0 0 14px;font-size:16px;line-height:1.55;color:#33333a;">' . nl2br($h($p)) . '</p>';
    if ($lien !== null) {
        $html .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:26px 0 20px;"><tr><td style="background:#C6F432;border-radius:999px;">'
               . '<a href="' . $h($lien) . '" style="display:inline-block;padding:15px 28px;border:1px solid #B5E21F;border-radius:999px;' . $police . 'font-size:16px;line-height:1;font-weight:700;color:#0B0B0C;text-decoration:none;">' . $h((string) $bouton) . '</a>'
               . '</td></tr></table>'
               . '<p style="margin:0 0 6px;font-size:13.5px;line-height:1.5;color:#6b6b72;">Le bouton ne marche pas ? Copie ce lien dans ton navigateur :</p>'
               . '<p style="margin:0;font-size:13.5px;line-height:1.5;word-break:break-all;"><a href="' . $h($lien) . '" style="color:#33333a;">' . $h($lien) . '</a></p>';
    }
    if ($note !== '') $html .= '<p style="margin:22px 0 0;padding-top:18px;border-top:1px solid #eeeeea;font-size:14.5px;line-height:1.5;color:#6b6b72;">' . $h($note) . '</p>';
    $html .= '</td></tr>'
           // le pied
           . '<tr><td style="padding:18px 8px 0;' . $police . 'font-size:13px;line-height:1.5;color:#6b6b72;">'
           . 'Une question ? Réponds simplement à cet e-mail'
           . ($discord !== '' ? ', ou écris-nous sur <a href="' . $h($discord) . '" style="color:#33333a;">le Discord ' . $h($nom) . '</a>.' : '.')
           . '</td></tr></table></td></tr></table></body></html>';

    return [$texte, $html];
}

function duree_lisible(int $minutes): string
{
    if ($minutes < 120) return $minutes . ' minutes';
    $h = intdiv($minutes, 60);
    return $h < 48 ? $h . ' heures' : intdiv($h, 24) . ' jours';
}

/* ---------- les e-mails ---------- */

function courriel_bienvenue(array $compte, string $lien): bool
{
    [$t, $h] = gabarit_courriel(
        'Bienvenue, ' . $compte['prenom'] . '.',
        ['Ton compte ' . reglage('nom') . ' est créé.', 'Il reste une chose à faire : confirmer que cette adresse e-mail est bien la tienne.'],
        'Confirmer mon adresse',
        $lien,
        'Ce lien marche pendant ' . duree_lisible((int) reglage('confirmation_heures') * 60) . ". Si tu n'as pas créé de compte, ne fais rien : sans confirmation, l'adresse reste marquée comme non vérifiée."
    );
    return envoyer_courriel($compte['email'], 'Bienvenue sur ' . reglage('nom') . ' : confirme ton adresse', $t, $h);
}

function courriel_confirmation(array $compte, string $lien): bool
{
    [$t, $h] = gabarit_courriel(
        'Confirme ton adresse e-mail',
        ['Bonjour ' . $compte['prenom'] . ',', 'Clique sur le bouton pour confirmer que cette adresse est bien la tienne.'],
        'Confirmer mon adresse',
        $lien,
        'Ce lien marche pendant ' . duree_lisible((int) reglage('confirmation_heures') * 60) . '.'
    );
    return envoyer_courriel($compte['email'], 'Confirme ton adresse e-mail', $t, $h);
}

function courriel_mdp_oublie(array $compte, string $lien): bool
{
    [$t, $h] = gabarit_courriel(
        'Choisis un nouveau mot de passe',
        ['Bonjour ' . $compte['prenom'] . ',', 'Quelqu\'un a demandé un nouveau mot de passe pour ton compte ' . reglage('nom') . '. Si c\'est toi, clique sur le bouton.'],
        'Choisir un nouveau mot de passe',
        $lien,
        'Ce lien marche pendant ' . duree_lisible((int) reglage('mdp_lien_minutes')) . ", une seule fois. Si ce n'est pas toi, ne fais rien : ton mot de passe ne change pas."
    );
    return envoyer_courriel($compte['email'], 'Ton nouveau mot de passe ' . reglage('nom'), $t, $h);
}

function courriel_mdp_change(array $compte): bool
{
    [$t, $h] = gabarit_courriel(
        'Ton mot de passe a été changé',
        ['Bonjour ' . $compte['prenom'] . ',', 'Le mot de passe de ton compte ' . reglage('nom') . ' vient d\'être changé. Les autres appareils ont été déconnectés.'],
        'Ce n\'est pas moi : choisir un nouveau mot de passe',
        url_site('/mot-de-passe-oublie'),
        'Si c\'est bien toi, tu n\'as rien à faire.'
    );
    return envoyer_courriel($compte['email'], 'Ton mot de passe a été changé', $t, $h);
}

function courriel_adresse_changee(string $ancienne, string $prenom, string $nouvelle): bool
{
    [$t, $h] = gabarit_courriel(
        'L\'adresse e-mail de ton compte a changé',
        ['Bonjour ' . $prenom . ',', 'Ton compte ' . reglage('nom') . ' utilise maintenant une autre adresse : ' . masquer_email($nouvelle) . '. Cette adresse-ci ne sert plus à te connecter.'],
        null,
        null,
        'Si ce n\'est pas toi, préviens-nous tout de suite sur le Discord.'
    );
    return envoyer_courriel($ancienne, 'L\'adresse e-mail de ton compte a changé', $t, $h);
}

/** lo…@exemple.fr : assez pour reconnaître son adresse, pas assez pour la donner à quelqu'un d'autre. */
function masquer_email(string $email): string
{
    [$avant, $apres] = array_pad(explode('@', $email, 2), 2, '');
    return mb_substr($avant, 0, 2) . '…@' . $apres;
}

/* ---------- les achats (29/12/2026) ---------- */

/** Pour l'équipe : un e-mail à l'adresse contact, quand quelqu'un doit faire quelque chose. */
function courriel_equipe(string $titre, array $paragraphes, ?string $bouton = null, ?string $lien = null): bool
{
    [$t, $h] = gabarit_courriel($titre, $paragraphes, $bouton, $lien, 'Envoyé par le site à l\'équipe.');
    return envoyer_courriel((string) reglage('contact'), $titre, $t, $h);
}

/** Ce qui est ouvert, et la suite des paiements, en une ou deux phrases. */
function achat_resume(array $a): array
{
    $o = offre((string) $a['offre']);
    $p = ['Tu as pris : ' . ($o['nom'] ?? '') . ', ' . ($a['facon'] === 'deux' ? 'en 2 fois.' : 'en une fois.')];
    if (!achat_complet($a)) {
        $p[] = 'Avec ce premier paiement, tu as la première moitié des modules' . (($o['formule'] ?? '') === 'mentorat' ? ' et les appels de ta classe' : '') . '. Les ' . euros(achat_reste($a)) . ' qui restent sont prélevés'
            . ($a['prochain_le'] !== null ? ' le ' . date_fr((int) $a['prochain_le']) : ' 30 jours après l\'achat') . ', et tout le reste s\'ouvre à ce moment-là.' . (solde_possible() ? ' Tu peux aussi les payer quand tu veux depuis ton espace, pour tout ouvrir tout de suite.' : '');
    }
    return $p;
}

function courriel_achat_invitation(array $a, string $lien): bool
{
    [$t, $h] = gabarit_courriel(
        'Merci ! Crée ton compte',
        array_merge(['Ton paiement est bien arrivé.'], achat_resume($a), ['Il reste une étape : créer ton compte, avec l\'adresse que tu veux.', 'Ouvre ce lien sur l\'ordinateur ou le téléphone où tu regarderas tes vidéos : ton compte marchera seulement sur cet appareil.']),
        'Créer mon compte',
        $lien,
        'Ce lien est personnel : il marche une seule fois, pendant ' . duree_lisible((int) reglage('invitation_achat_jours') * 1440) . '. Tu as déjà un compte ? Connecte-toi d\'abord, puis ouvre ce lien.'
    );
    return envoyer_courriel((string) $a['email'], 'Ton accès à ' . reglage('nom'), $t, $h);
}

function courriel_achat_ouvert(array $compte, array $a): bool
{
    [$t, $h] = gabarit_courriel('Ton accès est ouvert', array_merge(['Merci ' . $compte['prenom'] . ', ton paiement est bien arrivé.'], achat_resume($a)), 'Aller à mon espace', url_site('/espace'));
    return envoyer_courriel((string) $compte['email'], 'Ton accès est ouvert', $t, $h);
}

function courriel_achat_complet(string $email, string $prenom, array $a): bool
{
    $p = [($prenom !== '' ? 'Merci ' . $prenom . ', t' : 'T') . 'on 2e paiement est bien arrivé : tous tes modules sont ouverts, à vie.'];
    if ($a['solde_le'] !== null) $p[] = 'Le prélèvement prévu est annulé, tu ne paieras rien de plus. Whop t\'envoie aussi un e-mail d\'annulation : il parle de ce prélèvement, pas de ta formation.';
    [$t, $h] = gabarit_courriel('Tout est payé, tout est ouvert', $p, 'Continuer ma formation', url_site('/espace'));
    return envoyer_courriel($email, 'Tout est ouvert', $t, $h);
}

function courriel_achat_refuse(string $email, string $prenom, array $a): bool
{
    $mentorat = (offre((string) $a['offre'])['formule'] ?? '') === 'mentorat';
    [$t, $h] = gabarit_courriel(
        'Ton 2e paiement n\'est pas passé',
        [($prenom !== '' ? $prenom . ', t' : 'T') . 'a banque a refusé les ' . euros(achat_reste($a)) . ' qui restent. Ça arrive : une carte expirée, un plafond atteint.',
         'Tu gardes la première moitié des modules. La suite s\'ouvre dès que le paiement passe : ' . (solde_possible() ? 'tu peux le refaire avec une autre carte depuis ton espace.' : 'sur Whop, choisis ta formation, change ta carte avec « Update payment method », puis relance le paiement.') . ($mentorat ? ' Les appels et les replays restent ouverts jusqu\'au ' . date_fr((int) achat_fin_appels($a), true) . ', le temps de régler ça.' : '')],
        solde_possible() ? 'Payer le reste' : 'Changer ma carte sur Whop',
        !solde_possible() ? lien_regler($a) : url_site($a['compte_id'] !== null ? '/solde?a=' . (int) $a['id'] : '/espace'),
        'Whop réessaie aussi tout seul dans les jours qui viennent. Un souci pour payer ? Réponds à cet e-mail, on trouvera une solution.'
    );
    return envoyer_courriel($email, 'Ton 2e paiement n\'est pas passé', $t, $h);
}

/** La confirmation écrite de la demande d'ouverture immédiate (code de la consommation, article L221-28, 13°). */
function courriel_achat_accord(array $compte, array $a): bool
{
    [$t, $h] = gabarit_courriel(
        'Tes vidéos sont ouvertes',
        ['Bonjour ' . $compte['prenom'] . ',', 'Le ' . date_fr((int) $a['accord_le'], true) . ', tu as demandé l\'ouverture de tes vidéos tout de suite (' . (offre((string) $a['offre'])['nom'] ?? '') . '), et tu as reconnu que tu ne pourrais plus te rétracter pour elles.', 'Garde cet e-mail : c\'est la confirmation de ta demande.'],
        'Commencer',
        url_site('/espace')
    );
    return envoyer_courriel((string) $compte['email'], 'Confirmation : tes vidéos sont ouvertes', $t, $h);
}

/** L'accusé d'une rétractation : ce qu'elle dit, la date et l'heure (article L221-21). Et un message à l'équipe, qui rembourse. */
function courriel_retractation(array $v, int $quand, ?array $compte): bool
{
    $lignes = 'Nom : ' . $v['nom'] . "\nE-mail : " . $v['email'] . "\nAchat : " . $v['achat'] . "\nReçue le : " . date_fr($quand, true) . ' (heure de Paris)';
    courriel_equipe('Une rétractation à traiter', [$lignes, $compte !== null ? 'Envoyée depuis son compte (' . $compte['email'] . ').' : 'Envoyée sans être connecté : vérifie que l\'adresse est bien celle de l\'achat.',
        'À vérifier dans « Paiements » : moins de 14 jours, et vidéos pas ouvertes à sa demande. Si oui, rembourse sur Whop sous 14 jours ; l\'accès se ferme tout seul.'], 'Voir les paiements', url_site('/admin/paiement'));
    [$t, $h] = gabarit_courriel('Ta demande de rétractation est enregistrée', [$lignes, 'Garde cet e-mail : c\'est la preuve de ta demande. Si ton droit court encore, tu es remboursé sous 14 jours, par le même moyen de paiement.']);
    return envoyer_courriel(normaliser_email($v['email']), 'Accusé de réception de ta rétractation', $t, $h);
}
