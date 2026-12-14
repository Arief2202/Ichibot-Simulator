@extends('admin.layout')

@section('title', $isEdit ? 'Edit Lintasan' : 'Tambah Lintasan')

@section('content')
  @php
    $cfg = $track->config_json ?? [];
    $rawStarts = $cfg['starts'] ?? [];
    if (empty($rawStarts) && !empty($cfg['start'])) {
      $rawStarts = [[
        'id' => 'red',
        'label' => 'Start',
        'color' => '#e11d48',
        'start' => $cfg['start'],
      ]];
    }
    $initialStarts = array_map(function ($s) {
      return [
        'id' => $s['id'] ?? 'red',
        'label' => $s['label'] ?? 'Merah',
        'color' => $s['color'] ?? '#e11d48',
        'x' => $s['start']['x'] ?? 300,
        'y' => $s['start']['y'] ?? 300,
        'heading_deg' => round(rad2deg((float) ($s['start']['heading'] ?? 0)), 1),
        'finish_ax' => $s['finish']['a']['x'] ?? '',
        'finish_ay' => $s['finish']['a']['y'] ?? '',
        'finish_bx' => $s['finish']['b']['x'] ?? '',
        'finish_by' => $s['finish']['b']['y'] ?? '',
        'waypoints' => array_values($s['waypoints'] ?? []),
      ];
    }, $rawStarts);
    $finish = $cfg['finish'] ?? null;
  @endphp

  <div class="d-flex align-items-center justify-content-between mb-3">
    <h4 class="fw-bold mb-0">
      <i class="bi bi-map me-2 text-danger"></i>{{ $isEdit ? 'Edit Lintasan: ' . $track->name : 'Tambah Lintasan Baru' }}
    </h4>
    <a href="{{ route('admin.tracks.index') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
  </div>

  @if ($errors->any())
    <div class="alert alert-danger small">
      <ul class="mb-0 ps-3">
        @foreach ($errors->all() as $err)
          <li>{{ $err }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form id="trackForm" method="POST" enctype="multipart/form-data"
    action="{{ $isEdit ? route('admin.tracks.update', $track) : route('admin.tracks.store') }}">
    @csrf
    @if ($isEdit)
      @method('PUT')
    @endif

    <div class="row g-3">
      {{-- Info Dasar & File Gambar/SDF --}}
      <div class="col-lg-6">
        <div class="card bg-black bg-opacity-50 border-secondary-subtle h-100">
          <div class="card-header border-secondary-subtle fw-semibold small">Informasi Lintasan</div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-7">
                <label class="form-label small text-secondary">Nama Lintasan *</label>
                <input type="text" name="name" value="{{ old('name', $track->name) }}" required
                  class="form-control form-control-sm bg-dark text-light border-secondary">
              </div>
              <div class="col-md-5">
                <label class="form-label small text-secondary">Slug URL (otomatis jika kosong)</label>
                <input type="text" name="slug" value="{{ old('slug', $track->slug) }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono" placeholder="misal: arena_2026">
              </div>
              <div class="col-12">
                <label class="form-label small text-secondary">Deskripsi Singkat</label>
                <input type="text" name="description" value="{{ old('description', $track->description) }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Lapangan lomba · 6 × 3 m">
              </div>
              <div class="col-md-4">
                <label class="form-label small text-secondary">Tipe Lintasan</label>
                <select name="track_type" class="form-select form-select-sm bg-dark text-light border-secondary">
                  <option value="raster" {{ old('track_type', $track->track_type) === 'raster' ? 'selected' : '' }}>Raster (PNG + SDF)</option>
                  <option value="vector" {{ old('track_type', $track->track_type) === 'vector' ? 'selected' : '' }}>Vector (Bawaan)</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small text-secondary">Urutan Tampil</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $track->sort_order ?? 0) }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
              </div>
              <div class="col-md-4 d-flex align-items-end">
                <div class="form-check form-switch mb-1">
                  <input class="form-check-input" type="checkbox" role="switch" id="isVisible" name="is_visible" value="1"
                    {{ old('is_visible', $track->is_visible ?? true) ? 'checked' : '' }}>
                  <label class="form-check-label small fw-semibold" for="isVisible">Tampilkan (Show)</label>
                </div>
              </div>

              <div class="col-md-4">
                <label class="form-label small text-secondary">Lebar (mm)</label>
                <input id="inputWidthMm" type="number" name="width_mm" value="{{ old('width_mm', $track->width_mm) }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
              </div>
              <div class="col-md-4">
                <label class="form-label small text-secondary">Tinggi (mm)</label>
                <input id="inputHeightMm" type="number" name="height_mm" value="{{ old('height_mm', $track->height_mm) }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
              </div>
              <div class="col-md-4">
                <label class="form-label small text-secondary">Grid SDF (mm/px)</label>
                <input id="inputGridMm" type="number" step="0.1" name="grid_mm" value="{{ old('grid_mm', $cfg['gridMm'] ?? 2) }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
              </div>

              <div class="col-12">
                <label class="form-label small text-secondary">Upload Gambar Lintasan (PNG/JPG/WebP)</label>
                <input id="inputImageFile" type="file" name="image_file" accept="image/png,image/jpeg,image/webp"
                  class="form-control form-control-sm bg-dark text-light border-secondary">
                @if ($track->image_path)
                  <div class="small text-secondary mt-1 font-mono">Gambar: {{ $track->image_path }}</div>
                @endif
                <div class="small text-info mt-1">
                  <i class="bi bi-magic me-1"></i>Cukup upload gambar track aslinya — file <b>*-sdf.png</b> otomatis di-generate di folder yang sama (kotak warna Merah/Biru/Kuning/Hijau otomatis diabaikan oleh sensor garis). Gambar vertikal juga otomatis diputar horizontal saat tampil &amp; play.
                </div>
              </div>

              <div class="col-12">
                <label class="form-label small text-secondary">Upload Peta Sensor SDF Manual <span class="text-secondary fw-normal">(Opsional — kosongkan untuk auto-generate)</span></label>
                <input type="file" name="sdf_file" accept="image/png"
                  class="form-control form-control-sm bg-dark text-light border-secondary">
                @if ($track->sdf_path)
                  <div class="small text-secondary mt-1 font-mono">SDF saat ini: {{ $track->sdf_path }}</div>
                @endif
                @if ($isEdit && $track->image_path)
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="regenerate_sdf" value="1" id="regenerateSdf">
                    <label class="form-check-label small text-warning" for="regenerateSdf">
                      Generate ulang file SDF otomatis dari gambar track saat ini
                    </label>
                  </div>
                @endif
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- Titik Start Dinamis (2, 3, 4+ Warna) & Garis Finish --}}
      <div class="col-lg-6">
        <div class="card bg-black bg-opacity-50 border-secondary-subtle mb-3">
          <div class="card-header border-secondary-subtle d-flex align-items-center justify-content-between">
            <span class="fw-semibold small">Titik Start Dinamis (Merah, Biru, Kuning, Hijau, dst.)</span>
            <button type="button" id="btnAddStartRow" class="btn btn-xs btn-outline-info">
              <i class="bi bi-plus-lg me-1"></i>Tambah Warna Start
            </button>
          </div>
          <div class="card-body">
            <input type="hidden" name="starts_json" id="startsJsonInput">
            <div id="startsRowsWrap" class="d-flex flex-column gap-2"></div>
            <div class="small text-secondary mt-2">
              Koordinat <b>X, Y</b> dalam milimeter (berdasarkan orientasi asli gambar), <b>Arah (°)</b>: `0` = kanan, `90` = atas, `180` = kiri, `-90` = bawah.
            </div>
          </div>
        </div>

        <div class="card bg-black bg-opacity-50 border-secondary-subtle">
          <div class="card-header border-secondary-subtle d-flex align-items-center justify-content-between">
            <span class="fw-semibold small">Garis Finish Umum (Opsional — dipakai jika Finish per warna tidak diisi)</span>
            <button type="button" id="btnClearFinish" class="btn btn-xs btn-outline-secondary">Hapus Finish Umum</button>
          </div>
          <div class="card-body">
            <div class="row g-2">
              <div class="col-3">
                <label class="form-label form-label-xs text-secondary">A.x (mm)</label>
                <input id="finishAx" type="number" step="0.5" name="finish_ax" value="{{ old('finish_ax', $finish['a']['x'] ?? '') }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
              </div>
              <div class="col-3">
                <label class="form-label form-label-xs text-secondary">A.y (mm)</label>
                <input id="finishAy" type="number" step="0.5" name="finish_ay" value="{{ old('finish_ay', $finish['a']['y'] ?? '') }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
              </div>
              <div class="col-3">
                <label class="form-label form-label-xs text-secondary">B.x (mm)</label>
                <input id="finishBx" type="number" step="0.5" name="finish_bx" value="{{ old('finish_bx', $finish['b']['x'] ?? '') }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
              </div>
              <div class="col-3">
                <label class="form-label form-label-xs text-secondary">B.y (mm)</label>
                <input id="finishBy" type="number" step="0.5" name="finish_by" value="{{ old('finish_by', $finish['b']['y'] ?? '') }}"
                  class="form-control form-control-sm bg-dark text-light border-secondary font-mono">
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- Interactive Live Track Preview (Klik & Drag untuk pasang Start Merah/Biru/dst & Finish) --}}
      <div class="col-12">
        <div class="card bg-black bg-opacity-50 border-secondary-subtle">
          <div class="card-header border-secondary-subtle d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
              <span class="fw-semibold small text-light">
                <i class="bi bi-crosshair text-danger me-1"></i>Preview Interaktif Lintasan (Atur Posisi Start &amp; Finish)
              </span>
              <div class="text-secondary" style="font-size: 0.74rem;">
                Pilih target di bawah: untuk <b>Start</b> klik &amp; tahan lalu tarik arah robot; untuk <b>Finish per warna</b> (misal Finish Merah / Finish Biru) cukup <b>klik titik ujung A lalu klik titik ujung B</b> melintasi garis finish!
              </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span id="previewHoverCoord" class="badge text-bg-dark border border-secondary font-mono small">X: - · Y: -</span>
              <button type="button" id="btnPreviewPan" class="btn btn-sm btn-outline-info d-inline-flex align-items-center gap-1"
                title="Mode Free Hand: klik &amp; tahan lalu geser lintasan (atau tahan Spasi / klik tengah mouse)">
                <i class="bi bi-hand-index-thumb"></i>
                <span>Free Hand</span>
              </button>
              <div class="btn-group btn-group-sm">
                <button type="button" id="previewZoomOut" class="btn btn-outline-secondary" title="Perkecil (Scroll Bawah)"><i class="bi bi-zoom-out"></i></button>
                <button type="button" id="previewZoomFit" class="btn btn-outline-secondary font-mono" title="Reset Zoom &amp; Posisi (Fit)">Fit</button>
                <button type="button" id="previewZoomIn" class="btn btn-outline-secondary" title="Perbesar (Scroll Atas)"><i class="bi bi-zoom-in"></i></button>
              </div>
            </div>
          </div>
          <div class="card-body p-2">
            {{-- Mode Selector Chips --}}
            <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
              <span class="small text-secondary me-1">Target Klik:</span>
              <div id="previewTargetChips" class="d-flex flex-wrap gap-1"></div>
            </div>

            {{-- Anti-Shortcut Waypoint Dots Toolbar --}}
            <div class="p-2 mb-2 rounded border border-info-subtle bg-dark bg-opacity-75">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-1">
                  <span class="small fw-semibold text-info me-1">
                    <i class="bi bi-bullseye me-1"></i>Dot Anti-Shortcut (Invisible):
                  </span>
                  <select id="wpStartSelect" class="form-select form-select-sm bg-black text-light border-secondary" style="width: auto; font-size: 0.76rem;"></select>
                  <button type="button" id="btnAutoAnalyzeWp" class="btn btn-xs btn-info text-dark fw-semibold">
                    <i class="bi bi-magic me-1"></i>Auto-Analisa Tikungan &amp; Simpang
                  </button>
                  <button type="button" id="btnWpModeAdd" class="btn btn-xs btn-outline-light fw-semibold">
                    <i class="bi bi-plus-circle me-1"></i>Tambah / Geser Dot
                  </button>
                  <button type="button" id="btnWpModeInsert" class="btn btn-xs btn-outline-primary fw-semibold"
                    title="Klik dot (atau klik kanan dot dari mode apa saja) untuk langsung sisipkan / ubah nomor urutnya">
                    <i class="bi bi-arrow-left-right me-1"></i>Sisip / Ubah #
                  </button>
                  <button type="button" id="btnWpModeBranch" class="btn btn-xs btn-outline-warning fw-semibold"
                    title="Buat cabang OR (beberapa titik bernomor sama — cukup lewati salah satu cabang)">
                    <i class="bi bi-signpost-split me-1"></i>Cabang OR
                  </button>
                  <button type="button" id="btnWpModeOrder" class="btn btn-xs btn-outline-success fw-semibold">
                    <i class="bi bi-list-ol me-1"></i>Urutkan (1,2,3…)
                  </button>
                  <button type="button" id="btnWpModeDelete" class="btn btn-xs btn-outline-danger fw-semibold">
                    <i class="bi bi-trash me-1"></i>Hapus Dot
                  </button>
                  <div class="btn-group btn-group-sm ms-1" role="group">
                    <button type="button" id="btnWpUndo" class="btn btn-xs btn-outline-secondary" title="Undo (Ctrl+Z)" disabled>
                      <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                    <button type="button" id="btnWpRedo" class="btn btn-xs btn-outline-secondary" title="Redo (Ctrl+Y)" disabled>
                      <i class="bi bi-arrow-clockwise"></i>
                    </button>
                  </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-1">
                  <div class="input-group input-group-sm" style="width: 132px;" title="Radius sentuh tiap dot dalam milimeter">
                    <span class="input-group-text bg-black text-secondary border-secondary px-2" style="font-size: 0.72rem;">r (mm)</span>
                    <input id="wpRadiusInput" type="number" min="15" max="300" step="5" value="45"
                      class="form-control bg-black text-light border-secondary font-mono px-1" style="font-size: 0.76rem;">
                    <button type="button" id="btnWpApplyRadius" class="btn btn-outline-secondary px-2" title="Terapkan radius ini ke semua dot warna aktif">
                      <i class="bi bi-check2-all"></i>
                    </button>
                  </div>
                  <div id="wpMirrorWrap" class="input-group input-group-sm" style="width: auto;">
                    <select id="wpMirrorTarget" class="form-select bg-black text-light border-secondary" style="width: auto; font-size: 0.74rem;"></select>
                    <button type="button" id="btnWpMirror" class="btn btn-warning text-dark fw-semibold" style="font-size: 0.74rem;">
                      <i class="bi bi-symmetry-vertical me-1"></i>Mirror Dot
                    </button>
                  </div>
                  <button type="button" id="btnWpClearAll" class="btn btn-xs btn-outline-secondary" title="Hapus semua dot warna aktif">
                    Kosongkan
                  </button>
                </div>
              </div>
              <div id="wpStatusText" class="text-secondary mt-1" style="font-size: 0.73rem;">
                Dot hanya terlihat di halaman Admin (tidak tampil saat Play/Battle). Robot wajib melewati urutan <b>1 → 2 → 3 → … → Finish</b> tanpa memotong jalur.
              </div>
            </div>

            {{-- Zoomable & Pannable Corel-Style Viewport Canvas --}}
            <div id="previewCanvasWrap" class="position-relative rounded border border-secondary-subtle overflow-hidden"
              style="background: #111827; height: 62vh; min-height: 360px; user-select: none; touch-action: none;">
              <div id="previewEmptyHint" class="position-absolute top-50 start-50 translate-middle text-center text-secondary p-4 small {{ $track->image_path ? 'd-none' : '' }}">
                <i class="bi bi-image fs-2 d-block mb-1"></i>
                Upload gambar lintasan terlebih dahulu untuk melihat preview dan menempatkan titik Start &amp; Finish secara visual.
              </div>
              <canvas id="trackPreviewCanvas" class="{{ $track->image_path ? '' : 'd-none' }}" style="cursor: crosshair; display: block; width: 100%; height: 100%;"></canvas>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="mt-3 d-flex justify-content-end gap-2">
      <a href="{{ route('admin.tracks.index') }}" class="btn btn-sm btn-outline-secondary">Batal</a>
      <button type="submit" class="btn btn-sm btn-danger fw-semibold px-4">
        <i class="bi bi-save me-1"></i>Simpan Lintasan
      </button>
    </div>
  </form>

  {{-- Modal Sisip / Ubah Nomor Urut Dot (buka via Klik Kanan di dot atau tombol Sisip / Ubah #) --}}
  <div class="modal fade" id="wpNumberModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-secondary shadow-lg">
        <div class="modal-header border-secondary py-2">
          <h6 id="wpNumberModalTitle" class="modal-title fw-semibold small">
            <i class="bi bi-arrow-left-right text-info me-1"></i>Ubah Urutan Dot
          </h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body p-3">
          <div class="mb-2">
            <label for="wpNewNumberInput" class="form-label small text-secondary mb-1">Nomor Urut Baru</label>
            <input id="wpNewNumberInput" type="number" min="1" step="1"
              class="form-control form-control-sm bg-black text-light border-info font-mono fs-5 text-center fw-bold">
            <div id="wpNewNumberHint" class="text-secondary mt-1" style="font-size: 0.72rem;"></div>
          </div>
          <div class="d-flex flex-column gap-1 small mt-2">
            <div class="form-check">
              <input class="form-check-input" type="radio" name="wpMoveMode" id="wpMoveModeInsert" value="insert" checked>
              <label class="form-check-label text-light" for="wpMoveModeInsert">
                <b>Sisipkan (Insert)</b> — geser nomor setelahnya (+1)
              </label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="wpMoveMode" id="wpMoveModeOr" value="or">
              <label class="form-check-label text-warning" for="wpMoveModeOr">
                <b>Gabung Cabang OR</b> — jadikan nomor ganda
              </label>
            </div>
          </div>
        </div>
        <div class="modal-footer border-secondary py-2 d-flex justify-content-between">
          <button id="btnWpModalDelete" type="button" class="btn btn-xs btn-outline-danger">
            <i class="bi bi-trash me-1"></i>Hapus
          </button>
          <div class="d-flex gap-1">
            <button type="button" class="btn btn-xs btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
            <button id="btnWpModalApply" type="button" class="btn btn-xs btn-info text-dark fw-semibold px-3">
              Terapkan
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script type="module">
    import { analyzeTrackWaypoints } from "/simulator/js/engine/track-analyzer.js";
    import { mirrorRules } from "/simulator/js/engine/tracks.js";
    import { contrastTextColor } from "/simulator/js/engine/renderer.js";

    const IS_EDIT = @json($isEdit);
    const PRESETS = [
      { id: "red", label: "Merah", color: "#e11d48" },
      { id: "blue", label: "Biru", color: "#3b5bdb" },
      { id: "yellow", label: "Kuning", color: "#eab308" },
      { id: "green", label: "Hijau", color: "#16a34a" },
    ];
    let starts = @json($initialStarts).map((s) => ({
      ...s,
      waypoints: Array.isArray(s.waypoints)
        ? s.waypoints.map((wp, i) => ({
            g: Number(wp.g) || i + 1,
            x: Number(wp.x) || 0,
            y: Number(wp.y) || 0,
            r: Number(wp.r) || 45,
          }))
        : [],
    }));

    const wrap = document.getElementById("startsRowsWrap");
    const jsonInput = document.getElementById("startsJsonInput");
    const widthInput = document.getElementById("inputWidthMm");
    const heightInput = document.getElementById("inputHeightMm");
    const gridInput = document.getElementById("inputGridMm");
    const fileInput = document.getElementById("inputImageFile");
    const finAx = document.getElementById("finishAx");
    const finAy = document.getElementById("finishAy");
    const finBx = document.getElementById("finishBx");
    const finBy = document.getElementById("finishBy");

    const previewCanvas = document.getElementById("trackPreviewCanvas");
    const previewWrap = document.getElementById("previewCanvasWrap");
    const previewEmpty = document.getElementById("previewEmptyHint");
    const previewChips = document.getElementById("previewTargetChips");
    const hoverCoordEl = document.getElementById("previewHoverCoord");
    const btnPreviewPan = document.getElementById("btnPreviewPan");
    const btnPreviewZoomFit = document.getElementById("previewZoomFit");

    // Waypoint toolbar elements
    const wpStartSelect = document.getElementById("wpStartSelect");
    const btnAutoAnalyzeWp = document.getElementById("btnAutoAnalyzeWp");
    const btnWpModeAdd = document.getElementById("btnWpModeAdd");
    const btnWpModeInsert = document.getElementById("btnWpModeInsert");
    const btnWpModeBranch = document.getElementById("btnWpModeBranch");
    const btnWpModeOrder = document.getElementById("btnWpModeOrder");
    const btnWpUndo = document.getElementById("btnWpUndo");
    const btnWpRedo = document.getElementById("btnWpRedo");
    const wpNumberModalEl = document.getElementById("wpNumberModal");
    const wpNumberModalTitle = document.getElementById("wpNumberModalTitle");
    const wpNewNumberInput = document.getElementById("wpNewNumberInput");
    const wpNewNumberHint = document.getElementById("wpNewNumberHint");
    const wpMoveModeInsert = document.getElementById("wpMoveModeInsert");
    const wpMoveModeOr = document.getElementById("wpMoveModeOr");
    const btnWpModalApply = document.getElementById("btnWpModalApply");
    const btnWpModalDelete = document.getElementById("btnWpModalDelete");
    const btnWpModeDelete = document.getElementById("btnWpModeDelete");
    const wpRadiusInput = document.getElementById("wpRadiusInput");
    const btnWpApplyRadius = document.getElementById("btnWpApplyRadius");
    const wpMirrorWrap = document.getElementById("wpMirrorWrap");
    const wpMirrorTarget = document.getElementById("wpMirrorTarget");
    const btnWpMirror = document.getElementById("btnWpMirror");
    const btnWpClearAll = document.getElementById("btnWpClearAll");
    const wpStatusText = document.getElementById("wpStatusText");

    const PREVIEW_ZOOM_MIN = 0.5;
    const PREVIEW_ZOOM_MAX = 16;
    let activeTarget = starts.length ? { type: "start", index: 0 } : { type: "finishA" };
    let activeWpStartIdx = 0;
    let wpOrderSequence = []; // array of waypoint indices already clicked during "Urutkan" mode
    let branchTargetG = null; // nomor grup aktif saat mode "Cabang OR" (mis. 40 -> klik area/dot untuk jadi #40 OR)
    let editingWpIdx = null;  // indeks dot yang sedang diubah nomornya lewat modal Sisip / Klik Kanan
    let draggingWpIdx = null;
    let dragWpPreSnap = null;
    let dragWpMoved = false;
    let dragStartPreSnap = null;
    const MAX_UNDO_HISTORY = 60;
    let undoStack = [];
    let redoStack = [];

    function cloneStartsSnapshot() {
      return JSON.stringify({ starts, activeWpStartIdx });
    }

    function syncUndoRedoUi() {
      if (btnWpUndo) btnWpUndo.disabled = undoStack.length === 0;
      if (btnWpRedo) btnWpRedo.disabled = redoStack.length === 0;
    }

    function pushUndoSnapshot(preSnapshot = null) {
      const snap = preSnapshot || cloneStartsSnapshot();
      if (undoStack.length && undoStack[undoStack.length - 1] === snap) return;
      undoStack.push(snap);
      if (undoStack.length > MAX_UNDO_HISTORY) undoStack.shift();
      redoStack = [];
      syncUndoRedoUi();
    }

    function performUndo() {
      if (!undoStack.length) return;
      redoStack.push(cloneStartsSnapshot());
      const prev = JSON.parse(undoStack.pop());
      starts = prev.starts;
      activeWpStartIdx = Math.min(prev.activeWpStartIdx ?? 0, Math.max(0, starts.length - 1));
      branchTargetG = null;
      wpOrderSequence = [];
      editingWpIdx = null;
      renderRows();
      syncUndoRedoUi();
      setWpStatus(`<i class="bi bi-arrow-counterclockwise me-1"></i>Undo diterapkan (sisa ${undoStack.length} riwayat).`, "info");
    }

    function performRedo() {
      if (!redoStack.length) return;
      undoStack.push(cloneStartsSnapshot());
      const next = JSON.parse(redoStack.pop());
      starts = next.starts;
      activeWpStartIdx = Math.min(next.activeWpStartIdx ?? 0, Math.max(0, starts.length - 1));
      branchTargetG = null;
      wpOrderSequence = [];
      editingWpIdx = null;
      renderRows();
      syncUndoRedoUi();
      setWpStatus(`<i class="bi bi-arrow-clockwise me-1"></i>Redo diterapkan (sisa ${redoStack.length} redo).`, "info");
    }
    let previewZoom = 1;
    let previewPanX = 0;
    let previewPanY = 0;
    let panMode = false;
    let spacePanDown = false;
    let activePan = null;
    let previewImg = null;
    let robotSprite = new Image();
    robotSprite.src = "/simulator/img/ultimate5-top.png";
    robotSprite.onload = () => drawPreview();

    const ROBOT_SPEC = { width: 1084, height: 1034, axleX: 542, axleY: 886.5, pxPerMm: 5.524 };

    function updateCanvasCursor() {
      if (!previewCanvas) return;
      if (activePan) previewCanvas.style.cursor = "grabbing";
      else if (panMode || spacePanDown) previewCanvas.style.cursor = "grab";
      else previewCanvas.style.cursor = "crosshair";
    }

    function syncPreviewZoomUi() {
      if (btnPreviewZoomFit) {
        btnPreviewZoomFit.textContent = Math.abs(previewZoom - 1) < 0.03 ? "Fit" : `${previewZoom.toFixed(1)}×`;
      }
      if (btnPreviewPan) {
        btnPreviewPan.classList.toggle("btn-info", panMode);
        btnPreviewPan.classList.toggle("text-dark", panMode);
        btnPreviewPan.classList.toggle("fw-semibold", panMode);
        btnPreviewPan.classList.toggle("btn-outline-info", !panMode);
      }
      updateCanvasCursor();
    }

    function setPanMode(enabled) {
      panMode = Boolean(enabled);
      syncPreviewZoomUi();
    }

    function resetPreviewCamera() {
      previewZoom = 1;
      previewPanX = 0;
      previewPanY = 0;
      syncPreviewZoomUi();
      drawPreview();
    }

    function setWpStatus(html, tone = "secondary") {
      if (!wpStatusText) return;
      wpStatusText.className = `text-${tone} mt-1`;
      wpStatusText.innerHTML = html;
    }

    function getActiveWpStart() {
      if (!starts.length) return null;
      if (activeWpStartIdx < 0 || activeWpStartIdx >= starts.length) activeWpStartIdx = 0;
      if (!Array.isArray(starts[activeWpStartIdx].waypoints)) starts[activeWpStartIdx].waypoints = [];
      return starts[activeWpStartIdx];
    }

    /**
     * Rapikan nomor urut grup (1, 2, 3, ...) sambil MEMPERTAHANKAN cabang OR (dot bernomor `g` sama tetap satu grup).
     */
    function renumberWaypoints(list) {
      list.sort((a, b) => (Number(a.g) || 0) - (Number(b.g) || 0));
      const uniqueGs = [];
      for (const wp of list) {
        const g = Number(wp.g) || 1;
        if (!uniqueGs.length || uniqueGs[uniqueGs.length - 1] !== g) {
          uniqueGs.push(g);
        }
      }
      const map = new Map();
      uniqueGs.forEach((oldG, idx) => map.set(oldG, idx + 1));
      list.forEach((wp) => {
        wp.g = map.get(Number(wp.g) || 1) ?? 1;
      });
    }

    function countUniqueSteps(list) {
      const set = new Set();
      for (const wp of list || []) set.add(Number(wp.g) || 1);
      return set.size;
    }

    /**
     * Pindahkan / sisipkan 1 dot ke nomor urut baru (`targetStep`) tanpa mengurutkan ulang dari awal.
     * - `asOrBranch = false` (Insert): menyisipkan dot di `targetStep` dan menggeser nomor >= targetStep (+1).
     * - `asOrBranch = true` (OR): menggabungkan dot ke nomor `targetStep` yang sudah ada (nomor ganda OR).
     */
    function moveWaypointToStep(list, wpIdx, targetStep, asOrBranch = false) {
      if (!Array.isArray(list) || wpIdx < 0 || wpIdx >= list.length) return null;
      const wp = list[wpIdx];
      const requested = Math.max(1, Math.trunc(Number(targetStep) || 1));

      if (asOrBranch) {
        const maxSteps = Math.max(1, countUniqueSteps(list));
        wp.g = Math.min(maxSteps, requested);
        renumberWaypoints(list);
        return wp.g;
      }

      const others = list.filter((_, i) => i !== wpIdx);
      renumberWaypoints(others);
      const otherSteps = countUniqueSteps(others);
      const insertPos = Math.max(1, Math.min(otherSteps + 1, requested));
      for (const item of others) {
        if ((Number(item.g) || 1) >= insertPos) {
          item.g = (Number(item.g) || 1) + 1;
        }
      }
      wp.g = insertPos;
      list.length = 0;
      list.push(...others, wp);
      renumberWaypoints(list);
      return wp.g;
    }

    function openWpNumberModal(hitIdx) {
      const s = getActiveWpStart();
      if (!s || hitIdx < 0 || hitIdx >= s.waypoints.length) return;
      editingWpIdx = hitIdx;
      const wp = s.waypoints[hitIdx];
      const curG = Number(wp.g) || (hitIdx + 1);
      const totalSteps = Math.max(1, countUniqueSteps(s.waypoints));

      if (wpNumberModalTitle) {
        wpNumberModalTitle.innerHTML = `<i class="bi bi-arrow-left-right text-info me-1"></i>Ubah Urutan Dot #${curG} (${s.label || s.id})`;
      }
      if (wpNewNumberInput) {
        wpNewNumberInput.min = "1";
        wpNewNumberInput.max = String(totalSteps + 1);
        wpNewNumberInput.value = String(curG);
      }
      if (wpNewNumberHint) {
        wpNewNumberHint.textContent = `Rentang step saat ini: 1 – ${totalSteps}. Tekan Enter untuk menerapkan.`;
      }
      if (wpMoveModeInsert) wpMoveModeInsert.checked = true;
      if (wpMoveModeOr) wpMoveModeOr.checked = false;

      if (wpNumberModalEl && window.bootstrap?.Modal) {
        const modal = window.bootstrap.Modal.getOrCreateInstance(wpNumberModalEl);
        modal.show();
        setTimeout(() => {
          wpNewNumberInput?.focus();
          wpNewNumberInput?.select();
        }, 160);
      }
    }

    function syncHidden() {
      jsonInput.value = JSON.stringify(starts);
    }

    function renderWpToolbar() {
      if (!wpStartSelect) return;
      if (activeWpStartIdx >= starts.length) activeWpStartIdx = Math.max(0, starts.length - 1);

      wpStartSelect.innerHTML = starts.length
        ? starts.map((s, i) => {
            const wps = s.waypoints || [];
            const stepsCnt = countUniqueSteps(wps);
            const info = stepsCnt !== wps.length ? `${stepsCnt} step · ${wps.length} dot` : `${wps.length} dot`;
            return `<option value="${i}" ${i === activeWpStartIdx ? "selected" : ""}>${s.label || s.id} (${info})</option>`;
          }).join("")
        : '<option value="0">Belum ada Start</option>';

      // Mirror target selector
      if (starts.length >= 2) {
        wpMirrorWrap?.classList.remove("d-none");
        const others = starts.map((s, i) => ({ s, i })).filter((o) => o.i !== activeWpStartIdx);
        const curVal = Number(wpMirrorTarget.value);
        wpMirrorTarget.innerHTML = others
          .map((o) => `<option value="${o.i}" ${o.i === curVal ? "selected" : ""}>→ ${o.s.label || o.s.id}</option>`)
          .join("");
      } else {
        wpMirrorWrap?.classList.add("d-none");
      }

      // Highlight active waypoint canvas mode
      const isAdd = activeTarget.type === "wpAdd";
      const isInsert = activeTarget.type === "wpInsert";
      const isBranch = activeTarget.type === "wpBranch";
      const isOrder = activeTarget.type === "wpOrder";
      const isDel = activeTarget.type === "wpDelete";
      btnWpModeAdd?.classList.toggle("btn-light", isAdd);
      btnWpModeAdd?.classList.toggle("text-dark", isAdd);
      btnWpModeAdd?.classList.toggle("btn-outline-light", !isAdd);

      btnWpModeInsert?.classList.toggle("btn-primary", isInsert);
      btnWpModeInsert?.classList.toggle("text-white", isInsert);
      btnWpModeInsert?.classList.toggle("btn-outline-primary", !isInsert);

      btnWpModeBranch?.classList.toggle("btn-warning", isBranch);
      btnWpModeBranch?.classList.toggle("text-dark", isBranch);
      btnWpModeBranch?.classList.toggle("btn-outline-warning", !isBranch);

      btnWpModeOrder?.classList.toggle("btn-success", isOrder);
      btnWpModeOrder?.classList.toggle("text-white", isOrder);
      btnWpModeOrder?.classList.toggle("btn-outline-success", !isOrder);

      btnWpModeDelete?.classList.toggle("btn-danger", isDel);
      btnWpModeDelete?.classList.toggle("text-white", isDel);
      btnWpModeDelete?.classList.toggle("btn-outline-danger", !isDel);
    }

    function renderTargetChips() {
      const chips = [];
      starts.forEach((s, idx) => {
        const isStartAct = activeTarget.type === "start" && activeTarget.index === idx;
        const isFinAct = activeTarget.type === "slotFinish" && activeTarget.index === idx;
        const finStep = isFinAct ? (activeTarget.step === "B" ? " (Klik B)" : " (Klik A)") : "";
        chips.push(`
          <button type="button" class="btn btn-xs d-inline-flex align-items-center gap-1 fw-semibold ${isStartAct ? "btn-light text-dark" : "btn-outline-secondary text-light"}"
            data-pick-start="${idx}">
            <span class="sim-start-dot" style="background:${s.color}"></span>
            Start ${s.label || s.id}
          </button>
          <button type="button" class="btn btn-xs d-inline-flex align-items-center gap-1 fw-semibold ${isFinAct ? "btn-warning text-dark" : "btn-outline-warning"}"
            data-pick-slot-finish="${idx}">
            <i class="bi bi-flag-fill"></i>
            Finish ${s.label || s.id}${finStep}
          </button>
        `);
      });
      const actA = activeTarget.type === "finishA";
      const actB = activeTarget.type === "finishB";
      chips.push(`
        <button type="button" class="btn btn-xs fw-semibold ${actA ? "btn-danger" : "btn-outline-secondary"}" data-pick-finish="A">
          Finish Umum A
        </button>
        <button type="button" class="btn btn-xs fw-semibold ${actB ? "btn-danger" : "btn-outline-secondary"}" data-pick-finish="B">
          Finish Umum B
        </button>
      `);
      previewChips.innerHTML = chips.join("");
      renderWpToolbar();
    }

    function renderRows() {
      if ((activeTarget.type === "start" || activeTarget.type === "slotFinish") && activeTarget.index >= starts.length) {
        activeTarget = starts.length ? { type: "start", index: 0 } : { type: "finishA" };
      }
      if (!starts.length) {
        wrap.innerHTML = '<div class="small text-secondary fst-italic">Belum ada titik start. Klik "Tambah Warna Start" untuk menambah.</div>';
        syncHidden();
        renderTargetChips();
        drawPreview();
        return;
      }
      wrap.innerHTML = starts.map((s, idx) => `
        <div class="p-2 rounded border border-secondary-subtle bg-dark bg-opacity-50" data-row-idx="${idx}">
          <div class="row g-2 align-items-end">
            <div class="col-2 col-sm-1">
              <label class="form-label form-label-xs text-secondary mb-0">Warna</label>
              <input type="color" class="form-control form-control-color form-control-sm bg-black border-secondary w-100"
                data-field="color" value="${s.color}">
            </div>
            <div class="col-5 col-sm-3">
              <label class="form-label form-label-xs text-secondary mb-0">Label</label>
              <input type="text" class="form-control form-control-sm bg-black text-light border-secondary"
                data-field="label" value="${s.label}" placeholder="Merah">
            </div>
            <div class="col-5 col-sm-2">
              <label class="form-label form-label-xs text-secondary mb-0">ID</label>
              <input type="text" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-field="id" value="${s.id}" placeholder="red">
            </div>
            <div class="col-4 col-sm-2">
              <label class="form-label form-label-xs text-secondary mb-0">X (mm)</label>
              <input type="number" step="0.5" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-field="x" value="${s.x}">
            </div>
            <div class="col-4 col-sm-2">
              <label class="form-label form-label-xs text-secondary mb-0">Y (mm)</label>
              <input type="number" step="0.5" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-field="y" value="${s.y}">
            </div>
            <div class="col-4 col-sm-2">
              <label class="form-label form-label-xs text-secondary mb-0">Arah (°)</label>
              <div class="input-group input-group-sm">
                <input type="number" step="1" class="form-control bg-black text-light border-secondary font-mono"
                  data-field="heading_deg" value="${s.heading_deg}">
                <button type="button" class="btn btn-outline-danger" data-remove-row="${idx}" title="Hapus">
                  <i class="bi bi-x"></i>
                </button>
              </div>
            </div>
          </div>
          <div class="row g-1 align-items-end mt-1 pt-1 border-top border-secondary-subtle">
            <div class="col-12 d-flex align-items-center justify-content-between">
              <span class="text-secondary" style="font-size:0.68rem;">
                <i class="bi bi-flag-fill me-1" style="color:${s.color}"></i>Garis Finish ${s.label || s.id} (A → B)
                <span class="badge text-bg-dark border border-info-subtle text-info ms-1">${(s.waypoints || []).length} dot</span>
              </span>
              <button type="button" class="btn btn-xs btn-link text-secondary p-0 text-decoration-none" data-clear-slot-finish="${idx}" style="font-size:0.68rem;">Kosongkan Finish</button>
            </div>
            <div class="col-3">
              <input type="number" step="0.5" placeholder="A.x" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-field="finish_ax" value="${s.finish_ax ?? ''}">
            </div>
            <div class="col-3">
              <input type="number" step="0.5" placeholder="A.y" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-field="finish_ay" value="${s.finish_ay ?? ''}">
            </div>
            <div class="col-3">
              <input type="number" step="0.5" placeholder="B.x" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-field="finish_bx" value="${s.finish_bx ?? ''}">
            </div>
            <div class="col-3">
              <input type="number" step="0.5" placeholder="B.y" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-field="finish_by" value="${s.finish_by ?? ''}">
            </div>
          </div>
        </div>
      `).join("");
      syncHidden();
      renderTargetChips();
      drawPreview();
    }

    function getDimsMm() {
      const grid = Math.max(0.5, Number(gridInput?.value) || 2);
      const w = Number(widthInput?.value) || (previewImg ? Math.round(previewImg.naturalWidth * grid) : 6000);
      const h = Number(heightInput?.value) || (previewImg ? Math.round(previewImg.naturalHeight * grid) : 3400);
      return { w, h };
    }

    function getPreviewCamera() {
      const viewW = Math.max(300, previewWrap.clientWidth || 640);
      const viewH = Math.max(300, previewWrap.clientHeight || 420);
      const { w: wMm, h: hMm } = getDimsMm();
      const pad = 16;
      const baseScale = Math.min(
        (viewW - pad * 2) / Math.max(1, wMm),
        (viewH - pad * 2) / Math.max(1, hMm)
      );
      const scale = baseScale * previewZoom; // px per mm
      const originX = viewW / 2 - (wMm * scale) / 2 + previewPanX;
      const originY = viewH / 2 - (hMm * scale) / 2 + previewPanY;
      return { viewW, viewH, wMm, hMm, baseScale, scale, originX, originY };
    }

    /**
     * Zoom bergaya CorelDRAW: titik di bawah kursor tetap terkunci di posisi kursor
     * baik saat zoom-in (mendekat ke kursor) maupun zoom-out (menjauh berdasarkan kursor).
     */
    function zoomPreviewAt(factor, clientX = null, clientY = null) {
      if (!previewImg) return;
      const cam = getPreviewCamera();
      const rect = previewCanvas.getBoundingClientRect();
      const mx = clientX !== null ? (clientX - rect.left) : cam.viewW / 2;
      const my = clientY !== null ? (clientY - rect.top) : cam.viewH / 2;

      const worldX = (mx - cam.originX) / cam.scale;
      const worldY = (my - cam.originY) / cam.scale;

      const nextZoom = Math.max(PREVIEW_ZOOM_MIN, Math.min(PREVIEW_ZOOM_MAX, previewZoom * factor));
      if (Math.abs(nextZoom - previewZoom) < 1e-6) return;
      previewZoom = nextZoom;

      const newScale = cam.baseScale * previewZoom;
      const newOriginX = mx - worldX * newScale;
      const newOriginY = my - worldY * newScale;
      previewPanX = newOriginX - (cam.viewW / 2 - (cam.wMm * newScale) / 2);
      previewPanY = newOriginY - (cam.viewH / 2 - (cam.hMm * newScale) / 2);

      syncPreviewZoomUi();
      drawPreview();
    }

    function drawPreview() {
      if (!previewImg || !previewImg.complete || !previewImg.naturalWidth) return;
      previewEmpty?.classList.add("d-none");
      previewCanvas.classList.remove("d-none");

      const cam = getPreviewCamera();
      const { viewW, viewH, wMm, hMm, scale: pxPerMm, originX, originY } = cam;
      const dpr = Math.min(window.devicePixelRatio || 1, 2);

      const targetW = Math.round(viewW * dpr);
      const targetH = Math.round(viewH * dpr);
      if (previewCanvas.width !== targetW || previewCanvas.height !== targetH) {
        previewCanvas.width = targetW;
        previewCanvas.height = targetH;
      }

      const ctx = previewCanvas.getContext("2d");
      if (!ctx) return;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      // Latar viewport gelap + lantai lintasan + gambar lintasan sesuai kamera zoom & pan
      ctx.fillStyle = "#111827";
      ctx.fillRect(0, 0, viewW, viewH);

      const trackW = wMm * pxPerMm;
      const trackH = hMm * pxPerMm;
      ctx.fillStyle = "#faf9f5";
      ctx.fillRect(originX, originY, trackW, trackH);
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = "high";
      ctx.drawImage(previewImg, originX, originY, trackW, trackH);
      ctx.strokeStyle = "rgba(148, 163, 184, 0.4)";
      ctx.lineWidth = 1;
      ctx.strokeRect(originX, originY, trackW, trackH);

      const toPxX = (xMm) => originX + xMm * pxPerMm;
      const toPxY = (yMm) => originY + (hMm - yMm) * pxPerMm;

      // Draw Finish Line if both points filled
      const ax = parseFloat(finAx.value), ay = parseFloat(finAy.value);
      const bx = parseFloat(finBx.value), by = parseFloat(finBy.value);
      if (Number.isFinite(ax) && Number.isFinite(ay)) {
        const pax = toPxX(ax), pay = toPxY(ay);
        if (Number.isFinite(bx) && Number.isFinite(by)) {
          const pbx = toPxX(bx), pby = toPxY(by);
          ctx.save();
          ctx.strokeStyle = "#e11d48";
          ctx.lineWidth = 3;
          ctx.beginPath();
          ctx.moveTo(pax, pay);
          ctx.lineTo(pbx, pby);
          ctx.stroke();
          ctx.restore();

          // Point B
          ctx.fillStyle = "#e11d48";
          ctx.beginPath(); ctx.arc(pbx, pby, 6, 0, Math.PI * 2); ctx.fill();
          ctx.fillStyle = "#fff"; ctx.font = "bold 10px monospace"; ctx.textAlign = "center"; ctx.textBaseline = "middle";
          ctx.fillText("B", pbx, pby);
        }
        // Point A
        ctx.fillStyle = "#e11d48";
        ctx.beginPath(); ctx.arc(pax, pay, 6, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = "#fff"; ctx.font = "bold 10px monospace"; ctx.textAlign = "center"; ctx.textBaseline = "middle";
        ctx.fillText("A", pax, pay);
      }

      // Draw per-start Finish Lines (Finish Merah, Finish Biru, dst.) in matching color
      starts.forEach((s) => {
        const sax = parseFloat(s.finish_ax), say = parseFloat(s.finish_ay);
        const sbx = parseFloat(s.finish_bx), sby = parseFloat(s.finish_by);
        const col = s.color || "#e11d48";
        if (Number.isFinite(sax) && Number.isFinite(say)) {
          const pax = toPxX(sax), pay = toPxY(say);
          if (Number.isFinite(sbx) && Number.isFinite(sby)) {
            const pbx = toPxX(sbx), pby = toPxY(sby);
            ctx.save();
            ctx.strokeStyle = col;
            ctx.lineWidth = 4;
            ctx.beginPath();
            ctx.moveTo(pax, pay);
            ctx.lineTo(pbx, pby);
            ctx.stroke();

            const mx = (pax + pbx) / 2;
            const my = (pay + pby) / 2 - 14;
            const flbl = `Finish ${s.label || s.id}`;
            ctx.font = "bold 10px Inter, system-ui, sans-serif";
            const ftw = ctx.measureText(flbl).width;
            ctx.fillStyle = col;
            ctx.beginPath();
            ctx.roundRect(mx - ftw / 2 - 5, my - 8, ftw + 10, 16, 4);
            ctx.fill();
            ctx.fillStyle = contrastTextColor(col);
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(flbl, mx, my);

            ctx.fillStyle = col;
            ctx.beginPath(); ctx.arc(pbx, pby, 5, 0, Math.PI * 2); ctx.fill();
            ctx.restore();
          }
          ctx.save();
          ctx.fillStyle = col;
          ctx.beginPath(); ctx.arc(pax, pay, 5, 0, Math.PI * 2); ctx.fill();
          ctx.restore();
        }
      });

      // Draw Anti-Shortcut Waypoint Dots for the active Start (and faint dots for others)
      starts.forEach((s, sIdx) => {
        const wps = Array.isArray(s.waypoints) ? s.waypoints : [];
        if (!wps.length) return;
        const isActive = sIdx === activeWpStartIdx;
        const col = s.color || "#0ea5e9";

        ctx.save();
        ctx.globalAlpha = isActive ? 1.0 : 0.24;

        // Kelompokkan dot berdasarkan `g` agar cabang OR digambar bercabang (step g -> step g+1), bukan garis antar sesama OR
        const byStep = new Map();
        wps.forEach((wp, i) => {
          const g = Number(wp.g) || (i + 1);
          if (!byStep.has(g)) byStep.set(g, []);
          byStep.get(g).push({ wp, idx: i });
        });
        const sortedGs = Array.from(byStep.keys()).sort((a, b) => a - b);

        // Dashed sequential path antar step (mendukung percabangan OR 1->2 cabang->1)
        if (sortedGs.length >= 2) {
          ctx.strokeStyle = col;
          ctx.lineWidth = isActive ? 2 : 1.2;
          ctx.setLineDash([6, 4]);
          for (let gi = 0; gi < sortedGs.length - 1; gi++) {
            const gA = byStep.get(sortedGs[gi]);
            const gB = byStep.get(sortedGs[gi + 1]);
            for (const a of gA) {
              for (const b of gB) {
                ctx.beginPath();
                ctx.moveTo(toPxX(a.wp.x), toPxY(a.wp.y));
                ctx.lineTo(toPxX(b.wp.x), toPxY(b.wp.y));
                ctx.stroke();
              }
            }
          }
          ctx.setLineDash([]);
        }

        // Individual dots with hit-radius circle + sequence badge (+ highlight OR branch)
        wps.forEach((wp, wpIdx) => {
          const wx = toPxX(wp.x), wy = toPxY(wp.y);
          const g = Number(wp.g) || (wpIdx + 1);
          const isOrDot = (byStep.get(g)?.length || 0) > 1;
          const isBranchSelected = isActive && activeTarget.type === "wpBranch" && branchTargetG === g;
          const hitR = Math.max(8, (Number(wp.r) || 45) * pxPerMm);
          const isOrdered = isActive && activeTarget.type === "wpOrder" && wpOrderSequence.includes(wpIdx);
          const dotColor = isBranchSelected ? "#f59e0b" : isOrdered ? "#16a34a" : isOrDot ? "#a855f7" : col;

          // Hit-zone translucent ring
          ctx.beginPath();
          ctx.arc(wx, wy, hitR, 0, Math.PI * 2);
          ctx.fillStyle = isBranchSelected
            ? "rgba(245, 158, 11, 0.25)"
            : isOrdered
              ? "rgba(22, 163, 74, 0.20)"
              : isOrDot
                ? "rgba(168, 85, 247, 0.20)"
                : "rgba(14, 165, 233, 0.16)";
          ctx.fill();
          ctx.strokeStyle = dotColor;
          ctx.lineWidth = isBranchSelected ? 2.6 : (isActive ? 1.6 : 1);
          ctx.stroke();

          // Center numbered circle
          const badgeR = isActive ? 10 : 7;
          ctx.beginPath();
          ctx.arc(wx, wy, badgeR, 0, Math.PI * 2);
          ctx.fillStyle = dotColor;
          ctx.fill();
          ctx.strokeStyle = "#ffffff";
          ctx.lineWidth = 1.6;
          ctx.stroke();

          ctx.fillStyle = contrastTextColor(dotColor);
          ctx.font = isActive ? "bold 10px monospace" : "bold 8px monospace";
          ctx.textAlign = "center";
          ctx.textBaseline = "middle";
          ctx.fillText(String(g), wx, wy + 0.5);

          // Tag kecil "OR" di bawah dot yang punya nomor ganda (cabang OR)
          if (isActive && isOrDot) {
            ctx.fillStyle = "#a855f7";
            ctx.beginPath();
            ctx.roundRect(wx - 11, wy + badgeR + 2, 22, 11, 3);
            ctx.fill();
            ctx.fillStyle = "#ffffff";
            ctx.font = "bold 8px monospace";
            ctx.fillText("OR", wx, wy + badgeR + 7.5);
          }
        });
        ctx.restore();
      });

      // Draw each Start slot (real-scale robot sprite + colored ring + direction arrow + badge)
      starts.forEach((s, idx) => {
        const sx = toPxX(Number(s.x) || 0);
        const sy = toPxY(Number(s.y) || 0);
        const rad = ((Number(s.heading_deg) || 0) * Math.PI) / 180;
        const isSel = activeTarget.type === "start" && activeTarget.index === idx;

        ctx.save();
        ctx.translate(sx, sy);
        ctx.rotate(Math.PI / 2 - rad);
        ctx.globalAlpha = isSel ? 0.92 : 0.72;
        const k = pxPerMm / ROBOT_SPEC.pxPerMm;
        if (robotSprite.complete && robotSprite.naturalWidth) {
          ctx.drawImage(
            robotSprite,
            -ROBOT_SPEC.axleX * k,
            -ROBOT_SPEC.axleY * k,
            ROBOT_SPEC.width * k,
            ROBOT_SPEC.height * k
          );
        }
        ctx.restore();

        const r = Math.max(9, 105 * pxPerMm);
        ctx.save();
        ctx.beginPath();
        ctx.arc(sx, sy, r, 0, Math.PI * 2);
        ctx.strokeStyle = s.color || "#e11d48";
        ctx.lineWidth = isSel ? 3.5 : 2;
        ctx.stroke();

        const arrowLen = Math.max(24, 165 * pxPerMm);
        const ex = sx + Math.cos(rad) * arrowLen;
        const ey = sy - Math.sin(rad) * arrowLen;
        ctx.strokeStyle = s.color || "#e11d48";
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(sx, sy);
        ctx.lineTo(ex, ey);
        ctx.stroke();

        const head = 9;
        const ang = Math.atan2(ey - sy, ex - sx);
        ctx.fillStyle = s.color || "#e11d48";
        ctx.beginPath();
        ctx.moveTo(ex, ey);
        ctx.lineTo(ex - head * Math.cos(ang - 0.45), ey - head * Math.sin(ang - 0.45));
        ctx.lineTo(ex - head * Math.cos(ang + 0.45), ey - head * Math.sin(ang + 0.45));
        ctx.closePath();
        ctx.fill();

        const lbl = `${s.label || s.id} (${Math.round(Number(s.heading_deg) || 0)}°)`;
        ctx.font = "bold 11px Inter, system-ui, sans-serif";
        const tw = ctx.measureText(lbl).width;
        const bx = sx - tw / 2 - 6;
        const by = sy - r - 22;
        const startBg = s.color || "#e11d48";
        ctx.fillStyle = startBg;
        ctx.beginPath();
        ctx.roundRect(bx, by, tw + 12, 18, 5);
        ctx.fill();
        ctx.fillStyle = contrastTextColor(startBg);
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.fillText(lbl, sx, by + 9);
        ctx.restore();
      });
    }

    function runAutoAnalyzeForActiveStart(silent = false) {
      if (!previewImg || !previewImg.complete || !previewImg.naturalWidth) {
        if (!silent) setWpStatus("Upload gambar lintasan terlebih dahulu sebelum menjalankan Auto-Analisa.", "warning");
        return;
      }
      const s = getActiveWpStart();
      if (!s) return;
      const { w: wMm, h: hMm } = getDimsMm();
      const startPose = {
        x: Number(s.x) || 0,
        y: Number(s.y) || 0,
        heading: ((Number(s.heading_deg) || 0) * Math.PI) / 180,
      };
      let finishLine = null;
      const sax = parseFloat(s.finish_ax), say = parseFloat(s.finish_ay);
      const sbx = parseFloat(s.finish_bx), sby = parseFloat(s.finish_by);
      if (Number.isFinite(sax) && Number.isFinite(say) && Number.isFinite(sbx) && Number.isFinite(sby)) {
        finishLine = { a: { x: sax, y: say }, b: { x: sbx, y: sby } };
      } else {
        const gax = parseFloat(finAx.value), gay = parseFloat(finAy.value);
        const gbx = parseFloat(finBx.value), gby = parseFloat(finBy.value);
        if (Number.isFinite(gax) && Number.isFinite(gay) && Number.isFinite(gbx) && Number.isFinite(gby)) {
          finishLine = { a: { x: gax, y: gay }, b: { x: gbx, y: gby } };
        }
      }

      const radiusMm = Math.max(15, Math.min(300, Number(wpRadiusInput?.value) || 45));
      setWpStatus(`<i class="bi bi-hourglass-split me-1"></i>Menganalisa tikungan, pertigaan &amp; perempatan untuk <b>${s.label || s.id}</b>…`, "info");

      setTimeout(() => {
        try {
          const rawResult = analyzeTrackWaypoints(previewImg, wMm, hMm, startPose, finishLine, { radiusMm });
          const detected = Array.isArray(rawResult) ? rawResult : (Array.isArray(rawResult?.waypoints) ? rawResult.waypoints : []);
          const junctionCount = detected.filter((wp) => wp.kind === "junction").length;
          const cornerCount = detected.filter((wp) => wp.kind === "corner").length;

          pushUndoSnapshot();
          s.waypoints = detected.map((wp, i) => ({
            g: i + 1,
            x: wp.x,
            y: wp.y,
            r: wp.r || radiusMm,
          }));
          wpOrderSequence = [];
          renderRows();
          if (s.waypoints.length === 0) {
            setWpStatus(
              `<i class="bi bi-exclamation-circle me-1"></i>Tidak ada tikungan/persimpangan yang terdeteksi otomatis untuk <b>${s.label || s.id}</b>. Pastikan posisi Start berada di atas garis lintasan, atau gunakan <b>Tambah / Geser Dot</b> manual.`,
              "warning"
            );
          } else {
            setWpStatus(
              `<i class="bi bi-check-circle-fill me-1"></i>Auto-Analisa selesai untuk <b>${s.label || s.id}</b>: <b>${s.waypoints.length} dot</b> terdeteksi (${junctionCount} persimpangan/pertigaan, ${cornerCount} tikungan). Gunakan <b>Urutkan / Tambah / Hapus Dot</b> bila ingin penyesuaian, lalu klik <b>Mirror Dot</b> untuk warna lain.`,
              "success"
            );
          }
        } catch (err) {
          setWpStatus(`Gagal menjalankan analisa otomatis: ${err?.message || err}`, "danger");
        }
      }, 20);
    }

    function loadPreviewFromUrl(url, autoFillDims = false) {
      if (!url) return;
      const img = new Image();
      img.onload = () => {
        previewImg = img;
        if (autoFillDims) {
          const grid = Math.max(0.5, Number(gridInput?.value) || 2);
          if (!widthInput.value || autoFillDims) widthInput.value = Math.round(img.naturalWidth * grid);
          if (!heightInput.value || autoFillDims) heightInput.value = Math.round(img.naturalHeight * grid);
        }
        resetPreviewCamera();
      };
      img.src = url;
    }

    // Event: file input selected -> tampilkan preview langsung (Auto-Analisa hanya lewat tombol)
    fileInput?.addEventListener("change", (e) => {
      const f = e.target.files?.[0];
      if (!f) return;
      const objUrl = URL.createObjectURL(f);
      loadPreviewFromUrl(objUrl, true);
    });

    // Load existing image if editing
    @if ($track->image_path)
      loadPreviewFromUrl(@json($track->image_path), false);
    @endif

    function eventToMm(e) {
      const rect = previewCanvas.getBoundingClientRect();
      const cam = getPreviewCamera();
      const localX = e.clientX - rect.left;
      const localY = e.clientY - rect.top;
      const rawX = (localX - cam.originX) / cam.scale;
      const rawY = cam.hMm - (localY - cam.originY) / cam.scale;
      return {
        x: Math.round(Math.max(0, Math.min(cam.wMm, rawX)) * 2) / 2,
        y: Math.round(Math.max(0, Math.min(cam.hMm, rawY)) * 2) / 2,
      };
    }

    function findHitWaypointIndex(ptMm) {
      const s = getActiveWpStart();
      if (!s || !s.waypoints.length) return -1;
      const cam = getPreviewCamera();
      const mmPerPx = 1 / Math.max(1e-6, cam.scale);
      const minHitMm = Math.max(24, 16 * mmPerPx);
      let bestIdx = -1;
      let bestDist = Infinity;
      s.waypoints.forEach((wp, idx) => {
        const d = Math.hypot(wp.x - ptMm.x, wp.y - ptMm.y);
        const hitTol = Math.max(minHitMm, Number(wp.r) || 45);
        if (d <= hitTol && d < bestDist) {
          bestDist = d;
          bestIdx = idx;
        }
      });
      return bestIdx;
    }

    // Zoom berbasis posisi kursor (CorelDRAW style)
    previewCanvas.addEventListener("wheel", (e) => {
      if (!previewImg) return;
      e.preventDefault();
      const factor = Math.exp(-e.deltaY * (e.ctrlKey ? 0.008 : 0.0018));
      zoomPreviewAt(factor, e.clientX, e.clientY);
    }, { passive: false });

    // Cegah auto-scroll browser saat klik tengah mouse untuk geser canvas
    previewCanvas.addEventListener("mousedown", (e) => {
      if (e.button === 1) e.preventDefault();
    });

    // Klik kanan di atas dot mana saja -> langsung buka modal Sisip / Ubah Nomor Urut!
    previewCanvas.addEventListener("contextmenu", (e) => {
      if (!previewImg) return;
      const pt = eventToMm(e);
      const hitIdx = findHitWaypointIndex(pt);
      if (hitIdx >= 0) {
        e.preventDefault();
        openWpNumberModal(hitIdx);
      }
    });

    // Multi-touch pinch zoom & 2-finger pan di layar sentuh
    let pinchState = null;
    previewCanvas.addEventListener("touchstart", (e) => {
      if (e.touches.length === 2 && previewImg) {
        e.preventDefault();
        const [t1, t2] = e.touches;
        pinchState = {
          dist: Math.max(1, Math.hypot(t2.clientX - t1.clientX, t2.clientY - t1.clientY)),
          midX: (t1.clientX + t2.clientX) / 2,
          midY: (t1.clientY + t2.clientY) / 2,
        };
      }
    }, { passive: false });
    previewCanvas.addEventListener("touchmove", (e) => {
      if (e.touches.length === 2 && pinchState && previewImg) {
        e.preventDefault();
        const [t1, t2] = e.touches;
        const dist = Math.max(1, Math.hypot(t2.clientX - t1.clientX, t2.clientY - t1.clientY));
        const midX = (t1.clientX + t2.clientX) / 2;
        const midY = (t1.clientY + t2.clientY) / 2;
        previewPanX += midX - pinchState.midX;
        previewPanY += midY - pinchState.midY;
        const factor = dist / pinchState.dist;
        pinchState = { dist, midX, midY };
        zoomPreviewAt(factor, midX, midY);
      }
    }, { passive: false });
    previewCanvas.addEventListener("touchend", () => { pinchState = null; });

    let draggingStart = null;
    previewCanvas.addEventListener("pointerdown", (e) => {
      if (!previewImg) return;

      // Mode Free Hand / klik tengah mouse / tahan Spasi -> geser (pan) track
      if (e.button === 1 || panMode || spacePanDown) {
        e.preventDefault();
        activePan = {
          pointerId: e.pointerId,
          startClientX: e.clientX,
          startClientY: e.clientY,
          startPanX: previewPanX,
          startPanY: previewPanY,
        };
        previewCanvas.setPointerCapture?.(e.pointerId);
        updateCanvasCursor();
        return;
      }

      if (e.button !== 0) return;
      const pt = eventToMm(e);

      if (activeTarget.type === "wpAdd") {
        const s = getActiveWpStart();
        if (!s) return;
        const hitIdx = findHitWaypointIndex(pt);
        if (hitIdx >= 0) {
          // Drag existing dot to reposition it (simpan snapshot pra-drag agar Ctrl+Z bisa mengembalikan!)
          dragWpPreSnap = cloneStartsSnapshot();
          dragWpMoved = false;
          draggingWpIdx = hitIdx;
          previewCanvas.setPointerCapture?.(e.pointerId);
          setWpStatus(`Menggeser dot #${s.waypoints[hitIdx].g} (${s.label || s.id})…`, "info");
          return;
        }
        pushUndoSnapshot();
        const radiusMm = Math.max(15, Math.min(300, Number(wpRadiusInput?.value) || 45));
        const nextG = s.waypoints.length ? Math.max(...s.waypoints.map((w) => Number(w.g) || 0)) + 1 : 1;
        s.waypoints.push({ g: nextG, x: pt.x, y: pt.y, r: radiusMm });
        renumberWaypoints(s.waypoints);
        renderRows();
        setWpStatus(`Dot <b>#${s.waypoints[s.waypoints.length - 1]?.g ?? nextG}</b> ditambahkan di (${pt.x.toFixed(0)}, ${pt.y.toFixed(0)}) mm. <b>Klik kanan</b> pada dot untuk langsung sisipkan / ubah nomor urutnya!`, "info");
        return;
      }

      if (activeTarget.type === "wpInsert") {
        const s = getActiveWpStart();
        if (!s) return;
        const hitIdx = findHitWaypointIndex(pt);
        if (hitIdx >= 0) {
          openWpNumberModal(hitIdx);
        } else {
          setWpStatus("Klik salah satu dot (atau <b>klik kanan</b> dot mana saja) untuk menyisipkan / mengubah nomor urutnya.", "info");
        }
        return;
      }

      if (activeTarget.type === "wpBranch") {
        const s = getActiveWpStart();
        if (!s) return;
        const hitIdx = findHitWaypointIndex(pt);
        if (branchTargetG === null) {
          if (hitIdx < 0) {
            setWpStatus("Klik salah satu dot yang sudah ada dulu (misal Dot <b>#40</b>) untuk membuat cabang OR dengan nomor yang sama.", "warning");
            return;
          }
          branchTargetG = Number(s.waypoints[hitIdx].g) || (hitIdx + 1);
          setWpStatus(`Cabang OR <b>#${branchTargetG}</b> dipilih! Klik area lintasan untuk menambah Dot <b>#${branchTargetG}</b> baru, klik dot lain untuk menggabungkannya jadi <b>#${branchTargetG}</b>, atau klik Dot <b>#${branchTargetG}</b> lagi untuk ganti nomor.`, "warning");
          drawPreview();
          return;
        }
        // Jika sudah memilih nomor grup `branchTargetG`:
        if (hitIdx >= 0) {
          const clickedG = Number(s.waypoints[hitIdx].g) || (hitIdx + 1);
          if (clickedG === branchTargetG) {
            // Klik ulang dot grup yang sama -> batalkan pilihan agar bisa pilih nomor lain
            branchTargetG = null;
            setWpStatus("Pilihan cabang OR dilepas. Klik dot lain untuk membuat cabang OR baru.", "info");
            drawPreview();
            return;
          }
          // Gabungkan dot yang diklik menjadi nomor `branchTargetG` (OR)
          pushUndoSnapshot();
          const clickedWp = s.waypoints[hitIdx];
          clickedWp.g = branchTargetG;
          renumberWaypoints(s.waypoints);
          const updatedG = Number(clickedWp.g) || branchTargetG;
          branchTargetG = updatedG;
          renderRows();
          setWpStatus(`Dot <b>#${clickedG}</b> digabungkan menjadi cabang OR <b>#${updatedG}</b>! Robot cukup melewati salah satu titik #${updatedG} untuk lanjut ke #${updatedG + 1}.`, "success");
          return;
        }
        // Klik area kosong -> tambah dot baru dengan nomor `branchTargetG` yang sama!
        pushUndoSnapshot();
        const radiusMm = Math.max(15, Math.min(300, Number(wpRadiusInput?.value) || 45));
        s.waypoints.push({ g: branchTargetG, x: pt.x, y: pt.y, r: radiusMm });
        renumberWaypoints(s.waypoints);
        renderRows();
        setWpStatus(`Cabang OR <b>#${branchTargetG}</b> ditambahkan di (${pt.x.toFixed(0)}, ${pt.y.toFixed(0)}) mm! Robot cukup melewati salah satu titik #${branchTargetG} untuk lanjut ke #${branchTargetG + 1}.`, "success");
        return;
      }

      if (activeTarget.type === "wpDelete") {
        const s = getActiveWpStart();
        if (!s) return;
        const hitIdx = findHitWaypointIndex(pt);
        if (hitIdx >= 0) {
          pushUndoSnapshot();
          const removedG = s.waypoints[hitIdx].g;
          s.waypoints.splice(hitIdx, 1);
          renumberWaypoints(s.waypoints);
          renderRows();
          setWpStatus(`Dot #${removedG} dihapus. Sisa ${countUniqueSteps(s.waypoints)} step (${s.waypoints.length} dot).`, "warning");
        }
        return;
      }

      if (activeTarget.type === "wpOrder") {
        const s = getActiveWpStart();
        if (!s || !s.waypoints.length) return;
        const hitIdx = findHitWaypointIndex(pt);
        if (hitIdx < 0) return;
        if (!wpOrderSequence.includes(hitIdx)) {
          pushUndoSnapshot();
          wpOrderSequence.push(hitIdx);
          // Reorder array: clicked sequence first (1..k), remaining dots after (k+1..N)
          const ordered = wpOrderSequence.map((idx) => s.waypoints[idx]);
          const rest = s.waypoints.filter((_, idx) => !wpOrderSequence.includes(idx));
          const merged = [...ordered, ...rest];
          merged.forEach((wp, i) => { wp.g = i + 1; });
          s.waypoints = merged;
          // Remap wpOrderSequence indices to [0, 1, ..., ordered.length - 1]
          wpOrderSequence = ordered.map((_, i) => i);
          renderRows();
          if (wpOrderSequence.length >= s.waypoints.length) {
            setWpStatus(`<i class="bi bi-check-circle-fill me-1"></i>Semua ${s.waypoints.length} dot berhasil diurutkan!`, "success");
            wpOrderSequence = [];
          } else {
            setWpStatus(`Dot #${wpOrderSequence.length} ditetapkan! Klik dot berikutnya untuk urutan #${wpOrderSequence.length + 1} (${wpOrderSequence.length}/${s.waypoints.length}).`, "success");
          }
        }
        return;
      }

      if (activeTarget.type === "start" && starts[activeTarget.index]) {
        dragStartPreSnap = cloneStartsSnapshot();
        starts[activeTarget.index].x = pt.x;
        starts[activeTarget.index].y = pt.y;
        draggingStart = { index: activeTarget.index, origin: pt };
        previewCanvas.setPointerCapture?.(e.pointerId);
        renderRows();
      } else if (activeTarget.type === "slotFinish" && starts[activeTarget.index]) {
        pushUndoSnapshot();
        const s = starts[activeTarget.index];
        if (activeTarget.step !== "B") {
          s.finish_ax = pt.x;
          s.finish_ay = pt.y;
          activeTarget.step = "B";
        } else {
          s.finish_bx = pt.x;
          s.finish_by = pt.y;
          activeTarget.step = "A";
        }
        renderRows();
      } else if (activeTarget.type === "finishA") {
        finAx.value = pt.x;
        finAy.value = pt.y;
        drawPreview();
      } else if (activeTarget.type === "finishB") {
        finBx.value = pt.x;
        finBy.value = pt.y;
        drawPreview();
      }
    });

    previewCanvas.addEventListener("pointermove", (e) => {
      if (!previewImg) return;

      if (activePan && e.pointerId === activePan.pointerId) {
        previewPanX = activePan.startPanX + (e.clientX - activePan.startClientX);
        previewPanY = activePan.startPanY + (e.clientY - activePan.startClientY);
        drawPreview();
        return;
      }

      const pt = eventToMm(e);
      hoverCoordEl.textContent = `X: ${pt.x.toFixed(1)} mm · Y: ${pt.y.toFixed(1)} mm`;

      if (draggingWpIdx !== null) {
        const s = getActiveWpStart();
        if (s && s.waypoints[draggingWpIdx]) {
          if (s.waypoints[draggingWpIdx].x !== pt.x || s.waypoints[draggingWpIdx].y !== pt.y) {
            dragWpMoved = true;
          }
          s.waypoints[draggingWpIdx].x = pt.x;
          s.waypoints[draggingWpIdx].y = pt.y;
          syncHidden();
          drawPreview();
        }
        return;
      }

      if (draggingStart && starts[draggingStart.index]) {
        const dx = pt.x - draggingStart.origin.x;
        const dy = pt.y - draggingStart.origin.y;
        if (Math.hypot(dx, dy) > 15) {
          let deg = Math.round((Math.atan2(dy, dx) * 180) / Math.PI);
          for (const snap of [0, 90, 180, -90, -180]) {
            if (Math.abs(deg - snap) <= 6) {
              deg = snap === -180 ? 180 : snap;
              break;
            }
          }
          starts[draggingStart.index].heading_deg = deg;
          renderRows();
        }
      }
    });

    previewCanvas.addEventListener("pointerup", (e) => {
      if (activePan && e.pointerId === activePan.pointerId) {
        activePan = null;
        updateCanvasCursor();
        return;
      }
      if (draggingStart) {
        if (dragStartPreSnap) pushUndoSnapshot(dragStartPreSnap);
        dragStartPreSnap = null;
        draggingStart = null;
      }
      if (draggingWpIdx !== null) {
        if (dragWpMoved && dragWpPreSnap) {
          pushUndoSnapshot(dragWpPreSnap);
        }
        dragWpPreSnap = null;
        dragWpMoved = false;
        draggingWpIdx = null;
        renderRows();
      }
    });
    previewCanvas.addEventListener("pointercancel", () => {
      activePan = null;
      draggingStart = null;
      dragStartPreSnap = null;
      draggingWpIdx = null;
      dragWpPreSnap = null;
      dragWpMoved = false;
      updateCanvasCursor();
    });

    // Target chip switcher
    previewChips.addEventListener("click", (e) => {
      const sBtn = e.target.closest("[data-pick-start]");
      if (sBtn) {
        setPanMode(false);
        const idx = Number(sBtn.getAttribute("data-pick-start"));
        activeTarget = { type: "start", index: idx };
        activeWpStartIdx = idx;
        wpOrderSequence = [];
        renderTargetChips();
        drawPreview();
        return;
      }
      const sfBtn = e.target.closest("[data-pick-slot-finish]");
      if (sfBtn) {
        setPanMode(false);
        const idx = Number(sfBtn.getAttribute("data-pick-slot-finish"));
        activeTarget = { type: "slotFinish", index: idx, step: "A" };
        activeWpStartIdx = idx;
        wpOrderSequence = [];
        renderTargetChips();
        drawPreview();
        return;
      }
      const fBtn = e.target.closest("[data-pick-finish]");
      if (fBtn) {
        setPanMode(false);
        activeTarget = { type: fBtn.getAttribute("data-pick-finish") === "A" ? "finishA" : "finishB" };
        wpOrderSequence = [];
        renderTargetChips();
        drawPreview();
      }
    });

    // Waypoint toolbar event listeners
    wpStartSelect?.addEventListener("change", () => {
      activeWpStartIdx = Number(wpStartSelect.value) || 0;
      branchTargetG = null;
      wpOrderSequence = [];
      renderWpToolbar();
      drawPreview();
    });

    btnAutoAnalyzeWp?.addEventListener("click", () => runAutoAnalyzeForActiveStart(false));

    btnWpModeAdd?.addEventListener("click", () => {
      setPanMode(false);
      activeTarget = { type: "wpAdd" };
      branchTargetG = null;
      wpOrderSequence = [];
      renderTargetChips();
      setWpStatus("Mode <b>Tambah / Geser Dot</b> aktif: klik area lintasan untuk menambah dot, klik &amp; tahan dot untuk menggeser, atau <b>klik kanan dot</b> untuk langsung sisipkan/ubah nomornya.", "info");
      drawPreview();
    });

    btnWpModeInsert?.addEventListener("click", () => {
      setPanMode(false);
      activeTarget = { type: "wpInsert" };
      branchTargetG = null;
      wpOrderSequence = [];
      renderTargetChips();
      setWpStatus("Mode <b>Sisip / Ubah #</b> aktif: klik dot mana saja (atau <b>klik kanan</b> dari mode apa pun) untuk menyisipkan nomor urut baru tanpa mengurutkan dari awal.", "info");
      drawPreview();
    });

    function applyWpNumberModal() {
      const s = getActiveWpStart();
      if (!s || editingWpIdx === null || editingWpIdx < 0 || editingWpIdx >= s.waypoints.length) return;
      const oldG = Number(s.waypoints[editingWpIdx].g) || (editingWpIdx + 1);
      const targetStep = Number(wpNewNumberInput?.value);
      if (!Number.isFinite(targetStep) || targetStep < 1) return;
      pushUndoSnapshot();
      const asOr = Boolean(wpMoveModeOr?.checked);
      const newG = moveWaypointToStep(s.waypoints, editingWpIdx, targetStep, asOr);
      editingWpIdx = null;
      renderRows();
      window.bootstrap?.Modal?.getInstance(wpNumberModalEl)?.hide();
      if (asOr) {
        setWpStatus(`Dot <b>#${oldG}</b> digabungkan menjadi cabang OR <b>#${newG}</b>.`, "success");
      } else {
        setWpStatus(`Dot <b>#${oldG}</b> berhasil disisipkan ke urutan <b>#${newG}</b> (nomor setelahnya otomatis digeser).`, "success");
      }
    }

    btnWpModalApply?.addEventListener("click", applyWpNumberModal);
    wpNewNumberInput?.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
        applyWpNumberModal();
      }
    });
    btnWpModalDelete?.addEventListener("click", () => {
      const s = getActiveWpStart();
      if (!s || editingWpIdx === null || editingWpIdx < 0 || editingWpIdx >= s.waypoints.length) return;
      pushUndoSnapshot();
      const removedG = s.waypoints[editingWpIdx].g;
      s.waypoints.splice(editingWpIdx, 1);
      editingWpIdx = null;
      renumberWaypoints(s.waypoints);
      renderRows();
      window.bootstrap?.Modal?.getInstance(wpNumberModalEl)?.hide();
      setWpStatus(`Dot <b>#${removedG}</b> dihapus. Sisa ${countUniqueSteps(s.waypoints)} step (${s.waypoints.length} dot).`, "warning");
    });

    btnWpModeBranch?.addEventListener("click", () => {
      setPanMode(false);
      activeTarget = { type: "wpBranch" };
      branchTargetG = null;
      wpOrderSequence = [];
      renderTargetChips();
      setWpStatus("Mode <b>Cabang OR</b> aktif: (1) klik dot sumber (misal <b>#40</b>), lalu (2) klik posisi cabang lain untuk menambah <b>#40</b> ganda atau klik dot lain untuk menggabungkannya jadi <b>#40</b>.", "warning");
      drawPreview();
    });

    btnWpModeOrder?.addEventListener("click", () => {
      setPanMode(false);
      activeTarget = { type: "wpOrder" };
      branchTargetG = null;
      wpOrderSequence = [];
      renderTargetChips();
      setWpStatus("Mode <b>Urutkan Dot</b> aktif: klik dot satu per satu sesuai urutan jalur robot dari Start ke Finish (1 → 2 → 3 → …).", "success");
      drawPreview();
    });

    btnWpModeDelete?.addEventListener("click", () => {
      setPanMode(false);
      activeTarget = { type: "wpDelete" };
      branchTargetG = null;
      wpOrderSequence = [];
      renderTargetChips();
      setWpStatus("Mode <b>Hapus Dot</b> aktif: klik dot mana saja untuk menghapusnya (urutan otomatis dirapikan kembali, cabang OR tetap terjaga).", "danger");
      drawPreview();
    });

    btnWpApplyRadius?.addEventListener("click", () => {
      const s = getActiveWpStart();
      if (!s || !s.waypoints.length) return;
      pushUndoSnapshot();
      const r = Math.max(15, Math.min(300, Number(wpRadiusInput?.value) || 45));
      s.waypoints.forEach((wp) => { wp.r = r; });
      renderRows();
      setWpStatus(`Radius semua ${s.waypoints.length} dot (${s.label || s.id}) diubah menjadi <b>${r} mm</b>.`, "info");
    });

    btnWpMirror?.addEventListener("click", () => {
      const from = getActiveWpStart();
      const toIdx = Number(wpMirrorTarget?.value);
      const to = starts[toIdx];
      if (!from || !to || toIdx === activeWpStartIdx) return;
      if (!from.waypoints || !from.waypoints.length) {
        setWpStatus(`Start <b>${from.label || from.id}</b> belum memiliki dot. Jalankan Auto-Analisa atau tambahkan dot dulu.`, "warning");
        return;
      }

      const trackProxy = {
        starts: starts.map((s) => ({
          id: s.id,
          start: {
            x: Number(s.x) || 0,
            y: Number(s.y) || 0,
            heading: ((Number(s.heading_deg) || 0) * Math.PI) / 180,
          },
        })),
      };
      const sax = parseFloat(from.finish_ax), say = parseFloat(from.finish_ay);
      const sbx = parseFloat(from.finish_bx), sby = parseFloat(from.finish_by);
      const fromFinish = (Number.isFinite(sax) && Number.isFinite(say) && Number.isFinite(sbx) && Number.isFinite(sby))
        ? { a: { x: sax, y: say }, b: { x: sbx, y: sby } }
        : null;

      const mirrored = mirrorRules(trackProxy, from.id, to.id, {
        waypoints: from.waypoints,
        finish: fromFinish,
      });
      if (!mirrored) {
        setWpStatus("Gagal menghitung mirror. Pastikan ID dan posisi Start kedua warna sudah berbeda.", "danger");
        return;
      }

      pushUndoSnapshot();
      to.waypoints = mirrored.waypoints.map((wp, i) => ({
        g: Number(wp.g) || i + 1,
        x: wp.x,
        y: wp.y,
        r: Number(wp.r) || 45,
      }));
      let finNote = "";
      if (mirrored.finish && (to.finish_ax === "" || to.finish_bx === "")) {
        to.finish_ax = mirrored.finish.a.x;
        to.finish_ay = mirrored.finish.a.y;
        to.finish_bx = mirrored.finish.b.x;
        to.finish_by = mirrored.finish.b.y;
        finNote = " + garis Finish otomatis di-mirror";
      }
      activeWpStartIdx = toIdx;
      wpOrderSequence = [];
      renderRows();
      setWpStatus(
        `<i class="bi bi-check-circle-fill me-1"></i>Berhasil mirror <b>${to.waypoints.length} dot</b> (simetri <b>${mirrored.kind}</b>)${finNote} dari <b>${from.label || from.id} → ${to.label || to.id}</b>! Anda tetap bisa mengedit manual bila urutan berbeda.`,
        "success"
      );
    });

    btnWpClearAll?.addEventListener("click", () => {
      const s = getActiveWpStart();
      if (!s || !s.waypoints.length) return;
      if (!confirm(`Hapus semua ${s.waypoints.length} dot untuk Start ${s.label || s.id}?`)) return;
      pushUndoSnapshot();
      s.waypoints = [];
      wpOrderSequence = [];
      renderRows();
      setWpStatus(`Semua dot untuk <b>${s.label || s.id}</b> telah dikosongkan.`, "secondary");
    });

    btnWpUndo?.addEventListener("click", performUndo);
    btnWpRedo?.addEventListener("click", performRedo);

    // Zoom & Free Hand Pan controls on preview (Corel-style)
    btnPreviewPan?.addEventListener("click", () => setPanMode(!panMode));
    document.getElementById("previewZoomIn")?.addEventListener("click", () => zoomPreviewAt(1.35));
    document.getElementById("previewZoomOut")?.addEventListener("click", () => zoomPreviewAt(1 / 1.35));
    btnPreviewZoomFit?.addEventListener("click", () => resetPreviewCamera());

    // Shortcut Keyboard: Ctrl+Z (Undo), Ctrl+Y / Ctrl+Shift+Z (Redo), tahan Spasi (Free Hand Pan)
    const isTypingField = (el) => el && (el.tagName === "INPUT" || el.tagName === "TEXTAREA" || el.tagName === "SELECT" || el.isContentEditable);
    window.addEventListener("keydown", (e) => {
      if (isTypingField(document.activeElement) || document.querySelector(".modal.show")) return;
      if ((e.ctrlKey || e.metaKey) && !e.altKey) {
        const k = e.key.toLowerCase();
        if (k === "z" && !e.shiftKey) {
          e.preventDefault();
          performUndo();
          return;
        }
        if (k === "y" || (k === "z" && e.shiftKey)) {
          e.preventDefault();
          performRedo();
          return;
        }
      }
      if (e.code === "Space" && !spacePanDown) {
        spacePanDown = true;
        updateCanvasCursor();
      }
    });
    window.addEventListener("keyup", (e) => {
      if (e.code === "Space" && spacePanDown) {
        spacePanDown = false;
        updateCanvasCursor();
      }
    });
    window.addEventListener("blur", () => {
      spacePanDown = false;
      activePan = null;
      updateCanvasCursor();
    });

    document.getElementById("btnClearFinish")?.addEventListener("click", () => {
      finAx.value = ""; finAy.value = ""; finBx.value = ""; finBy.value = "";
      drawPreview();
    });

    for (const el of [widthInput, heightInput, finAx, finAy, finBx, finBy]) {
      el?.addEventListener("input", () => drawPreview());
    }

    wrap.addEventListener("input", (e) => {
      const row = e.target.closest("[data-row-idx]");
      if (!row) return;
      const idx = Number(row.getAttribute("data-row-idx"));
      const field = e.target.getAttribute("data-field");
      if (!field) return;
      if (field === "x" || field === "y" || field === "heading_deg") {
        starts[idx][field] = Number(e.target.value);
      } else if (field.startsWith("finish_")) {
        starts[idx][field] = e.target.value === "" ? "" : Number(e.target.value);
      } else {
        starts[idx][field] = e.target.value;
      }
      syncHidden();
      renderTargetChips();
      drawPreview();
    });

    wrap.addEventListener("click", (e) => {
      const clearFin = e.target.closest("[data-clear-slot-finish]");
      if (clearFin) {
        const idx = Number(clearFin.getAttribute("data-clear-slot-finish"));
        starts[idx].finish_ax = "";
        starts[idx].finish_ay = "";
        starts[idx].finish_bx = "";
        starts[idx].finish_by = "";
        renderRows();
        return;
      }
      const btn = e.target.closest("[data-remove-row]");
      if (!btn) return;
      starts.splice(Number(btn.getAttribute("data-remove-row")), 1);
      renderRows();
    });

    document.getElementById("btnAddStartRow").addEventListener("click", () => {
      const p = PRESETS[starts.length] || {
        id: "start_" + (starts.length + 1),
        label: "Start " + (starts.length + 1),
        color: "#a855f7",
      };
      starts.push({ ...p, x: 300, y: 300, heading_deg: 0, finish_ax: "", finish_ay: "", finish_bx: "", finish_by: "", waypoints: [] });
      activeTarget = { type: "start", index: starts.length - 1 };
      activeWpStartIdx = starts.length - 1;
      renderRows();
    });

    window.addEventListener("resize", () => drawPreview());
    document.getElementById("trackForm").addEventListener("submit", syncHidden);
    renderRows();
  </script>
@endpush
