/**
 * El Pirry — interacciones de la página de inicio.
 *
 * Es JavaScript simple, sin dependencias, y NO modifica la lógica del
 * carrito, del menú (Vue) ni de los modales: solo añade efectos visuales
 * (carrusel, aparición al hacer scroll, contadores, barra de progreso) y
 * un atajo de categorías que "hace clic" en los filtros que ya renderiza
 * MenuProductos.vue.
 */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

  /* ---------- Barra de progreso + barra superior + enlace activo ---------- */
  var progress = document.createElement('div');
  progress.className = 'hp-progress';
  progress.setAttribute('aria-hidden', 'true');
  document.body.appendChild(progress);

  var navbar = $('.navbar');
  var navLinks = $$('.navbar .nav-link').filter(function (a) { return !a.classList.contains('cart-nav-btn'); });

  // Cada enlace apunta a una sección: "Inicio" (sin hash) → #inicio
  var spyItems = navLinks.map(function (a) {
    var hash = a.getAttribute('href') && a.getAttribute('href').indexOf('#') > -1
      ? a.getAttribute('href').split('#')[1] : 'inicio';
    var section = hash ? document.getElementById(hash) : null;
    return section ? { link: a, section: section } : null;
  }).filter(Boolean);

  var ticking = false;
  function onScroll() {
    if (ticking) return;
    ticking = true;
    window.requestAnimationFrame(function () {
      var y = window.pageYOffset || document.documentElement.scrollTop;
      var max = document.documentElement.scrollHeight - window.innerHeight;
      progress.style.width = (max > 0 ? Math.min(100, (y / max) * 100) : 0) + '%';
      if (navbar) navbar.classList.toggle('is-scrolled', y > 10);

      // Scrollspy: la última sección cuyo inicio ya pasó la línea de lectura
      var line = y + 140, current = null;
      spyItems.forEach(function (item) {
        if (item.section.offsetTop <= line) current = item;
      });
      spyItems.forEach(function (item) { item.link.classList.toggle('is-active', item === current); });
      ticking = false;
    });
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll);
  onScroll();

  /* ---------- Aparición al hacer scroll ---------- */
  var revealEls = $$('[data-reveal]');
  if ('IntersectionObserver' in window && !reduceMotion) {
    var revealObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) {
          e.target.classList.add('is-visible');
          revealObs.unobserve(e.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealEls.forEach(function (el) { revealObs.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ---------- Carrusel del hero ---------- */
  var slides = $$('.hp-slide');
  var dots = $$('.hp-dot');
  var current = 0, timer = null;

  function goTo(i) {
    if (!slides.length) return;
    current = (i + slides.length) % slides.length;
    slides.forEach(function (s, k) { s.classList.toggle('is-active', k === current); });
    dots.forEach(function (d, k) { d.classList.toggle('is-active', k === current); });
  }
  function startSlider() {
    stopSlider();
    if (reduceMotion || slides.length < 2) return;
    timer = setInterval(function () { goTo(current + 1); }, 5500);
  }
  function stopSlider() { if (timer) { clearInterval(timer); timer = null; } }

  dots.forEach(function (d) {
    d.addEventListener('click', function () {
      goTo(parseInt(d.getAttribute('data-slide'), 10) || 0);
      startSlider();
    });
  });
  document.addEventListener('visibilitychange', function () {
    if (document.hidden) stopSlider(); else startSlider();
  });
  startSlider();

  /* ---------- Palabra rotativa del hero ---------- */
  var rotor = $('#hpRotor');
  if (rotor && !reduceMotion) {
    var words = [];
    try { words = JSON.parse(rotor.getAttribute('data-words') || '[]'); } catch (e) { words = []; }
    if (words.length > 1) {
      var w = 0;
      setInterval(function () {
        if (document.hidden) return;
        rotor.classList.add('is-out');
        setTimeout(function () {
          w = (w + 1) % words.length;
          rotor.textContent = words[w];
          rotor.classList.remove('is-out');
        }, 350);
      }, 2600);
    }
  }

  /* ---------- Parallax suave de las tarjetas flotantes (solo con mouse) ---------- */
  var hero = $('.hp-hero');
  var floats = $$('.hp-float');
  if (hero && floats.length && !reduceMotion && window.matchMedia('(hover: hover)').matches) {
    hero.addEventListener('mousemove', function (e) {
      var r = hero.getBoundingClientRect();
      var dx = (e.clientX - r.left) / r.width - 0.5;
      var dy = (e.clientY - r.top) / r.height - 0.5;
      floats.forEach(function (f) {
        var depth = parseFloat(f.getAttribute('data-depth')) || 10;
        f.style.transform = 'translate(' + (dx * depth).toFixed(1) + 'px,' + (dy * depth).toFixed(1) + 'px)';
      });
    });
    hero.addEventListener('mouseleave', function () {
      floats.forEach(function (f) { f.style.transform = ''; });
    });
  }

  /* ---------- Contadores animados ---------- */
  function animateCount(el) {
    var target = parseFloat(el.getAttribute('data-count'));
    if (isNaN(target)) return;
    var decimals = parseInt(el.getAttribute('data-decimals'), 10) || 0;
    var suffix = el.getAttribute('data-suffix') || '';
    var dur = 1600, t0 = null;
    function frame(ts) {
      if (t0 === null) t0 = ts;
      var p = Math.min(1, (ts - t0) / dur);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = (target * eased).toFixed(decimals) + (p === 1 ? suffix : '');
      if (p < 1) window.requestAnimationFrame(frame);
    }
    window.requestAnimationFrame(frame);
  }
  var counters = $$('[data-count]');
  if ('IntersectionObserver' in window && !reduceMotion) {
    var countObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { animateCount(e.target); countObs.unobserve(e.target); }
      });
    }, { threshold: 0.6 });
    counters.forEach(function (c) { countObs.observe(c); });
  } // sin IO / movimiento reducido: se queda el valor final que ya trae el HTML

  /* ---------- Atajo de categorías → filtro del menú (Vue) ---------- */
  function norm(s) {
    return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }
  function activarCategoria(nombre) {
    var destino = document.getElementById('Productos');
    if (destino) destino.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });

    // Los filtros los dibuja Vue al montar; esperamos a que existan (máx. ~6 s)
    var intentos = 0;
    var espera = setInterval(function () {
      var pill = $$('#vue-menu .menu-pill').filter(function (p) {
        return norm(p.textContent).indexOf(norm(nombre)) > -1;
      })[0];
      if (pill) {
        pill.click();
        clearInterval(espera);
      } else if (++intentos > 40) {
        clearInterval(espera);
      }
    }, 150);
  }
  $$('.hp-cat').forEach(function (btn) {
    btn.addEventListener('click', function () { activarCategoria(btn.getAttribute('data-categoria')); });
  });

  /* ---------- "Latido" del contador del carrito cuando cambia ---------- */
  if ('MutationObserver' in window) {
    [['countCarrito', '#carrito-badge'], ['navCartCount', '.cart-nav-btn']].forEach(function (par) {
      var counter = document.getElementById(par[0]);
      var holder = $(par[1]);
      if (!counter || !holder) return;
      new MutationObserver(function () {
        holder.classList.remove('hp-pulse');
        void holder.offsetWidth; // reinicia la animación
        holder.classList.add('hp-pulse');
      }).observe(counter, { childList: true, characterData: true, subtree: true });
    });
  }
})();
