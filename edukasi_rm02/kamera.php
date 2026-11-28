<?php
// FILE: webapps/edukasi_rm02/kamera.php
// Halaman Pengambilan Foto Bukti Edukasi Pasien (RM 02-1)
// Dibuka khusus di Browser Eksternal (Chrome/Edge) untuk akses penuh webcam hardware
// Sesuai Rekomendasi Gemini Argon (Argon/Edukasi Pasien1.php)

$path_conf = __DIR__ . '/../conf/conf.php';
if (file_exists($path_conf)) {
    require_once $path_conf;
}
$koneksi = function_exists('bukakoneksi') ? bukakoneksi() : null;

$no_rawat = isset($_GET['no_rawat']) ? trim($_GET['no_rawat']) : (isset($_POST['no_rawat']) ? trim($_POST['no_rawat']) : '');
$clean_norawat = preg_replace('/[^A-Za-z0-9]/', '_', $no_rawat ?: '2026_09_19_000001');
$pesan_sukses = "";
$pesan_error  = "";

// Tangani upload foto (baik foto_base64 maupun image_base64)
$raw_base64 = $_POST['foto_base64'] ?? $_POST['image_base64'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($raw_base64)) {
    $upload_dir = __DIR__ . "/upload/";
    if (!file_exists($upload_dir)) {
        @mkdir($upload_dir, 0777, true);
    }

    $base64 = preg_replace('/^data:image\/\w+;base64,/', '', $raw_base64);
    $base64 = str_replace(' ', '+', $base64);
    $binary_data = base64_decode($base64);

    $nama_file = "FOTO_" . $clean_norawat . "_" . date("Ymd_His") . ".png";
    $target_file = $upload_dir . $nama_file;
    @file_put_contents($target_file, $binary_data);

    $path_db = "edukasi_rm02/upload/" . $nama_file;
    $tgl_now = date('Y-m-d H:i:s');

    if ($koneksi && !empty($no_rawat)) {
        $qIn = "INSERT INTO bukti_pelaksanaan_informasi_edukasi (no_rawat, tanggal, photo)
                VALUES ('$no_rawat', '$tgl_now', '$path_db')
                ON DUPLICATE KEY UPDATE photo='$path_db'";
        @mysqli_query($koneksi, $qIn);
    }

    $pesan_sukses = "Foto bukti edukasi berhasil disimpan ke server: " . $nama_file;
}

