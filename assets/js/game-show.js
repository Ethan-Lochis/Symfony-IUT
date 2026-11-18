document.addEventListener("DOMContentLoaded", () => {
    const container = document.getElementById("achievements-container");
    const btnCard = document.getElementById("btn-view-card");
    const btnList = document.getElementById("btn-view-list");

    if (container && btnCard && btnList) {
        const STORAGE_KEY = "compltd_achievement_view_mode";

        function setView(mode) {
            if (mode === "list") {
                container.classList.add("is-list-view");
                btnList.classList.add("active");
                btnCard.classList.remove("active");
                localStorage.setItem(STORAGE_KEY, "list");
            } else {
                container.classList.remove("is-list-view");
                btnCard.classList.add("active");
                btnList.classList.remove("active");
                localStorage.setItem(STORAGE_KEY, "card");
            }
        }

        // Charger la préférence sauvegardée
        const savedView = localStorage.getItem(STORAGE_KEY);
        if (savedView === "list") {
            setView("list");
        }

        btnCard.addEventListener("click", () => setView("card"));
        btnList.addEventListener("click", () => setView("list"));
    }

    // Gestion du retour vers la dernière page visitée
    const backBtn = document.getElementById("btn-back");
    if (backBtn) {
        const STORAGE_KEY_BACK = "compltd_last_visited_page";
        const ref = document.referrer;

        // Mémoriser la page précédente si elle vient du même site et n'est pas la page du jeu actuel
        if (ref && !ref.includes(window.location.pathname) && ref.startsWith(window.location.origin)) {
            sessionStorage.setItem(STORAGE_KEY_BACK, ref);
        }

        const savedBackUrl = sessionStorage.getItem(STORAGE_KEY_BACK);
        if (savedBackUrl) {
            backBtn.setAttribute("href", savedBackUrl);
        }

        backBtn.addEventListener("click", (e) => {
            if (savedBackUrl) {
                e.preventDefault();
                window.location.href = savedBackUrl;
            } else if (window.history.length > 1 && ref && ref.startsWith(window.location.origin)) {
                e.preventDefault();
                window.history.back();
            }
        });
    }
});
