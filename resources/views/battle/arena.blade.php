<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Arena Panitia · {{ $battle->code }}</title>
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body>
  <div id="panitiaArenaRoot" class="d-flex flex-column vh-100 overflow-hidden" style="background: #020617;">
    {{-- Header Panitia Ringkas --}}
    <div class="sim-topbar px-3 py-2 d-flex flex-wrap align-items-center gap-2">
      <a href="{{ route('panitia.battles.index') }}" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1">
        <i class="bi bi-arrow-left"></i> <span>Daftar Battle</span>
      </a>

      <div class="d-flex align-items-center gap-2">
        <span class="badge text-bg-danger font-mono">{{ $battle->code }}</span>
        <strong class="text-light small">{{ $battle->title }}</strong>
        <span class="small text-secondary d-none d-md-inline">· {{ $track->name }}</span>
        <span id="wsStatusBadge" class="badge text-bg-secondary font-mono" style="font-size: 0.68rem;">WS…</span>
        <span class="badge text-bg-dark border border-secondary font-mono fs-6 ms-1" title="Timer Match">
          <i class="bi bi-stopwatch me-1 text-warning"></i><span id="panitiaMasterTimer">0.00 s</span>
        </span>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-1 ms-auto">
        <button id="btnPanitiaStartRace" type="button"
          class="btn btn-sm btn-success fw-bold d-inline-flex align-items-center gap-1 {{ $battle->status === 'waiting' ? '' : 'd-none' }}">
          <i class="bi bi-play-fill"></i> Start Race (Bareng)
        </button>

        <button type="button" class="btn btn-xs btn-outline-info" data-bs-toggle="modal" data-bs-target="#assignModal">
          <i class="bi bi-people me-1"></i>Atur Peserta
        </button>

        <button id="btnCopyBattleLink" type="button" class="btn btn-xs btn-outline-light" title="Salin link untuk peserta">
          <i class="bi bi-link-45deg me-1"></i>Link Peserta
        </button>

        <button id="btnPanitiaResetMatch" type="button" class="btn btn-xs btn-warning text-dark fw-semibold">
          <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Match
        </button>

        @if ($battle->status !== 'finished')
          <form id="formCloseBattle" method="POST" action="{{ route('panitia.battles.close', $battle->code) }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-xs btn-outline-danger">Tutup</button>
          </form>
        @endif

        <button id="btnArenaFullscreen" type="button" class="btn btn-xs btn-outline-secondary" title="Layar penuh">
          <i class="bi bi-arrows-fullscreen"></i>
        </button>
      </div>
    </div>

    {{-- Live Scoreboard Bar (1 kartu per warna Start: Merah vs Biru / 3-4 warna) --}}
    <div class="px-3 py-2 border-bottom border-secondary-subtle" style="background: rgba(15, 23, 42, 0.9);">
      <div id="battleScoreboard" class="row g-2"></div>
    </div>

    {{-- Canvas Lintasan Penuh (Hanya Lintasan + Robot-Robot Real-Time) --}}
    <div class="position-relative flex-grow-1" style="background: #111827; min-height: 0;">
      <canvas id="battleArenaCanvas" class="w-100 h-100 d-block"></canvas>

      {{-- Banner Pemenang Tercepat --}}
      <div id="winnerBanner" class="position-absolute top-0 start-50 translate-middle-x mt-3 px-4 py-2 rounded-pill border border-warning bg-black bg-opacity-75 shadow d-none" style="z-index: 20;">
        <span id="winnerBannerText" class="fw-bold text-warning small"></span>
      </div>

      {{-- Overlay Countdown Sinkron 3-2-1-GO! --}}
      <div id="raceCountdownOverlay" class="position-absolute top-50 start-50 translate-middle text-center d-none" style="z-index: 25; pointer-events: none;">
        <div id="raceCountdownNum" class="fw-bold font-mono text-warning" style="font-size: 6rem; line-height: 1; text-shadow: 0 6px 28px rgba(0,0,0,0.9);">3</div>
      </div>
    </div>
  </div>

  {{-- Modal Ganti Peserta per Slot Warna --}}
  <div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="POST" action="{{ route('panitia.battles.slots', $battle->code) }}" class="modal-content bg-dark text-light border-secondary">
        @csrf
        @method('PATCH')
        <div class="modal-header border-secondary py-2">
          <h6 class="modal-title fw-semibold"><i class="bi bi-people-fill text-info me-1"></i>Atur Peserta Battle ({{ $battle->code }})</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body d-flex flex-column gap-2">
          @foreach ($battle->slots_json ?? [] as $sl)
            <div class="p-2 rounded border border-secondary-subtle bg-black bg-opacity-25 d-flex align-items-center gap-2">
              <span class="sim-start-dot sim-start-dot-lg" style="background: {{ $sl['color'] ?? '#94a3b8' }}"></span>
              <span class="fw-semibold small" style="min-width: 72px;">{{ $sl['label'] }}</span>
              <select name="slot_users[{{ $sl['slot_id'] }}]" class="form-select form-select-sm bg-dark text-light border-secondary">
                <option value="">-- Kosong --</option>
                @foreach ($peserta as $u)
                  <option value="{{ $u->id }}" {{ (int) ($sl['user_id'] ?? 0) === $u->id ? 'selected' : '' }}>
                    {{ $u->name }} ({{ $u->username ?: $u->role }}){{ $u->team_name ? ' · ' . $u->team_name : '' }}
                  </option>
                @endforeach
              </select>
            </div>
          @endforeach
        </div>
        <div class="modal-footer border-secondary py-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-sm btn-info text-dark fw-semibold">Simpan Peserta</button>
        </div>
      </form>
    </div>
  </div>

  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  <script type="module">
    import { bootBattleArena } from "{{ asset('simulator/js/battle-arena.js') }}";
    bootBattleArena({
      code: @json($battle->code),
      initialStatus: @json($battle->status),
      trackRow: @json($track),
      initialSlots: @json($battle->slots_json ?? []),
      slotStates: @json($slotStates ?? []),
      wsPort: @json($wsPort ?? 8090),
      syncResultUrl: "{{ route('panitia.battles.sync_result', $battle->code) }}",
      csrfToken: "{{ csrf_token() }}",
      joinUrl: "{{ route('battle.play', $battle->code) }}",
    });
  </script>
</body>
</html>
