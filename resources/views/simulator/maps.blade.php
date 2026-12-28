<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pilih Lintasan · Ichibot Simulator</title>

  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body>
  <div class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 pb-3 border-bottom border-secondary-subtle">
      <div>
        <h4 class="fw-bold mb-1 text-light">
          <i class="bi bi-map-fill text-danger me-2"></i>Pilih Lintasan
        </h4>
        <p class="text-secondary small mb-0">Pilih arena lintasan yang tersedia lalu tekan Play untuk masuk ke simulator.</p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge text-bg-secondary font-mono">{{ $tracks->count() }} Lintasan</span>
        @auth
          <span class="small text-secondary d-none d-sm-inline">
            <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
            <span class="badge {{ auth()->user()->roleBadgeClass() }} ms-1 text-uppercase">{{ auth()->user()->roleLabel() }}</span>
          </span>
          @if (auth()->user()->canManageBattles())
            <a href="{{ route('panitia.battles.index') }}" class="btn btn-sm btn-outline-warning fw-semibold">
              <i class="bi bi-trophy-fill me-1"></i>Battle Panitia
            </a>
          @endif
          @if (auth()->user()->canManageTracks())
            <a href="{{ route('admin.tracks.index') }}" class="btn btn-sm btn-outline-danger fw-semibold">
              <i class="bi bi-map me-1"></i>Kelola Lintasan
            </a>
          @endif
          @if (auth()->user()->canManageUsers())
            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary fw-semibold">
              <i class="bi bi-people me-1"></i>Kelola Users
            </a>
          @endif
          <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-outline-info fw-semibold">
            <i class="bi bi-person-gear me-1"></i>Edit Profil
          </a>
          <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-box-arrow-right"></i>
            </button>
          </form>
        @else
          <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light fw-semibold">
            <i class="bi bi-box-arrow-in-right me-1"></i>Login
          </a>
        @endauth
      </div>
    </div>

    @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    @endif

    @if (session('error'))
      <div class="alert alert-warning alert-dismissible fade show py-2 small" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
      </div>
    @endif

    {{-- Undangan Battle Aktif (Otomatis muncul saat Panitia assign user ini ke slot Merah/Biru/dst.) --}}
    @if (isset($myBattles) && $myBattles->isNotEmpty())
      <div class="d-flex flex-column gap-2 mb-4">
        @foreach ($myBattles as $item)
          @php
            $b = $item['battle'];
            $sl = $item['slot'];
            $slotBg = $sl['color'] ?? '#e11d48';
            $slotFg = \App\Support\ColorHelper::contrastText($slotBg);
          @endphp
          <div class="card border-warning bg-warning bg-opacity-10">
            <div class="card-body py-3 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
              <div class="d-flex align-items-center gap-3">
                <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0"
                  style="width: 40px; height: 40px; background: {{ $slotBg }}; color: {{ $slotFg }};">
                  <i class="bi bi-trophy-fill"></i>
                </span>
                <div>
                  <div class="fw-bold text-light">
                    Battle Aktif: {{ $b->title }}
                    <span class="badge text-bg-dark font-mono ms-1">{{ $b->code }}</span>
                  </div>
                  <div class="small text-light-emphasis">
                    Lintasan: <strong>{{ $b->track?->name }}</strong> · Posisi Anda:
                    <span class="badge rounded-pill ms-1 fw-semibold" style="background: {{ $slotBg }}; color: {{ $slotFg }};">
                      Start {{ $sl['label'] }}
                    </span>
                  </div>
                </div>
              </div>
              <a href="{{ route('battle.play', $b->code) }}" class="btn btn-warning text-dark fw-bold btn-sm px-3">
                <i class="bi bi-play-fill me-1"></i>Masuk Battle
              </a>
            </div>
          </div>
        @endforeach
      </div>
    @endif

    @if ($tracks->isEmpty())
      <div class="card bg-black bg-opacity-50 border-secondary text-center p-5">
        <div class="text-secondary mb-2"><i class="bi bi-exclamation-triangle fs-2"></i></div>
        <h6 class="text-light">Belum ada lintasan aktif</h6>
        <p class="small text-secondary mb-0">Pastikan database sudah dimigrasi (`php artisan migrate --seed`) atau aktifkan lintasan dari panel admin.</p>
      </div>
    @else
      <div class="row g-3">
        @foreach ($tracks as $track)
          @php
            $starts = $track->config_json['starts'] ?? [];
            $isRaster = $track->track_type === 'raster' && $track->image_path;
          @endphp
          <div class="col-12 col-sm-6 col-lg-4">
            <div class="card h-100 sim-map-card bg-black bg-opacity-50 border-secondary-subtle overflow-hidden">
              <a href="{{ route('simulator.play', $track->slug) }}" class="text-decoration-none">
                <div class="sim-map-thumb d-flex align-items-center justify-content-center position-relative">
                  @if ($isRaster)
                    <img src="{{ $track->image_path }}" alt="{{ $track->name }}" loading="lazy" class="sim-map-img" data-auto-horizontal="1">
                  @else
                    <canvas class="sim-map-vector-canvas" data-vector-slug="{{ $track->slug }}"></canvas>
                  @endif
                  <span class="badge position-absolute top-0 end-0 m-2 {{ $isRaster ? 'text-bg-danger' : 'text-bg-info' }}">
                    {{ $isRaster ? 'Lomba' : 'Latihan' }}
                  </span>
                </div>
              </a>

              <div class="card-body d-flex flex-column p-3">
                <h6 class="card-title fw-bold text-light mb-1">{{ $track->name }}</h6>
                <p class="card-text small text-secondary mb-3">{{ $track->description ?: 'Arena line follower' }}</p>

                @if (count($starts) > 0)
                  <div class="d-flex flex-wrap align-items-center gap-1 mb-3">
                    <span class="small text-secondary me-1" style="font-size: 0.72rem;">Start:</span>
                    @foreach ($starts as $st)
                      <span class="badge rounded-pill border border-secondary-subtle bg-dark text-light d-inline-flex align-items-center gap-1 fw-normal">
                        <span class="sim-start-dot" style="background: {{ $st['color'] ?? '#94a3b8' }}"></span>
                        {{ $st['label'] ?? ucfirst($st['id'] ?? 'Start') }}
                      </span>
                    @endforeach
                  </div>
                @endif

                <div class="mt-auto">
                  <a href="{{ route('simulator.play', $track->slug) }}" class="btn btn-success btn-sm w-100 fw-semibold d-inline-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-play-fill"></i> Play
                  </a>
                </div>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  @include('partials.guest-warning-modal')
  <script>
    // Otomatis putar preview thumbnail lintasan vertikal (tinggi > lebar) menjadi horizontal 90° CW
    document.querySelectorAll('img[data-auto-horizontal="1"]').forEach((img) => {
      const rotateIfPortrait = () => {
        if (!img.naturalWidth || !img.naturalHeight || img.dataset.rotatedDone) return;
        if (img.naturalHeight > img.naturalWidth) {
          img.dataset.rotatedDone = "1";
          const c = document.createElement("canvas");
          c.width = img.naturalHeight;
          c.height = img.naturalWidth;
          const ctx = c.getContext("2d");
          if (ctx) {
            ctx.translate(c.width, 0);
            ctx.rotate(Math.PI / 2);
            ctx.drawImage(img, 0, 0);
            img.src = c.toDataURL("image/png");
          }
        }
      };
      if (img.complete) rotateIfPortrait();
      else img.addEventListener("load", rotateIfPortrait);
    });
  </script>
  <script type="module">
    import { TRACKS } from "{{ asset('simulator/js/engine/tracks.js') }}";
    import { renderArena } from "{{ asset('simulator/js/engine/renderer.js') }}";

    // Render preview asli lintasan vektor (Oval, Siku 90°, Zona Warna Terbalik) langsung ke canvas thumbnail
    function renderVectorThumbs() {
      document.querySelectorAll("canvas[data-vector-slug]").forEach((canvas) => {
        const slug = canvas.getAttribute("data-vector-slug");
        const track = TRACKS.find((t) => t.id === slug);
        if (track) {
          renderArena(canvas, track, [], { zoom: 1, insetBottom: 0, bgColor: "#faf9f5" });
        }
      });
    }

    renderVectorThumbs();
    window.addEventListener("resize", renderVectorThumbs);
  </script>
</body>
</html>
