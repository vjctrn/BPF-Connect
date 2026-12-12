const cartEl = document.getElementById("cart");

function lineHtml({ product, qty }) {
  return `
    <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
      <span>${product.name} × ${qty} = ${money(qty * product.price)}</span>
      <span class="d-flex gap-1">
        <input type="number" min="1" max="${product.stock}" value="${qty}" data-id="${product.id}" class="form-control form-control-sm qty" style="width:90px" aria-label="Quantity">
        <button class="btn btn-sm btn-outline-secondary" data-remove="${product.id}">Remove</button>
      </span>
    </li>`;
}

function render() {
  const lines = Cart.lines();

  if (!lines.length) {
    cartEl.innerHTML =
      '<p>Your cart is empty. <a href="products.html">Browse products</a></p>';
    return;
  }

  cartEl.innerHTML = `
    <ul class="list-group mb-3">${lines.map(lineHtml).join("")}</ul>
    <div class="d-flex justify-content-between align-items-center">
      <b>Total ${money(Cart.total())}</b>
      <button class="btn btn-primary" id="place">Place order</button>
    </div>`;
}

function placeOrder() {
  const lines = Cart.lines();
  const short = lines.find((l) => l.qty > l.product.stock);

  if (short) return alert(`Not enough stock for ${short.product.name}.`);

  const order = Orders.place(lines);
  Cart.clear();
  render();
  document.getElementById("msg").innerHTML =
    `<div class="alert alert-success">Order #${order.id} placed. <a href="orders.html">View orders</a></div>`;
}

cartEl.addEventListener("change", (e) => {
  if (e.target.matches(".qty")) {
    Cart.set(e.target.dataset.id, Number(e.target.value));
    render();
  }
});

cartEl.addEventListener("click", (e) => {
  if (e.target.dataset.remove) Cart.set(e.target.dataset.remove, 0);
  if (e.target.id === "place") placeOrder();
  render();
});

render();
