document.addEventListener("DOMContentLoaded", () => {
  const container = document.getElementById("sidebar-container");
  if (!container) return;

  const currentPath = window.location.pathname;
  const isActive = (path) => (currentPath.endsWith(path) ? "active" : "");

  container.innerHTML = `
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header" id="sidebarToggle" title="Toggle Menu">
                <div class="sidebar-logo-wrap">
                    <img src="/cch-hris/assets/images/cch-logo.jpg" alt="CCH Logo" onerror="this.style.display='none'">
                </div>
                <div class="sidebar-brand-text">
                    CABUYAO CITY<br>HOSPITAL
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="/cch-hris/pages/dashboard.html" class="sidebar-link ${isActive("/dashboard.html")}">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"></circle><path d="M5 20c0-3.87 3.13-7 7-7s7 3.13 7 7"></path></svg>
                    <span class="sidebar-label">Profile</span>
                </a>

                <a href="/cch-hris/pages/pds/index.html" class="sidebar-link ${currentPath.includes("/pages/pds/") ? "active" : ""}">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="14" y2="17"></line></svg>
                    <span class="sidebar-label">Personal Data Sheet</span>
                </a>

                <a href="/cch-hris/pages/forms/leave-application.html" class="sidebar-link ${isActive("/leave-application.html")}">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line><path d="M9 16l2 2 4-4"></path></svg>
                    <span class="sidebar-label">Application for Leave</span>
                </a>

                <a href="/cch-hris/pages/forms/compensatory-time-off.html" class="sidebar-link ${isActive("/compensatory-time-off.html")}">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><polyline points="12 7 12 12 15.5 14"></polyline></svg>
                    <span class="sidebar-label">Compensatory Time Off</span>
                </a>

                <a href="/cch-hris/pages/forms/official-business-slip.html" class="sidebar-link ${isActive("/official-business-slip.html")}">
                    <svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"></rect><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="3" y1="13" x2="21" y2="13"></line></svg>
                    <span class="sidebar-label">Official Business Slip</span>
                </a>

                <a href="/cch-hris/pages/forms/pmips-request.html" class="sidebar-link ${isActive("/pmips-request.html")}">
                    <svg viewBox="0 0 24 24"><path d="M11 4H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-6"></path><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    <span class="sidebar-label">Request for Cancellation /<br>Revision of PMIPS' Entries</span>
                </a>

                <a href="/cch-hris/pages/forms/change-schedule.html" class="sidebar-link ${isActive("/change-schedule.html")}">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    <span class="sidebar-label">Change Schedule Form</span>
                </a>

                <a href="/cch-hris/pages/forms/pass-slip.html" class="sidebar-link ${isActive("/pass-slip.html")}">
                    <svg viewBox="0 0 24 24"><path d="M3 9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v1a2 2 0 0 0 0 4v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1a2 2 0 0 0 0-4V9z"></path><line x1="9" y1="7" x2="9" y2="9"></line><line x1="9" y1="12" x2="9" y2="14"></line><line x1="9" y1="17" x2="9" y2="17.01"></line></svg>
                    <span class="sidebar-label">Pass Slip</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <a href="#" class="sidebar-link" onclick="alert('Settings page coming soon.'); return false;">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                    <span class="sidebar-label">Settings</span>
                </a>
            </div>
        </aside>
    `;

  document.getElementById("sidebarToggle").addEventListener("click", () => {
    document.body.classList.toggle("sidebar-open");
  });
});
