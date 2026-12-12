/**
 * Ichibot Simulator — Hardware Spec (Ultimate 5 Max), Firmware & LQR/PID Solver
 */
function __runFactory(factory, deps = {}) {
  const exportsObj = {};
  const ctx = {
    i(id) {
      if (!(id in deps)) throw new Error("Missing internal engine dependency: " + id);
      return deps[id];
    },
    s(list) {
      for (let i = 0; i < list.length; ) {
        const name = list[i];
        const val = list[i + 1];
        if (val === 0) {
          exportsObj[name] = list[i + 2];
          i += 3;
        } else if (typeof val === "function") {
          Object.defineProperty(exportsObj, name, { enumerable: true, get: val });
          i += 2;
        } else {
          exportsObj[name] = val;
          i += 2;
        }
      }
    },
  };
  factory(ctx);
  return exportsObj;
}

const _mod = __runFactory(t => {
  "use strict";
  let e = [0, 1, 2, 3],
    s = [{
      x: 103.8,
      y: -61.8
    }, {
      x: 121.1,
      y: -57
    }, {
      x: 134.7,
      y: -46.2
    }, {
      x: 142.8,
      y: -35.3
    }, {
      x: 142.8,
      y: -24.4
    }, {
      x: 142.8,
      y: -14.25
    }, {
      x: 142.8,
      y: -4.75
    }, {
      x: 142.8,
      y: 4.75
    }, {
      x: 142.8,
      y: 14.25
    }, {
      x: 142.8,
      y: 24.4
    }, {
      x: 142.8,
      y: 35.3
    }, {
      x: 134.7,
      y: 46.2
    }, {
      x: 121.1,
      y: 57
    }, {
      x: 103.8,
      y: 61.8
    }],
    i = {
      src: "/simulator/img/ultimate5-top.png",
      width: 1084,
      height: 1034,
      axleX: 542,
      axleY: 886.5,
      pxPerMm: 5.524
    },
    r = [
      [542, 0],
      [650, 31],
      [671, 41],
      [693, 31],
      [734, 45],
      [763, 60],
      [846, 150],
      [881, 188],
      [889, 230],
      [900, 300],
      [915, 392],
      [908, 392],
      [848, 298],
      [855, 262],
      [831, 230],
      [796, 195],
      [755, 158],
      [743, 149],
      [695, 149],
      [684, 153],
      [638, 153],
      [616, 168],
      [610, 182],
      [610, 480],
      [475, 480],
      [475, 182],
      [469, 168],
      [447, 153],
      [401, 153],
      [390, 149],
      [342, 149],
      [330, 158],
      [289, 195],
      [254, 230],
      [230, 262],
      [237, 298],
      [177, 392],
      [170, 392],
      [185, 300],
      [196, 230],
      [204, 188],
      [239, 150],
      [322, 60],
      [351, 45],
      [392, 31],
      [414, 41],
      [435, 31]
    ],
    n = r.map(([t, e]) => [(i.axleY - e) / i.pxPerMm, (i.axleX - t) / i.pxPerMm]);

  function h() {
    return {
      sensor_type: 1,
      sensor_value: 0,
      ACT: 0,
      D: 100,
      B: 0,
      mode_delay: 0,
      L: 50,
      R: 50,
      fan_status: 0,
      gripper_status: 0,
      SA: 90,
      SB: 10,
      TA: 0,
      TB: 0,
      line_color: 0,
      mode_TA: 0,
      mode_TB: 0,
      SB_MODE: 0,
      RUN_MODE: 0,
      PID_NUM: 2,
      NUM_CAL: 0
    }
  }

  function a() {
    return {
      ...h(),
      sensor_type: 0,
      ACT: 0,
      L: 30,
      R: 30,
      D: 150
    }
  }

  function l(t) {
    let e = Array.from({
      length: 151
    }, () => h());
    return e[0].sensor_type = 0, {
      settings: {
        planName: `Plan ${t}`,
        stopAtIndex: 150,
        stopAtStep: 0,
        defaultSpeed: 60,
        selectedCp: 0,
        cpIndex: Array(10).fill(0),
        inverseStatus: 0
      },
      indexes: e,
      cpActions: Array.from({
        length: 10
      }, () => a())
    }
  }
  let o = [122, 276, 490, 766, 1322],
    c = [740, 3135, 7150, 12785, 20020],
    d = [4, 6, 8, 10, 13],
    u = [4, 6, 10, 16, 18],
    p = [10, 20, 30, 40, 50],
    m = [230, 255, 255, 255, 255],
    M = [100, 150, 170, 200, 255];

  function f() {
    let t = {
      runControl: 0,
      lqr: o.map((t, e) => ({
        Q0: 0,
        Q1: t,
        Q2: c[e],
        R: 10,
        Tf: 0,
        Max: m[e],
        Min: M[e],
        DT: 2
      })),
      pid: d.map((t, e) => ({
        Kp: t,
        Ki: u[e],
        Kd: p[e],
        Max: m[e],
        Min: M[e],
        DT: 2
      })),
      lostLine: 300,
      throttleMode: 2,
      enableRpm: !0,
      rpmMultiplierX10: 11,
      encoderPpr: 192,
      wheelDiameterMm: 38,
      wheelbaseMm: 168,
      displayMode: 1,
      botName: "ICHIBOT ULTIMATE 5 MAX",
      speedCalibrate: 40,
      sensorSensitivity: 18,
      thisScanMemory: 0,
      buzzerEnable: !0,
      mirrorRanges: Array.from({
        length: 5
      }, (t, e) => ({
        enabled: +(0 === e),
        start: 0,
        end: 150 * (0 === e)
      })),
      calMin: S(100),
      calMax: S(4e3),
      limBlack: S(0),
      limWhite: S(0)
    };
    for (let e = 0; e < x; e++) R(t, e);
    for (let e = 0; e < 14; e++) t.calMin[e][0] = Math.trunc(23 * C[e] / 10), t.calMax[e][0] = Math.trunc(9 * L[e] / 10);
    return R(t, 0), t
  }
  let x = 5;

  function S(t) {
    return Array.from({
      length: 14
    }, () => Array.from({
      length: x
    }, () => t))
  }

  function R(t, e) {
    for (let s = 0; s < 14; s++) {
      let i = t.calMin[s][e],
        r = t.calMax[s][e] - i;
      t.limBlack[s][e] = Math.trunc(r * (100 - t.sensorSensitivity) / 100) + i, t.limWhite[s][e] = Math.trunc(r * t.sensorSensitivity / 100) + i
    }
  }
  let T = t => {
      let e = 43758.5453 * Math.sin(12.9898 * t + 78.233);
      return e - Math.floor(e)
    },
    C = Array.from({
      length: 14
    }, (t, e) => Math.round(300 + 180 * T(e))),
    L = Array.from({
      length: 14
    }, (t, e) => Math.round(2700 + 700 * T(e + 31)));

  function I() {
    return {
      massKg: .39,
      batteryV: 12,
      batteryRintOhm: .15,
      motorStallTorqueKgCm: .8,
      motorNoLoadRpm: 2856,
      motorRatedV: 12.6,
      gearLossTorqueKgCm: .1,
      gearEfficiency: .5,
      tireMu: 1.3,
      tireSlipMs: .02,
      skidMu: .15,
      driveWeightShare: .75,
      sensorNoise: .04,
      comOffsetMm: 30,
      loopPeriodMs: .5,
      runVariation: 1
    }
  }

  function A(t, e, s, i) {
    i < 1 && (i = 1), t = Math.max(0, t), e = Math.max(0, e), s = Math.max(0, s);
    let r = Math.sqrt(t * i),
      n = Math.sqrt(i * e),
      h = 0;
    for (let t = 0; t < 32; t++) n = Math.sqrt(2 * r * (h = Math.sqrt(2 * i * n + i * s)) + i * e);
    return {
      k0: r / i,
      k1: n / i,
      k2: h / i
    }
  }
  t.s(["DEFAULT_ACTION", 0, {
    0: {
      L: 50,
      R: 50,
      D: 90
    },
    1: {
      L: -100,
      R: 150,
      D: 90
    },
    2: {
      L: 150,
      R: -100,
      D: 90
    },
    3: {
      L: -50,
      R: -50,
      D: 90
    },
    4: {
      L: 0,
      R: 0,
      D: 100
    }
  }, "INDEX_PER_PLAN", 0, 151, "LSM", 0, [2, 1, 1, 1, 1, 1, 0, 0, 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 1, 1, 2, 2, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], "MAX_COPY_RANGE", 0, 5, "MAX_NUM_CP", 0, 10, "MAX_SENSOR_DETECT_REPEAT", 0, 3, "NUM_PID", 0, 5, "NUM_PLANS", 0, 9, "NUM_SENSOR", 0, 14, "PLAN_NAME_MAX", 0, 20, "ROBOT_SPRITE", 0, i, "RPM_INTERVAL_DEFAULT_MS", 0, 5, "RPM_KI", 0, 15.5, "RPM_KP", 0, 1.76, "SENSOR_ADC_BLACK", 0, L, "SENSOR_ADC_WHITE", 0, C, "SENSOR_BOARD", 0, n, "SENSOR_BOARD_PX", 0, r, "SENSOR_LAYOUT", 0, s, "SENSOR_MODE", 0, [1560, 8193, 12291, 14343, 15375, 15903, 1, 3, 7, 31, 483, 966, 972, 8192, 12288, 14336, 15872, 12768, 6384, 3312, 16383, 0, 16383, 1, 2, 4, 8, 16, 32, 64, 128, 256, 512, 1024, 2048, 4096, 8192], "THROTTLE_ITER_PER_STEP", 0, 2, "THROTTLE_START_MIN", 0, 40, "THROTTLE_START_PERCENT", 0, 50, "THROTTLE_STEPS", 0, e, "THROTTLE_TEXT", 0, ["Off", "Slow", "Medium", "Fast"], "TIMER_DELAY_MULTIPLY", 0, 2, "applyLimits", () => R, "defaultCpAction", () => a, "defaultIndex", () => h, "defaultPhysics", () => I, "defaultRobotSettings", () => f, "emptyPlan", () => l], 776710);
  class g {
    phys;
    track;
    plans;
    s;
    p;
    clock;
    rand;
    phase;
    led;
    indexNow;
    activePlan;
    lostLine;
    exitRequested;
    sensorBits;
    buzzer;
    buzzerCount;
    rpmArmed;
    cmdL;
    cmdR;
    refL;
    refR;
    rpmInterval;
    rpmLast;
    rpmLastRawL;
    rpmLastRawR;
    rpmSumL;
    rpmSumR;
    lastProcess;
    errPos;
    maskShift;
    lostLineSince;
    lqrIntegral;
    lqrEdot;
    lqrPrev;
    lqrHavePrev;
    pidLastError;
    pidSum;
    cntrDetect;
    detectLastHit;
    encZeroL;
    encZeroR;
    prevCountL;
    prevCountR;
    odoTheta;
    odoPath;
    lastGripper;
    jumpPlan;
    jumpIndex;
    constructor(t, e, s, i, r, n, h) {
      this.phys = t, this.track = e, this.plans = s, this.s = i, this.p = r, this.clock = n, this.rand = h, this.phase = "Siap", this.led = "#000000", this.indexNow = 0, this.activePlan = 0, this.lostLine = !1, this.exitRequested = !1, this.sensorBits = 0, this.buzzer = !1, this.buzzerCount = 0, this.rpmArmed = !1, this.cmdL = 0, this.cmdR = 0, this.refL = 0, this.refR = 0, this.rpmInterval = 5, this.rpmLast = 0, this.rpmLastRawL = 0, this.rpmLastRawR = 0, this.rpmSumL = 0, this.rpmSumR = 0, this.lastProcess = 0, this.errPos = 0, this.maskShift = 0, this.lostLineSince = 0, this.lqrIntegral = 0, this.lqrEdot = 0, this.lqrPrev = 0, this.lqrHavePrev = !1, this.pidLastError = 0, this.pidSum = 0, this.cntrDetect = 3, this.detectLastHit = 0, this.encZeroL = 0, this.encZeroR = 0, this.prevCountL = 0, this.prevCountR = 0, this.odoTheta = 0, this.odoPath = 0, this.lastGripper = 0, this.jumpPlan = -1, this.jumpIndex = -1, this.lastAdc = Array.from({
        length: 14
      }, () => 0), this.task = {
        step: 0,
        total: 3,
        label: "",
        remainMs: 0,
        phaseMs: 1,
        done: !1,
        finished: !0
      }, this.calMinSample = [], this.calMaxSample = []
    }
    millis() {
      return Math.floor(this.clock())
    }
    get loop() {
      return this.p.loopPeriodMs
    }
    get exitRun() {
      return this.exitRequested || this.lostLine
    }
    rawL() {
      return Math.floor(this.phys.angL / (2 * Math.PI) * this.s.encoderPpr)
    }
    rawR() {
      return Math.floor(this.phys.angR / (2 * Math.PI) * this.s.encoderPpr)
    }
    encL() {
      return this.rawL() - this.encZeroL
    }
    encR() {
      return this.rawR() - this.encZeroR
    }
    ticksToDistance(t) {
      return t / this.s.encoderPpr * Math.PI * (this.s.wheelDiameterMm / 1e3)
    }
    resetEncoders() {
      this.encZeroL = this.rawL(), this.encZeroR = this.rawR(), this.rpmResync()
    }
    resetOdometry() {
      this.prevCountL = this.encL(), this.prevCountR = this.encR(), this.odoTheta = 0, this.odoPath = 0
    }
    updateOdometry() {
      let t = this.encL(),
        e = this.encR(),
        s = this.ticksToDistance(t - this.prevCountL),
        i = this.ticksToDistance(e - this.prevCountR);
      this.prevCountL = t, this.prevCountR = e;
      let r = .5 * (i + s),
        n = (i - s) / (this.s.wheelbaseMm / 1e3);
      this.odoPath += Math.abs(r) * Math.sign(r || 1), this.odoTheta += n
    }
    odoThetaDeg() {
      return -(180 * this.odoTheta) / Math.PI
    }
    odoPathMm() {
      return 1e3 * this.odoPath
    }
    encDistMm(t) {
      return 1e3 * this.ticksToDistance(t ? this.encL() : this.encR())
    }
    readAdc() {
      let t = [];
      for (let e = 0; e < 14; e++) {
        let i = s[e],
          r = this.phys.bodyToWorld(i.x, i.y),
          n = (.92 - this.track.reflectance(r.x, r.y)) / .86,
          h = C[e] + (L[e] - C[e]) * n + (this.rand() - .5) * 2 * this.p.sensorNoise * 3e3;
        t.push(Math.max(0, Math.min(4095, Math.round(h))))
      }
      return this.lastAdc = t, t
    }
    lastAdc;
    readLineSensor(t, e = 0) {
      let s = this.readAdc(),
        i = this.s;
      e = Math.max(0, Math.min(4, e));
      let r = 0;
      for (let n = 0; n < 14; n++)
        if (0 === t) {
          let t = i.limBlack[n][e];
          s[n] > t && t < i.calMax[n][e] && (r |= 1 << n)
        } else {
          let t = i.limWhite[n][e];
          s[n] < t && t > i.calMin[n][e] && (r |= 1 << n)
        } return this.sensorBits = r, r
    }
    setMotor(t, e) {
      if (t = Math.trunc(t), e = Math.trunc(e), this.rpmActive()) {
        let s = this.s.rpmMultiplierX10 / 10 || 1;
        this.cmdL = t, this.cmdR = e, this.refL = t * s, this.refR = e * s;
        return
      }
      this.phys.setPwm(t, e)
    }
    rpmActive() {
      return this.rpmArmed && this.s.enableRpm
    }
    rpmResync() {
      this.rpmLastRawL = this.rawL(), this.rpmLastRawR = this.rawR(), this.rpmSumL = 0, this.rpmSumR = 0
    }
    rpmEnable() {
      this.rpmInterval = 5, this.rpmResync(), this.cmdL = this.cmdR = 0, this.refL = this.refR = 0, this.rpmArmed = !0, this.rpmLast = this.millis()
    }
    rpmDisable() {
      this.rpmArmed && (this.rpmArmed = !1, this.phys.setPwm(0, 0))
    }
    rpmSetInterval(t) {
      this.rpmInterval = Math.max(1, Math.min(1e3, t))
    }
    rpmWheel(t, e, s, i) {
      let r = e ? this.rpmLastRawL : this.rpmLastRawR;
      e ? this.rpmLastRawL = t : this.rpmLastRawR = t;
      let n = (t - r) / this.s.encoderPpr / i / Math.PI * 30;
      if (0 === s) return e ? this.rpmSumL = 0 : this.rpmSumR = 0, 0;
      let h = s - n,
        a = (e ? this.rpmSumL : this.rpmSumR) + h * i;
      return a = Math.max(-16.451612903225808, Math.min(16.451612903225808, a)), e ? this.rpmSumL = a : this.rpmSumR = a, Math.max(-255, Math.min(255, 1.76 * h + 15.5 * a))
    }
    rpmTick() {
      if (!this.rpmActive()) {
        this.rpmLastRawL = this.rawL(), this.rpmLastRawR = this.rawR(), this.rpmSumL = this.rpmSumR = 0, this.rpmLast = this.millis();
        return
      }
      let t = this.millis();
      if (t - this.rpmLast >= this.rpmInterval) {
        let e = (t - this.rpmLast) / 1e3;
        this.rpmLast = t;
        let s = this.rpmWheel(this.rawL(), !0, this.refL, e),
          i = this.rpmWheel(this.rawR(), !1, this.refR, e);
        this.phys.setPwm(s, i)
      }
    }
    controlReset() {
      this.lqrIntegral = 0, this.lqrEdot = 0, this.lqrPrev = 0, this.lqrHavePrev = !1, this.pidLastError = 0, this.pidSum = 0
    }
    lqrStep(t, e, s, i) {
      let r = A(t.Q0, t.Q1, t.Q2, t.R);
      s <= 0 && (s = 1e-4), this.lqrHavePrev || (this.lqrPrev = e, this.lqrHavePrev = !0);
      let n = (e - this.lqrPrev) / s;
      this.lqrPrev = e;
      let h = t.Tf / 1e3;
      if (h <= 0 ? this.lqrEdot = n : this.lqrEdot += s / (s + h) * (n - this.lqrEdot), r.k0 > 0)
        if (i) this.lqrIntegral = 0;
        else {
          this.lqrIntegral += e * s;
          let i = .5 * t.Max / r.k0;
          this.lqrIntegral = Math.max(-i, Math.min(i, this.lqrIntegral))
        }
      else this.lqrIntegral = 0;
      return r.k0 * this.lqrIntegral + r.k1 * e + r.k2 * this.lqrEdot
    }
    followLine(t, e, s) {
      let i, r, n;
      if (this.lostLine) return void this.setMotor(0, 0);
      s >= 5 && (s = 0);
      let h = 1 === this.s.runControl,
        a = this.s.lqr[s],
        l = this.s.pid[s],
        o = h ? l.DT : a.DT;
      this.rpmSetInterval(o);
      let c = this.sensorBits,
        d = this.millis();
      if (d - this.lastProcess <= o) return;
      let u = (d - this.lastProcess) / 1e3;
      this.lastProcess = d;
      let p = h ? l.Min : a.Min,
        m = h ? l.Max : a.Max,
        M = t => this.sensorBits >> t & 1;
      if (0 === e) {
        for (let [t, e, s] of [
            [7, 6, 0],
            [6, -1, -1],
            [7, -1, 1],
            [6, 5, -2],
            [7, 8, 2],
            [5, -1, -3],
            [8, -1, 3],
            [5, 4, -4],
            [8, 9, 4],
            [4, -1, -5],
            [9, -1, 5],
            [4, 3, -6],
            [9, 10, 6],
            [3, -1, -7],
            [10, -1, 7],
            [3, 2, -8],
            [10, 11, 8],
            [2, -1, -9],
            [11, -1, 9],
            [2, 1, -10],
            [11, 12, 10],
            [1, -1, -11],
            [12, -1, 11],
            [1, 0, -12],
            [12, 13, 12],
            [0, -1, -16],
            [13, -1, 16]
          ])
          if (M(t) && (e < 0 || M(e))) {
            this.errPos = s;
            break
          } this.maskShift = 0
      }
      if (1 === e || 2 === e) {
        let t = 1 === e;
        for (let [e, s, i] of(c &= t ? 16383 << this.maskShift & 16383 : 16383 >> this.maskShift, t ? [
            [8192, 13, 11],
            [4096, 10, 10],
            [2048, 8, 9],
            [1024, 6, 8],
            [512, 4, 7],
            [256, 2, 0],
            [-1, 0, 0],
            [128, 1, 0],
            [64, -1, 0],
            [32, -2, 0],
            [16, -4, 0],
            [8, -6, 0],
            [4, -8, 0],
            [2, -10, 0],
            [1, -13, 0]
          ] : [
            [1, -13, 11],
            [2, -10, 10],
            [4, -8, 9],
            [8, -6, 8],
            [16, -4, 7],
            [32, -2, 0],
            [-1, 0, 0],
            [64, -1, 0],
            [128, 1, 0],
            [256, 2, 0],
            [512, 4, 0],
            [1024, 6, 0],
            [2048, 8, 0],
            [4096, 10, 0],
            [8192, 13, 0]
          ]))
          if (-1 === e ? (64 & c) != 0 && (128 & c) != 0 : (c & e) != 0) {
            this.errPos = s, this.maskShift = i;
            break
          } 0 === c && this.errPos < 8 && this.errPos > -8 && (this.errPos = t ? -13 : 13, this.maskShift = 0)
      }
      if (this.s.lostLine > 0)
        if (0 === this.sensorBits) {
          if (0 === this.lostLineSince) this.lostLineSince = d;
          else if (d - this.lostLineSince >= this.s.lostLine) {
            this.setMotor(0, 0), this.lostLine = !0;
            return
          }
        } else this.lostLineSince = 0;
      if (h) {
        let t = this.errPos * l.Kp,
          e = (this.errPos - this.pidLastError) * l.Kd / u,
          s = 0;
        192 & c ? this.pidSum = 0 : (this.pidSum += this.errPos * u, s = this.pidSum * l.Ki), this.pidLastError = this.errPos, i = t + s + e
      } else i = this.lqrStep(a, this.errPos, u, (480 & c) != 0);
      i >= 0 ? (r = t - 1.7 * i, n = t + i) : (r = t - i, n = t + 1.7 * i), r = Math.max(-p, Math.min(m, r)), n = Math.max(-p, Math.min(m, n)), this.setMotor(r, n)
    }
    detectRaw(t, e) {
      if (0 === t.sensor_type) return 2;
      if (1 !== t.sensor_type) return 0;
      switch (t.sensor_value) {
        case 0:
          return +(13107 === e);
        case 1:
          return 10 * ((8192 & e) != 0 && (1 & e) != 0);
        case 2:
          return 11 * ((12288 & e) != 0 && (3 & e) != 0);
        case 3:
          return 12 * ((14336 & e) != 0 && (7 & e) != 0);
        case 4:
          return 13 * ((15360 & e) != 0 && (15 & e) != 0);
        case 5:
          return 14 * ((15872 & e) != 0 && (31 & e) != 0);
        case 6:
          return 15 * ((1 & e) != 0);
        case 7:
          return 16 * ((3 & e) != 0);
        case 8:
          return 17 * ((7 & e) != 0);
        case 9:
          return 18 * ((31 & e) != 0);
        case 10:
          return 19 * ((3 & e) != 0 && (480 & e) != 0);
        case 11:
          return 20 * ((6 & e) != 0 && (960 & e) != 0);
        case 12:
          return 21 * ((12 & e) != 0 && (960 & e) != 0);
        case 13:
          return 22 * ((12288 & e) != 0);
        case 14:
          return 23 * ((12288 & e) != 0);
        case 15:
          return 24 * ((14336 & e) != 0);
        case 16:
          return 25 * ((15872 & e) != 0);
        case 17:
          return 26 * ((12288 & e) != 0 && (480 & e) != 0);
        case 18:
          return 27 * ((240 & e) != 0 && (6144 & e) != 0);
        case 19:
          return 28 * ((240 & e) != 0 && (3072 & e) != 0);
        case 20:
          return 29 * (16383 === e);
        case 21:
          return 30 * (0 === e);
        case 22:
          return 31 * ((16383 & e) != 0);
        default:
          if (t.sensor_value >= 23 && t.sensor_value <= 36) return (e & 1 << t.sensor_value - 23) != 0 ? t.sensor_value + 9 : 0;
          return 0
      }
    }
    detectNext(t, e) {
      let s = this.detectRaw(t, e);
      return 0 === s ? (this.detectLastHit = 0, this.cntrDetect = 3, 0) : 1 !== t.sensor_type ? s : (s !== this.detectLastHit && (this.detectLastHit = s, this.cntrDetect = 3), --this.cntrDetect > 0) ? 0 : (this.cntrDetect = 3, this.detectLastHit = 0, s)
    }* waitMs(t) {
      let e = this.clock();
      for (; this.clock() - e < t && !this.exitRun;) yield Math.min(1, t - (this.clock() - e))
    }* action(t, s) {
      let i = 0,
        r = s.settings;
      if (5 === t.ACT) return this.jumpPlan = Math.max(0, Math.min(8, t.L)), this.jumpIndex = Math.max(0, Math.min(150, t.R)), i;
      this.phys.gripNoiseActive = !0, this.buzzer = !0, this.buzzerCount++, 0 !== t.B && (this.phase = "Rem", this.setMotor(-r.defaultSpeed, -r.defaultSpeed), yield* this.waitMs(t.B)), this.resetEncoders(), this.resetOdometry(), this.rpmSetInterval(5);
      let n = 0 === r.stopAtStep && this.indexNow >= r.stopAtIndex,
        h = this.indexNow + 1 < 151;
      if (this.setMotor(t.L, t.R), t.D > 0) {
        this.phase = "Aksi", this.led = "action";
        let e = this.millis();
        for (; !this.exitRun;) {
          if (0 === t.mode_delay) {
            if (this.millis() - e >= t.D) break
          } else if (this.updateOdometry(), 1 === t.mode_delay && Math.abs(this.odoThetaDeg()) >= Math.abs(t.D) || 2 === t.mode_delay && Math.abs(this.encDistMm(!0)) >= Math.abs(t.D) || 3 === t.mode_delay && Math.abs(this.encDistMm(!1)) >= Math.abs(t.D)) break;
          yield this.loop
        }
        let i = h && 0 === s.indexes[this.indexNow + 1].sensor_type && 0 === t.TA && 0 === t.TB;
        if (!n && !i && 0 !== t.L && 0 !== t.R)
          for (this.phase = "Cari garis"; !this.exitRun;) {
            this.setMotor(.8 * t.L, .8 * t.R);
            let e = this.readLineSensor(t.line_color, t.NUM_CAL);
            if (t.L < t.R ? e &= 8176 : t.L > t.R && (e &= 1022), e) break;
            yield this.loop
          }
      }
      if (this.buzzer = !1, this.led = "#000000", this.phys.gripNoiseActive = !1, n) return this.setMotor(0, 0), i;
      if (t.gripper_status <= 6 && t.gripper_status !== this.lastGripper && (this.setMotor(0, 0), this.phase = "Gripper", this.led = "action", yield* this.waitMs(700), this.lastGripper = t.gripper_status, this.led = "#000000"), t.fan_status >= 1 && t.fan_status <= 9 && (this.setMotor(0, 0), this.phase = "Kipas", this.led = "action", yield* this.waitMs(1e3 * t.fan_status), this.led = "#000000"), this.resetEncoders(), this.resetOdometry(), t.TA > 0) {
        this.phase = "Speed A", this.led = "sa", this.lostLineSince = 0, this.maskShift = 0, this.errPos = 0, this.controlReset();
        let s = e[this.s.throttleMode] ?? 0,
          i = t.SA;
        s > 0 && ((i = Math.trunc(50 * t.SA / 100)) < 40 && (i = 40), i > t.SA && (i = t.SA));
        let r = 0,
          n = () => {
            s <= 0 || ++r < 2 || (r = 0, i = Math.min(t.SA, i + s))
          },
          h = this.millis();
        for (; !this.exitRun;) {
          if (0 === t.mode_TA) {
            if (this.millis() - h >= 2 * t.TA) break
          } else this.updateOdometry();
          if (n(), this.readLineSensor(t.line_color, t.NUM_CAL), this.followLine(i, t.RUN_MODE, t.PID_NUM), 1 === t.mode_TA && Math.abs(this.odoPathMm()) >= Math.abs(t.TA) || 2 === t.mode_TA && Math.abs(this.encDistMm(!0)) >= Math.abs(t.TA) || 3 === t.mode_TA && Math.abs(this.encDistMm(!1)) >= Math.abs(t.TA)) break;
          yield this.loop
        }
      }
      if (this.led = "#000000", 1 === r.stopAtStep && this.indexNow >= r.stopAtIndex) return this.setMotor(0, 0), i;
      if (t.TB > 0 && !this.lostLine) {
        this.phase = "Speed B", this.led = "sb", this.lostLineSince = 0, this.maskShift = 0, this.errPos = 0, this.controlReset(), 0 !== t.mode_TB && (this.resetEncoders(), this.resetOdometry());
        let e = this.millis();
        for (; !this.exitRun;) {
          if (0 === t.mode_TB) {
            if (this.millis() - e >= 2 * t.TB) break
          } else this.updateOdometry();
          if (this.readLineSensor(t.line_color, t.NUM_CAL), this.followLine(t.SB, t.RUN_MODE, t.PID_NUM), 1 === t.mode_TB && Math.abs(this.odoPathMm()) >= Math.abs(t.TB) || 2 === t.mode_TB && Math.abs(this.encDistMm(!0)) >= Math.abs(t.TB) || 3 === t.mode_TB && Math.abs(this.encDistMm(!1)) >= Math.abs(t.TB)) break;
          if (t.SB_MODE && h) {
            let t = this.detectNext(s.indexes[this.indexNow + 1], this.sensorBits);
            if (t) {
              i = t;
              break
            }
          }
          yield this.loop
        }
      }
      return this.led = "#000000", 2 === r.stopAtStep && this.indexNow >= r.stopAtIndex && this.setMotor(0, 0), i
    }
    task;* motorTest(t, e, s) {
      let i = e,
        r = e,
        n = "Forward",
        h = "Backward";
      1 === t && ([i, r, n, h] = [-e, e, "Right", "Left"]), 2 === t && ([i, r, n, h] = [e, -e, "Left", "Right"]), this.exitRequested = !1, this.task = {
        step: 0,
        total: 3,
        label: "",
        remainMs: 0,
        phaseMs: 1,
        done: !1,
        finished: !1
      }, this.resetEncoders(), this.rpmEnable();
      let a = [
          [n, i, r, s],
          ["Pause", 0, 0, 1e3],
          [h, -i, -r, s]
        ],
        l = !0;
      for (let t = 0; t < 3 && l; t++) {
        let [e, s, i, r] = a[t];
        this.setMotor(s, i);
        let n = this.clock();
        for (; this.clock() - n < r;) {
          if (this.exitRequested) {
            l = !1;
            break
          }
          this.task = {
            step: t + 1,
            total: 3,
            label: e,
            remainMs: r - (this.clock() - n),
            phaseMs: r,
            done: !1,
            finished: !1
          }, this.phase = `Test motor ${t+1}/3: ${e}`, yield 1
        }
      }
      this.rpmDisable(), this.phys.setPwm(0, 0), this.phase = "Siap", this.task = {
        ...this.task,
        done: l,
        finished: !0
      }
    }
    calMinSample;
    calMaxSample;* calibrateRotate() {
      this.exitRequested = !1, this.task = {
        step: 0,
        total: 0,
        label: "cal",
        remainMs: 0,
        phaseMs: 1,
        done: !1,
        finished: !1
      }, this.calMinSample = Array.from({
        length: 14
      }, () => 4095), this.calMaxSample = Array.from({
        length: 14
      }, () => 0), this.resetEncoders(), this.resetOdometry(), this.rpmEnable(), this.phase = "Kalibrasi sensor (Auto Rotate)";
      let t = this.clock();
      for (;;) {
        this.updateOdometry();
        let e = this.readAdc();
        for (let t = 0; t < 14; t++) this.calMinSample[t] = Math.min(this.calMinSample[t], e[t]), this.calMaxSample[t] = Math.max(this.calMaxSample[t], e[t]);
        if (this.exitRequested || (this.setMotor(this.s.speedCalibrate, -this.s.speedCalibrate), Math.abs(this.odoThetaDeg()) >= 720 || this.clock() - t >= 4e3)) break;
        yield this.loop
      }
      this.setMotor(0, 0), this.rpmDisable(), this.phys.setPwm(0, 0), this.phase = "Siap", this.task = {
        ...this.task,
        done: !0,
        finished: !0
      }
    }
    encoderView() {
      return this.updateOdometry(), {
        l: this.encL(),
        r: this.encR(),
        dist: this.odoPathMm(),
        angle: this.odoThetaDeg()
      }
    }
    resetEncoderView() {
      this.resetEncoders(), this.resetOdometry()
    }* run() {
      let t = this.plans[this.activePlan];
      this.resetEncoders(), this.resetOdometry(), this.rpmEnable(), this.cntrDetect = 3, this.detectLastHit = 0, this.lostLineSince = 0, this.lostLine = !1, this.lastGripper = 0, this.lastProcess = 0, this.phys.gripNoiseActive = !1;
      let e = 1,
        s = t.settings.selectedCp;
      s > 0 && s < t.cpActions.length ? (this.indexNow = t.settings.cpIndex[s] ?? 0, this.indexNow <= t.settings.stopAtIndex && (this.phase = `Checkpoint ${s}: action`, yield* this.action(t.cpActions[s], t)), this.indexNow++, e = 0) : this.indexNow = 0;
      let i = this.indexNow > 0 ? Math.min(150, this.indexNow - 1) : 0,
        r = t.indexes[i].line_color,
        n = t.indexes[i].NUM_CAL;
      for (this.readLineSensor(r, n);;) {
        if (this.exitRun || this.indexNow > t.settings.stopAtIndex) {
          this.setMotor(0, 0);
          break
        }
        if (e || (e = this.detectNext(t.indexes[this.indexNow], this.sensorBits)), e && t.settings.stopAtIndex >= this.indexNow) e = yield* this.action(t.indexes[this.indexNow], t), r = t.indexes[this.indexNow].line_color, n = t.indexes[this.indexNow].NUM_CAL, this.indexNow++, this.jumpPlan >= 0 && (this.jumpPlan !== this.activePlan && (this.activePlan = this.jumpPlan, t = this.plans[this.activePlan]), this.indexNow = this.jumpIndex, this.jumpPlan = this.jumpIndex = -1, e = 1, this.cntrDetect = 3, this.detectLastHit = 0, i = this.indexNow > 0 ? this.indexNow - 1 : 0, r = t.indexes[i].line_color, n = t.indexes[i].NUM_CAL, this.readLineSensor(r, n));
        else if (this.indexNow <= t.settings.stopAtIndex) {
          this.phase = `Ikuti garis, tunggu i:${String(this.indexNow).padStart(3,"0")}`, this.readLineSensor(r, n);
          let e = t.indexes[this.indexNow];
          this.followLine(t.settings.defaultSpeed, e.RUN_MODE, e.PID_NUM), yield this.loop
        }
      }
      this.rpmDisable(), this.phys.setPwm(0, 0), this.buzzer = !1, this.phys.gripNoiseActive = !1, this.phase = this.lostLine ? "Berhenti: LOST LINE" : "Selesai"
    }
  }
  t.s(["Firmware", () => g, "lqrSolve", () => A], 207294)
});

export const { DEFAULT_ACTION, INDEX_PER_PLAN, LSM, MAX_COPY_RANGE, MAX_NUM_CP, MAX_SENSOR_DETECT_REPEAT, NUM_PID, NUM_PLANS, NUM_SENSOR, PLAN_NAME_MAX, ROBOT_SPRITE, RPM_INTERVAL_DEFAULT_MS, RPM_KI, RPM_KP, SENSOR_ADC_BLACK, SENSOR_ADC_WHITE, SENSOR_BOARD, SENSOR_BOARD_PX, SENSOR_LAYOUT, SENSOR_MODE, THROTTLE_ITER_PER_STEP, THROTTLE_START_MIN, THROTTLE_START_PERCENT, THROTTLE_STEPS, THROTTLE_TEXT, TIMER_DELAY_MULTIPLY, applyLimits, defaultCpAction, defaultIndex, defaultPhysics, defaultRobotSettings, emptyPlan, Firmware, lqrSolve } = _mod;
export default _mod;
