(() => {
  function closeButtons() {
    document.querySelectorAll('.desk dialog').forEach(dialog => {
      if (dialog.querySelector('[data-close]')) return;
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = 'Tutup';
      button.className = 'ghost dismiss';
      button.dataset.close = '';
      dialog.prepend(button);
    });
  }
  closeButtons();
  const workspace = document.getElementById('workspace');
  if (!workspace) {
    document.addEventListener('click', event => {
      const trigger = event.target.closest('[data-open]');
      if (trigger) document.getElementById(trigger.dataset.open)?.showModal();
      event.target.closest('[data-close]')?.closest('dialog')?.close();
    });
    return;
  }
  const supported = url => url.origin === location.origin &&
    ['/pencatatan', '/laporan'].includes(url.pathname) && !url.searchParams.has('export');
  let pending;
  async function load(url) {
    pending?.abort();
    const job = pending = new AbortController();
    workspace.setAttribute('aria-busy','true');
    try {
      const response = await fetch(url, {signal: job.signal, cache:'no-store'});
      if (!response.ok || response.redirected) throw Error();
      const doc = new DOMParser().parseFromString(await response.text(),'text/html');
      const next = doc.getElementById('workspace');
      if (!next || next.dataset.user !== workspace.dataset.user || next.dataset.role !== workspace.dataset.role ||
          !next.querySelector('.desk') || next.querySelector('script')) throw Error();
      if (job.signal.aborted) return;
      document.querySelectorAll('dialog[open]').forEach(d => d.close());
      document.body.classList.remove('show');
      workspace.closest('main').inert = false;
      document.querySelectorAll('aside nav a').forEach(a => {
        a.classList.toggle('on', a.pathname === url.pathname);
      });
      window.Chart?.getChart && workspace.querySelectorAll('canvas').forEach(c => Chart.getChart(c)?.destroy());
      workspace.replaceChildren(...next.childNodes);
      document.title = doc.title;
      history.pushState({panel:true},'',url);
      closeButtons();
      initPayment();
      const heading = workspace.querySelector('h1');
      heading.tabIndex = -1;
      heading.focus({preventScroll:true});
      window.scrollTo(0,0);
    } catch (error) {
      if (!job.signal.aborted) location.assign(url);
    } finally {
      if (job === pending) workspace.removeAttribute('aria-busy');
    }
  }
  document.addEventListener('click', e => {
    const a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target || a.download) return;
    const url = new URL(a.href);
    if (supported(url)) {e.preventDefault(); load(url);}
  });
  document.addEventListener('submit', e => {
    const form = e.target;
    if (form.method !== 'get' || e.defaultPrevented) return;
    const url = new URL(form.action);
    if (!supported(url)) return;
    e.preventDefault();
    url.search = new URLSearchParams(new FormData(form));
    load(url);
  });
  window.addEventListener('popstate', e => {
    if (e.state?.panel || workspace.querySelector('.desk')) location.reload();
  });
})();
