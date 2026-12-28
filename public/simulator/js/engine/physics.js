/**
 * Ichibot Simulator — Rigid-Body Physics, Simulation Runner, Default Plans & Audio Buzzer
 * Clean Vanilla ES Module (100% faithful to Ichibot Ultimate 5 Max physics model).
 */
import {
  Firmware,
  SENSOR_LAYOUT,
  INDEX_PER_PLAN,
  MAX_NUM_CP,
  NUM_PLANS,
  PLAN_NAME_MAX,
  defaultIndex,
  defaultCpAction,
  emptyPlan,
  defaultRobotSettings,
  defaultPhysics,
} from "./firmware.js";
import { TRACKS, TrackSampler, CompetitionTracker } from "./tracks.js";

export const STORAGE_KEY = "ichibot-simulator-v1";

export const DEFAULT_TRACK_PLAN_MAP = {
  oval: 0,
  siku: 2,
  warna: 3,
  krpy: 5,
};

export const ROBOT_FOOTPRINT_MM = [
  [160, -98],
  [160, 98],
  [-27, 98],
  [-27, -98],
];

function mulberry32(seed) {
  return () => {
    seed |= 0;
    let t = Math.imul((seed = (seed + 0x6d2b79f5) | 0) ^ (seed >>> 15), 1 | seed);
    return (((t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t) ^ (t >>> 14)) >>> 0) / 0x100000000;
  };
}

export class RobotPhysics {
  x = 0;
  y = 0;
  heading = 0;
  u = 0;
  v = 0;
  r = 0;
  wL = 0;
  wR = 0;
  angL = 0;
  angR = 0;
  pwmL = 0;
  pwmR = 0;
  batteryV = 12;
  gripUseL = 0;
  gripUseR = 0;
  p;
  s;
  m = 0.6;
  iz = 0.005;
  jw = 3e-5;
  rw = 0.019;
  halfTrack = 0.084;
  axleX = -0.03;
  skidX = 0.08;
  nWheel = 0;
  nSkid = 0;
  kV = 0;
  kW = 0;
  rMotor = 1;
  keMotor = 0;
  tLoss = 0;
  gain = [1, 1];
  wheel = [1, 1];
  grip = [1, 1];
  gripNoiseSigma = 0;
  gripNoise = [0, 0];
  rand = Math.random;
  gripNoiseActive = false;

  constructor(physicsCfg, robotSettings) {
    this.p = physicsCfg;
    this.s = robotSettings;
    this.configure(physicsCfg, robotSettings);
  }

  configure(physicsCfg, robotSettings) {
    this.p = physicsCfg;
    this.s = robotSettings;
    this.m = physicsCfg.massKg;
    this.iz = 0.0037 * this.m;
    this.rw = robotSettings.wheelDiameterMm / 2000;
    this.halfTrack = robotSettings.wheelbaseMm / 2000;
    this.axleX = -physicsCfg.comOffsetMm / 1000;
    this.skidX = (110 - physicsCfg.comOffsetMm) / 1000;
    const weightN = 9.81 * this.m;
    this.nWheel = (weightN * physicsCfg.driveWeightShare) / 2;
    this.nSkid = weightN * (1 - physicsCfg.driveWeightShare);
    const stallTorqueNm = 0.0980665 * physicsCfg.motorStallTorqueKgCm;
    const noLoadRadS = (2 * physicsCfg.motorNoLoadRpm * Math.PI) / 60;
    this.kV = stallTorqueNm / physicsCfg.motorRatedV;
    this.kW = stallTorqueNm / noLoadRadS;
    const stallCurrent = 2.6 * (physicsCfg.motorRatedV / 6);
    this.rMotor = physicsCfg.motorRatedV / stallCurrent;
    this.keMotor = physicsCfg.motorRatedV / noLoadRadS;
    this.tLoss = 0.0980665 * physicsCfg.gearLossTorqueKgCm;
    this.batteryV = physicsCfg.batteryV;
  }

  place(xMm, yMm, headingRad) {
    this.heading = headingRad;
    this.x = xMm / 1000 - this.axleX * Math.cos(headingRad);
    this.y = yMm / 1000 - this.axleX * Math.sin(headingRad);
    this.u = this.v = this.r = 0;
    this.wL = this.wR = 0;
    this.angL = this.angR = 0;
    this.pwmL = this.pwmR = 0;
    this.batteryV = this.p.batteryV;
  }

  moveByHand(forwardMm, turnRad) {
    const pos = this.axleWorld();
    const nx = pos.x + forwardMm * Math.cos(this.heading);
    const ny = pos.y + forwardMm * Math.sin(this.heading);
    this.place(nx, ny, this.heading + turnRad);
  }

  turnByHand(deltaRad) {
    const pos = this.axleWorld();
    this.heading += deltaRad;
    this.x = pos.x / 1000 - this.axleX * Math.cos(this.heading);
    this.y = pos.y / 1000 - this.axleX * Math.sin(this.heading);
    this.u = this.v = this.r = 0;
  }

  setVariation(variation, randFn) {
    this.gain = variation.gain;
    this.wheel = variation.wheel;
    this.grip = variation.grip;
    this.gripNoiseSigma = variation.gripNoise;
    this.gripNoise = [0, 0];
    this.rand = randFn;
  }

