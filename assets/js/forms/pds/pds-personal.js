const alertBox = document.getElementById("formAlert");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function joinAddress(ids) {
  return ids
    .map((id) => document.getElementById(id).value.trim())
    .filter(Boolean)
    .join(", ");
}

function buildPayload() {
  const citizens = Array.from(
    document.querySelectorAll('input[name="citizenship"]:checked'),
  )
    .map((el) => el.value)
    .join(", ");

  return {
    first_name: document.getElementById("first_name").value.trim(),
    middle_name: document.getElementById("middle_name").value.trim(),
    last_name: document.getElementById("last_name").value.trim(),
    name_extension: document.getElementById("name_extension").value.trim(),
    date_of_birth: document.getElementById("date_of_birth").value,
    place_of_birth: document.getElementById("place_of_birth").value.trim(),
    height_m: document.getElementById("height_m").value.trim(),
    weight_kg: document.getElementById("weight_kg").value.trim(),
    blood_type: document.getElementById("blood_type").value.trim(),
    sex_at_birth: document.getElementById("sex_at_birth").value,
    civil_status: document.getElementById("civil_status").value,
    philhealth_no: document.getElementById("philhealth_no").value.trim(),
    philsys_no: document.getElementById("philsys_no").value.trim(),
    tin_no: document.getElementById("tin_no").value.trim(),
    agency_employee_no: document
      .getElementById("agency_employee_no")
      .value.trim(),
    umid_id_no: document.getElementById("umid_id_no").value.trim(),
    pagibig_id_no: document.getElementById("pagibig_id_no").value.trim(),
    citizenship: document.getElementById("citizenship").value.trim(),
    residential_address: joinAddress([
      "res_house",
      "res_street",
      "res_subdivision",
      "res_brgy",
      "res_city",
      "res_prov",
    ]),
    permanent_address: joinAddress([
      "perm_house",
      "perm_street",
      "perm_subdivision",
      "perm_brgy",
      "perm_city",
      "perm_prov",
    ]),
    telephone_no: document.getElementById("telephone_no").value.trim(),
    mobile_no: document.getElementById("mobile_no").value.trim(),
    email_address: document.getElementById("email_address").value.trim(),
  };
}

async function savePersonal(goNext = false) {
  try {
    const res = await apiPost("/pds/personal_info.php", buildPayload());
    if (res.success) {
      showAlert(res.message, true);
      if (goNext) {
        setTimeout(() => {
          window.location.href = "family-background.html";
        }, 600);
      }
    } else {
      showAlert(res.error || "Could not save Personal Information.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
}

document
  .getElementById("saveDraftBtn")
  .addEventListener("click", () => savePersonal(false));
document.getElementById("personalInfoForm").addEventListener("submit", (e) => {
  e.preventDefault();
  savePersonal(true);
});

// Pre-fill existing data on load
(async function loadPersonal() {
  try {
    const res = await apiGet("/pds/personal_info.php");
    if (!res.success || !res.data) return;
    const d = res.data;
    Object.keys(d).forEach((key) => {
      const el = document.getElementById(key);
      if (el && d[key] !== null) el.value = d[key];
    });
  } catch (err) {
    console.error("Load error:", err);
  }
})();
