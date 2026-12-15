(function () {
  const GOOD = ['active','approved','regular','paid','passed','enrolled'];
  const BAD  = ['rejected','cancelled','unpaid','failed','inactive','deactivated'];
  const WARN = ['pending','irregular','not paid'];
  const INFO = ['transferred','enrollment'];

  function run() {
    const main = document.querySelector('main');
    if (!main) return;
    main.querySelectorAll('table').forEach(t => {
      if (t.parentElement.classList.contains('table-wrap')) return;
      const w = document.createElement('div'); w.className = 'table-wrap';
      t.replaceWith(w); w.appendChild(t);
    });
    main.querySelectorAll('a').forEach(a => {
      if (/^\+?\s*(add|create|encode)\b/i.test(a.textContent.trim())) a.classList.add('btn-add');
    });
    main.querySelectorAll('button').forEach(b => {
      if (/delete|deactivate/i.test(b.textContent)) b.classList.add('btn-danger');
    });
    main.querySelectorAll('td').forEach(td => {
      if (td.children.length) return;
      const v = td.textContent.trim().toLowerCase();
      const cls = GOOD.includes(v) ? 'ok' : BAD.includes(v) ? 'bad' : WARN.includes(v) ? 'warn' : INFO.includes(v) ? 'info' : null;
      if (cls) td.innerHTML = '<span class="badge badge-' + cls + '">' + td.textContent.trim() + '</span>';
    });
  }
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', run) : run();
})();
