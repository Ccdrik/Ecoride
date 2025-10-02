// js/auth/account.js
import { authFetch, clearAuthCookies, getRole, showAndHideElementsForRoles } from "./auth.js";
import { navigateTo } from "../../Router.js"; // ⚠️ adapte le chemin si besoin

const BASE_URL = "http://127.0.0.1:8000";

export default async function initAccountPage() {
    const userInfoDiv = document.getElementById("user-info");
    if (!userInfoDiv) return;

    const show = (txt, type = "danger") => {
        userInfoDiv.innerHTML = `<div class="alert alert-${type} text-center">${txt}</div>`;
    };

    try {
        const res = await authFetch(`${BASE_URL}/api/me`, { method: "GET" });

        if (!res.ok) {
            if (res.status === 401) {
                // session expirée / token manquant → nettoyage + redirection SPA
                clearAuthCookies();
                show("Session invalide. Redirection vers la page de connexion…", "warning");
                setTimeout(() => navigateTo("/signin"), 600);
                return;
            }
            const txt = await res.text().catch(() => "");
            show(`Erreur: ${txt || res.status}`);
            return;
        }

        const me = await res.json();

        // Affichage
        userInfoDiv.innerHTML = `
      <div class="card p-3 shadow-sm">
        <h4 class="mb-3">👤 Profil utilisateur</h4>
        <p><strong>Nom :</strong> ${(me?.prenom ?? "")} ${(me?.nom ?? "")}</p>
        <p><strong>Email :</strong> ${me?.email ?? ""}</p>
        <p><strong>Rôles :</strong> ${Array.isArray(me?.roles) ? me.roles.join(", ") : ""}</p>
      </div>
    `;

        // Ajuster l’UI (boutons/menu) selon les rôles
        showAndHideElementsForRoles(me?.roles || getRole());
    } catch (e) {
        console.error("[account] Erreur:", e);
        show("Erreur réseau");
    }
}
