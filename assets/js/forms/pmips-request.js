const alertBox = document.getElementById("formAlert");
const modal = document.getElementById("pmipsModal");
const form = document.getElementById("pmipsForm");
const modalTitle = document.getElementById("modalCategoryTitle");
const categoryInput = document.getElementById("entry_category");

function showAlert(msg, isOk = true) {
  alertBox.className = `form-alert ${isOk ? "ok" : "err"}`;
  alertBox.textContent = msg;
  alertBox.style.display = "block";
  window.scrollTo({ top: 0, behavior: "smooth" });
}

// Open modal for clicked card category
document.querySelectorAll(".btn-pmips-req").forEach((btn) => {
  btn.addEventListener("click", () => {
    const cat = btn.dataset.category;
    categoryInput.value = cat;
    modalTitle.textContent = `PMIPS Request — ${cat}`;
    form.reset();
    categoryInput.value = cat; // keep hidden category after reset
    modal.classList.add("open");
  });
});

// Close modal
document.getElementById("closeModalBtn").addEventListener("click", () => {
  modal.classList.remove("open");
});

modal.addEventListener("click", (e) => {
  if (e.target === modal) modal.classList.remove("open");
});

// Submit modal form to API
form.addEventListener("submit", async (e) => {
  e.preventDefault();

  const payload = {
    entry_category: categoryInput.value,
    entry_date: document.getElementById("entry_date").value,
    entry_time: document.getElementById("entry_time").value,
    revision_or_cancel: document
      .getElementById("revision_or_cancel")
      .value.trim(),
    reason: document.getElementById("reason").value.trim(),
  };

  try {
    const res = await apiPost("/forms/pmips_request.php", payload);
    if (res.success) {
      modal.classList.remove("open");
      showAlert(res.message, true);
    } else {
      alert(res.error || "Could not submit PMIPS request.");
    }
  } catch (err) {
    alert("Network error: " + err.message);
  }
});