  stepGripNoise(dt) {
    const sigma = this.gripNoiseSigma;
    if (sigma <= 0 || !this.gripNoiseActive) {
      this.gripNoise[0] = this.gripNoise[1] = 0;
      return;
    }
    const scale = sigma * Math.sqrt((2 * dt) / 0.05);
    for (let i = 0; i < 2; i++) {
      const gauss = Math.sqrt(-2 * Math.log(1 - this.rand())) * Math.cos(2 * Math.PI * this.rand());
      const next = this.gripNoise[i] - (this.gripNoise[i] * dt) / 0.05 + scale * gauss;
      this.gripNoise[i] = Math.max(-3 * sigma, Math.min(3 * sigma, next));
    }
  }

  setPwm(left, right) {
    this.pwmL = Math.max(-255, Math.min(255, Math.trunc(left)));
    this.pwmR = Math.max(-255, Math.min(255, Math.trunc(right)));
  }

  bodyToWorld(xMm, yMm) {
    const c = Math.cos(this.heading);
    const s = Math.sin(this.heading);
    const bx = xMm / 1000 + this.axleX;
    const by = yMm / 1000;
    return {
      x: (this.x + c * bx - s * by) * 1000,
      y: (this.y + s * bx + c * by) * 1000,
    };
  }

  axleWorld() {
    return this.bodyToWorld(0, 0);
  }

  step(dt) {
    const batt = this.batteryV;
    const vL = (this.pwmL / 255) * batt;
    const vR = (this.pwmR / 255) * batt;
    const contacts = [
      [this.axleX, this.halfTrack],
      [this.axleX, -this.halfTrack],
      [this.skidX, 0],
    ];
    let fxTotal = 0;
    let fyTotal = 0;
    let torqueTotal = 0;
    const wheelFx = [0, 0];
    const slipReg = this.p.tireSlipMs;
    this.stepGripNoise(dt);
    const rwL = this.rw * this.wheel[0];
    const rwR = this.rw * this.wheel[1];

    for (let i = 0; i < 3; i++) {
      let fx, fy;
      const [cx, cy] = contacts[i];
      const vx = this.u - this.r * cy;
      const vy = this.v + this.r * cx;
      if (i < 2) {
        const slipX = (i === 0 ? this.wL : this.wR) * (i === 0 ? rwL : rwR) - vx;
        const slipY = -vy;
        const denom = Math.sqrt(slipX * slipX + slipY * slipY + slipReg * slipReg);
        const fMax = this.p.tireMu * this.nWheel * this.grip[i] * (1 + this.gripNoise[i]);
        fx = (fMax * slipX) / denom;
        fy = (fMax * slipY) / denom;
        wheelFx[i] = fx;
        const use = Math.sqrt(fx * fx + fy * fy) / fMax;
        if (i === 0) this.gripUseL = use;
        else this.gripUseR = use;
      } else {
        const speed = Math.sqrt(vx * vx + vy * vy + 25e-6);
        const fSkid = this.p.skidMu * this.nSkid;
        fx = (-fSkid * vx) / speed;
        fy = (-fSkid * vy) / speed;
      }
      fxTotal += fx;
      fyTotal += fy;
      torqueTotal += cx * fy - cy * fx;
    }

    const gearBrakeBoost = 1 / Math.max(0.2, Math.min(1, this.p.gearEfficiency ?? 1)) ** 2 - 1;
    const motorTorque = (volt, omega, gain, pwm) => {
      const t = gain * (this.kV * volt - this.kW * omega);
      return t * omega < 0 ? t * (1 + gearBrakeBoost * (1 - Math.abs(pwm) / 255)) : t;
    };
    const gearLoss = (omega) => this.tLoss * Math.tanh(omega / 2);
    const tauL = motorTorque(vL, this.wL, this.gain[0], this.pwmL);
    const tauR = motorTorque(vR, this.wR, this.gain[1], this.pwmR);

    this.wL += ((tauL - rwL * wheelFx[0] - gearLoss(this.wL)) / this.jw) * dt;
    this.wR += ((tauR - rwR * wheelFx[1] - gearLoss(this.wR)) / this.jw) * dt;
    this.angL += this.wL * dt;
    this.angR += this.wR * dt;

    const ax = fxTotal / this.m + this.v * this.r;
    const ay = fyTotal / this.m - this.u * this.r;
    const alpha = torqueTotal / this.iz;
    this.u += ax * dt;
    this.v += ay * dt;
    this.r += alpha * dt;

    const c = Math.cos(this.heading);
    const s = Math.sin(this.heading);
    this.x += (c * this.u - s * this.v) * dt;
    this.y += (s * this.u + c * this.v) * dt;
    this.heading += this.r * dt;

    const iL = Math.abs((vL - this.keMotor * this.wL) / this.rMotor) * Math.abs(this.pwmL / 255);
    const iR = Math.abs((vR - this.keMotor * this.wR) / this.rMotor) * Math.abs(this.pwmR / 255);
    const targetBatt = this.p.batteryV - this.p.batteryRintOhm * (iL + iR + 0.15);
    this.batteryV += (targetBatt - this.batteryV) * Math.min(1, dt / 0.002);
  }
}

