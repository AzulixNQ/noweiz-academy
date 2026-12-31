<?php
declare(strict_types=1);

/* Les paiements (29/12/2026). La vente se fait sur la page de paiement de Whop (compte « Noweiz Academy » de Nojah) ; Whop prévient
   ensuite le site (/whop), et l'accès s'ouvre tout seul.

   Les règles, décidées par Louis le 29/12/2026 :
   - en une fois, ou en 2 fois à 30 jours d'écart au-dessus de 500 € ;
   - en 2 fois : la première moitié des modules s'ouvre au premier paiement, la suite au second (Weizix, 30/12 ; avant : le module 1) ;
   - l'élève peut payer le reste quand il veut (/solde) : tout s'ouvre, et le prélèvement prévu est annulé chez Whop. Il faut la clé
     d'API de Whop : tant qu'elle n'est pas collée, on vend quand même et ce choix n'est proposé nulle part (30/12/2026) ;
   - mentorat en 2 fois : il suit les appels en attendant ; second paiement refusé : appels et replays se ferment après 3 jours ;
   - les vidéos s'ouvrent quand l'élève le demande (il renonce alors à ses 14 jours pour elles), sinon au bout de 14 jours. Depuis le
     31/12, il le demande d'une case en créant son compte ; s'il ne la coche pas, l'encadré de son espace le lui propose.

   Un achat (table achats) garde l'offre, les paiements reçus et le compte de l'élève. Une inscription dans une classe pointe vers
   son achat : c'est lui qui dit ce qui est ouvert. Une inscription sans achat (invitation, équipe) n'est jamais limitée.

   Whop peut envoyer deux fois le même message, ou dans le désordre : chaque fonction donne le même résultat si on la rejoue. */

const JOUR = 86400;

/* ---------- les offres ---------- */

function offre(string $cle): ?array
{
    $o = ((array) reglage('paiement'))[$cle] ?? null;
    if (!is_array($o) || !preg_match('/^(video|mentorat)-(of|ict|pack)$/', $cle, $m)) return null;
    return $o + ['cle' => $cle, 'formule' => $m[1], 'parcours' => $m[2] === 'pack' ? ['of', 'ict'] : [$m[2]]];
}

/** L'offre et la façon de payer d'un plan Whop : ['video-of', 'une' | 'deux' | 'solde'], ou null s'il n'est pas à nous. */
function offre_du_plan(string $plan): ?array
{
    if ($plan === '') return null;
    foreach ((array) reglage('paiement') as $cle => $o) {
        foreach (['une', 'deux'] as $f) if (($o[$f][0] ?? '') === $plan) return [(string) $cle, $f];
        if (($o['solde'] ?? '') === $plan) return [(string) $cle, 'solde'];
    }
    return null;
}

/** Le lien de paiement d'une offre (« une » ou « deux »), ou '' s'il n'existe pas. */
function lien_paiement(string $cle, string $facon): string
{
    $id = (string) (offre($cle)[$facon][1] ?? '');
    return preg_match('/^ch_[A-Za-z0-9]+$/', $id) ? 'https://whop.com/checkout/' . $id . '/' : '';
}

/** Ce qui empêche encore de vendre, en clair. Vide : les boutons de paiement s'affichent. */
function vente_manque(): array
{
    $o = (string) reglage('ouverture');
    $m = [];
    if ($o === '' || time() < (int) strtotime($o)) $m[] = 'La date d\'ouverture : ' . ouverture_txt() . '.';
    // Sans ce code, un élève paierait sans que son accès s'ouvre. La clé d'API, elle, est facultative (30/12/2026) : voir solde_possible().
    $c = whop_codes();
    if (empty($c['secret'])) $m[] = 'Le secret du webhook, à coller plus bas.';
    // La loi demande que l'acheteur sache à qui il achète (et les conditions de vente le promettent).
    $manque = [];
    if (reglage('editeur.complet') !== true || trim((string) reglage('editeur.nom', '')) === '') $manque[] = 'nom complet';
    if (reglage('editeur.complet') !== true || trim((string) reglage('editeur.adresse', '')) === '') $manque[] = 'adresse postale';
    if (trim((string) reglage('editeur.immatriculation', '')) === '') $manque[] = 'numéro SIREN';
    if ($manque !== []) $m[] = 'Les informations du vendeur, dans les mentions légales : ' . implode(', ', $manque) . '. La loi les demande pour vendre.';
    return $m;
}

/** Payer le reste en avance depuis l'espace : il faut la clé d'API de Whop (préparer ce paiement, puis annuler le prélèvement prévu). */
function solde_possible(): bool
{
    static $v = null;
    return $v ?? ($v = !empty(whop_codes()['cle']));
}

