const tabs = document.getElementById("tabs");
const list = document.getElementById("orders");
let current = "";

function tabsHtml() {
  return ["", ...ORDER_STATUSES]
    .map(
      (s) => `
    <li class="nav-item"><a class="nav-link ${s === current ? "active" : ""}" href="#" data-status="${s}">${s || "All"}</a></li>`,
    )
    .join("");
}

function orderHtml(o) {
  const options = ORDER_STATUSES.map(
    (s) => `<option ${s === o.status ? "selected" : ""}>${s}</option>`,
  ).join("");

  return `
    <div class="d-flex justify-content-between align-items-center gap-3 border-bottom py-2">
      <span><b>#${o.id}</b> ${o.date}, ${money(o.total)}<div class="small text-muted">${o.items}</div></span>
      <select class="form-select form-select-sm w-auto" data-order="${o.id}" aria-label="Status">${options}</select>
    </div>`;
}

function render() {
  const orders = Orders.byStatus(current);
  tabs.innerHTML = tabsHtml();
  list.innerHTML =
    orders.map(orderHtml).join("") || '<p class="text-muted">No orders.</p>';
}

tabs.addEventListener("click", (e) => {
  e.preventDefault();
  if (e.target.dataset.status === undefined) return;
  current = e.target.dataset.status;
  render();
});

list.addEventListener("change", (e) => {
  Orders.setStatus(Number(e.target.dataset.order), e.target.value);
  render();
});

render();
