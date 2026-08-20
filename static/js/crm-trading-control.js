(function () {
  'use strict';
  function mount() {
    if (location.pathname.indexOf('/admin') !== 0 || document.querySelector('[data-crm-trading-control]')) return;
    var panel = document.createElement('aside');
    panel.setAttribute('data-crm-trading-control', 'true');
    panel.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:9999;width:290px;padding:14px;background:#181A20;border:1px solid #3A3F4B;border-radius:8px;color:#EAECEF;box-shadow:0 10px 30px #0008;font:12px system-ui';
    panel.innerHTML = '<strong>Trading controls</strong><input data-crm-user placeholder="Client ID" style="display:block;width:100%;box-sizing:border-box;margin:10px 0;padding:7px;background:#0B0E11;color:#EAECEF;border:1px solid #3A3F4B;border-radius:4px"><input data-crm-item placeholder="Order or position ID" style="display:block;width:100%;box-sizing:border-box;margin:6px 0;padding:7px;background:#0B0E11;color:#EAECEF;border:1px solid #3A3F4B;border-radius:4px"><div style="display:grid;grid-template-columns:1fr 1fr;gap:6px"><button data-crm-action="reset_terminal">Reset terminal</button><button data-crm-action="create_order">Add order</button><button data-crm-action="cancel_order">Cancel order</button><button data-crm-action="close_position">Close position</button></div><small data-crm-status style="display:block;margin-top:9px;color:#848E9C">Use a client ID from the CRM.</small>';
    panel.querySelectorAll('button').forEach(function (button) {
      button.style.cssText = 'padding:7px;background:#252A33;color:#EAECEF;border:1px solid #3A3F4B;border-radius:4px;cursor:pointer';
      button.onclick = function () {
        var userId = panel.querySelector('[data-crm-user]').value.trim();
        var action = button.dataset.crmAction;
        var body = { action: action, user_id: userId };
        if (action === 'create_order') Object.assign(body, { asset: 'BTC', side: 'Buy', order_type: 'Limit', quantity_minor: 1, limit_price_usd: 1 });
        if (action === 'cancel_order') body.order_id = panel.querySelector('[data-crm-item]').value.trim();
        if (action === 'close_position') body.position_id = panel.querySelector('[data-crm-item]').value.trim();
        if (!userId) return;
        fetch('/api/admin/trading-control', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
          .then(function (r) { return r.json(); }).then(function (data) {
            panel.querySelector('[data-crm-status]').textContent = data.error || 'Trading state updated.';
          }).catch(function () { panel.querySelector('[data-crm-status]').textContent = 'Request failed.'; });
      };
    });
    document.body.appendChild(panel);
  }
  mount();
  new MutationObserver(mount).observe(document.documentElement, { childList: true, subtree: true });
})();