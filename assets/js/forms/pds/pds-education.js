const alertBox = document.getElementById("formAlert");
const container = document.getElementById("educationCards");

const eduLevels = [
  { key: "Elementary", label: "ELEMENTARY" },
  { key: "Secondary", label: "SECONDARY" },
  { key: "Vocational", label: "VOCATIONAL / TRADE COURSE" },
  { key: "College", label: "COLLEGE" },
  { key: "Graduate Studies", label: "GRADUATE STUDIES" },
];

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function renderEducationCards() {
  container.innerHTML = eduLevels
    .map(
      (lvl) => `
        <section class="form-card" data-level="${lvl.key}">
            <div class="card-subhead">${lvl.label}</div>

            <div class="grid-row cols-2">
                <div class="field">
                    <label>Name of School (Write in full)</label>
                    <input type="text" class="edu-school" placeholder="School name">
                </div>
                <div class="field">
                    <label>Basic Educational Degree/Course (Write in full)</label>
                    <input type="text" class="edu-course" placeholder="Degree or course">
                </div>
            </div>

            <div class="grid-row" style="grid-template-columns: 1.1fr 0.7fr 1.6fr;">
                <div class="field">
                    <label>Period of Attendance</label>
                    <div style="display:flex; align-items:center; gap:0.4rem;">
                        <input type="text" class="edu-from" placeholder="From">
                        <span style="font-weight:800;">-</span>
                        <input type="text" class="edu-to" placeholder="To">
                    </div>
                </div>
                <div class="field">
                    <label>Year Graduated</label>
                    <input type="text" class="edu-grad" placeholder="e.g., 2026">
                </div>
                <div class="field">
                    <label>Highest Level / Units Earned (if not graduated)</label>
                    <input type="text" class="edu-units">
                </div>
            </div>

            <div class="grid-row" style="max-width: 50%;">
                <div class="field">
                    <label>Scholarship/Academic Honors Received</label>
                    <input type="text" class="edu-honors">
                </div>
            </div>
        </section>
    `,
    )
    .join("");
}

function buildEduPayload() {
  const entries = Array.from(container.querySelectorAll(".form-card")).map(
    (card) => ({
      level: card.dataset.level,
      school_name: card.querySelector(".edu-school").value.trim(),
      degree_course: card.querySelector(".edu-course").value.trim(),
      period_from: card.querySelector(".edu-from").value.trim(),
      period_to: card.querySelector(".edu-to").value.trim(),
      year_graduated: card.querySelector(".edu-grad").value.trim(),
      highest_level_units: card.querySelector(".edu-units").value.trim(),
      honors_received: card.querySelector(".edu-honors").value.trim(),
    }),
  );
  return { entries };
}

async function saveEducation(goNext = false) {
  try {
    const res = await apiPost(
      "/pds/educational_background.php",
      buildEduPayload(),
    );
    if (res.success) {
      showAlert(res.message, true);
      if (goNext) {
        setTimeout(() => {
          window.location.href = "civil-service-eligibility.html";
        }, 600);
      }
    } else {
      showAlert(res.error || "Could not save Educational Background.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
}

document
  .getElementById("saveDraftBtn")
  .addEventListener("click", () => saveEducation(false));
document.getElementById("educationForm").addEventListener("submit", (e) => {
  e.preventDefault();
  saveEducation(true);
});

renderEducationCards();

// Load existing data
(async function loadEducation() {
  try {
    const res = await apiGet("/pds/educational_background.php");
    if (!res.success || !Array.isArray(res.data)) return;

    res.data.forEach((row) => {
      const card = container.querySelector(
        `.form-card[data-level="${row.level}"]`,
      );
      if (!card) return;
      card.querySelector(".edu-school").value = row.school_name || "";
      card.querySelector(".edu-course").value = row.degree_course || "";
      card.querySelector(".edu-from").value = row.period_from || "";
      card.querySelector(".edu-to").value = row.period_to || "";
      card.querySelector(".edu-grad").value = row.year_graduated || "";
      card.querySelector(".edu-units").value = row.highest_level_units || "";
      card.querySelector(".edu-honors").value = row.honors_received || "";
    });
  } catch (err) {
    console.error("Load error:", err);
  }
})();
