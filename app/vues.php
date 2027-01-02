<?php
declare(strict_types=1);

/* L'habillage des pages : en-tête, espace connecté, champs de formulaire, annonces. Le style vient de la maquette validée. */

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function date_fr(?int $ts, bool $heure = false): string
{
    if (!$ts) return 'jamais';
    $mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $j = (int) date('j', $ts);
    $d = ($j === 1 ? '1er' : $j) . ' ' . $mois[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    return $heure ? $d . ' à ' . date('H:i', $ts) : $d;
}

// La date d'ouverture telle qu'on l'écrit dans les phrases : « le 3 janvier 2027 » (avec l'heure si elle n'est pas minuit),
// ou « en 2027 » tant que la date exacte n'est pas fixée (réglages ouverture et compteur).
function ouverture_txt(): string
{
    $o = (string) reglage('ouverture');
    $ts = $o !== '' ? strtotime($o) : false;
    if (!$ts) return 'en 2027';
    if (reglage('compteur') === 'annee') return 'en ' . date('Y', $ts);
    $h = (int) date('G', $ts); $m = (int) date('i', $ts);
    return 'le ' . date_fr($ts) . ($h || $m ? ' à ' . $h . ' h' . ($m ? ' ' . sprintf('%02d', $m) : '') : '');
}

function version_fichier(string $chemin): string
{
    $f = RACINE . $chemin;
    return $chemin . '?v=' . (is_file($f) ? substr((string) filemtime($f), -6) : '0');
}

/** Les annonces connues : code → [genre, message]. Le détail (un nombre) remplace %s. */
function texte_annonce(string $code, string $detail = ''): ?array
{
    $liste = [
        'compte-cree' => ['ok', "Ton compte est créé. On t'a envoyé un e-mail pour confirmer ton adresse : regarde aussi dans les indésirables."],
        'compte-cree-sans-mail' => ['info', "Ton compte est créé. L'e-mail de confirmation n'est pas parti : tu peux le renvoyer depuis « Mon compte »."],
        'deconnecte' => ['ok', 'Tu es déconnecté.'],
        'appareil-autre' => ['info', 'Ton compte marche maintenant sur un autre appareil. Pour revenir sur celui-ci, connecte-toi : l\'équipe reçoit ta demande.'],
        'appareil-debloque' => ['ok', 'Appareil débloqué. L\'élève est prévenu par e-mail, son ancien appareil est fermé.'],
        'appareil-refuse' => ['ok', 'Demande retirée : l\'élève garde son appareil actuel.'],
        'appareil-libere' => ['ok', 'C\'est fait : le prochain appareil où il se connecte devient le sien.'],
        'session-remplacee' => ['info', 'Ton compte vient de se connecter sur un autre appareil : une seule connexion à la fois est possible. Reconnecte-toi pour continuer ici.'],
        'profil' => ['ok', "C'est enregistré."],
        'email-change' => ['ok', "Ton adresse est changée. On t'a envoyé un e-mail pour la confirmer."],
        'email-change-sans-mail' => ['info', "Ton adresse est changée. L'e-mail de confirmation n'est pas parti : renvoie-le depuis cette page."],
        'mdp-change' => ['ok', 'Ton mot de passe est changé. Les autres appareils sont déconnectés.'],
        'mdp-nouveau' => ['ok', 'Ton mot de passe est changé. Tu peux te connecter.'],
        'sessions-fermees' => ['ok', 'Appareils déconnectés : %s.'],
        'sessions-aucune' => ['info', "Aucun autre appareil n'était connecté."],
        'confirmation-envoyee' => ['ok', 'E-mail envoyé. Regarde aussi dans les indésirables.'],
        'confirmation-echec' => ['err', "L'e-mail n'est pas parti. Réessaie dans un instant."],
        'adresse-confirmee' => ['ok', 'Ton adresse e-mail est confirmée.'],
        'compte-supprime' => ['ok', 'Ton compte est supprimé.'],
        'invitation-annulee' => ['ok', 'Invitation annulée : son lien ne marche plus.'],
        'role-change' => ['ok', 'Rôle changé.'],
        'trop' => ['err', 'Trop de demandes. Réessaie dans quelques minutes.'],
        'liste-supprime' => ['ok', 'Effacé de la liste d\'attente.'],
        'courriel-branche' => ['ok', "La boîte est branchée et OVH a accepté l'e-mail de test. Vérifie qu'il arrive vraiment (regarde aussi les indésirables) : s'il n'arrive pas, débranche la boîte."],
        'courriel-essai' => ['ok', "OVH a accepté l'e-mail de test. Vérifie qu'il arrive vraiment (regarde aussi les indésirables)."],
        'courriel-debranche' => ['ok', "Boîte débranchée : les e-mails repartent par l'hébergement, et le mot de passe est effacé du site."],
        'essai-cree' => ['ok', "La classe de démonstration est prête : tu y es inscrit."],
        'essai-inscrit' => ['ok', "Compte inscrit dans la classe de démonstration."],
        'essai-retire' => ['ok', "Compte retiré de la classe de démonstration."],
        'essai-supprime' => ['ok', "La classe de démonstration est effacée."],
        'module-cree' => ['ok', 'Module ajouté.'],
        'module-supprime' => ['ok', 'Module effacé.'],
        'lecon-creee' => ['ok', 'Leçon en ligne.'],
        'lecon-supprimee' => ['ok', 'Leçon effacée.'],
        'video-en-ligne' => ['ok', 'Vidéo en ligne : les élèves la voient déjà.'],
        'video-retiree' => ['ok', 'Vidéo retirée.'],
        'diapo-en-ligne' => ['ok', 'Diapo en ligne, sous la vidéo.'],
        'diapo-retiree' => ['ok', 'Diapo retirée.'],
        'fiche-en-ligne' => ['ok', 'Fiche en ligne, sous la vidéo.'],
        'fiche-retiree' => ['ok', 'Fiche retirée.'],
        'question-enregistree' => ['ok', 'Question enregistrée.'],
        'question-supprimee' => ['ok', 'Question effacée.'],
        'live-cree' => ['ok', 'Appel programmé : il apparaît chez les élèves de la classe.'],
        'lives-crees' => ['ok', 'Appels programmés : %s, un par semaine. Ils sont dans le calendrier des élèves de la classe.'],
        'live-supprime' => ['ok', 'Appel effacé.'],
        'certificat-ajoute' => ['ok', 'Certificat ajouté.'],
        'certificat-efface' => ['ok', 'Certificat effacé.'],
        'cohorte-creee' => ['ok', 'Classe créée.'],
        'eleve-inscrit' => ['ok', 'Élève inscrit dans la classe.'],
        'eleve-retire' => ['ok', 'Élève retiré de la classe.'],
        'equipe-ajoute' => ['ok', "Ajouté à l'équipe du parcours."],
        'equipe-retire' => ['ok', "Retiré de l'équipe du parcours."],
        'videos-ouvertes' => ['ok', "Tes vidéos sont ouvertes. On t'en envoie la confirmation par e-mail."],
        'accord-manque' => ['err', 'Coche la case pour ouvrir tes vidéos tout de suite.'],
        'achat-complet' => ['ok', 'Tout est payé : tous tes modules sont ouverts.'],
        'achat-ajoute' => ['ok', 'Ton achat est ajouté à ce compte.'],
        'whop-branche' => ['ok', 'Codes enregistrés.'],
        'achat-renvoye' => ['ok', "Nouveau lien envoyé. L'ancien ne marche plus."],
        'achat-suspendu' => ['ok', 'Accès suspendu.'],
        'achat-rouvert' => ['ok', 'Accès rouvert.'],
        'conditions-acceptees' => ['ok', 'C\'est noté : bonne formation.'],
        'conditions-manque' => ['err', 'Coche la case pour ouvrir le module.'],
        'discord-relie' => ['ok', 'Ton Discord est connecté : ton rôle est en place.'],
        'discord-refuse' => ['info', "Ton Discord n'est pas connecté. Tu peux le faire quand tu veux depuis ton espace."],
        'discord-echec' => ['err', "Discord n'a pas répondu comme prévu. Réessaie dans un instant."],
        'discord-pris' => ['err', 'Ce compte Discord est déjà relié à un autre élève.'],
        'discord-sans-role' => ['info', "Ton Discord est connecté, mais le rôle n'est pas encore en place. L'équipe est prévenue."],
        'discord-branche' => ['ok', 'Réglages Discord enregistrés.'],
        'fichier-ajoute' => ['ok', 'Fichier en ligne : les élèves le voient dans « Mon parcours ».'],
        'fichier-efface' => ['ok', 'Fichier effacé.'],
        'dispo-ajoutee' => ['ok', 'Disponibilité ajoutée : ces créneaux sont dans le calendrier.'],
        'dispo-effacee' => ['ok', 'Disponibilité retirée. Les appels déjà réservés ne bougent pas.'],
        'jour-ferme' => ['ok', 'Jour fermé.'],
        'jour-rouvert' => ['ok', 'Jour rouvert.'],
        'rdv-accord' => ['err', 'Coche la case pour réserver.'],
        'creneau-pris' => ['err', "Ce créneau vient d'être pris. Choisis-en un autre."],
        'rdv-place' => ['ok', "C'est noté. On t'envoie la confirmation par e-mail."],
        'rdv-rendu' => ['ok', 'Créneau rendu.'],
        'rdv-a-placer' => ['ok', "L'élève est prévenu : il choisit un autre horaire, sans repayer."],
        'retractation-recue' => ['ok', "Ta demande est enregistrée. On t'en envoie la confirmation par e-mail."],
    ];
    if (!isset($liste[$code])) return null;
    [$genre, $msg] = $liste[$code];
    return [$genre, str_replace('%s', preg_replace('/\D/', '', $detail) ?? '', $msg)];
}

function bloc_message(string $genre, string $texte): string
{
    $role = $genre === 'err' ? 'alert' : 'status';
    return '<p class="msg msg-' . e($genre) . '" role="' . $role . '">' . e($texte) . '</p>';
}

/** Le haut de chaque page. $o : zone ('site' ou 'app'), courant (entrée du menu), annonce (false pour la laisser à la page). */
function page_debut(string $titre, array $o = []): void
{
    $zone = ($o['zone'] ?? 'site') === 'app' ? 'app' : 'site';
    $compte = compte_courant();
    $nom = (string) reglage('nom');
    $ici = chemin();
    $rubans = $ici === '/espace' ? 'tableau' : (in_array($ici, ['/connexion', '/inscription', '/mot-de-passe-oublie', '/nouveau-mot-de-passe'], true) ? 'marque' : 'calme');
    if (!headers_sent()) {
        entetes_securite();
        // Le jeton des formulaires pose un témoin au premier passage : il doit exister avant que la page commence à partir,
        // sinon un formulaire placé loin dans la page ne peut plus le poser.
        jeton_formulaire();
    }
    ?>
<!doctype html>
<html lang="fr" data-zone="<?= $zone ?>" data-etat="ouvert">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($titre) ?>, <?= e($nom) ?></title>
<?php if (reglage('test') || $zone !== 'site'): ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<meta name="theme-color" content="#050606">
<meta name="color-scheme" content="dark">
<link rel="icon" href="/assets/img/logo-nw-64.png" type="image/png" sizes="64x64">
<link rel="apple-touch-icon" href="/assets/img/logo-nw-180.png">
<link rel="preload" href="/assets/fonts/nojah-sans.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(version_fichier('/assets/maquette.css')) ?>">
<link rel="stylesheet" href="<?= e(version_fichier('/assets/comptes.css')) ?>">
<link rel="stylesheet" href="<?= e(version_fichier('/assets/v2-app.css')) ?>">
<link rel="stylesheet" href="<?= e(version_fichier('/assets/fiche.css')) ?>">
<script src="<?= e(version_fichier('/assets/rubans.js')) ?>" defer></script>
<script src="<?= e(version_fichier('/assets/comptes.js')) ?>" defer></script>
<?php if (str_starts_with(chemin(), '/formateur')): ?>
<script src="<?= e(version_fichier('/assets/formateur.js')) ?>" defer></script>
<?php endif; ?>
<?php if (in_array(chemin(), ['/module', '/installation', '/formateur/lecon'], true)): ?>
<script src="<?= e(version_fichier('/assets/diapo.js')) ?>" defer></script>
<?php endif; ?>
<?php if (in_array(chemin(), ['/module', '/installation', '/lives'], true)): ?>
<script src="<?= e(version_fichier('/assets/lecteur.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(version_fichier('/assets/temoins.js')) ?>" defer></script>
<?= mesure_html() ?>
</head>
<body>
<a class="saut" href="#contenu">Aller au contenu</a>
<?php /* Les rubans de lumière : marqués à la connexion et sur le tableau de bord, très discrets partout ailleurs (on y lit, on y travaille). */ ?>
<canvas id="rubans" aria-hidden="true"<?= $rubans === 'calme' ? ' data-mode="calme"' : ' data-eclat="' . ($rubans === 'tableau' ? '0.6' : '0.85') . '"' ?>></canvas>
<div class="grain" aria-hidden="true"></div>
<?php if ($rubans === 'marque'): ?>
<i class="foyer-page" data-foyer aria-hidden="true"></i>
<?php endif; ?>
<header class="top">
  <div class="wrap top-in">
    <div class="brand-box">
      <a class="brand" href="/"><?= e($nom) ?></a>
<?php if (reglage('test')): ?>
      <span class="tag">Version de test</span>
<?php endif; ?>
    </div>
<?php if ($compte !== null): ?>
    <form method="post" action="/deconnexion">
      <input type="hidden" name="jeton" value="<?= e(jeton_formulaire()) ?>">
      <button type="submit" class="btn btn-line btn-sm">Se déconnecter</button>
    </form>
<?php elseif (($o['courant'] ?? '') !== 'connexion'): ?>
    <a class="btn btn-line btn-sm" href="/connexion">Se connecter</a>
<?php endif; ?>
  </div>
</header>
<?php
    if ($zone === 'app' && $compte !== null) {
        $courant = (string) ($o['courant'] ?? '');
        $cohorte = cohorte_active($compte);
        $menu = ['espace' => ['/espace', 'Tableau de bord']];
        if ($cohorte !== null) {
            $menu['parcours'] = ['/parcours', 'Mon parcours'];
            $menu['calendrier'] = ['/calendrier', 'Calendrier'];                     // 2/01 : sa page, Nojah ne le trouvait pas dans les appels
            $menu['lives'] = ['/lives', formule_video($cohorte) ? 'Appels' : 'Appels et replays'];      // 31/12 : tout le monde peut réserver un appel
            $menu['certificat'] = ['/certificat', 'Certificats'];
        }
        if (in_array($compte['role'], ['admin', 'formateur'], true)) $menu['formateur'] = ['/formateur', 'Espace formateur'];
        if (in_array($compte['role'], ['admin', 'formateur'], true)) { $att = count(appareils_attente($compte)); $menu['appareils'] = ['/formateur/appareils', 'Appareils' . ($att > 0 ? ' (' . $att . ' à débloquer)' : '')]; }
        $menu['compte'] = ['/compte', 'Mon compte'];
        if ($compte['role'] === 'admin') $menu['admin'] = ['/admin', 'Comptes et invitations'];
        if ($compte['role'] === 'admin') $menu['paiement'] = ['/admin/paiement', 'Paiements'];
        if ($compte['role'] === 'admin') $menu['discord'] = ['/admin/discord', 'Discord'];
        if ($compte['role'] === 'admin') $menu['liste'] = ['/admin/liste-attente', "Liste d'attente"];
        if ($compte['role'] === 'admin') $menu['essai'] = ['/admin/essai', "Classe de démonstration"];
        if ($compte['role'] === 'admin') $menu['courriel'] = ['/admin/courriel', 'E-mails'];
        if ($cohorte !== null) {
            $nb = count(modules_parcours((int) $cohorte['parcours_id']));
            $sem = semaine_cohorte($cohorte, $nb);
            $haut = $cohorte['nom'];
            $bas = !empty($cohorte['apercu']) ? 'Aperçu formateur' : (formule_video($cohorte) ? ($sem === 0 ? 'Ouvre le ' . date_fr((int) $cohorte['debut']) : 'Tu avances quand tu veux') : ($sem === 0 ? 'Départ le ' . date_fr((int) $cohorte['debut']) : 'Semaine ' . $sem . ' sur ' . $nb));
        } else {
            $haut = ROLES[$compte['role']] ?? 'Élève';
            $bas = $compte['prenom'];
        }
        // 13/12 : les deux parcours en haut (Order flow | ICT). Celui qu'on n'a pas est grisé et mène à « Débloquer ce parcours ».
        $retour = in_array($courant, ['espace', 'parcours', 'calendrier', 'lives', 'certificat'], true) && isset($menu[$courant]) ? $menu[$courant][0] : '/parcours';
        $visibles = cohortes_visibles($compte);
        $onglets = [];
        foreach (lignes('SELECT id, cle, nom FROM parcours ORDER BY ordre, id') as $p) {
            $pid = (int) $p['id'];
            $ici = null;
            foreach ($visibles as $c) { if ((int) $c['parcours_id'] === $pid) { $ici = $c; break; } }
            $actif = $cohorte !== null && (int) $cohorte['parcours_id'] === $pid;
            $onglets[] = [
                'nom' => (string) $p['nom'],
                'point' => $p['cle'] === 'ict' ? 'dot-ict' : 'dot-of',
                'etat' => $actif ? 'on' : ($ici !== null ? '' : 'off'),
                'lien' => $actif ? $retour : ($ici !== null ? $retour . '?c=' . (int) $ici['id'] : '/debloquer?p=' . $pid),
            ];
        }
        $point = $cohorte !== null && $cohorte['parcours_cle'] === 'ict' ? 'dot-ict' : 'dot-of';
        $discord = $cohorte !== null && !empty($cohorte['discord']) && !appels_fermes($cohorte) ? (string) $cohorte['discord'] : (string) reglage('discord');
        ?>
<div class="app<?= $point === 'dot-ict' ? ' app-ict' : '' ?>">
  <nav class="side" aria-label="Ton espace">
    <div class="side-box">
<?php if (count($onglets) > 1): ?>
      <div class="side-tabs" aria-label="Les parcours">
<?php foreach ($onglets as $n => $o2): ?>
<?php if ($n > 0): ?>        <span class="side-sep" aria-hidden="true">|</span>
<?php endif; ?>
        <a class="side-tab<?= $o2['etat'] !== '' ? ' ' . $o2['etat'] : '' ?>" href="<?= e($o2['lien']) ?>"<?= $o2['etat'] === 'on' ? ' aria-current="true"' : '' ?><?= $o2['etat'] === 'off' ? ' title="Tu n\'as pas encore ce parcours"' : '' ?>><i class="dot <?= $o2['point'] ?>" aria-hidden="true"></i><?= e($o2['nom']) ?><?php if ($o2['etat'] === 'off'): ?><svg class="side-lock" aria-hidden="true" width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="10" height="7" rx="1.5"/><path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2"/></svg><?php endif; ?></a>
<?php endforeach; ?>
      </div>
<?php endif; ?>
      <small><?php if ($cohorte !== null && count($onglets) <= 1): ?><i class="dot <?= $point ?>" aria-hidden="true"></i><?php endif; ?><?= e($haut) ?></small><b><?= e($bas) ?></b>
    </div>
    <div class="side-nav">
<?php foreach ($menu as $cle => [$lien, $libelle]): ?>
      <a href="<?= e($lien) ?>"<?= $cle === $courant ? ' aria-current="page"' : '' ?>><?= e($libelle) ?></a>
<?php endforeach; ?>
    </div>
    <a class="btn btn-line btn-sm" href="<?= e($discord) ?>" target="_blank" rel="noopener"><?= $cohorte !== null && !empty($cohorte['discord']) && !appels_fermes($cohorte) ? 'Salon Discord de la classe' : 'Rejoindre le Discord' ?></a>
    <p class="side-foot">Connecté : <?= e($compte['email']) ?></p>
  </nav>
  <main class="main" id="contenu">
<?php
    }
    if (($o['annonce'] ?? true) !== false) {
        $a = annonce();
        $t = $a !== null ? texte_annonce($a[0], $a[1]) : null;
        if ($t !== null) $GLOBALS['na_annonce'] = bloc_message($t[0], $t[1]);
    }
}

/* ---------- les cookies (28/12/2026) ---------- */

/* Les cookies nécessaires (connexion, formulaires, classe affichée) marchent sans demander. La mesure d'audience de Cloudflare,
   elle, ne se charge qu'après un « Accepter » : le choix est gardé 6 mois dans na_temoins (« oui » ou « non »), et se change
   depuis « Gérer les cookies », en bas de chaque page. Refuser est aussi simple qu'accepter. */

function choix_temoins(): string
{
    $v = $_COOKIE['na_temoins'] ?? '';
    return in_array($v, ['oui', 'non'], true) ? $v : '';
}

function mesure_html(): string
{
    if (reglage('test') || choix_temoins() !== 'oui') return '';
    return "<script defer src=\"https://static.cloudflareinsights.com/beacon.min.js\" data-cf-beacon='{\"token\": \"c4849740fbf447d280e8785637ef91bf\"}'></script>\n";
}

function bandeau_temoins(): string
{
    return '<section class="temoins" id="bandeau-temoins" data-choix="' . e(choix_temoins()) . '" aria-labelledby="temoins-t"' . (choix_temoins() !== '' ? ' hidden' : '') . '>'
        . '<div><h2 id="temoins-t">Ta vie privée</h2><p>Les cookies nécessaires font marcher ton compte. On aimerait aussi compter les visites, sans savoir qui tu es : tu es d\'accord ? <a href="/confidentialite#temoins">Le détail</a></p></div>'
        . '<form class="temoins-act" method="post" action="/temoins">' . champ_jeton() . '<input type="hidden" name="retour" value="' . e(chemin()) . '">'
        . '<button type="submit" name="choix" value="non">Refuser</button><button type="submit" name="choix" value="oui">Accepter</button></form></section>' . "\n";
}

/** Les conditions d'utilisation, à accepter une fois avant la première vidéo (demande de Weizix, 30/12/2026). */
function conditions_boite(string $action, string $bouton): string
{
    return '<section class="box box-wide achat-box conditions-box" aria-labelledby="cd-t"><p class="eyebrow">Avant de commencer</p>'
        . '<h2 id="cd-t">Les règles de la formation</h2><ul class="puces">'
        . '<li>Ton compte est à toi seul : il ne se prête pas et ne se partage pas.</li>'
        . '<li>Les vidéos ne s\'enregistrent pas, ne se copient pas et ne se revendent pas. Ton nom est affiché dessus.</li>'
        . '<li>C\'est une formation, pas un conseil en investissement : le trading comporte un risque de perte.</li></ul>'
        . '<form method="post" action="' . e($action) . '">' . champ_jeton()
        . '<label class="achat-accord"><input type="checkbox" name="conditions" value="1" required> <span>J\'ai lu et j\'accepte les <a href="/conditions" target="_blank" rel="noopener">conditions d\'utilisation</a>.</span></label>'
        . '<button type="submit" class="btn btn-main">' . e($bouton) . '</button></form></section>';
}

/** « Pour commencer » : les vidéos d'installation du parcours, en haut de « Mon parcours » et du tableau de bord. Vide s'il n'y en a pas,
    et sur le tableau de bord dès qu'elles sont toutes vues. */
function installation_html(array $compte, array $cohorte, array $prog, bool $tableau = false): string
{
    $videos = installation_parcours((int) $cohorte['parcours_id']);
    if ($videos === []) return '';
    [, $vues] = vues_compte((int) $compte['id'], (int) $cohorte['parcours_id']);
    $ouvert = acces_lecon($compte, (int) $videos[0]['id']) !== null;
    $reste = array_filter($videos, static fn($l) => !isset($vues[(int) $l['id']]));
    if ($tableau && (!$ouvert || $reste === [])) return '';
    $apercu = !empty($cohorte['apercu']);
    $h = '<h2 class="bloc-titre"><span>Pour commencer</span>Installe ton poste</h2><ol class="mods mods-installation">';
    $suivante = true;                                // la première pas encore vue est mise en avant
    foreach ($videos as $l) {
        $vue = isset($vues[(int) $l['id']]);
        $ici = $ouvert && !$vue && !$apercu && $suivante;
        if (!$vue) $suivante = false;
        $h .= '<li class="mod' . ($ici ? ' now' : ($ouvert ? '' : ' lock')) . '"><span class="no"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="currentColor"><path d="M7 4.5v15l13-7.5z"/></svg></span>'
            . '<div class="mid"><h3>' . e((string) $l['titre']) . '</h3><small>Vidéo' . ($l['duree'] ? ' · ' . e(duree_video((int) $l['duree'])) : '') . '</small></div><div class="end-side">'
            . ($ouvert ? ($vue ? '<span>Vue</span>' : '') . '<a class="btn ' . ($ici ? 'btn-main' : 'btn-line') . ' btn-sm" href="/installation?l=' . (int) $l['id'] . '" aria-label="' . ($vue ? 'Revoir' : 'Regarder') . ' ' . e((string) $l['titre']) . '">' . ($vue ? 'Revoir' : 'Regarder') . '</a>'
                       : '<span>S\'ouvre avec ton premier module</span>')
            . '</div></li>';
    }
    return $h . '</ol>';
}

/** L'annonce de la page (une fois), à placer là où elle doit s'afficher. */
function annonce_html(): string
{
    $h = (string) ($GLOBALS['na_annonce'] ?? '');
    unset($GLOBALS['na_annonce']);
    return $h;
}

function page_fin(array $o = []): void
{
    $zone = ($o['zone'] ?? 'site') === 'app' ? 'app' : 'site';
    if ($zone === 'app' && compte_courant() !== null) echo "  </main>\n</div>\n";
    ?>
<footer class="foot">
  <div class="wrap foot-in">
    <p>© <?= date('Y') ?> <?= e((string) reglage('nom')) ?>.<?= reglage('test') ? ' Version de test : rien ici n\'est encore ouvert au public.' : '' ?></p>
    <p class="foot-links"><a href="/">Le site</a><a href="mailto:<?= e((string) reglage('contact')) ?>">Nous écrire</a><a href="/conditions-de-vente">Conditions de vente</a><a href="/retractation">Renoncer à un achat ici</a><a href="/conditions">Conditions d'utilisation</a><a href="/confidentialite">Confidentialité</a><a href="/confidentialite#temoins" data-temoins>Gérer les cookies</a><a href="/mentions-legales">Mentions légales</a></p>
  </div>
</footer>
<?= bandeau_temoins() ?>
</body>
</html>
<?php
}

/** Une page d'un seul message (lien expiré, accès refusé, page introuvable). */
function page_message(string $titre, string $h1, string $texte, string $lien = '/', string $libelle = "Revenir à l'accueil"): void
{
    page_debut($titre, ['annonce' => false]);
    ?>
<main class="auth" id="contenu">
  <div class="lights" aria-hidden="true"></div>
  <section class="join auth-card">
    <h1><?= e($h1) ?></h1>
    <p class="auth-text"><?= e($texte) ?></p>
    <a class="btn btn-main btn-full" href="<?= e($lien) ?>"><?= e($libelle) ?></a>
  </section>
</main>
<?php
    page_fin();
}

/**
 * Un champ de formulaire. $o : type, valeur, erreur, aide, autocomplete, placeholder, inputmode, max, mdp (bouton Afficher), facultatif.
 */
function champ(string $nom, string $libelle, array $o = []): string
{
    $id = 'c-' . $nom;
    $type = (string) ($o['type'] ?? 'text');
    $erreur = (string) ($o['erreur'] ?? '');
    $aide = (string) ($o['aide'] ?? '');
    $decrit = [];
    if ($erreur !== '') $decrit[] = $id . '-err';
    if ($aide !== '') $decrit[] = $id . '-aide';

    $attrs = ' class="input" id="' . $id . '" name="' . e($nom) . '" type="' . e($type) . '"';
    if ($type !== 'password') $attrs .= ' value="' . e((string) ($o['valeur'] ?? '')) . '"';
    foreach (['autocomplete', 'placeholder', 'inputmode'] as $a) if (isset($o[$a])) $attrs .= ' ' . $a . '="' . e((string) $o[$a]) . '"';
    if (isset($o['max'])) $attrs .= ' maxlength="' . (int) $o['max'] . '"';
    if (in_array($type, ['email', 'password'], true) || !empty($o['brut'])) $attrs .= ' autocapitalize="none" autocorrect="off" spellcheck="false"';
    if (empty($o['facultatif'])) $attrs .= ' required';
    if ($erreur !== '') $attrs .= ' aria-invalid="true"';
    if ($decrit) $attrs .= ' aria-describedby="' . implode(' ', $decrit) . '"';

    $h = '<div class="field"><label for="' . $id . '">' . e($libelle) . (!empty($o['facultatif']) ? ' <span class="opt-note">(facultatif)</span>' : '') . '</label>';
    if (!empty($o['mdp'])) {
        $h .= '<div class="pw"><input' . $attrs . '><button type="button" class="pw-voir" data-voir="' . $id . '" aria-pressed="false" hidden>Afficher</button></div>';
    } else {
        $h .= '<input' . $attrs . '>';
    }
    if ($erreur !== '') $h .= '<p class="err" id="' . $id . '-err">' . e($erreur) . '</p>';
    if ($aide !== '') $h .= '<p class="hint" id="' . $id . '-aide">' . e($aide) . '</p>';
    return $h . '</div>';
}

function champ_jeton(): string
{
    return '<input type="hidden" name="jeton" value="' . e(jeton_formulaire()) . '">';
}
