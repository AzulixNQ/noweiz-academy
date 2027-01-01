<?php
declare(strict_types=1);

/* Réglages de Noweiz Academy. Aucun secret ici : ce fichier est public.
   Les réglages propres au serveur vont dans <dossier de données>/config.local.php, hors du site
   (même forme que ce tableau : seules les clés présentes remplacent celles d'ici). */
return [
    'nom' => 'Noweiz Academy',
    // L'adresse officielle du site : les liens des e-mails sont construits avec elle, jamais avec l'adresse reçue du visiteur.
    'url' => getenv('NA_URL') ?: 'https://academy.noweiz.com',
    // Les autres adresses acceptées (mêmes pages ; les liens des e-mails gardent l'adresse officielle ci-dessus)
    // (test.noweiz.com est renvoyée vers academy.noweiz.com par .htaccess ; elle reste acceptée ici par sécurité)
    'autres_adresses' => ['test.noweiz.com'],
    // Version de test : bandeau « Version de test », pages non référencées. Ouverture au public le 26/11/2026 à 10 h (heure de Paris).
    'test' => getenv('NA_TEST') !== false ? getenv('NA_TEST') === '1' : time() < strtotime('2026-11-26T10:00:00+01:00'),
    // Les prix (définitifs, Weizix le 27/12/2026). « ensuite » : le prix qui remplacera celui du lancement ; il doit vraiment s'appliquer
    // après, sinon retirer la ligne. Pas de « −10 % » affiché : une remise se calcule sur un prix réellement pratiqué avant.
    'prix_visibles' => true,
    'tarifs' => [
        'video' => ['of' => ['prix' => 749.99, 'ensuite' => 833.35], 'ict' => ['prix' => 349.99, 'ensuite' => 388.88], 'pack' => ['prix' => 949.99]],
        'mentorat' => ['of' => ['prix' => 1149.99], 'ict' => ['prix' => 549.99], 'pack' => ['prix' => 1499.99]],
    ],
    // Les paiements (29/12/2026) : tout passe par le Whop de Nojah, « Noweiz Academy ». Pour chaque offre :
    //   « une »  : le prix en une fois [plan, lien de paiement] ;
    //   « deux » : le prix en 2 fois, à 30 jours d'écart (seulement au-dessus de 500 €) ; « echeance » : le montant de chaque paiement ;
    //   « solde » : le plan qui sert à payer le reste en avance, ouvert depuis l'espace de l'élève (/solde).
    // Les boutons de l'accueil ne mènent au paiement qu'à partir de la date d'ouverture. Vider « une » le renvoie à la liste d'attente.
    // Les deux codes de Whop (le secret du webhook et la clé d'API) ne sont pas ici : l'administrateur les colle sur /admin/paiement.
    'paiement' => [
        'video-of' => ['nom' => 'Les vidéos order flow', 'une' => ['plan_5WMEJ7prNJlvJ', 'ch_i1GnXtcdJa6N9Z4'], 'deux' => ['plan_TL9IgaufzTF85', 'ch_RS4XBov8wKyVWjN'], 'solde' => 'plan_8c2294va9jJAL', 'echeance' => 374.99],
        'video-ict' => ['nom' => 'Les vidéos ICT', 'une' => ['plan_dT7BgDxJIM62I', 'ch_UoX240xoanb9muJ']],
        'video-pack' => ['nom' => 'Les vidéos, le pack', 'une' => ['plan_Va4o5r3Lq6I27', 'ch_4955mC9ebhFpKTI'], 'deux' => ['plan_tBIZ7RsazAOTM', 'ch_GYRwrDUrRdvIkvk'], 'solde' => 'plan_nk6VIGfhOy3LL', 'echeance' => 474.99],
        'mentorat-of' => ['nom' => 'Le mentorat order flow', 'une' => ['plan_PFhWKgGYxCI6V', 'ch_vIql3Xpw7Bi9YRC'], 'deux' => ['plan_PM8tUqX6jtuaL', 'ch_eNJhAfV3oC4AhGN'], 'solde' => 'plan_cgFKzjcxpCs3g', 'echeance' => 574.99],
        'mentorat-ict' => ['nom' => 'Le mentorat ICT', 'une' => ['plan_SMwgTfWaRu7xk', 'ch_6fe8tYLQfURbGfS'], 'deux' => ['plan_58FNFmJTqWPz8', 'ch_OZl4tOm8cPUtJAD'], 'solde' => 'plan_4wrBolFkIk24u', 'echeance' => 274.99],
        'mentorat-pack' => ['nom' => 'Le mentorat, le pack', 'une' => ['plan_e0u1Y4JEBur6q', 'ch_TNgiyEyJCGjOapY'], 'deux' => ['plan_rFAtuZliGvyhR', 'ch_PITtohzAKTn5PQg'], 'solde' => 'plan_VaMEnGv4MD1Ki', 'echeance' => 749.99],
    ],
    'whop' => [
        'compte' => 'biz_viMeJ2qeGYAdmH',
        'api' => getenv('NA_WHOP_API') ?: 'https://api.whop.com/api/v1',
        'version' => '2026-12-23',          // la version de l'API et du webhook avec laquelle le code a été écrit
    ],
    'premiere_part' => 0.5,                 // en 2 fois : la part des modules ouverte au premier paiement (Weizix, 30/12/2026 ; avant : le module 1)
    'places_classe' => 20,                  // une classe du mentorat : 20 personnes au plus (Weizix, 30/12/2026)
    // La version des conditions (utilisation et vente). La changer redemande à chaque élève de les accepter avant son prochain module.
    'conditions_version' => '2027-01-01',
    'un_appareil' => true,                  // un élève ne peut entrer que sur un appareil ; l'équipe débloque les autres (1/01/2027, app/appareils.php)
    // Les appels seul avec un formateur (Nojah, 31/12/2026). Une ligne par durée : ajouter « 2h » ici suffit pour la proposer.
    // « plan » : le prix chez Whop [plan, lien de paiement]. Vide : l'appel est montré, sans bouton pour réserver.
    'appels' => [
        '1h' => ['nom' => 'Un appel d\'une heure', 'minutes' => 60, 'prix' => 49.99, 'plan' => ['plan_TAx8FFHRQ5GFK', 'ch_fA8OnKXRcj7jORl']],
    ],
    'appel_delai_heures' => 24,             // on réserve au plus tard la veille
    'appel_horizon_jours' => 30,            // et au plus loin un mois à l'avance
    'appel_garde_minutes' => 30,            // le temps de payer : le créneau est gardé pendant ce temps
    'refus_jours' => 3,                     // 2e paiement refusé : les appels et les replays du mentorat se ferment après ce délai
    'retractation_jours' => 14,             // le délai pour changer d'avis : les vidéos s'ouvrent après, ou tout de suite si l'élève le demande
    'invitation_achat_jours' => 180,        // durée du lien « crée ton compte » envoyé après un achat
    // L'éditeur du site (mentions légales) et le responsable des données (confidentialité).
    // Weizix, 30/12/2026 et 1/01/2027 : « Monsieur Johan, entreprise située à Bordeaux » et l'e-mail, rien d'autre. La loi en demande plus pour vendre (nom complet, adresse postale,
    // SIREN, téléphone : article 1-1 de la loi du 21 juin 2004, articles L111-1 et L221-5 du Code de la consommation). Tant que
    // « complet » est à false, le site ne vend pas (app/paiement.php, vente_manque).
    'editeur' => [
        'complet' => false,
        'nom' => 'Monsieur Johan',   // la société (ou le nom de la personne)
        'forme' => '',               // ex. entrepreneur individuel (EI)
        'adresse' => 'entreprise située à Bordeaux',
        'immatriculation' => '',     // ex. SIREN 123 456 789
        'telephone' => '',
        'directeur' => '',           // le directeur de la publication
        // Le numéro de TVA, ou la mention de la franchise. Depuis le 1/01/2027 c'est l'article L. 233-3 du CIBS ; l'ancienne (article 293 B
        // du CGI) reste acceptée jusqu'au 30/06/2028 (ordonnance n° 2026-671 du 27/07/2026).
        'tva' => 'TVA non applicable, article L. 233-3 du CIBS',
        'mediateur' => '',           // le médiateur de la consommation : nom, adresse, site (obligatoire pour vendre à des particuliers)
    ],
    'discord' => 'https://discord.gg/zVJuSdCjSG',   // le serveur Noweiz HUB, salon d'arrivée (l'ancien lien ouvrait #logs, un salon privé)
    // Les réseaux, affichés sur l'accueil (icône, nom, lien)
    'reseaux' => [
        ['instagram', 'Instagram', 'https://www.instagram.com/fx_nojah'],
        ['tiktok', 'TikTok', 'https://www.tiktok.com/@nojahonorderflow'],
        ['telegram', 'Telegram', 'https://t.me/+zSf9D4ee_4w5NzM0'],
        ['discord', 'Discord', 'https://discord.gg/zVJuSdCjSG'],
    ],
    'hub' => 'https://noweiz.com/',
    // Le partenaire Omegga (accueil, avant les questions). lien : le lien d'affilié Whop de Johan (à mettre quand il a son compte Whop) ;
    // code : le code promo Whop (−10 % à vie, sur chaque renouvellement). visible : false pour retirer la partie.
    // Omegga, le terminal d'Azulix (partenaire) : la partie de l'accueil et la page de vente /omegga.
    // Les boutons « Choisir » mènent au paiement Whop de chaque formule, avec le code déjà appliqué (?promoCode=).
    // « affilie » : le nom d'utilisateur Whop de Johan (@nojah, affilié d'Azulix depuis le 28/11/2026 : 20 % de chaque paiement, renouvellements compris,
    // seulement pour les clients arrivés par ce lien ?a=… ; Whop garde l'attribution 30 jours). Vide : les liens n'ont plus que le code.
    'omegga' => [
        'visible' => true,
        'code' => 'NOWEIZ',
        'affilie' => 'nojah',
        'plans' => [
            'basic' => ['mois' => 'plan_04TdglEF1iQiU', 'an' => 'plan_y05WA34SzuRwn'],
            'pro' => ['mois' => 'plan_jzrkJK4KNKwv5', 'an' => 'plan_JMDmqMUlaQuFO'],
            'max' => ['mois' => 'plan_eTq4cgsAyOqK2', 'an' => 'plan_S6znye1goRs4o'],
        ],
        'contact' => 'support@omegga.app',
    ],

    // La page d'accueil (liste d'attente). ouverture : vide = « 2027 » ; une date (ex. '2027-01-11T18:00:00+01:00') = compte à rebours.
    // compteur : « ouverture » = jusqu'à la date d'ouverture ; « annee » = jusqu'au début de l'année d'ouverture (la date exacte n'est pas encore fixée).
    // 28/12/2026 (liste de Nojah et Weizix) : ouverture le 4 janvier 2027 à 0 h 05 (avant : le 3 janvier à 10 h).
    'ouverture' => '2027-01-04T00:05:00+01:00',
    'compteur' => 'ouverture',
    'compteur_min' => 25,            // le compteur « X inscrits » ne s'affiche qu'à partir de ce nombre d'inscrits confirmés

    // Le dossier des données (base, journal), par rapport au dossier du site. Il doit être HORS de tout dossier lisible par le web.
    // Chez OVH, le site est dans hub/academy (le dépôt du HUB) : deux niveaux plus haut, on est à la racine de l'hébergement.
    'donnees' => '../../academy-donnees',

    // La base. Vide : un fichier SQLite dans le dossier de données. Plus tard, MySQL :
    // 'base' => ['dsn' => 'mysql:host=...;dbname=...;charset=utf8mb4', 'utilisateur' => '...', 'mot_de_passe' => '...'] dans config.local.php.
    'base' => ['dsn' => '', 'utilisateur' => '', 'mot_de_passe' => ''],

    // Les e-mails automatiques. transport : « mail » (envoi par l'hébergement) ou « fichier » (essais : rien ne part).
    'courriel' => [
        'transport' => getenv('NA_COURRIER') ?: 'mail',
        'expediteur' => 'contact@noweiz.com',        // l'adresse affichée : on peut y répondre (chez OVH, elle renvoie vers la boîte contact@noweiz.fr)
        'retours' => 'contact@noweiz.com',   // l'enveloppe : une adresse qui existe (les serveurs refusent un expéditeur inconnu) ; les e-mails non livrés reviennent dans la boîte contact
        'nom' => 'Noweiz Academy',
        // Passer par la boîte contact@noweiz.fr quand elle est branchée (/admin/courriel) ? Mis à false le 25/11 à minuit :
        // ses envois sont acceptés par OVH mais n'arrivent pas (22/11, et encore le 25/11 à 23:53), alors que ceux de
        // l'hébergement arrivent de nouveau depuis le 25/11 à 21:51. Remettre à true quand un essai par la boîte arrive.
        'par_boite' => getenv('NA_PAR_BOITE') !== false ? getenv('NA_PAR_BOITE') === '1' : false,
    ],
    'contact' => 'nojweiahzix@gmail.com',   // l'adresse donnée sur le site et dans les e-mails (Weizix, 30/12/2026 ; avant : contact@noweiz.com)

    'session_jours' => 30,          // durée d'une connexion
    'invitation_jours' => 7,        // durée d'un lien d'invitation
    'confirmation_heures' => 48,    // durée du lien « confirme ton adresse »
    'mdp_lien_minutes' => 60,       // durée du lien « mot de passe oublié »
    'mdp_min' => 8,                 // longueur minimale d'un mot de passe
];
