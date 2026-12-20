const alertBox = document.getElementById("formAlert");
const list = document.getElementById("ldList");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function addLdCard(data = {}) {
  const card = document.createElement("section");
  card.className = "form-card ld-card";
  card.innerHTML = `
        <div class="grid-row" style="grid-template-columns: 2.2fr 1.25fr 0.65fr; align-items: end;">
            <div class="field">
                <label>Title of Learning &amp; Development Interventions / Training Programs (Write in Full)</label>
                <input type="text" class="ld-title" value="${data.title_of_learning || ""}" required>
            </div>
            <div class="field">
                <label>Inclusive Dates of Attendance</label>
                <div style="display:flex; align-items:center; gap:0.35rem;">
                    <input type="date" class="ld-from" value="${data.date_started || ""}" required>
                    <span style="font-weight:800;">-</span>
                    <input type="date" class="ld-to" value="${data.date_finished || ""}" required>
                </div>
            </div>
            <div class="field">
                <label>Number of Hours</label>
                <input type="number" step="0.01" class="ld-hours" value="${data.number_of_hours ?? ""}" placeholder="0">
            </div>
        </div>

        <div class="grid-row cols-2" style="align-items: end;">
            <div class="field">
                <label>Type of L&amp;D (Managerial / Supervisory / Technical / etc.)</label>
                <input type="text" class="ld-type" value="${data.type_of_ld || ""}" placeholder="e.g., Technical">
            </div>
            <div class="field">
                <label>Conducted / Sponsored by (Write in full)</label>
                <input type="text" class="ld-sponsor" value="${data.sponsored_by || ""}">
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
  .getElementById("addLdBtn")
  .addEventListener("click", () => addLdCard());

function buildLdPayload() {
  const entries = Array.from(list.querySelectorAll(".ld-card")).map((card) => ({
    title_of_learning: card.querySelector(".ld-title").value.trim(),
    date_started: card.querySelector(".ld-from").value,
    date_finished: card.querySelector(".ld-to").value,
    number_of_hours: card.querySelector(".ld-hours").value.trim(),
    type_of_ld: card.querySelector(".ld-type").value.trim(),
    sponsored_by: card.querySelector(".ld-sponsor").value.trim(),
  }));
  return { entries };
}

async function saveLd(goNext = false) {
  try {
    const res = await apiPost(
      "/pds/learning_development.php",
      buildLdPayload(),
    );
    if (res.success) {
      showAlert(res.message, true);
      if (goNext) {
        setTimeout(() => {
          window.location.href = "index.html";
        }, 600);
      }
    } else {
      showAlert(res.error || "Could not save Learning & Development.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
}

document
  .getElementById("saveDraftBtn")
  .addEventListener("click", () => saveLd(false));
document.getElementById("ldForm").addEventListener("submit", (e) => {
  e.preventDefault();
  saveLd(true);
});

(async function loadLd() {
  try {
    const res = await apiGet("/pds/learning_development.php");
    if (res.success && Array.isArray(res.data) && res.data.length > 0) {
      res.data.forEach((row) => addLdCard(row));
    } else {
      addLdCard();
    }
  } catch (err) {
    addLdCard();
  }
})();
