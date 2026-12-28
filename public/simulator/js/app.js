/**
 * Ichibot Simulator — Main Bootstrap 5 Application Controller
 * Pure Vanilla ES Module (Zero React, Zero Next.js).
 */
import {
  TRACKS,
  fetchActiveTracks,
  loadTrackRaster,
  trackWithStart,
} from "./engine/tracks.js";
import { MAX_NUM_CP, emptyPlan } from "./engine/firmware.js";
import { RobotUi } from "./engine/robot-ui.js";
import {
  SimulationRunner,
  Buzzer,
  STORAGE_KEY,
  DEFAULT_TRACK_PLAN_MAP,
  createDefaultState,
  parseSavedState,
  getPlanCpPoses,
  setPlanCpPose,
  clearPlanCpPoses,
} from "./engine/physics.js";
import { renderArena } from "./engine/renderer.js";
import { LcdPanelController } from "./ui/lcd-panel.js";
import { PlanEditorController, populatePlanEditorModalOptions } from "./ui/plan-editor.js";
import { downloadExcelBackup, importExcelBackup } from "./ui/excel-backup.js";
import { TrackLeaderboardController } from "./ui/leaderboard.js";

const FREE_MOVE_SPEEDS = [0.5, 1, 2, 4];
const SIM_SPEEDS = [0.25, 0.5, 1, 2, 4];
const ZOOM_MIN = 1;
const ZOOM_MAX = 12;
const UI_PREFS_KEY = "ichibot-simulator-ui-prefs";

function loadUiPrefs() {
  try {
    return JSON.parse(localStorage.getItem(UI_PREFS_KEY) || "{}") || {};
  } catch {
    return {};
  }
}

function saveUiPrefs(prefs) {
  try {
    localStorage.setItem(UI_PREFS_KEY, JSON.stringify(prefs));
  } catch {}
}

function clampZoom(z) {
  return Math.max(ZOOM_MIN, Math.min(ZOOM_MAX, z));
}

function getSelectedCpPose(state) {
  const cp = state.plans[state.activePlan]?.settings.selectedCp ?? 0;
  if (cp <= 0) return null;
  return getPlanCpPoses(state, state.trackId, state.activePlan)?.[cp] ?? null;
}

