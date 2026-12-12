const list = document.getElementById("orders");
const orders = Orders.all();

list.innerHTML = orders
  .map(
    (o) => `
  <div class="border-bottom py-2">
    <b>#${o.id}</b> ${o.date} <span class="badge ${STATUS_COLORS[o.status]}">${o.status}</span> ${money(o.total)}
    <div class="small text-muted">${o.items}</div>
  </div>`,
  )
  .join("");

if (!orders.length) list.innerHTML = '<p class="text-muted">No orders yet.</p>';
