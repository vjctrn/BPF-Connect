class Cart {
  static items() {
    return Store.get("cart", {});
  }

  static count() {
    return Object.keys(this.items()).length;
  }

  static set(id, qty) {
    const items = this.items();

    if (qty > 0) items[id] = qty;
    else delete items[id];

    Store.set("cart", items);
    document.dispatchEvent(new Event("cartchange"));
  }

  static add(id, qty) {
    this.set(id, (this.items()[id] || 0) + qty);
  }

  static clear() {
    Store.set("cart", {});
    document.dispatchEvent(new Event("cartchange"));
  }

  static lines() {
    return Object.entries(this.items())
      .map(([id, qty]) => ({ product: Products.find(id), qty }))
      .filter((line) => line.product);
  }

  static total() {
    return this.lines().reduce(
      (sum, line) => sum + line.qty * line.product.price,
      0,
    );
  }
}