export function collectMissedWaypoints(comp) {
  if (!comp || !Array.isArray(comp.steps) || !Array.isArray(comp.cfg?.waypoints)) {
    return [];
  }
  const wps = comp.cfg.waypoints;
  const startIdx = Math.max(0, Number(comp.reached) || 0);
  const endIdx = comp.shortcutAt > 0
    ? Math.min(comp.steps.length, comp.shortcutAt - 1)
    : comp.steps.length;

  const result = [];
  for (let sIdx = startIdx; sIdx < endIdx; sIdx++) {
    const group = comp.steps[sIdx] || [];
    for (const wpIdx of group) {
      const wp = wps[wpIdx];
      if (!wp) continue;
      result.push({
        step: sIdx + 1,
        x: Math.round(wp.x * 10) / 10,
        y: Math.round(wp.y * 10) / 10,
        r: Math.round((Number(wp.r) || 45) * 10) / 10,
        next: sIdx === startIdx,
        kind: "missed",
      });
    }
  }

  // Sertakan titik yang terlanjur disentuh (dipotong) dalam warna merah
  if (comp.shortcutAt > 0) {
    const hitIdx = Number(comp.shortcutPick);
    const hitWp = Number.isInteger(hitIdx) && hitIdx >= 0 && wps[hitIdx]
      ? wps[hitIdx]
      : wps[(comp.steps[comp.shortcutAt - 1] || [])[0]];
    if (hitWp) {
      result.push({
        step: comp.shortcutAt,
        x: Math.round(hitWp.x * 10) / 10,
        y: Math.round(hitWp.y * 10) / 10,
        r: Math.round((Number(hitWp.r) || 45) * 10) / 10,
        next: false,
        kind: "shortcut",
      });
    }
  }

  return result;
}

/**
 * Deteksi otomatis posisi Checkpoint dinamis terhadap urutan waypoint jalur (1..N).
 * Menggunakan proyeksi posisi bar sensor depan (130mm di depan poros roda) + keselarasan
 * arah hadap (heading) ke setiap segmen berurutan [Start -> #1 -> #2 -> ... -> #N (-> Finish)].
 * Mengembalikan jumlah point sebelum checkpoint (0..N) yang langsung dianggap sukses.
 */
export function estimateCheckpointReached(comp, startPose, originStart = null) {
  if (!comp || !Array.isArray(comp.steps) || comp.steps.length === 0 || !startPose) {
    return 0;
  }
  const wps = comp.cfg?.waypoints || [];
  const steps = comp.steps;

  // Simpan semua titik aktual tiap step (mendukung penuh cabang OR dengan beberapa titik per step)
  const stepGroups = steps.map((group) =>
    group.map((idx) => wps[idx]).filter(Boolean)
  );

  const heading = Number(startPose.heading) || 0;
  const dirX = Math.cos(heading);
  const dirY = Math.sin(heading);
  const sensorX = startPose.x + dirX * 130;
  const sensorY = startPose.y + dirY * 130;

  const segments = [];
  if (originStart && stepGroups[0]?.length) {
    for (const b of stepGroups[0]) {
      segments.push({ a: originStart, b, reachedBefore: 0 });
    }
  }
  for (let i = 0; i < stepGroups.length - 1; i++) {
    const gA = stepGroups[i] || [];
    const gB = stepGroups[i + 1] || [];
    for (const a of gA) {
      for (const b of gB) {
        segments.push({ a, b, reachedBefore: i + 1 });
      }
    }
  }
  const fin = comp.cfg?.finish;
  const lastGroup = stepGroups[stepGroups.length - 1] || [];
  if (fin && fin.a && fin.b && lastGroup.length) {
    const finMid = { x: (fin.a.x + fin.b.x) / 2, y: (fin.a.y + fin.b.y) / 2 };
    for (const a of lastGroup) {
      segments.push({ a, b: finMid, reachedBefore: stepGroups.length });
    }
  }

  let bestScore = Infinity;
  let bestReached = 0;

  for (const seg of segments) {
    const dx = seg.b.x - seg.a.x;
    const dy = seg.b.y - seg.a.y;
    const len = Math.hypot(dx, dy);
    if (len < 1e-3) continue;

    const rawT = ((sensorX - seg.a.x) * dx + (sensorY - seg.a.y) * dy) / (len * len);
    const t = Math.max(0, Math.min(1, rawT));
    const qx = seg.a.x + t * dx;
    const qy = seg.a.y + t * dy;
    const dist = Math.hypot(sensorX - qx, sensorY - qy);

    const segUx = dx / len;
    const segUy = dy / len;
    const cosAng = dirX * segUx + dirY * segUy;
    const headingPenalty = (1 - cosAng) * 90;
    const endpointPenalty = (rawT < -0.05 || rawT > 1.05) ? 12 : 0;
    const score = dist + headingPenalty + endpointPenalty;

    if (score < bestScore) {
      bestScore = score;
      bestReached = seg.reachedBefore;
    }
  }

  return Math.max(0, Math.min(steps.length, bestReached));
}

