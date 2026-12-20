const alertBox = document.getElementById("formAlert");
const form = document.getElementById("ctoForm");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Auto-fill Employee Name, Office/Department, Position from DB/session
(async function loadEmployeeInfo() {
  try {
    const res = await apiGet("/forms/compensatory_time_off.php");
    if (res.success && res.employee) {
      document.getElementById("employee_name").value =
        res.employee.full_name || "";
      if (res.employee.dept_section) {
        document.getElementById("dept_section").value =
          res.employee.dept_section;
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
    dept_section: document.getElementById("dept_section").value.trim(),
    position: document.getElementById("position").value.trim(),
    date_of_duty: document.getElementById("date_of_duty").value,
    change_to_date: document.getElementById("change_to_date").value,
    no_of_hours: document.getElementById("no_of_hours").value.trim(),
  };

  try {
    const res = await apiPost("/forms/compensatory_time_off.php", payload);
    if (res.success) {
      showAlert(res.message, true);
      document.getElementById("date_of_duty").value = "";
      document.getElementById("change_to_date").value = "";
      document.getElementById("no_of_hours").value = "";
    } else {
      showAlert(
        res.error || "Could not submit Compensatory Time Off request.",
        false,
      );
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
});
