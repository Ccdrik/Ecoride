// === IMPORTS ===
import { allRoutes as ROUTES } from "./allRoutes.js";
import {
    clearAuthCookies,
    isAuthenticated,
    userHasRequired,
    showAndHideElementsForRoles,
    getRolesFromToken,
    getRole,
} from "../js/auth/auth.js";

const SITE_NAME = "EcoRide";

console.log("[DEBUG] Routes chargées :", ROUTES.map(r => r.url));

/** Normalise le path pour la résolution des routes */
function normalizePath(pathname) {
    let p = pathname.replace("/Frontend", "");
    if (p.length > 1 && p.endsWith("/")) p = p.slice(0, -1);
    return p || "/";
}

/** Retourne la route par URL, sinon null */
function getRouteByUrl(pathname) {
    const p = normalizePath(pathname);
    const route = ROUTES.find(r => r.url === p) || null;
    console.log("[Router] Recherche route pour", `"${p}"`, "→", route ? route.url : "null");
    return route;
}

/** Charge le script JS associé à la route */
async function loadRouteScript(pathJS) {
    if (!pathJS) return;
    const id = `route-script:${pathJS}`;
    const existing = document.getElementById(id);
    if (existing) existing.remove();

    const s = document.createElement("script");
    s.type = "module";
    s.id = id;
    s.src = new URL(`/${pathJS.replace(/^\.?\//, "")}`, location.origin).toString();
    document.body.appendChild(s);

    await new Promise((ok, ko) => {
        s.onload = ok;
        s.onerror = ko;
    });
}

/** Charge le contenu HTML */
async function loadHtmlInto(container, pathHtml) {
    if (!pathHtml) return;
    const cleaned = pathHtml.replace(/^\.?\//, "");
    const url = new URL(`/${cleaned}`, location.origin).toString();

    const res = await fetch(url, { cache: "no-cache" });
    if (!res.ok) throw new Error(`Page HTML introuvable (${res.status}) : ${url}`);
    container.innerHTML = await res.text();
}

/** Met à jour l’UI pour le lien actif */
function updateActiveLinks(currentPath) {
    document.querySelectorAll("nav a").forEach(a => {
        if (a.getAttribute("href") === currentPath) {
            a.classList.add("active");
        } else {
            a.classList.remove("active");
        }
    });
}

/** Applique la visibilité UI selon les rôles courants */
function refreshRoleUI() {
    const tokenRoles = getRolesFromToken();
    const rolesToCheck = tokenRoles.length ? tokenRoles : getRole(); // getRole() renvoie []
    showAndHideElementsForRoles(rolesToCheck);
}

/** Navigation principale */
export async function LoadContentPage() {
    const currentPath = normalizePath(window.location.pathname);
    let route = getRouteByUrl(currentPath);

    if (!route) {
        console.warn("[Router] Route introuvable pour", currentPath);
        route = getRouteByUrl("/") || getRouteByUrl("/404");
        if (!route) return;
        if (route.url !== currentPath) {
            history.replaceState({}, "", route.url);
        }
    }

    // Garde d’accès
    const authz = route.authorize || [];
    if (!userHasRequired(authz)) {
        if (!isAuthenticated()) {
            // session invalide → on nettoie et on redirige
            clearAuthCookies();
            history.replaceState({}, "", "/signin");
            alert("Tu dois être connecté pour accéder à cette page.");
        } else {
            history.replaceState({}, "", "/");
            alert("Accès refusé : rôle insuffisant.");
        }
        // Après redirection, on rafraîchit l’UI des rôles
        refreshRoleUI();
        return;
    }

    document.title = `${route.title} | ${SITE_NAME}`;
    const container = document.querySelector("#app") || document.body;

    try {
        await loadHtmlInto(container, route.pathHtml);
        if (route.pathJS) await loadRouteScript(route.pathJS);
    } catch (e) {
        console.error(e);
        if (route.url !== "/404") {
            history.replaceState({}, "", "/404");
            // rafraîchir l'UI même si on passe en 404
            refreshRoleUI();
            return;
        }
        container.innerHTML = `<div class="container py-5">
      <h1 class="display-6">Page introuvable</h1>
      <p class="text-muted">${String(e.message)}</p>
    </div>`;
    }

    updateActiveLinks(currentPath);
    // Toujours rafraîchir la nav/éléments conditionnels après rendu
    refreshRoleUI();
}

/** Intercepte les clics sur les liens */
document.addEventListener("click", e => {
    const a = e.target.closest("a");
    if (!a) return;
    const href = a.getAttribute("href");
    if (!href || href.startsWith("http")) return;
    e.preventDefault();
    navigateTo(href);
});

export function navigateTo(path) {
    history.pushState({}, "", path);
    LoadContentPage();
}

window.addEventListener("popstate", LoadContentPage);

// Rafraîchir l’UI dès qu’un changement d’auth survient (login/logout)
window.addEventListener("auth:changed", () => {
    refreshRoleUI();
});

// Démarrage
LoadContentPage();
