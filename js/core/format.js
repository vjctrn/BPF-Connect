const LOW_STOCK = 100;

const STATUS_COLORS = {
  PENDING: "text-bg-warning",
  PAID: "text-bg-info",
  PACKAGING: "text-bg-primary",
  SHIPPED: "text-bg-success",
};
const ORDER_STATUSES = Object.keys(STATUS_COLORS);

function escapeHtml(value) {
  return String(value ?? "").replace(
    /[&<>"']/g,
    (c) => `&#${c.charCodeAt(0)};`,
  );
}

function money(amount) {
  return (
    "$" +
    Number(amount).toLocaleString("en-US", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })
  );
}

function stockColor(stock) {
  if (stock <= 0) return "text-bg-secondary";
  return stock < LOW_STOCK ? "text-bg-warning" : "text-bg-success";
}

function stockBadge(el, stock) {
  el.className = "badge " + stockColor(stock);
  el.textContent =
    stock <= 0 ? "Out of stock" : stock < LOW_STOCK ? "Low stock" : "In stock";
}

function statusBadge(el, status) {
  el.className = "badge " + STATUS_COLORS[status];
  el.textContent = status;
}
