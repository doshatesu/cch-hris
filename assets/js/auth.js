// Handle Login Form
const loginForm = document.getElementById("loginForm");
if (loginForm) {
  loginForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const alertBox = document.getElementById("authAlert");
    alertBox.style.display = "none";

    const payload = {
      username: document.getElementById("username").value.trim(),
      password: document.getElementById("password").value,
    };

    try {
      const result = await apiPost("/auth/login.php", payload);
      if (result.success) {
        window.location.href = "../dashboard.html";
      } else {
        alertBox.className = "alert alert-err";
        alertBox.textContent = result.error || "Login failed.";
        alertBox.style.display = "block";
      }
    } catch (err) {
      alertBox.className = "alert alert-err";
      alertBox.textContent =
        "Network error. Please make sure Laragon is running.";
      alertBox.style.display = "block";
    }
  });
}

// Handle Register Form
const registerForm = document.getElementById("registerForm");
if (registerForm) {
  registerForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const alertBox = document.getElementById("authAlert");
    alertBox.style.display = "none";

    const payload = {
      username: document.getElementById("username").value.trim(),
      email: document.getElementById("email").value.trim(),
      department: document.getElementById("department").value.trim(),
      password: document.getElementById("password").value,
      confirm_password: document.getElementById("confirm_password").value,
    };

    try {
      const result = await apiPost("/auth/register.php", payload);
      if (result.success) {
        alertBox.className = "alert alert-ok";
        alertBox.innerHTML = `${result.message} <a href="login.html">Go to Login &rarr;</a>`;
        alertBox.style.display = "block";
        registerForm.reset();
      } else {
        alertBox.className = "alert alert-err";
        alertBox.textContent = result.error || "Registration failed.";
        alertBox.style.display = "block";
      }
    } catch (err) {
      console.error("Register error:", err);
      alertBox.className = "alert alert-err";
      alertBox.textContent = "Error: " + err.message;
      alertBox.style.display = "block";
    }
  });
}

// Toggle Password Visibility
document.querySelectorAll(".toggle-password").forEach((btn) => {
  btn.addEventListener("click", () => {
    const input = document.getElementById(btn.dataset.target);
    if (!input) return;
    input.type = input.type === "password" ? "text" : "password";
  });
});
