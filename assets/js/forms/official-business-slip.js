const alertBox = document.getElementById("formAlert");
const form = document.getElementById("obForm");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Auto-fill Employee Name, Office/Department, Position from DB/session
(async function loadEmployeeInfo() {
  try {
    const res = await apiGet("/forms/official_business_slip.php");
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
    purpose: document.getElementById("purpose").value.trim(),
    time_in: document.getElementById("time_in").value,
    time_out: document.getElementById("time_out").value,
    will_be_back: document.getElementById("will_be_back").value,
  };

  try {
    const res = await apiPost("/forms/official_business_slip.php", payload);
    if (res.success) {
      showAlert(res.message, true);
      document.getElementById("purpose").value = "";
      document.getElementById("time_in").value = "";
      document.getElementById("time_out").value = "";
      document.getElementById("will_be_back").value = "Yes";
    } else {
      showAlert(res.error || "Could not submit Official Business Slip.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
});
