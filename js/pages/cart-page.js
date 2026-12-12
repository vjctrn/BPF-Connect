const cartEl = document.getElementById("cart");

function lineHtml({ product, qty }) {
  return `
    <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
      <span>${escapeHtml(product.name)} × ${qty} = ${money(qty * product.price)}</span>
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

function showMessage(html, type) {
  document.getElementById("msg").innerHTML =
    `<div class="alert alert-${type}" role="alert">${html}</div>`;
}

async function placeOrder(button) {
  const { user } = await api("api/auth.php");
  if (!user) return (location.href = "login.html");

  button.disabled = true;
  try {
    const items = Object.fromEntries(
      Cart.lines().map((l) => [l.product.id, l.qty]),
    );
    const { id } = await api("api/orders.php", { items });
    Cart.clear();
    showMessage(
      `Order #${id} placed. <a href="orders.html">View orders</a>`,
      "success",
    );
    await Products.load();
  } catch (error) {
    showMessage(escapeHtml(error.message), "danger");
  }
  render();
}

cartEl.addEventListener("change", (e) => {
  if (!e.target.matches(".qty")) return;

  const { id } = e.target.dataset;
  const typed = Math.floor(Number(e.target.value));
  const stock = Products.find(id).stock;
  
  // Typed above stock sets to stock and shows a warning
  if (typed >= 1) Cart.set(id, Math.min(typed, stock));
  if (typed > stock) showMessage(`Only ${stock} available.`, "warning");
  render();
});

cartEl.addEventListener("click", (e) => {
  if (e.target.dataset.remove) {
    Cart.set(e.target.dataset.remove, 0);
    render();
  }
  if (e.target.id === "place") placeOrder(e.target);
});

Products.load().then(render);
