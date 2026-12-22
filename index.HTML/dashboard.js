const moduleLabels = {
  overview: "Global operations overview",
  staff: "Staff Management",
  candidates: "Candidates",
  employers: "Employers",
  recruitment: "Recruitment",
  "job-requests": "Job Requests",
  documents: "Document Verification",
  interviews: "Interviews",
  offers: "Employment Offers",
  deployment: "Deployment Management",
  welfare: "Worker Welfare",
  finance: "Financial Management",
  notifications: "Notifications",
  reports: "Reports & Analytics",
  audit: "Audit Logs",
  settings: "System Settings"
};

const moduleFiles = {
  overview: "../dashboard.html",
  staff: "staff.html",
  candidates: "candidates.html",
  employers: "employers.html",
  recruitment: "recruitment.html",
  "job-requests": "job-requests.html",
  documents: "documents.html",
  interviews: "interviews.html",
  offers: "offers.html",
  deployment: "deployment.html",
  welfare: "welfare.html",
  finance: "finance.html",
  notifications: "notifications.html",
  reports: "reports.html",
  audit: "audit.html",
  settings: "settings.html"
};

function moduleHref(key) {
  if (document.body.dataset.dashboardModule && document.body.dataset.dashboardModule !== "overview") return moduleFiles[key];
  return key === "overview" ? "dashboard.html" : `admin/${moduleFiles[key]}`;
}

function createSidebar() {
  if (document.querySelector("#adminNavigation")) return;
  const moduleKey = document.body.dataset.dashboardModule;
  const navItems = Object.entries(moduleLabels).map(([key, label]) => {
    const icons = {
      overview: "⌂", staff: "♙", candidates: "◉", employers: "▦",
      recruitment: "◎", "job-requests": "▤", documents: "✓",
      interviews: "◇", offers: "✦", deployment: "↗", welfare: "♡",
      finance: "$", notifications: "!", reports: "▥", audit: "≡", settings: "⚙"
    };
    const count = key === "welfare" ? "<i>3</i>" : "";
    const welfareClass = key === "welfare" ? " class=\"welfare-nav\"" : "";
    return `<a href="${moduleHref(key)}" data-module="${key}"${welfareClass}><span aria-hidden="true">${icons[key]}</span>${escapeHtml(label)}${count}</a>`;
  }).join("");
  const aside = document.createElement("aside");
  aside.className = "dashboard-sidebar";
  aside.innerHTML = `<a class="brand dashboard-brand" href="../index.html"><img src="../Kensed Global Workforce Logo.png" alt="Kenswed Global home"></a>
    <div class="sidebar-role"><span>DEMO WORKSPACE</span><strong>Super Administrator</strong></div>
    <nav id="adminNavigation" aria-label="Super Administrator dashboard navigation">${navItems}</nav>
    <a class="sidebar-home" href="../index.html">← Public website</a>`;
  document.body.insertBefore(aside, document.querySelector(".dashboard-main"));
}

