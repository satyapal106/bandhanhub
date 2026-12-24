// ===============================
// Mobile Menu
// ===============================

const mobileMenuBtn = document.getElementById("mobileMenuBtn");
const closeMobileMenu = document.getElementById("closeMobileMenu");
const mobileMenu = document.getElementById("mobileMenu");
const mobileOverlay = document.getElementById("mobileOverlay");

function openMenu() {
    if (!mobileMenu || !mobileOverlay) return;

    mobileMenu.classList.add("open");
    mobileOverlay.classList.remove("hidden");
    document.body.style.overflow = "hidden";
}

function closeMenu() {
    if (!mobileMenu || !mobileOverlay) return;

    mobileMenu.classList.remove("open");
    mobileOverlay.classList.add("hidden");
    document.body.style.overflow = "";
}

if (mobileMenuBtn) {
    mobileMenuBtn.addEventListener("click", openMenu);
}

if (closeMobileMenu) {
    closeMobileMenu.addEventListener("click", closeMenu);
}

if (mobileOverlay) {
    mobileOverlay.addEventListener("click", closeMenu);
}

document.querySelectorAll("#mobileMenu a").forEach((link) => {
    link.addEventListener("click", closeMenu);
});

// ===============================
// Navbar Scroll Effect
// ===============================

const navbar = document.getElementById("navbar");

if (navbar) {
    window.addEventListener("scroll", () => {
        if (window.scrollY > 50) {
            navbar.classList.add("shadow-lg");
            navbar.style.background = "rgba(255,255,255,0.98)";
        } else {
            navbar.classList.remove("shadow-lg");
            navbar.style.background = "rgba(255,255,255,0.95)";
        }
    });
}

// ===============================
// Back To Top
// ===============================

const backToTop = document.getElementById("backToTop");

if (backToTop) {
    window.addEventListener("scroll", () => {
        if (window.scrollY > 500) {
            backToTop.classList.remove("opacity-0", "pointer-events-none");
            backToTop.classList.add("opacity-100");
        } else {
            backToTop.classList.add("opacity-0", "pointer-events-none");
            backToTop.classList.remove("opacity-100");
        }
    });

    backToTop.addEventListener("click", () => {
        window.scrollTo({
            top: 0,
            behavior: "smooth",
        });
    });
}

// ===============================
// Counter Animation
// ===============================

function animateCounters() {
    const counters = document.querySelectorAll("[data-count]");

    counters.forEach((counter) => {
        const target = parseInt(counter.getAttribute("data-count"));
        const duration = 2000;
        const startTime = performance.now();

        function update(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);

            // easeOutCubic
            const eased = 1 - Math.pow(1 - progress, 3);

            const current = Math.floor(eased * target);

            if (target >= 1000000) {
                counter.textContent = (current / 1000000).toFixed(1) + "M+";
            } else if (target >= 1000) {
                counter.textContent = Math.floor(current / 1000) + "K+";
            } else {
                counter.textContent = current + "%";
            }

            if (progress < 1) {
                requestAnimationFrame(update);
            } else {
                if (target >= 1000000) {
                    counter.textContent = (target / 1000000).toFixed(0) + "M+";
                } else if (target >= 1000) {
                    counter.textContent = target / 1000 + "K+";
                } else {
                    counter.textContent = target + "%";
                }
            }
        }

        requestAnimationFrame(update);
    });
}

// ===============================
// Section Reveal Animation
// ===============================

const observerOptions = {
    threshold: 0.1,
    rootMargin: "0px 0px -50px 0px",
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add("visible");

            // Counter Animation
            if (entry.target.querySelector("[data-count]")) {
                animateCounters();
            }

            observer.unobserve(entry.target);
        }
    });
}, observerOptions);

document
    .querySelectorAll(".section-reveal, .animate-fadeInUp, .animate-fadeIn")
    .forEach((el) => observer.observe(el));



// ===============================
// Newsletter Form
// ===============================

const newsletterForm = document.getElementById("newsletterForm");

if (newsletterForm) {
    newsletterForm.addEventListener("submit", function (e) {
        e.preventDefault();

        const btn = this.querySelector("button");

        if (!btn) return;

        const originalText = btn.textContent;

        btn.textContent = "✓ Subscribed!";
        btn.style.background = "#22c55e";
        btn.style.color = "white";

        setTimeout(() => {
            btn.textContent = originalText;
            btn.style.background = "";
            btn.style.color = "";

            this.reset();
        }, 2500);
    });
}

// ===============================
// Smooth Scroll
// ===============================

document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
        const href = this.getAttribute("href");

        if (!href || href === "#") return;

        const target = document.querySelector(href);

        if (target) {
            e.preventDefault();

            const offset = 80;

            const top =
                target.getBoundingClientRect().top +
                window.pageYOffset -
                offset;

            window.scrollTo({
                top,
                behavior: "smooth",
            });
        }
    });
});

// ===============================
// Stats Section Observer
// ===============================

const statsSection = document.querySelector("[data-count]");

if (statsSection) {
    const statsObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animateCounters();

                    statsObserver.unobserve(entry.target);
                }
            });
        },

        {
            threshold: 0.3,
        },
    );

    const section = statsSection.closest("section");

    if (section) {
        statsObserver.observe(section);
    }
}
