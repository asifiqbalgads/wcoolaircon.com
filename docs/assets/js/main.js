/* W COOL AIRCON — site interactions (vanilla, dependency-free) */
(function () {
  'use strict';

  /* ---------- Sticky header shadow ---------- */
  var header = document.querySelector('.site-header');
  if (header) {
    var onScroll = function () {
      header.classList.toggle('is-stuck', window.scrollY > 8);
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------- Desktop dropdowns (hover + click + keyboard) ---------- */
  var drops = Array.prototype.slice.call(document.querySelectorAll('.main-nav > li.has-drop'));
  var closeAll = function (except) {
    drops.forEach(function (li) {
      if (li !== except) {
        li.classList.remove('is-open');
        var t = li.querySelector('.nav-drop-toggle');
        if (t) t.setAttribute('aria-expanded', 'false');
      }
    });
  };
  drops.forEach(function (li) {
    var toggle = li.querySelector('.nav-drop-toggle');
    if (!toggle) return;
    var hoverTimer;
    li.addEventListener('mouseenter', function () {
      if (window.matchMedia('(hover:hover) and (min-width:961px)').matches) {
        clearTimeout(hoverTimer);
        closeAll(li);
        li.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
      }
    });
    li.addEventListener('mouseleave', function () {
      if (window.matchMedia('(hover:hover) and (min-width:961px)').matches) {
        hoverTimer = setTimeout(function () {
          li.classList.remove('is-open');
          toggle.setAttribute('aria-expanded', 'false');
        }, 140);
      }
    });
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      var open = li.classList.contains('is-open');
      closeAll();
      if (!open) {
        li.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
      }
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeAll();
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.main-nav')) closeAll();
  });

  /* ---------- Mobile navigation ---------- */
  var navToggle = document.querySelector('.nav-toggle');
  var mobileNav = document.getElementById('mobile-nav');
  if (navToggle && mobileNav) {
    navToggle.addEventListener('click', function () {
      var open = navToggle.getAttribute('aria-expanded') === 'true';
      navToggle.setAttribute('aria-expanded', String(!open));
      mobileNav.classList.toggle('is-open', !open);
      document.body.style.overflow = !open ? 'hidden' : '';
    });
    mobileNav.querySelectorAll('.m-toggle').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var panel = document.getElementById(btn.getAttribute('aria-controls'));
        var open = btn.getAttribute('aria-expanded') === 'true';
        btn.setAttribute('aria-expanded', String(!open));
        if (panel) panel.classList.toggle('is-open', !open);
      });
    });
  }

  /* ---------- Reveal on scroll (subtle) ---------- */
  if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion:reduce)').matches) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          en.target.classList.add('is-visible');
          io.unobserve(en.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ---------- Enquiry forms: Name · Phone · Service Type · Description ----------
     No fake success. If FORM_ENDPOINT is configured in config.js the form POSTs
     for real; otherwise the details are handed to WhatsApp (a real delivery path). */
  var CFG = window.WCOOL_CONFIG || {};

  function setInvalid(field, bad) {
    field.classList.toggle('is-invalid', bad);
    var input = field.querySelector('input,select,textarea');
    if (input) input.setAttribute('aria-invalid', bad ? 'true' : 'false');
  }

  document.querySelectorAll('form[data-enquiry-form]').forEach(function (form) {
    var status = form.querySelector('.form-status');
    // WordPress posts natively to admin-post.php (nonce + server validation);
    // the static build has no endpoint and hands the enquiry to WhatsApp.
    var isNative = (form.getAttribute('action') || '').indexOf('admin-post.php') > -1;

    function show(kind, html) {
      if (!status) return;
      status.className = 'form-status is-visible form-status--' + kind;
      status.innerHTML = html;
    }

    form.addEventListener('submit', function (e) {
      var fields = Array.prototype.slice.call(form.querySelectorAll('.field'));
      var data = {};
      var ok = true;
      fields.forEach(function (field) {
        var input = field.querySelector('input,select,textarea');
        if (!input) return;
        var value = (input.value || '').trim();
        data[input.name] = value;
        var bad = false;
        if (input.hasAttribute('required') && !value) bad = true;
        if (!bad && input.name === 'phone' && value) {
          bad = !/^[+\d][\d\s\-()]{6,19}$/.test(value);
        }
        if (!bad && input.name === 'name' && value) bad = value.length < 2;
        setInvalid(field, bad);
        if (bad && ok) { input.focus(); ok = false; }
        if (bad) ok = false;
      });
      if (!ok) {
        e.preventDefault();
        show('err', 'Please complete the highlighted fields.');
        return;
      }

      if (isNative) {
        return; // let the real POST to WordPress proceed
      }

      e.preventDefault();
      var endpoint = form.getAttribute('data-endpoint') || CFG.FORM_ENDPOINT || '';

      if (endpoint) {
        show('info', 'Sending your request…');
        fetch(endpoint, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify(data)
        }).then(function (res) {
          if (!res.ok) throw new Error('bad status');
          form.reset();
          show('ok', 'Thank you — your request has been received. We reply within 1 hour (max).');
        }).catch(function () {
          show('err', 'Something went wrong sending this form. Please WhatsApp us at <a href="https://wa.me/6586278810">+65 8627 8810</a>.');
        });
        return;
      }

      /* No endpoint configured: hand the enquiry to WhatsApp — a real message,
         never a fake confirmation. */
      var msg = [
        'Hi W COOL AIRCON, I would like to request a quote.',
        '',
        'Name: ' + data.name,
        'Phone: ' + data.phone,
        'Service: ' + data.service,
        'Details: ' + (data.description || '—')
      ].join('\n');
      show('info', 'Opening WhatsApp with your details — press send and we will reply within 1 hour (max). ' +
        'Alternatively call <a href="tel:+6586278810">+65 8627 8810</a>.');
      window.open('https://wa.me/6586278810?text=' + encodeURIComponent(msg), '_blank', 'noopener');
    });
  });

  /* ---------- Footer year ---------- */
  document.querySelectorAll('[data-year]').forEach(function (el) {
    el.textContent = String(new Date().getFullYear());
  });
})();