const moduleData = {
  staff: {
    eyebrow: "ACCESS & PEOPLE",
    description: "Manage staff accounts, roles, permissions and account status. Privileged changes should be audited.",
    metrics: [["Active staff", "24"], ["Roles", "9"], ["Access reviews due", "2"]],
    columns: ["Staff member", "Role", "Team", "Last active", "Status"],
    rows: [
      ["Amina Njoroge", "Recruitment Manager", "Recruitment", "Today, 09:14", "Active"],
      ["David Mwangi", "Welfare Officer", "Worker Welfare", "Today, 08:42", "Active"],
      ["Grace Atieno", "Deployment Officer", "Deployment", "Yesterday", "Active"],
      ["Peter Kamau", "Finance Officer", "Finance", "Dec 18, 2026", "Review due"]
    ],
    action: "Create staff account"
  },
  candidates: {
    eyebrow: "CANDIDATE DIRECTORY",
    description: "Review candidate profiles, profile completion and verification progress.",
    metrics: [["Registered", "1,284"], ["Approved", "736"], ["Incomplete profiles", "184"]],
    columns: ["Candidate", "Worker ID", "Trade", "Profile", "Recruitment status"],
    rows: [
      ["Mary Wanjiku", "KG-1048", "Healthcare caregiver", "92%", "Under verification"],
      ["James Otieno", "KG-1051", "Solar technician", "100%", "Interview scheduled"],
      ["Faith Akinyi", "KG-1054", "Industrial painter", "86%", "Offer issued"],
      ["Brian Kiptoo", "KG-1062", "Plumbing & pipefitting", "68%", "Documents needed"]
    ],
    action: "Register candidate"
  },
  employers: {
    eyebrow: "EMPLOYER DIRECTORY",
    description: "Verify companies and authorized representatives before approving workforce requests.",
    metrics: [["Total employers", "86"], ["Pending verification", "12"], ["Approved", "69"]],
    columns: ["Organization", "Country", "Representative", "Verification", "Requests"],
    rows: [
      ["Northstar Care Group", "Qatar", "Employer rep. 01", "Approved", "3 active"],
      ["Al Noor Projects", "UAE", "Employer rep. 02", "Pending documents", "1 pending"],
      ["Rheinwerk Services", "Germany", "Employer rep. 03", "Under review", "2 active"],
      ["Desertline Trading", "Saudi Arabia", "Employer rep. 04", "Approved", "4 active"]
    ],
    action: "Start employer verification"
  },
  recruitment: {
    eyebrow: "CANDIDATE RECRUITMENT",
    description: "Track candidate applications through the documented recruitment and deployment pathway.",
    metrics: [["Active applications", "312"], ["Awaiting review", "47"], ["Interviews this week", "18"]],
    columns: ["Candidate", "Position", "Destination", "Current stage", "Updated"],
    rows: [
      ["Mary Wanjiku · KG-1048", "Caregiver", "Qatar", "Under verification", "Today, 09:10"],
      ["James Otieno · KG-1051", "Solar technician", "UAE", "Interview scheduled", "Today, 08:35"],
      ["Faith Akinyi · KG-1054", "Industrial painter", "Germany", "Offer issued", "Yesterday"],
      ["Brian Kiptoo · KG-1062", "Plumbing foreman", "Saudi Arabia", "Documents submitted", "Dec 18, 2026"]
    ],
    action: "Review recruitment queue",
    stages: ["Registered", "Profile completed", "Documents submitted", "Under verification", "Vetted / trade-tested", "Approved for recruitment", "Shortlisted by employer", "Interview scheduled", "Selected by employer", "Offer issued", "Offer accepted", "Contract signed", "Medical examination", "Police clearance", "Visa processing", "Visa approved", "Travel preparation", "Ticketed", "Deployed", "Arrival confirmed", "Active employment"]
  },
  "job-requests": {
    eyebrow: "EMPLOYER DEMAND",
    description: "Review individual and bulk workforce requests from verified employers.",
    metrics: [["Active requests", "34"], ["Pending review", "9"], ["Workers requested", "428"]],
    columns: ["Request", "Employer", "Role / workers", "Destination", "Status"],
    rows: [
      ["JR-26041", "Northstar Care Group", "Caregiver · 24", "Qatar", "Matching"],
      ["JR-26044", "Al Noor Projects", "Electrician · 18", "UAE", "Admin review"],
      ["JR-26047", "Rheinwerk Services", "Industrial painter · 12", "Germany", "Approved"],
      ["JR-26050", "Desertline Trading", "Pipefitter · 30", "Saudi Arabia", "Needs clarification"]
    ],
    action: "Create job request"
  },
  documents: {
    eyebrow: "DOCUMENT CONTROL",
    description: "Review submitted candidate documents and track verification and expiry.",
    metrics: [["Pending verification", "76"], ["Expiring in 30 days", "14"], ["Rejected / resubmit", "8"]],
    columns: ["Candidate", "Document", "Submitted", "Expiry", "Review status"],
    rows: [
      ["KG-1048 · Mary W.", "Passport", "Dec 19, 2026", "Oct 12, 2029", "Pending review"],
      ["KG-1051 · James O.", "Electrical certificate", "Dec 18, 2026", "No expiry", "Verified"],
      ["KG-1054 · Faith A.", "Medical report", "Dec 15, 2026", "Jan 12, 2027", "Expires soon"],
      ["KG-1062 · Brian K.", "Police clearance", "Dec 14, 2026", "Mar 14, 2027", "Resubmission requested"]
    ],
    action: "Open verification queue"
  },
  interviews: {
    eyebrow: "INTERVIEW COORDINATION",
    description: "Schedule and monitor employer interviews with candidates.",
    metrics: [["Scheduled this week", "18"], ["Awaiting employer", "7"], ["Completed this month", "52"]],
    columns: ["Candidate", "Role", "Employer", "Date / time", "Interview status"],
    rows: [
      ["James Otieno · KG-1051", "Solar technician", "Al Noor Projects", "Dec 21 · 10:30 EAT", "Confirmed"],
      ["Mary Wanjiku · KG-1048", "Caregiver", "Northstar Care Group", "Dec 22 · 14:00 EAT", "Candidate confirmation"],
      ["Faith Akinyi · KG-1054", "Industrial painter", "Rheinwerk Services", "Dec 23 · 11:00 EAT", "Confirmed"]
    ],
    action: "Schedule interview"
  },
  offers: {
    eyebrow: "OFFERS & CONTRACTS",
    description: "Track employer selections, employment offers and contract signing milestones.",
    metrics: [["Awaiting response", "16"], ["Accepted", "28"], ["Contracts pending", "11"]],
    columns: ["Candidate", "Position", "Employer", "Offer date", "Offer status"],
    rows: [
      ["Faith Akinyi · KG-1054", "Industrial painter", "Rheinwerk Services", "Dec 19, 2026", "Issued"],
      ["Joseph Mutua · KG-1028", "Caregiver", "Northstar Care Group", "Dec 17, 2026", "Accepted"],
      ["Lydia Chebet · KG-1039", "Solar technician", "Al Noor Projects", "Dec 14, 2026", "Contract signing"]
    ],
    action: "Prepare employment offer"
  },
  deployment: {
    eyebrow: "GLOBAL DEPLOYMENTS",
    description: "Coordinate medical clearance, police clearance, visas, travel and arrival confirmation.",
    metrics: [["Awaiting deployment", "94"], ["Active overseas workers", "218"], ["Arrivals to confirm", "6"]],
    columns: ["Worker", "Destination", "Deployment stage", "Target travel", "Officer"],
    rows: [
      ["KG-1028 · Joseph M.", "Qatar", "Visa approved", "Jan 04, 2027", "Deployment team A"],
      ["KG-1039 · Lydia C.", "UAE", "Medical examination", "Jan 12, 2027", "Deployment team B"],
      ["KG-1012 · Peter K.", "Saudi Arabia", "Travel preparation", "Dec 28, 2026", "Deployment team A"],
      ["KG-0991 · Alice N.", "Germany", "Arrival confirmation", "Dec 20, 2026", "Deployment team C"]
    ],
    action: "Record deployment update"
  },
  welfare: {
    eyebrow: "RESTRICTED WORKER WELFARE",
    description: "This view shows aggregate demo case status only. Access to case content requires explicit, documented welfare authorization.",
    metrics: [["Active cases", "12"], ["Critical alerts", "3"], ["Resolved this month", "19"]],
    columns: ["Demo case reference", "Urgency", "Assigned queue", "Last follow-up", "Case status"],
    rows: [
      ["DEMO-WF-001", "Critical", "Authorized welfare team", "Today, 09:20", "Immediate review"],
      ["DEMO-WF-002", "High", "Authorized welfare team", "Today, 08:45", "Worker contacted"],
      ["DEMO-WF-003", "Medium", "Authorized welfare team", "Dec 19, 2026", "Under investigation"],
      ["DEMO-WF-004", "Low", "Authorized welfare team", "Dec 18, 2026", "Awaiting follow-up"]
    ],
    action: "Review access policy",
    privacy: true
  },
  finance: {
    eyebrow: "FINANCIAL OPERATIONS",
    description: "View employer invoices, received payments and outstanding balances. Finance records are role restricted.",
    metrics: [["Outstanding invoices", "KES 8.4M"], ["Received this month", "KES 3.1M"], ["Awaiting reconciliation", "7"]],
    columns: ["Invoice", "Employer", "Amount", "Due date", "Payment status"],
    rows: [
      ["INV-2026-184", "Northstar Care Group", "KES 840,000", "Dec 28, 2026", "Outstanding"],
      ["INV-2026-179", "Al Noor Projects", "KES 1,250,000", "Dec 18, 2026", "Part-paid"],
      ["INV-2026-174", "Rheinwerk Services", "KES 620,000", "Dec 14, 2026", "Paid"],
      ["INV-2026-170", "Desertline Trading", "KES 1,480,000", "Dec 10, 2026", "Overdue"]
    ],
    action: "Create invoice"
  },
  notifications: {
    eyebrow: "NOTIFICATION CENTER",
    description: "System alerts for assigned users. Sensitive welfare details are intentionally excluded from previews.",
    metrics: [["Unread", "8"], ["Email queue", "4"], ["SMS queue", "2"]],
    columns: ["Notification", "Recipient group", "Channel", "Created", "Delivery status"],
    rows: [
      ["New candidate application received", "Recruitment team", "In-app", "Today, 09:12", "Delivered"],
      ["Interview scheduled · KG-1051", "Candidate & officer", "Email", "Today, 08:40", "Sent"],
      ["Document expiry reminder", "Documentation team", "In-app", "Yesterday", "Delivered"],
      ["Restricted welfare alert", "Authorized welfare officers", "Secure alert", "Today, 09:20", "Priority"]
    ],
    action: "Review notification settings"
  },
  reports: {
    eyebrow: "OPERATIONAL INSIGHTS",
    description: "Review recruitment, employer, deployment and financial summaries. Welfare reporting should use de-identified aggregates.",
    metrics: [["Deployments this quarter", "64"], ["Median recruitment time", "41 days"], ["Employer satisfaction", "92%"]],
    columns: ["Report", "Period", "Access scope", "Last generated", "Format"],
    rows: [
      ["Candidate registration summary", "Q4 2026", "Recruitment", "Dec 20, 2026", "CSV demo"],
      ["Deployment by destination", "Q4 2026", "Operations", "Dec 20, 2026", "CSV demo"],
      ["Employer payment summary", "Dec 2026", "Finance", "Dec 19, 2026", "CSV demo"],
      ["Welfare case trend (de-identified)", "Q4 2026", "Restricted aggregate", "Dec 18, 2026", "CSV demo"]
    ],
    action: "Export visible report"
  },
  audit: {
    eyebrow: "SECURITY & ACCOUNTABILITY",
    description: "Review privileged changes and sensitive data access events. Audit entries shown are fabricated demonstration records.",
    metrics: [["Events today", "146"], ["Sensitive access reviews", "4"], ["Failed sign-ins", "9"]],
    columns: ["Time", "Actor", "Event", "Resource", "Result"],
    rows: [
      ["09:20:14", "Welfare officer demo", "Opened assigned case", "DEMO-WF-001", "Authorized"],
      ["09:12:07", "Recruitment staff demo", "Candidate profile viewed", "KG-1048", "Authorized"],
      ["08:55:31", "Admin demo", "Role permission updated", "ROLE-RECRUITMENT", "Recorded"],
      ["08:42:03", "Unknown demo", "Sign-in attempt", "Admin portal", "Denied"]
    ],
    action: "Export audit sample"
  }
};

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, (character) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
  })[character]);
}

