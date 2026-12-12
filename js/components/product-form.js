class ProductForm {
  constructor(formId, modalId) {
    this.form = document.getElementById(formId);
    this.modal = bootstrap.Modal.getOrCreateInstance(
      document.getElementById(modalId),
    );
    this.title = document.querySelector(`#${modalId} .modal-title`);
    this.error = document.getElementById("form-error");
  }

  open(product = null) {
    if (this.form.category.length === 0) fillCategories(this.form.category);
    this.form.reset();
    this.error.textContent = "";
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
    this.form.addEventListener("submit", async (e) => {
      e.preventDefault();
      try {
        await callback(this.values());
        this.modal.hide();
      } catch (error) {
        this.error.textContent = error.message;
      }
    });
  }
}
