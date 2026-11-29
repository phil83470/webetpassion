document.addEventListener("DOMContentLoaded", () => {
    // 0. Garantir l'affichage du logo Web & Passion sur les pages actuelles et futures du blog
    const brandLogo = document.querySelector(".brand-logo");
    if (brandLogo && !brandLogo.querySelector("img")) {
        const svg = brandLogo.querySelector("svg");
        if (svg) {
            const img = document.createElement("img");
            img.src = "../assets/logo-web-passion.webp";
            img.alt = "Logo Web & Passion";
            img.width = 44;
            img.height = 44;
            svg.replaceWith(img);
        }
    }

    // 0b. Garantir l'affichage du logo dans le footer sur les pages actuelles et futures du blog
    const footerInfo = document.querySelector(".footer-info");
    if (footerInfo && !footerInfo.querySelector("img")) {
        const firstP = footerInfo.querySelector("p");
        if (firstP && firstP.textContent.includes("Web & Passion")) {
            const link = document.createElement("a");
            link.href = "../index.html";
            link.className = "footer-brand";
            link.setAttribute("aria-label", "Retour à l'accueil Web & Passion");
            link.innerHTML =
                '<img src="../assets/logo-web-passion.webp" alt="Logo Web &amp; Passion" width="44" height="44" loading="lazy">' +
                '<span>Web <span class="accent">&amp;</span> Passion</span>';
            firstP.replaceWith(link);
        }
    }

    // 1. Gestion du menu burger sur mobile
    const burgerBtn = document.getElementById("burgerBtn");
    const mainNav = document.getElementById("mainNav");

    if (burgerBtn && mainNav) {
        burgerBtn.addEventListener("click", () => {
            const isExpanded = burgerBtn.getAttribute("aria-expanded") === "true";
            burgerBtn.setAttribute("aria-expanded", String(!isExpanded));
            mainNav.classList.toggle("is-open");
        });

        // Fermer le menu au clic sur un lien mobile
        mainNav.querySelectorAll("a").forEach((link) => {
            link.addEventListener("click", () => {
                burgerBtn.setAttribute("aria-expanded", "false");
                mainNav.classList.remove("is-open");
            });
        });
    }

    // 2. Barre de progression de lecture en haut de page
    const progressBar = document.getElementById("readingProgress");
    if (progressBar) {
        window.addEventListener("scroll", () => {
            const scrollTop = window.scrollY;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            const scrollPercent = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
            progressBar.style.width = `${Math.min(100, Math.max(0, scrollPercent))}%`;
        }, { passive: true });
    }
});
