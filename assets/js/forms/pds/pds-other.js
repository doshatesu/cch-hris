const alertBox = document.getElementById("formAlert");
const skillsList = document.getElementById("skillsList");
const recognitionsList = document.getElementById("recognitionsList");
const membershipsList = document.getElementById("membershipsList");
const referencesList = document.getElementById("referencesList");

const questionDefs = [
  {
    num: "34a",
    text: "Are you related by consanguinity or affinity within the third degree?",
  },
  {
    num: "34b",
    text: "Are you related by consanguinity or affinity within the fourth degree (for LGU - Career Employees)?",
  },
  {
    num: "35a",
    text: "Have you ever been found guilty of any administrative offense?",
  },
  { num: "35b", text: "Have you been criminally charged before any court?" },
  {
    num: "36",
    text: "Have you ever been convicted of any crime or violation of any law, decree, ordinance or regulation by any court or tribunal?",
  },
  {
    num: "37",
    text: "Have you ever been separated from the service in any of the following modes: resignation, retirement, dropped from the rolls, dismissal, termination, end of term, finished contract or phased out (abolition) in the public or private sector?",
  },
  {
    num: "38a",
    text: "Have you ever been a candidate in a national or local election held within the last year (except Barangay election)?",
  },
  {
    num: "38b",
    text: "Have you resigned from the government service during the three (3)-month period before the last election to promote/actively campaign for a national or local candidate?",
  },
  {
    num: "39",
    text: "Have you acquired the status of an immigrant or permanent resident of another country?",
  },
  { num: "40a", text: "Are you a member of any indigenous group?" },
  { num: "40b", text: "Are you a person with disability?" },
  { num: "40c", text: "Are you a solo parent?" },
];

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Generic row builder for Skills, Recognitions, and Memberships
function addTextRow(container, value = "", placeholder = "") {
  const row = document.createElement("div");
  row.className = "inline-row";
  row.innerHTML = `
        <input type="text" class="list-input" value="${String(value).replace(/"/g, "&quot;")}" placeholder="${placeholder}">
        <button type="button" class="btn-remove-child">Remove</button>
    `;
  row.querySelector(".btn-remove-child").addEventListener("click", () => {
    if (container.querySelectorAll(".inline-row").length > 1) {
      row.remove();
    } else {
      row.querySelector(".list-input").value = "";
    }
  });
  container.appendChild(row);
}

// Reference row builder
function addReferenceRow(data = {}) {
  const row = document.createElement("div");
  row.className = "grid-row ref-row";
  row.style.cssText =
    "grid-template-columns: 1.2fr 1.4fr 1fr auto; align-items: end; margin-bottom: 0.75rem;";
  row.innerHTML = `
        <div class="field">
            <label>Name</label>
            <input type="text" class="ref-name" value="${(data.name || "").replace(/"/g, "&quot;")}" placeholder="Full name">
        </div>
        <div class="field">
            <label>Office / Residential Address</label>
            <input type="text" class="ref-address" value="${(data.office_residential_address || "").replace(/"/g, "&quot;")}" placeholder="Address">
        </div>
        <div class="field">
            <label>Contact No. / or Email</label>
            <input type="text" class="ref-contact" value="${(data.contact || "").replace(/"/g, "&quot;")}" placeholder="Phone or email">
        </div>
        <button type="button" class="btn-remove-child" style="margin-bottom:0.15rem;">Remove</button>
    `;
  row.querySelector(".btn-remove-child").addEventListener("click", () => {
    if (referencesList.querySelectorAll(".ref-row").length > 1) {
      row.remove();
    } else {
      row.querySelectorAll("input").forEach((inp) => (inp.value = ""));
    }
  });
  referencesList.appendChild(row);
}

// Button bindings
document
  .getElementById("addSkillBtn")
  .addEventListener("click", () =>
    addTextRow(skillsList, "", "Enter skill or hobby"),
  );
document
  .getElementById("addRecognitionBtn")
  .addEventListener("click", () =>
    addTextRow(recognitionsList, "", "Enter recognition or distinction"),
  );
document
  .getElementById("addMembershipBtn")
  .addEventListener("click", () =>
    addTextRow(membershipsList, "", "Enter association or organization"),
  );
document
  .getElementById("addRefBtn")
  .addEventListener("click", () => addReferenceRow());

function getListValues(container) {
  return Array.from(container.querySelectorAll(".list-input"))
    .map((inp) => inp.value.trim())
    .filter(Boolean);
}

