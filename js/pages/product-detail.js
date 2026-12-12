const product = Products.find(new URLSearchParams(location.search).get("id"));
const msg = document.getElementById("msg");

function showSpecs(text) {
  const rows = text.split("\n").filter((line) => line.includes(":"));
  document.getElementById("specs").innerHTML = rows
    .map((line) => {
      const [label, ...value] = line.split(":");
      return `<dt class="col-sm-4">${label.trim()}</dt><dd class="col-sm-8">${value.join(":").trim()}</dd>`;
    })
    .join("");
}

function showMessage(text, type) {
  msg.className = `mt-2 text-${type}`;
  msg.innerHTML = text;
}

function addToCart(e) {
  e.preventDefault();
  const qty = Math.max(1, Number(e.target.qty.value) || 1);
  const total = (Cart.items()[product.id] || 0) + qty;

  if (total > product.stock)
    return showMessage(`Only ${product.stock} available.`, "danger");

  Cart.add(product.id, qty);
  showMessage(`Added to cart. <a href="cart.html">View cart</a>`, "success");
}

if (!product) {
  document.getElementById("page").innerHTML =
    '<h1 class="h4">Product not found</h1><a href="products.html">Back to products</a>';
} else {
  document.title = `${product.name} · Blue Point Fasteners`;
  document.getElementById("image").src = product.image;
  document.getElementById("name").textContent = product.name;
  document.getElementById("itemNo").textContent = product.itemNo;
  document.getElementById("category").textContent = product.category;
  document.getElementById("price").textContent = money(product.price);
  stockBadge(document.getElementById("stock"), product.stock);
  showSpecs(product.specs || "");

  const form = document.getElementById("add-form");
  form.addEventListener("submit", addToCart);
  form
    .querySelectorAll("input, button")
    .forEach((el) => (el.disabled = product.stock <= 0));
}
