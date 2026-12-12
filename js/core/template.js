function fromTemplate(id, data) {
  const node = document.getElementById(id).content.cloneNode(true);

  node.querySelectorAll("[data-field]").forEach((el) => {
    el.textContent = data[el.dataset.field] ?? "";
  });

  return node;
}
