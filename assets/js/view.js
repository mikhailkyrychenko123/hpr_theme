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
