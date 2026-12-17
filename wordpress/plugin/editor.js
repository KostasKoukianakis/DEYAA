document.querySelector("#deyaa-search")?.addEventListener("input", event => {
  const query = event.target.value.toLocaleLowerCase("el");
  document.querySelectorAll("details").forEach(section => {
    const rows = section.querySelectorAll(".deyaa-row");
    if (!rows.length) return;
    rows.forEach(row => row.hidden = !row.textContent.toLocaleLowerCase("el").includes(query));
    section.hidden = !section.querySelector(".deyaa-row:not([hidden])");
    section.open = !!query && !section.hidden;
  });
});
document.addEventListener("click", event => {
  if (!event.target.matches(".deyaa-media")) return;
  const input = event.target.closest(".deyaa-row").querySelector("input,textarea");
  const modal = wp.media({ multiple: false, library: input.matches("textarea") ? {type:"image/webp"} : {} });
  modal.on("select", () => input.value = modal.state().get("selection").first().get("url"));
  modal.open();
});

const listForm = document.querySelector("#deyaa-list");
listForm?.addEventListener("click", event => {
  const row = event.target.closest("fieldset");
  const template = listForm.querySelector("template");
  switch (event.target.dataset.action) {
    case "add":
      template.before(template.content.cloneNode(true));
      template.previousElementSibling.querySelector("textarea").focus();
      break;
    case "remove": row.remove(); break;
    case "up":
      if (row.previousElementSibling.matches("fieldset")) row.previousElementSibling.before(row);
      break;
    case "down":
      if (row.nextElementSibling.matches("fieldset")) row.nextElementSibling.after(row);
      break;
  }
});
listForm?.addEventListener("submit", event => {
  if (event.submitter?.name === "reset_list" && !confirm("Επαναφορά της λίστας στις αρχικές τιμές;")) event.preventDefault();
  listForm.querySelectorAll("fieldset").forEach((row,index) => {
    row.querySelectorAll("[data-field]").forEach(input => input.name = 'items['+index+']['+input.dataset.field+']');
  });
});
