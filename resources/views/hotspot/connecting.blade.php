<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Menghubungkan ke WiFi · {{ $wifiSsid }}</title>
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
  <div class="card bg-black bg-opacity-75 border-secondary shadow-lg text-center" style="width: 100%; max-width: 400px;">
    <div class="card-body p-4">
      <div class="spinner-border text-danger mb-3" role="status" aria-hidden="true"></div>
      <h5 class="fw-bold mb-1">Mengaktifkan Koneksi WiFi...</h5>
      <p class="small text-secondary mb-3">
        Akun <span class="text-light fw-semibold">{{ $user->name }}</span> terverifikasi.
        Mengirim otorisasi ke router MikroTik...
      </p>

      <form id="mikrotikAuthForm" method="POST" action="{{ $linkLoginOnly }}">
        <input type="hidden" name="username" value="{{ $mikrotikUsername }}">
        <input type="hidden" name="password" value="{{ $ephemeralPassword }}">
        <input type="hidden" name="dst" value="{{ $successUrl }}">
        <input type="hidden" name="popup" value="true">
        <button type="submit" class="btn btn-sm btn-outline-danger">
          <i class="bi bi-arrow-right-circle me-1"></i>Lanjutkan Manual Jika Tidak Otomatis
        </button>
      </form>
    </div>
  </div>

  <script>
    window.addEventListener("DOMContentLoaded", function () {
      var form = document.getElementById("mikrotikAuthForm");
      if (form) form.submit();
    });
  </script>
</body>
</html>
