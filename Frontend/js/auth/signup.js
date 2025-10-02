
import { navigateTo } from "../../Router.js";
import { showLoader, hideLoader } from "../loader.js";

const BASE_URL = "http://127.0.0.1:8000";

const RGX = {
    name: /^[A-Za-zÀ-ÖØ-öø-ÿ' -]{2,60}$/,                           // nom/prénom
    pseudo: /^[A-Za-zÀ-ÖØ-öø-ÿ0-9_.-]{3,16}$/,                      // 3-16, lettres/chiffres/._-
    email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/i,                        // email
    password: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\w\s]).{8,72}$/ // 8-72, 1 maj, 1 min, 1 chiffre, 1 symbole
};

export default function initSignupPage() {
    console.log("[signup] init");

    const form = document.getElementById("signup-form");
    const emailInput = document.getElementById("EmailInput");
    const pseudoInput = document.getElementById("PseudoInput");
    const passInput = document.getElementById("PasswordInput");
    const confirmInput = document.getElementById("ConfirmInput");
    const roleSelect = document.getElementById("RoleSelect");
    const btnSignup = document.getElementById("btnSignup");
    const messageDiv = document.getElementById("signup-message");

    const nomInput = document.getElementById("NomInput");
    const prenomInput = document.getElementById("PrenomInput");

    if (!form || !emailInput || !pseudoInput || !passInput || !confirmInput || !roleSelect || !btnSignup) {
        console.error("[signup] ❌ éléments manquants dans le HTML");
        return;
    }

    const showMessage = (text, type = "info") => {
        if (!messageDiv) return;
        messageDiv.className = `alert alert-${type} text-center`;
        messageDiv.textContent = text;
        messageDiv.classList.remove("d-none");
    };

    const setValidity = (inputEl, isValid, invalidMsg = "") => {
        const feedback = inputEl?.nextElementSibling; // <div class="invalid-feedback"> juste après l’input
        if (!inputEl) return;
        if (isValid) {
            inputEl.classList.remove("is-invalid");
            inputEl.classList.add("is-valid");
            if (feedback) feedback.textContent = "";
        } else {
            inputEl.classList.remove("is-valid");
            inputEl.classList.add("is-invalid");
            if (feedback && invalidMsg) feedback.textContent = invalidMsg;
        }
    };

    const checks = {
        nom: () => (nomInput ? RGX.name.test(nomInput.value.trim()) : true),
        prenom: () => (prenomInput ? RGX.name.test(prenomInput.value.trim()) : true),
        pseudo: () => RGX.pseudo.test(pseudoInput.value.trim()),
        email: () => RGX.email.test(emailInput.value.trim()),
        password: () => RGX.password.test(passInput.value),
        confirm: () => confirmInput.value === passInput.value && confirmInput.value.length > 0,
        role: () => !!roleSelect.value
    };

    if (nomInput) nomInput.addEventListener("input", () => setValidity(nomInput, checks.nom(), "Le nom doit contenir au moins 2 lettres."));
    if (prenomInput) prenomInput.addEventListener("input", () => setValidity(prenomInput, checks.prenom(), "Le prénom doit contenir au moins 2 lettres."));
    pseudoInput.addEventListener("input", () => setValidity(pseudoInput, checks.pseudo(), "3-16 caractères : lettres, chiffres, . _ -"));
    emailInput.addEventListener("input", () => setValidity(emailInput, checks.email(), "Adresse email invalide."));
    passInput.addEventListener("input", () => setValidity(passInput, checks.password(), "8+ caractères, 1 maj, 1 min, 1 chiffre, 1 symbole."));
    confirmInput.addEventListener("input", () => setValidity(confirmInput, checks.confirm(), "Les mots de passe ne correspondent pas."));
    roleSelect.addEventListener("change", () => setValidity(roleSelect, checks.role(), "Veuillez choisir un rôle."));

    // ⚠️ Un seul listener submit
    form.addEventListener("submit", async (e) => {
        e.preventDefault();

        // 1) Valide tous les champs
        const v = {
            nom: checks.nom(),
            prenom: checks.prenom(),
            pseudo: checks.pseudo(),
            email: checks.email(),
            password: checks.password(),
            confirm: checks.confirm(),
            role: checks.role()
        };

        if (nomInput) setValidity(nomInput, v.nom, "Le nom doit contenir au moins 2 lettres.");
        if (prenomInput) setValidity(prenomInput, v.prenom, "Le prénom doit contenir au moins 2 lettres.");
        setValidity(pseudoInput, v.pseudo, "3-16 caractères : lettres, chiffres, . _ -");
        setValidity(emailInput, v.email, "Adresse email invalide.");
        setValidity(passInput, v.password, "8+ caractères, 1 maj, 1 min, 1 chiffre, 1 symbole.");
        setValidity(confirmInput, v.confirm, "Les mots de passe ne correspondent pas.");
        setValidity(roleSelect, v.role, "Veuillez choisir un rôle.");

        const allOk = Object.values(v).every(Boolean);
        if (!allOk) {
            showMessage("Merci de corriger les champs en rouge.", "danger");
            return;
        }

        // 2) Prépare correctement les rôles
        const roles = roleSelect.value.includes(",")
            ? roleSelect.value.split(",").map(s => s.trim())
            : [roleSelect.value];

        // 3) Envoi API
        showLoader();
        btnSignup.disabled = true;
        showMessage("Inscription en cours…", "info");

        try {
            const res = await fetch(`${BASE_URL}/api/signup`, {
                method: "POST",
                headers: { "Content-Type": "application/json", "Accept": "application/json" },
                body: JSON.stringify({
                    email: emailInput.value.trim(),
                    pseudo: pseudoInput.value.trim(),
                    password: passInput.value,
                    ...(nomInput ? { nom: nomInput.value.trim() } : {}),
                    ...(prenomInput ? { prenom: prenomInput.value.trim() } : {}),
                    roles // ✅ on envoie le tableau correct
                }),
            });

            if (!res.ok) {
                const txt = await res.text().catch(() => "");
                showMessage(txt || "Erreur lors de l’inscription.", "danger");
                return;
            }

            showMessage("Inscription réussie ✅ Redirection…", "success");
            setTimeout(() => navigateTo("/signin"), 600);

        } catch (err) {
            console.error("[signup] Erreur:", err);
            showMessage("Erreur réseau lors de l’inscription.", "danger");
        } finally {
            hideLoader();
            btnSignup.disabled = false;
        }
    });
}
