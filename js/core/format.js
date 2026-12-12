const LOW_STOCK = 100;

const STATUS_COLORS = {
  Processing: "text-bg-warning",
  Paid: "text-bg-info",
  Shipped: "text-bg-primary",
  Delivered: "text-bg-success",
};

function money(amount) {
  return (
    "$" +
    Number(amount).toLocaleString("en-US", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })
  );
}

function stockBadge(el, stock) {
  if (stock <= 0)
    [el.className, el.textContent] = [
      "badge text-bg-secondary",
      "Out of stock",
    ];
  else if (stock < LOW_STOCK)
    [el.className, el.textContent] = ["badge text-bg-warning", "Low stock"];
  else [el.className, el.textContent] = ["badge text-bg-success", "In stock"];
}

function statusBadge(el, status) {
  el.className = "badge " + STATUS_COLORS[status];
  el.textContent = status;
}