export class SimulationRunner {
  constructor(track, plans, settings, physics, activePlan, opts = {}) {
    this.track = track;
    this.plans = plans;
    this.settings = settings;
    this.physics = physics;
    this.activePlan = activePlan;
    this.fw = null;
    this.gen = null;
    this.fwWake = 0;
    this.nextRpm = 0;
    this.timeMs = 0;
    this.runStartMs = 0;
    this.running = false;
    this.coasting = false;
    this.coastMs = 0;
    this.finished = null;
    this.leftStart = false;
    this.trail = [];
    this.competition = null;
    this.comp = null;
    this.fromCheckpoint = Boolean(opts.fromCheckpoint);
    this.originStart = opts.originStart || track.start;
    this.laps = [];
    this.lastLapMs = 0;
    this.lastSide = 0;
    this.rng = mulberry32(12345);
    this.rand = () => this.rng();
    this.atStart = true;
    this.taskRunning = false;
    this.task = null;
    this.taskWake = 0;
    this.phys = new RobotPhysics(physics, settings);
    this.sampler = new TrackSampler(track);
    this.reset();
  }

  reset() {
    this.phys.configure(this.physics, this.settings);
    this.phys.place(this.track.start.x, this.track.start.y, this.track.start.heading);
    this.atStart = true;
    this.timeMs = 0;
    this.running = false;
    this.coasting = false;
    this.finished = null;
    this.leftStart = false;
    this.gen = null;
    this.fw = new Firmware(
      this.phys,
      this.sampler,
      this.plans,
      this.settings,
      this.physics,
      () => this.timeMs,
      this.rand
    );
    this.fw.activePlan = this.activePlan;
    this.fw.readLineSensor(0, this.settings.thisScanMemory);
    this.trail = [];
    this.laps = [];
    this.lastSide = 0;
    this.comp = this.createCompetitionTracker();
  }

  effectiveCompetitionConfig() {
    if (this.competition) return this.competition;
    if (Array.isArray(this.track?.waypoints) && this.track.waypoints.length > 0) {
      return {
        waypoints: this.track.waypoints,
        finish: this.track.finish || null,
      };
    }
    return null;
  }

  countsForCompetition() {
    return Boolean(this.effectiveCompetitionConfig());
  }

  createCompetitionTracker() {
    const compCfg = this.effectiveCompetitionConfig();
    if (!compCfg) return null;
    const tracker = new CompetitionTracker(compCfg);
    if (this.fromCheckpoint) {
      const preReached = estimateCheckpointReached(tracker, this.track.start, this.originStart);
      tracker.reached = preReached;
      tracker.picks = tracker.steps.slice(0, preReached).map((g) => g[0] ?? 0);
    }
    return tracker;
  }

  setCompetition(cfg) {
    this.competition = cfg;
    if (!this.running) {
      this.comp = this.createCompetitionTracker();
    }
  }

  start() {
    if (!this.fw) return;
    if (this.finished || this.leftStart || (this.competition && !this.atStart)) {
      this.reset();
    }
    this.fw.plans = this.plans;
    this.fw.activePlan = this.activePlan;
    this.fw.s = this.settings;
    this.newRunVariation();
    this.comp = this.createCompetitionTracker();
    this.fw.exitRequested = false;
    this.gen = this.fw.run();
    this.fwWake = this.timeMs;
    this.nextRpm = Math.ceil(this.timeMs);
    this.runStartMs = this.timeMs;
    this.lastLapMs = this.timeMs;
    this.running = true;
  }

  newRunVariation() {
    const v = Math.max(0, this.physics.runVariation ?? 1);
    this.rng = mulberry32(v > 0 ? Math.floor(0x100000000 * Math.random()) : 12345);
    const jitter = () => (2 * this.rng() - 1) * v;
    this.phys.setVariation(
      {
        gain: [1 + 0.01 * jitter(), 1 + 0.01 * jitter()],
        wheel: [1 + 0.002 * jitter(), 1 + 0.002 * jitter()],
        grip: [1 + 0.015 * jitter(), 1 + 0.015 * jitter()],
        gripNoise: 0.02 * v,
      },
      this.rng
    );
    if (this.atStart && v > 0) {
      const st = this.track.start;
      const lat = 0.75 * jitter();
      const lon = 0.75 * jitter();
      const ang = st.heading + (0.3 * Math.PI) / 180 * jitter();
      this.phys.place(
        st.x + lon * Math.cos(st.heading) - lat * Math.sin(st.heading),
        st.y + lon * Math.sin(st.heading) + lat * Math.cos(st.heading),
        ang
      );
      this.fw?.readLineSensor(0, this.settings.thisScanMemory);
    }
  }

  startTask(gen) {
    if (this.running) return;
    this.task = gen;
    this.nextRpm = Math.ceil(this.timeMs);
    this.taskRunning = true;
    const step = gen.next();
    if (step.done) {
      this.task = null;
      this.taskRunning = false;
    } else {
      this.taskWake = this.timeMs + Math.max(0.05, step.value);
    }
  }

  stepTask() {
    if (!this.task || this.timeMs < this.taskWake) return;
    const step = this.task.next();
    if (step.done) {
      this.task = null;
      this.taskRunning = false;
    } else {
      this.taskWake = this.timeMs + Math.max(0.05, step.value);
    }
  }

  applyPlans(plans, activePlan) {
    this.plans = plans;
    if (typeof activePlan === "number") {
      this.activePlan = activePlan;
    }
    if (this.fw) {
      this.fw.plans = plans;
      if (typeof activePlan === "number") {
        this.fw.activePlan = activePlan;
      }
    }
  }

