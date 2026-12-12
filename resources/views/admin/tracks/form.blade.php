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
            <div class="d-flex align-items-center gap-2">
              <span id="previewHoverCoord" class="badge text-bg-dark border border-secondary font-mono small">X: - · Y: -</span>
              <div class="btn-group btn-group-sm">
                <button type="button" id="previewZoomOut" class="btn btn-outline-secondary" title="Perkecil"><i class="bi bi-zoom-out"></i></button>
                <button type="button" id="previewZoomFit" class="btn btn-outline-secondary font-mono">Fit</button>
                <button type="button" id="previewZoomIn" class="btn btn-outline-secondary" title="Perbesar"><i class="bi bi-zoom-in"></i></button>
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
                  <button type="button" id="btnWpModeOrder" class="btn btn-xs btn-outline-success fw-semibold">
                    <i class="bi bi-list-ol me-1"></i>Urutkan (1,2,3…)
                  </button>
                  <button type="button" id="btnWpModeDelete" class="btn btn-xs btn-outline-danger fw-semibold">
                    <i class="bi bi-trash me-1"></i>Hapus Dot
                  </button>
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

            {{-- Scrollable / Zoomable Canvas Box --}}
            <div id="previewCanvasWrap" class="position-relative rounded border border-secondary-subtle overflow-auto d-flex align-items-center justify-content-center"
              style="background: #111827; min-height: 300px; max-height: 68vh;">
              <div id="previewEmptyHint" class="text-center text-secondary p-4 small {{ $track->image_path ? 'd-none' : '' }}">
                <i class="bi bi-image fs-2 d-block mb-1"></i>
                Upload gambar lintasan terlebih dahulu untuk melihat preview dan menempatkan titik Start &amp; Finish secara visual.
              </div>
              <canvas id="trackPreviewCanvas" class="{{ $track->image_path ? '' : 'd-none' }}" style="cursor: crosshair; display: block;"></canvas>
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
@endsection

