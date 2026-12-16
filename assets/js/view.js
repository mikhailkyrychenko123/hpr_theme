(function () {
  'use strict';
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  document.querySelectorAll('[data-hpr-faq]').forEach(root => {
    const search = root.querySelector('[data-faq-search]');
    const items = [...root.querySelectorAll('details')];
    const empty = root.querySelector('[data-faq-empty]');
    if (!search) return;
    search.addEventListener('input', () => {
      const query = search.value.trim().toLocaleLowerCase();
      let count = 0;
      items.forEach(item => {
        const matches = item.textContent.toLocaleLowerCase().includes(query);
        item.hidden = !matches;
        if (matches) count++;
      });
      if (empty) empty.hidden = count > 0;
    });
  });
  document.querySelectorAll('.hpr-ticker-pause').forEach(button => {
    const track = button.parentElement.querySelector('.hpr-ticker-track');
    if (!track) return;
    button.addEventListener('click', () => {
      const paused = track.classList.toggle('is-paused');
      button.setAttribute('aria-pressed', String(paused));
      button.setAttribute('aria-label', paused ? 'Play scrolling text' : 'Pause scrolling text');
      button.textContent = paused ? '▶' : 'Ⅱ';
    });
  });
  document.querySelectorAll('[data-hpr-slider]').forEach(root => {
    const slides = [...root.querySelectorAll('[data-hpr-slide]')];
    const dots = [...root.querySelectorAll('[data-index]')];
    const pause = root.querySelector('[data-pause]');
    if (slides.length < 2) return;
    let index = 0, timer = null, playing = root.dataset.autoplay === '1' && !reduced.matches;
    let hover = false, focus = false;
    function show(n) {
      index = (n + slides.length) % slides.length;
      slides.forEach((s,i) => { s.hidden = i !== index; });
      dots.forEach((d,i) => {
        d.classList.toggle('is-active',i === index);
        if (i === index) d.setAttribute('aria-current','true'); else d.removeAttribute('aria-current');
      });
    }
    function schedule() {
      window.clearTimeout(timer);
      if (pause) {
        pause.textContent = playing ? 'Ⅱ' : '▶';
        pause.setAttribute('aria-label',playing ? 'Pause slideshow' : 'Play slideshow');
        pause.hidden = root.dataset.autoplay !== '1' && !playing;
      }
      if (playing && !hover && !focus && !document.hidden)
        timer = window.setTimeout(() => { show(index+1); schedule(); }, Number(root.dataset.interval || 7)*1000);
    }
    root.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click',() => {show(index+Number(b.dataset.step));schedule();}));
    dots.forEach(b => b.addEventListener('click',() => {show(Number(b.dataset.index));schedule();}));
    if (pause) pause.addEventListener('click',() => {playing = !playing;schedule();});
    root.addEventListener('mouseenter',() => {hover=true;schedule();});
    root.addEventListener('mouseleave',() => {hover=false;schedule();});
    root.addEventListener('focusin',() => {focus=true;schedule();});
    root.addEventListener('focusout',e => {if (!root.contains(e.relatedTarget)) {focus=false;schedule();}});
    root.addEventListener('keydown',e => {
      if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {e.preventDefault();show(index+(e.key==='ArrowRight'?1:-1));schedule();}
    });
    document.addEventListener('visibilitychange',schedule);
    if (reduced.addEventListener) reduced.addEventListener('change',() => {if (reduced.matches) playing=false;schedule();});
    schedule();
  });
  document.querySelectorAll('[data-hpr-tabs]').forEach(root => {
    const tabs = [...root.querySelectorAll('[role="tab"]')];
    function select(n, focus) {
      tabs.forEach((tab,i) => {
        const active = i === n;
        tab.setAttribute('aria-selected',String(active)); tab.tabIndex = active ? 0 : -1;
        const panel = document.getElementById(tab.getAttribute('aria-controls'));
        if (panel) panel.hidden = !active;
      });
      if (focus) tabs[n].focus();
    }
    tabs.forEach((tab,i) => {
      tab.addEventListener('click',() => select(i,false));
      tab.addEventListener('keydown',e => {
        let n;
        if (e.key==='ArrowDown'||e.key==='ArrowRight') n=(i+1)%tabs.length;
        if (e.key==='ArrowUp'||e.key==='ArrowLeft') n=(i+tabs.length-1)%tabs.length;
        if (e.key==='Home') n=0;
        if (e.key==='End') n=tabs.length-1;
        if (n !== undefined) {e.preventDefault();select(n,true);}
      });
    });
  });
  document.querySelectorAll('[data-hpr-knowledge-search]').forEach(form => {
    const input = form.querySelector('[data-hpr-knowledge-query]');
    const home = form.closest('.hpr-knowledge-home');
    const cards = home ? [...home.querySelectorAll('.hpr-knowledge-topic-grid > p')] : [];
    const empty = form.querySelector('[data-hpr-knowledge-empty]');
    if (!input || !cards.length) return;
    const filter = () => {
      const query = input.value.trim().toLocaleLowerCase();
      let visible = 0;
      cards.forEach(card => {
        const match = card.textContent.toLocaleLowerCase().includes(query);
        card.hidden = !match;
        if (match) visible++;
      });
      if (empty) empty.hidden = visible > 0;
    };
    input.addEventListener('input', filter);
    form.addEventListener('submit', event => { event.preventDefault(); filter(); });
  });
  const knowledgeIconPaths = {
    'peptide-science-fundamentals':'<path d="M9 3h6m-5 0v7l-6 9q-1 2 2 2h12q3 0 2-2l-6-9V3M7 16h10"/>',
    'research-compounds':'<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/>',
    'analytical-testing-quality':'<path d="M6 3h8l5 5v13H6zM14 3v6h5M9 13h7m-7 4h7"/>',
    'laboratory-methods':'<path d="M4 6h16M4 12h16M4 18h16"/><circle cx="8" cy="6" r="2"/><circle cx="16" cy="12" r="2"/><circle cx="10" cy="18" r="2"/>',
    'research-integrity':'<path d="m12 3 8 3v6q0 6-8 9-8-3-8-9V6zM8 12l3 3 5-6"/>',
    'scientific-terminology':'<path d="M12 6q-4-4-10-2v15q6-2 10 2 4-4 10-2V4q-6-2-10 2Zm0 0v15"/>'
  };
  document.querySelectorAll('.hpr-knowledge-topic-grid > p > a').forEach(anchor => {
    let slug = '';
    try { slug = new URL(anchor.href, window.location.href).pathname.split('/').filter(Boolean).pop() || ''; } catch (_) {}
    const path = knowledgeIconPaths[slug];
    const title = anchor.querySelector('strong')?.textContent.trim();
    const arrow = anchor.querySelector('b')?.textContent.trim() || '→';
    const description = [...anchor.childNodes].filter(node => node.nodeType === Node.TEXT_NODE).map(node => node.textContent.trim()).filter(Boolean).join(' ');
    if (!path || !title) return;
    const icon = document.createElement('span');
    icon.className = 'hpr-knowledge-topic-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
    const copy = document.createElement('span');
    copy.className = 'hpr-knowledge-topic-copy';
    const heading = document.createElement('strong');
    heading.textContent = title;
    const summary = document.createElement('span');
    summary.textContent = description;
    copy.append(heading, summary);
    const arrowIcon = document.createElement('span');
    arrowIcon.className = 'hpr-knowledge-topic-arrow';
    arrowIcon.setAttribute('aria-hidden', 'true');
    arrowIcon.textContent = arrow;
    anchor.replaceChildren(icon, copy, arrowIcon);
  });
  document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-hpr-lightbox-src]');
    if (!trigger) return;
    const src = trigger.getAttribute('data-hpr-lightbox-src');
    if (!src) return;
    event.preventDefault();
    let dialog = document.querySelector('[data-hpr-lightbox]');
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.className = 'hpr-lightbox';
      dialog.setAttribute('data-hpr-lightbox', '');
      dialog.innerHTML = '<button type="button" class="hpr-lightbox-close" aria-label="Close image preview">×</button><img alt=""><p></p>';
      dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
      dialog.querySelector('.hpr-lightbox-close').addEventListener('click', () => dialog.close());
      document.body.append(dialog);
    }
    const image = dialog.querySelector('img');
    image.src = src;
    image.alt = trigger.getAttribute('data-hpr-lightbox-alt') || 'Document preview';
    const caption = dialog.querySelector('p');
    caption.textContent = image.alt;
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else window.open(src, '_blank', 'noopener');
  });
})();