  applySettings(settings) {
    this.settings = settings;
    if (this.fw) this.fw.s = settings;
    this.phys.configure(this.physics, settings);
  }

  stop() {
    if (this.fw) this.fw.exitRequested = true;
  }

  clearFinished() {
    this.finished = null;
  }

  moveByHand(forwardMm, turnRad) {
    if (this.running || this.taskRunning) return;
    this.coasting = false;
    const phys = this.phys;
    const cur = phys.axleWorld();
    const prev = { x: cur.x, y: cur.y, heading: phys.heading };
    const offBefore = this.offField();
    phys.moveByHand(forwardMm, turnRad);

    const b = this.track.bounds;
    const corners = ROBOT_FOOTPRINT_MM.map(([bx, by]) => phys.bodyToWorld(bx, by));
    const minX = Math.min(...corners.map((c) => c.x));
    const maxX = Math.max(...corners.map((c) => c.x));
    const minY = Math.min(...corners.map((c) => c.y));
    const maxY = Math.max(...corners.map((c) => c.y));
    if (maxX - minX <= b.maxX - b.minX && maxY - minY <= b.maxY - b.minY) {
      const dx = Math.max(0, b.minX - minX) - Math.max(0, maxX - b.maxX);
      const dy = Math.max(0, b.minY - minY) - Math.max(0, maxY - b.maxY);
      if (offBefore === 0 && (dx || dy)) {
        const pos = phys.axleWorld();
        phys.place(pos.x + dx, pos.y + dy, phys.heading);
      }
    }
    const offAfter = this.offField();
    if (offAfter > 0 && offAfter >= offBefore) {
      phys.place(prev.x, prev.y, prev.heading);
    } else {
      this.atStart = false;
      this.leftStart = true;
      this.fw?.readLineSensor(0, this.settings.thisScanMemory);
    }
  }

  offField() {
    const b = this.track.bounds;
    let total = 0;
    for (const [bx, by] of ROBOT_FOOTPRINT_MM) {
      const pt = this.phys.bodyToWorld(bx, by);
      total += Math.max(0, b.minX - pt.x, pt.x - b.maxX) + Math.max(0, b.minY - pt.y, pt.y - b.maxY);
    }
    return total < 0.01 ? 0 : total;
  }

  pose() {
    const pos = this.phys.axleWorld();
    return { x: pos.x, y: pos.y, heading: this.phys.heading };
  }

  turnByHand(deltaRad) {
    if (this.running || this.taskRunning) return;
    this.phys.turnByHand(deltaRad);
    this.atStart = false;
    this.fw?.readLineSensor(0, this.settings.thisScanMemory);
  }

  finish(reason, extra = {}) {
    if (!this.fw) return;
    this.running = false;
    this.coasting = true;
    this.coastMs = 0;
    this.gen = null;
    this.leftStart = true;
    this.phys.setPwm(0, 0);
    this.fw.buzzer = false;
    this.finished = {
      timeMs: this.timeMs - this.runStartMs,
      plan: this.fw.activePlan + 1,
      index: Math.max(0, this.fw.indexNow - 1),
      lostLine: this.fw.lostLine,
      reason,
      shortcut: Boolean(extra.shortcut),
      wpReached: this.comp ? this.comp.reached : 0,
      wpTotal: this.comp ? this.comp.steps.length : 0,
      ...extra,
    };
  }

  advance(dtMs) {
    const target = this.timeMs + dtMs;
    while (this.timeMs < target) {
      if (this.running && this.gen && this.timeMs >= this.fwWake) {
        const res = this.gen.next();
        if (res.done) {
          this.finish(
            this.fw?.lostLine
              ? "Garis hilang (Lost Line)"
              : this.fw?.exitRequested
                ? "Dihentikan"
                : "Plan selesai"
          );
        } else {
          this.fwWake = this.timeMs + Math.max(0.05, res.value);
        }
      }
      if (this.taskRunning) this.stepTask();
      if ((this.running || this.taskRunning) && this.timeMs >= this.nextRpm) {
        this.fw?.rpmTick();
        this.nextRpm += 1;
      }
      this.phys.step(0.00025);
      this.timeMs += 0.25;
      if (this.running) this.trackProgress();
      else if (this.coasting) this.coastStep();
    }
    if (!this.running && this.fw) {
      this.fw.readLineSensor(0, this.settings.thisScanMemory);
    }
  }

  addTrail() {
    const pos = this.phys.axleWorld();
    const last = this.trail[this.trail.length - 1];
    if (!last || Math.hypot(pos.x - last.x, pos.y - last.y) > 8) {
      this.trail.push({
        x: pos.x,
        y: pos.y,
        slip: Math.max(this.phys.gripUseL, this.phys.gripUseR),
      });
      if (this.trail.length > 6000) this.trail.splice(0, this.trail.length - 6000);
    }
    return pos;
  }

  coastStep() {
    this.trackCompetition(this.addTrail());
    this.coastMs += 0.25;
    const p = this.phys;
    if (
      (Math.abs(p.u) < 0.002 &&
        Math.abs(p.v) < 0.002 &&
        Math.abs(p.r) < 0.02 &&
        Math.abs(p.wL) < 0.2 &&
        Math.abs(p.wR) < 0.2) ||
      this.coastMs >= 3000
    ) {
      this.coasting = false;
    }
  }

