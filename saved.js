(() => {
  const panel = document.querySelector('[data-list]');
  function read(key) {
    const ids = JSON.parse(localStorage.getItem(key) || '[]');
    return [...new Set(ids.map(String).filter(id => /^[1-9]\d*$/.test(id)))];
  }
  function render() {
    if (panel) {
      const ids = read(panel.dataset.list).join(',');
      if (ids !== (new URLSearchParams(location.search).get('ids') || '')) {
        const url = new URL(location.href);
        url.searchParams.set('ids', ids);
        location.replace(url);
        return;
      }
    }
    document.querySelectorAll('[data-save]').forEach(button => {
      const {save, product} = button.dataset;
      const active = read(save).includes(product);
      button.classList.toggle('on', active);
      button.setAttribute('aria-pressed', String(active));
      button.textContent = button.id === 'wish' ? (active ? '♥' : '♡')
        : active ? 'Remove from wishlist' : 'Save to wishlist';
      button.onclick = () => {
        try {
          const ids = read(save);
          if (!ids.includes(product) && ids.length >= 100) {
            return alert('Remove one product before adding another.');
          }
          localStorage.setItem(save, JSON.stringify(ids.includes(product)
            ? ids.filter(id => id !== product) : [...ids, product]));
          render();
        } catch { alert('Enable browser storage to save products.'); }
      };
    });
  }
  window.addEventListener('pageshow', render);
  window.addEventListener('storage', render);
  try { render(); } catch { alert('Browser storage is unavailable.'); }
})();