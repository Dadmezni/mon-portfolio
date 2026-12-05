/* Couche premium : additive, ne dépend d'aucune bibliothèque, respecte prefers-reduced-motion. */
(function () {
  'use strict';
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (id) { return document.getElementById(id); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* 1. Halo des cartes (souris uniquement) */
  if (!reduce && matchMedia('(hover: hover)').matches) {
    $$('.project-card, .skill-card, .service-card, .cert-card, .recommendation-card, .stat').forEach(function (c) {
      c.addEventListener('pointermove', function (e) {
        var r = c.getBoundingClientRect();
        c.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        c.style.setProperty('--my', (e.clientY - r.top) + 'px');
      }, { passive: true });
    });
  }

  /* 2. Compteurs des statistiques (valeurs réelles de la page, lues dans data-count) */
  if (!reduce) {
    $$('[data-count]').forEach(function (el) {
      var end = +el.dataset.count, suf = el.dataset.suffix || '';
      el.textContent = '0' + suf;
      var io = new IntersectionObserver(function (es) {
        if (!es[0].isIntersecting) return;
        io.disconnect();
        var t0 = performance.now();
        (function step(t) {
          var p = Math.min(1, (t - t0) / 1100);
          el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3))) + suf;
          if (p < 1) requestAnimationFrame(step);
        })(t0);
      }, { threshold: 0.6 });
      io.observe(el);
    });
  }

  /* 3. Timeline : le trait suit le défilement */
  var tl = document.querySelector('.timeline');
  if (tl) {
    var items = $$('.timeline-item', tl), tick = false;
    var update = function () {
      tick = false;
      var r = tl.getBoundingClientRect(), line = innerHeight * 0.6;
      tl.style.setProperty('--tl', Math.max(0, Math.min(1, (line - r.top) / r.height)) * 100 + '%');
      items.forEach(function (i) { i.classList.toggle('is-active', i.getBoundingClientRect().top < line); });
    };
    addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(update); } }, { passive: true });
    addEventListener('resize', update);
    update();
  }

  /* 4. Schéma d'architecture interactif */
  var arch = document.querySelector('.arch');
  if (arch) {
    if (reduce) $$('.pkt', arch).forEach(function (p) { p.remove(); });
    var nodes = $$('.arch-node', arch), edges = $$('.arch-edge', arch);
    var select = function (n) {
      nodes.forEach(function (x) {
        var on = x === n;
        x.classList.toggle('on', on);
        x.setAttribute('aria-pressed', String(on));
      });
      var ids = (n.dataset.edges || '').split(' ');
      edges.forEach(function (e) { e.classList.toggle('on', ids.indexOf(e.id) !== -1); });
      $('arch-title').textContent = n.dataset.title;
      $('arch-tech').replaceChildren.apply($('arch-tech'), n.dataset.tech.split(',').map(function (t) {
        var li = document.createElement('li');
        li.textContent = t;
        return li;
      }));
      var pr = n.dataset.projects || '';
      $('arch-projects').textContent = pr.split(',').join(', ');
      $('arch-meta').hidden = !pr;
    };
    nodes.forEach(function (n) {
      n.addEventListener('click', function () { select(n); });
      n.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); select(n); }
      });
    });
    select($('n-backend'));
  }
})();