function buildPayload() {
  const questions = questionDefs.map((q) => {
    const checked = document.querySelector(`input[name="q_${q.num}"]:checked`);
    const answer = checked ? checked.value : "NO";
    const detailsEl = document.getElementById(`d_${q.num}`);
    const dateFiledEl = document.getElementById(`df_${q.num}`);
    const caseStatusEl = document.getElementById(`cs_${q.num}`);

    return {
      question_number: q.num,
      question: q.text,
      answer,
      details: detailsEl ? detailsEl.value.trim() : "",
      date_filed: dateFiledEl ? dateFiledEl.value : "",
      case_status: caseStatusEl ? caseStatusEl.value.trim() : "",
    };
  });

  const references = Array.from(referencesList.querySelectorAll(".ref-row"))
    .map((row) => ({
      name: row.querySelector(".ref-name").value.trim(),
      office_residential_address: row
        .querySelector(".ref-address")
        .value.trim(),
      contact: row.querySelector(".ref-contact").value.trim(),
    }))
    .filter((r) => r.name || r.office_residential_address || r.contact);

  return {
    skills: getListValues(skillsList),
    recognitions: getListValues(recognitionsList),
    memberships: getListValues(membershipsList),
    questions,
    references,
  };
}

async function saveOtherInfo(goNext = false) {
  try {
    const res = await apiPost("/pds/other_information.php", buildPayload());
    if (res.success) {
      showAlert(res.message, true);
      if (goNext) {
        setTimeout(() => {
          window.location.href = "index.html";
        }, 700);
      }
    } else {
      showAlert(res.error || "Could not save Other Information.", false);
    }
  } catch (err) {
    showAlert("Network error: " + err.message, false);
  }
}

document
  .getElementById("saveDraftBtn")
  .addEventListener("click", () => saveOtherInfo(false));
document.getElementById("otherInfoForm").addEventListener("submit", (e) => {
  e.preventDefault();
  saveOtherInfo(true);
});

// Load existing data on page load
(async function loadOtherInfo() {
  try {
    const res = await apiGet("/pds/other_information.php");
    if (!res.success) {
      addTextRow(skillsList, "", "Enter skill or hobby");
      addTextRow(recognitionsList, "", "Enter recognition or distinction");
      addTextRow(membershipsList, "", "Enter association or organization");
      addReferenceRow();
      return;
    }

    // Skills, Recognitions, Memberships
    if (Array.isArray(res.skills) && res.skills.length) {
      res.skills.forEach((s) =>
        addTextRow(skillsList, s, "Enter skill or hobby"),
      );
    } else {
      addTextRow(skillsList, "", "Enter skill or hobby");
    }

    if (Array.isArray(res.recognitions) && res.recognitions.length) {
      res.recognitions.forEach((r) =>
        addTextRow(recognitionsList, r, "Enter recognition or distinction"),
      );
    } else {
      addTextRow(recognitionsList, "", "Enter recognition or distinction");
    }

    if (Array.isArray(res.memberships) && res.memberships.length) {
      res.memberships.forEach((m) =>
        addTextRow(membershipsList, m, "Enter association or organization"),
      );
    } else {
      addTextRow(membershipsList, "", "Enter association or organization");
    }

    // Questions
    if (Array.isArray(res.questions)) {
      res.questions.forEach((q) => {
        const num = q.question_number;
        const ans = (q.answer || "NO").toUpperCase();
        const radio = document.querySelector(
          `input[name="q_${num}"][value="${ans}"]`,
        );
        if (radio) radio.checked = true;

        const dEl = document.getElementById(`d_${num}`);
        if (dEl) dEl.value = q.details || "";

        const dfEl = document.getElementById(`df_${num}`);
        if (dfEl) dfEl.value = q.date_filed || "";

        const csEl = document.getElementById(`cs_${num}`);
        if (csEl) csEl.value = q.case_status || "";
      });
    }

    // References
    if (Array.isArray(res.references) && res.references.length) {
      res.references.forEach((ref) => addReferenceRow(ref));
    } else {
      addReferenceRow();
    }
  } catch (err) {
    console.error("Failed to load Other Information:", err);
    addTextRow(skillsList, "", "Enter skill or hobby");
    addTextRow(recognitionsList, "", "Enter recognition or distinction");
    addTextRow(membershipsList, "", "Enter association or organization");
    addReferenceRow();
  }
})();
