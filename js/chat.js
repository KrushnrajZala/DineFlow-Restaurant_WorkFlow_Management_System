/* DineFlow - two-pane chat (table + parcel). Config comes from window.CHAT */
(function () {
  var C = window.CHAT || {};
  var app = document.getElementById('chatApp');
  if (!app) return;
  var pane = document.getElementById('chatPane');
  var box = document.getElementById('chatMsgs');
  var inp = document.getElementById('chatInput');
  var current = null, timer = null, lastSig = '';

  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
  function $(id) { return document.getElementById(id); }

  function dayLabel(d) {
    var t = new Date(), y = new Date(); y.setDate(t.getDate() - 1);
    if (d.toDateString() === t.toDateString()) return 'Today';
    if (d.toDateString() === y.toDateString()) return 'Yesterday';
    return d.toLocaleDateString([], { day: '2-digit', month: 'short', year: 'numeric' });
  }

  window.openChat = function (id) {
    current = String(id);
    document.querySelectorAll('.chat-item').forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-id') === current);
    });
    var it = document.querySelector('.chat-item[data-id="' + current + '"]');
    $('chatAvatar').textContent = it.getAttribute('data-short');
    $('chatName').textContent = it.getAttribute('data-name');
    $('chatSub').textContent = it.getAttribute('data-sub');
    $('chatOrder').innerHTML = $('store-' + current).innerHTML;
    $('chatOrder').classList.remove('open');
    $('chatOrderBtn').classList.remove('open');
    pane.classList.add('has-chat');
    app.classList.add('show-chat');
    box.innerHTML = '<div class="no-msgs"><i class="fas fa-spinner fa-spin"></i> Loading…</div>';
    lastSig = '';
    loadMsgs(true);
    clearInterval(timer);
    timer = setInterval(function () { loadMsgs(false); }, 4000);
    if (window.innerWidth > 960) inp.focus();
  };

  window.closeChat = function () {
    app.classList.remove('show-chat');
    pane.classList.remove('has-chat');
    document.querySelectorAll('.chat-item').forEach(function (b) { b.classList.remove('active'); });
    clearInterval(timer);
    current = null;
  };

  window.toggleChatOrder = function () {
    $('chatOrder').classList.toggle('open');
    $('chatOrderBtn').classList.toggle('open');
  };

  function loadMsgs(scroll) {
    if (!current) return;
    var id = current;
    fetch('chat_fetch.php?type=' + C.type + '&ref_id=' + id)
      .then(function (r) { return r.json(); })
      .then(function (msgs) {
        if (id !== current) return;
        var sig = JSON.stringify(msgs || []);
        if (sig === lastSig) return;          // nothing new, don't disturb scrolling
        lastSig = sig;
        var atBottom = scroll || box.scrollHeight - box.scrollTop - box.clientHeight < 80;
        if (!msgs || msgs.length === 0) {
          box.innerHTML = '<div class="no-msgs"><i class="fas fa-comment-slash"></i><br>No messages yet. Say hello!</div>';
          return;
        }
        box.innerHTML = '';
        var lastDay = '';
        msgs.forEach(function (m) {
          var d = new Date(String(m.created_at).replace(' ', 'T'));
          var day = dayLabel(d);
          if (day !== lastDay) {
            lastDay = day;
            var chip = document.createElement('div');
            chip.className = 'chat-day'; chip.textContent = day;
            box.appendChild(chip);
          }
          var isMe = (m.role === C.role && String(m.user_id) === String(C.uid));
          var wrap = document.createElement('div');
          wrap.className = 'msg-wrap ' + (isMe ? 'me' : 'them');
          wrap.innerHTML = '<div class="msg-name">' + esc(m.user_name) + ' · ' + esc(m.role) + '</div>'
            + '<div class="msg-bubble">' + esc(m.message)
            + '<span class="msg-time">' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + '</span></div>';
          box.appendChild(wrap);
        });
        if (atBottom) box.scrollTop = box.scrollHeight;
        updatePreview(id, msgs[msgs.length - 1]);
      })
      .catch(function () {
        if (lastSig === '') box.innerHTML = '<div class="no-msgs">Could not load messages</div>';
      });
  }

  function updatePreview(id, m) {
    var it = document.querySelector('.chat-item[data-id="' + id + '"] .ci-last');
    if (it && m) it.textContent = (m.user_name ? m.user_name + ': ' : '') + m.message;
  }

  window.sendChat = function () {
    var msg = (inp.value || '').trim();
    if (!msg || !current) return;
    var fd = new FormData();
    fd.append('type', C.type);
    fd.append('ref_id', current);
    fd.append('message', msg);
    inp.value = '';
    fetch('chat_send.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .then(function () { lastSig = ''; loadMsgs(true); })
      .catch(function () {
        inp.value = msg;
        if (typeof Swal !== 'undefined') Swal.fire({ icon: 'error', title: 'Send failed', text: 'Try again' });
      });
  };

  inp.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); window.sendChat(); }
  });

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
})();
