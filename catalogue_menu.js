const categoryNav = document.querySelector(".ed-navigation");
const desktopMenu = window.matchMedia("(min-width: 1050px)");
const roots = Array.from(categoryNav.querySelectorAll(".ed-menu-root"));
const groups = Array.from(categoryNav.querySelectorAll(".ed-menu-group"));

function closeCatalogueDropdown(dropdown) {
    dropdown.open = false;
    if (!desktopMenu.matches) {
        dropdown.querySelectorAll(".ed-menu-group[open]").forEach(group => {
            group.open = false;
        });
    }
}

function fitCatalogueDropdown(dropdown) {
    const panel = dropdown.querySelector(":scope > .ed-submenu");
    panel.style.removeProperty("--ed-panel-offset");
    if (!desktopMenu.matches || !dropdown.open) return;

    const { left, right } = panel.getBoundingClientRect();
    const offset = Math.max(10 - left, Math.min(0, document.documentElement.clientWidth - 10 - right));
    panel.style.setProperty("--ed-panel-offset", offset + "px");
}

function setCatalogueLayout() {
    roots.forEach(closeCatalogueDropdown);
    groups.forEach(group => {
        group.open = desktopMenu.matches;
    });
}

roots.forEach(dropdown => {
    dropdown.addEventListener("pointerenter", event => {
        if (!desktopMenu.matches || event.pointerType === "touch") return;
        dropdown.open = true;
        fitCatalogueDropdown(dropdown);
    });
    dropdown.addEventListener("pointerleave", event => {
        if (!desktopMenu.matches || event.pointerType === "touch") return;
        if (!dropdown.contains(document.activeElement)) closeCatalogueDropdown(dropdown);
    });
    dropdown.addEventListener("toggle", () => {
        if (!dropdown.open) {
            closeCatalogueDropdown(dropdown);
            return;
        }
        roots.forEach(other => {
            if (other !== dropdown) closeCatalogueDropdown(other);
        });
        fitCatalogueDropdown(dropdown);
    });
});

groups.forEach(group => {
    group.addEventListener("toggle", () => {
        if (!group.open || desktopMenu.matches) return;
        const root = group.closest(".ed-menu-root");
        root.querySelectorAll(".ed-menu-group[open]").forEach(other => {
            if (other !== group) other.open = false;
        });
    });
});

categoryNav.addEventListener("keydown", event => {
    if (event.key !== "Escape") return;
    const selector = desktopMenu.matches ? ".ed-menu-root[open]" : ".ed-menu-disclosure[open]";
    const dropdown = event.target.closest(selector);
    if (!dropdown) return;

    closeCatalogueDropdown(dropdown);
    dropdown.querySelector(":scope > summary").focus();
    event.preventDefault();
});

document.addEventListener("pointerdown", event => {
    if (categoryNav.contains(event.target)) return;
    roots.forEach(closeCatalogueDropdown);
});

desktopMenu.addEventListener("change", setCatalogueLayout);
window.addEventListener("resize", () => roots.filter(menu => menu.open).forEach(fitCatalogueDropdown));
setCatalogueLayout();
