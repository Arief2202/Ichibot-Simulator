<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Ichibot Simulator · Ultimate 5 Max</title>

  {{-- Bootstrap 5.3 CSS & Bootstrap Icons --}}
  <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
  <link href="{{ asset('vendor/datatables/dataTables.bootstrap5.min.css') }}" rel="stylesheet">
  <link href="{{ asset('simulator/css/simulator.css') }}" rel="stylesheet">
</head>
<body>
  <div id="simulatorRoot" class="sim-shell mobile-lcd-docked d-flex flex-column">
    {{-- Top Toolbar Ringkas: Tombol Back ke Daftar Lintasan + Nama Lintasan + Badge Battle (jika mode Battle) + Layar Penuh --}}
    <div class="sim-topbar px-3 py-2 d-flex flex-wrap align-items-center gap-2">
      <a href="{{ route('simulator.maps') }}" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1 fw-semibold">
        <i class="bi bi-arrow-left"></i>
        <span>Lintasan</span>
      </a>
      <span id="activeTrackTitle" class="fw-semibold text-light small text-truncate ms-1">{{ $trackName }}</span>

      @if (! empty($battleConfig))
        <div class="d-flex flex-wrap align-items-center gap-2 ms-1">
          <span class="badge text-bg-warning text-dark font-mono">
            <i class="bi bi-trophy-fill me-1"></i>{{ $battleConfig['code'] }}
          </span>
          @php
            $battleSlotBg = $battleConfig['slotColor'] ?? '#e11d48';
            $battleSlotFg = \App\Support\ColorHelper::contrastText($battleSlotBg);
          @endphp
          <span class="badge rounded-pill d-inline-flex align-items-center gap-1 fw-semibold" style="background: {{ $battleSlotBg }}; color: {{ $battleSlotFg }};">
            Start {{ $battleConfig['slotLabel'] }} (Terkunci)
          </span>
          <span id="battlePesertaStatusBadge" class="badge text-bg-secondary">SIAP</span>
          <span class="small text-secondary font-mono">Retry: <strong id="battlePesertaRetry" class="text-light">0</strong></span>
        </div>
      @endif

      <div class="ms-auto d-flex align-items-center gap-1">
        <span id="simStatusMsg" class="text-secondary small text-truncate d-none d-xl-inline me-2" style="max-width: 220px; font-size: 0.72rem;"></span>

        {{-- Desktop: Export Excel, Import Excel, Reset Plan X, Reset Factory Setting di sebelah Fullscreen --}}
        <div class="d-none d-lg-flex align-items-center gap-1">
          <button type="button" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1" data-action="export-excel" title="Export Backup Excel (.xlsx)">
            <i class="bi bi-file-earmark-spreadsheet"></i>
            <span>Export Excel</span>
          </button>
          <button type="button" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1" data-action="import-excel" title="Import Backup Excel (.xlsx)">
            <i class="bi bi-file-earmark-arrow-up"></i>
            <span>Import Excel</span>
          </button>
          <button type="button" class="btn btn-sm btn-outline-info d-inline-flex align-items-center gap-1" data-action="reset-plan" title="Reset hanya Plan yang sedang aktif">
            <i class="bi bi-arrow-counterclockwise"></i>
            <span class="js-reset-plan-label">Reset Plan 1</span>
          </button>
          <button type="button" class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#resetDefaultModal" title="Kembalikan semua Plan &amp; Setting ke bawaan pabrik">
            <i class="bi bi-arrow-repeat"></i>
            <span>Reset Factory Setting</span>
          </button>
        </div>

        {{-- Mobile: Dropdown Menu di sebelah Fullscreen --}}
        <div class="dropdown d-lg-none">
          <button class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Menu Backup &amp; Reset">
            <i class="bi bi-three-dots-vertical"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark border-secondary shadow small">
            <li>
              <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-success" data-action="export-excel">
                <i class="bi bi-file-earmark-spreadsheet"></i> Export Excel
              </button>
            </li>
            <li>
              <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-action="import-excel">
                <i class="bi bi-file-earmark-arrow-up"></i> Import Excel
              </button>
            </li>
            <li><hr class="dropdown-divider border-secondary"></li>
            <li>
              <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-info" data-action="reset-plan">
                <i class="bi bi-arrow-counterclockwise"></i> <span class="js-reset-plan-label">Reset Plan 1</span>
              </button>
            </li>
            <li>
              <button type="button" class="dropdown-item d-flex align-items-center gap-2 text-warning" data-bs-toggle="modal" data-bs-target="#resetDefaultModal">
                <i class="bi bi-arrow-repeat"></i> Reset Factory Setting
              </button>
            </li>
          </ul>
        </div>

        <input id="inputImportExcel" type="file" accept=".xlsx,.xls" class="d-none">

        <button id="btnFullscreen" type="button" class="btn btn-sm btn-outline-secondary" title="Layar penuh">
          <i class="bi bi-arrows-fullscreen"></i>
        </button>
      </div>
    </div>

    {{-- Main Workspace: Kiri (Lintasan Canvas + Kontrol), Kanan (UI Robot / Tabel Plan) --}}
    <div class="d-flex flex-column flex-lg-row flex-grow-1 min-vh-0" style="min-height: 0;">
      {{-- Arena Lintasan --}}
      <div class="sim-arena-wrap flex-grow-1 d-flex flex-column">
        <div class="sim-arena-stage">
          <canvas id="arenaCanvas" class="sim-arena-canvas position-absolute top-0 start-0"></canvas>

          {{-- Overlay Countdown Sinkron Battle 3-2-1-GO! --}}
          <div id="pesertaCountdownOverlay" class="position-absolute top-50 start-50 translate-middle text-center d-none" style="z-index: 25; pointer-events: none;">
            <div id="pesertaCountdownNum" class="fw-bold font-mono text-warning" style="font-size: 5rem; line-height: 1; text-shadow: 0 6px 24px rgba(0,0,0,0.9);">3</div>
          </div>

          {{-- Overlay Hasil Stop (auto-hide 2.5 detik + tombol tutup) --}}
          <div id="stopResultOverlay" class="sim-stop-overlay p-3 pt-2 text-center d-none">
            <button id="btnCloseStopOverlay" type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-2" style="font-size: 0.65rem;" aria-label="Tutup"></button>
            <div class="text-uppercase text-secondary px-3" style="font-size: 0.7rem; letter-spacing: 0.12em;">Robot Stop At</div>
            <div id="stopTimeText" class="font-mono fs-3 fw-bold mt-1">0.00 s</div>
            <div id="stopPlanText" class="font-mono small text-light-emphasis">P1 · I:000</div>
            <div id="stopWaypointText" class="font-mono small text-info mt-1 d-none">Point terlewati 0/0</div>
            <div id="stopReasonText" class="small fw-semibold text-success mt-1">Plan selesai</div>
          </div>

          {{-- Touch D-Pad saat Free Move aktif --}}
          <div id="touchDpad" class="sim-dpad d-none">
            <div></div>
            <button type="button" class="btn btn-sm btn-dark border-secondary" data-dpad="fwd" title="Maju"><i class="bi bi-arrow-up"></i></button>
            <div></div>
            <button type="button" class="btn btn-sm btn-dark border-secondary" data-dpad="left" title="Putar kiri"><i class="bi bi-arrow-counterclockwise"></i></button>
            <button type="button" class="btn btn-sm btn-dark border-secondary" data-dpad="back" title="Mundur"><i class="bi bi-arrow-down"></i></button>
            <button type="button" class="btn btn-sm btn-dark border-secondary" data-dpad="right" title="Putar kanan"><i class="bi bi-arrow-clockwise"></i></button>
          </div>
        </div>

        {{-- Dock Tombol Kontrol Lintasan --}}
        <div class="sim-controls-dock p-2 d-flex flex-column gap-2">
          {{-- Bar Free Move --}}
          <div id="freeMoveBar" class="d-none d-flex flex-wrap align-items-center gap-2 pb-2 border-bottom border-secondary-subtle small">
            <span class="fw-semibold text-info">
              <i class="bi bi-arrows-move me-1"></i>Free Move
            </span>
            <span class="text-secondary d-none d-md-inline"><b>↑↓</b> maju/mundur · <b>←→</b> putar · <b>Shift</b> halus</span>
            <div class="d-flex flex-wrap align-items-center gap-1">
              <span class="text-secondary">Simpan:</span>
              <div id="freeMoveSaveCp" class="d-flex flex-wrap gap-1"></div>
            </div>
            <div class="d-flex align-items-center gap-1">
              <span class="text-secondary">Speed:</span>
              <div id="freeMoveSpeedBtns" class="d-flex gap-1"></div>
            </div>
            <div id="freeMoveDelCp" class="d-flex flex-wrap align-items-center gap-1"></div>
            <button id="btnCloseFreeMove" type="button" class="btn btn-xs btn-outline-light ms-auto">Tutup</button>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2">
            {{-- Jalankan / Jeda / Stop / Reset / Free Move (Desktop saja; di mobile pakai tombol fisik OKR & dock bawah) --}}
            <div class="d-none d-lg-flex align-items-center gap-1">
              <button id="btnRun" type="button" class="btn btn-sm btn-success fw-semibold d-inline-flex align-items-center gap-1">
                <i class="bi bi-play-fill"></i> <span id="btnRunLabel">Jalankan</span>
              </button>
              <button id="btnPause" type="button" class="btn btn-sm btn-secondary d-none">Jeda</button>
              <button id="btnStop" type="button" class="btn btn-sm btn-danger fw-semibold d-none">
                <i class="bi bi-stop-fill"></i> Stop
              </button>
              <button id="btnReset" type="button" class="btn btn-sm btn-outline-light" title="Reset ke posisi start">
                <i class="bi bi-arrow-counterclockwise"></i> Reset
              </button>
              <button id="btnFreeMove" type="button" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1" title="Geser posisi robot secara manual">
                <i class="bi bi-arrows-move"></i> Free Move
              </button>
            </div>

            {{-- Kecepatan Simulasi (Desktop) --}}
            <div class="d-none d-lg-flex align-items-center gap-1">
              <span class="small text-secondary me-1">Speed</span>
              <button type="button" class="btn btn-xs btn-outline-secondary font-mono" data-sim-speed="0.25">0.25×</button>
              <button type="button" class="btn btn-xs btn-outline-secondary font-mono" data-sim-speed="0.5">0.5×</button>
              <button type="button" class="btn btn-xs btn-primary font-mono" data-sim-speed="1">1×</button>
              <button type="button" class="btn btn-xs btn-outline-secondary font-mono" data-sim-speed="2">2×</button>
              <button type="button" class="btn btn-xs btn-outline-secondary font-mono" data-sim-speed="4">4×</button>
            </div>

            {{-- Zoom (Desktop saja; di mobile pakai cubit 2 jari langsung di lintasan) --}}
            <div class="d-none d-lg-flex align-items-center gap-1">
              <button id="zoomOutBtn" type="button" class="btn btn-xs btn-outline-secondary" title="Perkecil"><i class="bi bi-zoom-out"></i></button>
              <input id="zoomSlider" type="range" min="0" max="1" step="0.01" value="0" class="form-range" style="width: 82px;">
              <button id="zoomInBtn" type="button" class="btn btn-xs btn-outline-secondary" title="Perbesar"><i class="bi bi-zoom-in"></i></button>
              <button id="zoomFitBtn" type="button" class="btn btn-xs btn-outline-secondary font-mono">Fit</button>
            </div>

            {{-- Telemetry Waktu / Index / Fase --}}
            <div class="sim-telemetry-strip d-flex align-items-center gap-3 small">
              <span><span class="text-secondary">Waktu</span> <strong id="telTime" class="font-mono">0.00 s</strong></span>
              <span><span class="text-secondary">Index</span> <strong id="telIndex" class="font-mono">i:000</strong></span>
              <span class="text-truncate" style="max-width: 150px;"><span class="text-secondary">Fase</span> <strong id="telPhase">-</strong></span>
            </div>
          </div>
        </div>
      </div>

      {{-- Panel Kanan: Sensor Bar + Layar Robot (LCD + 6 Tombol) + Tabel Plan --}}
      <aside id="rightPane" class="sim-right-pane d-flex flex-column">
        <div class="p-3 flex-grow-1 overflow-auto d-flex flex-column gap-3">
          {{-- Indikator 14 Sensor Garis --}}
          <div class="rounded border border-secondary-subtle bg-dark bg-opacity-50 p-2">
            <div class="text-secondary mb-1" style="font-size: 0.72rem;">Sensor garis (S14 kiri → S1 kanan)</div>
            <div id="sensorLedBar" class="sim-sensor-bar">
              @for ($i = 0; $i < 14; $i++)
                <div class="sim-sensor-led"></div>
              @endfor
            </div>
          </div>

          {{-- Switcher Tampilan: Layar Robot / Tabel Plan --}}
          <div class="d-flex align-items-center justify-content-between gap-2">
            <span class="small text-secondary">Tampilan</span>
            <div class="btn-group btn-group-sm" role="group">
              <button type="button" class="btn btn-primary" data-right-view="robot">
                <i class="bi bi-cpu me-1"></i>Layar Robot
              </button>
              <button type="button" class="btn btn-outline-secondary" data-right-view="table">
                <i class="bi bi-table me-1"></i>Tabel Plan
              </button>
            </div>
          </div>

          {{-- Panel Layar Robot (LCD 128x128 + 6 Tombol Fisik) & Mobile Free Move Controller --}}
          <div id="robotLcdPanel" class="sim-robot-housing">
            {{-- Mode Normal: Progres Point + LCD + 6 Tombol Fisik + Start/Speed/FreeMove --}}
            <div id="robotLcdNormalView">
              {{-- Bar Atas Interface: Point terlewati (Mobile & Desktop) + Tombol Icon Leaderboard (Mobile kanan atas) --}}
              <div id="robotHudBar" class="d-flex align-items-center justify-content-between gap-2 mb-2 pb-1 border-bottom border-secondary-subtle">
                <div id="waypointProgressWrap" class="d-none d-flex align-items-center justify-content-lg-center gap-1 flex-grow-1">
                  <i class="bi bi-geo-alt-fill text-info" style="font-size: 0.78rem;"></i>
                  <span class="text-secondary" style="font-size: 0.78rem;">Point terlewati</span>
                  <strong id="waypointProgressText" class="font-mono text-light" style="font-size: 0.82rem;">0/0</strong>
                </div>
                <button id="btnOpenMobileLeaderboard" type="button"
                  class="btn btn-xs btn-dark border-warning text-warning d-lg-none ms-auto d-inline-flex align-items-center gap-1"
                  title="Lihat Leaderboard Lintasan">
                  <i class="bi bi-trophy-fill"></i>
                </button>
              </div>

              <div class="d-flex align-items-center justify-content-center gap-2">
                <div class="d-flex flex-column align-items-end gap-2">
                  <button type="button" class="sim-phys-btn" data-robot-btn="UPL">UPL</button>
                  <button type="button" class="sim-phys-btn align-self-start" data-robot-btn="OKL">OKL</button>
                  <button type="button" class="sim-phys-btn" data-robot-btn="DWNL">DWNL</button>
                </div>

                <div class="sim-lcd-frame">
                  <canvas id="robotLcdCanvas" width="128" height="128" class="sim-lcd-canvas"></canvas>
                </div>

                <div class="d-flex flex-column align-items-start gap-2">
                  <button type="button" class="sim-phys-btn" data-robot-btn="UPR">UPR</button>
                  <button type="button" class="sim-phys-btn btn-okr align-self-end" data-robot-btn="OKR">OKR</button>
                  <button type="button" class="sim-phys-btn" data-robot-btn="DWNR">DWNR</button>
                </div>
              </div>

              {{-- Tombol Geleng saat Check Sensor / Kalibrasi --}}
              <div id="robotGelengBar" class="d-none mt-2 d-flex align-items-center justify-content-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-info" data-geleng-dir="1">
                  <i class="bi bi-arrow-counterclockwise"></i> Geleng kiri
                </button>
                <span class="small text-secondary">tahan</span>
                <button type="button" class="btn btn-sm btn-outline-info" data-geleng-dir="-1">
                  Geleng kanan <i class="bi bi-arrow-clockwise"></i>
                </button>
              </div>

              {{-- Garis Pembatas & Bar Bawah: Start + Speed (Radio Pop-up) + Free Move (Mobile) --}}
              <hr id="startDockDivider" class="border-secondary opacity-50 my-2">
              <div id="startDockRow" class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                {{-- Mobile: [Start ▴] [Speed ▴] [Free Move] --}}
                <div class="d-flex d-lg-none align-items-center gap-2 w-100">
                  <button id="btnOpenStartModal" type="button" class="btn btn-sm btn-dark border-secondary d-none d-inline-flex align-items-center gap-1 fw-semibold">
                    <span id="mobileStartDot" class="sim-start-dot"></span>
                    <span id="mobileStartLabel">Start</span>
                    <i class="bi bi-chevron-up text-secondary" style="font-size: 0.65rem;"></i>
                  </button>

                  <button id="btnOpenSpeedModal" type="button" class="btn btn-sm btn-dark border-secondary d-inline-flex align-items-center gap-1 fw-semibold">
                    <i class="bi bi-speedometer2 text-info"></i>
                    <span id="mobileSpeedLabel" class="font-mono">1×</span>
                    <i class="bi bi-chevron-up text-secondary" style="font-size: 0.65rem;"></i>
                  </button>

                  <button id="btnMobileFreeMove" type="button" class="btn btn-sm btn-outline-info ms-auto d-inline-flex align-items-center gap-1 fw-semibold">
                    <i class="bi bi-arrows-move"></i>
                    <span>Free Move</span>
                  </button>
                </div>

                {{-- Desktop: tombol warna start langsung (dinamis 2, 3, 4+ warna) --}}
                <div id="startDesktopWrap" class="d-none d-lg-flex flex-wrap align-items-center gap-1">
                  <span class="small text-secondary text-uppercase fw-semibold me-1" style="font-size: 0.7rem;">Start</span>
                  <div id="startSlotDesktop" class="d-flex flex-wrap align-items-center gap-1"></div>
                </div>
              </div>

              {{-- Panduan Singkat Tombol (hanya tampil di desktop) --}}
              <div class="d-none d-lg-block mt-2 pt-2 border-top border-secondary-subtle small text-secondary" style="font-size: 0.74rem;">
                <div><strong class="text-light">Keyboard:</strong> ↑ UPL · ↓ DWNL · Enter OKL · +/→ UPR · −/← DWNR · Backspace/Esc OKR</div>
                <div class="mt-1"><strong class="text-light">Start:</strong> Di layar utama tahan <b>OKR</b> lalu lepas, atau klik tombol <b>Jalankan</b>.</div>
              </div>
            </div>

            {{-- Mode Mobile Free Move: menggantikan LCD & tombol robot di sticky bottom dock --}}
            <div id="mobileFreeMovePanel" class="d-none">
              <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <div class="d-flex align-items-center gap-1">
                  <span class="small fw-bold text-info"><i class="bi bi-arrows-move me-1"></i>Free Move</span>
                  <div id="mobileFmSpeedBtns" class="d-inline-flex align-items-center gap-1 ms-1"></div>
                </div>
                <button id="btnMobileExitFreeMove" type="button" class="btn btn-xs btn-success fw-semibold d-inline-flex align-items-center gap-1">
                  <i class="bi bi-check-lg"></i> Exit / Save
                </button>
              </div>

              {{-- Keypad 2 Tangan di atas agar mudah dijangkau jempol: Kiri (Putar), Kanan (Maju/Mundur) --}}
              <div class="d-flex align-items-center justify-content-between gap-3 px-1">
                {{-- Tangan Kiri: Putar Kiri & Putar Kanan --}}
                <div class="d-flex flex-column align-items-center gap-1">
                  <span class="text-secondary" style="font-size: 0.65rem;">PUTAR</span>
                  <div class="d-flex align-items-center gap-2">
                    <button type="button" class="sim-fm-pad-btn" data-dpad="left" aria-label="Putar kiri">
                      <i class="bi bi-arrow-counterclockwise fs-5"></i>
                    </button>
                    <button type="button" class="sim-fm-pad-btn" data-dpad="right" aria-label="Putar kanan">
                      <i class="bi bi-arrow-clockwise fs-5"></i>
                    </button>
                  </div>
                </div>

                {{-- Tangan Kanan: Maju (Up) & Mundur (Down) --}}
                <div class="d-flex flex-column align-items-center gap-1">
                  <span class="text-secondary" style="font-size: 0.65rem;">GERAK</span>
                  <div class="d-flex flex-column gap-2">
                    <button type="button" class="sim-fm-pad-btn sim-fm-pad-wide" data-dpad="fwd" aria-label="Maju">
                      <i class="bi bi-caret-up-fill fs-5"></i>
                    </button>
                    <button type="button" class="sim-fm-pad-btn sim-fm-pad-wide" data-dpad="back" aria-label="Mundur">
                      <i class="bi bi-caret-down-fill fs-5"></i>
                    </button>
                  </div>
                </div>
              </div>

              <hr class="border-secondary opacity-50 my-2">

              {{-- Simpan & Hapus Checkpoint CP1-CP9 di bawah --}}
              <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                <span class="text-secondary" style="font-size: 0.7rem;">Simpan:</span>
                <div id="mobileFmSaveCp" class="d-flex flex-wrap gap-1"></div>
              </div>
              <div id="mobileFmDelCp" class="d-flex flex-wrap align-items-center gap-1"></div>
            </div>
          </div>

          {{-- Panel Editor Tabel Plan & Checkpoint --}}
          <div id="planEditorPanel" class="d-none">
            <div id="planEditorContainer"></div>
          </div>

          {{-- Leaderboard Lintasan (Desktop: tampil leluasa di bawah card interface robot) --}}
          <div id="leaderboardCard" class="d-none d-lg-flex flex-column rounded border border-secondary-subtle bg-dark bg-opacity-50 p-2">
            <div class="d-flex align-items-center justify-content-between gap-2 pb-2 mb-1 border-bottom border-secondary-subtle">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-trophy-fill text-warning"></i>
                <span class="fw-semibold small text-light">Leaderboard Top 5</span>
              </div>
              <div class="d-flex align-items-center gap-2">
                <span id="lbDesktopTotal" class="badge text-bg-dark border border-secondary-subtle text-secondary font-mono" style="font-size: 0.68rem;">0 peserta</span>
                <button id="btnRefreshLeaderboard" type="button" class="btn btn-xs btn-outline-secondary" title="Muat ulang leaderboard">
                  <i class="bi bi-arrow-clockwise"></i>
                </button>
              </div>
            </div>
            <div id="lbDesktopBody" class="sim-lb-list"></div>
          </div>
        </div>
      </aside>
    </div>
  </div>

  {{-- Modal Edit Index / Checkpoint --}}
  <div class="modal fade" id="planEditorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-secondary">
        <div class="modal-header border-secondary py-2">
          <h6 id="peModalTitle" class="modal-title font-mono">Edit Index</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2">
            <div id="peRunAfterWrap" class="col-md-4 d-none">
              <label class="form-label form-label-xs text-secondary">Run After Index (0–150)</label>
              <input id="peFieldRunAfter" type="number" min="0" max="150" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>

            <div id="peSensorWrap" class="col-12">
              <div class="row g-2">
                <div class="col-md-6">
                  <label class="form-label form-label-xs text-secondary">Tipe Sensor</label>
                  <select id="peFieldSensorType" class="form-select form-select-sm bg-black text-light border-secondary"></select>
                </div>
                <div class="col-md-6">
                  <label class="form-label form-label-xs text-secondary">Nilai Sensor (Mode / Value)</label>
                  <input id="peFieldSensorValue" type="number" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Action (ACT)</label>
              <select id="peFieldACT" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>
            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Motor Kiri (L)</label>
              <input id="peFieldL" type="number" min="-255" max="255" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>
            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Motor Kanan (R)</label>
              <input id="peFieldR" type="number" min="-255" max="255" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>

            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Delay (D)</label>
              <input id="peFieldD" type="number" min="0" max="65000" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>
            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Mode Delay</label>
              <select id="peFieldModeDelay" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>
            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Brake (B)</label>
              <input id="peFieldB" type="number" min="0" max="255" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>

            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Speed A (SA)</label>
              <input id="peFieldSA" type="number" min="0" max="255" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>
            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Timer A (TA)</label>
              <input id="peFieldTA" type="number" min="0" max="99999" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>
            <div class="col-md-4">
              <label class="form-label form-label-xs text-secondary">Mode TA</label>
              <select id="peFieldModeTA" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>

            <div class="col-md-3">
              <label class="form-label form-label-xs text-secondary">Speed B (SB)</label>
              <input id="peFieldSB" type="number" min="0" max="255" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>
            <div class="col-md-3">
              <label class="form-label form-label-xs text-secondary">Timer B (TB)</label>
              <input id="peFieldTB" type="number" min="0" max="99999" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>
            <div class="col-md-3">
              <label class="form-label form-label-xs text-secondary">Mode TB</label>
              <select id="peFieldModeTB" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>
            <div class="col-md-3">
              <label class="form-label form-label-xs text-secondary">SB Mode</label>
              <select id="peFieldSBMode" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>

            <div class="col-md-3">
              <label class="form-label form-label-xs text-secondary">Warna Garis</label>
              <select id="peFieldLineColor" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>
            <div class="col-md-3">
              <label class="form-label form-label-xs text-secondary">Run Mode</label>
              <select id="peFieldRunMode" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>
            <div class="col-md-2">
              <label class="form-label form-label-xs text-secondary">PID/LQR #</label>
              <input id="peFieldPIDNum" type="number" min="0" max="4" class="form-control form-control-sm bg-black text-light border-secondary font-mono">
            </div>
            <div class="col-md-2">
              <label class="form-label form-label-xs text-secondary">Fan</label>
              <select id="peFieldFan" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>
            <div class="col-md-2">
              <label class="form-label form-label-xs text-secondary">Gripper</label>
              <select id="peFieldGripper" class="form-select form-select-sm bg-black text-light border-secondary"></select>
            </div>
          </div>
        </div>
        <div class="modal-footer border-secondary py-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button id="peModalSaveBtn" type="button" class="btn btn-sm btn-primary fw-semibold">Simpan Perubahan</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Modal Pop-up Radio Button Pilih Start (Dinamis 2, 3, 4+ warna sesuai track) --}}
  <div class="modal fade" id="startPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-secondary">
        <div class="modal-header border-secondary py-2">
          <h6 class="modal-title fw-semibold">
            <i class="bi bi-flag-fill me-1 text-danger"></i>Pilih Posisi Start
          </h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body p-3">
          <div id="startModalOptions" class="d-flex flex-column gap-2"></div>
        </div>
      </div>
    </div>
  </div>

  {{-- Modal Pop-up Radio Button Pilih Speed Simulasi (Mobile) --}}
  <div class="modal fade" id="speedPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-secondary">
        <div class="modal-header border-secondary py-2">
          <h6 class="modal-title fw-semibold">
            <i class="bi bi-speedometer2 me-1 text-info"></i>Kecepatan Simulasi
          </h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body p-3">
          <div id="speedModalOptions" class="d-flex flex-column gap-2"></div>
        </div>
      </div>
    </div>
  </div>

  {{-- Modal Pop-up Peringatan Shortcut (Anti-Potong Jalur) --}}
  <div class="modal fade" id="shortcutWarningModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-danger shadow-lg">
        <div class="modal-header border-danger bg-danger bg-opacity-25 py-2">
          <h6 class="modal-title fw-bold text-danger-emphasis d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill text-danger fs-5"></i>
            PERINGATAN SHORTCUT!
          </h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body py-3">
          <div class="d-flex align-items-start gap-3">
            <div class="rounded-circle bg-danger bg-opacity-25 border border-danger d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;">
              <i class="bi bi-sign-stop-fill text-danger fs-4"></i>
            </div>
            <div>
              <div class="fw-semibold text-light mb-1">Robot memotong jalur lintasan (Shortcut)!</div>
              <p id="shortcutWarningMessage" class="small text-secondary mb-2">
                Robot melewati jalur tidak sesuai urutan lintasan dari Start menuju Finish. Silakan tekan Reset / Retry dan jalankan ulang.
              </p>
              <div class="small text-warning d-flex align-items-center gap-1">
                <i class="bi bi-geo-alt-fill"></i>
                <span>Titik jalur yang terlewat ditandai pada lintasan — klik <strong>Lihat Jalur</strong> untuk melihat posisinya.</span>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer border-secondary py-2">
          <button type="button" class="btn btn-sm btn-outline-warning" data-bs-dismiss="modal">
            <i class="bi bi-eye me-1"></i>Lihat Jalur
          </button>
          <button id="btnShortcutRetry" type="button" class="btn btn-sm btn-danger fw-semibold" data-bs-dismiss="modal">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset ke Start
          </button>
        </div>
      </div>
    </div>
  </div>

  {{-- Modal Leaderboard (Mobile) --}}
  <div class="modal fade" id="leaderboardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content bg-dark text-light border-secondary shadow-lg">
        <div class="modal-header border-secondary py-2">
          <h6 id="lbMobileTitle" class="modal-title fw-semibold small d-flex align-items-center gap-1">
            <i class="bi bi-trophy-fill text-warning me-1"></i>Leaderboard · {{ $trackName }}
          </h6>
          <div class="d-flex align-items-center gap-2 ms-auto">
            <span id="lbMobileTotal" class="badge text-bg-dark border border-secondary text-secondary font-mono" style="font-size: 0.68rem;">0 peserta</span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
        </div>
        <div class="modal-body p-2">
          <div id="lbMobileBody" class="sim-lb-list"></div>
        </div>
      </div>
    </div>
  </div>

  {{-- Modal Konfirmasi Reset Plan Aktif --}}
  <div class="modal fade" id="resetPlanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-secondary">
        <div class="modal-header border-secondary py-2">
          <h6 id="resetPlanModalTitle" class="modal-title">Reset Plan 1?</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div id="resetPlanModalBody" class="modal-body small text-secondary">
          Semua index, pengaturan, dan checkpoint pada Plan ini akan dikembalikan ke setelan kosong awal. Plan lainnya tidak berubah.
        </div>
        <div class="modal-footer border-secondary py-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button id="btnConfirmResetPlan" type="button" class="btn btn-sm btn-info text-dark fw-semibold">Ya, Reset Plan</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Modal Konfirmasi Reset Factory Setting --}}
  <div class="modal fade" id="resetDefaultModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content bg-dark text-light border-secondary">
        <div class="modal-header border-secondary py-2">
          <h6 class="modal-title">Reset Factory Setting?</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body small text-secondary">
          Semua Plan (P1–P9) dan setting robot akan dikembalikan ke setelan pabrik (factory default).
        </div>
        <div class="modal-footer border-secondary py-2">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button id="btnConfirmResetDefault" type="button" class="btn btn-sm btn-danger fw-semibold">Ya, Reset Factory</button>
        </div>
      </div>
    </div>
  </div>

  <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  @include('partials.guest-warning-modal')
  <script src="{{ asset('vendor/datatables/dataTables.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dataTables.bootstrap5.min.js') }}"></script>
  <script src="{{ asset('vendor/datatables/dt-id.js') }}"></script>
  <script src="{{ asset('vendor/xlsx/xlsx.full.min.js') }}"></script>
  @if (! empty($battleConfig))
    <script type="module">
      import { bootBattlePeserta } from "{{ asset('simulator/js/battle-peserta.js') }}";
      bootBattlePeserta({
        tracksApiUrl: "{{ route('api.tracks') }}",
        stateApiUrl: "{{ route('api.simulator.state.get') }}",
        csrfToken: "{{ csrf_token() }}",
        isAuthenticated: @json(auth()->check()),
        userName: @json(auth()->user()?->name),
        lockedTrackSlug: @json($trackSlug),
        battle: @json($battleConfig),
      });
    </script>
  @else
    <script type="module">
      import { bootSimulator } from "{{ asset('simulator/js/app.js') }}";
      bootSimulator({
        tracksApiUrl: "{{ route('api.tracks') }}",
        stateApiUrl: "{{ route('api.simulator.state.get') }}",
        csrfToken: "{{ csrf_token() }}",
        isAuthenticated: @json(auth()->check()),
        userName: @json(auth()->user()?->name),
        lockedTrackSlug: @json($trackSlug),
      });
    </script>
  @endif
</body>
</html>
