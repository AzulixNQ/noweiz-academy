<?php
declare(strict_types=1);

/* La page où Whop ramène l'acheteur. Elle ne donne aucun accès : c'est le message de Whop au site qui l'ouvre. */

$compte = compte_courant();
$contact = (string) reglage('contact');
if ($compte !== null) {
    page_message('Paiement envoyé', 'Merci !', 'Ton accès s\'ouvre dans la minute qui suit la confirmation de ta banque. Si rien n\'a changé dans 10 minutes, écris-nous : ' . $contact . '.', '/espace', 'Aller à mon espace');
} else {
    page_message('Paiement envoyé', 'Merci ! Regarde tes e-mails.', 'On t\'envoie un lien pour créer ton compte, à l\'adresse donnée au paiement. Il arrive dans les minutes qui viennent (regarde aussi les indésirables). Rien reçu ? Écris-nous : ' . $contact . '.', '/connexion', 'J\'ai déjà un compte');
}
