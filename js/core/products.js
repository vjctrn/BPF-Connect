const CATEGORIES = [];

class Products {
  static list = [];

  static async load() {
    const data = await api("api/products.php");
    this.list = data.products;
    CATEGORIES.splice(0, CATEGORIES.length, ...data.categories);
  }

  static all() {
    return this.list;
  }

  static find(id) {
    return this.list.find((p) => p.id === Number(id));
  }

  static search(query = "", category = "") {
    const q = query.toLowerCase();
    return this.list.filter(
      (p) =>
        (!category || p.category === category) &&
        (p.name.toLowerCase().includes(q) ||
          p.itemNo.toLowerCase().includes(q)),
    );
  }

  static async save(product) {
    await api("api/products.php", product);
    await this.load();
  }

  static async remove(id) {
    await api("api/products.php", { action: "delete", id });
    await this.load();
  }
}

function fillCategories(select, selected = "") {
  CATEGORIES.forEach((name) =>
    select.add(new Option(name, name, false, name === selected)),
  );
}
