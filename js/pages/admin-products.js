const rows = document.getElementById("rows");
const productForm = new ProductForm("product-form", "product-modal");

function rowHtml(p) {
  return `
    <tr>
      <td>${escapeHtml(p.itemNo)}</td>
      <td>${escapeHtml(p.name)}</td>
      <td>${escapeHtml(p.category)}</td>
      <td class="text-end">${money(p.price)}</td>
      <td class="text-end"><span class="badge ${stockColor(p.stock)}">${p.stock.toLocaleString()}</span></td>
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

rows.addEventListener("click", async (e) => {
  const { edit, delete: del } = e.target.dataset;

  if (edit) productForm.open(Products.find(edit));
  if (del && confirm("Delete this product?")) {
    try {
      await Products.remove(Number(del));
      render();
    } catch (error) {
      showError(error);
    }
  }
});

document
  .getElementById("add")
  .addEventListener("click", () => productForm.open());

productForm.onSave(async (values) => {
  await Products.save(values);
  render();
});

Products.load().then(render);
