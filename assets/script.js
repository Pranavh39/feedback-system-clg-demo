/* ===============================
   GLOBAL HELPERS
================================ */

document.addEventListener("DOMContentLoaded", () => {
  initSmoothScroll();
  initCounters();
  initNavbarShadow();
  initRippleEffect();
});

/* ===============================
   SMOOTH SCROLL
================================ */
function initSmoothScroll() {
  document.querySelectorAll("a[href^='#']").forEach(anchor => {
    anchor.addEventListener("click", function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute("href"));
      if (target) {
        target.scrollIntoView({ behavior: "smooth" });
      }
    });
  });
}

/* ===============================
   NAVBAR SHADOW ON SCROLL
================================ */
function initNavbarShadow() {
  const navbar = document.querySelector(".navbar");
  if (!navbar) return;

  window.addEventListener("scroll", () => {
    if (window.scrollY > 10) {
      navbar.style.boxShadow = "0 8px 25px rgba(0,0,0,0.08)";
    } else {
      navbar.style.boxShadow = "none";
    }
  });
}

/* ===============================
   CSV FILE VALIDATION
================================ */
function validateCSV(inputId = "csvFile") {
  const fileInput = document.getElementById(inputId);
  if (!fileInput || !fileInput.value) {
    alert("Please select a CSV file");
    return false;
  }

  const fileName = fileInput.value.toLowerCase();
  if (!fileName.endsWith(".csv")) {
    alert("Only CSV files are allowed");
    fileInput.value = "";
    return false;
  }
  return true;
}

/* ===============================
   FILE UPLOAD FEEDBACK
================================ */
function showUploadStatus(message, type = "success") {
  const box = document.createElement("div");
  box.innerText = message;
  box.style.position = "fixed";
  box.style.bottom = "20px";
  box.style.right = "20px";
  box.style.padding = "12px 20px";
  box.style.borderRadius = "10px";
  box.style.color = "#fff";
  box.style.zIndex = "9999";
  box.style.background =
    type === "success"
      ? "linear-gradient(135deg,#7f3fff,#b98bff)"
      : "#ff4d4d";

  document.body.appendChild(box);

  setTimeout(() => box.remove(), 3000);
}

/* ===============================
   ANIMATED COUNTERS (STATS)
================================ */
function initCounters() {
  const counters = document.querySelectorAll(".stat h3");
  if (!counters.length) return;

  const speed = 200;

  counters.forEach(counter => {
    const updateCount = () => {
      const target = +counter.innerText;
      let count = 0;
      const inc = Math.ceil(target / speed);

      const interval = setInterval(() => {
        count += inc;
        if (count >= target) {
          counter.innerText = target;
          clearInterval(interval);
        } else {
          counter.innerText = count;
        }
      }, 20);
    };

    updateCount();
  });
}

/* ===============================
   BUTTON RIPPLE EFFECT
================================ */
function initRippleEffect() {
  document.querySelectorAll("button, .btn-primary").forEach(btn => {
    btn.addEventListener("click", function (e) {
      const ripple = document.createElement("span");
      ripple.classList.add("ripple");

      const rect = this.getBoundingClientRect();
      ripple.style.left = e.clientX - rect.left + "px";
      ripple.style.top = e.clientY - rect.top + "px";

      this.appendChild(ripple);

      setTimeout(() => ripple.remove(), 600);
    });
  });
}

/* ===============================
   FORM VALIDATION (LOGIN & FEEDBACK)
================================ */
function validateForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return true;

  let valid = true;

  form.querySelectorAll("input[required], select[required]").forEach(field => {
    if (!field.value.trim()) {
      field.style.borderColor = "red";
      valid = false;
    } else {
      field.style.borderColor = "#ddd";
    }
  });

  if (!valid) {
    alert("Please fill all required fields");
  }
  return valid;
}

/* ===============================
   FEEDBACK FORM HELPER
================================ */
function confirmFeedbackSubmit() {
  return confirm("Are you sure you want to submit feedback? This cannot be changed.");
}

/* ===============================
   DASHBOARD CARD HOVER ANIMATION
================================ */
document.addEventListener("mouseover", e => {
  const card = e.target.closest(".card, .dashboard-links a");
  if (card) {
    card.style.transform = "translateY(-6px)";
  }
});

document.addEventListener("mouseout", e => {
  const card = e.target.closest(".card, .dashboard-links a");
  if (card) {
    card.style.transform = "none";
  }
});

/* ===============================
   OPTIONAL DARK MODE (READY)
================================ */
function toggleDarkMode() {
  document.body.classList.toggle("dark-mode");
  localStorage.setItem(
    "theme",
    document.body.classList.contains("dark-mode") ? "dark" : "light"
  );
}

(function applySavedTheme() {
  if (localStorage.getItem("theme") === "dark") {
    document.body.classList.add("dark-mode");
  }
})();
