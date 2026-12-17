(function () {
  function setupReadMore() {
    document.querySelectorAll('.hpr-product-description-copy[data-hpr-read-more="1"]').forEach(function (copy) {
      const button = copy.nextElementSibling;
      const limit = parseInt(copy.dataset.characterLimit || '1200', 10);
      if (!button || !button.classList.contains('hpr-read-more-button')) return;
      const fullHtml = copy.innerHTML;
      const walker = document.createTreeWalker(copy, NodeFilter.SHOW_TEXT);
      let remaining = limit;
      let node;
      let endNode = null;
      let endOffset = 0;
      while ((node = walker.nextNode())) {
        if (remaining <= node.nodeValue.length) {
          endNode = node;
          endOffset = remaining;
          break;
        }
        remaining -= node.nodeValue.length;
      }
      if (!endNode) return;
      const range = document.createRange();
      range.setStart(copy, 0);
      range.setEnd(endNode, endOffset);
      const preview = document.createElement('div');
      preview.appendChild(range.cloneContents());
      copy.innerHTML = preview.innerHTML;
      const ellipsis = document.createElement('span');
      ellipsis.className = 'hpr-read-more-ellipsis';
      ellipsis.textContent = '…';
      copy.appendChild(ellipsis);
      button.hidden = false;
      button.setAttribute('aria-expanded', 'false');
      button.addEventListener('click', function () {
        const expanded = button.getAttribute('aria-expanded') === 'true';
        copy.innerHTML = expanded ? preview.innerHTML : fullHtml;
        if (expanded) copy.appendChild(ellipsis.cloneNode(true));
        button.textContent = expanded ? 'Read more' : 'Read less';
        button.setAttribute('aria-expanded', expanded ? 'false' : 'true');
      });
    });
  }

  function setupQuantity() {
    document.querySelectorAll('.hpr-single-product form.cart .quantity').forEach(function (quantity) {
      const input = quantity.querySelector('input.qty');
      if (!input || quantity.querySelector('.hpr-qty-step')) return;
      const cartForm = quantity.closest('.woocommerce-variation-add-to-cart');
      if (cartForm && !cartForm.querySelector('.hpr-quantity-label')) {
        const label = document.createElement('span');
        label.className = 'hpr-quantity-label';
        label.textContent = 'Quantity';
        cartForm.insertBefore(label, quantity);
      }
      const makeButton = function (label, direction) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'hpr-qty-step hpr-qty-step--' + direction;
        button.setAttribute('aria-label', (direction === 'minus' ? 'Decrease' : 'Increase') + ' quantity');
        button.textContent = label;
        button.addEventListener('click', function () {
          const step = parseFloat(input.step) || 1;
          const min = input.min === '' ? 1 : parseFloat(input.min);
          const max = input.max === '' ? Infinity : parseFloat(input.max);
          const current = parseFloat(input.value) || min;
          input.value = String(Math.max(min, Math.min(max, current + (direction === 'minus' ? -step : step))));
          input.dispatchEvent(new Event('input', { bubbles: true }));
          input.dispatchEvent(new Event('change', { bubbles: true }));
        });
        return button;
      };
      quantity.insertBefore(makeButton('−', 'minus'), input);
      quantity.appendChild(makeButton('+', 'plus'));
    });
  }

  function setupProductGallery() {
    document.querySelectorAll('.hpr-single-product .woocommerce-product-gallery').forEach(function (gallery) {
      if (gallery.dataset.hprGalleryReady === '1') return;
      const thumbnails = Array.from(gallery.querySelectorAll('ol.flex-control-thumbs img'));
      if (!thumbnails.length) return;

      gallery.dataset.hprGalleryReady = '1';
      const controls = document.createElement('div');
      controls.className = 'hpr-gallery-controls';
      controls.setAttribute('aria-label', 'Product image navigation');
      controls.innerHTML = '<button type="button" data-gallery-step="-1" aria-label="Previous image">←</button><span aria-live="polite"></span><button type="button" data-gallery-step="1" aria-label="Next image">→</button>';
      gallery.appendChild(controls);
      const count = controls.querySelector('span');
      const update = function () {
        const activeIndex = thumbnails.findIndex(function (thumbnail) { return thumbnail.classList.contains('flex-active'); });
        const index = activeIndex < 0 ? 0 : activeIndex;
        count.textContent = (index + 1) + ' / ' + thumbnails.length;
        controls.querySelectorAll('[data-gallery-step]').forEach(function (button) {
          button.hidden = thumbnails.length < 2;
        });
      };
      controls.addEventListener('click', function (event) {
        const button = event.target.closest('[data-gallery-step]');
        if (!button) return;
        const activeIndex = thumbnails.findIndex(function (thumbnail) { return thumbnail.classList.contains('flex-active'); });
        const currentIndex = activeIndex < 0 ? 0 : activeIndex;
        const step = Number(button.dataset.galleryStep);
        thumbnails[(currentIndex + step + thumbnails.length) % thumbnails.length].click();
      });
      thumbnails.forEach(function (thumbnail) { thumbnail.addEventListener('click', update); });
      if (window.MutationObserver) {
        const observer = new MutationObserver(update);
        thumbnails.forEach(function (thumbnail) { observer.observe(thumbnail, { attributes: true, attributeFilter: ['class'] }); });
      }
      update();
    });
  }

  function setupRelatedCarousel() {
    const related = document.querySelector('[data-collection="woocommerce/product-collection/related"]');
    if (!related) return;
    const track = related.querySelector('.wc-block-product-template');
    const heading = related.querySelector(':scope > .wp-block-heading');
    if (!track || !heading || track.children.length < 2) return;
    const header = document.createElement('div');
    header.className = 'hpr-related-header';
    heading.parentNode.insertBefore(header, heading);
    header.appendChild(heading);
    const controls = document.createElement('div');
    controls.className = 'hpr-related-controls';
    controls.innerHTML = '<button type="button" class="hpr-related-prev" aria-label="Previous related products">←</button><span class="hpr-related-count" aria-live="polite"></span><button type="button" class="hpr-related-next" aria-label="Next related products">→</button>';
    header.appendChild(controls);
    const previous = controls.querySelector('.hpr-related-prev');
    const next = controls.querySelector('.hpr-related-next');
    const count = controls.querySelector('.hpr-related-count');
    function update() {
      const item = track.querySelector('.wc-block-product');
      const gap = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap) || 16;
      const step = item ? item.getBoundingClientRect().width + gap : track.clientWidth;
      const visible = Math.max(1, Math.round(track.clientWidth / step));
      const pages = Math.max(1, Math.ceil(track.children.length / visible));
      const page = Math.min(pages, Math.floor((track.scrollLeft + 2) / step) + 1);
      count.textContent = page + ' / ' + pages;
      previous.disabled = track.scrollLeft < 2;
      next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
    }
    previous.addEventListener('click', function () { track.scrollBy({ left: -track.clientWidth * 0.8, behavior: 'smooth' }); });
    next.addEventListener('click', function () { track.scrollBy({ left: track.clientWidth * 0.8, behavior: 'smooth' }); });
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  }

  function init() {
    setupReadMore();
    setupQuantity();
    setupProductGallery();
    setupRelatedCarousel();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
