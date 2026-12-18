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
        const activeIndex = thumbnails.findIndex(function (thumbnail) {
          return thumbnail.classList.contains('flex-active') || thumbnail.closest('li') && thumbnail.closest('li').classList.contains('flex-active');
        });
        const index = activeIndex < 0 ? 0 : activeIndex;
        count.textContent = (index + 1) + ' / ' + thumbnails.length;
        controls.querySelectorAll('[data-gallery-step]').forEach(function (button) {
          button.hidden = thumbnails.length < 2;
        });
      };
      controls.addEventListener('click', function (event) {
        const button = event.target.closest('[data-gallery-step]');
        if (!button) return;
        const activeIndex = thumbnails.findIndex(function (thumbnail) {
          return thumbnail.classList.contains('flex-active') || thumbnail.closest('li') && thumbnail.closest('li').classList.contains('flex-active');
        });
        const currentIndex = activeIndex < 0 ? 0 : activeIndex;
        const step = Number(button.dataset.galleryStep);
        thumbnails[(currentIndex + step + thumbnails.length) % thumbnails.length].click();
      });
      thumbnails.forEach(function (thumbnail) { thumbnail.addEventListener('click', update); });
      if (window.MutationObserver) {
        const observer = new MutationObserver(update);
        thumbnails.forEach(function (thumbnail) {
          observer.observe(thumbnail, { attributes: true, attributeFilter: ['class'] });
          if (thumbnail.closest('li')) observer.observe(thumbnail.closest('li'), { attributes: true, attributeFilter: ['class'] });
        });
      }
      update();
    });
  }

  function setupProductGalleryZoom() {
    if (window.matchMedia && !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    document.querySelectorAll('.hpr-single-product .woocommerce-product-gallery__image img:not(.zoomImg)').forEach(function (image) {
      const slide = image.closest('.woocommerce-product-gallery__image');
      if (!slide || slide.dataset.hprHoverZoom === '1') return;
      slide.dataset.hprHoverZoom = '1';
      slide.addEventListener('pointerenter', function (event) {
        if (event.pointerType && event.pointerType !== 'mouse' && event.pointerType !== 'pen') return;
        slide.classList.add('hpr-hover-zoom-active');
      });
      slide.addEventListener('pointermove', function (event) {
        if (!slide.classList.contains('hpr-hover-zoom-active')) return;
        const rect = slide.getBoundingClientRect();
        const x = Math.max(0, Math.min(100, ((event.clientX - rect.left) / rect.width) * 100));
        const y = Math.max(0, Math.min(100, ((event.clientY - rect.top) / rect.height) * 100));
        slide.style.setProperty('--hpr-zoom-x', x + '%');
        slide.style.setProperty('--hpr-zoom-y', y + '%');
      });
      slide.addEventListener('pointerleave', function () {
        slide.classList.remove('hpr-hover-zoom-active');
        slide.style.removeProperty('--hpr-zoom-x');
        slide.style.removeProperty('--hpr-zoom-y');
      });
    });
  }

  function setupProductGalleryLightbox() {
    const galleries = document.querySelectorAll('.hpr-single-product .woocommerce-product-gallery');
    if (!galleries.length) return;

    let dialog = document.querySelector('[data-hpr-product-lightbox]');
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.className = 'hpr-lightbox hpr-product-lightbox';
      dialog.setAttribute('data-hpr-product-lightbox', '');
      dialog.setAttribute('aria-label', 'Product image gallery');
      dialog.innerHTML = '<button type="button" class="hpr-lightbox-close" aria-label="Close image preview">×</button><button type="button" class="hpr-product-lightbox-nav hpr-product-lightbox-prev" aria-label="Previous image">‹</button><img alt=""><button type="button" class="hpr-product-lightbox-nav hpr-product-lightbox-next" aria-label="Next image">›</button><p aria-live="polite"></p>';
      dialog.addEventListener('click', function (event) { if (event.target === dialog) dialog.close(); });
      dialog.querySelector('.hpr-lightbox-close').addEventListener('click', function () { dialog.close(); });
      document.body.appendChild(dialog);
    }

    let activeGallery = null;
    let activeIndex = 0;
    const image = dialog.querySelector('img');
    const caption = dialog.querySelector('p');
    function slides() {
      return activeGallery ? Array.from(activeGallery.querySelectorAll('.woocommerce-product-gallery__image')).filter(function (slide) {
        return slide.querySelector('a img:not(.zoomImg)');
      }) : [];
    }
    function render(index) {
      const items = slides();
      if (!items.length) return;
      activeIndex = (index + items.length) % items.length;
      const slide = items[activeIndex];
      const img = slide.querySelector('a img:not(.zoomImg)');
      const anchor = img.closest('a');
      image.src = anchor.href || img.currentSrc || img.src;
      image.alt = img.alt || '';
      caption.textContent = (img.alt || 'Product image') + '  ·  ' + (activeIndex + 1) + ' / ' + items.length;
      dialog.querySelector('.hpr-product-lightbox-prev').hidden = items.length < 2;
      dialog.querySelector('.hpr-product-lightbox-next').hidden = items.length < 2;
    }
    dialog.querySelector('.hpr-product-lightbox-prev').addEventListener('click', function () { render(activeIndex - 1); });
    dialog.querySelector('.hpr-product-lightbox-next').addEventListener('click', function () { render(activeIndex + 1); });
    dialog.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowLeft') { event.preventDefault(); render(activeIndex - 1); }
      if (event.key === 'ArrowRight') { event.preventDefault(); render(activeIndex + 1); }
    });

    galleries.forEach(function (gallery) {
      if (gallery.dataset.hprProductLightboxReady === '1') return;
      gallery.dataset.hprProductLightboxReady = '1';
      gallery.addEventListener('click', function (event) {
        const trigger = event.target.closest('.woocommerce-product-gallery__trigger');
        const link = event.target.closest('.woocommerce-product-gallery__image a');
        if (!trigger && !link) return;
        if (link && event.target.closest('img.zoomImg')) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        activeGallery = gallery;
        const current = event.target.closest('.woocommerce-product-gallery__image');
        let index = slides().indexOf(current);
        if (index < 0) index = slides().findIndex(function (slide) { return slide.classList.contains('flex-active-slide'); });
        render(index < 0 ? 0 : index);
        if (typeof dialog.showModal === 'function') dialog.showModal();
        else window.open(image.src, '_blank', 'noopener');
      }, true);
    });
  }

  function watchForProductGallery() {
    setupProductGallery();
    if (!window.MutationObserver || !document.body) return;
    const observer = new MutationObserver(function () {
      setupProductGallery();
      if (document.querySelector('.hpr-single-product .woocommerce-product-gallery[data-hpr-gallery-ready="1"]')) observer.disconnect();
    });
    observer.observe(document.body, { childList: true, subtree: true });
    window.setTimeout(function () { observer.disconnect(); }, 10000);
  }

  function setupAutoOpenCart() {
    const cartButton = document.querySelector('.wc-block-mini-cart__button');
    const storageKey = 'hprOpenCartAfterProductAdd';
    const countKey = 'hprProductCartCountBeforeAdd';
    const currentCount = function () {
      const badge = document.querySelector('.wc-block-mini-cart__badge');
      const label = badge && badge.textContent.match(/\d+/);
      return label ? Number(label[0]) : 0;
    };
    const openDrawer = function () {
      const button = document.querySelector('.wc-block-mini-cart__button');
      if (!button || button.disabled) return;
      button.click();
      let attempts = 0;
      const cleanupNotice = window.setInterval(function () {
        document.querySelectorAll('.woocommerce-notices-wrapper .woocommerce-message, .wc-block-components-notice-banner.is-success').forEach(function (notice) {
          notice.remove();
        });
        if (++attempts >= 15) window.clearInterval(cleanupNotice);
      }, 100);
    };
    const pending = sessionStorage.getItem(storageKey) === '1';
    if (pending) {
      const before = Number(sessionStorage.getItem(countKey) || 0);
      sessionStorage.removeItem(storageKey);
      sessionStorage.removeItem(countKey);
      if (cartButton) {
        let tries = 0;
        const poll = window.setInterval(function () {
          tries += 1;
          if (currentCount() > before || document.querySelector('.woocommerce-message, .wc-block-components-notice-banner.is-success')) {
            window.clearInterval(poll);
            openDrawer();
          } else if (tries >= 20) {
            window.clearInterval(poll);
          }
        }, 250);
      }
    }

    document.querySelectorAll('.hpr-single-product form.cart').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        const variationId = form.querySelector('input[name="variation_id"]');
        if (variationId && Number(variationId.value) < 1) return;
        window.setTimeout(function () {
          if (event.defaultPrevented) return;
          sessionStorage.setItem(countKey, String(currentCount()));
          sessionStorage.setItem(storageKey, '1');
        }, 0);
      }, true);
    });

    if (window.jQuery) {
      window.jQuery(document.body).on('added_to_cart.hprProductDrawer', openDrawer);
    }
  }

  function setupOutOfStockFallback() {
    const settings = window.hprSingleProductSettings || {};
    if (!settings.outOfStock || settings.isVariable) return;
    const summary = document.querySelector('.hpr-product-summary-column');
    if (!summary) return;
    const existing = Array.from(summary.querySelectorAll('.stock, .woocommerce-variation-availability')).some(function (element) {
      return /out\s*of\s*stock/i.test(element.textContent || '');
    });
    if (existing) return;
    const notice = document.createElement('p');
    notice.className = 'hpr-stock-status out-of-stock';
    notice.textContent = settings.stockMessage || 'Out of stock';
    const formBlock = summary.querySelector('.wp-block-woocommerce-add-to-cart-form, form.cart');
    if (formBlock) summary.insertBefore(notice, formBlock);
    else summary.appendChild(notice);
  }

  function setupWaitlistButton() {
    const selector = '.hpr-single-product .cwginstock-subscribe-form .cwgstock_button';
    const styleButtons = function () {
      const buttons = document.querySelectorAll(selector);
      buttons.forEach(function (button) {
        if (button.getAttribute('aria-label') !== 'Notify me') button.setAttribute('aria-label', 'Notify me');
        if (button.matches('input')) {
          if (button.value !== 'Notify me') button.value = 'Notify me';
        } else if (button.textContent.trim() !== 'Notify me') {
          button.textContent = 'Notify me';
        }
      });
    };
    const waitlistRoot = document.querySelector('.hpr-product-summary-column') || document.body;
    if (!waitlistRoot || waitlistRoot.dataset.hprWaitlistButtonObserver === '1') return;
    waitlistRoot.dataset.hprWaitlistButtonObserver = '1';
    styleButtons();
    const observer = new MutationObserver(function () {
      styleButtons();
    });
    observer.observe(waitlistRoot, { childList: true, characterData: true, subtree: true, attributes: true, attributeFilter: ['aria-label', 'value'] });
    waitlistRoot.addEventListener('change', styleButtons, true);
    if (window.jQuery) {
      window.jQuery(waitlistRoot).on('found_variation.hprWaitlist reset_data.hprWaitlist woocommerce_variation_has_changed.hprWaitlist', function () {
        window.setTimeout(styleButtons, 0);
      });
    }
  }

  function setupVariationButtonState() {
    document.querySelectorAll('.hpr-single-product form.variations_form').forEach(function (form) {
      const button = form.querySelector('.single_add_to_cart_button');
      if (!button) return;
      const syncDisabledState = function () {
        const disabled = button.classList.contains('disabled') || button.classList.contains('wc-variation-is-unavailable') || button.classList.contains('wc-variation-selection-needed');
        button.disabled = disabled;
        button.setAttribute('aria-disabled', disabled ? 'true' : 'false');
      };
      syncDisabledState();
      new MutationObserver(syncDisabledState).observe(button, { attributes: true, attributeFilter: ['class'] });
      form.addEventListener('click', function (event) {
        const target = event.target.closest('.single_add_to_cart_button');
        if (target && target.disabled) {
          event.preventDefault();
          event.stopImmediatePropagation();
        }
      }, true);
    });
  }

  function setupVariationPrice() {
    const price = document.querySelector('.hpr-product-summary-column>.wp-block-woocommerce-product-price');
    if (!price || !window.jQuery) return;
    const initialPriceHtml = price.innerHTML;
    window.jQuery('.hpr-single-product form.variations_form').each(function () {
      const form = window.jQuery(this);
      form.on('found_variation.hprProductPrice', function (event, variation) {
        if (variation && variation.price_html) price.innerHTML = variation.price_html;
      });
      form.on('reset_data.hprProductPrice hide_variation.hprProductPrice', function () {
        price.innerHTML = initialPriceHtml;
      });
    });
  }

  function setupVariationGalleryRefresh() {
    if (!window.jQuery) return;
    window.jQuery('.hpr-single-product form.variations_form').each(function () {
      const form = window.jQuery(this);
      if (form.data('hprGalleryRefreshBound')) return;
      form.data('hprGalleryRefreshBound', true);
      form.on('found_variation.hprGalleryRefresh reset_data.hprGalleryRefresh hide_variation.hprGalleryRefresh', function () {
        window.setTimeout(function () {
          const gallery = window.jQuery('.hpr-single-product .woocommerce-product-gallery').first();
          if (!gallery.length) return;
          const firstThumbnail = gallery.find('.flex-control-thumbs li:first img');
          if (firstThumbnail.length) firstThumbnail.trigger('flexslider-click');
          else gallery.trigger('woocommerce_gallery_reset_slide_position');
          const slider = gallery.data('flexslider');
          if (slider) {
            gallery.flexslider(0);
            if (typeof slider.resize === 'function') slider.resize();
          }
          window.jQuery(window).trigger('resize');
          gallery.trigger('woocommerce_gallery_init_zoom');
        }, 60);
      });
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
    setupProductGalleryZoom();
    setupProductGalleryLightbox();
    watchForProductGallery();
    setupRelatedCarousel();
    setupAutoOpenCart();
    setupOutOfStockFallback();
    setupWaitlistButton();
    setupVariationButtonState();
    setupVariationPrice();
    setupVariationGalleryRefresh();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
