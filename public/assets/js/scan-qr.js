document.addEventListener("DOMContentLoaded", () => {
  const messageBox = document.getElementById("message-box");

  function showMessage(text, type = "success") {
    messageBox.innerHTML = `<div class="message ${type}">${text}</div>`;
  }

  const qrScanner = new Html5Qrcode("qr-video");

  // Start camera automatically
  qrScanner
    .start(
      { facingMode: "environment" },
      { fps: 10, qrbox: { width: 250, height: 250 } },
      qrCodeMessage => {
        // When QR is detected
        showMessage("QR detected! Processing...", "success");
        sendQRValue(qrCodeMessage);
        qrScanner.stop();
      },
      errorMessage => {
        // Uncomment for debug: console.log(`Scan error: ${errorMessage}`);
      }
    )
    .catch(err => {
      console.error("Camera error:", err);
      showMessage("Cannot access camera.", "error");
    });

  function sendQRValue(qrValue) {
    fetch(window.location.href, {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: `qr_value=${encodeURIComponent(qrValue)}`
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) showMessage(data.message, "success");
        else showMessage(data.error || "Error scanning QR", "error");
      })
      .catch(() => showMessage("Network error.", "error"));
  }
});
