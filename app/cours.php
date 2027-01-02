<?php
declare(strict_types=1);

/* La formation : parcours, modules, leçons, quiz, cohortes, progression, classement, lives et vidéos.

   Les règles :
   - le module n s'ouvre pour une cohorte le jour du départ + (n − 1) semaines, et seulement si le module n − 1 est validé ;
   - un module est validé quand son quiz est réussi (réglage quiz_seuil, 70 % par défaut) ; sans quiz, quand toutes ses leçons sont vues ;
   - 28/12/2026 : une classe a une formule. « mentorat » : départ commun, un module par semaine, appels sur Discord.
     « video » : les vidéos seules, sans accompagnement ; chacun avance à son rythme, seul le quiz ouvre le module suivant ;
   - un administrateur ou un formateur qui n'est pas inscrit dans une cohorte la voit en aperçu : tout est ouvert, rien n'est enregistré.
   Le classement a été retiré le 28/12/2026, à la demande de Nojah et Weizix. */

const SEMAINE = 7 * 86400;

/* Les blocs de chaque parcours (liste de Nojah et Weizix, 27/12/2026). Un bloc sans module ne s'affiche pas : l'order flow n'a
   pas de modules annexes. Les blocs affichés sont numérotés à la suite. Le bloc 4 (1/01/2027) reçoit les modules bonus : après tout le reste. */
const BLOCS = [
    1 => 'Concepts fondamentaux du trading',
    2 => 'Modules annexes',
    3 => 'Psychologie et gestion de prop firm',
    4 => 'Bonus',
];

const FORMULES = ['video' => 'Vidéos, sans accompagnement', 'mentorat' => 'Mentorat, avec accompagnement'];

/** Cette classe est-elle en vidéos seules (sans départ commun ni appels) ? */
function formule_video(?array $cohorte): bool
{
    return $cohorte !== null && ($cohorte['formule'] ?? 'mentorat') === 'video';
}

/** Les vidéos s'ouvrent-elles sans calendrier ? Oui pour les vidéos seules, et pour un mentorat acheté (conditions de vente : « les
    vidéos s'ouvrent tout de suite, le mentorat commence à la date de départ de ta classe »). */
function videos_libres(?array $cohorte): bool
{
    return formule_video($cohorte) || !empty($cohorte['achat']);
}

/** Le jour où ces vidéos-là s'ouvrent : tout de suite, mais pas avant l'ouverture de la formation. */
function videos_debut(array $cohorte): int
{
    if (formule_video($cohorte)) return (int) $cohorte['debut'];
    $o = (string) reglage('ouverture');
    return min((int) $cohorte['debut'], $o !== '' ? (int) strtotime($o) : 0);
}

/** Les modules (ou leur progression) rangés par bloc : [['numero' => 1, 'nom' => …, 'modules' => […]], …], sans les blocs vides. */
function par_blocs(array $modules): array
{
    $out = [];
    foreach (BLOCS as $b => $nom) {
        $m = array_values(array_filter($modules, static fn($x) => (int) ($x['bloc'] ?? 1) === $b));
        if ($m !== []) $out[] = ['bloc' => $b, 'numero' => count($out) + 1, 'nom' => $nom, 'modules' => $m];
    }
    return $out;
}

function lignes(string $sql, array $params = []): array
{
    return requete($sql, $params)->fetchAll();
}

function quiz_seuil(): int
{
    return max(1, min(100, (int) reglage('quiz_seuil', 70)));
}

/* ---------- les cohortes ---------- */

function cohorte_par_id(int $id): ?array
{
    return ligne('SELECT c.*, p.cle AS parcours_cle, p.nom AS parcours_nom, p.formateur FROM cohortes c JOIN parcours p ON p.id = c.parcours_id WHERE c.id = ?', [$id]);
}

/**
 * Les cohortes qu'un compte peut ouvrir : les siennes d'abord, puis (administrateur ou formateur) toutes les autres, en aperçu.
 * Chaque cohorte reçoit 'inscrit' (bool), 'apercu' (bool) et 'achat' (l'achat qui l'a ouverte, ou null).
 */
