async function api(url, body) {
  const options = body && {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body),
  };
  const response = await fetch(url, options || {});
  const data = await response.json().catch(() => null);

  if (!response.ok || !data)
    throw new Error(data?.error || "Cannot reach the server.");
  return data;
}

function showError(error) {
  document.getElementById("navbar").insertAdjacentHTML(
    "afterend",
    `<div class="alert alert-danger container mt-3" role="alert">${escapeHtml(error.message)}</div>`,
  );
}


window.addEventListener("unhandledrejection", (e) => showError(e.reason));
