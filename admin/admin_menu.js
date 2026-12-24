const adminMenuButton = document.getElementById("admin-menu-toggle");
const adminMenuContent = document.getElementById("admin-menu-content");
const compactAdmin = window.matchMedia("(max-width: 768px)");

function showAdminMenu(open) {
    adminMenuContent.hidden = compactAdmin.matches && !open;
    adminMenuButton.setAttribute("aria-expanded", open ? "true" : "false");
}

function setAdminLayout() {
    adminMenuButton.hidden = !compactAdmin.matches;
    showAdminMenu(false);
}

adminMenuButton.addEventListener("click", () => showAdminMenu(adminMenuContent.hidden));
adminMenuContent.parentElement.addEventListener("keydown", event => {
    if (event.key === "Escape" && compactAdmin.matches && !adminMenuContent.hidden) {
        showAdminMenu(false);
        adminMenuButton.focus();
    }
});
compactAdmin.addEventListener("change", setAdminLayout);
setAdminLayout();
