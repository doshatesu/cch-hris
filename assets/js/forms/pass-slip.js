const alertBox = document.getElementById("formAlert");
const form = document.getElementById("passSlipForm");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Auto-fill Employee Name, Office/Department, Position from DB/session
(async function loadEmployeeInfo() {
  try {
    const res = await apiGet("/forms/pass_slip.php");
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
    reason: document.getElementById("reason").value.trim(),
    time_out: document.getElementById("time_out").value,
    arrival: document.getElementById("arrival").value,
    return_status: document.getElementById("return_status").value,
  };

  try {
    const res = await apiPost("/forms/pass_slip.php", payload);
    if (res.success) {
      showAlert(res.message, true);
      document.getElementById("reason").value = "";
      document.getElementById("time_out").value = "";
      document.getElementById("arrival").value = "";
      document.getElementById("return_status").value = "Will Be Back";
    } else {
      showAlert(res.error || "Could not submit Pass Slip.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
});
