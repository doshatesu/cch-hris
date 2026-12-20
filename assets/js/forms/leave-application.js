const alertBox = document.getElementById("formAlert");
const form = document.getElementById("leaveForm");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Default Date of Filing to today
document.getElementById("date_of_filing").value = new Date()
  .toISOString()
  .split("T")[0];

// Auto-fill Employee Name, Office, Position from DB/session
(async function loadEmployeeInfo() {
  try {
    const res = await apiGet("/forms/leave_application.php");
    if (res.success && res.employee) {
      document.getElementById("employee_name").value =
        res.employee.full_name || "";
      if (res.employee.office) {
        document.getElementById("office").value = res.employee.office;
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
    office: document.getElementById("office").value.trim(),
    position: document.getElementById("position").value.trim(),
    date_of_filing: document.getElementById("date_of_filing").value,
    type_of_leave: document.getElementById("type_of_leave").value,
    date_of_leave: document.getElementById("date_of_leave").value,
  };

  try {
    const res = await apiPost("/forms/leave_application.php", payload);
    if (res.success) {
      showAlert(res.message, true);
      document.getElementById("type_of_leave").value = "";
      document.getElementById("date_of_leave").value = "";
    } else {
      showAlert(res.error || "Could not submit leave application.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
});