/** Où régler un 2e paiement refusé : la page du site avec la clé, sinon les abonnements de l'élève chez Whop (changer de carte, réessayer). */
function lien_regler(array $a): string
{
    return solde_possible() ? '/solde?a=' . (int) $a['id'] : 'https://whop.com/@me/settings/memberships';
}

function vente_ouverte(): bool
{
    static $v = null;
    return $v ?? ($v = vente_manque() === []);
}

function euros(float $n): string
{
    return number_format($n, 2, ',', "\u{202F}") . "\u{00A0}€";
}

/* ---------- les achats ---------- */

function achat_par_id(int $id): ?array
{
    return ligne('SELECT * FROM achats WHERE id = ?', [$id]);
}

function achat_par_adhesion(string $adhesion): ?array
{
    return $adhesion === '' ? null : ligne('SELECT * FROM achats WHERE adhesion = ?', [$adhesion]);
}

function achat_complet(array $a): bool
{
    return achat_payes($a) >= (int) $a['requis'];
}

/** Combien de paiements comptent : les échéances non remboursées, et le reste payé en avance. */
function achat_payes(array $a): int
{
    return (int) $a['payes'] + ($a['solde_le'] !== null ? 1 : 0);
}

/** Ce qu'il reste à payer, en euros (0 si tout est payé). */
function achat_reste(array $a): float
{
    if (achat_complet($a)) return 0.0;
    return round(((int) $a['requis'] - achat_payes($a)) * (float) (offre((string) $a['offre'])['echeance'] ?? 0), 2);
}

/** Quand les vidéos s'ouvrent toutes seules, si l'élève ne demande rien : la fin de son délai pour changer d'avis. */
function achat_fin_delai(array $a): int
{
    return (int) $a['cree_le'] + (int) reglage('retractation_jours', 14) * JOUR;
}

/** Ce qui limite les vidéos d'un achat : 'accord' (pas encore demandées), 'paiement' (la première moitié), ou null (tout est ouvert). */
function achat_limite(?array $a): ?string
{
    if ($a === null) return null;
    if ($a['accord_le'] === null && time() < achat_fin_delai($a)) return 'accord';
    return achat_complet($a) ? null : 'paiement';
}

/** Le jour où les appels et les replays se ferment, ou null si aucun paiement n'est en retard. */
function achat_fin_appels(?array $a): ?int
{
    if ($a === null || $a['refuse_le'] === null || achat_complet($a)) return null;
    return (int) $a['refuse_le'] + (int) reglage('refus_jours', 3) * JOUR;
}

function appels_fermes(?array $cohorte): bool
{
    $fin = achat_fin_appels($cohorte['achat'] ?? null);
    return $fin !== null && time() >= $fin;
}

/** Les achats en cours d'un compte. */
function achats_compte(int $compte_id): array
{
    return lignes("SELECT * FROM achats WHERE compte_id = ? AND statut = 'actif' ORDER BY id DESC", [$compte_id]);
}

/* ---------- ouvrir l'accès ---------- */

/** La prochaine classe de mentorat d'un parcours qui a encore de la place (ou celle partie il y a moins de 14 jours) ; 0 s'il n'y en a pas. */
function classe_mentorat(int $parcours_id): int
{
    $libre = "(SELECT COUNT(*) FROM inscriptions i WHERE i.cohorte_id = c.id) < c.places";
    $base = "SELECT c.id FROM cohortes c WHERE c.parcours_id = ? AND c.formule = 'mentorat' AND c.essai = 0 AND $libre";
    $id = (int) valeur("$base AND c.debut > CAST(? AS " . (pilote() === 'mysql' ? 'SIGNED' : 'INTEGER') . ') ORDER BY c.debut, c.id LIMIT 1', [$parcours_id, time()]);
    if ($id > 0) return $id;
    return (int) valeur("$base AND c.debut > CAST(? AS " . (pilote() === 'mysql' ? 'SIGNED' : 'INTEGER') . ') ORDER BY c.debut DESC, c.id DESC LIMIT 1', [$parcours_id, time() - 14 * JOUR]);
}

/**
 * Relie un achat à un compte et l'inscrit dans ses classes. Renvoie les parcours du mentorat sans classe où l'inscrire (les vidéos
 * s'ouvrent quand même, l'équipe le met dans une classe ensuite).
 */
