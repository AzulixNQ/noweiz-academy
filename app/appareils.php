<?php
declare(strict_types=1);

/* Un seul appareil par élève, débloqué par l'équipe (demande du groupe, 1/01/2027, « faire le HWID »).

   Un site ne peut pas lire le matériel d'un ordinateur : il pose un témoin au hasard dans le navigateur, et la base n'en garde que
   l'empreinte. Le premier appareil où l'élève se connecte devient le sien. Sur un autre, son mot de passe ne suffit pas : sa demande
   arrive à l'équipe (/formateur/appareils), qui débloque le nouvel appareil ; l'ancien est alors fermé. Effacer ses cookies ou
   changer de navigateur compte comme un nouvel appareil. L'équipe (administrateur, formateur) n'est pas limitée.

   Une ligne de la table « appareils » est « actif » (un seul par compte), « attente » (demande à traiter) ou « ancien ». */

const APPAREIL_DUREE = 400 * 86400;       // le plus long qu'un navigateur accepte ; prolongé à chaque connexion

function appareil_limite(array $compte): bool
{
    return (bool) reglage('un_appareil', true) && !in_array($compte['role'], ['admin', 'formateur'], true);
}

/** Le jeton de ce navigateur ; créé s'il n'en a pas encore. */
function appareil_jeton(): string
{
    $j = lire_temoin('appareil');
    if (preg_match('/^[a-f0-9]{64}$/', $j)) return $j;
    $j = bin2hex(random_bytes(32));
    poser_temoin('appareil', $j, APPAREIL_DUREE);
    return $_COOKIE[nom_temoin('appareil')] = $j;
}

