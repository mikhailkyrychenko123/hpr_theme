(() => {
  const normalizeCartCount = () => {
    document.querySelectorAll('.wc-block-mini-cart__title').forEach((title) => {
      const counter = title.querySelector('.wp-block-woocommerce-mini-cart-title-items-counter-block');
      if (!counter) return;

      const count = Number(counter.textContent.match(/\d+/)?.[0] || 0);
      const label = `${count} item${count === 1 ? '' : 's'} in your cart`;
      if (counter.textContent.trim() !== label) counter.textContent = label;
    });
  };

  const observer = new MutationObserver(normalizeCartCount);
  observer.observe(document.documentElement, { childList: true, subtree: true, characterData: true });
  document.addEventListener('click', (event) => {
    const toggle = event.target.closest('.hpr-mini-cart-coupon-toggle');
    if (!toggle) return;
    const form = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!form) return;
    const expanded = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
    form.hidden = expanded;
    if (!expanded) form.querySelector('input[name="coupon_code"]')?.focus();
  });
  document.addEventListener('submit', async (event) => {
    const form = event.target.closest('.hpr-mini-cart-coupon');
    if (!form) return;
    event.preventDefault();
    const input = form.querySelector('input[name="coupon_code"]');
    const button = form.querySelector('button[type="submit"]');
    const message = form.querySelector('.hpr-mini-cart-coupon-message');
    const settings = window.hprMiniCartSettings || {};
    const code = input?.value.trim();
    if (!code) {
      if (message) message.textContent = 'Enter a coupon code.';
      input?.focus();
      return;
    }
    if (!settings.applyCouponUrl || !settings.restNonce) {
      if (message) message.textContent = 'Coupon application is unavailable. Please use the cart page.';
      return;
    }
    if (button) button.disabled = true;
    if (message) message.textContent = 'Applying coupon…';
    try {
      const response = await fetch(settings.applyCouponUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Nonce': settings.restNonce },
        body: JSON.stringify({ code }),
      });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || 'This coupon could not be applied.');
      window.location.reload();
    } catch (error) {
      if (message) message.textContent = error.message || 'This coupon could not be applied.';
      if (button) button.disabled = false;
    }
  });
  normalizeCartCount();
})();
