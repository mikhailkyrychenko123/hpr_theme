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
  normalizeCartCount();
})();