function renderOverview() {
  return `
    <section class="dashboard-alert">
      <span class="alert-icon">!</span>
      <div><strong>3 critical welfare alerts require authorized review</strong><p>Restricted demo summary only. Case content remains hidden without documented welfare permissions.</p></div>
      <a class="dashboard-action" href="admin/welfare.html">Open welfare overview</a>
    </section>
    <section class="metric-grid">
      <article><span>Registered candidates</span><strong>1,284</strong><small>+48 this month</small></article>
      <article><span>Approved candidates</span><strong>736</strong><small>57% approval rate</small></article>
      <article><span>Employers</span><strong>86</strong><small>12 pending verification</small></article>
      <article><span>Active deployments</span><strong>218</strong><small>14 countries</small></article>
      <article><span>Awaiting deployment</span><strong>94</strong><small>Visa and travel stages</small></article>
      <article><span>Outstanding payments</span><strong>KES 8.4M</strong><small>7 invoices awaiting action</small></article>
    </section>
    <section class="dashboard-panels">
      <article class="dashboard-table-panel">
        <div class="panel-heading"><div><span>RECRUITMENT</span><h2>Recent applications</h2></div><a href="admin/candidates.html">View candidates</a></div>
        <div class="table-wrap"><table><thead><tr><th>Candidate</th><th>Position</th><th>Country</th><th>Status</th></tr></thead><tbody>
          <tr><td><strong>Mary Wanjiku</strong><small>KG-1048 · demo</small></td><td>Caregiver</td><td>Qatar</td><td><span class="status review">Under verification</span></td></tr>
          <tr><td><strong>James Otieno</strong><small>KG-1051 · demo</small></td><td>Solar Technician</td><td>UAE</td><td><span class="status interview">Interview scheduled</span></td></tr>
          <tr><td><strong>Faith Akinyi</strong><small>KG-1054 · demo</small></td><td>Industrial Painter</td><td>Germany</td><td><span class="status approved">Offer issued</span></td></tr>
        </tbody></table></div>
      </article>
      <article class="dashboard-chart-panel">
        <div class="panel-heading"><div><span>DEPLOYMENT</span><h2>Workers by country</h2></div><a href="admin/deployment.html">Details</a></div>
        <div class="bar-chart">
          <div><span>Saudi Arabia</span><b><i style="width:82%"></i></b><strong>72</strong></div>
          <div><span>UAE</span><b><i style="width:68%"></i></b><strong>59</strong></div>
          <div><span>Qatar</span><b><i style="width:52%"></i></b><strong>45</strong></div>
          <div><span>Germany</span><b><i style="width:34%"></i></b><strong>28</strong></div>
        </div>
      </article>
    </section>`;
}