function achat_rattacher(array $a, int $compte_id): array
{
    $o = offre((string) $a['offre']);
    if ($o === null) throw new RuntimeException('Achat ' . $a['id'] . ' : offre inconnue.');
    requete('UPDATE achats SET compte_id = ? WHERE id = ?', [$compte_id, $a['id']]);
    $sans_classe = [];
    foreach ($o['parcours'] as $cle) {
        $p = ligne('SELECT id, nom FROM parcours WHERE cle = ?', [$cle]);
        if ($p === null) continue;
        $classe = $o['formule'] === 'mentorat' ? classe_mentorat((int) $p['id']) : 0;
        if ($o['formule'] === 'mentorat' && $classe === 0) $sans_classe[] = (string) $p['nom'];
        inscrire_achat($compte_id, $classe ?: classe_videos((int) $p['id']), (int) $a['id']);
    }
    return $sans_classe;
}

/** Inscrit un compte dans une classe avec son achat. Déjà inscrit : on garde ce qui ouvre le plus. */
function inscrire_achat(int $compte_id, int $cohorte_id, int $achat_id): void
{
    $i = ligne('SELECT id, achat_id FROM inscriptions WHERE compte_id = ? AND cohorte_id = ?', [$compte_id, $cohorte_id]);
    if ($i === null) {
        requete('INSERT INTO inscriptions (compte_id, cohorte_id, cree_le, achat_id) VALUES (?, ?, ?, ?)', [$compte_id, $cohorte_id, time(), $achat_id]);
        return;
    }
    if ($i['achat_id'] === null || (int) $i['achat_id'] === $achat_id) return;      // accès offert par l'équipe : rien à limiter
    $avant = achat_par_id((int) $i['achat_id']);
    if ($avant === null || $avant['statut'] !== 'actif' || !achat_complet($avant)) requete('UPDATE inscriptions SET achat_id = ? WHERE id = ?', [$achat_id, $i['id']]);
}

/** L'achat d'un élève qui couvre cette classe : quand l'équipe le range à la main dans une classe, ses paiements continuent de compter. */
function achat_pour_classe(int $compte_id, int $cohorte_id): ?int
{
    $c = cohorte_par_id($cohorte_id);
    if ($c === null) return null;
    foreach (achats_compte($compte_id) as $a) {
        $o = offre((string) $a['offre']);
        if ($o !== null && $o['formule'] === ($c['formule'] ?? 'mentorat') && in_array($c['parcours_cle'], $o['parcours'], true)) return (int) $a['id'];
    }
    return null;
}

/** Le lien « crée ton compte » d'un achat. Un seul valable à la fois. */
function achat_lien(array $a): string
{
    requete("DELETE FROM liens WHERE type = 'invitation' AND achat_id = ? AND utilise_le IS NULL", [$a['id']]);
    $jeton = creer_lien('invitation', (int) reglage('invitation_achat_jours', 180) * JOUR, null, 'eleve', 'Achat : ' . (offre((string) $a['offre'])['nom'] ?? $a['offre']));
    requete('UPDATE liens SET achat_id = ? WHERE jeton = ?', [$a['id'], empreinte($jeton)]);
    return url_site('/inscription?invitation=' . $jeton);
}

/** Le site a reçu un premier paiement : on ouvre l'accès si un compte a cette adresse, sinon on envoie de quoi en créer un. */
function achat_accueillir(array $a): void
{
    $compte = compte_par_email((string) $a['email']);
    if ($compte !== null) {
        bloc_debut();
        try { $sans = achat_rattacher($a, (int) $compte['id']); bloc_fin(); } catch (Throwable $e) { bloc_annuler(); throw $e; }
        courriel_achat_ouvert($compte, achat_par_id((int) $a['id']));
        prevenir_sans_classe($sans, $compte, $a);
        return;
    }
    if ($a['email'] === '') { courriel_equipe('Un achat sans adresse e-mail', ['Whop n\'a pas donné l\'adresse de l\'acheteur (achat ' . $a['id'] . ', ' . $a['adhesion'] . '). Retrouve-le sur Whop, puis envoie-lui une invitation depuis « Paiements ».']); return; }
    courriel_achat_invitation($a, achat_lien($a));
}

function prevenir_sans_classe(array $sans, array $compte, array $a): void
{
    if ($sans === []) return;
    courriel_equipe('Mentorat : un élève à mettre dans une classe', [
        $compte['prenom'] . ' (' . $compte['email'] . ') a pris « ' . (offre((string) $a['offre'])['nom'] ?? $a['offre']) . ' », mais aucune classe n\'est prévue en ' . implode(' et en ', $sans) . '.',
        'Ses vidéos sont ouvertes. Crée la classe dans « Espace formateur », puis inscris-le dedans.',
    ], 'Ouvrir l\'espace formateur', url_site('/formateur'));
}

/* ---------- les messages de Whop ---------- */

