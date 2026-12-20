const alertBox = document.getElementById("formAlert");
const list = document.getElementById("eligibilityList");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function addEligibilityCard(data = {}) {
  const card = document.createElement("section");
  card.className = "form-card elig-card";
  card.innerHTML = `
        <div class="grid-row" style="grid-template-columns: 2.2fr 0.7fr 1.1fr;">
            <div class="field">
                <label>CAREER SERVICE / RA 1080 (BOARD / BAR) UNDER SPECIAL LAWS / CES / CSEE / BARANGAY ELIGIBILITY / DRIVER'S LICENSE</label>
                <input type="text" class="elig-service" value="${data.career_service || ""}">
            </div>
            <div class="field">
                <label>RATING (If Applicable)</label>
                <input type="text" class="elig-rating" value="${data.rating || ""}">
            </div>
            <div class="field">
                <label>DATE OF EXAMINATION / CONFERMENT</label>
                <input type="date" class="elig-date" value="${data.date_of_exam || ""}">
            </div>
        </div>

        <div class="grid-row" style="grid-template-columns: 2.2fr 1fr 1fr; align-items: end;">
            <div class="field">
                <label>PLACE OF EXAMINATION / CONFERMENT</label>
                <input type="text" class="elig-place" value="${data.place_of_exam || ""}">
            </div>
            <div class="field">
                <label style="text-align:center;">LICENSE (if applicable) — NUMBER</label>
                <input type="text" class="elig-license" value="${data.license_no || ""}">
            </div>
            <div class="field">
                <label>Date of Validity</label>
                <input type="date" class="elig-validity" value="${data.license_validity || ""}">
            </div>
        </div>

        <div style="display:flex; justify-content:flex-end; margin-top:0.75rem;">
            <button type="button" class="btn-remove-child">Remove</button>
        </div>
    `;
  card
    .querySelector(".btn-remove-child")
    .addEventListener("click", () => card.remove());
  list.appendChild(card);
}

document
  .getElementById("addEligBtn")
  .addEventListener("click", () => addEligibilityCard());

function buildEligPayload() {
  const entries = Array.from(list.querySelectorAll(".elig-card")).map(
    (card) => ({
      career_service: card.querySelector(".elig-service").value.trim(),
      rating: card.querySelector(".elig-rating").value.trim(),
      date_of_exam: card.querySelector(".elig-date").value,
      place_of_exam: card.querySelector(".elig-place").value.trim(),
      license_no: card.querySelector(".elig-license").value.trim(),
      license_validity: card.querySelector(".elig-validity").value,
    }),
  );
  return { entries };
}

async function saveEligibility(goNext = false) {
  try {
    const res = await apiPost(
      "/pds/civil_service_eligibility.php",
      buildEligPayload(),
    );
    if (res.success) {
      showAlert(res.message, true);
      if (goNext) {
        setTimeout(() => {
          window.location.href = "index.html";
        }, 600);
      }
    } else {
      showAlert(
        res.error || "Could not save Civil Service Eligibility.",
        false,
      );
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
}

document
  .getElementById("saveDraftBtn")
  .addEventListener("click", () => saveEligibility(false));
document.getElementById("eligibilityForm").addEventListener("submit", (e) => {
  e.preventDefault();
  saveEligibility(true);
});

// Load existing data
(async function loadEligibility() {
  try {
    const res = await apiGet("/pds/civil_service_eligibility.php");
    if (res.success && Array.isArray(res.data) && res.data.length > 0) {
      res.data.forEach((row) => addEligibilityCard(row));
    } else {
      addEligibilityCard();
    }
  } catch (err) {
    addEligibilityCard();
  }
})();
