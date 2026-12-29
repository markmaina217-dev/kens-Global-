const reportForm = document.querySelector("#workerReportForm");
const locationConsent = document.querySelector("#locationConsent");
const locationButton = document.querySelector("#locationButton");
const locationStatus = document.querySelector("#locationStatus");
const locationInput = document.querySelector("#reportLocation");
const urgencySelect = document.querySelector("#reportUrgency");

locationConsent?.addEventListener("change", () => {
  if (locationButton) locationButton.disabled = !locationConsent.checked;
  if (!locationConsent.checked && locationInput && locationStatus) {
    locationInput.value = "";
    locationStatus.textContent = "Location has not been shared.";
  }
});

locationButton?.addEventListener("click", () => {
  if (!locationConsent?.checked || !navigator.geolocation || !locationStatus || !locationInput) return;

  locationStatus.textContent = "Requesting your location...";
  navigator.geolocation.getCurrentPosition(
    ({ coords }) => {
      locationInput.value = `${coords.latitude.toFixed(5)}, ${coords.longitude.toFixed(5)}`;
      locationStatus.textContent = "Location attached to this report.";
    },
    () => {
      locationStatus.textContent = "Unable to access location. You can continue without it.";
    },
    { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
  );
});

urgencySelect?.addEventListener("change", () => {
  const isEmergency = urgencySelect.value === "Critical / Emergency SOS";
  const emergencyNotice = document.querySelector("#emergencyNotice");
  if (emergencyNotice) emergencyNotice.hidden = !isEmergency;
});

reportForm?.addEventListener("submit", (event) => {
  event.preventDefault();
  const message = document.querySelector("#workerFormMessage");
  if (!message) return;
  const token = localStorage.getItem("auth_token");
  if (!token) {
    message.textContent = "Sign in to submit a confidential worker report. Your report is linked to your signed-in account.";
    message.classList.add("visible");
    return;
  }

  const values = Object.fromEntries(new FormData(reportForm).entries());
  const categories = {
    "Delayed or unpaid salary": "salary_delay",
    "Contract concern": "contract_violation",
    "Harassment or discrimination": "harassment",
    "Abuse or personal safety": "employer_misconduct",
    "Unsafe working conditions": "unsafe_work",
    "Accommodation or food": "accommodation",
    "Restricted movement or passport concern": "restricted_movement",
    "Medical emergency": "medical_emergency",
    "Other workplace challenge": "other"
  };
  const isoCountries = { Kenya: "KE", Germany: "DE", "United Arab Emirates": "AE", UAE: "AE", "Saudi Arabia": "SA", Qatar: "QA" };
  const urgencyValues = { Low: "low", Medium: "medium", High: "high", "Critical / Emergency SOS": "critical" };
  const coords = values.location?.split(",").map((part) => Number(part.trim())) || [];
  const payload = {
    category: categories[values.category] || "other",
    urgency: urgencyValues[values.urgency] || "medium",
    description: values.description,
    incident_date: values.incidentDate || null,
    country: isoCountries[values.country] || (values.country?.length === 2 ? values.country.toUpperCase() : null),
    preferred_contact: `${values.contactMethod}: ${values.contactDetails}`,
    location_consent: Boolean(locationConsent?.checked),
    latitude: coords.length === 2 && locationConsent?.checked ? coords[0] : null,
    longitude: coords.length === 2 && locationConsent?.checked ? coords[1] : null
  };
  message.textContent = "Submitting your report securely…";
  message.classList.add("visible");

  fetch(`${window.location.origin}/api/welfare-cases`, {
    method: "POST",
    headers: { Accept: "application/json", "Content-Type": "application/json", Authorization: `Bearer ${token}` },
    body: JSON.stringify(payload)
  }).then(async (response) => {
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(Object.values(data.errors || {}).flat().join(" ") || data.message || "Could not submit the report.");
    for (const file of reportForm.querySelector('[name="evidence"]')?.files || []) {
      const upload = new FormData();
      upload.append("file", file);
      const uploaded = await fetch(`${window.location.origin}/api/welfare-cases/${data.challenge.id}/evidence`, {
        method: "POST",
        headers: { Accept: "application/json", Authorization: `Bearer ${token}` },
        body: upload
      });
      if (!uploaded.ok) throw new Error("The report was saved, but one or more files could not be uploaded.");
    }
    message.textContent = `Your report was submitted securely (reference ${data.challenge.id}). ${data.emergency_notice || ""}`;
    reportForm.reset();
  }).catch((error) => {
    message.textContent = error.message || "The report could not be submitted. Please try again.";
  });
});

document.querySelector(".report-consent span")?.replaceChildren(document.createTextNode("I understand this report will be shared with authorized KensGlobal welfare personnel so they can respond. I have reviewed the privacy notice."));
document.querySelector('#workerReportForm [name="evidence"] + small')?.replaceChildren(document.createTextNode("Files are uploaded to private storage and made available only to authorized welfare personnel."));
const workerAcknowledgement = document.querySelector('.report-consent input[name="acknowledgement"]');
if (workerAcknowledgement) workerAcknowledgement.setAttribute("aria-label", "I consent to submit this report to authorized KensGlobal welfare personnel");