/** Le message est-il bien signé par Whop ? Signature HMAC-SHA256 de « id.heure.corps » avec le secret entier (ws_…), 5 minutes au plus. */
function whop_signe(string $secret, string $id, string $heure, string $signatures, string $corps): bool
{
    if ($secret === '' || $id === '' || !ctype_digit($heure) || abs(time() - (int) $heure) > 300) return false;
    $attendu = base64_encode(hash_hmac('sha256', $id . '.' . $heure . '.' . $corps, $secret, true));
    foreach (explode(' ', $signatures) as $s) if (strncmp($s, 'v1,', 3) === 0 && hash_equals($attendu, substr($s, 3))) return true;
    return false;
}

/** Traite un message déjà vérifié. Une erreur remonte : le site répond alors « 500 » et Whop réessaie pendant 3 jours. */
function whop_traiter(array $m): void
{
    $d = is_array($m['data'] ?? null) ? $m['data'] : [];
    $compte = (string) ($m['account_id'] ?? ($m['company_id'] ?? ($d['account_id'] ?? ($d['account']['id'] ?? ''))));
    if ($compte !== (string) reglage('whop.compte')) return;
    switch ((string) ($m['type'] ?? '')) {
        case 'payment.succeeded': whop_paiement($d); break;
        case 'payment.failed': whop_refus($d); break;
        case 'membership.activated':
        case 'membership.updated': whop_adhesion($d); break;
        case 'refund.created':
        case 'refund.updated': whop_remboursement($d); break;
        case 'dispute.created': whop_litige($d); break;
    }
}

function whop_montant($v): float
{
    return is_array($v) ? (float) ($v['amount'] ?? 0) : (float) ($v ?? 0);
}

function whop_date($v): ?int
{
    $t = is_string($v) ? strtotime($v) : false;
    return $t === false ? null : $t;
}

function whop_plan(array $d): string
{
    return (string) ($d['variant_id'] ?? ($d['plan_id'] ?? ($d['plan']['id'] ?? ($d['variant']['id'] ?? ''))));
}

/** Un paiement reçu : le premier crée l'achat, le second (ou le solde) ouvre tout. */
function whop_paiement(array $d): void
{
    $quoi = offre_du_plan(whop_plan($d));
    $pid = (string) ($d['id'] ?? '');
    $appel = appel_du_plan(whop_plan($d));          // 31/12 : un appel seul avec un formateur (app/appels.php)
    if ($appel !== null && $pid !== '') {
        rdv_paiement($appel, $pid, normaliser_email((string) ($d['customer_email'] ?? ($d['user']['email'] ?? ''))), whop_montant($d['total'] ?? null), whop_date($d['paid_at'] ?? null) ?? time());
        return;
    }
    if ($quoi === null || $pid === '') return;
    [$cle, $facon] = $quoi;
    $adhesion = (string) ($d['membership_id'] ?? ($d['membership']['id'] ?? ''));
    $email = normaliser_email((string) ($d['customer_email'] ?? ($d['user']['email'] ?? '')));
    $montant = whop_montant($d['total'] ?? null);
    $quand = whop_date($d['paid_at'] ?? null) ?? time();
    $nouveau = false; $fini = false; $trop = false; $orphelin = false; $a = null;

    bloc_debut();
    try {
        $deja = ligne('SELECT * FROM paiements WHERE id = ?', [$pid]);
        if ($deja !== null) {
            $a = achat_par_id((int) $deja['achat_id']);
        } elseif ($facon === 'solde') {
            $a = achat_du_solde($d, $cle, $email);
            if ($a === null) $orphelin = true;
            else {
                requete("INSERT INTO paiements (id, achat_id, genre, montant, paye_le) VALUES (?, ?, 'solde', ?, ?)", [$pid, $a['id'], $montant, $quand]);
                $trop = achat_complet($a);
                $fini = !$trop;
                if (!$trop) requete('UPDATE achats SET solde_le = ?, refuse_le = NULL, a_annuler = ? WHERE id = ?', [$quand, $a['adhesion'] !== null ? 1 : 0, $a['id']]);
            }
        } else {
            $a = achat_par_adhesion($adhesion);
            if ($a === null) {
                requete('INSERT INTO achats (offre, facon, adhesion, email, requis, payes, cree_le) VALUES (?, ?, ?, ?, ?, 0, ?)',
                    [$cle, $facon, $adhesion !== '' ? $adhesion : null, $email, $facon === 'deux' ? 2 : 1, $quand]);
                $a = achat_par_id((int) base()->lastInsertId());
                $nouveau = true;
            }
            $avant = achat_complet($a);
            requete("INSERT INTO paiements (id, achat_id, genre, montant, paye_le) VALUES (?, ?, 'echeance', ?, ?)", [$pid, $a['id'], $montant, $quand]);
            requete("UPDATE achats SET payes = (SELECT COUNT(*) FROM paiements p WHERE p.achat_id = achats.id AND p.genre = 'echeance' AND p.rembourse_le IS NULL), refuse_le = NULL WHERE id = ?", [$a['id']]);
            if ($nouveau && $facon === 'deux') requete('UPDATE achats SET prochain_le = ? WHERE id = ?', [$quand + 30 * JOUR, $a['id']]);
            $trop = $avant;
            $fini = !$avant && !$nouveau && achat_complet(achat_par_id((int) $a['id']));
        }
        bloc_fin();
    } catch (Throwable $e) {
        bloc_annuler();
        throw $e;
    }

    if ($orphelin) {
        // On le note pour ne pas prévenir deux fois, puis l'équipe s'en occupe.
        if (noter_une_fois('solde-' . $pid)) courriel_equipe('Un « reste à payer » sans achat', ['Un paiement de ' . euros($montant) . ' est arrivé (' . $email . ', ' . $pid . '), mais le site ne retrouve pas l\'achat de départ.', 'Regarde sur Whop, puis ouvre l\'accès à la main ou rembourse-le.']);
        return;
    }
    $a = achat_par_id((int) $a['id']);
    if ($trop) courriel_equipe('À rembourser : un paiement en trop', [$a['email'] . ' avait déjà tout payé, et Whop a encaissé ' . euros($montant) . ' de plus (' . $pid . ').', 'Rembourse ce paiement depuis Whop.']);
    if ($a['compte_id'] === null && $a['statut'] === 'actif' && !deja_fait('accueil-' . $a['id'])) { achat_accueillir($a); noter_une_fois('accueil-' . $a['id']); }
    if ($fini) {
        $c = $a['compte_id'] !== null ? compte_par_id((int) $a['compte_id']) : null;
        courriel_achat_complet($c['email'] ?? (string) $a['email'], (string) ($c['prenom'] ?? ''), $a);
    }
    achat_annuler_prelevement($a);
}

