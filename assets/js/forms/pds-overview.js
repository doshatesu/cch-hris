const pdsSections = [
  {
    key: "personal_info",
    title: "Personal<br>Information",
    url: "personal-info.html",
  },
  {
    key: "family_background",
    title: "Family<br>Background",
    url: "family-background.html",
  },
  {
    key: "educational_background",
    title: "Educational<br>Background",
    url: "educational-background.html",
  },
  {
    key: "civil_service_eligibility",
    title: "Civil Service<br>Eligibility",
    url: "civil-service-eligibility.html",
  },
  {
    key: "work_experience",
    title: "Work<br>Experience",
    url: "work-experience.html",
  },
  {
    key: "learning_development",
    title:
      "Learning &amp; Development<br>(L&amp;D) Interventions/<br>Training Programs Attended",
    url: "learning-development.html",
  },
  {
    key: "voluntary_work",
    title:
      "Voluntary Work or<br>Involvement in Civic /<br>Non-Government /<br>People / Voluntary<br>Organization/s",
    url: "voluntary-work.html",
  },
  {
    key: "other_information",
    title: "Other<br>Information",
    url: "other-information.html",
  },
];

function renderPdsOverview(statusMap = {}) {
  const grid = document.getElementById("pdsGrid");
  const segments = document.querySelectorAll("#progressSegments .progress-seg");
  let completedCount = 0;

  grid.innerHTML = pdsSections
    .map((sec, i) => {
      const isDone = Boolean(statusMap[sec.key]);
      if (isDone) {
        completedCount++;
        segments[i]?.classList.add("filled");
      } else {
        segments[i]?.classList.remove("filled");
      }

      return `
            <div class="pds-card">
                <div>
                    <span class="pds-badge ${isDone ? "completed" : "incomplete"}">
                        ${isDone ? "Completed" : "Incomplete"}
                    </span>
                    <h2 class="pds-card-title">${sec.title}</h2>
                </div>
                <a href="${sec.url}" class="pds-btn ${isDone ? "edit" : "fill"}">
                    ${isDone ? "Edit Section" : "Fill Out"}
                </a>
            </div>
        `;
    })
    .join("");

  const pct = Math.round((completedCount / pdsSections.length) * 100);
  document.getElementById("completionPct").textContent = `${pct}% Completed`;
}

// Fetch live completion status from the database
async function loadPdsStatus() {
  try {
    const res = await apiGet("/pds/status.php");
    if (res.success && res.status) {
      renderPdsOverview(res.status);
    } else {
      renderPdsOverview();
    }
  } catch (err) {
    console.error("Failed to load PDS completion status:", err);
    renderPdsOverview();
  }
}

loadPdsStatus();

// Upload E-signature button trigger
document.getElementById("uploadSigBtn").addEventListener("click", () => {
  document.getElementById("signatureInput").click();
});

document.getElementById("signatureInput").addEventListener("change", (e) => {
  const file = e.target.files[0];
  if (file) {
    alert(`Selected E-signature: ${file.name}`);
  }
});

// Download PDS Form placeholder
document.getElementById("downloadPdsBtn").addEventListener("click", () => {
  alert("PDS Form export (CS Form 212) will be connected next.");
});

// Click avatar to log out
document.getElementById("logoutBtn").addEventListener("click", async () => {
  if (confirm("Do you want to sign out?")) {
    await apiPost("/auth/logout.php", {});
    window.location.href = "../auth/login.html";
  }
});
