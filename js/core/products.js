class Products {
  static all() {
    return Store.get("products");
  }

  static find(id) {
    return this.all().find((p) => p.id === Number(id));
  }

  static search(query = "", category = "") {
    const q = query.toLowerCase();
    return this.all().filter(
      (p) =>
        (!category || p.category === category) &&
        (p.name.toLowerCase().includes(q) ||
          p.itemNo.toLowerCase().includes(q)),
    );
  }

  static save(product) {
    const list = this.all();
    const index = list.findIndex((p) => p.id === product.id);

    if (index >= 0) list[index] = product;
    else list.push({ ...product, id: Date.now() });

    Store.set("products", list);
  }

  static remove(id) {
    Store.set(
      "products",
      this.all().filter((p) => p.id !== id),
    );
  }

  static reduceStock(id, qty) {
    const product = this.find(id);
    if (product) this.save({ ...product, stock: product.stock - qty });
  }
}