/** L'achat que ce solde vient compléter : celui noté dans le lien de paiement, sinon le seul achat en attente à cette adresse. */
function achat_du_solde(array $d, string $cle, string $email): ?array
{
    $id = (string) ($d['metadata']['achat'] ?? '');
    if (ctype_digit($id)) {
        $a = achat_par_id((int) $id);
        if ($a !== null && $a['offre'] === $cle) return $a;
    }
    $l = array_values(array_filter(lignes("SELECT * FROM achats WHERE offre = ? AND email = ? AND statut = 'actif'", [$cle, $email]), static fn($a) => !achat_complet($a)));
    return count($l) === 1 ? $l[0] : null;
}

/** Le reste est payé : on arrête le second prélèvement chez Whop. Une panne remonte, pour que Whop renvoie son message et qu'on réessaie. */
function achat_annuler_prelevement(array $a): void
{
    if ((int) $a['a_annuler'] !== 1 || $a['adhesion'] === null) return;
    $m = whop_api('GET', '/memberships/' . rawurlencode((string) $a['adhesion']));
    if (!in_array((string) ($m['status'] ?? ''), ['canceled', 'expired', 'completed'], true)) {
        $m = whop_api('POST', '/memberships/' . rawurlencode((string) $a['adhesion']) . '/cancel', ['cancel_at_period_end' => false, 'reason' => 'Le reste a ete paye en avance (achat ' . $a['id'] . ')']);
        if (!in_array((string) ($m['status'] ?? ''), ['canceled', 'expired', 'completed'], true)) throw new RuntimeException('Whop n\'a pas annulé le prélèvement de l\'achat ' . $a['id'] . '.');
    }
    requete('UPDATE achats SET a_annuler = 0, annule_le = ?, prochain_le = NULL WHERE id = ?', [time(), $a['id']]);
}

/** Le second paiement est refusé. */
function whop_refus(array $d): void
{
    $a = achat_par_adhesion((string) ($d['membership_id'] ?? ($d['membership']['id'] ?? '')));
    if ($a !== null) achat_refuser($a);
}

