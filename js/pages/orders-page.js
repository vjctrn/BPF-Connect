const list = document.getElementById("orders");

function orderHtml(o) {
  return `
  <div class="card shadow-sm mb-2 p-3">
    <div class="d-flex justify-content-between gap-2">
      <span><b>#${o.id}</b> ${o.date} <span data-status="${o.status}"></span></span>
      <b>${money(o.total)}</b>
    </div>
    <div class="small text-muted">${escapeHtml(o.items)}</div>
  </div>`;
}

async function load() {
  const { user } = await api("api/auth.php");
  if (!user) return location.replace("login.html");

  const { orders } = await api("api/orders.php");
  list.innerHTML =
    orders.map(orderHtml).join("") ||
    '<p class="text-muted">No orders yet.</p>';
  list
    .querySelectorAll("[data-status]")
    .forEach((el) => statusBadge(el, el.dataset.status));
}

load();
