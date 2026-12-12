const counts = CATEGORIES.map((name) => ({
  name,
  n: Products.search("", name).length,
})).filter((c) => c.n);

document.getElementById("cats").innerHTML = counts
  .map(
    (c) => `
  <div class="col-6 col-md-3">
    <a class="btn btn-outline-primary w-100 text-start py-3" href="products.html?category=${encodeURIComponent(c.name)}">
      ${c.name} <small>(${c.n})</small>
    </a>
  </div>`,
  )
  .join("");

showProducts(document.getElementById("list"), Products.all().slice(0, 4));
