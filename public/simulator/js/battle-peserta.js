/**
 * Ichibot Simulator — Peserta Battle Mode (WebSocket Remote Control + Live Preview from Panitia)
 *
 * - ZERO AJAX polling! 1 koneksi WebSocket langsung ke room battle.
 * - Panitia memegang simulasi fisika asli; jika HP peserta di-refresh saat race berlangsung,
 *   robot TIDAK ter-reset dan tampilan peserta langsung melanjutkan kondisi posisi robot saat ini dari Panitia.
 * - Sebelum Panitia menekan Start Race, peserta TIDAK bisa start robotnya (tetap bisa edit Plan di LCD/Tabel).
 * - Semua tombol robot (OKR, Stop, Reset, Jalankan, ubah Plan/Setting) berfungsi penuh mengirim perintah ke Panitia.
 * - Timer terus berjalan sejak Panitia tekan Start, tidak reset saat retry, dan berhenti hanya saat Finish!
 */
import { fetchActiveTracks, TRACKS } from "./engine/tracks.js";
import { emptyPlan } from "./engine/firmware.js";
import { RobotUi } from "./engine/robot-ui.js";
import { STORAGE_KEY, createDefaultState, parseSavedState, clearPlanCpPoses } from "./engine/physics.js";
import { renderArena, contrastTextColor } from "./engine/renderer.js";
import { LcdPanelController } from "./ui/lcd-panel.js";
import { PlanEditorController, populatePlanEditorModalOptions } from "./ui/plan-editor.js";
import { downloadExcelBackup, importExcelBackup } from "./ui/excel-backup.js";
import { TrackLeaderboardController } from "./ui/leaderboard.js";

const ZOOM_MIN = 1;
const ZOOM_MAX = 12;
const UI_PREFS_KEY = "ichibot-simulator-ui-prefs";

function clampZoom(z) {
  return Math.max(ZOOM_MIN, Math.min(ZOOM_MAX, z));
}

function lerp(a, b, t) {
  return a + (b - a) * t;
}

function lerpAngle(a, b, t) {
  let diff = ((b - a + Math.PI) % (2 * Math.PI)) - Math.PI;
  if (diff < -Math.PI) diff += 2 * Math.PI;
  return a + diff * t;
}

function fmtSec(ms) {
  return `${(Math.max(0, Number(ms) || 0) / 1000).toFixed(2)} s`;
}

