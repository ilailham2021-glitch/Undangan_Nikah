document.addEventListener("DOMContentLoaded", async function () {
  const urlParams = new URLSearchParams(window.location.search);
  const waFromUrl = (urlParams.get("wa") || "").replace(/\D/g, "");
  const toFromUrl = (urlParams.get("to") || "").trim();

  const guestDisplay = document.getElementById("guest-display");
  const guestNameInput = document.getElementById("guest-name");
  const guestPhoneInput = document.getElementById("guest-phone");

  if (waFromUrl && guestPhoneInput && guestPhoneInput.value === "") {
    guestPhoneInput.value = waFromUrl;
  }

  let currentVisitorKey = "";

  // 1. Catat Kunjungan Tamu & Cek Apakah Sudah Pernah RSVP
  try {
    const visitRes = await fetch("api_visit.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ wa: waFromUrl, to: toFromUrl }),
    });
    const visitData = await visitRes.json();

    if (visitData.success) {
      currentVisitorKey = visitData.visitor_key || "";
      if (visitData.nama_tamu) {
        if (guestDisplay) guestDisplay.textContent = visitData.nama_tamu;
        if (guestNameInput && guestNameInput.value === "") {
          guestNameInput.value = visitData.nama_tamu;
        }
      }
      if (visitData.no_whatsapp && guestPhoneInput && guestPhoneInput.value === "") {
        guestPhoneInput.value = visitData.no_whatsapp;
      }
    }
  } catch (err) {}

  // 2. Toggle Menu Seluler
  const menuBtn = document.getElementById("mobile-menu-toggle");
  const mobileMenu = document.getElementById("mobile-menu");
  if (menuBtn && mobileMenu) {
    menuBtn.addEventListener("click", function () {
      const isHidden = mobileMenu.hasAttribute("hidden");
      if (isHidden) {
        mobileMenu.removeAttribute("hidden");
        menuBtn.setAttribute("aria-expanded", "true");
      } else {
        mobileMenu.setAttribute("hidden", "");
        menuBtn.setAttribute("aria-expanded", "false");
      }
    });
  }

  // 3. Hitung Mundur Dinamis & Notifikasi Otomatis HP/Laptop
  const countdownIso = document.body.getAttribute("data-countdown") || "2027-01-24T08:00:00+07:00";
  const coupleNames = document.body.getAttribute("data-couple") || "Mempelai";
  const eventLoc = document.body.getAttribute("data-location") || "";
  const targetDate = new Date(countdownIso).getTime();

  let notifSudahTampil = false;

  async function daftarkanNotifikasiOtomatis() {
    if (!("Notification" in window)) return;

    if (Notification.permission === "default") {
      try {
        await Notification.requestPermission();
      } catch (e) {}
    }

    if ("serviceWorker" in navigator && Notification.permission === "granted") {
      try {
        const reg = await navigator.serviceWorker.register("sw.js");
        await navigator.serviceWorker.ready;
        if (reg.active) {
          reg.active.postMessage({
            type: "SCHEDULE_WEDDING_NOTIF",
            targetTime: targetDate,
            couple: coupleNames,
            location: eventLoc,
          });
        }
      } catch (err) {}
    }
  }

  daftarkanNotifikasiOtomatis();

  document.addEventListener(
    "pointerdown",
    function onFirstTouch() {
      if ("Notification" in window && Notification.permission === "default") {
        daftarkanNotifikasiOtomatis();
      }
      document.removeEventListener("pointerdown", onFirstTouch);
    },
    { once: true },
  );

  function picuNotifikasiSekarang() {
    if (notifSudahTampil) return;
    notifSudahTampil = true;

    const judulNotif = `Hari Ini Pernikahan ${coupleNames}!`;
    const isiNotif = `Acara akad & resepsi pernikahan ${coupleNames} dimulai sekarang${eventLoc ? " di " + eventLoc : ""}.`;

    if ("Notification" in window && Notification.permission === "granted") {
      if ("serviceWorker" in navigator) {
        navigator.serviceWorker.ready.then(function (reg) {
          reg.showNotification(judulNotif, {
            body: isiNotif,
            icon: "https://cdn-icons-png.flaticon.com/512/833/833472.png",
            tag: "wedding-event-notif",
          });
        });
      } else {
        new Notification(judulNotif, { body: isiNotif });
      }
    }

    const banner = document.createElement("div");
    banner.style.cssText =
      "position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:9999;" +
      "background:var(--color-primary,#43467F);color:var(--color-on-primary,#fff);" +
      "padding:14px 22px;border-radius:16px;box-shadow:0 10px 25px rgba(0,0,0,0.2);" +
      "max-width:92vw;text-align:center;font-size:14px;line-height:1.4;";
    banner.innerHTML = `<strong>${judulNotif}</strong><br><span>${isiNotif}</span>`;
    document.body.appendChild(banner);
  }

  function updateCountdown() {
    const now = Date.now();
    const diff = targetDate - now;

    if (diff <= 0) {
      const dEl = document.getElementById("cd-days");
      const hEl = document.getElementById("cd-hours");
      const mEl = document.getElementById("cd-mins");
      const sEl = document.getElementById("cd-secs");

      if (dEl) dEl.textContent = "00";
      if (hEl) hEl.textContent = "00";
      if (mEl) mEl.textContent = "00";
      if (sEl) sEl.textContent = "00";

      picuNotifikasiSekarang();
      return;
    }

    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff / (1000 * 60 * 60)) % 24);
    const mins = Math.floor((diff / (1000 * 60)) % 60);
    const secs = Math.floor((diff / 1000) % 60);

    const dEl = document.getElementById("cd-days");
    const hEl = document.getElementById("cd-hours");
    const mEl = document.getElementById("cd-mins");
    const sEl = document.getElementById("cd-secs");

    if (dEl) dEl.textContent = String(days).padStart(2, "0");
    if (hEl) hEl.textContent = String(hours).padStart(2, "0");
    if (mEl) mEl.textContent = String(mins).padStart(2, "0");
    if (sEl) sEl.textContent = String(secs).padStart(2, "0");
  }

  updateCountdown();
  setInterval(updateCountdown, 1000);

  // 4. Muat & Kirim Form RSVP
  const rsvpForm = document.getElementById("rsvp-form");
  const wishesList = document.getElementById("wishes-list");
  const wishCounter = document.getElementById("wish-counter");
  const rsvpSuccess = document.getElementById("rsvp-success");

  function formatWaktu(dateStr) {
    if (!dateStr) return "Baru saja";
    const d = new Date(dateStr.replace(" ", "T"));
    if (isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
  }

  function buatKartuUcapan(item) {
    const initials = (item.nama_tamu || "TM")
      .split(/\s+/)
      .slice(0, 2)
      .map((w) => w.charAt(0).toUpperCase())
      .join("");

    const card = document.createElement("article");
    card.className = "card wish-card";

    const header = document.createElement("header");
    header.className = "wish-header";

    const authorBox = document.createElement("div");
    authorBox.className = "wish-author";

    const avatar = document.createElement("span");
    avatar.className = "avatar-circle";
    avatar.textContent = initials || "TM";

    const meta = document.createElement("div");
    const nameSpan = document.createElement("span");
    nameSpan.className = "title-md block";
    nameSpan.textContent = item.nama_tamu;

    const subSpan = document.createElement("span");
    subSpan.className = "label-sm text-muted";
    subSpan.textContent = formatWaktu(item.created_at) + " • " + item.jumlah_tamu;

    meta.appendChild(nameSpan);
    meta.appendChild(subSpan);
    authorBox.appendChild(avatar);
    authorBox.appendChild(meta);

    const badge = document.createElement("span");
    badge.className = item.status_kehadiran === "Hadir" ? "status-pill status-hadir" : "status-pill status-neutral";
    badge.textContent = item.status_kehadiran;

    header.appendChild(authorBox);
    header.appendChild(badge);

    const body = document.createElement("p");
    body.className = "body-md text-muted";
    body.textContent = item.ucapan;

    card.appendChild(header);
    card.appendChild(body);
    return card;
  }

  async function muatSemuaUcapan() {
    if (!wishesList) return;
    try {
      const res = await fetch("api_rsvp.php");
      const result = await res.json();
      if (result.success && Array.isArray(result.data)) {
        wishesList.innerHTML = "";
        result.data.forEach((item) => wishesList.appendChild(buatKartuUcapan(item)));
        if (wishCounter) wishCounter.textContent = result.total + " Ucapan";
      }
    } catch (err) {}
  }

  muatSemuaUcapan();

  if (rsvpForm && wishesList) {
    rsvpForm.addEventListener("submit", async function (e) {
      e.preventDefault();
      const submitBtn = rsvpForm.querySelector('button[type="submit"]');
      const payload = {
        nama: document.getElementById("guest-name").value.trim(),
        phone: document.getElementById("guest-phone").value.trim(),
        status: document.getElementById("guest-status").value,
        jumlah: document.getElementById("guest-count").value,
        ucapan: document.getElementById("guest-wish").value.trim(),
        visitor_key: currentVisitorKey,
      };

      if (!payload.nama || !payload.ucapan) return;
      if (submitBtn) submitBtn.disabled = true;

      try {
        const res = await fetch("api_rsvp.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload),
        });
        const result = await res.json();

        if (result.success) {
          if (guestDisplay && result.nama_tamu) {
            guestDisplay.textContent = result.nama_tamu;
          }
          if (rsvpSuccess) rsvpSuccess.removeAttribute("hidden");
          rsvpForm.reset();
          if (result.nama_tamu && guestNameInput) guestNameInput.value = result.nama_tamu;
          if (payload.phone && guestPhoneInput) guestPhoneInput.value = payload.phone;
          await muatSemuaUcapan();
        } else {
          alert(result.message || "Gagal menyimpan RSVP.");
        }
      } catch (err) {
        alert("Gagal terhubung ke server.");
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  // 5. Salin Rekening
  document.querySelectorAll(".copy-btn").forEach(function (btn) {
    btn.addEventListener("click", function () {
      const acc = btn.getAttribute("data-copy-account");
      const label = btn.querySelector(".copy-label");
      if (navigator.clipboard && acc) navigator.clipboard.writeText(acc).catch(() => {});
      if (label) {
        label.textContent = "Tersalin!";
        setTimeout(() => (label.textContent = "Salin"), 2000);
      }
    });
  });

  // 6. Lightbox Galeri
  const lightbox = document.getElementById("lightbox");
  const lightboxImg = document.getElementById("lightbox-img");
  const lightboxCaption = document.getElementById("lightbox-caption");
  const lightboxClose = document.getElementById("lightbox-close");

  document.querySelectorAll(".gallery-trigger").forEach(function (trigger) {
    trigger.addEventListener("click", function () {
      const src = trigger.getAttribute("data-lightbox-src");
      const caption = trigger.getAttribute("data-lightbox-caption");
      if (lightbox && lightboxImg && src) {
        lightboxImg.src = src;
        if (lightboxCaption) lightboxCaption.textContent = caption || "Foto Prewedding";
        lightbox.removeAttribute("hidden");
      }
    });
  });

  if (lightboxClose && lightbox) {
    lightboxClose.addEventListener("click", () => lightbox.setAttribute("hidden", ""));
    lightbox.addEventListener("click", (e) => {
      if (e.target === lightbox) lightbox.setAttribute("hidden", "");
    });
  }
});