@push('scripts')
  <script type="module">
    import { analyzeTrackWaypoints } from "/simulator/js/engine/track-analyzer.js";
    import { mirrorRules } from "/simulator/js/engine/tracks.js";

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

    // Waypoint toolbar elements
    const wpStartSelect = document.getElementById("wpStartSelect");
    const btnAutoAnalyzeWp = document.getElementById("btnAutoAnalyzeWp");
    const btnWpModeAdd = document.getElementById("btnWpModeAdd");
    const btnWpModeOrder = document.getElementById("btnWpModeOrder");
    const btnWpModeDelete = document.getElementById("btnWpModeDelete");
    const wpRadiusInput = document.getElementById("wpRadiusInput");
    const btnWpApplyRadius = document.getElementById("btnWpApplyRadius");
    const wpMirrorWrap = document.getElementById("wpMirrorWrap");
    const wpMirrorTarget = document.getElementById("wpMirrorTarget");
    const btnWpMirror = document.getElementById("btnWpMirror");
    const btnWpClearAll = document.getElementById("btnWpClearAll");
    const wpStatusText = document.getElementById("wpStatusText");

    let activeTarget = starts.length ? { type: "start", index: 0 } : { type: "finishA" };
    let activeWpStartIdx = 0;
    let wpOrderSequence = []; // array of waypoint indices already clicked during "Urutkan" mode
    let draggingWpIdx = null;
    let previewZoom = 1;
    let previewImg = null;
    let robotSprite = new Image();
    robotSprite.src = "/simulator/img/ultimate5-top.png";
    robotSprite.onload = () => drawPreview();

    const ROBOT_SPEC = { width: 1084, height: 1034, axleX: 542, axleY: 886.5, pxPerMm: 5.524 };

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

    function renumberWaypoints(list) {
      list.sort((a, b) => (Number(a.g) || 0) - (Number(b.g) || 0));
      list.forEach((wp, i) => { wp.g = i + 1; });
    }

    function syncHidden() {
      jsonInput.value = JSON.stringify(starts);
    }

    function renderWpToolbar() {
      if (!wpStartSelect) return;
      if (activeWpStartIdx >= starts.length) activeWpStartIdx = Math.max(0, starts.length - 1);

      wpStartSelect.innerHTML = starts.length
        ? starts.map((s, i) => `<option value="${i}" ${i === activeWpStartIdx ? "selected" : ""}>${s.label || s.id} (${(s.waypoints || []).length} dot)</option>`).join("")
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
      const isOrder = activeTarget.type === "wpOrder";
      const isDel = activeTarget.type === "wpDelete";
      btnWpModeAdd?.classList.toggle("btn-light", isAdd);
      btnWpModeAdd?.classList.toggle("text-dark", isAdd);
      btnWpModeAdd?.classList.toggle("btn-outline-light", !isAdd);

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

    function drawPreview() {
      if (!previewImg || !previewImg.complete || !previewImg.naturalWidth) return;
      previewEmpty?.classList.add("d-none");
      previewCanvas.classList.remove("d-none");

      const wrapW = Math.max(320, previewWrap.clientWidth - 20);
      const maxH = Math.max(300, Math.round(window.innerHeight * 0.62));
      const baseScale = Math.min(wrapW / previewImg.naturalWidth, maxH / previewImg.naturalHeight);
      const dispW = Math.max(120, Math.round(previewImg.naturalWidth * baseScale * previewZoom));
      const dispH = Math.max(120, Math.round(previewImg.naturalHeight * baseScale * previewZoom));
      const dpr = window.devicePixelRatio || 1;

      previewCanvas.style.width = dispW + "px";
      previewCanvas.style.height = dispH + "px";
      previewCanvas.width = Math.round(dispW * dpr);
      previewCanvas.height = Math.round(dispH * dpr);

      const ctx = previewCanvas.getContext("2d");
      if (!ctx) return;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      // Draw track image
      ctx.fillStyle = "#faf9f5";
      ctx.fillRect(0, 0, dispW, dispH);
      ctx.drawImage(previewImg, 0, 0, dispW, dispH);

      const { w: wMm, h: hMm } = getDimsMm();
      const pxPerMm = dispW / wMm;
      const toPxX = (xMm) => (xMm / wMm) * dispW;
      const toPxY = (yMm) => ((hMm - yMm) / hMm) * dispH;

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
            ctx.fillStyle = "#fff";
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

        // Dashed sequential path 1 -> 2 -> 3 -> ...
        if (wps.length >= 2) {
          ctx.strokeStyle = col;
          ctx.lineWidth = isActive ? 2 : 1.2;
          ctx.setLineDash([6, 4]);
          ctx.beginPath();
          wps.forEach((wp, i) => {
            const wx = toPxX(wp.x), wy = toPxY(wp.y);
            if (i === 0) ctx.moveTo(wx, wy);
            else ctx.lineTo(wx, wy);
          });
          ctx.stroke();
          ctx.setLineDash([]);
        }

        // Individual dots with hit-radius circle + sequence badge
        wps.forEach((wp, wpIdx) => {
          const wx = toPxX(wp.x), wy = toPxY(wp.y);
          const hitR = Math.max(8, (Number(wp.r) || 45) * pxPerMm);
          const isOrdered = isActive && activeTarget.type === "wpOrder" && wpOrderSequence.includes(wpIdx);
          const dotColor = isOrdered ? "#16a34a" : col;

          // Hit-zone translucent ring
          ctx.beginPath();
          ctx.arc(wx, wy, hitR, 0, Math.PI * 2);
          ctx.fillStyle = isOrdered ? "rgba(22, 163, 74, 0.20)" : "rgba(14, 165, 233, 0.16)";
          ctx.fill();
          ctx.strokeStyle = dotColor;
          ctx.lineWidth = isActive ? 1.6 : 1;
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

          ctx.fillStyle = "#ffffff";
          ctx.font = isActive ? "bold 10px monospace" : "bold 8px monospace";
          ctx.textAlign = "center";
          ctx.textBaseline = "middle";
          ctx.fillText(String(wp.g ?? wpIdx + 1), wx, wy + 0.5);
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
        ctx.fillStyle = s.color || "#e11d48";
        ctx.beginPath();
        ctx.roundRect(bx, by, tw + 12, 18, 5);
        ctx.fill();
        ctx.fillStyle = "#ffffff";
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

    function loadPreviewFromUrl(url, autoFillDims = false, autoAnalyzeNew = false) {
      if (!url) return;
      const img = new Image();
      img.onload = () => {
        previewImg = img;
        if (autoFillDims) {
          const grid = Math.max(0.5, Number(gridInput?.value) || 2);
          if (!widthInput.value || autoFillDims) widthInput.value = Math.round(img.naturalWidth * grid);
          if (!heightInput.value || autoFillDims) heightInput.value = Math.round(img.naturalHeight * grid);
        }
        previewZoom = 1;
        drawPreview();
        if (autoAnalyzeNew && starts[0] && (!starts[0].waypoints || starts[0].waypoints.length === 0)) {
          activeWpStartIdx = 0;
          runAutoAnalyzeForActiveStart(true);
        }
      };
      img.src = url;
    }

    // Event: file input selected -> instant local preview + auto-analyze waypoints if empty!
    fileInput?.addEventListener("change", (e) => {
      const f = e.target.files?.[0];
      if (!f) return;
      const objUrl = URL.createObjectURL(f);
      loadPreviewFromUrl(objUrl, true, !IS_EDIT);
    });

    // Load existing image if editing
    @if ($track->image_path)
      loadPreviewFromUrl(@json($track->image_path), false, false);
    @endif

    function eventToMm(e) {
      const rect = previewCanvas.getBoundingClientRect();
      const { w, h } = getDimsMm();
      const nx = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
      const ny = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
      return {
        x: Math.round(nx * w * 2) / 2,
        y: Math.round((1 - ny) * h * 2) / 2,
      };
    }

    function findHitWaypointIndex(ptMm) {
      const s = getActiveWpStart();
      if (!s || !s.waypoints.length) return -1;
      const rect = previewCanvas.getBoundingClientRect();
      const { w } = getDimsMm();
      const mmPerPx = w / Math.max(1, rect.width);
      const minHitMm = Math.max(28, 16 * mmPerPx);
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

    let draggingStart = null;
    previewCanvas.addEventListener("pointerdown", (e) => {
      if (!previewImg) return;
      const pt = eventToMm(e);

      if (activeTarget.type === "wpAdd") {
        const s = getActiveWpStart();
        if (!s) return;
        const hitIdx = findHitWaypointIndex(pt);
        if (hitIdx >= 0) {
          // Drag existing dot to reposition it
          draggingWpIdx = hitIdx;
          previewCanvas.setPointerCapture?.(e.pointerId);
          setWpStatus(`Menggeser dot #${s.waypoints[hitIdx].g} (${s.label || s.id})…`, "info");
          return;
        }
        const radiusMm = Math.max(15, Math.min(300, Number(wpRadiusInput?.value) || 45));
        const nextG = s.waypoints.length ? Math.max(...s.waypoints.map((w) => Number(w.g) || 0)) + 1 : 1;
        s.waypoints.push({ g: nextG, x: pt.x, y: pt.y, r: radiusMm });
        renumberWaypoints(s.waypoints);
        renderRows();
        setWpStatus(`Dot #${s.waypoints.length} ditambahkan di (${pt.x.toFixed(0)}, ${pt.y.toFixed(0)}) mm. Klik dot lama untuk menggeser posisinya.`, "info");
        return;
      }

      if (activeTarget.type === "wpDelete") {
        const s = getActiveWpStart();
        if (!s) return;
        const hitIdx = findHitWaypointIndex(pt);
        if (hitIdx >= 0) {
          const removedG = s.waypoints[hitIdx].g;
          s.waypoints.splice(hitIdx, 1);
          renumberWaypoints(s.waypoints);
          renderRows();
          setWpStatus(`Dot #${removedG} dihapus. Sisa ${s.waypoints.length} dot (otomatis diurutkan ulang 1..${s.waypoints.length}).`, "warning");
        }
        return;
      }

      if (activeTarget.type === "wpOrder") {
        const s = getActiveWpStart();
        if (!s || !s.waypoints.length) return;
        const hitIdx = findHitWaypointIndex(pt);
        if (hitIdx < 0) return;
        if (!wpOrderSequence.includes(hitIdx)) {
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
        starts[activeTarget.index].x = pt.x;
        starts[activeTarget.index].y = pt.y;
        draggingStart = { index: activeTarget.index, origin: pt };
        previewCanvas.setPointerCapture?.(e.pointerId);
        renderRows();
      } else if (activeTarget.type === "slotFinish" && starts[activeTarget.index]) {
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
      const pt = eventToMm(e);
      hoverCoordEl.textContent = `X: ${pt.x.toFixed(1)} mm · Y: ${pt.y.toFixed(1)} mm`;

      if (draggingWpIdx !== null) {
        const s = getActiveWpStart();
        if (s && s.waypoints[draggingWpIdx]) {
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

    previewCanvas.addEventListener("pointerup", () => {
      draggingStart = null;
      if (draggingWpIdx !== null) {
        draggingWpIdx = null;
        renderRows();
      }
    });
    previewCanvas.addEventListener("pointercancel", () => {
      draggingStart = null;
      draggingWpIdx = null;
    });

    // Target chip switcher
    previewChips.addEventListener("click", (e) => {
      const sBtn = e.target.closest("[data-pick-start]");
      if (sBtn) {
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
        activeTarget = { type: fBtn.getAttribute("data-pick-finish") === "A" ? "finishA" : "finishB" };
        wpOrderSequence = [];
        renderTargetChips();
        drawPreview();
      }
    });

    // Waypoint toolbar event listeners
    wpStartSelect?.addEventListener("change", () => {
      activeWpStartIdx = Number(wpStartSelect.value) || 0;
      wpOrderSequence = [];
      renderWpToolbar();
      drawPreview();
    });

    btnAutoAnalyzeWp?.addEventListener("click", () => runAutoAnalyzeForActiveStart(false));

    btnWpModeAdd?.addEventListener("click", () => {
      activeTarget = { type: "wpAdd" };
      wpOrderSequence = [];
      renderTargetChips();
      setWpStatus("Mode <b>Tambah / Geser Dot</b> aktif: klik area lintasan untuk menambah dot baru, atau klik &amp; tahan dot yang ada untuk memindahkannya.", "info");
      drawPreview();
    });

    btnWpModeOrder?.addEventListener("click", () => {
      activeTarget = { type: "wpOrder" };
      wpOrderSequence = [];
      renderTargetChips();
      setWpStatus("Mode <b>Urutkan Dot</b> aktif: klik dot satu per satu sesuai urutan jalur robot dari Start ke Finish (1 → 2 → 3 → …).", "success");
      drawPreview();
    });

    btnWpModeDelete?.addEventListener("click", () => {
      activeTarget = { type: "wpDelete" };
      wpOrderSequence = [];
      renderTargetChips();
      setWpStatus("Mode <b>Hapus Dot</b> aktif: klik dot mana saja untuk menghapusnya (urutan otomatis dirapikan kembali).", "danger");
      drawPreview();
    });

    btnWpApplyRadius?.addEventListener("click", () => {
      const s = getActiveWpStart();
      if (!s || !s.waypoints.length) return;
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
      s.waypoints = [];
      wpOrderSequence = [];
      renderRows();
      setWpStatus(`Semua dot untuk <b>${s.label || s.id}</b> telah dikosongkan.`, "secondary");
    });

    // Zoom controls on preview
    document.getElementById("previewZoomIn")?.addEventListener("click", () => { previewZoom = Math.min(4, previewZoom * 1.35); drawPreview(); });
    document.getElementById("previewZoomOut")?.addEventListener("click", () => { previewZoom = Math.max(0.5, previewZoom / 1.35); drawPreview(); });
    document.getElementById("previewZoomFit")?.addEventListener("click", () => { previewZoom = 1; drawPreview(); });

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