function renderPipeline(stages) {
  return `<section class="pipeline-panel"><div class="panel-heading"><div><span>21-STEP JOURNEY</span><h2>Candidate recruitment & deployment pathway</h2></div></div><ol class="pipeline-list">${stages.map((stage, index) => `<li><span>${String(index + 1).padStart(2, "0")}</span>${escapeHtml(stage)}</li>`).join("")}</ol></section>`;
}

function renderModule(key) {
  if (key === "overview") return renderOverview();
  if (key === "settings") return renderSettings();

  const module = moduleData[key];
  if (!module) return renderOverview();
  const toolbar = module.action === "Export visible report" || module.action === "Export audit sample"
    ? `<button type="button" class="dashboard-action-button" data-export="${escapeHtml(key)}">${escapeHtml(module.action)}</button>`
    : `<button type="button" class="dashboard-action-button" data-demo-action>${escapeHtml(module.action)}</button>`;
  const privacyNotice = module.privacy
    ? `<div class="privacy-banner"><strong>Restricted welfare information</strong><p>Employers, recruitment staff without documented permission and finance staff must not access welfare reports. This demo shows no worker identity or complaint narrative. Production permissions must be enforced by the API and database.</p></div>`
    : "";
  const table = `<section class="dashboard-table-panel module-table-panel">
    <div class="module-toolbar">
      <label class="module-search">Search records<input type="search" data-table-search placeholder="Filter this list"></label>
      ${toolbar}
    </div>
    <div class="table-wrap"><table><thead><tr>${module.columns.map((column) => `<th>${escapeHtml(column)}</th>`).join("")}</tr></thead><tbody>
      ${module.rows.map((row) => `<tr>${row.map((cell) => `<td>${escapeHtml(cell)}</td>`).join("")}</tr>`).join("")}
    </tbody></table><p class="empty-filter" hidden>No matching records in this demo.</p></div>
  </section>`;
  return `${privacyNotice}<section class="metric-grid module-metrics">${module.metrics.map(([label, value]) => `<article><span>${escapeHtml(label)}</span><strong>${escapeHtml(value)}</strong><small>Demo data</small></article>`).join("")}</section>${key === "recruitment" ? renderPipeline(module.stages) : ""}${table}`;
}