export async function bootBattlePeserta(config) {
  const $ = (id) => document.getElementById(id);
  const battle = config.battle;
  const mySlotId = battle.slotId;

  // 1. Load tracks & find battle track
  const tracks = await fetchActiveTracks(config.tracksApiUrl || "/api/tracks");
  const track = tracks.find((t) => t.id === config.lockedTrackSlug) || tracks[0] || TRACKS[0];

  // 2. Load participant's saved Plans/Settings from MySQL (once on boot) + localStorage fallback
  let rawInitial = localStorage.getItem(STORAGE_KEY);
  const stateApiUrl = config.stateApiUrl || "/api/simulator/state";
  if (config.isAuthenticated) {
    try {
      const res = await fetch(stateApiUrl, { cache: "no-store" });
      if (res.ok) {
        const json = await res.json();
        if (json.authenticated && json.state) rawInitial = json.state;
      }
    } catch {}
  }

  let state = parseSavedState(rawInitial, tracks);
  state.trackId = track.id;
  state.startId = mySlotId;

  let zoom = clampZoom(Number((() => {
    try { return JSON.parse(localStorage.getItem(UI_PREFS_KEY) || "{}").zoom; } catch { return 1; }
  })()) || 1);
  let activeView = "robot";

  // Authoritative state received from Panitia via WebSocket
  let panitiaOnline = false;
  let raceStatus = battle.status || "waiting"; // waiting | countdown | active | finished
  let raceElapsedMs = 0;
  let countdownRemainMs = 0;
  let winnerSlot = null;
  let shortcutMissedWaypoints = [];
  let stopOverlayTimer = null;
  let lastStopOverlayKey = "";

  function hideStopOverlay() {
    clearTimeout(stopOverlayTimer);
    stopOverlayTimer = null;
    $("stopResultOverlay")?.classList.add("d-none");
  }
  $("btnCloseStopOverlay")?.addEventListener("click", hideStopOverlay);

  // Render cache for ALL robots shown in battle preview (index 0 = my robot for zoom focus!)
  const remoteSlots = new Map();

  function getDefaultStartPose(slotId) {
    const found = track.starts?.find((s) => s.id === slotId);
    return found?.start || track.start || { x: 0, y: 0, heading: 0 };
  }

  function ensureRemoteSlot(s) {
    let r = remoteSlots.get(s.slotId);
    if (!r) {
      const pose = Number.isFinite(s.x) ? { x: s.x, y: s.y, heading: s.heading } : getDefaultStartPose(s.slotId);
      r = {
        slotId: s.slotId,
        label: s.label || s.slotId,
        color: s.color || "#e11d48",
        userName: s.userName || "",
        status: s.status || "ready",
        sensorBits: s.sensorBits || 0,
        led: s.led || "",
        indexNow: s.indexNow || 0,
        phase: s.phase || "",
        battery: s.battery || 12,
        timerMs: s.timerMs || 0,
        finishMs: s.finishMs ?? null,
        retryCount: s.retryCount || 0,
        errorReason: s.errorReason || null,
        trailResetSeq: s.trailResetSeq ?? -1,
        frames: [],       // Micro-interpolation buffer of 60Hz snapshots from Panitia
        playTimeMs: null,
        curPose: { ...pose },
        targetPose: { ...pose },
        trail: [],
      };
      remoteSlots.set(s.slotId, r);
    }
    return r;
  }

  // Initialize own robot immediately at assigned Start before first WS packet arrives
  ensureRemoteSlot({
    slotId: mySlotId,
    label: battle.slotLabel,
    color: battle.slotColor,
    userName: config.userName || "Anda",
    status: "ready",
  });

  const getMyRemote = () => remoteSlots.get(mySlotId);

  const showToast = (msg) => {
    const el = $("simStatusMsg");
    if (el) el.textContent = msg;
  };

  const leaderboard = new TrackLeaderboardController({
    csrfToken: config.csrfToken || "",
    isAuthenticated: Boolean(config.isAuthenticated),
    onToast: showToast,
  });
  let lastSubmittedFinishKey = "";

  const syncResetPlanLabel = () => {
    const planNo = (state.activePlan ?? 0) + 1;
    document.querySelectorAll(".js-reset-plan-label").forEach((el) => {
      el.textContent = `Reset Plan ${planNo}`;
    });
  };
  syncResetPlanLabel();
  leaderboard.load(track.id, mySlotId);

  // 3. WebSocket Connection to Panitia Room
  let ws = null;
  let wsConnected = false;

  function sendWs(obj) {
    if (ws && ws.readyState === WebSocket.OPEN) {
      try {
        ws.send(JSON.stringify(obj));
      } catch {}
    }
  }

  function sendPlanSyncToPanitia() {
    sendWs({
      type: "cmd",
      slotId: mySlotId,
      action: "sync_state",
      payload: {
        version: state.version,
        trackId: state.trackId,
        startId: mySlotId,
        activePlan: state.activePlan,
        plans: state.plans,
        settings: state.settings,
        physics: state.physics,
      },
    });
  }

  function sendRobotAction(action) {
    if (!wsConnected || !panitiaOnline) {
      showToast("Menunggu koneksi Layar Panitia…");
      return;
    }
    if ((action === "start" || action === "retry") && raceStatus !== "active") {
      showToast("Belum bisa start! Menunggu Panitia menekan Start Race.");
      return;
    }
    if (action === "reset" || action === "start" || action === "retry") {
      shortcutMissedWaypoints = [];
    }
    sendWs({ type: "cmd", slotId: mySlotId, action });
  }

  function showShortcutWarning(reason) {
    const modalEl = $("shortcutWarningModal");
    const msgEl = $("shortcutWarningMessage");
    if (msgEl) {
      msgEl.textContent = reason || "Robot memotong jalur lintasan tidak sesuai urutan. Silakan tekan Reset / Retry untuk mengulang.";
    }
    if (modalEl && window.bootstrap?.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  }

  $("btnShortcutRetry")?.addEventListener("click", () => {
    sendRobotAction("reset");
  });

  let saveTimer = null;
  let dbSaveTimer = null;
  function persistState() {
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
      try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch {}
    }, 150);

    // Sync Plan changes live to Panitia over WebSocket immediately!
    sendPlanSyncToPanitia();

    if (config.isAuthenticated) {
      clearTimeout(dbSaveTimer);
      dbSaveTimer = setTimeout(async () => {
        try {
          await fetch(stateApiUrl, {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              "Accept": "application/json",
              "X-CSRF-TOKEN": config.csrfToken || "",
            },
            body: JSON.stringify({ state }),
          });
        } catch {}
      }, 650);
    }
  }

  function connectWs() {
    const proto = window.location.protocol === "https:" ? "wss" : "ws";
    const wsUrl = `${proto}://${window.location.hostname}:${battle.wsPort || 8090}`;
    ws = new WebSocket(wsUrl);

    ws.onopen = () => {
      wsConnected = true;
      ws.send(JSON.stringify({
        type: "join",
        code: battle.code,
        role: "peserta",
        slotId: mySlotId,
        userName: config.userName || "",
      }));
      sendPlanSyncToPanitia();
      showToast("Terhubung via WebSocket (Real-Time).");
    };

    ws.onmessage = (e) => {
      let msg;
      try { msg = JSON.parse(e.data); } catch { return; }

      if (msg.type === "presence") {
        panitiaOnline = !!msg.panitiaOnline;
        if (!panitiaOnline) {
          showToast("Menunggu Panitia membuka Layar Arena…");
        } else {
          showToast("Terhubung ke Layar Panitia (WebSocket Live).");
        }
        syncBattleUi();
      } else if (msg.type === "event") {
        if (msg.event === "battle_closed") {
          window.location.href = msg.redirectUrl || "/maps";
          return;
        }
        if (msg.event === "shortcut" && (!msg.targetSlot || msg.targetSlot === mySlotId)) {
          shortcutMissedWaypoints = Array.isArray(msg.missedWaypoints) ? msg.missedWaypoints : [];
          showShortcutWarning(msg.message);
          showToast(msg.message || "SHORTCUT TERDETEKSI!");
          return;
        }
        if (!msg.targetSlot || msg.targetSlot === mySlotId) {
          showToast(msg.message || "");
        }
      } else if (msg.type === "state") {
        if (msg.raceStatus === "finished" || msg.raceStatus === "cancelled") {
          window.location.href = "/maps";
          return;
        }
        const wasPanitiaOnline = panitiaOnline;
        panitiaOnline = true;
        const prevRaceStatus = raceStatus;
        raceStatus = msg.raceStatus || "waiting";
        raceElapsedMs = Number(msg.raceElapsedMs) || 0;
        countdownRemainMs = Number(msg.countdownRemainMs) || 0;
        winnerSlot = msg.winnerSlot || null;

        const nowPerf = performance.now();
        const activeIds = new Set();
        let statusChanged = !wasPanitiaOnline || prevRaceStatus !== raceStatus;

        for (const s of msg.slots || []) {
          activeIds.add(s.slotId);
          const r = ensureRemoteSlot(s);
          if (r.status !== s.status || r.retryCount !== (Number(s.retryCount) || 0)) {
            statusChanged = true;
          }
          r.label = s.label || r.label;
          r.color = s.color || r.color;
          r.userName = s.userName || r.userName;
          r.status = s.status || "ready";
          r.sensorBits = Number(s.sensorBits) || 0;
          r.led = s.led || "";
          r.indexNow = Number(s.indexNow) || 0;
          r.phase = s.phase || "";
          r.battery = Number(s.battery) || 12;
          r.timerMs = Number(s.timerMs) || 0;
          r.finishMs = s.finishMs ?? null;
          r.retryCount = Number(s.retryCount) || 0;
          r.errorReason = s.errorReason || null;
          r.wpReached = Number(s.wpReached) || 0;
          r.wpTotal = Number(s.wpTotal) || 0;
          if (s.slotId === mySlotId) {
            if (r.status === "error" && Array.isArray(s.missedWaypoints) && s.missedWaypoints.length > 0) {
              shortcutMissedWaypoints = s.missedWaypoints;
            } else if (r.status !== "error") {
              shortcutMissedWaypoints = [];
            }
          }

          const nextPose = { x: Number(s.x), y: Number(s.y), heading: Number(s.heading) };
          const seqChanged = r.trailResetSeq !== -1 && s.trailResetSeq !== r.trailResetSeq;
          const firstSnapshot = r.trailResetSeq === -1;
          r.trailResetSeq = s.trailResetSeq ?? 0;

          if (firstSnapshot || seqChanged || Math.hypot(nextPose.x - r.targetPose.x, nextPose.y - r.targetPose.y) > 350) {
            r.trail = [];
            r.frames = [];
            r.playTimeMs = null;
            r.curPose = { ...nextPose };
            r.targetPose = { ...nextPose };
          } else {
            r.targetPose = nextPose;
            const snapTime = Math.round(nowPerf);
            const lastF = r.frames[r.frames.length - 1];
            if (!lastF || snapTime > lastF.t) {
              r.frames.push({
                t: snapTime,
                x: nextPose.x,
                y: nextPose.y,
                h: nextPose.heading,
              });
              if (r.frames.length > 24) r.frames.splice(0, r.frames.length - 24);
            }
          }
        }
        for (const k of Array.from(remoteSlots.keys())) {
          if (!activeIds.has(k)) remoteSlots.delete(k);
        }
        if (statusChanged) syncBattleUi();
      }
    };

    ws.onclose = () => {
      wsConnected = false;
      showToast("WebSocket terputus, menyambung ulang…");
      setTimeout(connectWs, 1200);
    };
    ws.onerror = () => {
      try { ws.close(); } catch {}
    };
  }
  connectWs();

  // 4. RobotUi (6 physical buttons & 128x128 LCD acting as remote controller to Panitia!)
  const robotUi = new RobotUi({
    plans: () => state.plans,
    setPlans: (plans) => {
      state.plans = plans;
      persistState();
      if (activeView === "table") planEditor.render();
    },
    activePlan: () => state.activePlan,
    setActivePlan: (idx) => {
      state.activePlan = idx;
      syncResetPlanLabel();
      persistState();
      if (activeView === "table") planEditor.render();
    },
    onResetPlan: (planIdx) => {
      state.cpPoses = clearPlanCpPoses(state, planIdx);
      persistState();
    },
    controlName: () => (state.settings.runControl === 1 ? "PID" : "LQR"),
    sensorBits: () => getMyRemote()?.sensorBits ?? 0,
    battery: () => getMyRemote()?.battery ?? 12,
    run: () => sendRobotAction("start"),
    stop: () => sendRobotAction("stop"),
    running: () => getMyRemote()?.status === "running",
    finished: () => {
      const m = getMyRemote();
      if (!m || m.status !== "finished") return null;
      return {
        timeMs: m.finishMs ?? m.timerMs,
        plan: state.activePlan + 1,
        index: m.indexNow,
        lostLine: false,
        reason: "FINISH!",
      };
    },
    clearFinished: () => sendRobotAction("reset"),
    settings: () => state.settings,
    setSettings: (s) => {
      state.settings = s;
      persistState();
    },
    adc: () => Array.from({ length: 14 }, (_, i) => ((getMyRemote()?.sensorBits ?? 0) >> i) & 1 ? 3200 : 400),
    startMotorTest: () => {},
    startCalibration: () => {},
    task: () => ({ step: 0, label: "", remainMs: 0, phaseMs: 1, done: false, finished: true }),
    calSamples: () => ({ min: [], max: [] }),
    cancelTask: () => {},
    encoder: () => ({ l: 0, r: 0, dist: 0, angle: 0 }),
    resetEncoder: () => {},
    buzzer: () => false,
    buzzerCount: () => 0,
  });

  const peModalEl = $("planEditorModal");
  populatePlanEditorModalOptions(peModalEl);
  const planEditor = new PlanEditorController({
    container: $("planEditorContainer"),
    modalEl: peModalEl,
    getState: () => state,
    isRunning: () => getMyRemote()?.status === "running",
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
      persistState();
      planEditor.render();
    },
  });

  new LcdPanelController({
    canvas: $("robotLcdCanvas"),
    buttonsRoot: $("robotLcdPanel"),
    gelengBar: $("robotGelengBar"),
    robotUi,
    onTurn: null,
    isBlocked: () => Boolean(document.querySelector(".modal.show")) || activeView !== "robot",
  });

  // One-time static Battle UI locks (no repeated DOM rebuilds on every WS frame!)
  $("btnPause")?.classList.add("d-none");
  $("btnFreeMove")?.setAttribute("disabled", "disabled");
  $("btnOpenSpeedModal")?.setAttribute("disabled", "disabled");
  document.querySelectorAll("[data-sim-speed]").forEach((b) => { b.disabled = true; });
  if ($("mobileSpeedLabel")) $("mobileSpeedLabel").textContent = "1×";
  if ($("mobileStartDot")) $("mobileStartDot").style.background = battle.slotColor || "#e11d48";
  if ($("mobileStartLabel")) $("mobileStartLabel").textContent = `Start: ${battle.slotLabel}`;
  $("btnOpenStartModal")?.classList.remove("d-none");
  $("btnOpenStartModal")?.setAttribute("disabled", "disabled");
  if ($("startSlotDesktop")) {
    const slotBg = battle.slotColor || "#e11d48";
    const slotFg = contrastTextColor(slotBg);
    $("startSlotDesktop").innerHTML = `<span class="badge rounded-pill d-inline-flex align-items-center gap-1 fw-semibold" style="background:${slotBg};color:${slotFg}">${battle.slotLabel} (Terkunci)</span>`;
  }
  $("startDockDivider")?.classList.remove("d-lg-none");
  $("startDockRow")?.classList.remove("d-lg-none");
  $("startDesktopWrap")?.classList.remove("d-lg-none");

  const telTimeEl = $("telTime");
  const telIndexEl = $("telIndex");
  const telPhaseEl = $("telPhase");
  const wpWrapEl = $("waypointProgressWrap");
  const wpTextEl = $("waypointProgressText");
  const hudBarEl = $("robotHudBar");
  const sensorLedDots = $("sensorLedBar") ? Array.from($("sensorLedBar").children) : [];

  function syncTelemetryLight() {
    const me = getMyRemote();
    if (!me) return;
    if (telTimeEl) telTimeEl.textContent = fmtSec(me.status === "finished" ? me.finishMs : me.timerMs);
    if (telIndexEl) telIndexEl.textContent = `i:${String(me.indexNow).padStart(3, "0")}`;
    if (telPhaseEl) telPhaseEl.textContent = me.phase || (raceStatus === "waiting" ? "Menunggu Start" : "-");
    if (wpWrapEl && wpTextEl) {
      const total = Number(me.wpTotal) || 0;
      const reached = Number(me.wpReached) || 0;
      if (total > 0) {
        wpWrapEl.classList.remove("d-none");
        hudBarEl?.classList.remove("d-lg-none");
        wpTextEl.textContent = `${reached}/${total}`;
        const doneAll = reached >= total;
        const isSc = me.status === "error" && (shortcutMissedWaypoints.length > 0 || String(me.errorReason || "").includes("SHORTCUT"));
        wpTextEl.className = `font-mono ${isSc ? "text-warning" : doneAll ? "text-success" : "text-light"}`;
      } else {
        wpWrapEl.classList.add("d-none");
        hudBarEl?.classList.add("d-lg-none");
      }
    }
    for (let i = 0; i < 14 && i < sensorLedDots.length; i++) {
      const bitIdx = 13 - i;
      sensorLedDots[i].classList.toggle("on", Boolean((me.sensorBits >> bitIdx) & 1));
    }
  }

  // 5. Sync Battle UI (only called on status transitions & throttled 100ms!)
  function syncBattleUi() {
    const me = getMyRemote();
    const isRunning = me?.status === "running";
    const isWaiting = raceStatus === "waiting" || raceStatus === "countdown";
    const isFinished = me?.status === "finished";

    const badge = $("battlePesertaStatusBadge");
    const retryEl = $("battlePesertaRetry");
    if (retryEl) retryEl.textContent = String(me?.retryCount ?? 0);
    if (badge) {
      if (!panitiaOnline) {
        badge.className = "badge text-bg-secondary";
        badge.textContent = "MENUNGGU PANITIA";
      } else if (raceStatus === "waiting") {
        badge.className = "badge text-bg-warning text-dark";
        badge.textContent = "MENUNGGU START PANITIA";
      } else if (raceStatus === "countdown") {
        badge.className = "badge text-bg-warning text-dark";
        badge.textContent = `START DALAM ${Math.ceil(countdownRemainMs / 1000)}…`;
      } else if (me?.status === "running") {
        badge.className = "badge text-bg-info text-dark";
        badge.textContent = "BERJALAN";
      } else if (me?.status === "error") {
        badge.className = "badge text-bg-danger";
        badge.textContent = "ERROR · WAJIB RETRY";
      } else if (me?.status === "finished") {
        badge.className = "badge text-bg-success";
        badge.textContent = `FINISH ${fmtSec(me.finishMs)}`;
      } else {
        badge.className = "badge text-bg-secondary";
        badge.textContent = "SIAP DI START";
      }
    }

    const cdOverlay = $("pesertaCountdownOverlay");
    const cdNum = $("pesertaCountdownNum");
    if (raceStatus === "countdown" && countdownRemainMs > 0) {
      cdOverlay?.classList.remove("d-none");
      if (cdNum) {
        cdNum.textContent = String(Math.ceil(countdownRemainMs / 1000));
        cdNum.className = "fw-bold font-mono text-warning";
      }
    } else {
      cdOverlay?.classList.add("d-none");
    }

    $("btnRun")?.classList.toggle("d-none", isRunning);
    $("btnStop")?.classList.toggle("d-none", !isRunning);
    if ($("btnRun")) {
      $("btnRun").disabled = isWaiting || isFinished || !panitiaOnline;
      $("btnRunLabel").textContent = isWaiting ? "Tunggu Panitia" : (me?.status === "error" ? "Retry" : "Jalankan");
    }
    if ($("btnReset")) {
      $("btnReset").disabled = isWaiting || !panitiaOnline;
    }
    const mobResetBtn = $("btnMobileFreeMove");
    if (mobResetBtn) {
      mobResetBtn.disabled = isWaiting || !panitiaOnline;
    }

    const stopBox = $("stopResultOverlay");
    if (stopBox) {
      if (me && (me.status === "error" || me.status === "finished")) {
        const isShortcutErr = me.status === "error" && (shortcutMissedWaypoints.length > 0 || String(me.errorReason || "").includes("SHORTCUT"));
        if (isShortcutErr) {
          hideStopOverlay();
        } else {
          const stopKey = `${me.status}|${me.finishMs ?? ""}|${me.retryCount}|${me.errorReason || ""}`;
          if (stopKey !== lastStopOverlayKey) {
            lastStopOverlayKey = stopKey;
            clearTimeout(stopOverlayTimer);
            stopBox.classList.remove("d-none");
            $("stopTimeText").textContent = fmtSec(me.status === "finished" ? me.finishMs : me.timerMs);
            $("stopPlanText").textContent = `P${state.activePlan + 1} · I:${String(me.indexNow).padStart(3, "0")} · Retry: ${me.retryCount}`;
            const wpEl = $("stopWaypointText");
            if (wpEl) {
              const wpTotal = Number(me.wpTotal) || 0;
              const wpReached = Number(me.wpReached) || 0;
              if (wpTotal > 0) {
                wpEl.classList.remove("d-none");
                wpEl.textContent = `Point terlewati ${wpReached}/${wpTotal}`;
                wpEl.className = `font-mono small mt-1 ${wpReached >= wpTotal ? "text-success fw-semibold" : "text-info"}`;
              } else {
                wpEl.classList.add("d-none");
              }
            }
            const reasonEl = $("stopReasonText");
            if (me.status === "finished") {
              const isWin = winnerSlot === mySlotId;
              reasonEl.textContent = isWin ? "🏆 FINISH TERCEPAT!" : "FINISH TANPA ERROR!";
              reasonEl.className = "small fw-semibold text-success";
              const finKey = `${me.finishMs}|${me.retryCount}`;
              if (me.finishMs > 0 && finKey !== lastSubmittedFinishKey) {
                lastSubmittedFinishKey = finKey;
                leaderboard.submitTime(track.id, me.finishMs, {
                  startId: mySlotId,
                  planNo: state.activePlan + 1,
                });
              }
            } else {
              reasonEl.textContent = `${me.errorReason || "Error"} — WAJIB RETRY!`;
              reasonEl.className = "small fw-semibold text-danger";
            }
            stopOverlayTimer = setTimeout(hideStopOverlay, 2500);
          }
        }
      } else {
        lastStopOverlayKey = "";
        hideStopOverlay();
      }
    }

    syncTelemetryLight();
  }

  // 6. Wire Remote Buttons + Zoom + Mobile Reset Button
  // On mobile, add a handy quick Reset button in place of disabled Free Move so user can reset while running!
  const mobFmBtn = $("btnMobileFreeMove");
  if (mobFmBtn) {
    mobFmBtn.disabled = false;
    mobFmBtn.className = "btn btn-sm btn-outline-warning ms-auto d-inline-flex align-items-center gap-1 fw-semibold";
    mobFmBtn.innerHTML = '<i class="bi bi-arrow-counterclockwise"></i><span>Reset</span>';
    mobFmBtn.addEventListener("click", () => sendRobotAction("reset"));
  }

  $("btnRun")?.addEventListener("click", () => sendRobotAction("start"));
  $("btnStop")?.addEventListener("click", () => sendRobotAction("stop"));
  $("btnReset")?.addEventListener("click", () => sendRobotAction("reset"));
  $("btnFullscreen")?.addEventListener("click", () => {
    const root = $("simulatorRoot");
    if (!document.fullscreenElement) root?.requestFullscreen?.().catch(() => {});
    else document.exitFullscreen?.().catch(() => {});
  });

  // Export & Import Excel + Reset Plan X + Reset Factory Setting (desktop & mobile menu, live sync ke Panitia)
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
      state.trackId = track.id;
      state.startId = mySlotId;
      syncResetPlanLabel();
      persistState();
      if (activeView === "table") planEditor.render();
      showToast(`Backup Excel "${file.name}" berhasil dimuat & disinkronkan.`);
    } catch (err) {
      console.error("Import Excel error:", err);
      showToast(err?.message || "File Excel tidak valid.");
    }
    e.target.value = "";
  });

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
    if (activeView === "table") planEditor.render();
    showToast(`Plan ${planNo} berhasil di-reset & disinkronkan.`);
    window.bootstrap?.Modal.getInstance($("resetPlanModal"))?.hide();
  });

  $("btnConfirmResetDefault")?.addEventListener("click", () => {
    state = createDefaultState();
    state.trackId = track.id;
    state.startId = mySlotId;
    syncResetPlanLabel();
    persistState();
    if (activeView === "table") planEditor.render();
    showToast("Reset Factory Setting berhasil & disinkronkan.");
    window.bootstrap?.Modal.getInstance($("resetDefaultModal"))?.hide();
  });

  // Zoom controls + wheel & pinch
  const setZoom = (next) => {
    zoom = clampZoom(next);
    try { localStorage.setItem(UI_PREFS_KEY, JSON.stringify({ zoom, simSpeed: 1 })); } catch {}
    const sl = $("zoomSlider");
    if (sl) sl.value = String(Math.log(zoom) / Math.log(ZOOM_MAX));
    const fl = $("zoomFitBtn");
    if (fl) fl.textContent = zoom > 1 ? `${zoom.toFixed(1)}×` : "Fit";
  };
  setZoom(zoom);

  $("zoomOutBtn")?.addEventListener("click", () => setZoom(zoom / 1.25));
  $("zoomInBtn")?.addEventListener("click", () => setZoom(zoom * 1.25));
  $("zoomFitBtn")?.addEventListener("click", () => setZoom(1));
  $("zoomSlider")?.addEventListener("input", (e) => setZoom(Math.pow(ZOOM_MAX, Number(e.target.value))));

  const arenaCanvas = $("arenaCanvas");
  if (arenaCanvas) {
    arenaCanvas.addEventListener("wheel", (e) => {
      e.preventDefault();
      setZoom(zoom * Math.exp(-e.deltaY * (e.ctrlKey ? 0.01 : 0.0018)));
    }, { passive: false });

    let pinchStartDist = 0, pinchStartZoom = 1;
    const dist = (a, b) => Math.hypot(b.clientX - a.clientX, b.clientY - a.clientY);
    arenaCanvas.addEventListener("touchstart", (e) => {
      if (e.touches.length === 2) {
        e.preventDefault();
        pinchStartDist = dist(e.touches[0], e.touches[1]);
        pinchStartZoom = zoom;
      }
    }, { passive: false });
    arenaCanvas.addEventListener("touchmove", (e) => {
      if (e.touches.length === 2 && pinchStartDist > 0) {
        e.preventDefault();
        setZoom(pinchStartZoom * (dist(e.touches[0], e.touches[1]) / pinchStartDist));
      }
    }, { passive: false });
    arenaCanvas.addEventListener("touchend", () => { pinchStartDist = 0; });
    arenaCanvas.addEventListener("gesturestart", (e) => e.preventDefault(), { passive: false });
    arenaCanvas.addEventListener("gesturechange", (e) => e.preventDefault(), { passive: false });
  }

  // Right view switcher (Layar Robot / Tabel Plan)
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

  // 7. Smooth 60 FPS Preview Render Loop with 45ms Micro-Interpolation Buffer (zero Wi-Fi jitter!)
  const MICRO_BUFFER_MS = 45;
  let lastFrameTs = performance.now();
  let lastTelTs = 0;

  function stepRemotePose(r, dtMs) {
    const q = r.frames;
    if (q.length >= 2) {
      const oldestT = q[0].t;
      const newestT = q[q.length - 1].t;
      if (r.playTimeMs === null || r.playTimeMs < oldestT - 200 || r.playTimeMs > newestT + 200) {
        r.playTimeMs = Math.max(oldestT, newestT - MICRO_BUFFER_MS);
      } else {
        const behind = newestT - r.playTimeMs;
        let rate = 1.0;
        if (behind > 110) rate = 1.25;
        else if (behind > 65) rate = 1.08;
        else if (behind < 18 && r.status === "running") rate = 0.9;
        r.playTimeMs = Math.min(newestT, r.playTimeMs + dtMs * rate);
      }
      while (q.length > 2 && q[1].t <= r.playTimeMs) {
        q.shift();
      }
      let a = q[0];
      let b = q[1];
      for (let i = 0; i < q.length - 1; i++) {
        if (q[i].t <= r.playTimeMs && r.playTimeMs <= q[i + 1].t) {
          a = q[i];
          b = q[i + 1];
          break;
        }
      }
      const span = Math.max(1, b.t - a.t);
      const frac = Math.max(0, Math.min(1, (r.playTimeMs - a.t) / span));
      r.curPose.x = lerp(a.x, b.x, frac);
      r.curPose.y = lerp(a.y, b.y, frac);
      r.curPose.heading = lerpAngle(a.h, b.h, frac);
    } else {
      const alpha = Math.min(1, (dtMs / 1000) * 20);
      r.curPose.x = lerp(r.curPose.x, r.targetPose.x, alpha);
      r.curPose.y = lerp(r.curPose.y, r.targetPose.y, alpha);
      r.curPose.heading = lerpAngle(r.curPose.heading, r.targetPose.heading, alpha);
    }
  }

  function frame(now) {
    const dtMs = Math.min(50, Math.max(0, now - lastFrameTs));
    lastFrameTs = now;

    // Put own robot at index 0 so zoom follows own robot!
    const ordered = [];
    const me = getMyRemote();
    if (me) ordered.push(me);
    for (const r of remoteSlots.values()) {
      if (r.slotId !== mySlotId) ordered.push(r);
    }

    const renderList = ordered.map((r) => {
      stepRemotePose(r, dtMs);

      if (r.status === "running" || r.status === "finished") {
        const lastPt = r.trail[r.trail.length - 1];
        if (!lastPt || Math.hypot(r.curPose.x - lastPt.x, r.curPose.y - lastPt.y) > 10) {
          r.trail.push({ x: r.curPose.x, y: r.curPose.y, slip: 0 });
          if (r.trail.length > 2000) r.trail.splice(0, r.trail.length - 2000);
        }
      }

      return {
        pose: r.curPose,
        sensorBits: r.sensorBits,
        led: r.led,
        trail: r.trail,
        label: r.slotId === mySlotId ? `${r.label} (Anda)` : `${r.userName} (${r.label})`,
        accentColor: r.color,
      };
    });

    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    renderArena(arenaCanvas, track, renderList, {
      zoom,
      insetBottom: window.innerWidth >= 992 ? 64 * dpr : 0,
      missedWaypoints: shortcutMissedWaypoints,
      followIndex: 0,
    });

    if (now - lastTelTs >= 80) {
      lastTelTs = now;
      if (raceStatus === "countdown") syncBattleUi();
      else syncTelemetryLight();
    }

    requestAnimationFrame(frame);
  }

  syncBattleUi();
  requestAnimationFrame(frame);
}
