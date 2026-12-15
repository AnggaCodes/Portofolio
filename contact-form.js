/* ==========================================================================
   contact-form.js
   Handles real-time validation and AJAX (Fetch) submission for the contact
   form, replacing the old page-reload + alert() flow.
   ========================================================================== */

const contactForm = document.getElementById("contactForm");

// Grab this once instead of re-querying the DOM every time we submit.
const submitBtn = document.getElementById("submitBtn");
const toastContainer = document.getElementById("toastContainer");

/* --------------------------------------------------------------------
   1. VALIDATION RULES
   Each rule is a small function that returns an error message string,
   or an empty string if the value is fine. Keeping them in one object
   makes it trivial to add/adjust a rule later without touching the
   logic that calls them.
   -------------------------------------------------------------------- */
const validators = {
  nama: (value) => {
    if (!value.trim()) return "Name is required.";
    if (value.trim().length < 3) return "Name must be at least 3 characters.";
    return "";
  },
  email: (value) => {
    if (!value.trim()) return "Email is required.";
    // Simple, good-enough pattern for client-side checking.
    // The real gatekeeper is always server-side (see simpan.php).
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(value.trim())) return "Enter a valid email address.";
    return "";
  },
  alamat: (value) => {
    if (!value.trim()) return "Address is required.";
    return "";
  },
  telepon: (value) => {
    if (!value.trim()) return "Phone number is required.";
    // Allow digits, spaces, +, and - so people can type "+62 812-3456-7890" naturally.
    const phonePattern = /^[0-9+\-\s]{8,15}$/;
    if (!phonePattern.test(value.trim())) return "Enter a valid phone number.";
    return "";
  },
  pesan: (value) => {
    if (!value.trim()) return "Message is required.";
    if (value.trim().length < 10) return "Message must be at least 10 characters.";
    return "";
  },
};

/* --------------------------------------------------------------------
   2. VALIDATE A SINGLE FIELD
   Shared by the "as you type" (real-time) handler and the final
   check on submit, so both paths always agree on what "valid" means.
   -------------------------------------------------------------------- */
function validateField(field) {
  const rule = validators[field.name];
  if (!rule) return true; // no rule defined for this field, treat as fine

  const errorMessage = rule(field.value);
  const errorEl = document.getElementById(`error-${field.name}`);

  if (errorMessage) {
    field.classList.add("invalid");
    field.classList.remove("valid");
    if (errorEl) errorEl.textContent = errorMessage;
    return false;
  }

  field.classList.remove("invalid");
  field.classList.add("valid");
  if (errorEl) errorEl.textContent = "";
  return true;
}

/* --------------------------------------------------------------------
   3. WIRE UP REAL-TIME VALIDATION
   "input" fires on every keystroke, giving instant feedback once a
   field has already been touched. We validate on "blur" first (when
   the user leaves the field) rather than immediately on the first
   keystroke, so we're not flashing "Name is required" red the moment
   someone clicks into an empty field.
   -------------------------------------------------------------------- */
const formFields = contactForm.querySelectorAll("input, textarea");

formFields.forEach((field) => {
  let hasBeenTouched = false;

  field.addEventListener("blur", () => {
    hasBeenTouched = true;
    validateField(field);
  });

  field.addEventListener("input", () => {
    if (hasBeenTouched) validateField(field);
  });
});

/* --------------------------------------------------------------------
   4. TOAST NOTIFICATIONS (replaces alert())
   -------------------------------------------------------------------- */
function showToast(type, title, message) {
  const toast = document.createElement("div");
  toast.className = `toast ${type}`; // "success" or "error", matches CSS
  toast.innerHTML = `
    <div class="toast-title">${title}</div>
    <div class="toast-message">${message}</div>
  `;

  toastContainer.appendChild(toast);

  // Trigger the slide-in animation. This has to happen on the next frame,
  // not immediately, or the browser collapses the "start" and "end" state
  // into one and the transition never plays.
  requestAnimationFrame(() => toast.classList.add("show"));

  // Auto-dismiss after 4 seconds.
  setTimeout(() => {
    toast.classList.remove("show");
    // Wait for the fade-out transition to finish before removing from DOM.
    setTimeout(() => toast.remove(), 350);
  }, 4000);
}

/* --------------------------------------------------------------------
   5. FORM SUBMISSION VIA FETCH
   -------------------------------------------------------------------- */
contactForm.addEventListener("submit", async (event) => {
  event.preventDefault(); // stop the normal full-page POST + reload

  // Run every field through validation one last time before sending.
  // A user could tab past a field fast enough to dodge the blur handler,
  // so this final pass is what actually gates submission.
  let isFormValid = true;
  formFields.forEach((field) => {
    if (!validateField(field)) isFormValid = false;
  });

  if (!isFormValid) {
    showToast("error", "Check your fields", "Some fields need your attention before sending.");
    return;
  }

  // Show a loading state so the user knows something is happening
  // (a request to the server usually isn't instant).
  submitBtn.classList.add("loading");
  submitBtn.disabled = true;

  try {
    const response = await fetch(contactForm.action, {
      method: "POST",
      body: new FormData(contactForm),
      headers: {
        // Tells simpan.php this is an AJAX call, so it should respond with
        // JSON instead of the old HTML+redirect script.
        "X-Requested-With": "XMLHttpRequest",
      },
    });

    const result = await response.json();

    if (result.success) {
      showToast("success", "Message sent!", result.message);
      contactForm.reset();
      // Clear the green "valid" borders now that the form is empty again.
      formFields.forEach((field) => field.classList.remove("valid", "invalid"));
    } else {
      showToast("error", "Something went wrong", result.message);
    }
  } catch (error) {
    // Network failure, server down, etc. — not the same as a validation error,
    // so it gets its own generic message.
    showToast("error", "Connection problem", "Please check your internet connection and try again.");
  } finally {
    submitBtn.classList.remove("loading");
    submitBtn.disabled = false;
  }
});
