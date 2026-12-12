document.getElementById("form").addEventListener("submit", (e) => {
  e.preventDefault();
  document.getElementById("msg").innerHTML =
    '<div class="alert alert-info">Not connected to the database yet.</div>';
});
