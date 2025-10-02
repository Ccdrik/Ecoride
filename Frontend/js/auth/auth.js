// js/auth/auth.js

/** =======================
 *  Stockage JWT + rôles (localStorage)
 *  ======================= */
export function setToken(token) {
    try { localStorage.setItem("jwt", token); } catch { }
}
export function getToken() {
    try { return localStorage.getItem("jwt"); } catch { return null; }
}
export function clearToken() {
    try { localStorage.removeItem("jwt"); } catch { }
}

export function setRole(roles = []) {
    try { localStorage.setItem("roles", JSON.stringify(roles)); } catch { }
}
export function getRole() {
    try {
        const raw = localStorage.getItem("roles");
        return raw ? JSON.parse(raw) : [];
    } catch { return []; }
}
export function clearRole() {
    try { localStorage.removeItem("roles"); } catch { }
}

export function clearAuthCookies() {
    // (nom historique gardé pour compat avec le Router)
    clearToken();
    clearRole();
    try { localStorage.removeItem("user"); } catch { }
}

/** =======================
 *  Décodage JWT (base64url)
 *  ======================= */
function base64UrlDecode(str) {
    try {
        const pad = '='.repeat((4 - (str.length % 4)) % 4);
        const b64 = (str + pad).replace(/-/g, '+').replace(/_/g, '/');
        const json = atob(b64);
        // Support UTF-8
        return decodeURIComponent(
            [...json].map(c => '%' + c.charCodeAt(0).toString(16).padStart(2, '0')).join('')
        );
    } catch {
        return '';
    }
}

function parseJwt(token) {
    if (!token || token.split('.').length < 2) return null;
    try {
        const payload = token.split('.')[1];
        const json = base64UrlDecode(payload);
        return JSON.parse(json);
    } catch {
        return null;
    }
}

/** =======================
 *  Connexion & rôles (à partir du JWT)
 *  ======================= */

/** Vrai si un token existe ET n'est pas expiré (claim "exp"). */
export function isConnected() {
    const token = getToken();
    if (!token) return false;
    const payload = parseJwt(token);
    if (!payload) return false;
    if (typeof payload.exp === 'number') {
        const now = Math.floor(Date.now() / 1000);
        return payload.exp > now;
    }
    // pas d'exp → on considère connecté si token présent
    return true;
}

/** Alias attendu par le Router (compat) */
export function isAuthenticated() {
    return isConnected();
}

/** Extrait un tableau de rôles depuis le token (claims courants) */
export function getRolesFromToken() {
    const token = getToken();
    const payload = parseJwt(token);
    if (!payload) return [];
    if (Array.isArray(payload.roles)) return payload.roles;
    if (typeof payload.roles === 'string') {
        return payload.roles.split(',').map(r => r.trim()).filter(Boolean);
    }
    if (Array.isArray(payload['roles[]'])) return payload['roles[]'];
    return [];
}

/** (optionnel) Mini user depuis le JWT si présent */
export function getUserFromToken() {
    const payload = parseJwt(getToken());
    if (!payload) return null;
    return {
        email: payload.email || null,
        prenom: payload.prenom || null,
        nom: payload.nom || null,
        roles: getRolesFromToken()
    };
}

/** Vérifie si l'utilisateur possède au moins un des rôles requis */
export function userHasRequired(required = []) {
    try {

        if (required.includes("AUTH")) {
            return isAuthenticated(); // alias de isConnected()
        }
        if (!Array.isArray(required) || required.length === 0) return true;

        // 1) Rôles issus du JWT
        const tokenRoles = getRolesFromToken();
        if (Array.isArray(tokenRoles) && tokenRoles.length > 0) {
            return required.some(r => tokenRoles.includes(r));
        }

        // 2) Fallback : rôles stockés en localStorage
        const stored = getRole(); // déjà un tableau []
        return required.some(r => stored.includes(r));
    } catch {
        return false;
    }
}

/** =======================
 *  fetch() avec Bearer auto
 *  ======================= */
export async function authFetch(url, options = {}) {
    const token = getToken();
    const headers = new Headers(options.headers || {});
    if (token) headers.set("Authorization", `Bearer ${token}`);
    headers.set("Accept", "application/json");
    return fetch(url, { ...options, headers });
}

/** =======================
 *  Helpers UI
 *  ======================= */
export function showAndHideElementsForRoles(currentRoles = []) {
    try {
        const els = document.querySelectorAll("[data-role],[data-show]");
        els.forEach(el => {
            // supporte data-role="ROLE_ADMIN"
            // ou data-show="ROLE_ADMIN|ROLE_CHAUFFEUR|connected|disconnected"
            const attr = el.getAttribute("data-role") || el.getAttribute("data-show") || "";
            const needed = attr.split(/[|,]/).map(s => s.trim()).filter(Boolean);

            // flags spéciaux
            if (needed.includes("connected")) {
                el.classList.toggle("d-none", !isConnected());
                return;
            }
            if (needed.includes("disconnected")) {
                el.classList.toggle("d-none", isConnected());
                return;
            }

            // si currentRoles non fourni, on tente depuis le JWT / storage
            const rolesToCheck = currentRoles.length ? currentRoles : (getRolesFromToken().length ? getRolesFromToken() : getRole());
            const visible = needed.length === 0 ? true : needed.some(r => rolesToCheck.includes(r));
            el.classList.toggle("d-none", !visible);
        });
    } catch { }
}

/** =======================
 *  Helpers divers (optionnels)
 *  ======================= */

/** Nettoyage complet (déconnexion) */
export function logout() {
    clearAuthCookies();
}

/** Raccourcis historiques (si tu en avais besoin) */
export function redirectTo(path = "/signin") {
    try {
        window.history.pushState({}, "", path);
        dispatchEvent(new PopStateEvent("popstate"));
    } catch { }
}