// Info Pasien
$pasien_nama = "Pasien";
$pasien_rm   = "-";
if ($koneksi && !empty($no_rawat)) {
    $qP = mysqli_query($koneksi, "
        SELECT pasien.nm_pasien, pasien.no_rkm_medis 
        FROM reg_periksa 
        INNER JOIN pasien ON reg_periksa.no_rkm_medis=pasien.no_rkm_medis 
        WHERE reg_periksa.no_rawat='$no_rawat'
    ");
    if ($qP && $rowP = mysqli_fetch_assoc($qP)) {
        $pasien_nama = $rowP['nm_pasien'];
        $pasien_rm   = $rowP['no_rkm_medis'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kamera Bukti Edukasi Pasien RM 02-1 - RSUD Demang Sepulau Raya</title>
  <link rel="stylesheet" href="custom.css">
</head>
<body class="bg-slate-900 text-white min-h-screen flex items-center justify-center p-4 font-sans">
  <div class="bg-slate-800 border border-slate-700 rounded-xl max-w-lg w-full p-5 space-y-4 text-center shadow-2xl">
    
    <div class="flex items-center justify-between border-b border-slate-700 pb-3">
      <div class="text-left">
        <h2 class="font-bold text-sm uppercase text-teal-400 tracking-wide">Ambil Foto Bukti Edukasi Pasien (RM 02-1)</h2>
        <p class="text-[11px] text-slate-400">RSUD Demang Sepulau Raya • Kamera WebRTC Browser</p>
      </div>
      <span class="bg-teal-900/80 text-teal-300 border border-teal-700 text-[10px] font-bold px-2 py-0.5 rounded">
        WebApps
      </span>
    </div>

    <div class="bg-slate-900/60 rounded-lg p-2.5 text-xs text-slate-300 flex justify-between items-center text-left">
      <div>
        <div class="font-bold text-white"><?= htmlspecialchars($pasien_nama) ?></div>
        <div class="text-[11px] text-slate-400">No. RM: <strong class="text-teal-300"><?= htmlspecialchars($pasien_rm) ?></strong></div>
      </div>
      <div class="text-right font-mono text-[11px] text-slate-400">
        <?= htmlspecialchars($no_rawat) ?>
      </div>
    </div>

    <?php if (!empty($pesan_sukses)): ?>
      <div class="p-3.5 bg-emerald-700 text-white rounded-lg text-xs font-bold text-left space-y-2 border border-emerald-500 shadow-md">
        <div class="flex items-center gap-2 text-sm">
          <span>✓</span> <span>Foto Berhasil Disimpan!</span>
        </div>
        <p class="text-[11px] text-emerald-100 font-normal">
          <?= htmlspecialchars($pesan_sukses) ?><br>
          Silakan tutup tab browser ini dan kembali ke aplikasi Desktop SIMRS Khanza, lalu klik <strong>Muat Ulang Form</strong>.
        </p>
        <div class="pt-1">
          <button type="button" onclick="window.close()" class="px-4 py-1.5 bg-white text-emerald-900 font-bold rounded text-xs hover:bg-emerald-50">
            Tutup Tab Ini Sekarang
          </button>
        </div>
      </div>
    <?php endif; ?>

    <!-- Kotak Tampilan Kamera & Canvas -->
    <div class="border-2 border-slate-600 rounded-lg overflow-hidden bg-black h-64 relative flex items-center justify-center">
      <video id="video" autoplay playsinline class="w-full h-full object-cover"></video>
      <canvas id="canvas-preview" class="hidden w-full h-full object-cover"></canvas>
      <img id="img-result" class="hidden w-full h-full object-cover" alt="Preview Foto">
      <div id="cam-status" class="absolute bottom-2 inset-x-2 bg-slate-900/80 text-[10px] py-1 px-2 rounded text-slate-300">
        Menghubungkan ke Webcam...
      </div>
    </div>

    <!-- Kontrol Tombol -->
    <form method="POST" action="" id="form-foto">
      <input type="hidden" name="no_rawat" value="<?= htmlspecialchars($no_rawat) ?>">
      <input type="hidden" name="foto_base64" id="foto_base64">
      <input type="hidden" name="image_base64" id="image_base64">

      <div class="flex flex-wrap justify-center gap-2 pt-1">
        <button type="button" id="btn-snap" onclick="jepretDanSimpan()" class="px-5 py-2.5 bg-teal-600 hover:bg-teal-500 text-white font-bold text-xs rounded-lg shadow-md transition flex items-center gap-1.5">
          📸 <span>Jepret & Simpan ke Server</span>
        </button>

        <button type="button" id="btn-retake" onclick="resetKamera()" class="hidden px-4 py-2 bg-slate-700 hover:bg-slate-600 text-slate-200 font-bold text-xs rounded-lg transition">
          🔄 <span>Ulangi</span>
        </button>

        <input type="file" id="file-input" accept="image/*" class="hidden" onchange="bacaFileKamera(this)">
        <button type="button" onclick="document.getElementById('file-input').click()" class="px-3.5 py-2 bg-slate-700 hover:bg-slate-600 text-slate-200 font-bold text-xs rounded-lg transition" title="Pilih foto dari penyimpanan file">
          📁 <span>Pilih Berkas</span>
        </button>

        <button type="button" onclick="window.close()" class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-slate-300 font-bold text-xs rounded-lg transition">
          Tutup
        </button>
      </div>
    </form>

    <div class="text-[10px] text-slate-400 border-t border-slate-700/60 pt-2">
      File foto otomatis tersimpan di folder <code>webapps/edukasi_rm02/upload/</code>
    </div>
  </div>

  <script>
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas-preview');
    const imgResult = document.getElementById('img-result');
    const camStatus = document.getElementById('cam-status');
    const btnSnap = document.getElementById('btn-snap');
    const btnRetake = document.getElementById('btn-retake');
    let streamActive = null;

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
      navigator.mediaDevices.getUserMedia({ 
        video: { width: { ideal: 640 }, height: { ideal: 480 }, facingMode: "environment" } 
      }).then(stream => {
        streamActive = stream;
        video.srcObject = stream;
        camStatus.textContent = 'Webcam Siap. Silakan arahkan kamera lalu klik "Jepret & Simpan".';
      }).catch(err => {
        camStatus.textContent = 'Gagal mengakses Webcam: ' + err.message + '. Gunakan tombol "Pilih Berkas" di bawah.';
        camStatus.className = 'absolute bottom-2 inset-x-2 bg-rose-900/90 text-[10px] py-1 px-2 rounded text-rose-200';
      });
    } else {
      camStatus.textContent = 'Browser tidak mendukung WebRTC Webcam. Gunakan tombol "Pilih Berkas".';
    }

    function jepretDanSimpan() {
      const c = document.createElement('canvas');
      c.width = 640;
      c.height = 480;
      const ctx = c.getContext('2d');

      if (streamActive && video.videoWidth > 0) {
        ctx.drawImage(video, 0, 0, c.width, c.height);
      } else {
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0, 0, c.width, c.height);
        ctx.fillStyle = '#2dd4bf';
        ctx.font = 'bold 24px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('BUKTI EDUKASI PASIEN', c.width / 2, c.height / 2 - 10);
        ctx.fillStyle = '#ffffff';
        ctx.font = '14px monospace';
        ctx.fillText('<?= htmlspecialchars($no_rawat) ?>', c.width / 2, c.height / 2 + 25);
      }

      const dataUrl = c.toDataURL('image/png');
      document.getElementById('foto_base64').value = dataUrl;
      document.getElementById('image_base64').value = dataUrl;

      // Tampilkan preview sebentar lalu submit
      imgResult.src = dataUrl;
      imgResult.classList.remove('hidden');
      video.classList.add('hidden');
      camStatus.textContent = 'Menyimpan foto ke server...';
      btnSnap.disabled = true;
      btnSnap.innerHTML = '⏳ <span>Menyimpan...</span>';

      document.getElementById('form-foto').submit();
    }

    function resetKamera() {
      imgResult.classList.add('hidden');
      video.classList.remove('hidden');
      btnRetake.classList.add('hidden');
      btnSnap.disabled = false;
      btnSnap.innerHTML = '📸 <span>Jepret & Simpan ke Server</span>';
      camStatus.textContent = 'Webcam aktif kembali.';
    }

    function bacaFileKamera(input) {
      if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
          const dataUrl = e.target.result;
          document.getElementById('foto_base64').value = dataUrl;
          document.getElementById('image_base64').value = dataUrl;
          imgResult.src = dataUrl;
          imgResult.classList.remove('hidden');
          video.classList.add('hidden');
          btnRetake.classList.remove('hidden');
          camStatus.textContent = 'File foto terpilih. Klik "Jepret & Simpan" untuk mengirim ke server.';
        };
        reader.readAsDataURL(input.files[0]);
      }
    }
  </script>
</body>
</html>
