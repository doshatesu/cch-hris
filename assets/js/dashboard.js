// ================= LOAD LOGGED-IN USER FROM DATABASE =================
async function loadCurrentUser() {
  try {
    const result = await apiGet("/auth/me.php");

    if (!result.success) {
      // Redirect to login if session expired or not logged in
      window.location.href = "auth/login.html";
      return;
    }

    const u = result.user;

    document.getElementById("empName").textContent = u.full_name.toUpperCase();
    document.getElementById("empRole").textContent = u.role.toUpperCase();
    document.getElementById("empDept").textContent = u.department.toUpperCase();
    document.getElementById("empId").textContent = u.agency_employee_no;
  } catch (err) {
    console.error("Failed to load user profile:", err);
  }
}

loadCurrentUser();

// Interactive Calendar
const months = [
  "Jan",
  "Feb",
  "Mar",
  "Apr",
  "May",
  "Jun",
  "Jul",
  "Aug",
  "Sep",
  "Oct",
  "Nov",
  "Dec",
];
const calMonth = document.getElementById("calMonth");
const calYear = document.getElementById("calYear");
const calGrid = document.getElementById("calGrid");

let currentMonth = 11; // December (0-indexed)
let currentYear = 2026;

months.forEach((m, i) => {
  const opt = document.createElement("option");
  opt.value = i;
  opt.textContent = m;
  calMonth.appendChild(opt);
});

for (let y = 2024; y <= 2030; y++) {
  const opt = document.createElement("option");
  opt.value = y;
  opt.textContent = y;
  calYear.appendChild(opt);
}

function renderCalendar(month, year) {
  calMonth.value = month;
  calYear.value = year;
  calGrid.innerHTML = "";

  ["Su", "Mo", "Tu", "We", "Th", "Fr", "Sa"].forEach((d) => {
    const el = document.createElement("div");
    el.className = "cal-day-label";
    el.textContent = d;
    calGrid.appendChild(el);
  });

  const firstDay = new Date(year, month, 1).getDay();
  const daysInMonth = new Date(year, month + 1, 0).getDate();
  const prevDays = new Date(year, month, 0).getDate();

  for (let i = firstDay - 1; i >= 0; i--) {
    const el = document.createElement("div");
    el.className = "cal-cell muted";
    el.textContent = prevDays - i;
    calGrid.appendChild(el);
  }

  const today = new Date();
  for (let d = 1; d <= daysInMonth; d++) {
    const el = document.createElement("div");
    el.className = "cal-cell";
    if (
      d === today.getDate() &&
      month === today.getMonth() &&
      year === today.getFullYear()
    ) {
      el.classList.add("selected");
    }
    el.textContent = d;
    calGrid.appendChild(el);
  }

  const totalCells = firstDay + daysInMonth;
  const remainder = (7 - (totalCells % 7)) % 7;
  for (let i = 1; i <= remainder; i++) {
    const el = document.createElement("div");
    el.className = "cal-cell muted";
    el.textContent = i;
    calGrid.appendChild(el);
  }
}

calMonth.addEventListener("change", () => {
  currentMonth = parseInt(calMonth.value, 10);
  renderCalendar(currentMonth, currentYear);
});

calYear.addEventListener("change", () => {
  currentYear = parseInt(calYear.value, 10);
  renderCalendar(currentMonth, currentYear);
});

document.getElementById("prevMonth").addEventListener("click", () => {
  currentMonth--;
  if (currentMonth < 0) {
    currentMonth = 11;
    currentYear--;
  }
  renderCalendar(currentMonth, currentYear);
});

document.getElementById("nextMonth").addEventListener("click", () => {
  currentMonth++;
  if (currentMonth > 11) {
    currentMonth = 0;
    currentYear++;
  }
  renderCalendar(currentMonth, currentYear);
});

renderCalendar(currentMonth, currentYear);

// Click Avatar to Log Out
document.getElementById("logoutBtn").addEventListener("click", async () => {
  if (confirm("Do you want to sign out?")) {
    await apiPost("/auth/logout.php", {});
    window.location.href = "auth/login.html";
  }
});
