const rows = document.getElementById("rows");
const productForm = new ProductForm("product-form", "product-modal");

function rowHtml(p) {
  return `
    <tr>
      <td>${p.itemNo}</td>
      <td>${p.name}</td>
      <td>${p.category}</td>
      <td class="text-end">${money(p.price)}</td>
      <td class="text-end">${p.stock.toLocaleString()}</td>
      <td class="text-end text-nowrap">
        <button class="btn btn-sm btn-outline-primary" data-edit="${p.id}">Edit</button>
        <button class="btn btn-sm btn-outline-danger" data-delete="${p.id}">Delete</button>
      </td>
    </tr>`;
}

function render() {
  const products = Products.all();
  rows.innerHTML = products.map(rowHtml).join("");
  document.getElementById("empty").hidden = products.length > 0;
}

rows.addEventListener("click", (e) => {
  const { edit, delete: del } = e.target.dataset;

  if (edit) productForm.open(Products.find(edit));
  if (del && confirm("Delete this product?")) {
    Products.remove(Number(del));
    render();
  }
});

document
  .getElementById("add")
  .addEventListener("click", () => productForm.open());

productForm.onSave((values) => {
  Products.save(values);
  render();
});

render();
