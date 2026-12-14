/**
 * Ichibot Simulator — Panitia Authoritative 60 FPS Multi-Robot Battle Host (WebSocket)
 *
 * Arsitektur:
 * - Panitia memegang 100% simulasi fisika ASLI (SimulationRunner lokal 60fps untuk semua tim) -> ZERO LAG!
 * - Peserta terhubung via WebSocket (port 8090), mengirim perintah tombol (start/stop/reset/retry/sync_plan),
 *   dan menerima state live dari Panitia (sehingga refresh di HP peserta tidak pernah me-reset robot!).
 * - Timer battle mulai berjalan saat Panitia klik "Start Race", TERUS BERJALAN meski peserta mengulang
 *   berkali-kali, dan HANYA berhenti untuk tim yang berhasil mencapai finish tanpa error!
 */
import { buildTrackFromApi, loadTrackRaster, trackWithStart } from "./engine/tracks.js";
import { SimulationRunner, parseSavedState, collectMissedWaypoints } from "./engine/physics.js";
import { renderArena, contrastTextColor } from "./engine/renderer.js";

function fmtSec(ms) {
  return `${(Math.max(0, Number(ms) || 0) / 1000).toFixed(2)} s`;
}

function esc(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

export async function bootBattleArena({
  code,
  initialStatus,
  trackRow,
  initialSlots,
  slotStates,
  wsPort,
  syncResultUrl,
  csrfToken,
  joinUrl,
}) {
  const canvas = document.getElementById("battleArenaCanvas");
  const scoreboardEl = document.getElementById("battleScoreboard");
  const winnerBanner = document.getElementById("winnerBanner");
  const winnerText = document.getElementById("winnerBannerText");
  const startRaceBtn = document.getElementById("btnPanitiaStartRace");
  const resetMatchBtn = document.getElementById("btnPanitiaResetMatch");
  const countdownOverlay = document.getElementById("raceCountdownOverlay");
  const countdownNum = document.getElementById("raceCountdownNum");
  const masterTimerEl = document.getElementById("panitiaMasterTimer");
  const wsBadge = document.getElementById("wsStatusBadge");

  // 1. Build track & load SDF raster directly in Panitia browser for native 60fps physics!
  const track = buildTrackFromApi(trackRow);
  if (track.raster && !track.raster.data) {
    if (startRaceBtn) {
      startRaceBtn.disabled = true;
      startRaceBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Memuat SDF…';
    }
    try {
      await loadTrackRaster(track);
    } catch (err) {
      console.error("Failed loading track SDF:", err);
    }
    if (startRaceBtn) {
      startRaceBtn.disabled = false;
      startRaceBtn.innerHTML = '<i class="bi bi-play-fill"></i> Start Race (Bareng)';
    }
  }

  // 2. Race authoritative state
  let raceStatus = initialStatus === "finished" ? "finished" : "waiting"; // waiting | countdown | active | finished
  let countdownEndPerfMs = null;
  let raceStartedPerfMs = null;
  let raceElapsedMs = 0; // Continuous race clock — NEVER resets on participant retries!
  let winnerSlot = null;

  // Per-slot authoritative runners
  const slots = new Map();

  function buildSlotRunner(slotId, savedState) {
    const slotTrack = trackWithStart(track, slotId);
    const parsed = parseSavedState(savedState, [track]);
    return {
      parsed,
      runner: new SimulationRunner(slotTrack, [...parsed.plans], parsed.settings, parsed.physics, parsed.activePlan),
    };
  }

  for (const s of initialSlots || []) {
    const { parsed, runner } = buildSlotRunner(s.slot_id, slotStates?.[s.slot_id] || null);
    slots.set(s.slot_id, {
      slotId: s.slot_id,
      label: s.label || s.slot_id,
      color: s.color || "#e11d48",
      userId: s.user_id || null,
      userName: s.user_name || "Kosong",
      teamName: s.team_name || "",
      online: false,
      state: parsed,
      runner,
      status: "ready", // ready | running | error | finished
      retryCount: 0,
      finishMs: null,  // Frozen continuous race clock when robot cleanly finishes!
      errorReason: null,
      missedWaypoints: [],
      trailResetSeq: 0,
      lastFinishedObj: null,
      lastLapCount: 0,
    });
  }

  function persistMilestoneToDb() {
    const red = slots.get("red");
    const blue = slots.get("blue");
    const toSummary = (sl) => sl ? {
      slot_id: sl.slotId,
      user_name: sl.userName,
      status: sl.status,
      finish_ms: sl.finishMs,
      retry_count: sl.retryCount,
      error_reason: sl.errorReason,
    } : null;

    fetch(syncResultUrl, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "X-CSRF-TOKEN": csrfToken,
      },
      body: JSON.stringify({
        status: raceStatus === "countdown" ? "active" : raceStatus,
        winner_slot: winnerSlot,
        red_state: toSummary(red),
        blue_state: toSummary(blue),
      }),
    }).catch(() => {});
  }

  function rebuildSlotRunner(sl, { incrementRetry = false, autoStart = false } = {}) {
    const slotTrack = trackWithStart(track, sl.slotId);
    sl.runner = new SimulationRunner(
      slotTrack,
      [...sl.state.plans],
      sl.state.settings,
      sl.state.physics,
      sl.state.activePlan
    );
    sl.lastFinishedObj = null;
    sl.lastLapCount = 0;
    sl.trailResetSeq += 1;
    sl.errorReason = null;
    sl.missedWaypoints = [];
    if (incrementRetry) sl.retryCount += 1;

    if (autoStart) {
      sl.runner.start();
      sl.status = "running";
    } else {
      sl.status = "ready";
    }
  }

  function launchAllSlotsNow() {
    raceStatus = "active";
    raceStartedPerfMs = performance.now();
    raceElapsedMs = 0;
    winnerSlot = null;

    for (const sl of slots.values()) {
      sl.finishMs = null;
      sl.retryCount = 0;
      rebuildSlotRunner(sl, { incrementRetry: false, autoStart: true });
    }
    persistMilestoneToDb();
    broadcastState(true);
    renderScoreboard();
  }

  function startCountdownRace() {
    if (raceStatus !== "waiting") return;
    raceStatus = "countdown";
    countdownEndPerfMs = performance.now() + 3000;
    startRaceBtn?.classList.add("d-none");
    broadcastState(true);
    renderScoreboard();
  }

  function resetEntireMatch() {
    raceStatus = "waiting";
    countdownEndPerfMs = null;
    raceStartedPerfMs = null;
    raceElapsedMs = 0;
    winnerSlot = null;
    countdownOverlay?.classList.add("d-none");
    startRaceBtn?.classList.remove("d-none");

    for (const sl of slots.values()) {
      sl.finishMs = null;
      sl.retryCount = 0;
      rebuildSlotRunner(sl, { incrementRetry: false, autoStart: false });
    }
    persistMilestoneToDb();
    broadcastState(true);
    renderScoreboard();
  }

  // 3. WebSocket Connection (Panitia Host <-> Peserta Clients)
  let ws = null;
  let wsConnected = false;

  function buildStatePacket() {
    const nowPerf = performance.now();
    const countdownRemainMs = raceStatus === "countdown" && countdownEndPerfMs !== null
      ? Math.max(0, Math.round(countdownEndPerfMs - nowPerf))
      : 0;

    const slotsArr = [];
    for (const sl of slots.values()) {
      const snap = sl.runner.snapshot();
      slotsArr.push({
        slotId: sl.slotId,
        label: sl.label,
        color: sl.color,
        userName: sl.userName,
        online: sl.online,
        status: sl.status,
        x: Math.round(snap.x * 10) / 10,
        y: Math.round(snap.y * 10) / 10,
        heading: Math.round(snap.heading * 1000) / 1000,
        sensorBits: snap.sensorBits,
        led: snap.led || "",
        indexNow: snap.indexNow,
        phase: snap.phase || "",
        battery: Math.round(snap.battery * 10) / 10,
        runMs: Math.round(snap.runMs),
        timerMs: sl.status === "finished" && sl.finishMs !== null ? sl.finishMs : Math.round(raceElapsedMs),
        finishMs: sl.finishMs,
        retryCount: sl.retryCount,
        errorReason: sl.errorReason,
        wpReached: snap.comp ? snap.comp.reached : 0,
        wpTotal: snap.comp ? snap.comp.total : 0,
        missedWaypoints: sl.status === "error" && sl.missedWaypoints?.length ? sl.missedWaypoints : undefined,
        trailResetSeq: sl.trailResetSeq,
      });
    }

    return {
      type: "state",
      raceStatus,
      raceElapsedMs: Math.round(raceElapsedMs),
      countdownRemainMs,
      winnerSlot,
      slots: slotsArr,
    };
  }

  let lastBroadcastTs = 0;
  function broadcastState(force = false) {
    if (!wsConnected || !ws || ws.readyState !== WebSocket.OPEN) return;
    const now = performance.now();
    // Saat active/countdown kirim setiap tick Worker (~60Hz, tanpa aliasing 16ms vs 33ms!) agar layar peserta 100% mulus!
    const minGap = raceStatus === "active" || raceStatus === "countdown" ? 0 : 200;
    if (!force && minGap > 0 && now - lastBroadcastTs < minGap) return;
    lastBroadcastTs = now;
    try {
      ws.send(JSON.stringify(buildStatePacket()));
    } catch {}
  }

  function handlePesertaCommand(msg) {
    const sl = slots.get(msg.slotId);
    if (!sl) return;

    if (msg.action === "sync_state" && msg.payload) {
      // Update Plan / Settings / ActivePlan milik tim ini (tidak memotong lari yang sedang berjalan!)
      sl.state = parseSavedState(msg.payload, [track]);
      if (sl.status !== "running") {
        sl.runner.plans = [...sl.state.plans];
        sl.runner.activePlan = sl.state.activePlan;
        sl.runner.applySettings(sl.state.settings);
        if (sl.runner.fw) sl.runner.fw.activePlan = sl.state.activePlan;
      }
      return;
    }

    // Sebelum Panitia tekan Start Race, peserta TIDAK BOLEH menjalankan robotnya!
    if (raceStatus !== "active") {
      if (msg.action === "start" || msg.action === "retry") {
        if (wsConnected && ws?.readyState === WebSocket.OPEN) {
          ws.send(JSON.stringify({
            type: "event",
            targetSlot: sl.slotId,
            message: "Menunggu Panitia menekan tombol Start Race!",
          }));
        }
      }
      return;
    }

    // Jika peserta sudah finish resmi di lintasan bergaris finish (Finish Merah/Biru/Umum), tidak perlu retry lagi
    if (sl.status === "finished" && sl.runner.track.finish) return;

    if (msg.action === "stop") {
      sl.runner.stop();
      sl.runner.finish("Dihentikan");
      sl.lastFinishedObj = sl.runner.finished;
      sl.status = "error";
      sl.errorReason = "Dihentikan (Wajib Retry)";
      broadcastState(true);
      renderScoreboard();
      return;
    }

    if (msg.action === "reset") {
      // Hentikan & kembalikan robot tim ini ke garis Start (timer terus berjalan!)
      const hadRun = sl.status === "running" || sl.status === "error" || sl.status === "finished";
      if (sl.status === "finished") {
        sl.finishMs = null;
        if (winnerSlot === sl.slotId) winnerSlot = null;
      }
      rebuildSlotRunner(sl, { incrementRetry: hadRun, autoStart: false });
      broadcastState(true);
      renderScoreboard();
      return;
    }

    if (msg.action === "start" || msg.action === "retry") {
      // Reset hanya robot tim ini ke garis Start lalu jalankan ulang (timer terus berjalan!)
      const isRetry = sl.status === "error" || sl.status === "running" || sl.status === "finished" || sl.runner.leftStart;
      if (sl.status === "finished") {
        sl.finishMs = null;
        if (winnerSlot === sl.slotId) winnerSlot = null;
      }
      rebuildSlotRunner(sl, { incrementRetry: isRetry, autoStart: true });
      broadcastState(true);
      renderScoreboard();
    }
  }

  function connectWs() {
    const proto = window.location.protocol === "https:" ? "wss" : "ws";
    const wsUrl = `${proto}://${window.location.hostname}:${wsPort}`;
    ws = new WebSocket(wsUrl);

    ws.onopen = () => {
      wsConnected = true;
      if (wsBadge) {
        wsBadge.className = "badge text-bg-success font-mono";
        wsBadge.textContent = "WS LIVE";
      }
      ws.send(JSON.stringify({ type: "join", code, role: "panitia" }));
      broadcastState(true);
    };

    ws.onmessage = (e) => {
      let msg;
      try {
        msg = JSON.parse(e.data);
      } catch {
        return;
      }
      if (msg.type === "presence") {
        const onlineSet = new Set(msg.onlineSlots || []);
        for (const sl of slots.values()) {
          sl.online = onlineSet.has(sl.slotId);
        }
        renderScoreboard();
      } else if (msg.type === "peserta_joined") {
        // Peserta baru masuk / habis refresh -> langsung kirim snapshot posisi & timer saat ini!
        broadcastState(true);
      } else if (msg.type === "cmd") {
        handlePesertaCommand(msg);
      }
    };

    ws.onclose = () => {
      wsConnected = false;
      if (wsBadge) {
        wsBadge.className = "badge text-bg-danger font-mono";
        wsBadge.textContent = "WS RECONNECT…";
      }
      setTimeout(connectWs, 1200);
    };

    ws.onerror = () => {
      try { ws.close(); } catch {}
    };
  }
  connectWs();

  // 4. UI Button Listeners
  startRaceBtn?.addEventListener("click", () => startCountdownRace());
  resetMatchBtn?.addEventListener("click", () => resetEntireMatch());

  // Saat Panitia klik "Tutup", broadcast event penutupan lewat WebSocket agar semua peserta langsung di-redirect ke halaman lintasan!
  document.getElementById("formCloseBattle")?.addEventListener("submit", () => {
    raceStatus = "finished";
    if (wsConnected && ws?.readyState === WebSocket.OPEN) {
      try {
        ws.send(JSON.stringify({
          type: "event",
          event: "battle_closed",
          redirectUrl: "/",
          message: "Battle telah ditutup oleh Panitia.",
        }));
      } catch {}
    }
  });

  document.getElementById("btnCopyBattleLink")?.addEventListener("click", async (e) => {
    const btn = e.currentTarget;
    try {
      await navigator.clipboard.writeText(joinUrl);
      const old = btn.innerHTML;
      btn.innerHTML = '<i class="bi bi-check-lg me-1"></i>Tersalin!';
      setTimeout(() => { btn.innerHTML = old; }, 1600);
    } catch {
      window.prompt("Salin link peserta battle ini:", joinUrl);
    }
  });

  document.getElementById("btnArenaFullscreen")?.addEventListener("click", () => {
    const root = document.getElementById("panitiaArenaRoot");
    if (!document.fullscreenElement) root?.requestFullscreen?.().catch(() => {});
    else document.exitFullscreen?.().catch(() => {});
  });

  // 5. Scoreboard Renderer
  let lastScoreHash = "";
  function renderScoreboard() {
    const arr = Array.from(slots.values());
    const colClass = arr.length <= 2 ? "col-6" : arr.length === 3 ? "col-4" : "col-6 col-md-3";
    if (masterTimerEl) masterTimerEl.textContent = fmtSec(raceElapsedMs);
    startRaceBtn?.classList.toggle("d-none", raceStatus !== "waiting");

    const html = arr.map((sl) => {
      const isWinner = winnerSlot && winnerSlot === sl.slotId;
      let statusBadge = raceStatus === "waiting"
        ? '<span class="badge text-bg-warning text-dark">MENUNGGU START</span>'
        : '<span class="badge text-bg-secondary">SIAP DI START</span>';

      if (raceStatus === "countdown") {
        statusBadge = '<span class="badge text-bg-warning text-dark">BERSIAP…</span>';
      } else if (sl.status === "running") {
        statusBadge = '<span class="badge text-bg-info text-dark">BERJALAN</span>';
      } else if (sl.status === "error") {
        const isSc = String(sl.errorReason || "").includes("SHORTCUT");
        statusBadge = `<span class="badge text-bg-danger">${isSc ? "SHORTCUT · WAJIB RETRY" : "ERROR · WAJIB RETRY"}</span>`;
      } else if (sl.status === "finished") {
        statusBadge = `<span class="badge text-bg-success">FINISH · ${fmtSec(sl.finishMs)}</span>`;
      }

      // Timer terus berjalan sejak Panitia tekan Start, berhenti HANYA saat finish!
      const displayTime = sl.status === "finished" && sl.finishMs !== null
        ? fmtSec(sl.finishMs)
        : fmtSec(raceElapsedMs);

      return `
        <div class="${colClass}">
          <div class="p-2 rounded border ${isWinner ? "border-warning bg-warning bg-opacity-10" : "border-secondary-subtle bg-black bg-opacity-50"}"
            style="border-left: 4px solid ${esc(sl.color)} !important;">
            <div class="d-flex align-items-center justify-content-between gap-2">
              <div class="text-truncate">
                <span class="badge rounded-pill me-1 fw-semibold" style="background:${esc(sl.color)};color:${contrastTextColor(sl.color)}">${esc(sl.label)}</span>
                <strong class="text-light small">${esc(sl.userName)}</strong>
                ${isWinner ? '<span class="ms-1" title="Pemenang">🏆</span>' : ""}
              </div>
              <span class="font-mono fw-bold fs-5 ${sl.status === "finished" ? "text-success" : "text-light"} text-nowrap">${displayTime}</span>
            </div>
            <div class="d-flex align-items-center justify-content-between gap-2 mt-1 small">
              <div class="d-flex align-items-center gap-1 flex-wrap">
                ${statusBadge}
                ${sl.errorReason ? `<span class="text-danger" style="font-size:0.7rem;">(${esc(sl.errorReason)})</span>` : ""}
              </div>
              <div class="text-secondary text-nowrap" style="font-size:0.72rem;">
                <span class="${sl.online ? "text-success" : "text-secondary"}">● ${sl.online ? "Online" : "Offline"}</span>
                · Retry: <strong class="font-mono text-light">${sl.retryCount}</strong>
              </div>
            </div>
          </div>
        </div>
      `;
    }).join("");

    if (html !== lastScoreHash) {
      lastScoreHash = html;
      scoreboardEl.innerHTML = html;
    }

    const winObj = winnerSlot ? slots.get(winnerSlot) : null;
    if (winObj && winObj.status === "finished" && winObj.finishMs !== null) {
      winnerBanner?.classList.remove("d-none");
      if (winnerText) {
        winnerText.textContent = `🏆 PEMENANG: ${winObj.userName} (${winObj.label}) — ${fmtSec(winObj.finishMs)} (Retry: ${winObj.retryCount})`;
      }
    } else {
      winnerBanner?.classList.add("d-none");
    }
  }

  // 6. Native 60 FPS Authoritative Simulation (driven by a Web Worker ticker so it NEVER throttles
  //    even when the Panitia tab is in the background!) + Canvas Render via RAF
  let lastSimTs = performance.now();
  let lastScoreTs = 0;

  function checkFinishWinner(sl) {
    sl.status = "finished";
    sl.finishMs = Math.round(raceElapsedMs); // Freeze continuous timer at exact finish moment!
    sl.errorReason = null;

    if (!winnerSlot) {
      winnerSlot = sl.slotId;
    } else {
      const curWin = slots.get(winnerSlot);
      if (!curWin || curWin.finishMs === null || sl.finishMs < curWin.finishMs) {
        winnerSlot = sl.slotId;
      }
    }
    persistMilestoneToDb();
    broadcastState(true);
    renderScoreboard();
  }

  function stepSimulation() {
    const now = performance.now();
    const dtMs = Math.min(50, Math.max(0, now - lastSimTs));
    lastSimTs = now;

    // Handle 3-2-1-GO countdown
    if (raceStatus === "countdown" && countdownEndPerfMs !== null) {
      const remain = countdownEndPerfMs - now;
      if (remain > 0) {
        countdownOverlay?.classList.remove("d-none");
        if (countdownNum) {
          countdownNum.textContent = String(Math.ceil(remain / 1000));
          countdownNum.className = "fw-bold font-mono text-warning";
        }
      } else {
        launchAllSlotsNow();
        countdownOverlay?.classList.remove("d-none");
        if (countdownNum) {
          countdownNum.textContent = "GO!";
          countdownNum.className = "fw-bold font-mono text-success";
        }
        setTimeout(() => countdownOverlay?.classList.add("d-none"), 750);
      }
    }

    // Advance continuous match clock while race is active (stops only when ALL slots finish)
    if (raceStatus === "active" && raceStartedPerfMs !== null) {
      const anyUnfinished = Array.from(slots.values()).some((s) => s.status !== "finished");
      if (anyUnfinished) {
        raceElapsedMs = now - raceStartedPerfMs;
      }
    }

    // Step ALL active SimulationRunners at true 60 FPS (never throttled in background!)
    for (const sl of slots.values()) {
      const r = sl.runner;
      if (r.running || r.coasting) {
        r.advance(dtMs);
      }

      if (sl.status === "running" && r.laps.length > sl.lastLapCount) {
        sl.lastLapCount = r.laps.length;
        if (!r.fw?.lostLine) {
          r.finish("Finish!");
          sl.lastFinishedObj = r.finished;
          checkFinishWinner(sl);
        }
      }

      if (sl.status === "running" && r.finished && r.finished !== sl.lastFinishedObj) {
        sl.lastFinishedObj = r.finished;
        const isErr = Boolean(r.finished.shortcut || r.finished.lostLine || r.finished.reason.startsWith("Keluar") || r.finished.reason === "Dihentikan");
        if (isErr) {
          sl.status = "error";
          sl.errorReason = r.finished.reason;
          sl.missedWaypoints = r.finished.shortcut
            ? (Array.isArray(r.finished.missedWaypoints) ? r.finished.missedWaypoints : collectMissedWaypoints(r.comp))
            : [];
          if (r.finished.shortcut && wsConnected && ws?.readyState === WebSocket.OPEN) {
            try {
              ws.send(JSON.stringify({
                type: "event",
                event: "shortcut",
                targetSlot: sl.slotId,
                message: r.finished.reason,
                missedWaypoints: sl.missedWaypoints,
              }));
            } catch {}
          }
          broadcastState(true);
          renderScoreboard();
        } else if (!r.track.finish) {
          if (r.comp && r.comp.reached < r.comp.steps.length) {
            const msg = `SHORTCUT / JALUR BELUM LENGKAP! Baru melewati ${r.comp.reached}/${r.comp.steps.length} titik jalur.`;
            sl.status = "error";
            sl.errorReason = msg;
            sl.missedWaypoints = collectMissedWaypoints(r.comp);
            if (wsConnected && ws?.readyState === WebSocket.OPEN) {
              try {
                ws.send(JSON.stringify({
                  type: "event",
                  event: "shortcut",
                  targetSlot: sl.slotId,
                  message: msg,
                  missedWaypoints: sl.missedWaypoints,
                }));
              } catch {}
            }
            broadcastState(true);
            renderScoreboard();
          } else {
            checkFinishWinner(sl);
          }
        } else {
          sl.status = "error";
          sl.errorReason = "Berhenti sebelum garis finish";
          broadcastState(true);
          renderScoreboard();
        }
      }
    }

    broadcastState(false);

    if (now - lastScoreTs > 100) {
      lastScoreTs = now;
      if (!document.hidden) renderScoreboard();
    }
  }

  // Inline Blob Web Worker ticker (16ms) — Chrome/Edge NEVER throttle Worker timers in background tabs!
  let simWorker = null;
  try {
    const workerBlob = new Blob(
      ["setInterval(() => postMessage(0), 16);"],
      { type: "application/javascript" }
    );
    simWorker = new Worker(URL.createObjectURL(workerBlob));
    simWorker.onmessage = stepSimulation;
  } catch {
    setInterval(stepSimulation, 16);
  }

  window.addEventListener("beforeunload", () => {
    simWorker?.terminate();
  });

  // Canvas visual rendering via RAF (60fps when Panitia tab is visible)
  function renderLoop() {
    const renderList = [];
    for (const sl of slots.values()) {
      const r = sl.runner;
      const tag = sl.status === "error"
        ? `${sl.userName} · ERROR`
        : sl.status === "finished"
          ? `${sl.userName} · ${fmtSec(sl.finishMs)}`
          : `${sl.userName} (${sl.label})`;

      renderList.push({
        phys: r.phys,
        sensorBits: r.fw?.sensorBits ?? 0,
        led: r.fw?.led ?? "",
        trail: r.trail,
        label: tag,
        accentColor: sl.color,
      });
    }

    renderArena(canvas, track, renderList, { zoom: 1, insetBottom: 0 });
    requestAnimationFrame(renderLoop);
  }

  renderScoreboard();
  requestAnimationFrame(renderLoop);
}
