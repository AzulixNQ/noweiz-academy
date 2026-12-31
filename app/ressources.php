<?php
declare(strict_types=1);

/* Les fichiers à télécharger d'un parcours (31/12/2026) : le template MotiveWave de Nojah, par exemple. L'équipe les ajoute depuis
   l'espace formateur, l'élève les trouve en haut à droite de « Mon parcours ». Rangés hors du site, dans <données>/ressources, sous
   un nom tiré au hasard ; téléchargés sous leur vrai nom, seulement par qui a ses vidéos ouvertes. */

const RESSOURCE_MAX = 20 * 1024 * 1024;
const RESSOURCE_TYPES = ['zip', 'pdf', 'png', 'jpg', 'jpeg', 'webp', 'txt', 'csv', 'xlsx'];

function dossier_ressources(): string
{
    $d = dossier_donnees() . '/ressources';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d;
}

function ressources_parcours(int $parcours_id): array
{
    return lignes('SELECT * FROM ressources WHERE parcours_id = ? ORDER BY cree_le DESC, id DESC', [$parcours_id]);
}

function ressource_par_id(int $id): ?array
{
    return ligne('SELECT * FROM ressources WHERE id = ?', [$id]);
}

function fichier_ressource(array $r): ?string
{
    if (!preg_match('/^[a-f0-9]{32}\.bin$/', (string) $r['fichier'])) return null;
    $f = dossier_ressources() . '/' . $r['fichier'];
    return is_file($f) ? $f : null;
}

/** Un élève peut-il télécharger les fichiers de cette classe ? Comme ses vidéos : dès qu'un module est ouvert. */
function ressources_ouvertes(array $prog, array $cohorte): bool
{
    if (!empty($cohorte['apercu'])) return true;
    foreach ($prog as $m) if ($m['ouvert']) return true;
    return false;
}

/** La ressource, si ce compte y a droit ; sinon null. */
function acces_ressource(array $compte, int $id): ?array
{
    $r = ressource_par_id($id);
    if ($r === null) return null;
    foreach (cohortes_visibles($compte) as $c) {
        if ((int) $c['parcours_id'] === (int) $r['parcours_id'] && ressources_ouvertes(progression($compte, $c), $c) && conditions_a_jour($compte)) return $r;
    }
    return null;
}

/** Ajoute le fichier reçu (champ « fichier »). Renvoie un message d'erreur, ou '' si tout va bien. */
function ressource_ajouter(int $parcours_id, string $titre, string $note): string
{
    $f = $_FILES['fichier'] ?? null;
    if (!is_array($f) || !is_string($f['tmp_name'] ?? null) || (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 'Choisis le fichier.';
    if (in_array((int) $f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || (int) ($f['size'] ?? 0) > RESSOURCE_MAX) return 'Ce fichier est trop lourd (20 Mo au plus).';
    if ((int) $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return "L'envoi s'est coupé : recommence.";
    // le nom proposé au téléchargement : lettres, chiffres, espaces et . _ - ( ) seulement
    $nom = trim((string) preg_replace('/[^\p{L}\p{N} ._()\-]+/u', '_', basename(str_replace('\\', '/', (string) $f['name']))), ' .');
    $ext = strtolower(pathinfo($nom, PATHINFO_EXTENSION));
    if ($nom === '' || !in_array($ext, RESSOURCE_TYPES, true)) return 'Ce type de fichier ne passe pas. Mets-le dans un .zip.';
    if ($titre === '') $titre = pathinfo($nom, PATHINFO_FILENAME);
    $range = bin2hex(random_bytes(16)) . '.bin';
    if (!@move_uploaded_file($f['tmp_name'], dossier_ressources() . '/' . $range)) return "Le fichier n'a pas pu être rangé. Réessaie dans un instant.";
    @chmod(dossier_ressources() . '/' . $range, 0600);
    requete('INSERT INTO ressources (parcours_id, titre, note, nom, fichier, taille, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$parcours_id, mb_substr($titre, 0, 120), $note !== '' ? $note : null, mb_substr($nom, -160), $range, (int) filesize(dossier_ressources() . '/' . $range), time()]);
    return '';
}

function ressource_effacer(array $r): void
{
    requete('DELETE FROM ressources WHERE id = ?', [$r['id']]);
    $f = fichier_ressource($r);
    if ($f !== null) @unlink($f);
}

function taille_lisible(int $octets): string
{
    if ($octets < 1024 * 1024) return max(1, (int) round($octets / 1024)) . ' Ko';
    return number_format($octets / 1024 / 1024, 1, ',', '') . ' Mo';
}

/** Envoie le fichier en téléchargement, sous son vrai nom. */
function servir_ressource(array $r, string $fichier): void
{
    header_remove('X-Powered-By');
    header('Content-Type: application/octet-stream');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    $simple = preg_replace('/[^A-Za-z0-9 ._()\-]/', '_', (string) $r['nom']);
    header('Content-Disposition: attachment; filename="' . $simple . '"; filename*=UTF-8\'\'' . rawurlencode((string) $r['nom']));
    header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Content-Length: ' . filesize($fichier));
    if (methode() === 'HEAD') return;
    readfile($fichier);
}
