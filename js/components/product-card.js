document.body.insertAdjacentHTML(
  "beforeend",
  `
  <template id="product-card">
    <div class="col-6 col-md-3">
      <a class="card h-100 text-decoration-none text-body">
        <img class="card-img-top p-2" alt="" onerror="this.style.visibility='hidden'">
        <div class="card-body">
          <div class="small text-muted" data-field="itemNo"></div>
          <div class="fw-semibold mb-2" data-field="name"></div>
          <div class="d-flex justify-content-between align-items-center">
            <b data-field="price"></b>
            <span class="badge"></span>
          </div>
        </div>
      </a>
    </div>
  </template>`,
);

function productCard(product) {
  const card = fromTemplate("product-card", {
    ...product,
    price: money(product.price),
  });

  card.querySelector("a").href = `product.html?id=${product.id}`;
  card.querySelector("img").src = product.image;
  stockBadge(card.querySelector(".badge"), product.stock);

  return card;
}

function showProducts(container, products, emptyText = "No products yet.") {
  container.replaceChildren(...products.map(productCard));
  if (!products.length)
    container.innerHTML = `<p class="text-muted">${emptyText}</p>`;
}
