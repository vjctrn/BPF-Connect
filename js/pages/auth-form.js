const form = document.getElementById("form");
const msg = document.getElementById("msg");

form.addEventListener("submit", async (e) => {
  e.preventDefault();
  msg.innerHTML = "";

  try {
    const { user } = await api("api/auth.php", {
      action: form.dataset.action,
      ...Object.fromEntries(new FormData(form)),
    });
    
    location.href =
      user.role === "ADMIN" ? "admin-products.html" : "index.html";
  } catch (error) {
    msg.innerHTML = `<div class="alert alert-danger" role="alert">${escapeHtml(error.message)}</div>`;
  }
});
