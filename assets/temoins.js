/* Noweiz Academy, le bandeau des cookies : « Accepter » et « Refuser » font la même chose que le formulaire, sans recharger la page.
   La mesure d'audience ne se charge que si le choix est « oui ». « Gérer les cookies », en bas de page, rouvre le bandeau. */
(function () {
  'use strict';
  var b = document.getElementById('bandeau-temoins');
  if (!b) return;
  var form = b.querySelector('form'), avant = null;
  function garder(choix) {
    document.cookie = 'na_temoins=' + choix + '; path=/; max-age=' + (180 * 86400) + '; samesite=lax' + (location.protocol === 'https:' ? '; secure' : '');
    b.setAttribute('data-choix', choix);
    b.hidden = true;
    if (avant) { avant.focus(); avant = null; }
  }
  form.addEventListener('submit', function (ev) {
    var choix = ev.submitter ? ev.submitter.value : '';
    if (choix !== 'oui' && choix !== 'non') return;
    ev.preventDefault();
    var recharge = choix === 'non' && b.getAttribute('data-choix') === 'oui';
    garder(choix);
    if (recharge) location.reload();              /* la mesure déjà chargée s'arrête */
  });
  [].slice.call(document.querySelectorAll('[data-temoins]')).forEach(function (a) {
    a.addEventListener('click', function (ev) {
      ev.preventDefault();
      avant = a; b.hidden = false;
      b.querySelector('button').focus();
    });
  });
})();
