import './bootstrap';
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;
window.formatRupiah = (value) => new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(value||0);

document.addEventListener('DOMContentLoaded', () => {
  const app = document.querySelector('#buyerApp'); if (!app) return;
  const cart = new Map(); const money = window.formatRupiah;
  const total = () => [...cart.values()].reduce((sum, item) => sum + item.price * item.quantity, 0);
  const count = () => [...cart.values()].reduce((sum, item) => sum + item.quantity, 0);
  const buttons = [...document.querySelectorAll('.add-to-cart')];
  const paid = document.querySelector('#paidAmount');
  const escapeText = value => {
    const span = document.createElement('span');
    span.textContent = value;
    return span.innerHTML;
  };

  function updateChange() {
    const diff = Number(paid.value) - total();
    const change = document.querySelector('#changeAmount');
    change.textContent = diff < 0 ? 'Kurang ' + money(-diff) : money(diff);
    change.classList.toggle('text-danger', diff < 0);
  }

  function render() {
    for (const button of buttons) {
      const { id, stock } = button.dataset;
      const quantity = cart.get(id)?.quantity || 0;
      const stepper = button.parentElement;
      stepper.querySelector('.remove-one').hidden = !quantity;
      const output = stepper.querySelector('output');
      output.hidden = !quantity;
      output.value = quantity;
      button.disabled = quantity >= Math.min(Number(stock), 99);
      button.closest('article').querySelector('.stock').textContent = Number(stock) ? 'Stok ' + stock : 'Stok habis';
    }

    const entries = [...cart.values()];
    const box = document.querySelector('#cartItems');
    box.innerHTML = entries.length ? entries.map(item => `
      <div class="cart-row">
        <div class="d-flex justify-content-between gap-2">
          <div><b class="small">${escapeText(item.name)}</b>
            <div class="small text-secondary">${money(item.price)} × ${item.quantity}</div>
          </div>
          <b class="small">${money(item.price * item.quantity)}</b>
        </div>
        <div class="qty-control mt-2">
          <button class="qty-btn" data-delta="-1" data-id="${item.id}" aria-label="Kurangi">−</button>
          <span class="small">${item.quantity}</span>
          <button class="qty-btn" data-delta="1" data-id="${item.id}" aria-label="Tambah" ${item.quantity >= Math.min(item.stock, 99) ? 'disabled' : ''}>+</button>
        </div>
      </div>`).join('') : '<div class="text-center text-secondary py-4"><i class="bi bi-bag fs-2 d-block mb-2"></i>Belum ada pesanan</div>';

    document.querySelector('#orderSummary').innerHTML = entries.map(item =>
      `<div class="d-flex justify-content-between small"><span>${escapeText(item.name)} × ${item.quantity}</span><b>${money(item.price * item.quantity)}</b></div>`
    ).join('') + `<div class="d-flex justify-content-between border-top pt-2 mt-2">Total belanja<b>${money(total())}</b></div>`;
    document.querySelector('#cartTotal').textContent = money(total());
    document.querySelector('#mobileTotal').textContent = money(total());
    document.querySelector('#cartCount').textContent = count() + ' item';
    document.querySelector('#checkoutButton').disabled = !entries.length;
    document.querySelector('#mobileCheckout').disabled = !entries.length;
    updateChange();
  }

  function change(id, delta) {
    const item = cart.get(id);
    if (!item) return;
    item.quantity = Math.min(item.quantity + delta, item.stock, 99);
    if (item.quantity <= 0) cart.delete(id);
    render();
  }

  document.querySelector('#cartItems').onclick = event => {
    const target = event.target.closest('[data-delta]');
    if (target) change(target.dataset.id, Number(target.dataset.delta));
  };
  for (const button of buttons) {
    const { id, name, price } = button.dataset;
    button.onclick = () => {
      if (!cart.has(id)) cart.set(id, {id:Number(id), name, price:Number(price), stock:Number(button.dataset.stock), quantity:0});
      change(id, 1);
    };
    button.parentElement.querySelector('.remove-one').onclick = () => change(id, -1);
  }

  const search = document.querySelector('#productSearch');
  function filter() {
    const term = search.value.trim().toLowerCase().replace(/\bmie\b/g, 'mi');
    const category = document.querySelector('.category-filter.active').dataset.category;
    let shown = 0;
    document.querySelectorAll('.product-item').forEach(item => {
      const keywords = item.dataset.search.replace(/\bmie\b/g, 'mi').split(/\s+/);
      const matches = term.split(/\s+/).every(word =>
        word === 'mi' ? keywords.includes(word) : keywords.some(keyword => keyword.includes(word))
      );
      const show = (category === 'all' || item.dataset.category === category) && matches;
      item.classList.toggle('d-none', !show);
      if (show) shown++;
    });
    document.querySelector('#emptyProducts').classList.toggle('d-none', shown !== 0);
  }
  document.querySelectorAll('.category-filter').forEach(btn => btn.onclick = () => {
    document.querySelector('.category-filter.active').classList.remove('active');
    btn.classList.add('active');
    filter();
  });
  search.oninput = filter;
  paid.addEventListener('input', updateChange);
  document.querySelectorAll('.quick-pay').forEach(btn => btn.onclick = () => {
    paid.value = btn.dataset.value === '0' ? total() : btn.dataset.value;
    updateChange();
  });

  let key;
  document.querySelector('#checkoutForm').onsubmit = async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const submit = document.querySelector('#submitOrder');
    const errorBox = document.querySelector('#checkoutError');
    if (submit.disabled || !cart.size) return;
    submit.disabled = true;
    document.querySelector('#submitSpinner').classList.remove('d-none');
    document.querySelector('.submit-label').classList.add('d-none');
    errorBox.classList.add('d-none');
    try {
      const data = Object.fromEntries(new FormData(form));
      data.paid_amount = Number(data.paid_amount);
      data.payment_method = 'cash';
      key ??= crypto.randomUUID?.() ?? crypto.getRandomValues(new Uint32Array(4)).join('-');
      data.idempotency_key = key;
      data.items = [...cart.values()].map(({id, quantity}) => ({id, quantity}));
      const response = await fetch(app.dataset.storeUrl, {
        method:'POST',
        headers:{'Content-Type':'application/json', Accept:'application/json', 'X-CSRF-TOKEN':window.csrfToken},
        body:JSON.stringify(data)
      });
      const body = await response.json();
      if (!response.ok) throw new Error(Object.values(body.errors || {}).flat()[0] || body.message || 'Pesanan belum dapat diproses.');
      const t = body.transaction;
      document.querySelector('#receiptContent').innerHTML = `
        <div class="d-flex justify-content-between"><b>Kantin Nav</b><span>${escapeText(t.invoice_no)}</span></div><hr>
        <p class="mb-1">${escapeText(t.customer_name)}${t.room_number ? ' · Kamar ' + escapeText(t.room_number) : ''}</p>
        ${t.items.map(i => `<div class="d-flex justify-content-between small"><span>${escapeText(i.product_name)} × ${i.quantity}</span><span>${money(i.subtotal)}</span></div>`).join('')}<hr>
        <div class="d-flex justify-content-between"><b>Total</b><b>${money(t.total)}</b></div>
        <div class="d-flex justify-content-between small"><span>Dibayarkan</span><span>${money(t.paid_amount)}</span></div>
        <div class="d-flex justify-content-between small"><span>Kembalian</span><span>${money(t.change_amount)}</span></div>`;
      const checkout = document.querySelector('#checkoutModal');
      checkout.addEventListener('hidden.bs.modal', () => {
        bootstrap.Modal.getOrCreateInstance(document.querySelector('#receiptModal')).show();
      }, {once:true});
      bootstrap.Modal.getOrCreateInstance(checkout).hide();
      for (const button of buttons) {
        const item = cart.get(button.dataset.id);
        if (item) button.dataset.stock = item.stock - item.quantity;
      }
      cart.clear();
      key = undefined;
      form.reset();
      render();
    } catch (error) {
      errorBox.textContent = error.message;
      errorBox.classList.remove('d-none');
    } finally {
      submit.disabled = false;
      document.querySelector('#submitSpinner').classList.add('d-none');
      document.querySelector('.submit-label').classList.remove('d-none');
    }
  };
  render();
  filter();
});
