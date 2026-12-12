const tabs = document.getElementById("tabs");
const list = document.getElementById("orders");
const pager = document.getElementById("pager");
let current = "";
let page = 1;

function tabsHtml() {
  return ["", ...ORDER_STATUSES]
    .map(
      (s) => `
    <li class="nav-item"><button class="nav-link rounded-pill border ${s === current ? "active" : "bg-white"}" data-status="${s}">${s || "All"}</button></li>`,
    )
    .join("");
}

function orderHtml(o) {
  const options = ORDER_STATUSES.map(
    (s) => `<option ${s === o.status ? "selected" : ""}>${s}</option>`,
  ).join("");

  return `
    <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
      <span><b>#${o.id}</b> ${o.date}, ${money(o.total)}<div class="small text-muted">${escapeHtml(o.items)}</div></span>
      <select class="form-select form-select-sm w-auto" data-order="${o.id}" aria-label="Status">${options}</select>
    </div>`;
}

async function render() {
  tabs.innerHTML = tabsHtml();
  const query = new URLSearchParams({ all: 1, status: current, page });
  const { orders, hasNext } = await api(`api/orders.php?${query}`);

  list.innerHTML =
    orders.map(orderHtml).join("") ||
    '<div class="list-group-item text-muted">No orders.</div>';
  pager.querySelector("span").textContent = `Page ${page}`;
  pager.querySelector("[data-step='-1']").disabled = page === 1;
  pager.querySelector("[data-step='1']").disabled = !hasNext;
}

tabs.addEventListener("click", (e) => {
  if (e.target.dataset.status === undefined) return;
  current = e.target.dataset.status;
  page = 1;
  render();
});

pager.addEventListener("click", (e) => {
  if (!e.target.dataset.step) return;
  page += Number(e.target.dataset.step);
  render();
});

list.addEventListener("change", async (e) => {
  await api("api/orders.php", {
    action: "status",
    id: Number(e.target.dataset.order),
    status: e.target.value,
  });
  render();
});

render();
