/* DineFlow - waiter order screens (tables + parcels): list on the right, order panel on the left.
   Reuses the .chat-app layout. Config comes from window.ORD = { open: <id or 0> } */
(function () {
  var app = document.getElementById('chatApp');
  if (!app) return;
  var pane = document.getElementById('chatPane');
  var C = window.ORD || {};
  function $(id) { return document.getElementById(id); }

  window.openOrd = function (id) {
    id = String(id);
    var it = document.querySelector('.chat-item[data-id="' + id + '"]');
    var panel = $('ord-' + id);
    if (!it || !panel) return;
    document.querySelectorAll('.chat-item').forEach(function (b) {
      b.classList.toggle('active', b === it);
    });
    document.querySelectorAll('.ord-panel').forEach(function (p) {
      p.classList.toggle('active', p === panel);
    });
    $('chatAvatar').textContent = it.getAttribute('data-short');
    $('chatName').textContent = it.getAttribute('data-name');
    $('chatSub').textContent = it.getAttribute('data-sub');
    var bd = $('ordBadge');
    bd.textContent = it.getAttribute('data-badge');
    bd.className = 'badge ' + it.getAttribute('data-badge-cls');
    pane.classList.add('has-chat');
    app.classList.add('show-chat');
    $('ordBody').scrollTop = 0;
  };

  window.closeOrd = function () {
    app.classList.remove('show-chat');
    pane.classList.remove('has-chat');
    document.querySelectorAll('.chat-item').forEach(function (b) { b.classList.remove('active'); });
    document.querySelectorAll('.ord-panel').forEach(function (p) { p.classList.remove('active'); });
  };

  window.toggleNewParcel = function () {
    var f = $('ordNew');
    if (f) f.classList.toggle('open');
  };

  var s = $('chatSearch');
  if (s) s.addEventListener('input', function () {
    var q = s.value.trim().toLowerCase(), shown = 0;
    document.querySelectorAll('.chat-item').forEach(function (b) {
      var ok = b.getAttribute('data-search').indexOf(q) !== -1;
      b.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    $('chatNone').style.display = shown ? 'none' : 'block';
  });

  if (C.open) window.openOrd(C.open);
})();
