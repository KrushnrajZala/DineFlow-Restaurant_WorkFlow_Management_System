/* DineFlow - live activity: search, filter, auto refresh */
(function () {
  var feed = document.getElementById('feed');
  if (!feed) return;
  var input = document.getElementById('feedSearch');
  var chips = document.querySelectorAll('#feedFilters button');
  var filter = 'all';

  function apply() {
    var q = (input.value || '').trim().toLowerCase(), shown = 0;
    var items = feed.querySelectorAll('.feed-item');
    items.forEach(function (it) {
      var ok = (filter === 'all' || it.getAttribute('data-type') === filter) &&
               (!q || it.getAttribute('data-text').indexOf(q) !== -1);
      it.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    // hide day headings with no visible item under them
    var days = feed.querySelectorAll('.feed-day');
    days.forEach(function (d) {
      var n = d.nextElementSibling, any = false;
      while (n && !n.classList.contains('feed-day')) {
        if (n.classList.contains('feed-item') && n.style.display !== 'none') { any = true; break; }
        n = n.nextElementSibling;
      }
      d.style.display = any ? '' : 'none';
    });
    var e = document.getElementById('feedEmpty');
    if (e) {
      e.style.display = shown ? 'none' : 'block';
      e.querySelector('p').textContent = items.length ? 'No matching activity' : 'No activity yet';
    }
  }

  input.addEventListener('input', apply);
  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      chips.forEach(function (x) { x.classList.remove('active'); });
      c.classList.add('active');
      filter = c.getAttribute('data-f');
      apply();
    });
  });

  function refresh() {
    if (document.hidden) return;
    fetch('activity_feed.php', { credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.text() : null; })
      .then(function (html) {
        if (!html) return;
        var old = {};
        feed.querySelectorAll('.feed-item').forEach(function (i) { old[i.getAttribute('data-id')] = 1; });
        var top = feed.scrollTop;
        feed.innerHTML = html;
        feed.querySelectorAll('.feed-item').forEach(function (i) {
          if (!old[i.getAttribute('data-id')] && Object.keys(old).length) i.classList.add('is-new');
        });
        feed.scrollTop = top;
        apply();
      })
      .catch(function () {});
  }
  setInterval(refresh, 10000);
})();