function cohortes_visibles(array $compte): array
{
    static $cache = [];
    $id = (int) $compte['id'];
    if (isset($cache[$id])) return $cache[$id];
    $base = 'SELECT c.*, p.cle AS parcours_cle, p.nom AS parcours_nom, p.formateur, p.ordre AS parcours_ordre FROM cohortes c JOIN parcours p ON p.id = c.parcours_id';
    $miennes = lignes(str_replace('SELECT c.*,', 'SELECT c.*, i.achat_id,', $base) . ' JOIN inscriptions i ON i.cohorte_id = c.id WHERE i.compte_id = ? ORDER BY c.debut DESC, c.id DESC', [$id]);
    $out = [];
    foreach ($miennes as $c) {
        // 'achat' : ce qui a été payé pour cette classe (null : accès donné par l'équipe). Remboursé ou suspendu : la classe disparaît.
        $achat = $c['achat_id'] !== null ? achat_par_id((int) $c['achat_id']) : null;
        if ($achat !== null && $achat['statut'] !== 'actif') continue;
        $out[(int) $c['id']] = $c + ['inscrit' => true, 'apercu' => false, 'achat' => $achat];
    }
    if (in_array($compte['role'], ['admin', 'formateur'], true)) {
        foreach (lignes($base . ' ORDER BY c.debut DESC, c.id DESC') as $c) {
            if (!isset($out[(int) $c['id']])) $out[(int) $c['id']] = $c + ['inscrit' => false, 'apercu' => true];
        }
    }
    return $cache[$id] = array_values($out);
}

/** La cohorte affichée : celle choisie (?c= dans l'adresse, puis gardée dans un témoin), sinon la plus récente des siennes. */
function cohorte_active(array $compte): ?array
{
    static $cache = [];
    $id = (int) $compte['id'];
    if (array_key_exists($id, $cache)) return $cache[$id];
    $toutes = cohortes_visibles($compte);
    if ($toutes === []) return $cache[$id] = null;
    $demande = isset($_GET['c']) && is_string($_GET['c']) && ctype_digit($_GET['c']) ? (int) $_GET['c'] : 0;
    $garde = ctype_digit(lire_temoin('cohorte')) ? (int) lire_temoin('cohorte') : 0;
    foreach ([$demande, $garde] as $n => $voulu) {
        if ($voulu === 0) continue;
        foreach ($toutes as $c) {
            if ((int) $c['id'] === $voulu) {
                if ($n === 0 && $voulu !== $garde && !headers_sent()) poser_temoin('cohorte', (string) $voulu, 180 * 86400);
                return $cache[$id] = $c;
            }
        }
    }
    // sans choix : ses cohortes avant les aperçus, puis le premier parcours (order flow avant ICT), puis la plus récente
    $tri = $toutes;
    usort($tri, static fn($a, $b) => [(int) !$a['inscrit'], (int) $a['parcours_ordre'], -(int) $a['debut'], -(int) $a['id']] <=> [(int) !$b['inscrit'], (int) $b['parcours_ordre'], -(int) $b['debut'], -(int) $b['id']]);
    return $cache[$id] = $tri[0];
}

/** La semaine de la cohorte : 0 avant le départ, puis 1, 2… (sans dépasser le nombre de modules). */
function semaine_cohorte(array $cohorte, int $nb_modules): int
{
    $ecart = time() - (int) $cohorte['debut'];
    if ($ecart < 0) return 0;
    return max(1, min(max(1, $nb_modules), intdiv($ecart, SEMAINE) + 1));
}

/** Les cohortes d'un parcours où un compte est inscrit. */
function inscrit_parcours(int $compte_id, int $parcours_id): bool
{
    return (bool) valeur('SELECT 1 FROM inscriptions i JOIN cohortes c ON c.id = i.cohorte_id WHERE i.compte_id = ? AND c.parcours_id = ?', [$compte_id, $parcours_id]);
}

/* ---------- les modules, les leçons, les questions ---------- */