  trackCompetition(pos) {
    if (!this.comp) return;
    const toWorld = ([bx, by]) => this.phys.bodyToWorld(bx, by);
    const sensorWorldPts = SENSOR_LAYOUT.map(({ x, y }) => this.phys.bodyToWorld(x, y));
    this.comp.update(
      sensorWorldPts,
      ROBOT_FOOTPRINT_MM.map(toWorld),
      pos,
      this.timeMs - this.runStartMs
    );
  }

  trackProgress() {
    const pos = this.addTrail();
    this.trackCompetition(pos);
    if (this.comp && this.comp.shortcutAt > 0) {
      const expectedStep = this.comp.reached + 1;
      const skippedTo = this.comp.shortcutAt;
      const missedWaypoints = collectMissedWaypoints(this.comp);
      const msg = `SHORTCUT TERDETEKSI! Robot memotong jalur ke titik #${skippedTo} sebelum melewati titik #${expectedStep}.`;
      this.stop();
      this.finish(msg, { shortcut: true, expectedStep, skippedTo, totalSteps: this.comp.steps.length, missedWaypoints });
      return;
    }
    const b = this.track.bounds;
    if (pos.x < b.minX - 200 || pos.x > b.maxX + 200 || pos.y < b.minY - 200 || pos.y > b.maxY + 200) {
      this.stop();
      this.finish("Keluar dari lintasan");
      return;
    }
    const fin = this.track.finish;
    if (fin) {
      const dx = fin.b.x - fin.a.x;
      const dy = fin.b.y - fin.a.y;
      const lenSq = dx * dx + dy * dy;
      const side = Math.sign(dx * (pos.y - fin.a.y) - dy * (pos.x - fin.a.x));
      // Hitung jarak ke segmen garis finish A-B (berfungsi untuk panjang garis finish berapa pun)
      const tProj = lenSq > 0 ? Math.max(0, Math.min(1, ((pos.x - fin.a.x) * dx + (pos.y - fin.a.y) * dy) / lenSq)) : 0;
      const nearX = fin.a.x + tProj * dx;
      const nearY = fin.a.y + tProj * dy;
      const distToSeg = Math.hypot(pos.x - nearX, pos.y - nearY);
      if (distToSeg < 90 && this.lastSide !== 0 && side !== this.lastSide && this.timeMs - this.lastLapMs > 1500) {
        if (this.comp && this.comp.reached < this.comp.steps.length) {
          const expectedStep = this.comp.reached + 1;
          const totalSteps = this.comp.steps.length;
          const missedWaypoints = collectMissedWaypoints(this.comp);
          const msg = `SHORTCUT TERDETEKSI! Robot mencapai Finish sebelum menyelesaikan urutan jalur (${this.comp.reached}/${totalSteps} titik, belum melewati titik #${expectedStep}).`;
          this.stop();
          this.finish(msg, { shortcut: true, expectedStep, totalSteps, missedWaypoints });
          return;
        }
        this.laps.push(this.timeMs - this.lastLapMs);
        this.lastLapMs = this.timeMs;
      }
      if (side !== 0) this.lastSide = side;
    }
  }

  snapshot() {
    const pos = this.phys.axleWorld();
    return {
      t: this.timeMs / 1000,
      runMs: this.running ? this.timeMs - this.runStartMs : this.finished ? this.finished.timeMs : 0,
      x: pos.x,
      y: pos.y,
      heading: this.phys.heading,
      speed: this.phys.u,
      lateral: this.phys.v,
      yawRate: this.phys.r,
      wheelL: this.phys.wL,
      wheelR: this.phys.wR,
      slipL: this.phys.gripUseL,
      slipR: this.phys.gripUseR,
      sensorBits: this.fw?.sensorBits ?? 0,
      pwmL: this.phys.pwmL,
      pwmR: this.phys.pwmR,
      battery: this.phys.batteryV,
      indexNow: this.fw?.indexNow ?? 0,
      phase: this.fw?.phase ?? "",
      led: this.fw?.led ?? "",
      running: this.running,
      finished: this.finished,
      coasting: this.coasting,
      comp: this.comp ? this.comp.progress() : null,
    };
  }
}

export class Buzzer {
  ctx = null;
  gain = null;
  on = false;

  unlock() {
    if (this.ctx) {
      if (this.ctx.state === "suspended") this.ctx.resume();
      return;
    }
    try {
      const ctx = new AudioContext();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = "square";
      osc.frequency.value = 2700;
      gain.gain.value = 0;
      osc.connect(gain).connect(ctx.destination);
      osc.start();
      this.ctx = ctx;
      this.gain = gain;
    } catch {}
  }

  set(active) {
    if (active !== this.on && this.ctx && this.gain) {
      this.on = active;
      this.gain.gain.setTargetAtTime(0.04 * Number(!!active), this.ctx.currentTime, 0.003);
    }
  }

  close() {
    this.ctx?.close();
    this.ctx = null;
    this.gain = null;
  }
}

function makeIdx(fields) {
  return { ...defaultIndex(), ...fields };
}

function clampInt(val, min, max) {
  const n = Math.trunc(Number(val));
  return Number.isFinite(n) ? Math.max(min, Math.min(max, n)) : min;
}

