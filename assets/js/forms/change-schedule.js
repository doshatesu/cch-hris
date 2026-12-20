const alertBox = document.getElementById("formAlert");
const form = document.getElementById("changeScheduleForm");
const timeFromEl = document.getElementById("time_from");
const timeToEl = document.getElementById("time_to");
const totalHoursEl = document.getElementById("total_hours");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Auto-calculate total hours when From & To are selected
function calcTotalHours() {
  const fromVal = timeFromEl.value;
  const toVal = timeToEl.value;
  if (!fromVal || !toVal) return;

  const [fh, fm] = fromVal.split(":").map(Number);
  const [th, tm] = toVal.split(":").map(Number);

  let startMins = fh * 60 + fm;
  let endMins = th * 60 + tm;

  // Handle overnight shifts (e.g., 22:00 to 06:00)
  if (endMins < startMins) {
    endMins += 24 * 60;
  }

  const diffHours = (endMins - startMins) / 60;
  if (diffHours > 0) {
    totalHoursEl.value = diffHours.toFixed(2);
  }
}

timeFromEl.addEventListener("change", calcTotalHours);
timeToEl.addEventListener("change", calcTotalHours);

// Auto-fill Employee Name, Department, Position from DB/session
(async function loadEmployeeInfo() {
  try {
    const res = await apiGet("/forms/change_schedule.php");
    if (res.success && res.employee) {
      document.getElementById("employee_name").value =
        res.employee.full_name || "";
      if (res.employee.department) {
        document.getElementById("department").value = res.employee.department;
      }
      if (res.employee.position) {
        document.getElementById("position").value = res.employee.position;
      }
    }
  } catch (err) {
    console.error("Failed to load employee info:", err);
  }
})();

// Submit form as JSON using apiPost
form.addEventListener("submit", async (e) => {
  e.preventDefault();

  const payload = {
    department: document.getElementById("department").value.trim(),
    position: document.getElementById("position").value.trim(),
    date_of_change: document.getElementById("date_of_change").value,
    time_from: timeFromEl.value,
    time_to: timeToEl.value,
    total_hours: totalHoursEl.value.trim(),
  };

  try {
    const res = await apiPost("/forms/change_schedule.php", payload);
    if (res.success) {
      showAlert(res.message, true);
      document.getElementById("date_of_change").value = "";
      timeFromEl.value = "";
      timeToEl.value = "";
      totalHoursEl.value = "";
    } else {
      showAlert(
        res.error || "Could not submit Change Schedule request.",
        false,
      );
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
});
