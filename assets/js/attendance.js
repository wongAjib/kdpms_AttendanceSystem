/**
 * KDPMS Attendance System — Attendance JS
 * Mengelola GPS, kamera, capture foto, dan submit absensi.
 */

(function () {
  'use strict';

  // ── State ────────────────────────────────────────────────
  let stream       = null;
  let capturedBlob = null;
  let gpsData      = { lat: null, lng: null, accuracy: null };
  let gpsReady     = false;

  // ── Elements ─────────────────────────────────────────────
  const video        = document.getElementById('video');
  const canvas       = document.getElementById('canvas');
  const previewImg   = document.getElementById('previewImg');
  const overlay      = document.getElementById('cameraOverlay');
  const gpsStatus    = document.getElementById('gpsStatus');
  const gpsText      = document.getElementById('gpsText');
  const btnStart     = document.getElementById('btnStart');
  const btnCapture   = document.getElementById('btnCapture');
  const btnConfirm   = document.getElementById('btnConfirm');
  const startBtn     = document.getElementById('startCameraBtn');
  const captureBtn   = document.getElementById('captureBtn');
  const retakeBtn    = document.getElementById('retakeBtn');
  const submitBtn    = document.getElementById('submitBtn');
  const fileInput    = document.getElementById('fileInput');
  const btnFileSubmit = document.getElementById('btnFileSubmit');
  const fileSubmitBtn = document.getElementById('fileSubmitBtn');
  const timeDisplay  = document.getElementById('currentTime');

  // ── Clock ────────────────────────────────────────────────
  function updateClock() {
    if (!timeDisplay) return;
    const now = new Date();
    timeDisplay.textContent = now.toLocaleTimeString('id-ID', {
      hour: '2-digit', minute: '2-digit', second: '2-digit'
    });
  }
  updateClock();
  setInterval(updateClock, 1000);

  // ── GPS ──────────────────────────────────────────────────
  function initGPS() {
    if (!navigator.geolocation) {
      setGpsStatus('error', 'GPS tidak didukung browser ini. Lokasi tidak akan tercatat.');
      gpsReady = true; // Tetap boleh absen tanpa GPS
      return;
    }

    navigator.geolocation.getCurrentPosition(
      (pos) => {
        gpsData = {
          lat: pos.coords.latitude.toFixed(8),
          lng: pos.coords.longitude.toFixed(8),
          accuracy: Math.round(pos.coords.accuracy),
        };
        gpsReady = true;
        setGpsStatus('acquired',
          `GPS Terdeteksi (±${gpsData.accuracy}m) — Lat: ${gpsData.lat}, Lng: ${gpsData.lng}`
        );
      },
      (err) => {
        gpsReady = true; // Tetap lanjut, GPS opsional
        const msgs = {
          1: 'Izin GPS ditolak. Lokasi tidak akan tercatat.',
          2: 'Lokasi tidak dapat ditentukan. Pastikan GPS aktif.',
          3: 'Waktu permintaan GPS habis. Lokasi tidak tercatat.',
        };
        setGpsStatus('error', msgs[err.code] || 'GPS error. Lokasi tidak akan tercatat.');
      },
      { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
    );
  }

  function setGpsStatus(type, text) {
    gpsStatus.className = `gps-status ${type} mb-3`;
    gpsText.textContent = text;
  }

  // ── Camera ───────────────────────────────────────────────
  startBtn?.addEventListener('click', startCamera);

  async function startCamera() {
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false,
      });
      video.srcObject = stream;
      await video.play();

      overlay.style.display = 'none';
      btnStart.style.display = 'none';
      btnCapture.style.display = 'block';
    } catch (err) {
      console.error('Camera error:', err);
      alert('Tidak dapat mengakses kamera.\nPastikan izin kamera sudah diberikan.\n\nGunakan opsi "Upload Foto" di bawah sebagai alternatif.');
    }
  }

  // ── Capture ──────────────────────────────────────────────
  captureBtn?.addEventListener('click', () => {
    if (!stream) return;

    canvas.width  = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');

    // Mirror flip (selfie mode)
    ctx.translate(canvas.width, 0);
    ctx.scale(-1, 1);
    ctx.drawImage(video, 0, 0);
    ctx.setTransform(1, 0, 0, 1, 0, 0); // reset

    // Konversi ke base64 JPEG
    const base64 = canvas.toDataURL('image/jpeg', 0.85);

    // Tampilkan preview
    previewImg.src = base64;
    previewImg.style.display = 'block';
    video.style.display = 'none';
    capturedBlob = base64;

    // Hentikan stream sementara
    stream.getTracks().forEach(t => t.pause?.());

    btnCapture.style.display = 'none';
    btnConfirm.style.display = 'block';
  });

  // ── Retake ───────────────────────────────────────────────
  retakeBtn?.addEventListener('click', () => {
    previewImg.style.display = 'none';
    video.style.display      = 'block';
    capturedBlob             = null;

    // Lanjutkan stream
    stream?.getTracks().forEach(t => t.enabled = true);

    btnCapture.style.display = 'block';
    btnConfirm.style.display = 'none';
  });

  // ── Submit (kamera) ──────────────────────────────────────
  submitBtn?.addEventListener('click', submitAttendance);

  async function submitAttendance() {
    if (!capturedBlob) {
      showToast('Ambil foto terlebih dahulu.', 'warning');
      return;
    }

    if (!gpsReady) {
      showToast('Tunggu deteksi GPS selesai...', 'warning');
      return;
    }

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mengirim...';
    showLoading('Mengirim absensi...');

    const url = (typeof ATTENDANCE_MODE !== 'undefined' && ATTENDANCE_MODE === 'checkout')
      ? CHECKOUT_URL : CHECKIN_URL;

    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('photo_data', capturedBlob);
    if (gpsData.lat) formData.append('lat', gpsData.lat);
    if (gpsData.lng) formData.append('lng', gpsData.lng);

    try {
      const res  = await fetch(url, { method: 'POST', body: formData });
      const text = await res.text();
      let data;
      try {
        data = JSON.parse(text);
      } catch (jsonErr) {
        console.error('Server response:', text);
        throw new Error('Respon server tidak valid');
      }
      hideLoading();

      if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => { window.location.href = DASHBOARD_URL; }, 1800);
      } else {
        showToast(data.message || 'Terjadi kesalahan.', 'danger');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="bi bi-send-check"></i> Kirim Absensi';
      }
    } catch (err) {
      hideLoading();
      console.error('Submission error:', err);
      showToast(err.message === 'Respon server tidak valid' ? 'Respon server tidak valid. Silakan periksa konsol browser.' : 'Gagal terhubung ke server. Periksa koneksi internet.', 'danger');
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="bi bi-send-check"></i> Kirim Absensi';
    }
  }

  // ── File Upload Fallback ──────────────────────────────────
  fileInput?.addEventListener('change', function () {
    if (this.files && this.files[0]) {
      btnFileSubmit.style.display = 'block';
    } else {
      btnFileSubmit.style.display = 'none';
    }
  });

  fileSubmitBtn?.addEventListener('click', async function () {
    if (!fileInput.files || !fileInput.files[0]) {
      showToast('Pilih foto terlebih dahulu.', 'warning');
      return;
    }

    this.disabled = true;
    this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mengirim...';
    showLoading('Mengirim absensi...');

    const url = (typeof ATTENDANCE_MODE !== 'undefined' && ATTENDANCE_MODE === 'checkout')
      ? CHECKOUT_URL : CHECKIN_URL;

    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('photo', fileInput.files[0]);
    if (gpsData.lat) formData.append('lat', gpsData.lat);
    if (gpsData.lng) formData.append('lng', gpsData.lng);

    try {
      const res  = await fetch(url, { method: 'POST', body: formData });
      const text = await res.text();
      let data;
      try {
        data = JSON.parse(text);
      } catch (jsonErr) {
        console.error('Server response:', text);
        throw new Error('Respon server tidak valid');
      }
      hideLoading();

      if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => { window.location.href = DASHBOARD_URL; }, 1800);
      } else {
        showToast(data.message || 'Terjadi kesalahan.', 'danger');
        this.disabled = false;
        this.innerHTML = '<i class="bi bi-send-check"></i> Kirim Absensi';
      }
    } catch (err) {
      hideLoading();
      console.error('Submission error:', err);
      showToast(err.message === 'Respon server tidak valid' ? 'Respon server tidak valid. Silakan periksa konsol browser.' : 'Gagal terhubung ke server.', 'danger');
      this.disabled = false;
      this.innerHTML = '<i class="bi bi-send-check"></i> Kirim Absensi';
    }
  });

  // ── Init ─────────────────────────────────────────────────
  initGPS();

})();
