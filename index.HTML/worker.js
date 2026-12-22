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
      locationStatus.textContent = "Location attached to this local demo form only.";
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

  const urgency = urgencySelect?.value;
  const emergencyNote = urgency === "Critical / Emergency SOS"
    ? " If you are in immediate danger, contact local emergency services now; this form is not monitored."
    : "";
  message.textContent = `Demo only: your report has not been sent or saved. Connect a secure, access-controlled welfare service before collecting real reports.${emergencyNote}`;
  message.classList.add("visible");
});