function renderSettings() {
  return `
    <div class="settings-grid">
      <section class="settings-card">
        <span class="section-kicker">ORGANIZATION</span><h2>Platform settings</h2>
        <form id="settingsForm" class="settings-form">
          <label>Organization name<input value="Kenswed Global" name="organization"></label>
          <label>Default timezone<select name="timezone"><option>Africa/Nairobi (EAT)</option><option>UTC</option></select></label>
          <label>Default currency<select name="currency"><option>KES — Kenyan Shilling</option><option>USD — US Dollar</option></select></label>
          <label class="settings-toggle"><input type="checkbox" checked> Require MFA for privileged accounts</label>
          <label class="settings-toggle"><input type="checkbox" checked> Record sensitive access in audit logs</label>
          <button type="submit" class="dashboard-action-button">Save demo preferences</button>
        </form>
      </section>
      <section class="settings-card">
        <span class="section-kicker">SECURITY BASELINE</span><h2>Production checklist</h2>
        <ul class="security-checklist"><li>Role-based API authorization</li><li>PostgreSQL row-level security for welfare data</li><li>Private document storage and expiring download links</li><li>Encrypted sensitive fields and HTTPS</li><li>Backups, retention and incident response policies</li></ul>
        <p class="settings-note">These are requirements to implement; this static demo does not enforce them.</p>
      </section>
    </div>`;
}

