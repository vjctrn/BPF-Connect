class Navbar {
  static html() {
    return `
      <nav class="navbar navbar-expand-md bg-white border-bottom">
        <div class="container">
          <a class="navbar-brand fw-bold text-primary" href="index.html">Blue Point <span class="text-body">Fasteners</span></a>
          <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
          </button>
          <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
              <li class="nav-item"><a class="nav-link" href="products.html">Products</a></li>
              <li class="nav-item"><a class="nav-link" href="cart.html">Cart <span id="cart-count" class="badge bg-primary"></span></a></li>
              <li class="nav-item"><a class="nav-link" href="orders.html">My orders</a></li>
              <li class="nav-item dropdown d-none" id="admin-menu">
                <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Admin</a>
                <ul class="dropdown-menu dropdown-menu-end">
                  <li><a class="dropdown-item" href="admin-products.html">Products</a></li>
                  <li><a class="dropdown-item" href="admin-orders.html">Orders</a></li>
                </ul>
              </li>
              <li class="nav-item"><a class="btn btn-primary btn-sm" href="login.html" id="auth-link">Log in</a></li>
            </ul>
          </div>
        </div>
      </nav>`;
  }

  static updateCount() {
    document.getElementById("cart-count").textContent = Cart.count() || "";
  }

  static async showUser() {
    const { user } = await api("api/auth.php");
    const isAdmin = user?.role === "ADMIN";

    if (document.body.hasAttribute("data-admin") && !isAdmin)
      return location.replace("login.html");

    document.getElementById("admin-menu").classList.toggle("d-none", !isAdmin);
    if (!user) return;

    const link = document.getElementById("auth-link");
    link.textContent = "Log out";
    link.addEventListener("click", async (e) => {
      e.preventDefault();
      await api("api/auth.php", { action: "logout" });
      location.href = "index.html";
    });
  }

  static render() {
    const page = location.pathname.split("/").pop() || "index.html";

    document.getElementById("navbar").innerHTML = this.html();
    document
      .querySelectorAll("#nav a")
      .forEach((a) =>
        a.classList.toggle("active", a.getAttribute("href") === page),
      );
    this.updateCount();
    this.showUser();
    document.addEventListener("cartchange", () => this.updateCount());
  }
}

Navbar.render();
