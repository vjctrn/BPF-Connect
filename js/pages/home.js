function categoryTile({ name, n }) {
  return `
  <div class="col-6 col-md-3">
    <a class="btn btn-outline-primary tile w-100 h-100 d-flex justify-content-between align-items-center gap-2 text-start p-3" href="products.html?category=${encodeURIComponent(name)}">
      <span class="fw-semibold">${escapeHtml(name)}</span>
      <span class="badge rounded-pill text-bg-light">${n}</span>
    </a>
  </div>`;
}

Products.load().then(() => {
  const counts = CATEGORIES.map((name) => ({
    name,
    n: Products.search("", name).length,
  })).filter((c) => c.n);

  document.getElementById("cats").innerHTML =
    counts.map(categoryTile).join("") ||
    '<p class="text-muted">Categories appear here once products are added.</p>';

  showProducts(document.getElementById("list"), Products.all().slice(0, 4));
});