function modules_parcours(int $parcours_id): array
{
    return lignes('SELECT m.*, (SELECT COUNT(*) FROM lecons l WHERE l.module_id = m.id AND l.demarrer = 0) AS nb_lecons, (SELECT COUNT(*) FROM questions q WHERE q.module_id = m.id) AS nb_questions
                   FROM modules m WHERE m.parcours_id = ? ORDER BY m.bloc, m.numero', [$parcours_id]);
}

function module_par_id(int $id): ?array
{
    return ligne('SELECT * FROM modules WHERE id = ?', [$id]);
}

/** Les leçons d'un module. Sans les vidéos d'installation, qui ont leur page (installation_parcours), sauf si $toutes : l'espace formateur. */
function lecons_module(int $module_id, bool $toutes = false): array
{
    return lignes('SELECT * FROM lecons WHERE module_id = ?' . ($toutes ? '' : ' AND demarrer = 0') . ' ORDER BY numero', [$module_id]);
}

/** Les vidéos d'installation d'un parcours (demande de Nojah, 2/01/2027) : le compte Rithmic, MotiveWave… Elles restent rangées dans un
    module, qui décide quand elles s'ouvrent, mais s'affichent tout en haut de « Mon parcours » et sur leur page (/installation). */
function installation_parcours(int $parcours_id): array
{
    return lignes('SELECT l.*, m.titre AS module_titre FROM lecons l JOIN modules m ON m.id = l.module_id WHERE m.parcours_id = ? AND l.demarrer = 1 ORDER BY m.bloc, m.numero, l.numero', [$parcours_id]);
}

function lecon_par_id(int $id): ?array
{
    return ligne('SELECT l.*, m.parcours_id, m.numero AS module_numero, m.titre AS module_titre FROM lecons l JOIN modules m ON m.id = l.module_id WHERE l.id = ?', [$id]);
}

/** Les questions d'un module ; 'choix' est décodé en liste de textes. */
function questions_module(int $module_id): array
{
    $qs = lignes('SELECT * FROM questions WHERE module_id = ? ORDER BY numero', [$module_id]);
    foreach ($qs as &$q) {
        $c = json_decode((string) $q['choix'], true);
        $q['choix'] = is_array($c) ? array_values(array_map('strval', $c)) : [];
    }
    return $qs;
}

/* ---------- la progression ---------- */

/** Les leçons vues par un compte, par module : [module_id => nombre]. Et la liste des leçons vues : [lecon_id => true]. */
function vues_compte(int $compte_id, int $parcours_id): array
{
    $par_module = [];
    $liste = [];
    foreach (lignes('SELECT v.lecon_id, l.module_id, l.demarrer FROM vues v JOIN lecons l ON l.id = v.lecon_id JOIN modules m ON m.id = l.module_id WHERE v.compte_id = ? AND m.parcours_id = ?', [$compte_id, $parcours_id]) as $v) {
        if ((int) $v['demarrer'] === 0) $par_module[(int) $v['module_id']] = ($par_module[(int) $v['module_id']] ?? 0) + 1;
        $liste[(int) $v['lecon_id']] = true;
    }
    return [$par_module, $liste];
}

/** Le meilleur essai de chaque quiz : [module_id => ['note' => , 'total' => , 'pct' => ]]. */
function meilleurs_quiz(int $compte_id, int $parcours_id): array
{
    $out = [];
    foreach (lignes('SELECT q.module_id, q.note, q.total FROM quiz q JOIN modules m ON m.id = q.module_id WHERE q.compte_id = ? AND m.parcours_id = ?', [$compte_id, $parcours_id]) as $q) {
        $t = max(1, (int) $q['total']);
        $pct = intdiv(100 * (int) $q['note'], $t);
        $m = (int) $q['module_id'];
        if (!isset($out[$m]) || $pct > $out[$m]['pct']) $out[$m] = ['note' => (int) $q['note'], 'total' => $t, 'pct' => $pct];
    }
    return $out;
}

/**
 * La progression d'un compte dans une cohorte, module par module. Chaque module reçoit :
 * ouvre_le, vues, quiz (meilleur essai ou null), valide, ouvert, etat ('valide', 'en_cours', 'verrouille'),
 * raison du verrou ('date', 'quiz', ou celle de l'achat : 'accord', 'paiement'), position (1, 2…).
 */
function progression(array $compte, array $cohorte): array
{
    static $cache = [];
    $cle = $compte['id'] . '-' . $cohorte['id'];
    if (isset($cache[$cle])) return $cache[$cle];
    $mods = modules_parcours((int) $cohorte['parcours_id']);
    [$vues] = vues_compte((int) $compte['id'], (int) $cohorte['parcours_id']);
    $quiz = meilleurs_quiz((int) $compte['id'], (int) $cohorte['parcours_id']);
    $apercu = !empty($cohorte['apercu']);
    $libre = videos_libres($cohorte);          // pas de date par module, seul le quiz ouvre la suite
    $limite = $apercu ? null : achat_limite($cohorte['achat'] ?? null);      // ce que l'achat laisse ouvert (app/paiement.php)
    $maintenant = time();
    $seuil = quiz_seuil();
    $precedent = true;
    $out = [];
    foreach ($mods as $i => $m) {
        $mid = (int) $m['id'];
        $ouvre_le = $libre ? videos_debut($cohorte) : (int) $cohorte['debut'] + $i * SEMAINE;
        $nb_vues = min((int) $m['nb_lecons'], $vues[$mid] ?? 0);
        $q = $quiz[$mid] ?? null;
        $valide = (int) $m['nb_questions'] > 0 ? ($q !== null && $q['pct'] >= $seuil) : ((int) $m['nb_lecons'] > 0 && $nb_vues >= (int) $m['nb_lecons']);
        if ($apercu) {
            $ouvert = true;
            $raison = null;
        } else {
            $ouvert = $maintenant >= $ouvre_le && $precedent;
            $raison = $maintenant < $ouvre_le ? 'date' : (!$precedent ? 'quiz' : null);
            if ($limite === 'accord' || ($limite === 'paiement' && $i >= premiere_part(count($mods)))) {
                $ouvert = false;
                $raison = $limite;
            }
        }
        $out[] = $m + [
            'position' => $i + 1,
            'ouvre_le' => $ouvre_le,
            'vues' => $nb_vues,
            'quiz' => $q,
            'valide' => $valide,
            'ouvert' => $ouvert,
            'etat' => $valide ? 'valide' : ($ouvert ? 'en_cours' : 'verrouille'),
            'raison' => $ouvert ? null : $raison,
        ];
        $precedent = $valide;
    }
    return $cache[$cle] = $out;
}

/** Un parcours payé en 2 fois : [modules ouverts au premier paiement, modules en tout]. */
function modules_en_deux(string $parcours): array
{
    $n = (int) valeur('SELECT COUNT(*) FROM modules m JOIN parcours p ON p.id = m.parcours_id WHERE p.cle = ?', [$parcours]);
    return [$n > 0 ? premiere_part($n) : 0, $n];
}

/** En 2 fois : combien de modules s'ouvrent au premier paiement. La première moitié, arrondie au-dessus (réglage premiere_part). */
function premiere_part(int $nb): int
{
    return max(1, (int) ceil($nb * max(0.0, min(1.0, (float) reglage('premiere_part', 0.5)))));
}

/** Le module à travailler : le premier ouvert et pas encore validé ; sinon le dernier ouvert. */
function module_a_travailler(array $prog): ?array
{
    $dernier = null;
    foreach ($prog as $m) {
        if ($m['ouvert'] && !$m['valide']) return $m;
        if ($m['ouvert']) $dernier = $m;
    }
    return $dernier;
}

function nombre_valides(array $prog): int
{
    return count(array_filter($prog, static fn($m) => $m['valide']));
}

/** Le texte du verrou d'un module. */
function texte_verrou(array $m, array $prog): string
{
    if ($m['raison'] === 'accord') return "S'ouvre quand tu ouvres tes vidéos, depuis ton tableau de bord";
    if ($m['raison'] === 'paiement') return "S'ouvre avec ton 2e paiement";
    if ($m['raison'] === 'date') return "S'ouvre le " . date_fr((int) $m['ouvre_le']);
    $prec = $prog[$m['position'] - 2] ?? null;
    return $prec !== null ? "S'ouvre quand le quiz du module " . $prec['numero'] . ' est validé' : 'Verrouillé';
}

/* ---------- les leçons vues et les quiz ---------- */

/** L'ordre d'affichage des réponses d'une question pour un élève : mélangé, mais toujours le même pour lui. */
function ordre_choix(int $compte_id, int $question_id, int $n): array
{
    $ordre = range(0, max(0, $n - 1));
    usort($ordre, static fn($a, $b) => strcmp(md5($compte_id . '|' . $question_id . '|' . $a . '|' . sel()), md5($compte_id . '|' . $question_id . '|' . $b . '|' . sel())));
    return $ordre;
}

function marquer_vue(int $compte_id, int $lecon_id): void
{
    if (valeur('SELECT 1 FROM vues WHERE compte_id = ? AND lecon_id = ?', [$compte_id, $lecon_id])) return;
    try {
        requete('INSERT INTO vues (compte_id, lecon_id, vue_le) VALUES (?, ?, ?)', [$compte_id, $lecon_id, time()]);
    } catch (PDOException $e) {
        // déjà notée par un autre onglet au même moment
    }
}

/**
 * Corrige un quiz. $reponses : [question_id => index du choix]. Renvoie [note, total, détail par question].
 * Une question sans réponse compte comme fausse.
 */
function corriger_quiz(array $questions, array $reponses): array
{
    $note = 0;
    $detail = [];
    foreach ($questions as $q) {
        $r = $reponses[(int) $q['id']] ?? null;
        $juste = $r !== null && (int) $r === (int) $q['bonne'];
        if ($juste) $note++;
        $detail[(int) $q['id']] = ['reponse' => $r, 'juste' => $juste];
    }
    return [$note, count($questions), $detail];
}

function enregistrer_quiz(int $compte_id, int $module_id, int $note, int $total, array $reponses): void
{
    requete('INSERT INTO quiz (compte_id, module_id, note, total, reponses, fait_le) VALUES (?, ?, ?, ?, ?, ?)',
        [$compte_id, $module_id, $note, $total, json_encode($reponses), time()]);
}

/* ---------- les lives ---------- */

function lives_cohorte(int $cohorte_id): array
{
    return lignes('SELECT * FROM lives WHERE cohorte_id = ? ORDER BY debut', [$cohorte_id]);
}

function prochain_live(int $cohorte_id): ?array
{
    return ligne('SELECT * FROM lives WHERE cohorte_id = ? AND debut + duree * 60 > CAST(? AS INTEGER) ORDER BY debut LIMIT 1', [$cohorte_id, time()]);
}

/* ---------- l'accès à une leçon ---------- */

/**
 * Ce qu'il faut pour afficher une leçon à ce compte, ou null s'il n'y a pas droit :
 * ['lecon', 'cohorte', 'module' (avec sa progression), 'prog'].
 * On cherche d'abord dans la cohorte affichée, puis dans les autres cohortes du compte sur ce parcours.
 */
function acces_module(array $compte, int $module_id): ?array
{
    $module = module_par_id($module_id);
    if ($module === null) return null;
    $active = cohorte_active($compte);
    $candidates = cohortes_visibles($compte);
    if ($active !== null) array_unshift($candidates, $active);
    foreach ($candidates as $c) {
        if ((int) $c['parcours_id'] !== (int) $module['parcours_id']) continue;
        $prog = progression($compte, $c);
        foreach ($prog as $m) {
            if ((int) $m['id'] === $module_id && $m['ouvert']) return ['cohorte' => $c, 'module' => $m, 'prog' => $prog];
        }
    }
    return null;
}

function acces_lecon(array $compte, int $lecon_id): ?array
{
    $lecon = lecon_par_id($lecon_id);
    if ($lecon === null) return null;
    $a = acces_module($compte, (int) $lecon['module_id']);
    return $a === null ? null : $a + ['lecon' => $lecon];
}

/** Un replay : le live et sa cohorte, si le compte peut ouvrir cette cohorte. */
function acces_replay(array $compte, int $live_id): ?array
{
    $live = ligne('SELECT * FROM lives WHERE id = ?', [$live_id]);
    if ($live === null || $live['replay'] === null) return null;
    foreach (cohortes_visibles($compte) as $c) if ((int) $c['id'] === (int) $live['cohorte_id'] && !appels_fermes($c)) return ['live' => $live, 'cohorte' => $c];
    return null;
}

/* ---------- les vidéos ---------- */

/* Les vidéos sont rangées hors du site, dans <données>/videos, sous un nom tiré au hasard. On ne les lit qu'avec un lien
   signé : il vaut pour ce compte, cette connexion et cette vidéo, et il expire au bout de quelques heures. Le serveur vérifie
   aussi, à chaque morceau, que le compte a toujours accès à la leçon. Rien n'empêche un élève de filmer son écran. */

function dossier_videos(): string
{
    $d = dossier_donnees() . '/videos';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d;
}

function fichier_video(?string $nom): ?string
{
    if ($nom === null || !preg_match('/^[a-f0-9]{32}\.mp4$/', $nom)) return null;
    $f = dossier_videos() . '/' . $nom;
    return is_file($f) ? $f : null;
}

function signature_video(array $compte, string $genre, int $id, int $expire): string
{
    return substr(hash_hmac('sha256', 'video|' . $genre . '|' . $id . '|' . $compte['id'] . '|' . $compte['session_id'] . '|' . $expire, sel()), 0, 40);
}

/** Le lien d'une vidéo : $genre 'l' (leçon) ou 'r' (replay d'un live). */
function lien_video(array $compte, string $genre, int $id): string
{
    $expire = time() + 4 * 3600;
    return '/video?g=' . $genre . '&id=' . $id . '&e=' . $expire . '&s=' . signature_video($compte, $genre, $id, $expire);
}

/** Envoie une vidéo, entière ou par morceaux (Range), sans jamais la proposer au téléchargement. */
function servir_video(string $fichier): void
{
    $taille = filesize($fichier);
    $debut = 0;
    $fin = $taille - 1;
    $morceau = 4 * 1024 * 1024;     // au plus 4 Mo par réponse : le lecteur demande la suite
    $plage = $_SERVER['HTTP_RANGE'] ?? '';
    header_remove('X-Powered-By');
    header('Content-Type: video/mp4');
    header('Accept-Ranges: bytes');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Cross-Origin-Resource-Policy: same-origin');
    if ($plage !== '') {
        if (!preg_match('/^bytes=(\d*)-(\d*)$/', $plage, $m) || ($m[1] === '' && $m[2] === '')) {
            http_response_code(416);
            header('Content-Range: bytes */' . $taille);
            return;
        }
        if ($m[1] === '') {                     // les N derniers octets
            $debut = max(0, $taille - (int) $m[2]);
        } else {
            $debut = (int) $m[1];
            if ($m[2] !== '') $fin = min($fin, (int) $m[2]);
        }
        if ($debut > $fin || $debut >= $taille) {
            http_response_code(416);
            header('Content-Range: bytes */' . $taille);
            return;
        }
        $fin = min($fin, $debut + $morceau - 1);
        http_response_code(206);
        header('Content-Range: bytes ' . $debut . '-' . $fin . '/' . $taille);
    } else {
        $fin = min($fin, $morceau - 1);
        if ($fin < $taille - 1) {
            http_response_code(206);
            header('Content-Range: bytes 0-' . $fin . '/' . $taille);
        }
    }
    $longueur = $fin - $debut + 1;
    header('Content-Length: ' . $longueur);
    if (methode() === 'HEAD') return;
    $f = fopen($fichier, 'rb');
    if ($f === false) return;
    fseek($f, $debut);
    $reste = $longueur;
    while ($reste > 0 && !feof($f)) {
        $bloc = fread($f, min(65536, $reste));
        if ($bloc === false || $bloc === '') break;
        echo $bloc;
        $reste -= strlen($bloc);
    }
    fclose($f);
}

/** La durée d'une vidéo en clair : « 12 min ». */
function duree_video(?int $secondes): string
{
    if (!$secondes) return '';
    $min = max(1, (int) round($secondes / 60));
    return $min < 60 ? $min . ' min' : intdiv($min, 60) . ' h ' . sprintf('%02d', $min % 60);
}

/* ---------- les diapos des leçons ---------- */

/* La diapo d'une leçon : des images (PNG, JPEG ou WebP) rangées hors du site, dans <données>/diapos/<leçon>/01.png, 02.png…
   Montrées sous la vidéo, par lien signé comme les vidéos (ce compte, cette connexion, quelques heures). */

function dossier_diapos(int $lecon_id): string
{
    return dossier_donnees() . '/diapos/' . $lecon_id;
}

/** Les pages de la diapo d'une leçon, dans l'ordre : ['01.png', '02.png', …]. */
function diapos_lecon(int $lecon_id): array
{
    $d = dossier_diapos($lecon_id);
    if (!is_dir($d)) return [];
    $f = array_values(array_filter(scandir($d) ?: [], static fn($x) => (bool) preg_match('/^\d{2}\.(png|jpg|webp)$/', $x)));
    sort($f, SORT_STRING);
    return $f;
}

function lien_diapo(array $compte, int $lecon_id, int $n): string
{
    $expire = time() + 4 * 3600;
    $cle = $lecon_id * 100 + $n;
    return '/diapo?l=' . $lecon_id . '&n=' . $n . '&e=' . $expire . '&s=' . signature_video($compte, 'd', $cle, $expire);
}

/** Remplace la diapo d'une leçon par les images envoyées (déjà vérifiées) : [[chemin temporaire, extension], …] dans l'ordre. */
function diapos_remplacer(int $lecon_id, array $images): void
{
    diapos_effacer($lecon_id);
    $d = dossier_diapos($lecon_id);
    if (!is_dir($d)) @mkdir($d, 0700, true);
    foreach (array_values($images) as $i => [$tmp, $ext]) {
        $cible = $d . '/' . sprintf('%02d', $i + 1) . '.' . $ext;
        if (!@move_uploaded_file($tmp, $cible)) @copy($tmp, $cible);
        @chmod($cible, 0600);
    }
}

function diapos_effacer(int $lecon_id): void
{
    $d = dossier_diapos($lecon_id);
    if (!is_dir($d)) return;
    foreach (scandir($d) ?: [] as $x) if ($x !== '.' && $x !== '..') @unlink($d . '/' . $x);
    @rmdir($d);
}

/** Envoie une page de diapo (image), jamais proposée au téléchargement. */
function servir_image(string $fichier): void
{
    $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'];
    header_remove('X-Powered-By');
    header('Content-Type: ' . ($types[pathinfo($fichier, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline');
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Content-Length: ' . filesize($fichier));
    if (methode() === 'HEAD') return;
    readfile($fichier);
}

/* ---------- le lecteur protégé ---------- */

/**
 * Le lecteur d'une vidéo de cours (28/12/2026). Le nom et l'e-mail de l'élève passent sur l'image et changent de place : une
 * copie filmée dit d'où elle vient. Le plein écran est celui de la page (et pas du navigateur) pour que ce nom y reste.
 * Les commandes sont dans assets/lecteur.js ; sans JavaScript, celles du navigateur reviennent.
 */
function lecteur_html(array $compte, string $genre, int $id, string $libelle): string
{
    return '<div class="lecteur" data-lecteur>'
        . '<video class="player-vrai" controls preload="metadata" playsinline controlslist="nodownload nofullscreen noremoteplayback" disablepictureinpicture disableremoteplayback'
        . ' src="' . e(lien_video($compte, $genre, $id)) . '" aria-label="' . e($libelle) . '"></video>'
        . '<p class="lecteur-nom" data-lecteur-nom aria-hidden="true">' . e($compte['prenom']) . '<br>' . e((string) $compte['email']) . '</p></div>'
        . '<p class="hint video-regle">Vidéo réservée à ton compte : ton nom et ton e-mail sont dessus. L\'enregistrer ou la partager entraîne la fermeture du compte, sans remboursement. <a href="/conditions">Conditions d\'utilisation</a></p>';
}

/** La diapo sous la vidéo : les pages côte à côte (on fait défiler), flèches, points et plein écran avec assets/diapo.js. */
function diapo_html(array $compte, int $lecon_id, array $pages): string
{
    $n = count($pages);
    $h = '<section class="diapo" aria-labelledby="diapo-t' . $lecon_id . '" data-diapo>'
       . '<div class="diapo-tete"><h2 class="diapo-titre" id="diapo-t' . $lecon_id . '">La diapo de la leçon</h2>'
       . '<span class="diapo-num" data-diapo-num aria-live="polite">' . $n . ' page' . ($n > 1 ? 's' : '') . '</span></div>'
       . '<div class="diapo-cadre" data-diapo-cadre><div class="diapo-piste" data-diapo-piste tabindex="0" aria-label="Pages de la diapo">';
    foreach ($pages as $i => $f) {
        $h .= '<figure class="diapo-page"><img src="' . e(lien_diapo($compte, $lecon_id, $i + 1)) . '" alt="Diapo, page ' . ($i + 1) . ' sur ' . $n
            . '" width="1920" height="1080" draggable="false" loading="' . ($i < 2 ? 'eager' : 'lazy') . '"></figure>';
    }
    $h .= '</div><button type="button" class="diapo-fl diapo-prec" data-diapo-prec aria-label="Page précédente" hidden>‹</button>'
        . '<button type="button" class="diapo-fl diapo-suiv" data-diapo-suiv aria-label="Page suivante" hidden>›</button></div>'
        . '<div class="diapo-pied" data-diapo-pied hidden><div class="diapo-points" data-diapo-points></div>'
        . '<button type="button" class="btn btn-line diapo-plein" data-diapo-plein>Plein écran</button></div></section>';
    return $h;
}

/* ---------- les certificats des élèves (28/12/2026) ---------- */

/* Un élève ajoute ses certificats (payouts, comptes validés) au fil du temps. Les fichiers sont rangés hors du site, dans
   <données>/certificats, sous un nom tiré au hasard ; seuls lui et l'équipe du site les voient. */

const CERTIFICAT_MAX = 8 * 1024 * 1024;

function dossier_certificats(): string
{
    $d = dossier_donnees() . '/certificats';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d;
}

function certificats_compte(int $compte_id): array
{
    return lignes('SELECT * FROM certificats WHERE compte_id = ? ORDER BY COALESCE(obtenu_le, cree_le) DESC, id DESC', [$compte_id]);
}

function fichier_certificat(array $c): ?string
{
    if (!preg_match('/^[a-f0-9]{32}\.(png|jpg|webp|pdf)$/', (string) $c['fichier'])) return null;
    $f = dossier_certificats() . '/' . $c['fichier'];
    return is_file($f) ? $f : null;
}

/** Range le fichier reçu (champ « fichier »). Renvoie son nom, ou un message d'erreur : [nom, erreur]. */
function certificat_recu(): array
{
    $f = $_FILES['fichier'] ?? null;
    if (!is_array($f) || !is_string($f['tmp_name'] ?? null) || (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, 'Choisis ton certificat : une image ou un PDF.'];
    if ((int) $f['error'] === UPLOAD_ERR_INI_SIZE || (int) $f['error'] === UPLOAD_ERR_FORM_SIZE) return [null, 'Ce fichier est trop lourd (8 Mo au plus).'];
    if ((int) $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return [null, "L'envoi s'est coupé : recommence."];
    if (filesize($f['tmp_name']) > CERTIFICAT_MAX) return [null, 'Ce fichier est trop lourd (8 Mo au plus).'];
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if ($ext === null && (string) @file_get_contents($f['tmp_name'], false, null, 0, 5) === '%PDF-') $ext = 'pdf';
    if ($ext === null) return [null, "Ce fichier n'est ni une image (PNG, JPEG, WebP) ni un PDF."];
    $nom = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!@move_uploaded_file($f['tmp_name'], dossier_certificats() . '/' . $nom)) return [null, "Le fichier n'a pas pu être rangé. Réessaie dans un instant."];
    @chmod(dossier_certificats() . '/' . $nom, 0600);
    return [$nom, ''];
}

function certificat_effacer(array $c): void
{
    requete('DELETE FROM certificats WHERE id = ?', [$c['id']]);
    $f = fichier_certificat($c);
    if ($f !== null) @unlink($f);
}
