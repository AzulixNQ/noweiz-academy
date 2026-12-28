/* Noweiz Academy, le lecteur des vidéos de cours : nos propres boutons (le menu du navigateur propose « Télécharger »), le nom de
   l'élève posé sur l'image, qui change de place, et un plein écran qui garde ce nom à l'écran. Sans ce script, la vidéo se lit
   avec les boutons du navigateur. */
(function () {
  'use strict';
  var IC = {
    lire: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l13-7.5z"/></svg>',
    pause: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 4.5h4.2v15H6zM13.8 4.5H18v15h-4.2z"/></svg>',
    son: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4.5v-15L8 9zM15.5 8.2v7.6a4.5 4.5 0 0 0 0-7.6z"/></svg>',
    muet: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4.5v-15L8 9zM21 9.7l-1.3-1.3-2 2-2-2-1.3 1.3 2 2.100-2 2 1.3 1.3 2-2 2 2 1.3-1.3-2-2z"/></svg>',
    plein: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6v2H6v4H4zM14 4h6v6h-2V6h-4zM4 14h2v4h4v2H4zM18 14h2v6h-6v-2h4z"/></svg>'
  };
  function temps(s) {
    s = isFinite(s) ? Math.floor(s) : 0;
    var h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60, r = ('0' + s % 60).slice(-2);
    return (h ? h + ':' + ('0' + m).slice(-2) : m) + ':' + r;
  }
  function bouton(html, nom, fait) {
    var b = document.createElement('button');
    b.type = 'button'; b.innerHTML = html; b.setAttribute('aria-label', nom);
    b.addEventListener('click', fait);
    return b;
  }
  [].slice.call(document.querySelectorAll('[data-lecteur]')).forEach(function (boite) {
    var v = boite.querySelector('video'), nom = boite.querySelector('[data-lecteur-nom]'), repos = 0, glisse = false;
    if (!v) return;
    v.controls = false;
    boite.tabIndex = -1;
    boite.addEventListener('contextmenu', function (ev) { ev.preventDefault(); });
    function jouer() { if (v.paused) { var p = v.play(); if (p && p.catch) p.catch(function () {}); } else v.pause(); }
    function plein() {
      if (document.fullscreenElement === boite) { document.exitFullscreen(); return; }
      if (boite.requestFullscreen) { boite.requestFullscreen().catch(function () { boite.classList.toggle('lecteur-plein'); }); return; }
      boite.classList.toggle('lecteur-plein');            /* iPhone : le plein écran du navigateur enlèverait le nom */
    }
    var gros = bouton(IC.lire, 'Lire la vidéo', jouer); gros.className = 'lecteur-gros';
    var barre = document.createElement('div'); barre.className = 'lecteur-barre';
    var piste = document.createElement('input');
    piste.type = 'range'; piste.min = 0; piste.max = 1000; piste.step = 1; piste.value = 0; piste.className = 'lecteur-piste'; piste.setAttribute('aria-label', 'Avancer dans la vidéo');
    var lire = bouton(IC.lire, 'Lire', jouer);
    var recul = bouton('−10 s', 'Reculer de 10 secondes', function () { v.currentTime = Math.max(0, v.currentTime - 10); });
    var avance = bouton('+10 s', 'Avancer de 10 secondes', function () { v.currentTime = Math.min(v.duration || 0, v.currentTime + 10); });
    recul.className = avance.className = 'lecteur-saut';
    var heure = document.createElement('span'); heure.className = 'lecteur-temps';
    var vide = document.createElement('span'); vide.className = 'lecteur-vide';
    var vites = [1, 1.25, 1.5, 2, 0.75];
    var vite = bouton('×1', 'Vitesse de lecture : 1', function () {
      var n = vites[(vites.indexOf(v.playbackRate) + 1) % vites.length];
      v.playbackRate = n; vite.textContent = '×' + String(n).replace('.', ','); vite.setAttribute('aria-label', 'Vitesse de lecture : ' + String(n).replace('.', ','));
    });
    var muet = bouton(IC.son, 'Couper le son', function () { v.muted = !v.muted; });
    var volume = document.createElement('input');
    volume.type = 'range'; volume.min = 0; volume.max = 100; volume.value = Math.round(v.volume * 100); volume.className = 'lecteur-son'; volume.setAttribute('aria-label', 'Volume');
    volume.addEventListener('input', function () { v.volume = volume.value / 100; v.muted = v.volume === 0; });
    var grand = bouton(IC.plein, 'Plein écran', plein);
    [piste, lire, recul, avance, heure, vide, vite, muet, volume, grand].forEach(function (x) { barre.appendChild(x); });
    boite.appendChild(gros); boite.appendChild(barre);

    function dire() {
      heure.textContent = temps(v.currentTime) + ' / ' + temps(v.duration);
      if (!glisse && v.duration) piste.value = Math.round(1000 * v.currentTime / v.duration);
      piste.setAttribute('aria-valuetext', temps(v.currentTime));
    }
    function montrer() {
      boite.removeAttribute('data-repos'); clearTimeout(repos);
      if (!v.paused) repos = setTimeout(function () { boite.setAttribute('data-repos', ''); }, 2600);
    }
    piste.addEventListener('input', function () { glisse = true; if (v.duration) { v.currentTime = piste.value / 1000 * v.duration; } });
    piste.addEventListener('change', function () { glisse = false; });
    v.addEventListener('click', jouer);
    ['timeupdate', 'loadedmetadata', 'durationchange', 'seeked'].forEach(function (n) { v.addEventListener(n, dire); });
    v.addEventListener('play', function () { gros.hidden = true; lire.innerHTML = IC.pause; lire.setAttribute('aria-label', 'Mettre en pause'); montrer(); });
    v.addEventListener('pause', function () { gros.hidden = false; lire.innerHTML = IC.lire; lire.setAttribute('aria-label', 'Lire'); montrer(); });
    v.addEventListener('volumechange', function () { var m = v.muted || v.volume === 0; muet.innerHTML = m ? IC.muet : IC.son; muet.setAttribute('aria-label', m ? 'Remettre le son' : 'Couper le son'); });
    boite.addEventListener('pointermove', montrer); boite.addEventListener('pointerdown', montrer); boite.addEventListener('focusin', montrer);
    boite.addEventListener('keydown', function (ev) {
      if (ev.target.tagName === 'INPUT') return;
      if (ev.key === ' ' && ev.target.tagName !== 'BUTTON') { ev.preventDefault(); jouer(); }
      else if (ev.key === 'ArrowRight') { ev.preventDefault(); v.currentTime = Math.min(v.duration || 0, v.currentTime + 5); }
      else if (ev.key === 'ArrowLeft') { ev.preventDefault(); v.currentTime = Math.max(0, v.currentTime - 5); }
      else if (ev.key === 'f') plein();
      else if (ev.key === 'Escape') boite.classList.remove('lecteur-plein');
    });
    dire();

    /* le nom change de place toutes les 14 secondes ; si on l'enlève de la page, la vidéo s'arrête */
    var places = ['', 'p2', 'p3', 'p4', 'p5', 'p6'], ici = 0;
    setInterval(function () {
      if (!nom || !boite.contains(nom) || getComputedStyle(nom).display === 'none' || getComputedStyle(nom).visibility === 'hidden') { v.pause(); v.removeAttribute('src'); v.load(); return; }
      var n = Math.floor(Math.random() * places.length); if (n === ici) n = (n + 1) % places.length;
      ici = n;
      nom.classList.add('cache-nom');
      setTimeout(function () { nom.className = 'lecteur-nom ' + places[ici]; }, 620);
    }, 14000);
  });
})();
