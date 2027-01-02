<?php
declare(strict_types=1);

/* Noweiz Academy : toutes les pages passent par ici. Les fichiers de app/ ne sont pas lisibles depuis le web. */

require __DIR__ . '/app/demarrage.php';

verifier_adresse();

$pages = [
    '/' => 'accueil',
    '/connexion' => 'connexion',
    '/inscription' => 'inscription',
    '/deconnexion' => 'deconnexion',
    '/espace' => 'espace',
    '/compte' => 'compte',
    '/admin' => 'admin',
    '/confirmer' => 'confirmer',
    '/mot-de-passe-oublie' => 'mdp_oublie',
    '/nouveau-mot-de-passe' => 'mdp_nouveau',
    '/confidentialite' => 'confidentialite',
    '/mentions-legales' => 'mentions',
    '/conditions' => 'conditions',
    '/liste-attente/confirmer' => 'liste_confirmer',
    '/liste-attente/desinscription' => 'liste_desinscription',
    '/admin/liste-attente' => 'admin_liste',
    '/admin/liste-attente.csv' => 'admin_liste_csv',
    '/parcours' => 'parcours',
    '/installation' => 'installation',
    '/calendrier' => 'calendrier',
    '/debloquer' => 'debloquer',
    '/module' => 'module',
    '/quiz' => 'quiz',
    '/lives' => 'lives',
    '/certificat' => 'certificat',
    '/certificat/fichier' => 'certificat_fichier',
    '/temoins' => 'temoins',
    '/conditions-de-vente' => 'ventes',
    '/video' => 'video',
    '/diapo' => 'diapo',
    '/admin/essai' => 'admin_essai',
    '/admin/courriel' => 'admin_courriel',
    '/formateur' => 'formateur',
    '/formateur/module' => 'formateur_module',
    '/formateur/lecon' => 'formateur_lecon',
    '/formateur/question' => 'formateur_question',
    '/formateur/cohorte' => 'formateur_cohorte',
    '/formateur/envoi' => 'formateur_envoi',
    '/sante' => 'sante',
    '/whop' => 'whop',
    '/acces' => 'acces',
    '/solde' => 'solde',
    '/merci' => 'merci',
    '/admin/paiement' => 'admin_paiement',
    '/admin/discord' => 'admin_discord',
    '/discord' => 'discord',
    '/fichier' => 'fichier',
    '/appel' => 'appel',
    '/appel/agenda' => 'appel_agenda',
    '/formateur/appels' => 'formateur_appels',
    '/formateur/appareils' => 'formateur_appareils',
    '/retractation' => 'retractation',
    '/omegga' => 'omegga',
];

if (!in_array(methode(), ['GET', 'HEAD', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit;
}

if (chemin() === '/classement') rediriger('/espace');     // retiré le 28/12/2026

$page = $pages[chemin()] ?? null;
if ($page === null) {
    http_response_code(404);
    page_message('Page introuvable', 'Cette page n\'existe pas.', 'L\'adresse est peut-être mal recopiée.', '/', "Revenir à l'accueil");
    exit;
}

require __DIR__ . '/app/pages/' . $page . '.php';