function normalizeCpPose(pose) {
  if (!pose || typeof pose !== "object") return null;
  const x = Number(pose.x);
  const y = Number(pose.y);
  const heading = Number(pose.heading);
  if (!Number.isFinite(x) || !Number.isFinite(y) || !Number.isFinite(heading)) return null;
  return { x, y, heading };
}

function normalizeCpPoseArray(arr) {
  return Array.from({ length: MAX_NUM_CP }, (_, i) => normalizeCpPose(arr?.[i]));
}

function hasAnyCpPose(arr) {
  return Array.isArray(arr) && arr.some((p, i) => i > 0 && p !== null);
}

/**
 * Normalisasi peta cpPoses agar sifatnya individual per track & per plan:
 *   cpPoses[trackId][planIdx] = [null, poseCP1, ..., poseCP9]
 * Otomatis memigrasikan format lama (cpPoses[trackId] berupa Array global)
 * ke plan aktif (fallbackPlanIdx) agar data lama tidak hilang.
 */
export function normalizeCpPosesMap(rawCpPoses, fallbackPlanIdx = 0) {
  const out = {};
  if (!rawCpPoses || typeof rawCpPoses !== "object") return out;
  const fbPlan = String(clampInt(fallbackPlanIdx, 0, NUM_PLANS - 1));

  for (const [trackId, entry] of Object.entries(rawCpPoses)) {
    if (!trackId || !entry || typeof entry !== "object") continue;
    if (Array.isArray(entry)) {
      const arr = normalizeCpPoseArray(entry);
      if (hasAnyCpPose(arr)) {
        out[trackId] = { [fbPlan]: arr };
      }
      continue;
    }

    const perPlan = {};
    for (const [planKey, planArr] of Object.entries(entry)) {
      if (!/^\d+$/.test(planKey)) continue;
      const pIdx = Number(planKey);
      if (pIdx < 0 || pIdx >= NUM_PLANS || !Array.isArray(planArr)) continue;
      const arr = normalizeCpPoseArray(planArr);
      if (hasAnyCpPose(arr)) {
        perPlan[String(pIdx)] = arr;
      }
    }
    if (Object.keys(perPlan).length > 0) {
      out[trackId] = perPlan;
    }
  }
  return out;
}

export function getPlanCpPoses(state, trackId = state?.trackId, planIdx = state?.activePlan ?? 0) {
  if (!state?.cpPoses || !trackId) return [];
  const trackEntry = state.cpPoses[trackId];
  if (!trackEntry || typeof trackEntry !== "object") return [];
  if (Array.isArray(trackEntry)) {
    return trackEntry;
  }
  const key = String(clampInt(planIdx, 0, NUM_PLANS - 1));
  return Array.isArray(trackEntry[key]) ? trackEntry[key] : [];
}

export function setPlanCpPose(state, trackId, planIdx, cp, pose) {
  const prevAll = state?.cpPoses && typeof state.cpPoses === "object" ? state.cpPoses : {};
  if (!trackId || cp <= 0 || cp >= MAX_NUM_CP) return prevAll;
  const key = String(clampInt(planIdx, 0, NUM_PLANS - 1));
  const existingTrack = prevAll[trackId];
  const nextTrack =
    existingTrack && typeof existingTrack === "object" && !Array.isArray(existingTrack)
      ? { ...existingTrack }
      : {};
  const nextArr = normalizeCpPoseArray(nextTrack[key]);
  nextArr[cp] = normalizeCpPose(pose);

  if (hasAnyCpPose(nextArr)) {
    nextTrack[key] = nextArr;
  } else {
    delete nextTrack[key];
  }

  const nextAll = { ...prevAll };
  if (Object.keys(nextTrack).length > 0) {
    nextAll[trackId] = nextTrack;
  } else {
    delete nextAll[trackId];
  }
  return nextAll;
}

export function clearPlanCpPoses(state, planIdx, trackId = null) {
  const prevAll = state?.cpPoses && typeof state.cpPoses === "object" ? state.cpPoses : {};
  const key = String(clampInt(planIdx, 0, NUM_PLANS - 1));
  const nextAll = { ...prevAll };
  const trackIds = trackId ? [trackId] : Object.keys(prevAll);

  for (const tid of trackIds) {
    const entry = prevAll[tid];
    if (!entry || typeof entry !== "object") continue;
    if (Array.isArray(entry)) {
      delete nextAll[tid];
      continue;
    }
    if (key in entry) {
      const nextTrack = { ...entry };
      delete nextTrack[key];
      if (Object.keys(nextTrack).length > 0) {
        nextAll[tid] = nextTrack;
      } else {
        delete nextAll[tid];
      }
    }
  }
  return nextAll;
}

