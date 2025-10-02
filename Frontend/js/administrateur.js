import { getCookie, getRolesFromToken } from "./auth/auth.js";

// 🔧 Limiter la densité de pixels (évite les canvas géants sur écrans 4K / zoom élevé)
if (window.Chart && window.Chart.defaults) {
    window.Chart.defaults.devicePixelRatio = Math.min(window.devicePixelRatio || 1, 1.5);
}

const API_BASE = "http://127.0.0.1:8000";
const H = () => ({ Authorization: `Bearer ${getCookie("token")}` });

// ===== Helpers canvas =====
function normalizeCanvasSize(canvasId, h = 280) {
    const c = document.getElementById(canvasId);
    if (!c) return;
    const box = c.parentElement;
    const w = (box && box.clientWidth) ? box.clientWidth : 600;
    c.setAttribute("width", String(w));
    c.setAttribute("height", String(h));
}

function ensureBoxHeight(canvasId, h = 280) {
    const c = document.getElementById(canvasId);
    if (!c || !c.parentElement) return;
    const box = c.parentElement;
    if (!box.classList.contains("chart-box")) box.classList.add("chart-box");
    box.style.height = `${h}px`;
}

export default function initAdministrateurPage() {
    // === Vérif rôle ===
    const roles = getRolesFromToken?.() || (getCookie("role") ? [getCookie("role")] : []);
    const hasAdmin = roles.some(r => String(r).toUpperCase().includes("ROLE_ADMIN"));

    const root = document.getElementById("admin-root") || document.getElementById("main-page");

    if (!hasAdmin) {
        if (root) root.innerHTML = '<div class="alert alert-danger my-4">Accès refusé.</div>';
        return;
    }

    const token = getCookie("token");
    if (!token) {
        if (root) root.innerHTML = '<div class="alert alert-warning my-4">Veuillez vous connecter.</div>';
        return;
    }

    // === Sélecteurs DOM ===
    const tableBody = document.getElementById("admin-users-table");
    const paginationEl = document.getElementById("admin-pagination");
    const searchInput = document.getElementById("admin-search");
    const searchBtn = document.getElementById("admin-search-btn");
    const msg = document.getElementById("admin-msg");

    let state = { page: 1, pageSize: 10, search: "", lastCount: 0 };

    // === Helpers ===
    const showMsg = (text, type = "info") => {
        if (!msg) return;
        msg.className = `alert alert-${type}`;
        msg.textContent = text;
        msg.classList.remove("d-none");
        setTimeout(() => msg.classList.add("d-none"), 2500);
    };

    async function fetchUsers() {
        const url = new URL(`${API_BASE}/api/admin/users`);
        url.searchParams.set("page", state.page);
        url.searchParams.set("pageSize", state.pageSize);
        if (state.search) url.searchParams.set("search", state.search);

        const res = await fetch(url, { headers: H() });
        if (!res.ok) throw new Error("Erreur chargement utilisateurs");
        return res.json();
    }

    function renderUsers(payload) {
        const items = payload.items || [];
        state.lastCount = items.length;
        tableBody.innerHTML = "";

        if (!items.length) {
            tableBody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Aucun utilisateur</td></tr>';
            paginationEl.innerHTML = "";
            return;
        }

        for (const u of items) {
            const tr = document.createElement("tr");
            tr.innerHTML = `
                <td>${escapeHtml(u.username || u.email)}</td>
                <td>${escapeHtml(u.email)}</td>
                <td>${(u.roles || []).map((r) => r.replace("ROLE_", "")).join(", ") || "USER"}</td>
                <td><span class="badge ${u.actif ? "bg-success" : "bg-danger"}">${u.actif ? "Actif" : "Suspendu"}</span></td>
                <td>
                  <button class="btn btn-sm ${u.actif ? "btn-outline-danger" : "btn-outline-success"}"
                          data-id="${u.id}" data-action="${u.actif ? "suspend" : "activate"}">
                    ${u.actif ? "Suspendre" : "Activer"}
                  </button>
                </td>`;
            tableBody.appendChild(tr);
        }

        paginationEl.innerHTML = `
            <li class="page-item ${state.page === 1 ? "disabled" : ""}">
              <a class="page-link" href="#" data-page="prev">Précédent</a>
            </li>
            <li class="page-item active"><span class="page-link">Page ${state.page}</span></li>
            <li class="page-item ${state.lastCount < state.pageSize ? "disabled" : ""}">
              <a class="page-link" href="#" data-page="next">Suivant</a>
            </li>`;
    }

    async function toggleUserStatus(id, action) {
        const res = await fetch(`${API_BASE}/api/admin/users/${id}/${action}`, {
            method: "PATCH",
            headers: H()
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.message || "Erreur serveur");
    }

    function wireListEvents() {
        document.addEventListener("click", async (e) => {
            const btn = e.target.closest("button[data-action]");
            if (!btn) return;
            const id = btn.getAttribute("data-id");
            const action = btn.getAttribute("data-action");
            try {
                await toggleUserStatus(id, action);
                showMsg(action === "suspend" ? "Utilisateur suspendu" : "Utilisateur activé",
                    action === "suspend" ? "warning" : "success");
                loadUsers();
            } catch (err) {
                showMsg(err.message || "Erreur action", "danger");
            }
        });

        paginationEl.addEventListener("click", (e) => {
            const a = e.target.closest("[data-page]");
            if (!a) return;
            e.preventDefault();
            const dir = a.getAttribute("data-page");
            if (dir === "prev" && state.page > 1) state.page -= 1;
            if (dir === "next" && state.lastCount >= state.pageSize) state.page += 1;
            loadUsers();
        });

        if (searchBtn) {
            searchBtn.addEventListener("click", () => {
                state.page = 1;
                state.search = (searchInput?.value || "").trim();
                loadUsers();
            });
        }
    }

    // ======= STATISTIQUES =======
    let charts = { trajets: null, reservations: null };

    async function loadStats() {
        ensureBoxHeight("trajetsChart", 280);
        ensureBoxHeight("reservationsChart", 280);
        normalizeCanvasSize("trajetsChart", 280);
        normalizeCanvasSize("reservationsChart", 280);

        const res = await fetch(`${API_BASE}/api/admin/stats`, { headers: H() });
        if (!res.ok) return;
        const data = await res.json();

        // 1) Trajets par jour
        const ctx1 = document.getElementById("trajetsChart");
        if (ctx1) {
            charts.trajets?.destroy?.();
            const vals = data.trajets?.perDayLast7?.values || [];
            const maxVal = Math.max(0, ...vals);
            const suggested = maxVal > 0 ? Math.ceil(maxVal * 1.2) : 5;

            charts.trajets = new Chart(ctx1, {
                type: "line",
                data: {
                    labels: data.trajets?.perDayLast7?.labels || [],
                    datasets: [{ label: "Trajets", data: vals, tension: 0.25 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true, suggestedMax: suggested } }
                }
            });
            setTimeout(() => charts.trajets?.resize?.(), 0);

            const total7 = vals.reduce((a, b) => a + b, 0);
            const info = document.getElementById("trajetsTotals");
            if (info) info.textContent = `Total sur 7 jours : ${total7}`;
        }

        // 2) Réservations par statut
        const ctx2 = document.getElementById("reservationsChart");
        if (ctx2) {
            const labels = Object.keys(data.reservationsByStatus || {});
            const values = Object.values(data.reservationsByStatus || {});
            charts.reservations?.destroy?.();

            charts.reservations = new Chart(ctx2, {
                type: "doughnut",
                data: { labels, datasets: [{ label: "Réservations", data: values }] },
                options: { responsive: true, maintainAspectRatio: false }
            });
            setTimeout(() => charts.reservations?.resize?.(), 0);
        }

        // 3) Comptes créés / rôles
        const usersByRoleEl = document.getElementById("usersByRole");
        if (usersByRoleEl) {
            const r = data.users?.byRole || {};
            usersByRoleEl.innerHTML = `
                <li>Total comptes : <strong>${data.users?.total ?? 0}</strong></li>
                <li>Passagers : <strong>${r.ROLE_PASSAGER ?? 0}</strong></li>
                <li>Chauffeurs : <strong>${r.ROLE_CHAUFFEUR ?? 0}</strong></li>
                <li>Employés : <strong>${r.ROLE_EMPLOYE ?? 0}</strong></li>
                <li>Admins : <strong>${r.ROLE_ADMIN ?? 0}</strong></li>`;
        }

        // 4) Trajets par statut
        const trajetsByStatusEl = document.getElementById("trajetsByStatus");
        if (trajetsByStatusEl) {
            const t = data.trajets?.byStatus || {};
            trajetsByStatusEl.innerHTML = Object.keys(t).length
                ? Object.entries(t).map(([k, v]) => `<li>${escapeHtml(k)} : <strong>${v}</strong></li>`).join("")
                : "<li>Aucune donnée</li>";
        }
    }

    function loadUsers() {
        fetchUsers()
            .then(renderUsers)
            .catch(() => {
                tableBody.innerHTML = '<tr><td colspan="5" class="text-danger">Erreur de chargement.</td></tr>';
            });
    }

    function init() {
        wireListEvents();
        loadUsers();
        setTimeout(loadStats, 300);
    }

    init();
}

function escapeHtml(s) {
    return String(s || "").replace(/[&<>\"']/g, (c) =>
        ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c])
    );
}
