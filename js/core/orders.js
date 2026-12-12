const ORDER_STATUSES = ["Processing", "Paid", "Shipped", "Delivered"];

class Orders {
  static all() {
    return Store.get("orders");
  }

  static byStatus(status = "") {
    return this.all().filter((o) => !status || o.status === status);
  }

  static place(lines) {
    const order = {
      id: this.all().length + 1001,
      date: new Date().toISOString().slice(0, 10),
      status: "Processing",
      items: lines.map((l) => `${l.product.name} × ${l.qty}`).join(", "),
      total: lines.reduce((sum, l) => sum + l.qty * l.product.price, 0),
    };

    lines.forEach((l) => Products.reduceStock(l.product.id, l.qty));
    Store.set("orders", [order, ...this.all()]);
    return order;
  }

  static setStatus(id, status) {
    Store.set(
      "orders",
      this.all().map((o) => (o.id === id ? { ...o, status } : o)),
    );
  }
}
