const alertBox = document.getElementById("formAlert");
const list = document.getElementById("voluntaryList");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function addVoluntaryCard(data = {}) {
  const card = document.createElement("section");
  card.className = "form-card vol-card";
  card.innerHTML = `
        <div class="grid-row" style="grid-template-columns: 2.2fr 1.25fr 0.65fr; align-items: end;">
            <div class="field">
                <label>Name of Organization (Write in full)</label>
                <input type="text" class="vol-name" value="${data.organization_name || ""}" required>
            </div>
            <div class="field">
                <label>Inclusive Dates of Attendance</label>
                <div style="display:flex; align-items:center; gap:0.35rem;">
                    <input type="date" class="vol-from" value="${data.date_started || ""}" required>
                    <span style="font-weight:800;">-</span>
                    <input type="date" class="vol-to" value="${data.date_finished || ""}" title="Leave blank if ongoing">
                </div>
            </div>
            <div class="field">
                <label>Number of Hours</label>
                <input type="number" step="0.01" class="vol-hours" value="${data.number_of_hours ?? ""}" placeholder="0">
            </div>
        </div>

        <div class="grid-row cols-2" style="align-items: end;">
            <div class="field">
                <label>Address</label>
                <input type="text" class="vol-address" value="${data.organization_address || ""}">
            </div>
            <div class="field">
                <label>Position / Nature of Work</label>
                <input type="text" class="vol-nature" value="${data.nature_of_work || ""}">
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
  .getElementById("addVoluntaryBtn")
  .addEventListener("click", () => addVoluntaryCard());

function buildVoluntaryPayload() {
  const entries = Array.from(list.querySelectorAll(".vol-card")).map(
    (card) => ({
      organization_name: card.querySelector(".vol-name").value.trim(),
      organization_address: card.querySelector(".vol-address").value.trim(),
      date_started: card.querySelector(".vol-from").value,
      date_finished: card.querySelector(".vol-to").value,
      number_of_hours: card.querySelector(".vol-hours").value.trim(),
      nature_of_work: card.querySelector(".vol-nature").value.trim(),
    }),
  );
  return { entries };
}

async function saveVoluntary(goNext = false) {
  try {
    const res = await apiPost(
      "/pds/voluntary_work.php",
      buildVoluntaryPayload(),
    );
    if (res.success) {
      showAlert(res.message, true);
      if (goNext) {
        setTimeout(() => {
          window.location.href = "other-information.html";
        }, 600);
      }
    } else {
      showAlert(res.error || "Could not save Voluntary Work.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
}

document
  .getElementById("saveDraftBtn")
  .addEventListener("click", () => saveVoluntary(false));
document.getElementById("voluntaryForm").addEventListener("submit", (e) => {
  e.preventDefault();
  saveVoluntary(true);
});

(async function loadVoluntary() {
  try {
    const res = await apiGet("/pds/voluntary_work.php");
    if (res.success && Array.isArray(res.data) && res.data.length > 0) {
      res.data.forEach((row) => addVoluntaryCard(row));
    } else {
      addVoluntaryCard();
    }
  } catch (err) {
    addVoluntaryCard();
  }
})();
