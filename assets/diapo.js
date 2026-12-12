/* La diapo sous la vidéo d'une leçon : flèches, points, numéro de page, flèches du clavier, plein écran.
   Elle sert aussi aux fiches en vraies pages (app/fiches.php), dont la hauteur suit la page affichée sur téléphone.
   Sans JavaScript, les pages se font défiler à la main (défilement horizontal aimanté). */
(function () {
  document.querySelectorAll('[data-diapo]').forEach(function (d) {
    var piste = d.querySelector('[data-diapo-piste]'), cadre = d.querySelector('[data-diapo-cadre]');
    var pages = piste.querySelectorAll('.diapo-page'), n = pages.length;
    var prec = d.querySelector('[data-diapo-prec]'), suiv = d.querySelector('[data-diapo-suiv]');
    var num = d.querySelector('[data-diapo-num]'), pied = d.querySelector('[data-diapo-pied]');
    var points = d.querySelector('[data-diapo-points]'), plein = d.querySelector('[data-diapo-plein]');
    if (!n) return;
    var cur = 0, pts = [];
    for (var i = 0; i < n; i++) {
      (function (k) {
        var b = document.createElement('button');
        b.type = 'button'; b.setAttribute('aria-label', 'Page ' + (k + 1));
        b.addEventListener('click', function () { aller(k); });
        points.appendChild(b); pts.push(b);
      })(i);
    }
    function aller(k) {
      k = Math.max(0, Math.min(n - 1, k));
      piste.scrollTo({ left: k * piste.clientWidth, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    }
    // fiche en vraies pages : sur téléphone, chaque page a sa hauteur ; le cadre prend celle de la page affichée
    var fiche = d.classList.contains('diapo-fiche');
    function hauteur() {
      if (!fiche) return;
      var p = pages[cur]; if (!p) return;
      var etroit = getComputedStyle(p).aspectRatio === 'auto' && !document.fullscreenElement;
      piste.style.height = etroit ? p.scrollHeight + 'px' : '';
    }
    function maj() {
      cur = Math.round(piste.scrollLeft / Math.max(1, piste.clientWidth));
      hauteur();
      num.textContent = 'Page ' + (cur + 1) + ' / ' + n;
      prec.disabled = cur === 0; suiv.disabled = cur === n - 1;
      pts.forEach(function (b, k) { b.setAttribute('aria-current', k === cur ? 'true' : 'false'); });
    }
    prec.hidden = suiv.hidden = pied.hidden = false;
    if (n < 2) { prec.hidden = suiv.hidden = true; points.hidden = true; }
    prec.addEventListener('click', function () { aller(cur - 1); });
    suiv.addEventListener('click', function () { aller(cur + 1); });
    var t = null;
    piste.addEventListener('scroll', function () { clearTimeout(t); t = setTimeout(maj, 60); }, { passive: true });
    window.addEventListener('resize', function () { piste.scrollLeft = cur * piste.clientWidth; hauteur(); });
    piste.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); aller(cur + 1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); aller(cur - 1); }
    });
    cadre.addEventListener('keydown', function (e) {
      if (!document.fullscreenElement) return;
      if (e.key === 'ArrowRight') { e.preventDefault(); aller(cur + 1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); aller(cur - 1); }
    });
    d.querySelectorAll('img').forEach(function (im) { im.addEventListener('contextmenu', function (e) { e.preventDefault(); }); });
    if (!cadre.requestFullscreen) plein.hidden = true;
    plein.addEventListener('click', function () {
      var k = cur;
      cadre.requestFullscreen().then(function () { piste.focus(); piste.scrollLeft = k * piste.clientWidth; }).catch(function () {});
    });
    document.addEventListener('fullscreenchange', function () { var k = cur; requestAnimationFrame(function () { piste.scrollLeft = k * piste.clientWidth; maj(); }); });
    maj();
  });
})();
