<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Battle Panitia · Ichibot Simulator</title>
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-expand-lg border-bottom border-secondary-subtle sticky-top" style="background: rgba(15, 23, 42, 0.96); backdrop-filter: blur(8px);">
    <div class="container">
      <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('panitia.battles.index') }}">
        <i class="bi bi-trophy-fill text-danger"></i>
        <span>Battle Panitia</span>
      </a>
      <div class="d-flex align-items-center gap-2">
        <span class="small text-secondary d-none d-md-inline">
          <i class="bi bi-person-badge me-1"></i>{{ auth()->user()->name }}
          <span class="badge {{ auth()->user()->roleBadgeClass() }} ms-1 text-uppercase">{{ auth()->user()->roleLabel() }}</span>
        </span>
        <a href="{{ route('simulator.maps') }}" class="btn btn-sm btn-outline-light">
          <i class="bi bi-map me-1"></i>Maps
        </a>
        @if (auth()->user()->canManageTracks())
          <a href="{{ route('admin.tracks.index') }}" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-sliders me-1"></i>Lintasan
          </a>
        @endif
        @if (auth()->user()->canManageUsers())
          <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-people me-1"></i>Users
          </a>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="m-0">
          @csrf
          <button type="submit" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-box-arrow-right"></i>
          </button>
        </form>
      </div>
    </div>
  </nav>

  <main class="container py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
      <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Daftar Room Battle</h4>
        <div class="small text-secondary">Kelola room pertandingan, buka layar arena panitia, dan pantau hasil match.</div>
      </div>
      <button type="button" class="btn btn-danger btn-sm fw-semibold d-inline-flex align-items-center gap-1 px-3"
        data-bs-toggle="modal" data-bs-target="#createBattleModal">
        <i class="bi bi-plus-lg"></i> Buat Room Battle Baru
      </button>
    </div>

    @if (session('success'))
      <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
        <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif
    @if (session('error'))
      <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
        <i class="bi bi-exclamation-circle me-1"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif

    {{-- Tabel Penuh Daftar Room Battle (DataTables Offline) --}}
    <div class="card bg-black bg-opacity-50 border-secondary-subtle">
      <div class="card-body p-3">
        <div class="table-responsive">
          <table id="battlesListTable" class="table table-dark table-hover align-middle mb-0 w-100">
            <thead>
              <tr class="small text-secondary">
                <th>Nama Match &amp; Kode</th>
                <th>Lintasan</th>
                <th>Peserta per Start</th>
                <th>Status</th>
                <th>Dibuat</th>
                <th class="text-end" style="width: 170px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($battles as $b)
                @php
                  $statusBadge = match ($b->status) {
                    'waiting' => 'text-bg-warning text-dark',
                    'active' => 'text-bg-success',
                    'finished' => 'text-bg-secondary',
                    default => 'text-bg-dark',
                  };
                @endphp
                <tr>
                  <td>
                    <div class="fw-bold text-light">{{ $b->title ?: 'Battle Tanpa Nama' }}</div>
                    <span class="badge text-bg-dark border border-secondary font-mono">{{ $b->code }}</span>
                  </td>
                  <td class="small">
                    <div class="fw-semibold text-light">{{ $b->track?->name ?? '-' }}</div>
                    <div class="text-secondary font-mono" style="font-size: 0.72rem;">{{ $b->track?->slug ?? '' }}</div>
                  </td>
                  <td class="small">
                    <div class="d-flex flex-wrap gap-2">
                      @foreach ($b->slots_json ?? [] as $sl)
                        <div class="d-inline-flex align-items-center gap-1 px-2 py-1 rounded border border-secondary-subtle bg-dark">
                          <span class="sim-start-dot" style="background: {{ $sl['color'] ?? '#94a3b8' }}"></span>
                          <span class="text-secondary">{{ $sl['label'] }}:</span>
                          <strong class="text-light">{{ $sl['user_name'] ?: 'Kosong' }}</strong>
                          @if ($b->winner_slot === $sl['slot_id'])
                            <span class="ms-1" title="Pemenang">🏆</span>
                          @endif
                        </div>
                      @endforeach
                    </div>
                  </td>
                  <td>
                    <span class="badge {{ $statusBadge }} text-uppercase">
                      {{ $b->status === 'waiting' ? 'MENUNGGU START' : strtoupper($b->status) }}
                    </span>
                  </td>
                  <td class="small text-secondary text-nowrap" data-order="{{ $b->created_at?->timestamp ?? 0 }}">
                    {{ $b->created_at?->format('d/m/Y H:i') }}
                  </td>
                  <td class="text-end text-nowrap">
                    <a href="{{ route('panitia.battles.arena', $b->code) }}" class="btn btn-xs btn-info text-dark fw-semibold">
                      <i class="bi bi-tv me-1"></i>Buka Arena
                    </a>
                    <form method="POST" action="{{ route('panitia.battles.destroy', $b->code) }}" class="d-inline"
                      onsubmit="return confirm('Hapus room battle {{ addslashes($b->title ?: $b->code) }}?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-xs btn-outline-danger" title="Hapus">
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
  </main>

  {{-- Modal Pop-up Buat Room Battle Baru --}}
  <div class="modal fade" id="createBattleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="POST" action="{{ route('panitia.battles.store') }}" class="modal-content bg-dark text-light border-secondary">
        @csrf
        <div class="modal-header border-secondary py-2">
          <h6 class="modal-title fw-bold">
            <i class="bi bi-plus-circle-fill text-danger me-1"></i>Buat Room Battle Baru
          </h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          @if ($errors->any())
            <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
          @endif

          <div class="mb-3">
            <label for="battleTitleInput" class="form-label small text-secondary">Nama Match *</label>
            <input id="battleTitleInput" type="text" name="title" value="{{ old('title') }}" required
              class="form-control form-control-sm bg-black text-light border-secondary"
              placeholder="misal: Babak Penyisihan Match 1 / Final SMA">
          </div>

          <div class="mb-3">
            <label for="battleTrackSelect" class="form-label small text-secondary">Pilih Lintasan Battle *</label>
            <select id="battleTrackSelect" name="track_id" required class="form-select form-select-sm bg-black text-light border-secondary">
              @foreach ($tracks as $t)
                <option value="{{ $t->id }}" {{ old('track_id') == $t->id ? 'selected' : '' }}>
                  {{ $t->name }} ({{ count($t->config_json['starts'] ?? []) ?: 1 }} Start)
                </option>
              @endforeach
            </select>
          </div>

          <div>
            <label class="form-label small text-secondary fw-semibold">Assign Peserta ke Warna Start</label>
            <div id="battleSlotsContainer" class="d-flex flex-column gap-2"></div>
            <div class="small text-secondary mt-2" style="font-size: 0.74rem;">
              Peserta yang dipilih akan otomatis melihat undangan battle di halaman utama &amp; posisi robotnya terkunci sesuai warna start.
            </div>
          </div>
        </div>
        <div class="modal-footer border-secondary py-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-sm btn-danger fw-semibold px-3">
            <i class="bi bi-broadcast me-1"></i>Buat &amp; Buka Arena
          </button>
        </div>
      </form>
    </div>
  </div>

  @php
    $tracksForJs = $tracks->map(function ($t) {
      return [
        'id' => $t->id,
        'starts' => $t->config_json['starts'] ?? [['id' => 'red', 'label' => 'Merah', 'color' => '#e11d48']],
      ];
    })->values();
  @endphp

  <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dataTables.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dataTables.bootstrap5.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dt-id.js') }}"></script>
  <script>
    new window.DataTable("#battlesListTable", {
      language: Object.assign({}, window.ICHIBOT_DT_LANG, {
        emptyTable: "Belum ada room battle. Klik Buat Room Battle Baru untuk memulai.",
      }),
      pageLength: 10,
      lengthMenu: [10, 25, 50, 100],
      order: [[4, "desc"]],
      columnDefs: [
        { orderable: false, searchable: false, targets: [5] },
      ],
    });
    const TRACKS_DATA = @json($tracksForJs);
    const PESERTA_LIST = @json($peserta);

    const trackSel = document.getElementById("battleTrackSelect");
    const slotsWrap = document.getElementById("battleSlotsContainer");

    function renderSlotSelects() {
      const tid = Number(trackSel.value);
      const track = TRACKS_DATA.find((t) => t.id === tid) || TRACKS_DATA[0];
      const starts = track?.starts || [];

      slotsWrap.innerHTML = starts.map((st, idx) => {
        const defUserId = PESERTA_LIST[idx]?.id ?? "";
        const opts = ['<option value="">-- Belum dipilih --</option>']
          .concat(PESERTA_LIST.map((u) => {
            const label = `${u.name} (${u.username || u.role})${u.team_name ? " · " + u.team_name : ""}`;
            return `<option value="${u.id}" ${u.id === defUserId ? "selected" : ""}>${label}</option>`;
          }))
          .join("");
        return `
          <div class="p-2 rounded border border-secondary-subtle bg-black bg-opacity-50 d-flex align-items-center gap-2">
            <span class="sim-start-dot sim-start-dot-lg" style="background: ${st.color || '#94a3b8'}"></span>
            <span class="fw-semibold small text-nowrap" style="min-width: 68px;">${st.label || st.id}</span>
            <select name="slot_users[${st.id}]" class="form-select form-select-sm bg-dark text-light border-secondary">
              ${opts}
            </select>
          </div>
        `;
      }).join("");
    }

    trackSel.addEventListener("change", renderSlotSelects);
    renderSlotSelects();

    @if ($errors->any())
      window.bootstrap?.Modal.getOrCreateInstance(document.getElementById("createBattleModal")).show();
    @endif
  </script>
</body>
</html>
