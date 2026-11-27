// Light "real-time" updates: poll the REST API for stock and order status.
(function () {
  function poll(url, fn, ms) {
    async function tick() {
      try {
        const r = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
        if (r.ok) fn(await r.json());
      } catch (e) { /* ignore transient errors */ }
    }
    setInterval(tick, ms);
  }
  if (document.querySelector('.stock[data-id]')) {
    poll('/api/products.php', function (list) {
      list.forEach(function (p) {
        const el = document.querySelector('.stock[data-id="' + p.id + '"]');
        if (el) el.textContent = p.stock > 0 ? p.stock + ' in stock' : 'Out of stock';
      });
    }, 15000);
  }
  if (document.querySelector('.order-status[data-id]')) {
    poll('/api/orders.php', function (list) {
      list.forEach(function (o) {
        const el = document.querySelector('.order-status[data-id="' + o.id + '"]');
        if (el) el.textContent = o.status;
      });
    }, 10000);
  }
})();
