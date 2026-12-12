class ProductForm {
  constructor(formId, modalId) {
    this.form = document.getElementById(formId);
    this.modal = bootstrap.Modal.getOrCreateInstance(
      document.getElementById(modalId),
    );
    this.title = document.querySelector(`#${modalId} .modal-title`);
    fillCategories(this.form.category);
  }

  open(product = null) {
    this.form.reset();
    this.form.productId.value = product?.id ?? "";
    this.title.textContent = product ? "Edit product" : "Add product";

    if (product) {
      [
        "itemNo",
        "name",
        "category",
        "image",
        "price",
        "stock",
        "specs",
      ].forEach((key) => {
        this.form[key].value = product[key];
      });
    }

    this.modal.show();
  }

  values() {
    const { productId, ...data } = Object.fromEntries(new FormData(this.form));

    return {
      ...data,
      id: Number(productId) || null,
      price: Number(data.price),
      stock: Number(data.stock),
    };
  }

  onSave(callback) {
    this.form.addEventListener("submit", (e) => {
      e.preventDefault();
      callback(this.values());
      this.modal.hide();
    });
  }
}