function achat_refuser(array $a): void
{
    if (achat_complet($a) || $a['refuse_le'] !== null || $a['statut'] !== 'actif' || $a['facon'] !== 'deux') return;
    if (requete('UPDATE achats SET refuse_le = ? WHERE id = ? AND refuse_le IS NULL', [time(), $a['id']])->rowCount() !== 1) return;
    $a = achat_par_id((int) $a['id']);
    $c = $a['compte_id'] !== null ? compte_par_id((int) $a['compte_id']) : null;
    courriel_achat_refuse($c['email'] ?? (string) $a['email'], (string) ($c['prenom'] ?? ''), $a);
    if ((offre((string) $a['offre'])['formule'] ?? '') === 'mentorat') {
        courriel_equipe('Mentorat : un 2e paiement refusé', [
            ($c['prenom'] ?? 'Un élève') . ' (' . ($c['email'] ?? $a['email']) . ($c !== null && $c['discord'] !== null ? ', Discord : ' . $c['discord'] : '') . ') n\'a pas pu payer son 2e paiement. On lui a écrit.',
            'Sans règlement, ses appels et ses replays se ferment sur le site le ' . date_fr((int) achat_fin_appels($a)) . '. Ce jour-là, retire-lui aussi le salon Discord de la classe : le site ne peut pas le faire.',
        ], 'Voir les paiements', url_site('/admin/paiement'));
    }
}

/** L'abonnement « en 2 fois » a bougé : la date du prochain prélèvement, ou un retard. */
function whop_adhesion(array $d): void
{
    $a = achat_par_adhesion((string) ($d['id'] ?? ''));
    if ($a === null || $a['facon'] !== 'deux' || achat_complet($a)) return;
    $statut = (string) ($d['status'] ?? '');
    if (in_array($statut, ['past_due', 'canceled', 'expired', 'unresolved'], true)) { achat_refuser($a); return; }
    $fin = whop_date($d['current_period_end'] ?? null);
    if ($statut === 'active' && $fin !== null && $fin > time()) requete('UPDATE achats SET prochain_le = ? WHERE id = ?', [$fin, $a['id']]);
}

/** Un remboursement. Tout est remboursé : l'accès se ferme. L'équipe est prévenue dans tous les cas. */
function whop_remboursement(array $d): void
{
    if ((string) ($d['status'] ?? '') !== 'succeeded') return;
    if (rdv_remboursement((string) ($d['payment']['id'] ?? ($d['payment_id'] ?? '')), whop_montant($d['amount'] ?? null))) return;
    $p = ligne('SELECT * FROM paiements WHERE id = ?', [(string) ($d['payment']['id'] ?? ($d['payment_id'] ?? ''))]);
    if ($p === null || $p['rembourse_le'] !== null) return;
    $rendu = whop_montant($d['amount'] ?? null);
    if ($rendu + 0.01 < (float) $p['montant']) {        // une partie seulement : l'équipe décide
        if (noter_une_fois('rembourse-' . (string) ($d['id'] ?? $p['id']))) courriel_equipe('Un remboursement partiel', [euros($rendu) . ' rendus sur ' . euros((float) $p['montant']) . ' (' . $p['id'] . '). L\'accès de l\'élève n\'a pas changé.'], 'Voir les paiements', url_site('/admin/paiement'));
        return;
    }
    requete('UPDATE paiements SET rembourse_le = ? WHERE id = ?', [time(), $p['id']]);
    requete("UPDATE achats SET payes = (SELECT COUNT(*) FROM paiements p WHERE p.achat_id = achats.id AND p.genre = 'echeance' AND p.rembourse_le IS NULL)" . ($p['genre'] === 'solde' ? ', solde_le = NULL' : '') . ' WHERE id = ?', [$p['achat_id']]);
    $reste = (int) valeur('SELECT COUNT(*) FROM paiements WHERE achat_id = ? AND rembourse_le IS NULL', [$p['achat_id']]);
    if ($reste === 0) requete("UPDATE achats SET statut = 'rembourse', refuse_le = NULL WHERE id = ?", [$p['achat_id']]);
    $a = achat_par_id((int) $p['achat_id']);
    courriel_equipe('Un paiement remboursé', [$a['email'] . ' : ' . euros($rendu) . ' rendus (' . (offre((string) $a['offre'])['nom'] ?? $a['offre']) . ').', $reste === 0 ? 'Son accès est fermé.' : 'Il lui reste ' . $reste . ' paiement non remboursé : son accès est limité à la première moitié des modules.'], 'Voir les paiements', url_site('/admin/paiement'));
}