function showToast(message) {
  const toast = document.querySelector("#dashboardToast");
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add("visible");
  window.clearTimeout(showToast.timeoutId);
  showToast.timeoutId = window.setTimeout(() => toast.classList.remove("visible"), 3500);
}

function exportRows(key) {
  const module = moduleData[key];
  if (!module) return;
  const csv = [module.columns, ...module.rows]
    .map((row) => row.map((cell) => `"${String(cell).replaceAll('"', '""')}"`).join(","))
    .join("\r\n");
  const downloadUrl = URL.createObjectURL(new Blob([csv], { type: "text/csv;charset=utf-8" }));
  const anchor = document.createElement("a");
  anchor.href = downloadUrl;
  anchor.download = `kenswed-${key}-demo.csv`;
  anchor.click();
  URL.revokeObjectURL(downloadUrl);
  showToast("Downloaded the visible sample records. No live data was exported.");
}

function renderCurrentModule() {
  const key = document.body.dataset.dashboardModule || window.location.hash.slice(1) || "overview";
  const activeKey = Object.hasOwn(moduleLabels, key) ? key : "overview";
  const view = document.querySelector("#moduleView");
  const heading = document.querySelector("#dashboardGreeting");
  if (!view || !heading) return;

  heading.textContent = moduleLabels[activeKey];
  view.innerHTML = renderModule(activeKey);
  document.querySelectorAll("#adminNavigation [data-module]").forEach((link) => {
    const active = link.dataset.module === activeKey;
    link.classList.toggle("active", active);
    if (active) link.setAttribute("aria-current", "page");
    else link.removeAttribute("aria-current");
  });
  view.querySelector("[data-table-search]")?.addEventListener("input", (event) => {
    const query = event.target.value.trim().toLowerCase();
    const rows = [...view.querySelectorAll("tbody tr")];
    let visibleRows = 0;
    rows.forEach((row) => {
      const visible = row.textContent.toLowerCase().includes(query);
      row.hidden = !visible;
      if (visible) visibleRows += 1;
    });
    const emptyState = view.querySelector(".empty-filter");
    if (emptyState) emptyState.hidden = visibleRows !== 0;
  });
  view.querySelector("[data-demo-action]")?.addEventListener("click", () => {
    showToast("Demo action only. Connect the authorized backend before changing records.");
  });
  view.querySelector("[data-export]")?.addEventListener("click", (event) => exportRows(event.currentTarget.dataset.export));
  view.querySelector("#settingsForm")?.addEventListener("submit", (event) => {
    event.preventDefault();
    showToast("Demo preferences updated in this page only; settings were not saved.");
  });
}

document.querySelectorAll("#adminNavigation [data-module], [data-go]").forEach((link) => {
  link.addEventListener("click", (event) => {
    if (link.matches("[data-go]")) {
      event.preventDefault();
      window.location.href = moduleHref(link.dataset.go);
    }
  });
});
window.addEventListener("hashchange", renderCurrentModule);
createSidebar();
renderCurrentModule();
