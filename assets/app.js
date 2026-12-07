document.addEventListener('submit', function (ev) {
  var f = ev.target, c = f.getAttribute('data-confirm');
  if (c && !confirm(c)) { ev.preventDefault(); return; }
  f.querySelectorAll('button[type=submit]').forEach(function (b) { setTimeout(function () { b.disabled = true; }, 0); });
});
