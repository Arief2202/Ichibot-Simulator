@guest
  {{-- Modal Peringatan Mode Tamu (muncul setiap membuka / refresh halaman sebagai guest) --}}
  <div class="modal fade" id="guestWarningModal" tabindex="-1" aria-labelledby="guestWarningModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-warning shadow-lg">
        <div class="modal-header border-warning bg-warning bg-opacity-10 py-2">
          <h6 id="guestWarningModalTitle" class="modal-title fw-bold text-warning d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            Peringatan Mode Tamu
          </h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body py-3">
          <p class="mb-0 small text-light" style="line-height: 1.55;">
            Jika bermain sebagai tamu akan ada potensi plan hilang!, hubungi admin untuk menjadi anggota
          </p>
        </div>
        <div class="modal-footer border-secondary py-2">
          <a href="{{ route('login') }}" class="btn btn-sm btn-danger fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1"></i>Login
          </a>
          <button type="button" class="btn btn-sm btn-outline-light" data-bs-dismiss="modal">
            Lanjut Sebagai Tamu
          </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    window.addEventListener("DOMContentLoaded", function () {
      var el = document.getElementById("guestWarningModal");
      if (el && window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
      }
    });
  </script>
@endguest
