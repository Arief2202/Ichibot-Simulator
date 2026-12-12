@extends('admin.layout')

@section('title', 'Kelola Lintasan')

@section('content')
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h4 class="fw-bold mb-0"><i class="bi bi-map-fill text-danger me-2"></i>Kelola Lintasan</h4>
      <div class="small text-secondary">Tambah, edit, hapus, atur titik start warna dinamis, dan toggle Show / Hidden.</div>
    </div>
    <a href="{{ route('admin.tracks.create') }}" class="btn btn-danger btn-sm fw-semibold">
      <i class="bi bi-plus-lg me-1"></i>Tambah Lintasan
    </a>
  </div>

  <div class="card bg-black bg-opacity-50 border-secondary-subtle">
    <div class="card-body p-3">
      <div class="table-responsive">
        <table id="adminTracksTable" class="table table-dark table-hover align-middle mb-0 w-100">
          <thead>
            <tr class="small text-secondary">
              <th style="width: 60px;">Urut</th>
              <th style="width: 120px;">Preview</th>
              <th>Nama &amp; Slug</th>
              <th>Tipe / Ukuran</th>
              <th>Start Warna</th>
              <th>Status</th>
              <th class="text-end" style="width: 210px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($tracks as $track)
              @php
                $starts = $track->config_json['starts'] ?? [];
                $isRaster = $track->track_type === 'raster' && $track->image_path;
              @endphp
              <tr class="{{ $track->is_visible ? '' : 'opacity-50' }}">
                <td class="font-mono text-secondary">{{ $track->sort_order }}</td>
                <td>
                  <div class="rounded overflow-hidden border border-secondary-subtle" style="width: 108px; height: 60px; background: #faf9f5;">
                    @if ($isRaster)
                      <img src="{{ $track->image_path }}" alt="{{ $track->name }}" class="w-100 h-100" style="object-fit: contain;" data-auto-horizontal="1">
                    @else
                      <canvas class="w-100 h-100 d-block" data-vector-slug="{{ $track->slug }}"></canvas>
                    @endif
                  </div>
                </td>
                <td>
                  <div class="fw-semibold text-light">{{ $track->name }}</div>
                  <div class="small font-mono text-secondary">{{ $track->slug }}</div>
                  @if ($track->description)
                    <div class="small text-secondary text-truncate" style="max-width: 260px;">{{ $track->description }}</div>
                  @endif
                </td>
                <td class="small">
                  <span class="badge {{ $track->track_type === 'raster' ? 'text-bg-danger' : 'text-bg-info' }} mb-1">
                    {{ strtoupper($track->track_type) }}
                  </span>
                  @if ($track->width_mm && $track->height_mm)
                    <div class="font-mono text-secondary">{{ $track->width_mm }} × {{ $track->height_mm }} mm</div>
                  @endif
                </td>
                <td>
                  @if (count($starts) > 0)
                    <div class="d-flex flex-wrap gap-1">
                      @foreach ($starts as $st)
                        <span class="badge rounded-pill border border-secondary-subtle bg-dark d-inline-flex align-items-center gap-1 fw-normal">
                          <span class="sim-start-dot" style="background: {{ $st['color'] ?? '#94a3b8' }}"></span>
                          {{ $st['label'] ?? $st['id'] }}
                        </span>
                      @endforeach
                    </div>
                  @else
                    <span class="small text-secondary">1 Start default</span>
                  @endif
                </td>
                <td data-order="{{ $track->is_visible ? 1 : 0 }}">
                  <form method="POST" action="{{ route('admin.tracks.toggle', $track) }}" class="m-0">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-xs {{ $track->is_visible ? 'btn-success' : 'btn-outline-secondary' }} fw-semibold" title="Klik untuk ganti Show / Hidden">
                      <i class="bi {{ $track->is_visible ? 'bi-eye-fill' : 'bi-eye-slash-fill' }} me-1"></i>
                      {{ $track->is_visible ? 'SHOW' : 'HIDDEN' }}
                    </button>
                  </form>
                </td>
                <td class="text-end text-nowrap">
                  @if ($track->is_visible)
                    <a href="{{ route('simulator.play', $track->slug) }}" class="btn btn-xs btn-outline-info" title="Uji Play" target="_blank">
                      <i class="bi bi-play-fill"></i>
                    </a>
                  @endif
                  <a href="{{ route('admin.tracks.edit', $track) }}" class="btn btn-xs btn-outline-light">
                    <i class="bi bi-pencil me-1"></i>Edit
                  </a>
                  <form method="POST" action="{{ route('admin.tracks.destroy', $track) }}" class="d-inline"
                    onsubmit="return confirm('Hapus lintasan {{ addslashes($track->name) }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-xs btn-outline-danger">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script type="module">
    import { TRACKS } from "{{ asset('simulator/js/engine/tracks.js') }}";
    import { renderArena } from "{{ asset('simulator/js/engine/renderer.js') }}";

    function renderTrackPreviews() {
      document.querySelectorAll('img[data-auto-horizontal="1"]').forEach((img) => {
        const rotate = () => {
          if (!img.naturalWidth || !img.naturalHeight || img.dataset.rotDone) return;
          if (img.naturalHeight > img.naturalWidth) {
            img.dataset.rotDone = "1";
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
        if (img.complete) rotate();
        else img.addEventListener("load", rotate);
      });

      document.querySelectorAll("canvas[data-vector-slug]").forEach((canvas) => {
        const t = TRACKS.find((x) => x.id === canvas.getAttribute("data-vector-slug"));
        if (t) renderArena(canvas, t, [], { zoom: 1, insetBottom: 0, bgColor: "#faf9f5" });
      });
    }

    new window.DataTable("#adminTracksTable", {
      language: window.ICHIBOT_DT_LANG,
      pageLength: 10,
      lengthMenu: [10, 25, 50, 100],
      order: [[0, "asc"]],
      columnDefs: [
        { orderable: false, searchable: false, targets: [1, 6] },
      ],
      drawCallback: renderTrackPreviews,
    });
    renderTrackPreviews();
  </script>
@endpush
