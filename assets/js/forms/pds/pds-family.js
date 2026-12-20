const alertBox = document.getElementById("formAlert");
const childrenList = document.getElementById("childrenList");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

function addChildRow(name = "", dob = "") {
  const row = document.createElement("div");
  row.className = "grid-row cols-child";
  row.innerHTML = `
        <div class="field">
            <label>Full Name</label>
            <input type="text" class="child-name" value="${name}">
        </div>
        <div class="field">
            <label>Date of Birth</label>
            <input type="date" class="child-dob" value="${dob || ""}">
        </div>
        <button type="button" class="btn-remove-child">Remove</button>
    `;
  row
    .querySelector(".btn-remove-child")
    .addEventListener("click", () => row.remove());
  childrenList.appendChild(row);
}

document
  .getElementById("addChildBtn")
  .addEventListener("click", () => addChildRow());

function buildFamilyPayload() {
  const children = Array.from(childrenList.querySelectorAll(".cols-child"))
    .map((row) => ({
      full_name: row.querySelector(".child-name").value.trim(),
      date_of_birth: row.querySelector(".child-dob").value,
    }))
    .filter((c) => c.full_name !== "");

  return {
    spouse_surname: document.getElementById("spouse_surname").value.trim(),
    spouse_first_name: document
      .getElementById("spouse_first_name")
      .value.trim(),
    spouse_middle_name: document
      .getElementById("spouse_middle_name")
      .value.trim(),
    spouse_name_extension: document
      .getElementById("spouse_name_extension")
      .value.trim(),
    spouse_occupation: document
      .getElementById("spouse_occupation")
      .value.trim(),
    spouse_employer: document.getElementById("spouse_employer").value.trim(),
    spouse_business_addr: document
      .getElementById("spouse_business_addr")
      .value.trim(),
    spouse_contact_no: document
      .getElementById("spouse_contact_no")
      .value.trim(),
    father_surname: document.getElementById("father_surname").value.trim(),
    father_first_name: document
      .getElementById("father_first_name")
      .value.trim(),
    father_middle_name: document
      .getElementById("father_middle_name")
      .value.trim(),
    father_name_extension: document
      .getElementById("father_name_extension")
      .value.trim(),
    mother_surname: document.getElementById("mother_surname").value.trim(),
    mother_first_name: document
      .getElementById("mother_first_name")
      .value.trim(),
    mother_middle_name: document
      .getElementById("mother_middle_name")
      .value.trim(),
    children,
  };
}

async function saveFamily(goNext = false) {
  try {
    const res = await apiPost(
      "/pds/family_background.php",
      buildFamilyPayload(),
    );
    if (res.success) {
      showAlert(res.message, true);
      if (goNext) {
        setTimeout(() => {
          window.location.href = "index.html";
        }, 600);
      }
    } else {
      showAlert(res.error || "Could not save Family Background.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
}

document
  .getElementById("saveDraftBtn")
  .addEventListener("click", () => saveFamily(false));
document.getElementById("familyForm").addEventListener("submit", (e) => {
  e.preventDefault();
  saveFamily(true);
});

// Pre-fill existing family & children on load
(async function loadFamily() {
  try {
    const res = await apiGet("/pds/family_background.php");
    if (res.success && res.family) {
      Object.keys(res.family).forEach((key) => {
        const el = document.getElementById(key);
        if (el && res.family[key] !== null) el.value = res.family[key];
      });
    }
    if (res.success && Array.isArray(res.children) && res.children.length > 0) {
      res.children.forEach((c) => addChildRow(c.full_name, c.date_of_birth));
    } else {
      addChildRow();
    }
  } catch (err) {
    addChildRow();
  }
})();