/** « Chrome sur Windows » : pour que l'élève et l'équipe s'y retrouvent, rien de plus précis. */
function appareil_nom(?string $ua = null): string
{
    $ua ??= (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $nav = 'Navigateur';
    foreach (['Edg' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari'] as $m => $n) {
        if (str_contains($ua, $m)) { $nav = $n; break; }
    }
    foreach (['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Macintosh' => 'Mac', 'CrOS' => 'Chromebook', 'Linux' => 'Linux'] as $m => $n) {
        if (str_contains($ua, $m)) return $nav . ' sur ' . $n;
    }
    return $nav;
}

function appareil_actif(int $compte_id): ?array
{
    return ligne("SELECT * FROM appareils WHERE compte_id = ? AND statut = 'actif' ORDER BY id DESC LIMIT 1", [$compte_id]);
}

/** Ce navigateur est-il celui du compte ? Un compte sans appareil prend celui-ci. Ne crée aucune demande. */
function appareil_reconnu(array $compte): bool
{
    if (!appareil_limite($compte)) return true;
    $a = appareil_actif((int) $compte['id']);
    if ($a !== null) return hash_equals((string) $a['jeton'], empreinte(appareil_jeton()));
    appareil_prendre((int) $compte['id'], empreinte(appareil_jeton()), appareil_nom());
    return true;
}

/** Cet appareil devient celui du compte ; l'ancien et les autres demandes sont rangés. */
function appareil_prendre(int $compte_id, string $empreinte, string $nom): void
{
    requete("UPDATE appareils SET statut = 'ancien' WHERE compte_id = ? AND statut <> 'ancien'", [$compte_id]);
    if (requete("UPDATE appareils SET statut = 'actif', nom = ?, vu_le = ?, debut_le = ? WHERE compte_id = ? AND jeton = ?", [$nom, time(), time(), $compte_id, $empreinte])->rowCount() === 0) {
        requete("INSERT INTO appareils (compte_id, jeton, nom, statut, cree_le, debut_le, vu_le) VALUES (?, ?, ?, 'actif', ?, ?, ?)", [$compte_id, $empreinte, $nom, time(), time(), time()]);
    }
}

/** À la connexion, mot de passe déjà vérifié. Vrai : il peut entrer. Faux : sa demande est notée et l'équipe est prévenue. */
function appareil_admettre(array $compte): bool
{
    if (!appareil_limite($compte)) return true;
    $id = (int) $compte['id'];
    $jeton = appareil_jeton();
    if (appareil_reconnu($compte)) {
        poser_temoin('appareil', $jeton, APPAREIL_DUREE);
        requete("UPDATE appareils SET vu_le = ?, nom = ? WHERE compte_id = ? AND statut = 'actif'", [time(), appareil_nom(), $id]);
        return true;
    }
    $h = empreinte($jeton);
    $deja = ligne('SELECT * FROM appareils WHERE compte_id = ? AND jeton = ?', [$id, $h]);
    if ($deja !== null && $deja['statut'] === 'attente') {
        requete('UPDATE appareils SET vu_le = ? WHERE id = ?', [time(), $deja['id']]);
        return false;
    }
    if ($deja !== null) requete("UPDATE appareils SET statut = 'attente', nom = ?, vu_le = ?, cree_le = ? WHERE id = ?", [appareil_nom(), time(), time(), $deja['id']]);
    else requete("INSERT INTO appareils (compte_id, jeton, nom, statut, cree_le, vu_le) VALUES (?, ?, ?, 'attente', ?, ?)", [$id, $h, appareil_nom(), time(), time()]);
    // L'équipe reçoit trois e-mails par jour au plus pour un même élève ; la demande, elle, est toujours dans la liste.
    $cle = cle_limite('appareil', (string) $id);
    if (essais($cle, 86400) < 3) {
        noter_essai($cle);
        $a = appareil_actif($id);
        courriel_equipe('Un élève veut changer d\'appareil', array_values(array_filter([
            $compte['prenom'] . ' (' . $compte['email'] . (!empty($compte['discord']) ? ', Discord : ' . $compte['discord'] : '') . ') vient de se connecter sur un nouvel appareil : ' . appareil_nom() . '.',
            $a !== null ? 'Son appareil actuel : ' . $a['nom'] . ', depuis le ' . date_fr((int) $a['debut_le']) . '.' : null,
            'Tant que personne ne le débloque, il ne peut pas entrer sur ce nouvel appareil. Si tu le débloques, l\'ancien est fermé.',
        ])), 'Voir la demande', url_site('/formateur/appareils'));
    }
    return false;
}

/* ---------- côté équipe ---------- */

/** Les élèves que ce compte suit : tous pour l'administrateur, ceux de ses parcours pour un formateur. Le début d'une requête. */
function appareils_eleves(array $compte): array
{
    $ou = ["c.role = 'eleve'"];
    $p = [];
    if ($compte['role'] !== 'admin') {
        $ou[] = 'c.id IN (SELECT i.compte_id FROM inscriptions i JOIN cohortes k ON k.id = i.cohorte_id JOIN equipe e ON e.parcours_id = k.parcours_id WHERE e.compte_id = ?)';
        $p[] = (int) $compte['id'];
    }
    return [implode(' AND ', $ou), $p];
}

/** Les demandes à traiter, la plus ancienne d'abord, avec l'appareil actuel et le nombre d'appareils déjà utilisés. */
function appareils_attente(array $compte): array
{
    [$ou, $p] = appareils_eleves($compte);
    return lignes("SELECT a.*, c.prenom, c.email, c.discord, x.nom AS actuel, x.debut_le AS actuel_depuis, x.vu_le AS actuel_vu,
            (SELECT COUNT(*) FROM appareils n WHERE n.compte_id = a.compte_id AND n.debut_le IS NOT NULL) AS deja
        FROM appareils a JOIN comptes c ON c.id = a.compte_id LEFT JOIN appareils x ON x.compte_id = a.compte_id AND x.statut = 'actif'
        WHERE a.statut = 'attente' AND $ou ORDER BY a.cree_le, a.id", $p);
}

function appareils_utilises(array $compte): array
{
    [$ou, $p] = appareils_eleves($compte);
    return lignes("SELECT c.id, c.prenom, c.email, x.nom, x.debut_le, x.vu_le, (SELECT COUNT(*) FROM appareils n WHERE n.compte_id = c.id AND n.debut_le IS NOT NULL) AS deja
        FROM comptes c LEFT JOIN appareils x ON x.compte_id = c.id AND x.statut = 'actif' WHERE $ou ORDER BY c.prenom, c.id", $p);
}

function suit_eleve(array $compte, int $eleve_id): bool
{
    [$ou, $p] = appareils_eleves($compte);
    return (bool) valeur("SELECT 1 FROM comptes c WHERE c.id = ? AND $ou", array_merge([$eleve_id], $p));
}

/** Débloque l'appareil demandé : il remplace l'ancien, qui est déconnecté. L'élève est prévenu. */
function appareil_debloquer(array $a): void
{
    $id = (int) $a['compte_id'];
    requete('DELETE FROM sessions WHERE compte_id = ?', [$id]);
    appareil_prendre($id, (string) $a['jeton'], (string) $a['nom']);
    oublier_essais(cle_limite('appareil', (string) $id));
    $c = compte_par_id($id);
    if ($c === null) return;
    [$t, $h] = gabarit_courriel('Ton nouvel appareil est débloqué', [
        'Bonjour ' . $c['prenom'] . ',',
        'Tu peux te connecter sur ' . $a['nom'] . '. Ton compte ne marche plus sur l\'ancien appareil.',
    ], 'Me connecter', url_site('/connexion'), 'Ouvre cette page sur le nouvel appareil, dans le navigateur où tu as fait la demande.');
    envoyer_courriel((string) $c['email'], 'Ton nouvel appareil est débloqué', $t, $h);
}

/** Oublie l'appareil d'un élève : le prochain où il se connecte devient le sien. */
function appareil_liberer(int $compte_id): void
{
    requete('DELETE FROM sessions WHERE compte_id = ?', [$compte_id]);
    requete("UPDATE appareils SET statut = 'ancien' WHERE compte_id = ? AND statut <> 'ancien'", [$compte_id]);
}