function whop_litige(array $d): void
{
    $rdv = ligne('SELECT * FROM rendezvous WHERE paiement_id = ?', [(string) ($d['payment']['id'] ?? ($d['payment_id'] ?? ''))]);
    if ($rdv !== null) {
        if (noter_une_fois('litige-' . (string) ($d['id'] ?? $rdv['paiement_id']))) courriel_equipe('Un appel contesté', [$rdv['email'] . ' conteste auprès de sa banque un appel de ' . euros((float) $rdv['montant']) . '.', 'Réponds sur Whop, dans les délais indiqués.'], 'Voir les appels', url_site('/formateur/appels?p=' . (int) $rdv['parcours_id']));
        return;
    }
    $p = ligne('SELECT * FROM paiements WHERE id = ?', [(string) ($d['payment']['id'] ?? ($d['payment_id'] ?? ''))]);
    if ($p === null || !noter_une_fois('litige-' . (string) ($d['id'] ?? $p['id']))) return;
    $a = achat_par_id((int) $p['achat_id']);
    courriel_equipe('Un paiement contesté', [$a['email'] . ' conteste un paiement de ' . euros((float) $p['montant']) . ' auprès de sa banque.', 'Réponds sur Whop, dans les délais indiqués. Tu peux suspendre son accès depuis « Paiements ».'], 'Voir les paiements', url_site('/admin/paiement'));
}

function deja_fait(string $cle): bool
{
    return (bool) valeur('SELECT 1 FROM messages_whop WHERE id = ?', ['fait:' . $cle]);
}

