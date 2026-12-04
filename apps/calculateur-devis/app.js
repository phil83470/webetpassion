document.addEventListener("DOMContentLoaded", function () {
    // 1. Gestion du menu Burger sur mobile
    const burgerBtn = document.getElementById("burgerBtn");
    const appNav = document.getElementById("appNav");

    if (burgerBtn && appNav) {
        burgerBtn.addEventListener("click", function () {
            const isOpen = appNav.classList.toggle("active");
            burgerBtn.setAttribute("aria-expanded", isOpen ? "true" : "false");
        });
    }

    // 2. Calculateur de devis en temps réel
    const selectTravaux = document.getElementById("type_travaux");
    const inputSurface = document.getElementById("surface_m2");
    const radiosEtat = document.querySelectorAll('input[name="etat_support"]');

    const surfaceValeur = document.getElementById("surfaceValeur");
    const prixTotalAffiche = document.getElementById("prixTotalAffiche");
    const fourchettePrix = document.getElementById("fourchettePrix");
    const recapPrestation = document.getElementById("recapPrestation");
    const recapSurface = document.getElementById("recapSurface");
    const recapEtat = document.getElementById("recapEtat");
    const inputEstimationCache = document.getElementById("estimation_calculee");

    function calculerDevis() {
        if (!selectTravaux || !inputSurface) return;
        const optionChoisie = selectTravaux.options[selectTravaux.selectedIndex];
        const prixMetreCarre = parseFloat(optionChoisie.getAttribute("data-prix")) || 0;
        const nomPrestation = optionChoisie.value;

        const surface = parseInt(inputSurface.value, 10) || 0;

        let coeffEtat = 1;
        let texteEtat = "";
        radiosEtat.forEach(function (radio) {
            if (radio.checked) {
                coeffEtat = parseFloat(radio.getAttribute("data-coeff")) || 1;
                texteEtat = radio.value;
            }
        });

        const total = Math.round(surface * prixMetreCarre * coeffEtat);
        const min = Math.round(total * 0.9);
        const max = Math.round(total * 1.1);

        if (surfaceValeur) surfaceValeur.textContent = surface;
        if (prixTotalAffiche) prixTotalAffiche.textContent = total.toLocaleString("fr-FR");
        if (fourchettePrix) {
            fourchettePrix.textContent = "Fourchette estimée : " + min.toLocaleString("fr-FR") + " € à " + max.toLocaleString("fr-FR") + " €";
        }
        if (recapPrestation) recapPrestation.textContent = nomPrestation;
        if (recapSurface) recapSurface.textContent = surface + " m²";
        if (recapEtat) recapEtat.textContent = texteEtat;
        if (inputEstimationCache) inputEstimationCache.value = total;
    }

    if (selectTravaux && inputSurface) {
        selectTravaux.addEventListener("change", calculerDevis);
        inputSurface.addEventListener("input", calculerDevis);
        radiosEtat.forEach(function (radio) {
            radio.addEventListener("change", calculerDevis);
        });
        calculerDevis();
    }

    // 3. Protection anti-double clic sur le formulaire d'estimation
    const devisForm = document.getElementById("devisForm");
    const submitBtn = document.getElementById("devisSubmitBtn");
    if (devisForm && submitBtn) {
        let isSubmitting = false;
        devisForm.addEventListener("submit", function (e) {
            if (isSubmitting) {
                e.preventDefault();
                return;
            }
            if (!devisForm.checkValidity()) {
                e.preventDefault();
                devisForm.reportValidity();
                return;
            }
            isSubmitting = true;
            submitBtn.disabled = true;
            submitBtn.textContent = "Envoi de l'estimation…";
        });
    }

    // 4. Enregistrement du Service Worker (PWA) et bouton d'installation mobile
    if ("serviceWorker" in navigator) {
        navigator.serviceWorker.register("sw.js").catch(function (err) {
            console.warn("Service Worker non actif en local :", err);
        });
    }

    let deferredPrompt;
    const installPwaBtn = document.getElementById("installPwaBtn");

    window.addEventListener("beforeinstallprompt", function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (installPwaBtn) {
            installPwaBtn.style.display = "inline-block";
        }
    });

    if (installPwaBtn) {
        installPwaBtn.addEventListener("click", function () {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then(function () {
                    deferredPrompt = null;
                    installPwaBtn.style.display = "none";
                });
            }
        });
    }
});
