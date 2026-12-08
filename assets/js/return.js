(function () {
  'use strict';
  var card = document.querySelector('.satdz-ip[data-ip-state="pending"]');
  if (!card) return;
  var endpoint = card.getAttribute('data-ip-status');
  var feedback = card.querySelector('[data-ip-feedback]');
  var button = card.querySelector('[data-ip-refresh]');
  var running = false, stopped = false, timer, attempts = 0;
  function schedule() {
    if (!stopped && attempts < 30) timer = setTimeout(check, 10000);
    else if (!stopped && feedback) feedback.textContent = 'A verificação automática foi pausada. Você pode verificar novamente ou consultar seu pedido mais tarde.';
  }
  function check() {
    if (running || stopped) return;
    clearTimeout(timer);
    running = true;
    attempts++;
    if (button) button.disabled = true;
    if (feedback) feedback.textContent = 'Verificando…';
    var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    var timeout = controller ? setTimeout(function () { controller.abort(); }, 12000) : null;
    fetch(endpoint, {credentials:'same-origin',cache:'no-store',signal:controller ? controller.signal : undefined})
      .then(function (r) { if (!r.ok) throw new Error('status'); return r.json(); })
      .then(function (data) {
        if (data.paid === true || data.closed === true) { stopped = true; window.location.reload(); }
        else if (feedback) feedback.textContent = 'Ainda aguardando confirmação. Não pague novamente.';
      })
      .catch(function () { if (feedback) feedback.textContent = 'Não foi possível consultar agora. Tente novamente.'; })
      .finally(function () { clearTimeout(timeout); running = false; if (button) button.disabled = false; schedule(); });
  }
  if (button) button.addEventListener('click', function () { attempts = 0; check(); });
  timer = setTimeout(check, 2500);
})();
