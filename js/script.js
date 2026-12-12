/* DineFlow - shared scripts: layout, animations, forms, filters */
var root = document.documentElement;

/* ---------- Small helpers used by pages ---------- */
function toggleForm(id) {
  var el = document.getElementById(id);
  if (!el) return;
  var wasOpen = el.classList.contains('open');
  document.querySelectorAll('.add-item-form, .pay-form').forEach(function (f) { f.classList.remove('open'); });
  el.classList.toggle('open', !wasOpen);
}

/* print one block of the page (bill, report) with the browser print dialog */
function dfPrint(id) {
  var el = document.getElementById(id);
  if (!el) return;
  el.classList.add('print-target');
  document.body.classList.add('printing');
  window.print();
  document.body.classList.remove('printing');
  el.classList.remove('print-target');
}

function toggleChatBox(id) {
  var el = document.getElementById(id);
  if (el) el.classList.toggle('chat-open');
}

function toggleOrderDetails(id, bar) {
  var el = document.getElementById(id);
  if (!el) return;
  el.classList.toggle('open');
  if (bar) bar.classList.toggle('open');
}

function toggleBell() {
  var d = document.getElementById('bell-dropdown');
  if (d) d.classList.toggle('open');
}

var menuCat = 'all', menuQuery = '';

function applyMenuFilter() {
  document.querySelectorAll('[data-category]').forEach(function (c) {
    var name = (c.getAttribute('data-name') || c.textContent || '').toLowerCase();
    var okCat = menuCat === 'all' || c.getAttribute('data-category') === menuCat;
    c.classList.toggle('hide', !(okCat && (!menuQuery || name.indexOf(menuQuery) !== -1)));
  });
}

function filterMenu(cat) {
  menuCat = cat;
  document.querySelectorAll('.filter-chip').forEach(function (b) {
    b.classList.toggle('active', b.getAttribute('data-filter') === cat);
  });
  applyMenuFilter();
}

function searchMenu(q) {
  menuQuery = (q || '').toLowerCase().trim();
  applyMenuFilter();
}

function filterSelectOptions(inputId, selectId) {
  var q = (document.getElementById(inputId).value || '').toLowerCase();
  var sel = document.getElementById(selectId);
  if (!sel) return;
  Array.prototype.forEach.call(sel.options, function (opt) {
    if (opt.value) opt.hidden = q && opt.text.toLowerCase().indexOf(q) === -1;
  });
}

/* ---------- Confirm dialogs (SweetAlert2) ---------- */
function dfAsk(opts) {
  var base = {
    icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes', cancelButtonText: 'No', buttonsStyling: false,
    customClass: { popup: 'dineflow-swal', confirmButton: 'dineflow-swal-confirm', cancelButton: 'dineflow-swal-cancel' }
  };
  if (typeof Swal === 'undefined') return Promise.resolve({ isConfirmed: window.confirm(opts.text || 'Are you sure?') });
  return Swal.fire(Object.assign(base, opts));
}

function dfSwalConfirm(msg) {
  return dfAsk({ title: 'Please confirm', text: msg || 'Are you sure?' });
}

/* ---------- Page start ---------- */
document.addEventListener('DOMContentLoaded', function () {
  /* confirm before submitting forms marked swal-confirm */
  document.querySelectorAll('form[onsubmit*="confirm"]').forEach(function (form) {
    var m = (form.getAttribute('onsubmit') || '').match(/confirm\(['"]([^'"]*)['"]\)/);
    form.removeAttribute('onsubmit');
    form.classList.add('swal-confirm');
    if (m) form.setAttribute('data-msg', m[1]);
  });
  document.querySelectorAll('form.swal-confirm').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      dfSwalConfirm(form.getAttribute('data-msg')).then(function (r) {
        if (r.isConfirmed) {
          form.classList.remove('swal-confirm');
          root.classList.add('loading');
          HTMLFormElement.prototype.submit.call(form);
        }
      });
    });
  });

  /* bars that grow to a value: <i data-w="60"> */
  document.querySelectorAll('[data-w]').forEach(function (b) {
    var step = Math.round(parseFloat(b.getAttribute('data-w')) / 5) * 5;
    setTimeout(function () { b.classList.add('w' + Math.max(0, Math.min(100, step))); }, 80);
  });

  /* welcome splash right after login */
  var splash = document.getElementById('splash');
  if (splash && sessionStorage.getItem('dfWelcome')) {
    sessionStorage.removeItem('dfWelcome');
    showSplash(splash, null, 1100);
  }

  /* flash messages disappear by themselves */
  document.querySelectorAll('.message').forEach(function (m) {
    setTimeout(function () { m.classList.add('fade-out'); setTimeout(function () { m.remove(); }, 450); }, 5000);
  });
});

/* login form: remember to greet, and show a button spinner */
document.addEventListener('submit', function (e) {
  var f = e.target;
  if (f.classList && f.classList.contains('auth-form')) sessionStorage.setItem('dfWelcome', '1');
  setTimeout(function () {
    if (e.defaultPrevented || f.classList.contains('swal-confirm')) return;
    root.classList.add('loading');
    var b = f.querySelector('button[type=submit], button:not([type])');
    if (b) b.classList.add('is-loading');
  }, 0);
});

/* top progress bar while moving to another page */
document.addEventListener('click', function (e) {
  var a = e.target.closest('a[href]');
  if (!a || e.defaultPrevented || a.target === '_blank' || a.hasAttribute('data-logout')) return;
  var h = a.getAttribute('href');
  if (!h || h.charAt(0) === '#' || /^(javascript|mailto|tel):/.test(h) || e.ctrlKey || e.metaKey) return;
  if (a.host && a.host !== location.host) return;
  root.classList.add('loading');
});
window.addEventListener('pageshow', function () { root.classList.remove('loading'); });

/* ---------- Sidebar (phone and tablet) ---------- */
document.addEventListener('click', function (e) {
  if (e.target.closest('[data-open-menu]')) root.classList.toggle('menu-open');
  else if (e.target.closest('[data-close-menu]') || e.target.closest('.nav a')) root.classList.remove('menu-open');

  var bell = document.getElementById('bell-wrap');
  if (bell && !bell.contains(e.target)) {
    var d = document.getElementById('bell-dropdown');
    if (d) d.classList.remove('open');
  }
});

/* ---------- Logout with exit animation ---------- */
document.addEventListener('click', function (e) {
  var a = e.target.closest('[data-logout]');
  if (!a) return;
  e.preventDefault();
  dfAsk({
    icon: 'question', title: 'Log out?', text: 'You will need to sign in again.',
    confirmButtonText: 'Yes, log out', cancelButtonText: 'Stay signed in'
  }).then(function (r) {
    if (!r.isConfirmed) return;
    var splash = document.getElementById('splash');
    if (splash) showSplash(splash, 'Signing out...', 900, function () { window.location.href = a.href; });
    else window.location.href = a.href;
  });
});

function showSplash(splash, text, ms, done) {
  var p = document.getElementById('splash-text');
  if (p && text) p.textContent = text;
  root.classList.add('leaving');
  if (!done) root.classList.remove('leaving');
  splash.classList.remove('out');
  splash.classList.add('show');
  setTimeout(function () {
    if (done) { done(); return; }
    splash.classList.add('out');
    setTimeout(function () { splash.classList.remove('show', 'out'); }, 420);
  }, ms);
}
