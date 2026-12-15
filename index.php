<?php
require_once '../config.php';

// Ambil pengaturan undangan dari database
$cfg = $pdo->query("SELECT * FROM invitation_settings WHERE id = 1")->fetch();
$galeri = $pdo->query("SELECT * FROM gallery_photos ORDER BY id ASC")->fetchAll();

// Format tanggal Indonesia
$bulanIndo = [
    1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
];
$hariIndo = [
    'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
];

$tsAcara = strtotime($cfg['tanggal_acara']);
$tanggalFormatted = $hariIndo[date('l', $tsAcara)] . ', ' . date('j', $tsAcara) . ' ' . $bulanIndo[(int)date('n', $tsAcara)] . ' ' . date('Y', $tsAcara);
$isoCountdown = date('Y-m-d', $tsAcara) . 'T08:00:00+07:00';

// Nama tamu awal (kosong jika belum RSVP, kecuali sudah ada di cookie)
$cookieGuestName = trim($_COOKIE['guest_rsvp_name'] ?? '');
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= htmlspecialchars($cfg['tema_latar']) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Undangan Pernikahan — <?= htmlspecialchars($cfg['nama_panggilan_wanita'] . ' & ' . $cfg['nama_panggilan_pria']) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Raleway:wght@400;500;600;700&family=Red+Hat+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body data-countdown="<?= htmlspecialchars($isoCountdown) ?>">
  data-countdown="<?= htmlspecialchars($isoCountdown) ?>"
  data-couple="<?= htmlspecialchars($cfg['nama_panggilan_wanita'] . ' & ' . $cfg['nama_panggilan_pria']) ?>"
  data-location="<?= htmlspecialchars($cfg['tempat_akad']) ?>"

  <div class="page-wrapper">
    <!-- Top Navigation -->
    <header class="site-header">
      <div class="container header-inner">
        <a href="#beranda" class="brand">
          <span class="material-symbols-outlined icon-filled text-primary" aria-hidden="true">favorite</span>
          <span class="brand-title"><?= htmlspecialchars($cfg['nama_panggilan_wanita'] . ' & ' . $cfg['nama_panggilan_pria']) ?></span>
        </a>

        <nav class="nav-desktop" aria-label="Navigasi utama">
          <a href="#mempelai" class="nav-link">Mempelai</a>
          <a href="#acara" class="nav-link">Acara</a>
          <a href="#galeri" class="nav-link">Galeri</a>
          <a href="#hadiah" class="nav-link">Amplop Digital</a>
        </nav>

        <div class="header-actions">
          <a href="#rsvp" class="btn btn-primary btn-sm">Isi RSVP</a>
          <button id="mobile-menu-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" class="btn-icon mobile-only">
            <span class="material-symbols-outlined" aria-hidden="true">menu</span>
          </button>
        </div>
      </div>

      <div id="mobile-menu" hidden class="mobile-menu">
        <nav class="nav-mobile" aria-label="Navigasi seluler">
          <a href="#mempelai" class="mobile-link">Mempelai</a>
          <a href="#acara" class="mobile-link">Jadwal Acara</a>
          <a href="#galeri" class="mobile-link">Galeri Prewedding</a>
          <a href="#hadiah" class="mobile-link">Amplop Digital</a>
          <a href="#rsvp" class="mobile-link text-primary">Form RSVP &amp; Ucapan</a>
        </nav>
      </div>
    </header>

    <main class="main-content">
      <!-- Hero Section -->
      <section id="beranda" class="section-alt border-bottom">
        <div class="container section-padding hero-grid">
          <div class="hero-text">
            <div class="badge-pill">
              <span class="material-symbols-outlined text-primary" aria-hidden="true">calendar_month</span>
              <span class="badge-label"><?= htmlspecialchars($tanggalFormatted) ?></span>
            </div>

            <div class="hero-heading-group">
              <p class="subtitle-tertiary">Walimatul Ursy • <?= htmlspecialchars($cfg['kota_acara']) ?></p>
              <h1 class="display-lg"><?= htmlspecialchars($cfg['nama_panggilan_wanita'] . ' & ' . $cfg['nama_panggilan_pria']) ?></h1>
              <p class="body-lg text-muted">
                Dengan memohon rahmat dan ridho Allah SWT, kami mengundang Bapak/Ibu/Saudara/i untuk hadir memberikan doa restu pada hari bahagia pernikahan kami.
              </p>
            </div>

            <!-- Countdown Strip -->
            <div class="countdown-grid" aria-label="Hitung mundur menuju akad nikah">
              <div class="countdown-box">
                <span id="cd-days" class="countdown-num">00</span>
                <span class="countdown-label">Hari</span>
              </div>
              <div class="countdown-box">
                <span id="cd-hours" class="countdown-num">00</span>
                <span class="countdown-label">Jam</span>
              </div>
              <div class="countdown-box">
                <span id="cd-mins" class="countdown-num">00</span>
                <span class="countdown-label">Menit</span>
              </div>
              <div class="countdown-box">
                <span id="cd-secs" class="countdown-num">00</span>
                <span class="countdown-label">Detik</span>
              </div>
            </div>

            <div class="hero-buttons">
              <a href="#rsvp" class="btn btn-primary">
                <span class="material-symbols-outlined" aria-hidden="true">edit_note</span>
                <span>Isi Form RSVP &amp; Ucapan</span>
              </a>
              <a href="#acara" class="btn btn-secondary">
                <span>Lihat Jadwal Acara</span>
              </a>
            </div>
          </div>

          <div class="hero-media">
            <div class="card-frame">
              <img src="<?= htmlspecialchars($cfg['foto_hero']) ?>" alt="Foto prewedding" class="hero-img">
              <div class="guest-banner">
                <span class="material-symbols-outlined icon-filled text-tertiary" aria-hidden="true">verified</span>
                <span class="body-md">Tamu Undangan:</span>
                <span id="guest-display" class="title-md text-primary"><?= htmlspecialchars($cookieGuestName) ?></span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Couple Profile -->
      <section id="mempelai" class="container section-padding">
        <div class="couple-grid">
          <div class="crest-card">
            <img src="<?= htmlspecialchars($cfg['foto_ilustrasi']) ?>" alt="Ilustrasi undangan pernikahan" class="crest-img">
            <p class="body-md text-muted italic">
              “Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri supaya kamu merasa tenteram kepadanya.” — QS. Ar-Rum: 21
            </p>
          </div>

          <div class="couple-details">
            <div class="section-heading">
              <span class="eyebrow">Assalamu’alaikum Warahmatullahi Wabarakatuh</span>
              <h2 class="display-md">Mempelai Berbahagia</h2>
            </div>

            <div class="grid-2-col">
              <article class="card">
                <header class="card-header">
                  <span class="eyebrow text-tertiary">Mempelai Wanita</span>
                  <h3 class="headline-md"><?= htmlspecialchars($cfg['nama_lengkap_wanita']) ?></h3>
                </header>
                <p class="body-md text-muted"><?= htmlspecialchars($cfg['ortu_wanita']) ?></p>
              </article>

              <article class="card">
                <header class="card-header">
                  <span class="eyebrow text-tertiary">Mempelai Pria</span>
                  <h3 class="headline-md"><?= htmlspecialchars($cfg['nama_lengkap_pria']) ?></h3>
                </header>
                <p class="body-md text-muted"><?= htmlspecialchars($cfg['ortu_pria']) ?></p>
              </article>
            </div>
          </div>
        </div>
      </section>

      <!-- Event Schedule Section -->
      <section id="acara" class="section-alt border-y">
        <div class="container section-padding flex-col-xl">
          <div class="section-heading max-prose">
            <span class="eyebrow">Rangkaian Acara</span>
            <h2 class="display-md">Waktu &amp; Lokasi Pernikahan</h2>
            <p class="body-lg text-muted">
              Merupakan kehormatan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir pada rangkaian acara berikut.
            </p>
          </div>

          <div class="grid-2-col">
            <!-- Akad Nikah -->
            <article class="card card-lg justify-between">
              <div class="flex-col-md">
                <header class="event-header">
                  <div>
                    <span class="eyebrow text-tertiary">Sesi Pertama</span>
                    <h3 class="headline-lg">Akad Nikah</h3>
                  </div>
                  <span class="icon-circle" aria-hidden="true">
                    <span class="material-symbols-outlined">mosque</span>
                  </span>
                </header>

                <div class="event-meta">
                  <div class="meta-row">
                    <span class="material-symbols-outlined text-primary" aria-hidden="true">calendar_month</span>
                    <span class="title-md"><?= htmlspecialchars($tanggalFormatted) ?></span>
                  </div>
                  <div class="meta-row">
                    <span class="material-symbols-outlined text-primary" aria-hidden="true">schedule</span>
                    <span class="body-lg text-muted"><?= htmlspecialchars($cfg['jam_akad']) ?></span>
                  </div>
                  <div class="meta-row items-start">
                    <span class="material-symbols-outlined text-primary" aria-hidden="true">location_on</span>
                    <span class="body-md text-muted"><?= htmlspecialchars($cfg['tempat_akad']) ?></span>
                  </div>
                </div>
              </div>

              <footer class="card-footer">
                <a href="<?= htmlspecialchars($cfg['maps_akad']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                  <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                  <span>Buka Peta Lokasi</span>
                </a>
              </footer>
            </article>

            <!-- Resepsi -->
            <article class="card card-lg justify-between">
              <div class="flex-col-md">
                <header class="event-header">
                  <div>
                    <span class="eyebrow text-tertiary">Sesi Kedua</span>
                    <h3 class="headline-lg">Resepsi Pernikahan</h3>
                  </div>
                  <span class="icon-circle" aria-hidden="true">
                    <span class="material-symbols-outlined">celebration</span>
                  </span>
                </header>

                <div class="event-meta">
                  <div class="meta-row">
                    <span class="material-symbols-outlined text-primary" aria-hidden="true">calendar_month</span>
                    <span class="title-md"><?= htmlspecialchars($tanggalFormatted) ?></span>
                  </div>
                  <div class="meta-row">
                    <span class="material-symbols-outlined text-primary" aria-hidden="true">schedule</span>
                    <span class="body-lg text-muted"><?= htmlspecialchars($cfg['jam_resepsi']) ?></span>
                  </div>
                  <div class="meta-row items-start">
                    <span class="material-symbols-outlined text-primary" aria-hidden="true">location_on</span>
                    <span class="body-md text-muted"><?= htmlspecialchars($cfg['tempat_resepsi']) ?></span>
                  </div>
                </div>
              </div>

              <footer class="card-footer">
                <a href="<?= htmlspecialchars($cfg['maps_resepsi']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                  <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                  <span>Buka Peta Lokasi</span>
                </a>
              </footer>
            </article>
          </div>
        </div>
      </section>

      <!-- Prewedding Gallery (Grid Otomatis Menyesuaikan Jumlah Foto) -->
      <section id="galeri" class="container section-padding flex-col-xl">
        <div class="gallery-header">
          <div class="section-heading">
            <span class="eyebrow">Momen Prewedding</span>
            <h2 class="display-md">Galeri Foto &amp; Kisah Kami</h2>
          </div>
          <span class="body-md text-muted">Ketuk foto untuk memperbesar tampilan</span>
        </div>

        <div class="gallery-dynamic-grid">
          <?php foreach ($galeri as $foto): ?>
            <button type="button"
                    data-lightbox-src="<?= htmlspecialchars($foto['image_url']) ?>"
                    data-lightbox-caption="<?= htmlspecialchars($foto['judul'] . ' — ' . $foto['keterangan']) ?>"
                    class="gallery-card gallery-trigger">
              <img src="<?= htmlspecialchars($foto['image_url']) ?>" alt="<?= htmlspecialchars($foto['judul']) ?>" class="gallery-img">
              <div class="gallery-caption">
                <span class="title-md"><?= htmlspecialchars($foto['judul']) ?></span>
                <span class="body-md text-muted"><?= htmlspecialchars($foto['keterangan']) ?></span>
              </div>
            </button>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- RSVP & Ucapan Tamu -->
      <section id="rsvp" class="section-alt border-y">
        <div class="container section-padding grid-2-col items-start">
          <div class="card card-lg">
            <div class="section-heading">
              <span class="eyebrow">Konfirmasi Kehadiran</span>
              <h2 class="display-md">Form RSVP &amp; Ucapan</h2>
              <p class="body-md text-muted">
                Silakan isi nama dan konfirmasi kehadiran Anda agar nama Anda tercatat sebagai tamu undangan.
              </p>
            </div>

            <div id="rsvp-success" hidden role="status" class="alert-success">
              <span class="material-symbols-outlined icon-filled text-primary" aria-hidden="true">check_circle</span>
              <div>
                <strong class="title-md block">Terima kasih! Konfirmasi Anda telah tercatat.</strong>
                <span class="body-md text-muted">Nama Anda sudah diperbarui di undangan &amp; daftar tamu.</span>
              </div>
            </div>

            <form id="rsvp-form" class="form-stack">
              <label class="form-group">
                <span class="form-label">Nama Lengkap Tamu</span>
                <input id="guest-name" type="text" required value="<?= htmlspecialchars($cookieGuestName) ?>" placeholder="Contoh: Nadia Putri &amp; Pasangan" class="form-input">
              </label>

              <label class="form-group">
                <span class="form-label">Nomor WhatsApp</span>
                <div class="input-icon-wrapper">
                  <span aria-hidden="true" class="material-symbols-outlined input-icon">call</span>
                  <input id="guest-phone" type="tel" inputmode="numeric" placeholder="0812-3456-7890" class="form-input has-icon">
                </div>
              </label>

              <div class="grid-2-col-sm">
                <label class="form-group">
                  <span class="form-label">Status Kehadiran</span>
                  <select id="guest-status" class="form-input">
                    <option value="Hadir">Hadir</option>
                    <option value="InsyaAllah Hadir">InsyaAllah Hadir</option>
                    <option value="Berhalangan">Maaf, Berhalangan</option>
                  </select>
                </label>

                <label class="form-group">
                  <span class="form-label">Jumlah Tamu</span>
                  <select id="guest-count" class="form-input">
                    <option value="1 Orang">1 Orang</option>
                    <option value="2 Orang" selected>2 Orang</option>
                    <option value="3+ Keluarga">3+ Keluarga</option>
                  </select>
                </label>
              </div>

              <label class="form-group">
                <span class="form-label">Ucapan &amp; Doa Restu</span>
                <textarea id="guest-wish" rows="3" required placeholder="Tuliskan doa terbaik untuk kedua mempelai..." class="form-input"></textarea>
              </label>

              <button type="submit" class="btn btn-primary btn-full">
                <span class="material-symbols-outlined" aria-hidden="true">send</span>
                <span>Kirim Konfirmasi RSVP</span>
              </button>
            </form>
          </div>

          <div class="flex-col-lg">
            <div class="wishes-header">
              <div>
                <span class="eyebrow text-tertiary">Doa Restu Tamu</span>
                <h3 class="headline-lg">Ucapan &amp; Kehadiran</h3>
              </div>
              <div class="badge-pill">
                <span id="wish-counter" class="badge-count">0 Ucapan</span>
              </div>
            </div>

            <div id="wishes-list" class="flex-col-md"></div>
          </div>
        </div>
      </section>

      <!-- Digital Gift / Amplop Digital -->
      <section id="hadiah" class="container section-padding flex-col-xl">
        <div class="section-heading max-prose">
          <span class="eyebrow">Tanda Kasih</span>
          <h2 class="display-md">Amplop Digital</h2>
          <p class="body-md text-muted">
            Doa restu Bapak/Ibu/Saudara/i merupakan karunia yang sangat berarti bagi kami. Apabila berhalangan hadir dan ingin mengirimkan tanda kasih, dapat melalui rekening berikut.
          </p>
        </div>

        <div class="grid-2-col">
          <article class="card bank-card">
            <div>
              <span class="eyebrow text-tertiary"><?= htmlspecialchars($cfg['bank1_nama']) ?></span>
              <span class="bank-number"><?= htmlspecialchars($cfg['bank1_norek']) ?></span>
              <span class="body-md text-muted">a.n. <?= htmlspecialchars($cfg['bank1_an']) ?></span>
            </div>
            <button type="button" data-copy-account="<?= htmlspecialchars(preg_replace('/\s+/', '', $cfg['bank1_norek'])) ?>" class="btn btn-secondary btn-sm copy-btn">
              <span class="material-symbols-outlined" aria-hidden="true">content_copy</span>
              <span class="copy-label">Salin</span>
            </button>
          </article>

          <article class="card bank-card">
            <div>
              <span class="eyebrow text-tertiary"><?= htmlspecialchars($cfg['bank2_nama']) ?></span>
              <span class="bank-number"><?= htmlspecialchars($cfg['bank2_norek']) ?></span>
              <span class="body-md text-muted">a.n. <?= htmlspecialchars($cfg['bank2_an']) ?></span>
            </div>
            <button type="button" data-copy-account="<?= htmlspecialchars(preg_replace('/\s+/', '', $cfg['bank2_norek'])) ?>" class="btn btn-secondary btn-sm copy-btn">
              <span class="material-symbols-outlined" aria-hidden="true">content_copy</span>
              <span class="copy-label">Salin</span>
            </button>
          </article>
        </div>
      </section>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
      <div class="container footer-inner">
        <div>
          <span class="headline-md block"><?= htmlspecialchars($cfg['nama_panggilan_wanita'] . ' & ' . $cfg['nama_panggilan_pria']) ?></span>
          <span class="body-md text-muted"><?= htmlspecialchars($tanggalFormatted . ' • ' . $cfg['kota_acara']) ?></span>
        </div>
        <span class="body-md text-muted">Wassalamu’alaikum Warahmatullahi Wabarakatuh</span>
      </div>
    </footer>

    <!-- Gallery Lightbox Modal -->
    <div id="lightbox" hidden class="lightbox-backdrop" role="dialog" aria-modal="true" aria-label="Pratinjau foto prewedding">
      <div class="lightbox-dialog">
        <div class="lightbox-top">
          <span id="lightbox-caption" class="title-md">Foto Prewedding</span>
          <button id="lightbox-close" type="button" aria-label="Tutup pratinjau" class="btn-icon">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
          </button>
        </div>
        <img id="lightbox-img" src="" alt="Pratinjau foto prewedding" class="lightbox-image">
      </div>
    </div>
  </div>

  <script src="script.js"></script>
  <script src="sw.js"></script>
</body>
</html>