/** Vrai la première fois seulement : pour n'envoyer un e-mail qu'une fois, même si Whop répète son message. */
function noter_une_fois(string $cle): bool
{
    try {
        requete('INSERT INTO messages_whop (id, genre, recu_le, traite_le) VALUES (?, ?, ?, ?)', ['fait:' . $cle, 'fait', time(), time()]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/* ---------- les deux codes de Whop ---------- */

/* Collés par l'administrateur sur /admin/paiement, gardés chiffrés (même clé que le mot de passe de la boîte e-mail), jamais réaffichés :
   « secret » vérifie les messages de Whop (obligatoire pour vendre) ; « cle », facultative, sert à préparer le paiement du reste et à annuler le prélèvement prévu. */

function whop_codes(): array
{
    $v = valeur("SELECT valeur FROM reglages WHERE cle = 'whop'");
    $d = is_string($v) ? json_decode($v, true) : null;
    return is_array($d) ? $d : [];
}

function whop_code(string $nom): string
{
    $c = (string) (whop_codes()[$nom] ?? '');
    return $c === '' ? '' : (string) smtp_dechiffrer($c);
}

function whop_garder(string $nom, string $clair): void
{
    $d = whop_codes();
    $d[$nom] = smtp_chiffrer($clair);
    $d[$nom . '_le'] = time();
    $j = (string) json_encode($d);
    if (valeur("SELECT 1 FROM reglages WHERE cle = 'whop'")) requete("UPDATE reglages SET valeur = ? WHERE cle = 'whop'", [$j]);
    else requete("INSERT INTO reglages (cle, valeur) VALUES ('whop', ?)", [$j]);
}

/** Un appel à Whop. Renvoie la réponse décodée ; une erreur ou un refus remonte (jamais la clé dans le message). */
function whop_api(string $methode, string $chemin, ?array $corps = null, ?string $cle = null): array
{
    $cle = $cle ?? whop_code('cle');
    if ($cle === '') throw new RuntimeException('La clé Whop n\'est pas branchée (/admin/paiement).');
    $h = curl_init(rtrim((string) reglage('whop.api'), '/') . $chemin);
    $en_tetes = ['Authorization: Bearer ' . $cle, 'Accept: application/json', 'Api-Version-Date: ' . reglage('whop.version')];
    if ($corps !== null) $en_tetes[] = 'Content-Type: application/json';
    curl_setopt_array($h, [
        CURLOPT_CUSTOMREQUEST => $methode, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6, CURLOPT_HTTPHEADER => $en_tetes,
    ] + ($corps !== null ? [CURLOPT_POSTFIELDS => (string) json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)] : []));
    $r = curl_exec($h);
    $code = (int) curl_getinfo($h, CURLINFO_RESPONSE_CODE);
    curl_close($h);
    $j = is_string($r) ? json_decode($r, true) : null;
    if ($code < 200 || $code >= 300 || !is_array($j)) throw new RuntimeException('Whop a répondu ' . $code . ' à ' . $methode . ' ' . preg_replace('/\?.*/', '', $chemin) . '.');
    return $j;
}

/** Le lien de paiement du reste, préparé pour cet achat (gardé un jour). */
function achat_lien_solde(array $a): string
{
    if ((string) ($a['solde_lien'] ?? '') !== '' && (int) $a['solde_lien_le'] > time() - JOUR) return (string) $a['solde_lien'];
    $plan = (string) (offre((string) $a['offre'])['solde'] ?? '');
    $r = whop_api('POST', '/checkout_configurations', [
        'account_id' => (string) reglage('whop.compte'), 'variant_id' => $plan,
        'redirect_url' => url_site('/merci?reste=1'), 'metadata' => ['achat' => (string) $a['id'], 'offre' => (string) $a['offre'], 'paiement' => 'solde'],
    ]);
    $lien = (string) ($r['purchase_url'] ?? '');
    if (!preg_match('#^https://whop\.com/#', $lien)) throw new RuntimeException('Whop n\'a pas donné de lien de paiement.');
    requete('UPDATE achats SET solde_lien = ?, solde_lien_le = ? WHERE id = ?', [$lien, time(), $a['id']]);
    return $lien;
}

/* ---------- ce que voit l'élève ---------- */

/** L'encadré du tableau de bord : ouvrir ses vidéos, ou payer le reste. Vide quand il n'y a rien à faire. */
function achat_encadre(?array $a): string
{
    if ($a === null) return '';
    $h = '';
    $limite = achat_limite($a);
    if ($limite === 'accord') {
        $h .= '<section class="box box-wide achat-box" aria-labelledby="ach-ouvrir"><p class="eyebrow">Avant de commencer</p>'
            . '<h2 id="ach-ouvrir">Ouvrir tes vidéos</h2>'
            . '<p class="box-text">Tu as 14 jours après l\'achat pour changer d\'avis et être remboursé. Si tu ouvres tes vidéos maintenant, ce droit s\'arrête pour elles. Sinon, elles s\'ouvrent toutes seules le ' . e(date_fr(achat_fin_delai($a))) . '.</p>'
            . '<form method="post" action="/acces">' . champ_jeton() . '<input type="hidden" name="achat" value="' . (int) $a['id'] . '">'
            . '<label class="achat-accord"><input type="checkbox" name="accord" value="1" required> <span>Je demande l\'ouverture de mes vidéos tout de suite, et je reconnais que je ne pourrai plus me rétracter pour elles.</span></label>'
            . '<button type="submit" class="btn btn-main">Ouvrir mes vidéos</button></form></section>';
    }
    if (achat_complet($a)) return $h;
    $reste = euros(achat_reste($a));
    $mentorat = (offre((string) $a['offre'])['formule'] ?? '') === 'mentorat';
    if ($a['refuse_le'] !== null) {
        $fin = (int) achat_fin_appels($a);
        $h .= '<section class="box box-wide achat-box achat-refus" aria-labelledby="ach-refus"><p class="eyebrow">Ton 2e paiement</p>'
            . '<h2 id="ach-refus">Il n\'est pas passé</h2>'
            . '<p class="box-text">Ta banque a refusé les ' . e($reste) . ' qui restent. La première moitié des modules reste ouverte, la suite attend ce paiement.'
            . ($mentorat ? ' ' . (time() < $fin ? 'Les appels et les replays restent ouverts jusqu\'au ' . e(date_fr($fin, true)) . '.' : 'Les appels et les replays sont fermés jusqu\'au règlement.') : '') . '</p>'
            . (solde_possible()
                ? '<div class="row-act"><a class="btn btn-main m-0" href="' . e(lien_regler($a)) . '">Payer ' . e($reste) . '</a><small>Tout se rouvre dans la minute.</small></div>'
                : '<p class="box-text">Sur Whop, choisis ta formation, change ta carte avec « Update payment method », puis relance le paiement. Whop réessaie aussi tout seul dans les jours qui viennent.</p>'
                    . '<div class="row-act"><a class="btn btn-main m-0" href="' . e(lien_regler($a)) . '" target="_blank" rel="noopener">Changer ma carte sur Whop</a><small>Tout se rouvre dès que c\'est payé.</small></div>') . '</section>';
    } else {
        $h .= '<section class="box box-wide achat-box" aria-labelledby="ach-reste"><p class="eyebrow">Ton paiement en 2 fois</p>'
            . '<h2 id="ach-reste">Il te reste ' . e($reste) . '</h2>'
            . '<p class="box-text">' . ($a['prochain_le'] !== null ? 'Prélèvement prévu le ' . e(date_fr((int) $a['prochain_le'])) . '. ' : '') . 'D\'ici là, tu as la première moitié des modules' . ($mentorat ? ' et les appels de ta classe' : '') . '. Tous les autres modules s\'ouvrent dès que c\'est payé.</p>'
            . (solde_possible() ? '<div class="row-act"><a class="btn btn-main m-0" href="/solde?a=' . (int) $a['id'] . '">Payer le reste maintenant</a><small>Le prélèvement prévu est alors annulé.</small></div>' : '') . '</section>';
    }
    return $h;
}
