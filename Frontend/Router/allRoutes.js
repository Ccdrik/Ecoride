// Frontend/Router/allRoutes.js
import Route from "./Route.js";

export const websiteName = "EcoRide";

export const allRoutes = [
    // Public
    new Route("/", "Accueil", "pages/home.html", [], "js/home-trajets.js"),
    new Route("/signin", "Connexion", "pages/auth/signin.html", [], "js/auth/signin.js"),
    new Route("/signup", "Inscription", "pages/auth/signup.html", [], "js/auth/signup.js"),
    new Route("/covoiturages", "Résultats", "pages/covoiturages.html", [], "js/covoiturages.js"),
    new Route("/contact", "Contact", "pages/contact.html", []),
    new Route("/mentionslegales", "Mentions légales", "pages/mentionslegales.html", []),

    // Connectés (peu importe le rôle) → utilise le flag "AUTH"
    new Route("/account", "Mon Compte", "pages/auth/account.html", ["AUTH"], "js/auth/account.js"),
    new Route("/editPassword", "Modifier mon mot de passe", "pages/auth/editPassword.html", ["AUTH"], "js/auth/editPassword.js"),

    // Chauffeur
    new Route("/creertrajet", "Créer un trajet", "pages/creertrajet.html", ["ROLE_CHAUFFEUR"], "js/creer-trajet.js"),
    new Route("/mestrajets", "Mes trajets", "pages/mestrajets.html", ["ROLE_CHAUFFEUR"], "js/mes-trajets.js"),
    new Route("/voiture", "Ajouter un véhicule", "pages/voiture.html", ["ROLE_CHAUFFEUR"], "js/voiture.js"),

    // Passager
    new Route("/reservations", "Mes réservations", "pages/reservations.html", ["ROLE_PASSAGER"], "js/reservations.js"),

    // Admin
    new Route("/admincreeruser", "Créer un utilisateur", "pages/admin/creer-user.html", ["ROLE_ADMIN"], "js/creer-user.js"),
    new Route("/administrateur", "Administration", "pages/administrateur.html", ["ROLE_ADMIN"], "js/administrateur.js"),

    // 404 en dernier
    new Route("/404", "Page introuvable", "pages/404.html", []),
];

// (inutile d'export default à la fois)
// export default allRoutes;