export function createDefaultState() {
  const plans = Array.from({ length: 9 }, (_, i) => emptyPlan(i + 1));

  plans[0].settings = { ...plans[0].settings, planName: "Oval ikut garis", stopAtIndex: 0, stopAtStep: 1, defaultSpeed: 90 };
  plans[0].indexes[0] = makeIdx({ sensor_type: 0, D: 0, L: 0, R: 0, TA: 5510, mode_TA: 3 });

  plans[2].settings = { ...plans[2].settings, planName: "Siku & persimpangan", stopAtIndex: 4, stopAtStep: 0, defaultSpeed: 60 };
  plans[2].indexes[0] = makeIdx({ sensor_type: 0, D: 0, L: 0, R: 0 });
  plans[2].indexes[1] = makeIdx({ sensor_value: 8, ACT: 2, D: 130, mode_delay: 2, L: 150, R: -100, TA: 430, mode_TA: 2 });
  plans[2].indexes[2] = makeIdx({ sensor_value: 15, ACT: 1, D: 165, mode_delay: 3, L: -100, R: 150, TA: 750, mode_TA: 2 });
  plans[2].indexes[3] = makeIdx({ sensor_value: 15, ACT: 1, D: 141, mode_delay: 3, L: -100, R: 150, SA: 110, TA: 490, mode_TA: 3 });
  plans[2].indexes[4] = makeIdx({ sensor_value: 5, D: 90, mode_delay: 2 });
  plans[2].indexes.slice(0, 5).forEach((row) => { row.PID_NUM = 1; });

  plans[3].settings = { ...plans[3].settings, planName: "Ganti warna garis", stopAtIndex: 2, stopAtStep: 1, defaultSpeed: 80 };
  plans[3].indexes[0] = makeIdx({ sensor_type: 0, D: 50, L: 0, R: 0, TA: 740 });
  plans[3].indexes[1] = makeIdx({ sensor_value: 14, ACT: 1, D: 120, mode_delay: 3, L: 0, R: 150, SA: 100, SB: 100, TA: 260, TB: 99999, line_color: 1, SB_MODE: 1 });
  plans[3].indexes[2] = makeIdx({ sensor_value: 4, D: 30, L: 90, R: 90, SA: 120, TA: 1160, PID_NUM: 3 });

  plans[5].settings = { ...plans[5].settings, planName: "KRPY", stopAtIndex: 7, stopAtStep: 1, defaultSpeed: 60 };
  plans[5].indexes[0] = makeIdx({ sensor_type: 0, TA: 189 });
  plans[5].indexes[1] = makeIdx({ sensor_type: 0, sensor_value: 9, ACT: 2, D: 110, L: 150, R: -50, TA: 110 });
  plans[5].indexes[2] = makeIdx({ sensor_type: 0, ACT: 1, D: 131, L: 0, R: 150, TA: 80 });
  plans[5].indexes[3] = makeIdx({ sensor_type: 0, ACT: 2, D: 125, L: 150, R: 0, TA: 105 });
  plans[5].indexes[4] = makeIdx({ sensor_type: 0, ACT: 1, L: -40, R: 150, SA: 70, TA: 170, PID_NUM: 1 });
  plans[5].indexes[5] = makeIdx({ sensor_value: 4, ACT: 1, D: 90, L: 0, R: 150, SA: 100, TA: 230 });
  plans[5].indexes[6] = makeIdx({ sensor_value: 9, ACT: 2, D: 100, L: 150, R: -100, SA: 130, TA: 150, PID_NUM: 4 });
  plans[5].indexes[7] = makeIdx({ sensor_type: 0, ACT: 1, D: 200, L: 40, R: 250, SA: 100, TA: 270, PID_NUM: 4 });

  return {
    version: 10,
    trackId: "krpy",
    startId: "red",
    activePlan: 5,
    plans,
    settings: defaultRobotSettings(),
    physics: defaultPhysics(),
    cpPoses: {},
  };
}

export function parseSavedState(raw, availableTracks = TRACKS) {
  try {
    const data = typeof raw === "string" ? JSON.parse(raw) : raw;
    if (!data || typeof data !== "object") return createDefaultState();
    const def = createDefaultState();
    const validTrack = availableTracks.some((t) => t.id === data.trackId);
    const activePlan = clampInt(data.activePlan ?? def.activePlan, 0, NUM_PLANS - 1);
    return {
      ...def,
      ...data,
      version: 10,
      trackId: validTrack ? data.trackId : (availableTracks[0]?.id ?? def.trackId),
      startId: data.startId || "red",
      activePlan,
      settings: { ...def.settings, ...(data.settings || {}) },
      physics: { ...def.physics, ...(data.physics || {}) },
      cpPoses: normalizeCpPosesMap(data.cpPoses, activePlan),
      plans: Array.from({ length: 9 }, (_, i) => {
        const src = data.plans?.[i];
        const base = def.plans[i];
        return {
          settings: {
            ...base.settings,
            ...(src?.settings || {}),
            planName: String(src?.settings?.planName ?? base.settings.planName).slice(0, PLAN_NAME_MAX),
            selectedCp: clampInt(src?.settings?.selectedCp, 0, MAX_NUM_CP - 1),
            inverseStatus: Number(!!src?.settings?.inverseStatus),
            cpIndex: Array.from({ length: MAX_NUM_CP }, (__, c) =>
              clampInt(src?.settings?.cpIndex?.[c], 0, INDEX_PER_PLAN - 1)
            ),
          },
          indexes: Array.from({ length: INDEX_PER_PLAN }, (__, idx) => ({
            ...defaultIndex(),
            ...(src?.indexes?.[idx] || {}),
          })),
          cpActions: Array.from({ length: MAX_NUM_CP }, (__, c) => ({
            ...defaultCpAction(),
            ...(src?.cpActions?.[c] || {}),
            sensor_type: 0,
          })),
        };
      }),
    };
  } catch {
    return createDefaultState();
  }
}