export async function bootSimulator(config = {}) {
  const $ = (id) => document.getElementById(id);

  // 1. Load dynamic tracks from Laravel API (fallback to built-in 10 tracks)
  const tracks = await fetchActiveTracks(config.tracksApiUrl || "/api/tracks");

  const battleCfg = config.battle || null;
  const isBattleMode = Boolean(battleCfg);
  if (isBattleMode) {
    config.lockedStartId = battleCfg.slotId;
  }

  // 2. Load saved state from MySQL (if logged in) with fallback to localStorage
  let rawInitial = localStorage.getItem(STORAGE_KEY);
  const stateApiUrl = config.stateApiUrl || "/api/simulator/state";
  const isAuthenticated = Boolean(config.isAuthenticated);

  if (isAuthenticated) {
    try {
      const res = await fetch(stateApiUrl, { cache: "no-store" });
      if (res.ok) {
        const json = await res.json();
        if (json.authenticated && json.state) {
          rawInitial = json.state;
        }
      }
    } catch {}
  }

  let state = parseSavedState(rawInitial, tracks);
  if (!state.trackStarts || typeof state.trackStarts !== "object") {
    state.trackStarts = {};
  }
  if (config.lockedTrackSlug && tracks.some((t) => t.id === config.lockedTrackSlug)) {
    state.trackId = config.lockedTrackSlug;
    if (state.trackStarts[state.trackId]) {
      state.startId = state.trackStarts[state.trackId];
    }
  }
  if (config.lockedStartId) {
    state.startId = config.lockedStartId;
  }

  const uiPrefs = loadUiPrefs();
  let runner = null;
  let trackLoaded = true;
  let paused = false;
  let simSpeed = isBattleMode ? 1 : (SIM_SPEEDS.includes(Number(uiPrefs.simSpeed)) ? Number(uiPrefs.simSpeed) : 1);
  let zoom = clampZoom(Number(uiPrefs.zoom) || 1);
  let freeMove = false;
  let freeMoveSpeed = 1;
  let freeMoveInput = { fwd: 0, turn: 0, slow: false };
  let activeView = "robot"; // robot | table
  let lastSnapshot = null;
  let saveTimer = null;
  let serverSyncTimer = null;

  // Battle Mode state (Peserta real-time sync ke Panitia + 30Hz keyframe batch + synced 3-2-1-GO)
  let battleRoomStatus = battleCfg?.status || "waiting"; // waiting | active | finished
  let battleStatus = "ready"; // ready | running | error | finished
  let battleRetryCount = 0;
  let battleResetSeq = 0;
  let battleMatchResetSeq = -1;
  let battleRaceStartSeq = battleRoomStatus === "active" ? 1 : 0;
  let battleGoAtPerfMs = null;
  let battlePendingAutoLaunch = false;
  let battleFinishMs = null;
  let battleErrorReason = null;
  let battleHasStartedOnce = false;
  let battleLastSendTs = 0;
  let battleLastFrameCaptureTs = 0;
  let battleFrameSeq = 0;
  let battlePendingFrames = [];
  let battleSending = false;

  const updateBattleHeaderUi = () => {
    if (!isBattleMode) return;
    const badge = $("battlePesertaStatusBadge");
    const retryEl = $("battlePesertaRetry");
    if (retryEl) retryEl.textContent = String(battleRetryCount);
    if (!badge) return;
    if (battleRoomStatus === "waiting") {
      badge.className = "badge text-bg-warning text-dark";
      badge.textContent = "MENUNGGU START PANITIA";
    } else if (battlePendingAutoLaunch) {
      badge.className = "badge text-bg-warning text-dark";
      badge.textContent = "BERSIAP START…";
    } else if (battleStatus === "running") {
      badge.className = "badge text-bg-info text-dark";
      badge.textContent = "BERJALAN";
    } else if (battleStatus === "error") {
      badge.className = "badge text-bg-danger";
      badge.textContent = "ERROR · WAJIB RETRY";
    } else if (battleStatus === "finished") {
      badge.className = "badge text-bg-success";
      badge.textContent = `FINISH ${((battleFinishMs || 0) / 1000).toFixed(2)}s`;
    } else {
      badge.className = "badge text-bg-secondary";
      badge.textContent = "SIAP DI START";
    }
  };

  const updatePesertaCountdown = (nowPerf) => {
    if (!isBattleMode || battleGoAtPerfMs === null) return;
    const overlay = $("pesertaCountdownOverlay");
    const numEl = $("pesertaCountdownNum");
    const remain = battleGoAtPerfMs - nowPerf;

    if (remain > 0) {
      overlay?.classList.remove("d-none");
      if (numEl) {
        numEl.textContent = String(Math.ceil(remain / 1000));
        numEl.className = "fw-bold font-mono text-warning";
      }
    } else {
      if (battlePendingAutoLaunch) {
        battlePendingAutoLaunch = false;
        battleRoomStatus = "active";
        startRun({ fromPanitia: true });
      }
      if (remain > -750) {
        overlay?.classList.remove("d-none");
        if (numEl) {
          numEl.textContent = "GO!";
          numEl.className = "fw-bold font-mono text-success";
        }
      } else {
        overlay?.classList.add("d-none");
        battleGoAtPerfMs = null;
      }
    }
  };

  const captureBattleKeyframe = (snap) => {
    if (!isBattleMode || !snap) return;
    battleFrameSeq += 1;
    battlePendingFrames.push({
      q: battleFrameSeq,
      t: Math.round(snap.runMs),
      x: Math.round(snap.x * 10) / 10,
      y: Math.round(snap.y * 10) / 10,
      h: Math.round(snap.heading * 1000) / 1000,
      b: snap.sensorBits,
      l: snap.led || "",
    });
    if (battlePendingFrames.length > 30) {
      battlePendingFrames.splice(0, battlePendingFrames.length - 30);
    }
  };

  const sendBattleTelemetry = async (event = "tick", force = false) => {
    if (!isBattleMode || !runner) return;
    if (battleSending && !force) return;
    battleSending = true;
    const framesToSend = battlePendingFrames.splice(0, battlePendingFrames.length);
    try {
      const snap = runner.snapshot();
      const res = await fetch(battleCfg.telemetryUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-CSRF-TOKEN": config.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || "",
        },
        body: JSON.stringify({
          event,
          status: battleStatus,
          x: Math.round(snap.x * 10) / 10,
          y: Math.round(snap.y * 10) / 10,
          heading: Math.round(snap.heading * 1000) / 1000,
          sensorBits: snap.sensorBits,
          led: snap.led,
          runMs: Math.round(snap.runMs),
          finishMs: battleFinishMs,
          errorReason: battleErrorReason,
          retryCount: battleRetryCount,
          resetSeq: battleResetSeq,
          frames: framesToSend,
        }),
      });
      if (res.ok) {
        const json = await res.json();
        const serverMatchSeq = Number(json.match_reset_seq ?? 0);
        const serverRaceSeq = Number(json.race_start_seq ?? 0);
        battleRoomStatus = json.battle_status || battleRoomStatus;

        if (battleMatchResetSeq !== -1 && serverMatchSeq !== battleMatchResetSeq) {
          // Panitia menekan Reset Match -> kembali ke Start & tunggu tombol Mulai Race lagi
          battleMatchResetSeq = serverMatchSeq;
          battleRaceStartSeq = serverRaceSeq;
          battleGoAtPerfMs = null;
          battlePendingAutoLaunch = false;
          $("pesertaCountdownOverlay")?.classList.add("d-none");
          battleRetryCount = 0;
          battleResetSeq += 1;
          battlePendingFrames = [];
          battleStatus = "ready";
          battleFinishMs = null;
          battleErrorReason = null;
          battleHasStartedOnce = false;
          rebuildRunner();
          updateBattleHeaderUi();
          showToast("Match di-reset Panitia. Menunggu aba-aba Start Race.");
        } else {
          battleMatchResetSeq = serverMatchSeq;
          // Panitia menekan "Start Race (Bareng)"!
          if (serverRaceSeq > battleRaceStartSeq) {
            battleRaceStartSeq = serverRaceSeq;
            const remainMs = json.race_go_at_ms && json.server_time_ms
              ? (json.race_go_at_ms - json.server_time_ms)
              : 0;
            if (remainMs > 80) {
              battleGoAtPerfMs = performance.now() + remainMs;
              battlePendingAutoLaunch = true;
              updateBattleHeaderUi();
            } else {
              battleGoAtPerfMs = performance.now();
              battlePendingAutoLaunch = true;
              updatePesertaCountdown(performance.now());
            }
          } else {
            updateBattleHeaderUi();
          }
        }
      }
    } catch {
      // Kembalikan frames jika request gagal agar tidak putus
      if (framesToSend.length) {
        battlePendingFrames = framesToSend.concat(battlePendingFrames).slice(-30);
      }
    } finally {
      battleSending = false;
    }
  };

  const persistUiPrefs = () => {
    saveUiPrefs({ zoom, simSpeed });
  };

  const buzzer = new Buzzer();

  const showToast = (msg) => {
    const el = $("simStatusMsg");
    if (el) el.textContent = msg;
  };

  const leaderboard = new TrackLeaderboardController({
    csrfToken: config.csrfToken || "",
    isAuthenticated,
    onToast: showToast,
  });

  const syncResetPlanLabel = () => {
    const planNo = (state.activePlan ?? 0) + 1;
    document.querySelectorAll(".js-reset-plan-label").forEach((el) => {
      el.textContent = `Reset Plan ${planNo}`;
    });
  };

  const showShortcutWarning = (reason) => {
    const modalEl = $("shortcutWarningModal");
    const msgEl = $("shortcutWarningMessage");
    if (msgEl) {
      msgEl.textContent = reason || "Robot memotong jalur lintasan tidak sesuai urutan. Silakan Reset dan ulangi dari Start.";
    }
    if (modalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  };

  $("btnShortcutRetry")?.addEventListener("click", () => {
    if (runner) {
      runner.reset();
      syncControls();
      syncStopOverlay();
      showToast("Robot dikembalikan ke Start.");
    }
  });

  const persistState = () => {
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
      } catch {}
    }, 150);

    if (isAuthenticated) {
      clearTimeout(serverSyncTimer);
      serverSyncTimer = setTimeout(async () => {
        try {
          const res = await fetch(stateApiUrl, {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "Accept": "application/json",
              "X-CSRF-TOKEN": config.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || "",
            },
            body: JSON.stringify({ state }),
          });
          if (res.ok) {
            showToast(`Tersimpan di akun (${config.userName || "User"}).`);
          }
        } catch {}
      }, 650);
    }
  };

  if (isAuthenticated) {
    showToast(`Login sebagai ${config.userName || "User"} · Auto-sync DB aktif.`);
  }

  const getTrack = () => tracks.find((t) => t.id === state.trackId) || tracks[0] || TRACKS[0];

  // Build RobotUi state machine (shared with LCD + 6 buttons)
  const robotUi = new RobotUi({
    plans: () => state.plans,
    setPlans: (plans) => {
      const prevCp = state.plans[state.activePlan]?.settings.selectedCp ?? 0;
      const nextCp = plans[state.activePlan]?.settings.selectedCp ?? 0;
      state.plans = plans;
      if (runner) runner.plans = plans;
      persistState();
      if (prevCp !== nextCp && !runner?.running && !freeMove) {
        rebuildRunner();
      } else {
        syncTopBar();
      }
      if (activeView === "table") planEditor.render();
    },
    activePlan: () => state.activePlan,
    setActivePlan: (idx) => {
      state.activePlan = idx;
      persistState();
      renderFreeMoveCpButtons();
      rebuildRunner();
      syncTopBar();
      if (activeView === "table") planEditor.render();
    },
    onResetPlan: (planIdx) => {
      state.cpPoses = clearPlanCpPoses(state, planIdx);
      persistState();
      renderFreeMoveCpButtons();
      if (planIdx === state.activePlan && !runner?.running && !freeMove) {
        rebuildRunner();
      }
    },
    controlName: () => (state.settings.runControl === 1 ? "PID" : "LQR"),
    sensorBits: () => runner?.fw?.sensorBits ?? 0,
    battery: () => runner?.phys.batteryV ?? 12,
    run: () => startRun(),
    stop: () => runner?.stop(),
    running: () => !!runner?.running,
    finished: () => runner?.finished ?? null,
    clearFinished: () => runner?.clearFinished(),
    settings: () => state.settings,
    setSettings: (s) => {
      state.settings = s;
      runner?.applySettings(s);
      persistState();
    },
    adc: () => runner?.fw?.readAdc() ?? Array.from({ length: 14 }, () => 0),
    startMotorTest: (l, r, ms) => {
      if (runner?.fw && !runner.running) runner.startTask(runner.fw.motorTest(l, r, ms));
    },
    startCalibration: () => {
      if (runner?.fw && !runner.running) runner.startTask(runner.fw.calibrateRotate());
    },
    task: () =>
      runner?.fw?.task ?? {
        step: 0,
        label: "",
        remainMs: 0,
        phaseMs: 1,
        done: false,
        finished: true,
      },
    calSamples: () => ({
      min: runner?.fw?.calMinSample ?? [],
      max: runner?.fw?.calMaxSample ?? [],
    }),
    cancelTask: () => {
      if (runner?.fw) runner.fw.exitRequested = true;
    },
    encoder: () => runner?.fw?.encoderView() ?? { l: 0, r: 0, dist: 0, angle: 0 },
    resetEncoder: () => runner?.fw?.resetEncoderView(),
    buzzer: () => !!runner?.running && !paused && !!runner?.fw?.buzzer,
    buzzerCount: () => runner?.fw?.buzzerCount ?? 0,
  });

  // Populate Plan Editor Modal select options
  const peModalEl = $("planEditorModal");
  populatePlanEditorModalOptions(peModalEl);

  const planEditor = new PlanEditorController({
    container: $("planEditorContainer"),
    modalEl: peModalEl,
    getState: () => state,
    isRunning: () => !!runner?.running,
    onUpdatePlan: (mutator) => {
      const plans = state.plans.slice();
      const target = {
        ...plans[state.activePlan],
        settings: { ...plans[state.activePlan].settings },
        indexes: plans[state.activePlan].indexes.slice(),
        cpActions: plans[state.activePlan].cpActions.slice(),
      };
      mutator(target);
      plans[state.activePlan] = target;
      state.plans = plans;
      if (runner) runner.plans = plans;
      persistState();
      syncTopBar();
      planEditor.render();
    },
  });

  // Initialize LCD Panel Controller
  new LcdPanelController({
    canvas: $("robotLcdCanvas"),
    buttonsRoot: $("robotLcdPanel"),
    gelengBar: $("robotGelengBar"),
    robotUi,
    onTurn: (rad) => runner?.turnByHand(rad),
    isBlocked: () =>
      freeMove ||
      Boolean(document.querySelector(".modal.show")) ||
      activeView !== "robot",
  });

  function rebuildRunner() {
    const baseTrack = getTrack();
    const withStart = trackWithStart(baseTrack, state.startId);
    // Saat Battle Mode, robot selalu start dari garis Start (bukan Checkpoint) agar adil
    const cpPose = isBattleMode ? null : getSelectedCpPose(state);
    const finalTrack = cpPose ? { ...withStart, start: cpPose } : withStart;

    runner = new SimulationRunner(finalTrack, [...state.plans], state.settings, state.physics, state.activePlan, {
      fromCheckpoint: !!cpPose,
      originStart: withStart.start,
    });
    paused = false;
    lastSnapshot = runner.snapshot();
    syncControls();
    syncStopOverlay();
    syncLapTimes();
    syncTelemetry(lastSnapshot);
  }

  async function ensureTrackLoaded() {
    const track = getTrack();
    if (!track.raster || track.raster.data) {
      trackLoaded = true;
      syncControls();
      return;
    }
    trackLoaded = false;
    syncControls();
    try {
      await loadTrackRaster(track);
    } catch (err) {
      showToast("Gagal memuat peta lintasan SDF: " + err.message);
    }
    trackLoaded = true;
    rebuildRunner();
  }

  function startRun({ fromPanitia = false } = {}) {
    if (!runner || runner.running || !trackLoaded) return;
    if (isBattleMode && !fromPanitia && (battleRoomStatus === "waiting" || battlePendingAutoLaunch)) {
      showToast("Menunggu Panitia menekan tombol Start Race!");
      return;
    }
    const isRetry = !fromPanitia && (runner.finished || runner.leftStart || (isBattleMode && battleHasStartedOnce));
    if (isRetry || fromPanitia) {
      rebuildRunner();
    }
    setFreeMove(false);
    paused = false;
    runner.start();
    if (isBattleMode) {
      battlePendingFrames = [];
      if (isRetry) {
        battleRetryCount += 1;
        battleResetSeq += 1;
      }
      battleHasStartedOnce = true;
      battleStatus = "running";
      battleFinishMs = null;
      battleErrorReason = null;
      captureBattleKeyframe(runner.snapshot());
      battleLastFrameCaptureTs = performance.now();
      battleLastSendTs = performance.now();
      updateBattleHeaderUi();
      sendBattleTelemetry(isRetry ? "retry" : "start", true);
    }
    syncControls();
    syncStopOverlay();
  }

  function setFreeMove(enabled, { restorePose = false } = {}) {
    const next = !!enabled && !runner?.running;
    const wasFreeMove = freeMove;
    freeMove = next;
    freeMoveInput = { fwd: 0, turn: 0, slow: false };

    $("btnFreeMove")?.classList.toggle("btn-info", freeMove);
    $("btnFreeMove")?.classList.toggle("btn-outline-light", !freeMove);
    $("btnMobileFreeMove")?.classList.toggle("btn-info", freeMove);
    $("btnMobileFreeMove")?.classList.toggle("btn-outline-info", !freeMove);

    // Desktop bar (hanya tampil di desktop saat freeMove aktif)
    const fmBar = $("freeMoveBar");
    if (fmBar) {
      fmBar.classList.toggle("d-none", !freeMove);
      fmBar.classList.toggle("d-lg-flex", freeMove);
    }

    // Mobile dock swap: ganti tampilan LCD & tombol robot dengan panel Free Move
    const normalView = $("robotLcdNormalView");
    const mobileFmPanel = $("mobileFreeMovePanel");
    if (normalView) {
      normalView.classList.toggle("d-none", freeMove);
      normalView.classList.toggle("d-lg-block", freeMove);
    }
    if (mobileFmPanel) {
      mobileFmPanel.classList.toggle("d-none", !freeMove);
      mobileFmPanel.classList.toggle("d-lg-none", freeMove);
    }

    // Touch D-Pad overlay di canvas tidak dipakai lagi karena keypad sudah di sticky bottom dock
    $("touchDpad")?.classList.add("d-none");

    renderFreeMoveCpButtons();
    renderFreeMoveSpeedButtons();

    // Saat Exit / Save dari Free Move: kembalikan robot ke Start (jika selectedCp=0) atau ke Checkpoint aktif
    if (wasFreeMove && !freeMove && restorePose) {
      rebuildRunner();
      const cp = state.plans[state.activePlan]?.settings.selectedCp ?? 0;
      const hasCpPose = cp > 0 && !!getSelectedCpPose(state);
      showToast(hasCpPose ? `Free Move disimpan. Robot kembali ke CP${cp}.` : "Free Move disimpan. Robot kembali ke posisi Start.");
    }
  }

  function renderFreeMoveSpeedButtons() {
    const html = FREE_MOVE_SPEEDS.map(
      (s) =>
        `<button type="button" class="btn btn-xs font-mono ${s === freeMoveSpeed ? "btn-info text-dark fw-bold" : "btn-outline-secondary"}" data-fm-speed="${s}">${s}×</button>`
    ).join("");
    const desk = $("freeMoveSpeedBtns");
    const mob = $("mobileFmSpeedBtns");
    if (desk) desk.innerHTML = html;
    if (mob) mob.innerHTML = html;
  }

  function renderFreeMoveCpButtons() {
    const cpPoses = getPlanCpPoses(state, state.trackId, state.activePlan);
    const saveHtml = Array.from({ length: MAX_NUM_CP - 1 }, (_, idx) => {
      const cp = idx + 1;
      const saved = !!cpPoses[cp];
      return `<button type="button" class="btn btn-xs font-mono ${saved ? "btn-info text-dark fw-semibold" : "btn-outline-secondary"}" data-save-cp="${cp}">CP${cp}</button>`;
    }).join("");

    const existing = [];
    for (let cp = 1; cp < MAX_NUM_CP; cp++) {
      if (cpPoses[cp]) {
        existing.push(`<button type="button" class="btn btn-xs font-mono btn-outline-danger" data-del-cp="${cp}">CP${cp}</button>`);
      }
    }
    const delHtml = existing.length ? `<span class="text-secondary me-1" style="font-size:0.7rem;">Hapus:</span>${existing.join("")}` : "";

    for (const id of ["freeMoveSaveCp", "mobileFmSaveCp"]) {
      const el = $(id);
      if (el) el.innerHTML = saveHtml;
    }
    for (const id of ["freeMoveDelCp", "mobileFmDelCp"]) {
      const el = $(id);
      if (el) {
        el.innerHTML = delHtml;
        el.classList.toggle("d-none", !existing.length);
      }
    }
  }

  function syncTopBar() {
    const track = getTrack();
    const isRunning = !!runner?.running;
    const lockedStart = Boolean(config.lockedStartId);

    const titleEl = $("activeTrackTitle");
    if (titleEl) titleEl.textContent = track.name;
    syncResetPlanLabel();

    // Pemilihan Start Dinamis (2, 3, 4+ warna sesuai konfigurasi track) di bawah LCD dock
    // Di mobile, baris dock selalu tampil untuk tombol Speed; tombol Start muncul bila track punya starts[]
    const dividerEl = $("startDockDivider");
    const dockRowEl = $("startDockRow");
    const desktopSection = $("startDesktopWrap");
    const desktopWrap = $("startSlotDesktop");
    const mobileBtn = $("btnOpenStartModal");
    const mobileDot = $("mobileStartDot");
    const mobileLabel = $("mobileStartLabel");
    const modalOptions = $("startModalOptions");

    const starts = Array.isArray(track.starts) ? track.starts : [];
    const hasStarts = starts.length > 0;

    // Di desktop, sembunyikan divider & row jika tidak ada multi-start; di mobile tetap tampil untuk Speed
    dividerEl?.classList.toggle("d-lg-none", !hasStarts);
    dockRowEl?.classList.toggle("d-lg-none", !hasStarts);
    desktopSection?.classList.toggle("d-lg-none", !hasStarts);
    mobileBtn?.classList.toggle("d-none", !hasStarts);

    if (hasStarts) {
      const activeObj = starts.find((s) => s.id === state.startId) ?? starts[0];
      const activeStartId = activeObj.id;
      if (state.startId !== activeStartId) {
        state.startId = activeStartId;
      }

      // Update tombol pemicu mobile
      if (mobileDot) mobileDot.style.background = activeObj.color || "#94a3b8";
      if (mobileLabel) mobileLabel.textContent = `Start: ${activeObj.label || activeObj.id}`;
      if (mobileBtn) mobileBtn.disabled = isRunning || lockedStart;

      // Update daftar tombol desktop
      if (desktopWrap) {
        desktopWrap.innerHTML = starts
          .map((s) => {
            const active = s.id === activeStartId;
            return `
              <button type="button"
                class="btn btn-xs d-inline-flex align-items-center gap-1 fw-semibold ${active ? "btn-light text-dark" : "btn-outline-secondary text-light"}"
                data-start-id="${s.id}" ${isRunning || lockedStart ? "disabled" : ""}>
                <span class="sim-start-dot" style="background:${s.color || "#94a3b8"}"></span>
                ${s.label || s.id}
              </button>
            `;
          })
          .join("");
      }

      // Update daftar Radio Button di Modal Pop-up (mobile)
      if (modalOptions) {
        modalOptions.innerHTML = starts
          .map((s) => {
            const active = s.id === activeStartId;
            const radioId = `startRadio_${s.id}`;
            return `
              <label for="${radioId}" class="sim-start-radio-option d-flex align-items-center gap-3 p-2 rounded border ${active ? "border-light bg-secondary bg-opacity-25" : "border-secondary-subtle bg-black bg-opacity-25"}" role="button">
                <input class="form-check-input m-0" type="radio" name="simStartRadio" id="${radioId}" value="${s.id}" ${active ? "checked" : ""} ${isRunning || lockedStart ? "disabled" : ""}>
                <span class="sim-start-dot sim-start-dot-lg" style="background:${s.color || "#94a3b8"}"></span>
                <span class="fw-semibold text-light">${s.label || s.id}</span>
              </label>
            `;
          })
          .join("");
      }
    }
  }

  function syncControls() {
    const running = !!runner?.running;
    $("btnRun")?.classList.toggle("d-none", running);
    $("btnPause")?.classList.toggle("d-none", !running);
    $("btnStop")?.classList.toggle("d-none", !running);

    if ($("btnRun")) {
      $("btnRun").disabled = !trackLoaded;
      $("btnRunLabel").textContent = trackLoaded ? "Jalankan" : "Memuat…";
    }
    if ($("btnPause")) {
      $("btnPause").textContent = paused ? "Lanjut" : "Jeda";
    }
    if ($("btnFreeMove")) {
      $("btnFreeMove").disabled = running || isBattleMode;
    }
    if ($("btnMobileFreeMove")) {
      $("btnMobileFreeMove").disabled = running || isBattleMode;
    }
    if ($("btnOpenSpeedModal")) {
      $("btnOpenSpeedModal").disabled = isBattleMode;
    }

    // Sim speed buttons (Desktop) + Mobile Speed Modal Radio List
    document.querySelectorAll("[data-sim-speed]").forEach((btn) => {
      const v = Number(btn.getAttribute("data-sim-speed"));
      btn.classList.toggle("btn-primary", v === simSpeed);
      btn.classList.toggle("btn-outline-secondary", v !== simSpeed);
      if (isBattleMode) btn.disabled = true;
    });
    const mobSpeedLabel = $("mobileSpeedLabel");
    if (mobSpeedLabel) mobSpeedLabel.textContent = `${simSpeed}×`;
    const speedModalOpts = $("speedModalOptions");
    if (speedModalOpts) {
      speedModalOpts.innerHTML = SIM_SPEEDS.map((spd) => {
        const active = spd === simSpeed;
        const rid = `speedRadio_${String(spd).replace(".", "_")}`;
        const desc = spd === 1 ? "Normal (1×)" : spd < 1 ? `Lambat (${spd}×)` : `Cepat (${spd}×)`;
        return `
          <label for="${rid}" class="sim-start-radio-option d-flex align-items-center gap-3 p-2 rounded border ${active ? "border-info bg-info bg-opacity-10" : "border-secondary-subtle bg-black bg-opacity-25"}" role="button">
            <input class="form-check-input m-0" type="radio" name="simSpeedRadio" id="${rid}" value="${spd}" ${active ? "checked" : ""}>
            <span class="font-mono fw-bold text-light">${spd}×</span>
            <span class="small text-secondary ms-auto">${desc}</span>
          </label>
        `;
      }).join("");
    }

    // Zoom controls
    const zSlider = $("zoomSlider");
    if (zSlider) zSlider.value = String(Math.log(zoom) / Math.log(ZOOM_MAX));
    const zLabel = $("zoomFitBtn");
    if (zLabel) zLabel.textContent = zoom > 1 ? `${zoom.toFixed(1)}×` : "Fit";

    syncTopBar();
  }

  let stopOverlayTimer = null;
  function hideStopOverlay() {
    clearTimeout(stopOverlayTimer);
    stopOverlayTimer = null;
    $("stopResultOverlay")?.classList.add("d-none");
  }
  $("btnCloseStopOverlay")?.addEventListener("click", hideStopOverlay);

  function syncStopOverlay() {
    const fin = runner?.finished;
    const box = $("stopResultOverlay");
    if (!box) return;
    clearTimeout(stopOverlayTimer);
    stopOverlayTimer = null;
    if (!fin || fin.shortcut) {
      box.classList.add("d-none");
      return;
    }
    box.classList.remove("d-none");
    $("stopTimeText").textContent = `${(fin.timeMs / 1000).toFixed(2)} s`;
    $("stopPlanText").textContent = `P${fin.plan} · I:${String(fin.index).padStart(3, "0")}`;
    const wpEl = $("stopWaypointText");
    if (wpEl) {
      const wpTotal = Number(fin.wpTotal ?? runner?.comp?.steps?.length) || 0;
      const wpReached = Number(fin.wpReached ?? runner?.comp?.reached) || 0;
      if (wpTotal > 0) {
        wpEl.classList.remove("d-none");
        wpEl.textContent = `Point terlewati ${wpReached}/${wpTotal}`;
        wpEl.className = `font-mono small mt-1 ${wpReached >= wpTotal ? "text-success fw-semibold" : "text-info"}`;
      } else {
        wpEl.classList.add("d-none");
      }
    }
    const reasonEl = $("stopReasonText");
    reasonEl.textContent = fin.reason;
    const isErr = fin.lostLine || fin.reason.startsWith("Keluar");
    if (isBattleMode && isErr) {
      reasonEl.textContent = `${fin.reason} — WAJIB RETRY!`;
    } else if (isBattleMode && battleStatus === "finished") {
      reasonEl.textContent = "FINISH TANPA ERROR!";
    }
    reasonEl.className = `small fw-semibold ${isErr ? "text-danger" : "text-success"}`;
    stopOverlayTimer = setTimeout(hideStopOverlay, 2500);
  }

  function syncLapTimes() {
    const track = getTrack();
    const card = $("lapTimesCard");
    const list = $("lapTimesList");
    if (!card || !list) return;
    if (!track.finish) {
      card.classList.add("d-none");
      return;
    }
    card.classList.remove("d-none");
    const laps = runner?.laps || [];
    if (!laps.length) {
      list.innerHTML = `<span class="text-secondary">Belum ada putaran.</span>`;
      return;
    }
    const best = Math.min(...laps);
    list.innerHTML = laps
      .map((ms, i) => `<span class="me-2 ${ms === best ? "text-success fw-bold" : ""}">#${i + 1} ${(ms / 1000).toFixed(2)}s</span>`)
      .join("");
  }

  function syncTelemetry(snap) {
    if (!snap) return;
    const timeEl = $("telTime");
    const idxEl = $("telIndex");
    const phaseEl = $("telPhase");
    if (timeEl) timeEl.textContent = `${(snap.runMs / 1000).toFixed(2)} s`;
    if (idxEl) idxEl.textContent = `i:${String(snap.indexNow).padStart(3, "0")}`;
    if (phaseEl) phaseEl.textContent = snap.phase || "-";

    // Update progres point jalur (tampil di atas tombol & layar robot untuk Mobile & Desktop)
    const wpWrap = $("waypointProgressWrap");
    const wpText = $("waypointProgressText");
    const hudBar = $("robotHudBar");
    if (wpWrap && wpText) {
      const comp = snap.comp;
      if (comp && comp.total > 0) {
        wpWrap.classList.remove("d-none");
        hudBar?.classList.remove("d-lg-none");
        wpText.textContent = `${comp.reached}/${comp.total}`;
        const doneAll = comp.reached >= comp.total;
        const isSc = Boolean(snap.finished?.shortcut);
        wpText.className = `font-mono ${isSc ? "text-warning" : doneAll ? "text-success" : "text-light"}`;
      } else {
        wpWrap.classList.add("d-none");
        hudBar?.classList.add("d-lg-none");
      }
    }

    // Update 14-sensor LED bar (S14 left -> S1 right)
    const bar = $("sensorLedBar");
    if (bar) {
      const dots = bar.children;
      for (let i = 0; i < 14 && i < dots.length; i++) {
        const bitIdx = 13 - i;
        const active = Boolean((snap.sensorBits >> bitIdx) & 1);
        dots[i].classList.toggle("on", active);
      }
    }
  }

  // Helper pilih Start warna (berlaku untuk tombol desktop maupun pop-up radio button mobile)
  const applyStartSelection = (startId) => {
    if (!startId || runner?.running || config.lockedStartId) return;
    state.startId = startId;
    state.trackStarts = { ...(state.trackStarts || {}), [state.trackId]: startId };
    persistState();
    rebuildRunner();
  };

  $("startSlotDesktop")?.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-start-id]");
    if (!btn) return;
    btn.blur();
    applyStartSelection(btn.getAttribute("data-start-id"));
  });

  $("btnOpenStartModal")?.addEventListener("click", () => {
    if (runner?.running || config.lockedStartId) return;
    const modalEl = $("startPickerModal");
    if (modalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  });

  $("startModalOptions")?.addEventListener("change", (e) => {
    const radio = e.target.closest('input[name="simStartRadio"]');
    if (!radio) return;
    applyStartSelection(radio.value);
    const modalEl = $("startPickerModal");
    if (modalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getInstance(modalEl)?.hide();
    }
  });

  $("btnFullscreen")?.addEventListener("click", () => {
    const root = $("simulatorRoot");
    if (!document.fullscreenElement) root?.requestFullscreen?.().catch(() => {});
    else document.exitFullscreen?.().catch(() => {});
  });

  $("btnRun")?.addEventListener("click", () => startRun());
  $("btnPause")?.addEventListener("click", () => {
    paused = !paused;
    syncControls();
  });
  $("btnStop")?.addEventListener("click", () => {
    runner?.stop();
    if (isBattleMode) {
      battleStatus = "error";
      battleErrorReason = "Dihentikan (Retry)";
      updateBattleHeaderUi();
      sendBattleTelemetry("error", true);
    }
  });
  $("btnReset")?.addEventListener("click", () => {
    paused = false;
    rebuildRunner();
    if (isBattleMode) {
      if (battleHasStartedOnce) battleRetryCount += 1;
      battleResetSeq += 1;
      battleStatus = "ready";
      battleFinishMs = null;
      battleErrorReason = null;
      updateBattleHeaderUi();
      sendBattleTelemetry("retry", true);
    }
  });
  $("btnFreeMove")?.addEventListener("click", () => setFreeMove(!freeMove, { restorePose: freeMove }));
  $("btnMobileFreeMove")?.addEventListener("click", () => setFreeMove(true));
  $("btnCloseFreeMove")?.addEventListener("click", () => setFreeMove(false, { restorePose: true }));
  $("btnMobileExitFreeMove")?.addEventListener("click", () => setFreeMove(false, { restorePose: true }));

  document.querySelectorAll("[data-sim-speed]").forEach((btn) => {
    btn.addEventListener("click", () => {
      simSpeed = Number(btn.getAttribute("data-sim-speed"));
      persistUiPrefs();
      syncControls();
    });
  });

  $("btnOpenSpeedModal")?.addEventListener("click", () => {
    const modalEl = $("speedPickerModal");
    if (modalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  });

  $("speedModalOptions")?.addEventListener("change", (e) => {
    const radio = e.target.closest('input[name="simSpeedRadio"]');
    if (!radio) return;
    simSpeed = Number(radio.value);
    persistUiPrefs();
    syncControls();
    const modalEl = $("speedPickerModal");
    if (modalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getInstance(modalEl)?.hide();
    }
  });

  // Free Move Speed & CP Save/Delete (berlaku untuk desktop bar maupun mobile dock)
  const handleFreeMovePanelClick = (e) => {
    const saveCp = e.target.closest("[data-save-cp]");
    if (saveCp && runner && !runner.running) {
      const cp = Number(saveCp.getAttribute("data-save-cp"));
      state.cpPoses = setPlanCpPose(state, state.trackId, state.activePlan, cp, runner.pose());
      persistState();
      renderFreeMoveCpButtons();
      syncTopBar();
      showToast(`Posisi robot disimpan sebagai CP${cp} (Plan ${state.activePlan + 1}).`);
      return;
    }

    const delCp = e.target.closest("[data-del-cp]");
    if (delCp) {
      const cp = Number(delCp.getAttribute("data-del-cp"));
      state.cpPoses = setPlanCpPose(state, state.trackId, state.activePlan, cp, null);
      persistState();
      renderFreeMoveCpButtons();
      syncTopBar();
      showToast(`Posisi CP${cp} (Plan ${state.activePlan + 1}) dihapus.`);
      return;
    }

    const fmSpd = e.target.closest("[data-fm-speed]");
    if (fmSpd) {
      freeMoveSpeed = Number(fmSpd.getAttribute("data-fm-speed"));
      renderFreeMoveSpeedButtons();
    }
  };
  $("freeMoveBar")?.addEventListener("click", handleFreeMovePanelClick);
  $("mobileFreeMovePanel")?.addEventListener("click", handleFreeMovePanelClick);

  // Free Move Keypad Buttons (mendukung multi-touch: tangan kiri putar + tangan kanan maju/mundur bersamaan!)
  document.querySelectorAll("[data-dpad]").forEach((btn) => {
    const act = btn.getAttribute("data-dpad");
    const setDir = (on) => {
      btn.classList.toggle("active", on);
      if (act === "fwd") freeMoveInput.fwd = on ? 1 : 0;
      if (act === "back") freeMoveInput.fwd = on ? -1 : 0;
      if (act === "left") freeMoveInput.turn = on ? 1 : 0;
      if (act === "right") freeMoveInput.turn = on ? -1 : 0;
    };
    btn.addEventListener("pointerdown", (e) => {
      e.preventDefault();
      btn.setPointerCapture?.(e.pointerId);
      setDir(true);
    });
    btn.addEventListener("pointerup", () => setDir(false));
    btn.addEventListener("pointercancel", () => setDir(false));
    btn.addEventListener("lostpointercapture", () => setDir(false));
  });

  // Free Move Keyboard
  window.addEventListener("keydown", (e) => {
    if (!freeMove || document.querySelector(".modal.show")) return;
    if (e.key === "Escape") { e.preventDefault(); setFreeMove(false, { restorePose: true }); return; }
    if (e.key === "ArrowUp") { e.preventDefault(); freeMoveInput.fwd = 1; freeMoveInput.slow = e.shiftKey; }
    if (e.key === "ArrowDown") { e.preventDefault(); freeMoveInput.fwd = -1; freeMoveInput.slow = e.shiftKey; }
    if (e.key === "ArrowLeft") { e.preventDefault(); freeMoveInput.turn = 1; freeMoveInput.slow = e.shiftKey; }
    if (e.key === "ArrowRight") { e.preventDefault(); freeMoveInput.turn = -1; freeMoveInput.slow = e.shiftKey; }
  });
  window.addEventListener("keyup", (e) => {
    if (!freeMove) return;
    if (e.key === "ArrowUp" || e.key === "ArrowDown") freeMoveInput.fwd = 0;
    if (e.key === "ArrowLeft" || e.key === "ArrowRight") freeMoveInput.turn = 0;
    if (e.key === "Shift") freeMoveInput.slow = false;
  });

  // Zoom controls (tombol, slider, mouse wheel, dan touchpad/touchscreen pinch-to-zoom)
  const setZoom = (nextZoom) => {
    zoom = clampZoom(nextZoom);
    persistUiPrefs();
    syncControls();
  };

  $("zoomOutBtn")?.addEventListener("click", () => setZoom(zoom / 1.25));
  $("zoomInBtn")?.addEventListener("click", () => setZoom(zoom * 1.25));
  $("zoomFitBtn")?.addEventListener("click", () => setZoom(1));
  $("zoomSlider")?.addEventListener("input", (e) => {
    setZoom(Math.pow(ZOOM_MAX, Number(e.target.value)));
  });

  const arenaCanvasEl = $("arenaCanvas");
  if (arenaCanvasEl) {
    // Mouse wheel & laptop touchpad pinch-to-zoom (browser mengirim wheel + ctrlKey=true saat cubit touchpad)
    arenaCanvasEl.addEventListener(
      "wheel",
      (e) => {
        e.preventDefault();
        const sensitivity = e.ctrlKey ? 0.01 : 0.0018;
        const factor = Math.exp(-e.deltaY * sensitivity);
        setZoom(zoom * factor);
      },
      { passive: false }
    );

    // Touchscreen 2-finger pinch-to-zoom (HP / tablet / layar sentuh)
    let pinchStartDist = 0;
    let pinchStartZoom = 1;
    const touchDist = (t1, t2) => Math.hypot(t2.clientX - t1.clientX, t2.clientY - t1.clientY);

    arenaCanvasEl.addEventListener(
      "touchstart",
      (e) => {
        if (e.touches.length === 2) {
          e.preventDefault();
          pinchStartDist = touchDist(e.touches[0], e.touches[1]);
          pinchStartZoom = zoom;
        }
      },
      { passive: false }
    );

    arenaCanvasEl.addEventListener(
      "touchmove",
      (e) => {
        if (e.touches.length === 2 && pinchStartDist > 0) {
          e.preventDefault();
          const ratio = touchDist(e.touches[0], e.touches[1]) / pinchStartDist;
          setZoom(pinchStartZoom * ratio);
        }
      },
      { passive: false }
    );

    arenaCanvasEl.addEventListener("touchend", () => {
      pinchStartDist = 0;
    });

    // Cegah browser zoom bawaan Safari/WebKit gesture
    arenaCanvasEl.addEventListener("gesturestart", (e) => e.preventDefault(), { passive: false });
    arenaCanvasEl.addEventListener("gesturechange", (e) => e.preventDefault(), { passive: false });
  }

  // View Switcher (Layar Robot / Tabel Plan)
  document.querySelectorAll("[data-right-view]").forEach((btn) => {
    btn.addEventListener("click", () => {
      activeView = btn.getAttribute("data-right-view");
      document.querySelectorAll("[data-right-view]").forEach((b) => {
        const on = b.getAttribute("data-right-view") === activeView;
        b.classList.toggle("btn-primary", on);
        b.classList.toggle("btn-outline-secondary", !on);
      });
      $("robotLcdPanel")?.classList.toggle("d-none", activeView !== "robot");
      $("planEditorPanel")?.classList.toggle("d-none", activeView !== "table");
      $("rightPane")?.classList.toggle("sim-right-wide", activeView === "table");
      $("simulatorRoot")?.classList.toggle("mobile-lcd-docked", activeView === "robot");
      if (activeView === "table") planEditor.render();
    });
  });

  // Export Excel (.xlsx — format ichibot-robot-backup-v1, desktop & mobile menu)
  document.querySelectorAll('[data-action="export-excel"]').forEach((btn) => {
    btn.addEventListener("click", () => {
      try {
        const filename = downloadExcelBackup(state);
        showToast(`Backup Excel "${filename}" diunduh.`);
      } catch (err) {
        console.error("Export Excel error:", err);
        showToast("Gagal membuat file Excel.");
      }
    });
  });

  // Import Excel (.xlsx / .xls — format ichibot-robot-backup-v1, desktop & mobile menu)
  document.querySelectorAll('[data-action="import-excel"]').forEach((btn) => {
    btn.addEventListener("click", () => $("inputImportExcel")?.click());
  });
  $("inputImportExcel")?.addEventListener("change", async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    try {
      const buf = await file.arrayBuffer();
      const res = importExcelBackup(buf, state, tracks);
      state = res.state;
      persistState();
      await ensureTrackLoaded();
      renderFreeMoveCpButtons();
      rebuildRunner();
      if (activeView === "table") planEditor.render();
      showToast(`Backup Excel "${file.name}" berhasil dimuat (${res.importedPlansCount} Plan).`);
    } catch (err) {
      console.error("Import Excel error:", err);
      showToast(err?.message || "File Excel tidak valid.");
    }
    e.target.value = "";
  });

  // Reset Plan Aktif (mis. "Reset Plan 5")
  document.querySelectorAll('[data-action="reset-plan"]').forEach((btn) => {
    btn.addEventListener("click", () => {
      const planNo = (state.activePlan ?? 0) + 1;
      const planName = state.plans[state.activePlan]?.settings?.planName || `Plan ${planNo}`;
      const titleEl = $("resetPlanModalTitle");
      const bodyEl = $("resetPlanModalBody");
      if (titleEl) titleEl.textContent = `Reset Plan ${planNo}?`;
      if (bodyEl) {
        bodyEl.innerHTML = `Semua index, pengaturan, dan checkpoint pada <strong class="text-light">Plan ${planNo} (${planName})</strong> akan dikembalikan ke setelan kosong awal. Plan lainnya tidak berubah.`;
      }
      const modalEl = $("resetPlanModal");
      if (modalEl && window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    });
  });
  $("btnConfirmResetPlan")?.addEventListener("click", () => {
    const planIdx = state.activePlan ?? 0;
    const planNo = planIdx + 1;
    const nextPlans = state.plans.slice();
    nextPlans[planIdx] = emptyPlan(planNo);
    state.plans = nextPlans;
    state.cpPoses = clearPlanCpPoses(state, planIdx);
    persistState();
    renderFreeMoveCpButtons();
    rebuildRunner();
    if (activeView === "table") planEditor.render();
    showToast(`Plan ${planNo} berhasil di-reset.`);
    window.bootstrap?.Modal.getInstance($("resetPlanModal"))?.hide();
  });

  // Reset Factory Setting
  $("btnConfirmResetDefault")?.addEventListener("click", async () => {
    const keepTrackId = config.lockedTrackSlug || state.trackId;
    state = createDefaultState();
    if (keepTrackId && tracks.some((t) => t.id === keepTrackId)) {
      state.trackId = keepTrackId;
    } else if (!tracks.some((t) => t.id === state.trackId) && tracks[0]) {
      state.trackId = tracks[0].id;
    }
    persistState();
    await ensureTrackLoaded();
    renderFreeMoveCpButtons();
    rebuildRunner();
    if (activeView === "table") planEditor.render();
    showToast("Reset Factory Setting berhasil dipulihkan.");
    const modal = window.bootstrap?.Modal.getInstance($("resetDefaultModal"));
    modal?.hide();
  });

  // Unlock audio buzzer on first user gesture
  const unlockAudio = () => buzzer.unlock();
  window.addEventListener("pointerdown", unlockAudio, true);
  window.addEventListener("keydown", unlockAudio, true);

  // Build Free Move speed buttons once
  renderFreeMoveSpeedButtons();

  // Initial load & start main RAF loop
  await ensureTrackLoaded();
  rebuildRunner();
  leaderboard.load(state.trackId);
  if (isBattleMode) {
    updateBattleHeaderUi();
    sendBattleTelemetry("ready", true);
  }

  let lastFrameTs = performance.now();
  let lastUiSyncTs = 0;
  let wasRunning = false;
  let lastFinObj = null;
  let lastLapCount = 0;

  const arenaCanvas = $("arenaCanvas");

  function frame(now) {
    const dtMs = Math.min(50, now - lastFrameTs);
    lastFrameTs = now;

    if (runner) {
      if ((runner.running || runner.taskRunning || runner.coasting) && !paused) {
        runner.advance(dtMs * simSpeed);
      }
      if (freeMove && !runner.running && (freeMoveInput.fwd || freeMoveInput.turn)) {
        const dtSec = (dtMs / 1000) * freeMoveSpeed * (freeMoveInput.slow ? 0.2 : 1);
        runner.moveByHand(150 * freeMoveInput.fwd * dtSec, freeMoveInput.turn * 1.4 * dtSec);
      }

      // Update audio buzzer
      const buzzOn =
        (!!runner.running && !paused && !!runner.fw?.buzzer) ||
        (!!robotUi.buzzerOn && now < robotUi.buzzerUntil);
      buzzer.set(state.settings.buzzer ? buzzOn : false);

      // Prepare checkpoint markers
      const cpMarkers = [];
      const poses = getPlanCpPoses(state, state.trackId, state.activePlan);
      const activeCp = state.plans[state.activePlan]?.settings.selectedCp ?? 0;
      for (let cp = 1; cp < MAX_NUM_CP; cp++) {
        if (poses[cp]) {
          cpMarkers.push({ ...poses[cp], cp, active: cp === activeCp });
        }
      }

      // Render Track + Robot via Multi-Robot Renderer
      const dpr = window.devicePixelRatio || 1;
      renderArena(
        arenaCanvas,
        runner.track,
        [
          {
            phys: runner.phys,
            sensorBits: runner.fw?.sensorBits ?? 0,
            led: runner.fw?.led ?? "",
            trail: runner.trail,
          },
        ],
        {
          zoom,
          insetBottom: window.innerWidth >= 992 ? 64 * dpr : 0,
          checkpoints: cpMarkers,
          missedWaypoints: runner.finished?.shortcut ? runner.finished.missedWaypoints : null,
          followIndex: 0,
        }
      );

      if (runner.running !== wasRunning) {
        wasRunning = runner.running;
        syncControls();
      }
      if (runner.laps.length !== lastLapCount) {
        const grew = runner.laps.length > lastLapCount;
        lastLapCount = runner.laps.length;
        syncLapTimes();
        // Catat ke Leaderboard jika selesai penuh dari Start (bukan Checkpoint) tanpa error/shortcut!
        const isFullStartRun = !runner.fromCheckpoint && (state.plans[state.activePlan]?.settings.selectedCp ?? 0) === 0;
        const allWpDone = !runner.comp || runner.comp.reached >= runner.comp.steps.length;
        if (grew && isFullStartRun && allWpDone && !runner.fw?.lostLine && !runner.finished?.shortcut) {
          const lapMs = runner.laps[runner.laps.length - 1];
          leaderboard.submitTime(state.trackId, lapMs, {
            startId: state.startId,
            planNo: state.activePlan + 1,
          });
        }
        // Battle Mode: melewati garis finish (a->b) tanpa error -> langsung FINISH!
        if (isBattleMode && battleStatus === "running" && runner.laps.length > 0 && !runner.fw?.lostLine) {
          const finishTime = runner.laps[0];
          runner.finish("Finish!");
          battleStatus = "finished";
          battleFinishMs = finishTime;
          battleErrorReason = null;
          captureBattleKeyframe(runner.snapshot());
          updateBattleHeaderUi();
          sendBattleTelemetry("finish", true);
        }
      }
      if (runner.finished !== lastFinObj) {
        lastFinObj = runner.finished;
        if (lastFinObj?.shortcut) {
          showShortcutWarning(lastFinObj.reason);
        } else if (lastFinObj && !runner.track.finish) {
          // Lintasan tanpa garis Finish A-B: menyelesaikan plan bersih dari Start & semua point terlewati -> catat Leaderboard!
          const isFullStartRun = !runner.fromCheckpoint && (state.plans[state.activePlan]?.settings.selectedCp ?? 0) === 0;
          const isClean = !lastFinObj.lostLine && !lastFinObj.reason.startsWith("Keluar") && lastFinObj.reason !== "Dihentikan";
          const allWpDone = !runner.comp || runner.comp.reached >= runner.comp.steps.length;
          if (isFullStartRun && isClean && allWpDone) {
            leaderboard.submitTime(state.trackId, lastFinObj.timeMs, {
              startId: state.startId,
              planNo: state.activePlan + 1,
            });
          }
        }
        if (isBattleMode && lastFinObj && battleStatus === "running") {
          const isErr = Boolean(lastFinObj.shortcut || lastFinObj.lostLine || lastFinObj.reason.startsWith("Keluar") || lastFinObj.reason === "Dihentikan");
          captureBattleKeyframe(runner.snapshot());
          if (isErr) {
            battleStatus = "error";
            battleFinishMs = null;
            battleErrorReason = lastFinObj.reason;
            updateBattleHeaderUi();
            sendBattleTelemetry("error", true);
          } else if (!runner.track.finish) {
            // Untuk lintasan tanpa garis finish A->B, menyelesaikan plan bersih = FINISH!
            battleStatus = "finished";
            battleFinishMs = lastFinObj.timeMs;
            battleErrorReason = null;
            updateBattleHeaderUi();
            sendBattleTelemetry("finish", true);
          } else {
            // Lintasan punya garis finish tapi plan berhenti sebelum finish -> belum finish, wajib retry
            battleStatus = "error";
            battleFinishMs = null;
            battleErrorReason = "Berhenti sebelum garis finish";
            updateBattleHeaderUi();
            sendBattleTelemetry("error", true);
          }
        }
        syncStopOverlay();
      }
      if (isBattleMode) {
        updatePesertaCountdown(now);
        // Rekam keyframe 30Hz (tiap 33ms) saat robot berjalan agar tampilan Panitia mulus 60fps
        if (runner.running && now - battleLastFrameCaptureTs >= 33) {
          battleLastFrameCaptureTs = now;
          captureBattleKeyframe(runner.snapshot());
        }
        // Kirim batch keyframe tiap 200ms saat berjalan, 350ms saat menunggu Start Panitia, 1000ms saat idle
        const interval = runner.running ? 200 : (battleRoomStatus === "waiting" ? 350 : 1000);
        if (now - battleLastSendTs >= interval) {
          battleLastSendTs = now;
          sendBattleTelemetry("tick", false);
        }
      }
      if (now - lastUiSyncTs > 75) {
        lastUiSyncTs = now;
        lastSnapshot = runner.snapshot();
        syncTelemetry(lastSnapshot);
      }
    }

    requestAnimationFrame(frame);
  }

  requestAnimationFrame(frame);
}
