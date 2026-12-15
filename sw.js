// Service Worker untuk Notifikasi Otomatis Undangan Pernikahan
self.addEventListener("install", function (event) {
  self.skipWaiting();
});

self.addEventListener("activate", function (event) {
  event.waitUntil(self.clients.claim());
});

// Terima jadwal acara dari halaman utama dan jadwalkan notifikasi sistem
let scheduledTimer = null;

self.addEventListener("message", function (event) {
  const data = event.data;
  if (!data || data.type !== "SCHEDULE_WEDDING_NOTIF") return;

  if (scheduledTimer) {
    clearTimeout(scheduledTimer);
  }

  const targetTime = Number(data.targetTime);
  const couple = data.couple || "Mempelai";
  const location = data.location || "";
  const delay = targetTime - Date.now();

  const showWeddingNotification = () => {
    self.registration.showNotification(`Hari Ini Pernikahan ${couple}!`, {
      body: `Acara akad & resepsi pernikahan ${couple} dimulai sekarang${location ? " di " + location : ""}.`,
      icon: "https://cdn-icons-png.flaticon.com/512/833/833472.png",
      badge: "https://cdn-icons-png.flaticon.com/512/833/833472.png",
      vibrate: [200, 100, 200],
      tag: "wedding-event-notif",
      renotify: true,
    });
  };

  if (delay <= 0) {
    // Jika sudah masuk waktunya saat dibuka, langsung tampilkan notifikasi
    showWeddingNotification();
  } else if (delay <= 2147483647) {
    // Jadwalkan tepat saat hitung mundur mencapai 00:00:00:00
    scheduledTimer = setTimeout(showWeddingNotification, delay);
  }
});

// Buka halaman undangan ketika notifikasi di HP/laptop diklik tamu
self.addEventListener("notificationclick", function (event) {
  event.notification.close();
  event.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then(function (clientList) {
      if (clientList.length > 0) {
        return clientList[0].focus();
      }
      return self.clients.openWindow("./index.php");
    }),
  );
});
