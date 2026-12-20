const alertBox = document.getElementById("formAlert");
const list = document.getElementById("workExpList");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function addWorkCard(data = {}) {
  const gradeCombined = [data.salary_grade, data.step_increment]
    .filter(Boolean)
    .join("-");
  const card = document.createElement("section");
  card.className = "form-card work-card";
  card.innerHTML = `
        <div class="grid-row" style="grid-template-columns: 1.4fr 1.8fr 1.15fr; align-items: end;">
            <div class="field">
                <label>Position Title<br><span style="font-weight:500;">(Write in full / Do not abbreviate)</span></label>
                <input type="text" class="work-position" value="${data.position_title || ""}" required>
            </div>
            <div class="field">
                <label>Department / Agency / Office / Company<br><span style="font-weight:500;">(Write in full / Do not abbreviate)</span></label>
                <input type="text" class="work-dept" value="${data.department || ""}" required>
            </div>
            <div class="field">
                <label>Inclusive Dates</label>
                <div style="display:flex; align-items:center; gap:0.35rem;">
                    <input type="date" class="work-from" value="${data.date_started || ""}" required>
                    <span style="font-weight:800;">-</span>
                    <input type="date" class="work-to" value="${data.date_finished || ""}" title="Leave blank for Present">
                </div>
            </div>
        </div>

        <div class="grid-row" style="grid-template-columns: 0.7fr 1.5fr 0.95fr 0.75fr; align-items: end;">
            <div class="field">
                <label>Monthly Salary</label>
                <input type="number" step="0.01" class="work-salary" value="${data.monthly_salary ?? ""}" placeholder="0.00">
            </div>
            <div class="field">
                <label>Salary / Job / Pay Grade (if applicable) &amp; Step increment (Format “00-0”)</label>
                <input type="text" class="work-grade" value="${gradeCombined}" placeholder="e.g., 12-1">
            </div>
            <div class="field">
                <label>Status of Appointment</label>
                <input type="text" class="work-status" value="${data.status_of_appointment || ""}" placeholder="e.g., Permanent">
            </div>
            <div class="field">
                <label>Govt Service</label>
                <select class="work-govt">
                    <option value="Y" ${data.govt_service === "Y" ? "selected" : ""}>Y (Yes)</option>
                    <option value="N" ${data.govt_service !== "Y" ? "selected" : ""}>N (No)</option>
                </select>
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
  .getElementById("addWorkBtn")
  .addEventListener("click", () => addWorkCard());

function buildWorkPayload() {
  const entries = Array.from(list.querySelectorAll(".work-card")).map(
    (card) => ({
      position_title: card.querySelector(".work-position").value.trim(),
      department: card.querySelector(".work-dept").value.trim(),
      date_started: card.querySelector(".work-from").value,
      date_finished: card.querySelector(".work-to").value,
      monthly_salary: card.querySelector(".work-salary").value.trim(),
      salary_grade: card.querySelector(".work-grade").value.trim(),
      status_of_appointment: card.querySelector(".work-status").value.trim(),
      govt_service: card.querySelector(".work-govt").value,
    }),
  );
  return { entries };
}

async function saveWork(goNext = false) {
  try {
    const res = await apiPost("/pds/work_experience.php", buildWorkPayload());
    if (res.success) {
      showAlert(res.message, true);
      if (goNext) {
        setTimeout(() => {
          window.location.href = "learning-development.html";
        }, 600);
      }
    } else {
      showAlert(res.error || "Could not save Work Experience.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
}

document
  .getElementById("saveDraftBtn")
  .addEventListener("click", () => saveWork(false));
document.getElementById("workExpForm").addEventListener("submit", (e) => {
  e.preventDefault();
  saveWork(true);
});

(async function loadWork() {
  try {
    const res = await apiGet("/pds/work_experience.php");
    if (res.success && Array.isArray(res.data) && res.data.length > 0) {
      res.data.forEach((row) => addWorkCard(row));
    } else {
      addWorkCard();
    }
  } catch (err) {
    addWorkCard();
  }
})();
