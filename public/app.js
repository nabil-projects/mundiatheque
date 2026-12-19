document.querySelectorAll("form[data-confirm]").forEach((form) =>
    form.addEventListener("submit", (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    }),
);
document.querySelectorAll(".reveal-password").forEach((button) =>
    button.addEventListener("click", () => {
        const input = button.closest("form").querySelector("[name=password]");
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        button.textContent = show
            ? "Masquer le mot de passe"
            : "Afficher le mot de passe";
        button.setAttribute("aria-pressed", String(show));
    }),
);
const themeButton = document.querySelector(".theme-toggle");
try {
    if (localStorage.getItem("theme") === "dark")
        document.body.classList.add("dark");
} catch {}
function themeLabel() {
    const label = document.body.classList.contains("dark")
        ? "Mode clair"
        : "Mode sombre";
    themeButton.title = label;
    themeButton.setAttribute("aria-label", label);
}
themeLabel();
themeButton.addEventListener("click", () => {
    document.body.classList.toggle("dark");
    try {
        localStorage.setItem(
            "theme",
            document.body.classList.contains("dark") ? "dark" : "light",
        );
    } catch {}
    themeLabel();
});
document.querySelector(".menu-toggle")?.addEventListener("click", (event) => {
    const open = document.querySelector("#main-nav").classList.toggle("open");
    event.currentTarget.setAttribute("aria-expanded", String(open));
});
document.querySelectorAll("form").forEach((form) =>
    form.addEventListener("submit", (event) => {
        if (event.defaultPrevented) return;
        form.querySelectorAll("button:not([type=button])").forEach((button) => {
            button.disabled = true;
            button.dataset.label = button.textContent;
            button.textContent = "Traitement…";
        });
    }),
);
window.addEventListener("pageshow", () =>
    document.querySelectorAll("button[data-label]").forEach((button) => {
        button.disabled = false;
        button.textContent = button.dataset.label;
    }),
);
