// Várja meg, amíg a DOM teljesen betöltődik, mielőtt a szkriptet végrehajtja
// Ez biztosítja, hogy minden elem elérhető legyen a manipulációhoz

document.addEventListener("DOMContentLoaded", () => {
    // Hivatkozások megszerzése a DOM kulcselemeire
    const menuToggle = document.getElementById("menuToggle");
    const siteNav = document.getElementById("siteNav");
    const contactForm = document.getElementById("contactForm");
    const quoteForm = document.getElementById("quoteForm");
    const formMsg = document.getElementById("formMsg");
    const quoteMsg = document.getElementById("quoteMsg");

    // A mobil navigációs menü kapcsoló funkciójának kezelése
    if (menuToggle && siteNav) {
        // Funkció a navigációs menü nyitásához vagy zárásához
        const setNavOpen = (isOpen) => {
            siteNav.classList.toggle("nav-active", isOpen);// "nav-active" osztály hozzáadása vagy eltávolítása a navigációs elemhez
            menuToggle.setAttribute("aria-expanded", String(Boolean(isOpen)));// "aria-expanded" attribútum frissítése a menükapcsoló gombon
            menuToggle.classList.toggle("active", isOpen);// "active" osztály hozzáadása vagy eltávolítása a menükapcsoló gombhoz
        };

        // Kattintási eseményfigyelő hozzáadása a menükapcsoló gombhoz
        menuToggle.addEventListener("click", () => {
            const isExpanded = menuToggle.getAttribute("aria-expanded") === "true";// Jelenlegi állapot lekérése
            setNavOpen(!isExpanded);// Navigációs menü nyitása vagy zárása a jelenlegi állapot alapján
        });
        // Zárja be a navigációs menüt, amikor egy linkre kattintanak (kis képernyőkön)
        siteNav.querySelectorAll("a").forEach((link) => {
            link.addEventListener("click", () => {
                if (window.innerWidth <= 820) {
                    setNavOpen(false); // Navigációs menü zárása
                    document.querySelectorAll(".dropdown").forEach((item) => item.classList.remove("active"));
                }
            });
        });

        // A legördülő menü funkciójának kezelése kis képernyőkön
        const dropdownToggles = document.querySelectorAll(".dropdown > a");
        dropdownToggles.forEach((toggle) => {
            toggle.addEventListener("click", (event) => {
                if (window.innerWidth <= 820) {
                    const parentLi = toggle.parentElement;
                    const isActive = parentLi.classList.contains("active");

                    // Az első érintés megnyitja az almenüt; a második érintés követi a linket
                    if (!isActive) {
                        event.preventDefault();
                        parentLi.classList.add("active");
                    }
                }
            });
        });

        // Zárja be a navigációs menüt, amikor kívülre kattintanak (kis képernyőkön)
        document.addEventListener("click", (event) => {
            const clickedInsideNav = siteNav.contains(event.target);
            const clickedToggle = menuToggle.contains(event.target);

            if (!clickedInsideNav && !clickedToggle && window.innerWidth <= 820) {
                setNavOpen(false);
                document.querySelectorAll(".dropdown").forEach((item) => item.classList.remove("active"));
            }
        });
    }

    // Funkció az űrlapok érvényesítésére és megfelelő üzenetek megjelenítésére
    const validateForm = (form, messageElement, successText) => {
        if (!form || !messageElement) {
            return;
        }

        // Küldési eseményfigyelő hozzáadása az űrlaphoz
        form.addEventListener("submit", (event) => {
            event.preventDefault();

            // Ellenőrizze, hogy az űrlap érvényes-e
            if (!form.checkValidity()) {
                messageElement.textContent = "Kérlek, tölts ki minden kötelező mezőt megfelelően.";
                messageElement.style.color = "#ff7070"; // Hibajelzés megjelenítése piros színnel
                return;
            }

            // Sikerüzenet megjelenítése és az űrlap alaphelyzetbe állítása
            messageElement.textContent = successText;
            messageElement.style.color = "#5eead4"; // Sikerüzenet megjelenítése zöld színnel
            form.reset();
        });
    };

    // Az űrlap érvényesítése
    validateForm(
        contactForm,
        formMsg,
        "Köszönjük a visszajelzést! Az üzenetedet sikeresen rögzítettük."
    );

    // Az ajánlatkérő űrlap érvényesítése
    validateForm(
        quoteForm,
        quoteMsg,
        "Az ajánlatkérés sikeresen elküldve. Hamarosan felvesszük veled a kapcsolatot."
    );

    // "reveal" osztály hozzáadása az elemekhez animációkhoz
    const revealElements = document.querySelectorAll(
        ".hero-content, .hero-visual, .card, .material-card, .blog-card, .gallery-card, .product-card, .info-banner, .quote-form, .contact-form, .stat-card"
    );

    revealElements.forEach((element) => element.classList.add("reveal"));

    // IntersectionObserver használata az elemek megjelenítésére, amikor azok láthatóvá válnak
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("visible"); // "visible" osztály hozzáadása, amikor az elem látható
                    observer.unobserve(entry.target); // Az elem megfigyelésének leállítása
                }
            });
        },
        {
            threshold: 0.15 // Akkor aktiválódik, amikor az elem 15%-a látható
        }
    );

    // Az összes megjelenítendő elem megfigyelése
    revealElements.forEach((element) => observer.observe(element));
});

// Added blur effect to the hero background image on scroll
const heroSection = document.querySelector(".hero");

if (heroSection) {
    window.addEventListener("scroll", () => {
        const scrollPosition = window.scrollY;
        const blurValue = Math.min(scrollPosition / 50, 10); // Adjust blur intensity based on scroll position
        heroSection.style.filter = `blur(${blurValue}px)`;
    });
}
// FAQ szekció kezelése: csak egy kérdés lehet egyszerre nyitva
//Basics szekcio
document.querySelectorAll(".faq-question").forEach((btn) => {
                btn.addEventListener("click", () => {
                    const item = btn.closest(".faq-item");
                    const isOpen = item.classList.contains("open");

                    // Minden mást zárj be
                    document.querySelectorAll(".faq-item.open").forEach((openItem) => {
                        openItem.classList.remove("open");
                        openItem.querySelector(".faq-question").setAttribute("aria-expanded", "false");
                    });

                    // Ha nem volt nyitva, nyisd ki
                    if (!isOpen) {
                        item.classList.add("open");
                        btn.setAttribute("aria-expanded", "true");
                    }
                });
            });