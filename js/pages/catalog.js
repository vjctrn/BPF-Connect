const params = new URLSearchParams(location.search);
const query = params.get("q") || "";
const category = params.get("category") || "";
const form = document.getElementById("filters");

Products.load().then(() => {
  fillCategories(form.category, category);
  form.q.value = query;

  const results = Products.search(query, category);
  document.getElementById("title").textContent =
    `${category || "All products"} (${results.length})`;
  showProducts(
    document.getElementById("list"),
    results,
    "No products match your search.",
  );
});
