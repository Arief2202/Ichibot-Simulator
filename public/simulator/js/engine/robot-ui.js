/**
 * Ichibot Simulator — Physical Robot Menu & LCD UI State Machine (6 Buttons)
 */
import _fw from "./firmware.js";
import _lcd from "./lcd.js";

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
  var e = t.i(776710),
    s = t.i(207294),
    i = t.i(838462),
    r = t.i(668985);
  let n = ["FORWARD", "Turn LEFT", "Turn RIGHT", "BACKWARD", "PAUSE", "JUMP to"],
    h = ["mS", "degree", "encL", "encR"],
    a = ["mS", "cm", "encL", "encR"],
    l = ["mS", "cm", "eL", "eR"],
    o = ["LCK", "FRE"],
    c = ["BLACK", "WHITE", "STOP ROBOT"],
    d = ["OFF", ...Array.from({
      length: 9
    }, (t, e) => `ON ${e+1} SECOND`)],
    u = ["STANDBY", "PICK 1", "PICK 2", "PICK 3", "DROP 1", "DROP 2", "DROP 3"],
    p = ["FL.CENTER", "FL.LEFT", "FL.RIGHT"],
    m = ["OR", "XR", "EQ"],
    M = ["ACTION", "SPEED A", "SPEED B"],
    f = [
      [23, 36],
      [24, 35],
      [25, 34],
      [26, 33],
      [27, 32],
      [28, 31],
      [29, 30],
      [6, 13],
      [7, 14],
      [8, 15],
      [9, 16],
      [10, 17],
      [11, 18],
      [12, 19]
    ],
    x = [
      ["Copy Index", i.CHAR_RIGHT_ARROW],
      ["Paste Index ", i.CHAR_RIGHT_ARROW],
      ["Delete Index", i.CHAR_RIGHT_ARROW],
      ["Insert Before", i.CHAR_RIGHT_ARROW],
      ["Mirror Index", i.CHAR_RIGHT_ARROW],
      ["Back", ""]
    ],
    S = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:',.<>/?`~\"\\",
    R = S.length,
    T = S.length + 1,
    C = S.length + 2,
    L = ["FRWD", "LEFT", "RGHT", "BKWD", "STOP", "JUMP"],
    I = i.CHAR_RIGHT_ARROW,
    A = i.CHAR_BACK_ARROW + i.CHAR_BACK_ARROW,
    g = t => String(Math.trunc(t)).padStart(3, "0"),
    _ = (t, e) => t < 0 ? "-" + String(-t).padStart(e - 1, "0") : String(t).padStart(e, "0"),
    P = t => t > 9999 ? `t${String(t).padStart(5,"0")}` : `t:${String(t).padStart(4,"0")}`,
    E = (t, e, s) => Math.max(e, Math.min(s, t));

  function y(t, e, s, i, r, n) {
    let h = t + r * i;
    return h > e ? n ? s : e : h < s ? n ? e : s : h
  }

  function b(t) {
    let s = {
      ...t
    };
    1 === s.ACT ? s.ACT = 2 : 2 === s.ACT && (s.ACT = 1);
    let i = (t, e) => 2 === t ? [3, e] : 3 === t ? [2, e] : 1 === t ? [1, -e] : [t, e];
    if ([s.mode_delay, s.D] = i(s.mode_delay, s.D), [s.mode_TA, s.TA] = i(s.mode_TA, s.TA), [s.mode_TB, s.TB] = i(s.mode_TB, s.TB), 1 === s.RUN_MODE ? s.RUN_MODE = 2 : 2 === s.RUN_MODE && (s.RUN_MODE = 1), 5 !== s.ACT && ([s.L, s.R] = [s.R, s.L]), 1 === s.sensor_type) {
      let t = s.sensor_value,
        i = f.find(([e, s]) => e === t || s === t);
      if (i) s.sensor_value = i[0] === t ? i[1] : i[0];
      else if (2 !== e.LSM[t]) {
        let i = +(0 === e.LSM[t]),
          r = e.SENSOR_MODE.findIndex((s, r) => s === e.SENSOR_MODE[t] && e.LSM[r] === i);
        r >= 0 && (s.sensor_value = r)
      }
    }
    return s
  }

  function N(t) {
    let s = e.INDEX_PER_PLAN - 1,
      i = Array.from({
        length: e.MAX_COPY_RANGE
      }, (e, s) => ({
        enabled: t[s]?.enabled ?? 0,
        start: t[s]?.start ?? 0,
        end: t[s]?.end ?? 0
      }));
    i[0].enabled > 1 && (i[0].enabled = 1), i[0].end > s && (i[0].end = s), i[0].start > i[0].end && (i[0].start = i[0].end);
    let r = 1;
    for (let t = 1; t < e.MAX_COPY_RANGE; t++) {
      let e = i[t - 1];
      if (!(r === t && e.enabled && e.end < s)) {
        i[t] = {
          enabled: 0,
          start: 0,
          end: 0
        };
        continue
      }
      i[t].enabled > 1 && (i[t].enabled = 1);
      let n = e.end + 1;
      0 === i[t].start && 0 === i[t].end ? (i[t].start = n, i[t].end = s) : (i[t].start = E(i[t].start, n, s), i[t].end = E(i[t].end, i[t].start, s)), r = t + 1
    }
    return {
      ranges: i,
      visible: r
    }
  }
  class w {
    host;
    screen;
    homeCursor;
    selIndex;
    isSelectIndex;
    isMenu;
    isSubmenu;
    cursorMenu;
    cursorSub;
    advCursor;
    confirmYes;
    conf;
    copied;
    info;
    resetPlanNo;
    nameScroll;
    held;
    now;
    planBack;
    editCp;
    menuBack;
    mainCursor;
    menus;
    xCursor;
    xSub;
    xSubCur;
    kb;
    calStep;
    calSens;
    calSlot;
    checkSel;
    motor;
    beeps;
    lastBuzzCount;
    constructor(t) {
      this.host = t, this.screen = "home", this.homeCursor = 0, this.selIndex = 0, this.isSelectIndex = !0, this.isMenu = !1, this.isSubmenu = !1, this.cursorMenu = 0, this.cursorSub = 0, this.advCursor = 0, this.confirmYes = !1, this.conf = {
        text: "",
        yes: "YES",
        no: "NO",
        onYes: () => {},
        onNo: () => {}
      }, this.copied = null, this.info = null, this.resetPlanNo = 0, this.nameScroll = {
        text: "",
        t0: 0
      }, this.held = new Map, this.now = 0, this.planBack = "home", this.editCp = 0, this.menuBack = "main", this.mainCursor = 0, this.menus = [], this.xCursor = 0, this.xSub = !1, this.xSubCur = 0, this.kb = {
        text: "",
        cursor: 0,
        max: 20,
        done: () => {},
        back: "menu"
      }, this.calStep = "step1", this.calSens = 18, this.calSlot = 0, this.checkSel = 7, this.motor = {
        speed: 50,
        delay: 1,
        mode: 0,
        started: 0
      }, this.beeps = [], this.lastBuzzCount = 0, this.check = {
        cal: 0,
        setMenu: 0,
        color: 0,
        fromCal: !1
      }
    }
    beep(t) {
      let e = this.now;
      t.forEach((t, s) => {
        s % 2 == 0 && this.beeps.push([e, e + t]), e += t
      })
    }
    buzzerOn(t) {
      let e = this.host.buzzerCount();
      if (e > this.lastBuzzCount && !this.host.buzzer() && this.beeps.push([t, t + 40]), this.lastBuzzCount = e, this.beeps = this.beeps.filter(([, e]) => e > t), !this.host.settings().buzzerEnable) return !1;
      let s = this.menus[this.menus.length - 1];
      return "menu" === this.screen && s?.id === "buzzer" && 0 === s.cursor && this.held.has("OKL") || this.host.buzzer() || this.beeps.some(([e, s]) => t >= e && t < s)
    }
    plan() {
      return this.host.plans()[this.host.activePlan()]
    }
    idx() {
      return this.editCp ? this.plan().cpActions[this.editCp] : this.plan().indexes[this.selIndex]
    }
    setIdx(t) {
      let e = this.host.plans().slice(),
        s = e[this.host.activePlan()];
      if (this.editCp) {
        let i = s.cpActions.slice();
        i[this.editCp] = {
          ...i[this.editCp],
          ...t,
          sensor_type: 0
        }, e[this.host.activePlan()] = {
          ...s,
          cpActions: i
        }, this.host.setPlans(e);
        return
      }
      let i = s.indexes.slice();
      i[this.selIndex] = {
        ...i[this.selIndex],
        ...t
      }, e[this.host.activePlan()] = {
        ...s,
        indexes: i
      }, this.host.setPlans(e)
    }
    setIndexes(t) {
      let e = this.host.plans().slice(),
        s = e[this.host.activePlan()];
      e[this.host.activePlan()] = {
        ...s,
        indexes: t(s.indexes.slice())
      }, this.host.setPlans(e)
    }
    setSettings(t) {
      let e = this.host.plans().slice(),
        s = e[this.host.activePlan()];
      e[this.host.activePlan()] = {
        ...s,
        settings: {
          ...s.settings,
          ...t
        }
      }, this.host.setPlans(e)
    }
    showInfo(t, e, s, i, r = !1) {
      this.info = {
        text: t,
        ok: e,
        until: this.now + s,
        next: i,
        plain: r
      }, r || this.beep(e ? [120, 60, 90] : [100, 40, 100, 40, 100])
    }
    showLoading(t, e, s) {
      this.info = {
        text: t,
        ok: !0,
        until: this.now + e,
        next: this.screen,
        loading: !0,
        then: s
      }
    }
    askConfirm(t, e, s, i = "YES", r = "NO") {
      this.conf = {
        text: t,
        yes: i,
        no: r,
        onYes: e,
        onNo: s
      }, this.confirmYes = !1, this.screen = "confirm"
    }
    down(t, e) {
      if (this.now = e, !this.info) {
        if (this.held.set(t, {
            t0: e,
            next: e + 450,
            longFired: !1
          }), "running" === this.screen) {
          ("OKL" === t || "OKR" === t) && this.host.stop();
          return
        }
        if ("finish" === this.screen) {
          this.host.clearFinished(), this.screen = "home", this.held.delete(t);
          return
        }
        if ("OKR" === t && "home" === this.screen) {
          this.screen = "ready";
          return
        }
        "OKL" !== t && this.press(t, !1)
      }
    }
    up(t, e) {
      this.now = e;
      let s = this.held.get(t);
      if (this.held.delete(t), s) {
        if ("OKR" === t && "ready" === this.screen) {
          this.screen = "running", this.host.run();
          return
        }
        "OKL" !== t || s.longFired || this.press("OKL", !1)
      }
    }
    tick(t) {
      if (this.now = t, this.info && t >= this.info.until) {
        let t = this.info.then;
        this.screen = this.info.next, this.info = null, t?.()
      }
      for (let [e, s] of("running" !== this.screen || this.host.running() || (this.screen = this.host.finished() ? "finish" : "home", "finish" === this.screen && this.beep([70, 70, 70])), "motor" === this.screen && !this.info && this.host.task().finished && this.showInfo(this.host.task().done ? "Test Done" : "Test Stopped", this.host.task().done, 700, "menu", !0), "cal" === this.screen && "wait" === this.calStep && t - this.motor.started > 1e3 && (this.calStep = "run", this.motor.started = t, this.host.startCalibration()), "cal" === this.screen && "run" === this.calStep && !this.info && this.host.task().finished && (this.calStep = "sens", this.calSens = this.host.settings().sensorSensitivity, this.calSlot = this.host.settings().thisScanMemory, this.showInfo("Calibration Done", !0, 600, "cal")), this.held)) {
        if ("OKL" === e) {
          s.longFired || !(t - s.t0 >= 900) || this.editCp || "plan" !== this.screen && "planx" !== this.screen || (s.longFired = !0, this.advCursor = 0, this.screen = "advance");
          continue
        }
        "OKR" !== e && ("keyboard" !== this.screen || "UPL" === e || "DWNL" === e) && t >= s.next && (s.next = t + 90, this.press(e, t - s.t0 > 1e3))
      }
    }
    press(t, e) {
      switch (this.screen) {
        case "home":
          return this.pressHome(t, e);
        case "plan":
          return this.pressPlan(t, e);
        case "advance":
          return this.pressAdvance(t);
        case "confirm":
          return this.pressConfirm(t);
        case "planx":
          return this.pressExpert(t, e);
        case "main":
          return this.pressMain(t, e);
        case "menu":
          return this.pressMenu(t, e);
        case "keyboard":
          return this.pressKeyboard(t);
        case "cal":
          return this.pressCal(t);
        case "check":
          return this.pressCheck(t);
        case "motor":
          "OKR" === t && this.host.cancelTask()
      }
    }
    pressHome(t, s) {
      let i = this.plan().settings;
      "DWNL" === t && (this.homeCursor = y(this.homeCursor, 4, 0, 1, 1, !0)), "UPL" === t && (this.homeCursor = y(this.homeCursor, 4, 0, 1, -1, !0));
      let r = "UPR" === t ? 1 : "DWNR" === t ? -1 : 0;
      0 === this.homeCursor && (r && this.host.setActivePlan(y(this.host.activePlan(), e.NUM_PLANS - 1, 0, 1, r, !1)), "OKL" === t && this.enterPlan("home")), 1 === this.homeCursor && (r && this.setSettings({
        stopAtIndex: y(i.stopAtIndex, e.INDEX_PER_PLAN - 1, 0, s && i.stopAtIndex % 5 == 0 ? 5 : 1, r, !0)
      }), "OKL" === t && this.setSettings({
        stopAtStep: (i.stopAtStep + 1) % 3
      })), 2 === this.homeCursor && (r && this.setSettings({
        selectedCp: y(i.selectedCp, e.MAX_NUM_CP - 1, 0, 1, r, !1)
      }), "OKL" === t && (0 === i.selectedCp ? this.showInfo("Cannot Change Checkpoint 0. This is Start Position", !1, 900, "home") : (this.menus = [], this.menuBack = "home", this.openMenu(this.checkpointMenu())))), 3 === this.homeCursor && "OKL" === t && (this.mainCursor = 0, this.screen = "main"), 4 === this.homeCursor && r && this.setSettings({
        defaultSpeed: y(i.defaultSpeed, 255, 0, 1, r, !1)
      })
    }
    enterPlan(t) {
      if (this.planBack = t, 1 === this.host.settings().displayMode) {
        this.screen = "planx", this.xSub = !1;
        return
      }
      this.screen = "plan", this.isSelectIndex = !0, this.isMenu = this.isSubmenu = !1
    }
    leavePlan() {
      this.screen = this.planBack, this.editCp = 0
    }
    subMax(t, e) {
      return ({
        1: e ? 2 : 3,
        2: 1,
        6: 2,
        7: 3,
        9: this.editCp ? 1 : 2
      })[t] ?? 0
    }
    pressPlan(t, s) {
      let i = this.idx(),
        r = 5 === i.ACT,
        n = r ? 1 : 9;
      if (this.cursorMenu > n && (this.cursorMenu = n), r && this.cursorSub > 2 && (this.cursorSub = 2), "OKL" === t) return void(this.isSelectIndex ? (this.isSelectIndex = !1, this.isMenu = !0) : this.isMenu ? (this.isMenu = !1, this.isSubmenu = !0, this.cursorSub = 0) : this.isSubmenu && 9 === this.cursorMenu && 2 === this.cursorSub && !this.editCp && (this.advCursor = 0, this.screen = "advance"));
      if ("OKR" === t) return void(this.isSubmenu ? (this.isSubmenu = !1, this.isMenu = !0) : this.isMenu ? (this.isMenu = !1, this.isSelectIndex = !0) : this.leavePlan());
      if ("DWNL" === t || "UPL" === t) {
        let e = "DWNL" === t ? 1 : -1;
        if (this.isSelectIndex) "DWNL" === t && (this.isSelectIndex = !1, this.isMenu = !0);
        else if (this.isMenu) 0 === this.cursorMenu && e < 0 ? (this.isMenu = !1, this.isSelectIndex = !0) : this.cursorMenu = y(this.cursorMenu, n, 0, 1, e, !1);
        else if (this.isSubmenu) {
          let t = this.subMax(this.cursorMenu, r);
          t > 0 && (this.cursorSub = y(this.cursorSub, t, 0, 1, e, !0))
        }
        return
      }
      let h = "UPR" === t ? 1 : -1,
        a = (t, e) => s && t % e == 0 ? e : 1;
      if (this.isSelectIndex) {
        this.editCp || (this.selIndex = y(this.selIndex, e.INDEX_PER_PLAN - 1, 0, a(this.selIndex, 5), h, !0));
        return
      }
      let l = this.cursorMenu,
        o = this.isSubmenu ? this.cursorSub : -1,
        c = this.isMenu;
      if (0 === l) {
        if (this.editCp) return;
        if (0 === this.selIndex) {
          0 === o && this.showInfo("Can't change sensor type for index 0", !1, 1e3, "plan");
          return
        }
        0 === o ? this.setIdx({
          sensor_type: +(0 === i.sensor_type)
        }) : c && 1 === i.sensor_type && this.setIdx({
          sensor_value: y(i.sensor_value, 36, 0, 1, h, !0)
        });
        return
      }
      if (1 === l && this.isSubmenu) {
        if (0 === o) {
          let t = y(i.ACT, 5, 0, 1, h, !0),
            s = {
              ACT: t
            };
          5 === t ? Object.assign(s, {
            L: this.host.activePlan(),
            R: 0
          }) : e.DEFAULT_ACTION[t] && Object.assign(s, e.DEFAULT_ACTION[t]), this.setIdx(s)
        } else 1 === o ? this.setIdx({
          L: r ? y(i.L, e.NUM_PLANS - 1, 0, 1, h, !0) : y(i.L, 255, -255, a(i.L, 5), h, !1)
        }) : 2 === o ? this.setIdx({
          R: r ? y(i.R, e.INDEX_PER_PLAN - 1, 0, a(i.R, 10), h, !0) : y(i.R, 255, -255, a(i.R, 5), h, !1)
        }) : 3 === o && this.setIdx({
          B: y(i.B, 99, 0, 1, h, !0)
        });
        return
      }
      if (2 === l) {
        let t = 1 !== i.mode_delay;
        c || 0 === o ? this.setIdx({
          D: y(i.D, t ? 9999 : 500, t ? 0 : -500, a(i.D, 10), h, !1)
        }) : 1 === o && this.setIdx({
          mode_delay: y(i.mode_delay, 3, 0, 1, h, !0)
        });
        return
      }
      return 3 === l && (c || 0 === o) ? this.setIdx({
        line_color: y(i.line_color, 1, 0, 1, h, !0)
      }) : 4 === l && (c || 0 === o) ? this.setIdx({
        fan_status: y(i.fan_status, 9, 0, 1, h, !0)
      }) : 5 === l && (c || 0 === o) ? this.setIdx({
        gripper_status: y(i.gripper_status, 6, 0, 1, h, !0)
      }) : 6 === l ? void(0 === o ? this.setIdx({
        SA: y(i.SA, 255, 0, a(i.SA, 10), h, !0)
      }) : c || 1 === o ? this.setIdx({
        TA: y(i.TA, 99999, 0, a(i.TA, 10), h, !0)
      }) : 2 === o && this.setIdx({
        mode_TA: y(i.mode_TA, 3, 0, 1, h, !0)
      })) : 7 === l ? void(0 === o ? this.setIdx({
        SB: y(i.SB, 255, 0, a(i.SB, 10), h, !0)
      }) : c || 1 === o ? this.setIdx({
        TB: y(i.TB, 99999, 0, a(i.TB, 10), h, !0)
      }) : 2 === o ? this.setIdx({
        mode_TB: y(i.mode_TB, 3, 0, 1, h, !0)
      }) : 3 === o && this.setIdx({
        SB_MODE: y(i.SB_MODE, 1, 0, 1, h, !0)
      })) : 8 === l && (c || 0 === o) ? this.setIdx({
        RUN_MODE: y(i.RUN_MODE, 2, 0, 1, h, !0)
      }) : void(9 === l && (0 === o ? this.setIdx({
        PID_NUM: y(i.PID_NUM, 4, 0, 1, h, !0)
      }) : 1 === o && this.setIdx({
        NUM_CAL: y(i.NUM_CAL, 4, 0, 1, h, !0)
      })))
    }
    pressAdvance(t) {
      if ("DWNL" === t && (this.advCursor = y(this.advCursor, 5, 0, 1, 1, !0)), "UPL" === t && (this.advCursor = y(this.advCursor, 5, 0, 1, -1, !0)), "OKR" === t && (this.screen = this.planEditor()), "OKL" !== t) return;
      let s = this.selIndex;
      switch (this.advCursor) {
        case 0:
          return this.copied = {
            ...this.idx()
          }, this.showInfo("Index copied", !0, 1e3, "advance");
        case 1:
          if (!this.copied) return this.showInfo("No data to paste", !1, 1500, "advance");
          return this.setIndexes(t => (t[s] = {
            ...this.copied
          }, t)), this.showInfo("Index pasted", !0, 1e3, "advance");
        case 2:
          return this.askConfirm("Delete this index?", () => {
            this.setIndexes(t => (t.splice(s, 1), t.push((0, e.defaultIndex)()), t)), this.showInfo("Index deleted", !0, 1e3, "advance")
          }, () => this.screen = "advance");
        case 3:
          return this.setIndexes(t => (t.splice(s, 0, (0, e.defaultIndex)()), t.length = e.INDEX_PER_PLAN, t)), this.showInfo("Index inserted", !0, 1e3, "advance");
        case 4:
          return this.setIndexes(t => (t[s] = b(t[s]), t)), this.showInfo("Index mirrored", !0, 1e3, "advance");
        case 5:
          this.screen = this.planEditor()
      }
    }
    planEditor() {
      return 1 === this.host.settings().displayMode ? "planx" : "plan"
    }
    pressConfirm(t) {
      "UPL" === t || "DWNL" === t ? this.confirmYes = !this.confirmYes : "OKL" === t && this.confirmYes ? this.conf.onYes() : ("OKL" === t || "OKR" === t) && this.conf.onNo()
    }
    resetSetting() {
      this.askConfirm("Really Want to RESET ALL SETTING?", () => {
        this.screen = "menu", this.host.setSettings((0, e.defaultRobotSettings)()), this.showLoading("Processing...", 2e3, () => {
          this.showInfo("Successfully", !0, 1e3, "menu"), this.info.then = () => this.askConfirm("What Plan Display do you want to use ?", () => this.finishInitialSetup(0), () => this.finishInitialSetup(1), "Normal", "Expert")
        })
      }, () => this.screen = "menu")
    }
    finishInitialSetup(t) {
      this.editSettings(e => e.displayMode = t), this.screen = "menu"
    }
    resetPlan() {
      let t = this.resetPlanNo;
      this.askConfirm(`Are you sure to RESET PLAN ${t+1}?`, () => {
        this.screen = "menu";
        let s = this.host.plans().slice();
        s[t] = (0, e.emptyPlan)(t + 1), this.host.setPlans(s), this.host.onResetPlan?.(t), this.showLoading(`Processing Reset All Data on Plan ${t+1}`, 2e3, () => this.showInfo("Successfully", !0, 1e3, "menu"))
      }, () => this.screen = "menu")
    }
    editSettings(t) {
      let e = structuredClone(this.host.settings());
      t(e), this.host.setSettings(e)
    }
    openMenu(t) {
      this.menus.push({
        ...t,
        cursor: 0
      }), this.screen = "menu"
    }
    closeMenu() {
      this.menus.pop(), this.screen = this.menus.length ? "menu" : this.menuBack
    }
    mainItems() {
      let t = this.plan().settings,
        e = t.planName.length > 16 ? t.planName.slice(0, 14) + ".." : t.planName;
      return [
        [`SET PLAN ${this.host.activePlan()+1}`, e, 0],
        ["CALIBRATE", "Line Sensor", 2],
        ["HARDWARE", "SETUP & CHECK", 3],
        ["ADVANCE", "MORE SETTING", 4]
      ]
    }
    pressMain(t, e) {
      let s = this.mainItems().length;
      if ("DWNL" === t && (this.mainCursor = y(this.mainCursor, s - 1, 0, 1, 1, !0)), "UPL" === t && (this.mainCursor = y(this.mainCursor, s - 1, 0, 1, -1, !0)), "OKR" === t && (this.screen = "home"), "OKL" === t) switch (this.menus = [], this.menuBack = "main", this.mainCursor) {
        case 0:
          return this.enterPlan("main");
        case 1:
          return this.openMenu(this.calibrateMenu());
        case 2:
          return this.openMenu(this.hardwareMenu());
        case 3:
          return this.openMenu(this.advanceMenu())
      }
    }
    num(t, e, s, i, r, n, h = String, a = !1) {
      return {
        label: () => t,
        value: () => h(e()),
        tick: (t, h) => s(y(e(), i, r, n(e(), h), t, a))
      }
    }
    link(t, e) {
      return {
        label: "string" == typeof t ? () => t : t,
        value: () => I,
        ok: e
      }
    }
    back() {
      return {
        label: () => "Back",
        value: () => ""
      }
    }
    hardwareMenu() {
      let t = () => this.host.settings();
      return {
        title: `${i.CHAR_BACK_ARROW} Hardware Menu`,
        rows: () => [this.link("Line Sensor", () => this.openMenu(this.lineSensorMenu())), this.link("Motor DC", () => this.openMenu(this.motorMenu())), this.link("Encoder", () => {
          this.host.resetEncoder(), this.openMenu(this.encoderMenu())
        }), this.link("Buzzer", () => this.openMenu(this.buzzerMenu())), {
          label: () => "Run Control",
          value: () => 1 === t().runControl ? "PID" : "LQR",
          tick: () => this.editSettings(t => t.runControl = +(1 !== t.runControl))
        }, this.link(() => `${this.host.controlName()} Setting`, () => this.openMenu(1 === t().runControl ? this.pidMenu() : this.lqrMenu())), this.back()]
      }
    }
    buzzerMenu() {
      let t = () => this.host.settings();
      return {
        id: "buzzer",
        title: `${A} Buzzer Menu`,
        rows: () => [{
          label: () => "Buzzer Play",
          value: () => I
        }, {
          label: () => "Buzzer",
          value: () => t().buzzerEnable ? "Enable" : "Disable",
          tick: () => this.editSettings(t => t.buzzerEnable = !t.buzzerEnable)
        }, this.back()]
      }
    }
    lineSensorMenu() {
      return {
        title: `${A} Line Sensor`,
        rows: () => [this.link("Calibration", () => this.openMenu(this.calibrateMenu())), this.link("Check Sensor", () => this.openCheck(0, !1)), this.back()]
      }
    }
    calibrateMenu() {
      return {
        title: `${A} Calibrate`,
        rows: () => [this.link("Auto Rotate", () => this.startCal()), this.back()]
      }
    }
    motorMenu() {
      let t = this.motor,
        s = () => this.host.settings();
      return {
        title: `${A} Motor DC`,
        rows: () => [this.num("Speed Test", () => t.speed, e => t.speed = e, 255, 0, () => 5), this.num("Delay Test", () => t.delay, e => t.delay = e, 20, 1, () => 1, t => `${t}s`), this.num("Test Mode", () => t.mode, e => t.mode = e, 2, 0, () => 1, t => ["FWD-BWD", "RGT-LFT", "LFT-RGT"][t]), this.link("Test Now", () => {
          this.motor.started = this.now, this.host.startMotorTest(t.mode, t.speed, 1e3 * t.delay), this.screen = "motor"
        }), {
          label: () => "RPM Control",
          value: () => s().enableRpm ? "On" : "Off",
          tick: () => this.editSettings(t => t.enableRpm = !t.enableRpm)
        }, this.num("RPM Multiply", () => s().rpmMultiplierX10, t => this.editSettings(e => e.rpmMultiplierX10 = t), 50, 5, () => 1, t => `${(t/10).toFixed(1)}x`), this.num("Throttle", () => s().throttleMode, t => this.editSettings(e => e.throttleMode = t), 3, 0, () => 1, t => e.THROTTLE_TEXT[t] ?? "Off", !0), this.back()]
      }
    }
    encoderMenu() {
      let t = () => this.host.settings(),
        e = () => this.host.resetEncoder(),
        s = (t, e) => e && t % 5 == 0 ? 5 : 1;
      return {
        title: `${A} Encoder`,
        rows: () => {
          let i = this.host.encoder();
          return [{
            label: () => "Enc Val",
            value: () => `(${i.l},${i.r})`,
            ok: e
          }, {
            label: () => "Odo Dist..",
            value: () => `${i.dist.toFixed(2)}mm`,
            ok: e
          }, {
            label: () => "Odo Angle",
            value: () => `${i.angle.toFixed(2)}deg`,
            ok: e
          }, this.link("Reset Enc", e), this.num("PPR", () => t().encoderPpr, t => this.editSettings(e => e.encoderPpr = t), 500, 1, s), this.num("Wheelbase", () => t().wheelbaseMm, t => this.editSettings(e => e.wheelbaseMm = t), 200, 1, s, t => `${t}mm`), this.num("Wheel Diameter", () => t().wheelDiameterMm, t => this.editSettings(e => e.wheelDiameterMm = t), 60, 1, s, t => `${t}mm`), this.back()]
        }
      }
    }
    lqrMenu() {
      let t = 2,
        i = () => this.host.settings().lqr[t],
        r = e => s => this.editSettings(i => i.lqr[t][e] = s),
        n = (t, e) => e ? 50 : 1;
      return {
        title: `${A} LQR Setting`,
        rows: () => {
          let h = (0, s.lqrSolve)(i().Q0, i().Q1, i().Q2, i().R);
          return [this.num("LQR NUM", () => t, e => t = e, e.NUM_PID - 1, 0, () => 1, t => String(t + 1), !0), this.num("Q pos", () => i().Q1, r("Q1"), 99999, 1, n, t => `${t} k${h.k1.toFixed(1)}`), this.num("Q rate", () => i().Q2, r("Q2"), 99999, 0, n, t => `${t} k${h.k2.toFixed(1)}`), this.num("Q int", () => i().Q0, r("Q0"), 99999, 0, n, t => `${t} k${h.k0.toFixed(2)}`), this.num("R effort", () => i().R, r("R"), 9999, 1, n), this.num("Filter", () => i().Tf, r("Tf"), 200, 0, () => 1, t => `${t}mS`), this.num("dT", () => i().DT, r("DT"), 1e3, 1, () => 1, t => `${t}mS`), this.num("Max Speed", () => i().Max, r("Max"), 255, 0, () => 1), this.num("Min Speed", () => i().Min, r("Min"), 255, 0, () => 1, t => `-${t}`), this.back()]
        }
      }
    }
    pidMenu() {
      let t = 2,
        s = () => this.host.settings().pid[t],
        i = e => s => this.editSettings(i => i.pid[t][e] = s),
        r = (t, e) => e ? 10 : 1;
      return {
        title: `${A} PID Setting`,
        rows: () => [this.num("PID NUM", () => t, e => t = e, e.NUM_PID - 1, 0, () => 1, t => String(t + 1), !0), this.num("Kp", () => s().Kp, i("Kp"), 255, 0, r), this.num("Ki", () => s().Ki, i("Ki"), 99, -99, r), this.num("Kd", () => s().Kd, i("Kd"), 255, 0, r), this.num("dT", () => s().DT, i("DT"), 1e3, 1, () => 1, t => `${t}mS`), this.num("Max Speed", () => s().Max, i("Max"), 255, 0, () => 1), this.num("Min Speed", () => s().Min, i("Min"), 255, 0, () => 1, t => `-${t}`), this.back()]
      }
    }
    checkpointMenu() {
      let t = E(this.plan().settings.selectedCp, 1, e.MAX_NUM_CP - 1),
        s = () => this.plan().settings.cpIndex[t] ?? 0;
      return {
        title: `${A} Checkpoint`,
        rows: () => [this.num("CP Number", () => t, e => t = e, e.MAX_NUM_CP - 1, 1, () => 1, t => `CP${t}`, !0), this.num("Run After", s, e => {
          let s = this.plan().settings.cpIndex.slice();
          s[t] = e, this.setSettings({
            cpIndex: s
          })
        }, e.INDEX_PER_PLAN - 1, 0, () => 1, t => `I:${t}`, !0), this.link("With Action", () => {
          this.editCp = t, this.enterPlan("menu")
        }), this.back()]
      }
    }
    mirrorRanges() {
      let t = this.host.settings().mirrorRanges ?? [],
        e = N(t);
      return JSON.stringify(e.ranges) !== JSON.stringify(t) && this.editSettings(t => t.mirrorRanges = e.ranges), e
    }
    mirrorMenu() {
      return {
        title: `${A} Inverse Plan`,
        rows: () => {
          let {
            ranges: t,
            visible: e
          } = this.mirrorRanges(), s = [{
            label: () => "Status",
            value: () => this.plan().settings.inverseStatus ? "Yes" : "No"
          }];
          for (let i = 0; i < e; i++) {
            let e = t[i];
            s.push({
              label: () => `Range ${i+1}`,
              value: () => `${e.enabled?"On":"Off"} ${g(e.start)}-${g(e.end)}`,
              ok: () => this.openMenu(this.rangeMenu(i))
            })
          }
          return s.push(this.link("Mirror Now", () => this.mirrorNow()), this.back()), s
        }
      }
    }
    rangeMenu(t) {
      let s = e.INDEX_PER_PLAN - 1,
        r = () => this.mirrorRanges().ranges,
        n = e => this.editSettings(s => {
          let i = N(s.mirrorRanges ?? []).ranges;
          i[t] = {
            ...i[t],
            ...e
          }, s.mirrorRanges = N(i).ranges
        });
      return {
        title: `${A}${i.CHAR_BACK_ARROW} Mirror Range ${t+1}`,
        rows: () => [{
          label: () => "Status",
          value: () => r()[t].enabled ? "On" : "Off",
          tick: e => n({
            enabled: y(r()[t].enabled, 1, 0, 1, e, !0)
          })
        }, {
          label: () => "From Index",
          value: () => g(r()[t].start),
          tick: (e, i) => n({
            start: y(r()[t].start, s, 0 === t ? 0 : r()[t - 1].end + 1, i ? 5 : 1, e, !1)
          })
        }, {
          label: () => "To Index",
          value: () => g(r()[t].end),
          tick: (e, i) => n({
            end: y(r()[t].end, s, r()[t].start, i ? 5 : 1, e, !1)
          })
        }, this.back()]
      }
    }
    mirrorNow() {
      this.askConfirm("Are you sure to MIRROR this PLAN?", () => {
        this.screen = "menu";
        let {
          ranges: t
        } = this.mirrorRanges();
        if (!t.some(t => t.enabled)) return this.showInfo("No Index Range is On!", !1, 1500, "menu");
        let s = function(t) {
            let s = 0;
            for (let e of t)
              if (e.enabled) {
                if (e.start !== s) return !1;
                s = e.end + 1
              } return s > e.INDEX_PER_PLAN - 1
          }(t),
          i = this.host.plans().slice(),
          r = i[this.host.activePlan()],
          n = r.indexes.slice();
        for (let e of t)
          if (e.enabled)
            for (let t = e.start; t <= e.end; t++) n[t] = b(n[t]);
        i[this.host.activePlan()] = {
          ...r,
          indexes: n,
          cpActions: s ? r.cpActions.map(b) : r.cpActions,
          settings: s ? {
            ...r.settings,
            inverseStatus: +!r.settings.inverseStatus
          } : r.settings
        }, this.host.setPlans(i), this.showLoading("Processing...", 2e3, () => this.showInfo("Plan mirrored successfully", !0, 2e3, "menu"))
      }, () => this.screen = "menu")
    }
    advanceMenu() {
      let t = () => this.host.settings();
      return {
        title: `${i.CHAR_BACK_ARROW} Advance Menu`,
        rows: () => [this.link("Checkpoint", () => this.openMenu(this.checkpointMenu())), this.link("Mirror Plan", () => this.openMenu(this.mirrorMenu())), {
          label: () => "Plan Display",
          value: () => 1 === t().displayMode ? "Expert" : "Normal",
          tick: () => this.editSettings(t => t.displayMode = +(1 !== t.displayMode))
        }, this.link("Reset Setting", () => this.resetSetting()), {
          label: () => `Reset Data Plan P${this.resetPlanNo+1}`,
          value: () => I,
          tick: t => this.resetPlanNo = y(this.resetPlanNo, e.NUM_PLANS - 1, 0, 1, t, !1),
          ok: () => this.resetPlan()
        }, this.num("Default Speed", () => this.plan().settings.defaultSpeed, t => this.setSettings({
          defaultSpeed: t
        }), 255, 0, (t, e) => e && t % 5 == 0 ? 5 : 1), this.num("Lost Line", () => t().lostLine, t => this.editSettings(e => e.lostLine = t), 5e3, 0, (t, e) => e ? 50 : 10, t => 0 === t ? "OFF" : `${t}mS`), this.num("Speed calibrate", () => t().speedCalibrate, t => this.editSettings(e => e.speedCalibrate = t), 255, 10, (t, e) => e ? 5 : 1), this.link("Robot Name", () => this.openKeyboard(t().botName, 49, t => this.editSettings(e => e.botName = t))), this.link(() => `Plan ${this.host.activePlan()+1} Name`, () => this.openKeyboard(this.plan().settings.planName.slice(0, e.PLAN_NAME_MAX), e.PLAN_NAME_MAX, t => this.setSettings({
          planName: t.slice(0, e.PLAN_NAME_MAX)
        }))), this.back()]
      }
    }
    pressMenu(t, e) {
      let s = this.menus[this.menus.length - 1];
      if (!s) return void(this.screen = "main");
      let i = s.rows(),
        r = i.length - 1;
      "DWNL" === t && (s.cursor = y(s.cursor, r, 0, 1, 1, !0)), "UPL" === t && (s.cursor = y(s.cursor, r, 0, 1, -1, !0));
      let n = i[s.cursor];
      if (("UPR" === t || "DWNR" === t) && n.tick && n.tick("UPR" === t ? 1 : -1, e), "OKR" === t || "OKL" === t && s.cursor === r) return this.closeMenu();
      "OKL" === t && n.ok && n.ok()
    }
    openKeyboard(t, e, s) {
      this.kb = {
        text: t,
        cursor: 0,
        max: e,
        done: s,
        back: this.screen
      }, this.screen = "keyboard"
    }
    pressKeyboard(t) {
      let e = this.kb,
        s = C + 1,
        i = S.length,
        r = Math.ceil(i / 12) - 1;
      "DWNL" === t && (e.cursor = (e.cursor + 1) % s), "UPL" === t && (e.cursor = (e.cursor - 1 + s) % s), "UPR" === t && (e.cursor === T || e.cursor === C ? e.cursor = 0 : e.cursor === R ? e.cursor = C : e.cursor + 12 < i ? e.cursor += 12 : Math.floor(e.cursor / 12) < r ? e.cursor = R : e.cursor = e.cursor % 12 < 9 ? T : C), "DWNR" === t && (e.text = e.text.slice(0, -1)), "OKR" === t && (this.screen = e.back), "OKL" === t && (e.cursor === C ? (e.done(e.text), this.screen = e.back) : e.cursor === R ? e.text = e.text.slice(0, -1) : e.text.length < e.max ? e.text += e.cursor === T ? " " : S[e.cursor] : this.beep([40]))
    }
    startCal() {
      this.calStep = "step1", this.screen = "cal"
    }
    pressCal(t) {
      switch (this.calStep) {
        case "step1":
          "OKR" === t && (this.screen = "menu"), "OKL" === t && (this.calStep = "wait", this.motor.started = this.now);
          return;
        case "run":
          "OKR" === t && this.host.cancelTask();
          return;
        case "sens":
          ("UPR" === t || "DWNR" === t) && (this.calSens = y(this.calSens, 99, 0, 1, "UPR" === t ? 1 : -1, !0)), ("OKL" === t || "OKR" === t) && (this.calStep = "mem");
          return;
        case "mem":
          if (("UPR" === t || "DWNR" === t) && (this.calSlot = y(this.calSlot, 4, 0, 1, "UPR" === t ? 1 : -1, !0)), "OKL" === t) {
            let {
              min: t,
              max: s
            } = this.host.calSamples(), i = this.calSlot;
            this.editSettings(r => {
              for (let n = 0; n < e.NUM_SENSOR; n++) r.calMin[n][i] = Math.trunc(23 * t[n] / 10), r.calMax[n][i] = Math.trunc(9 * s[n] / 10);
              r.sensorSensitivity = this.calSens, r.thisScanMemory = i, (0, e.applyLimits)(r, i)
            }), this.openCheck(i, !0)
          }
      }
    }
    check;
    openCheck(t, e) {
      this.check = {
        cal: t,
        setMenu: 0,
        color: 0,
        fromCal: e
      }, this.checkSel = 7, this.editSettings(e => e.thisScanMemory = t), this.screen = "check"
    }
    pressCheck(t) {
      let s = this.check,
        i = this.checkSel;
      if ("OKL" === t && (this.checkSel = (i + 1) % e.NUM_SENSOR), "UPL" === t && (s.setMenu = y(s.setMenu, 5, 0, 1, 1, !0)), "DWNL" === t && (s.setMenu = y(s.setMenu, 5, 0, 1, -1, !0)), "OKR" === t) return void(s.fromCal ? this.closeMenu() : this.screen = "menu");
      if ("UPR" !== t && "DWNR" !== t) return;
      let r = "UPR" === t ? 1 : -1,
        n = (this.held.get(t)?.t0 ?? this.now) < this.now - 1e3;
      switch (s.setMenu) {
        case 0:
          return this.editSettings(t => {
            let e = 0 === s.color ? t.limBlack : t.limWhite;
            e[i][s.cal] = y(e[i][s.cal], 4095, 0, n && e[i][s.cal] % 5 == 0 ? 100 : 1, r, !0)
          });
        case 1:
          return s.cal = y(s.cal, 4, 0, 1, r, !0), this.editSettings(t => t.thisScanMemory = s.cal);
        case 2:
          return this.editSettings(t => {
            t.sensorSensitivity = y(t.sensorSensitivity, 99, 0, 1, r, !0), (0, e.applyLimits)(t, s.cal)
          });
        case 3:
          s.color = +(0 === s.color);
          return;
        case 4:
          return this.editSettings(t => t.calMax[i][s.cal] = y(t.calMax[i][s.cal], 4095, 0, n && t.calMax[i][s.cal] % 5 == 0 ? 10 : 1, r, !0));
        case 5:
          return this.editSettings(t => t.calMin[i][s.cal] = y(t.calMin[i][s.cal], 4095, 0, n && t.calMin[i][s.cal] % 5 == 0 ? 10 : 1, r, !0))
      }
    }
    pressExpert(t, s) {
      let i = this.idx(),
        r = 5 === i.ACT,
        n = r ? 5 : 15;
      this.xCursor > n && (this.xCursor = n);
      let h = this.xCursor;
      if ("OKR" === t) return void(this.xSub ? this.xSub = !1 : this.leavePlan());
      if ("DWNL" === t || "UPL" === t) {
        let e = "DWNL" === t ? 1 : -1;
        this.xSub ? this.xSubCur = y(this.xSubCur, 1, 0, 1, e, !0) : this.xCursor = y(this.xCursor, n, 0, 1, e, !0);
        return
      }
      if ("OKL" === t) {
        if ((11 === h || 15 === h) && (this.xSub = !0, this.xSubCur = 0), 1 === h && !this.editCp) {
          if (0 === this.selIndex) return this.showInfo("Can't change sensor type for index 0", !1, 1e3, "planx");
          this.setIdx({
            sensor_type: +(0 === i.sensor_type)
          })
        }
        6 === h && this.setIdx({
          mode_delay: (i.mode_delay + 1) % 4
        }), 10 === h && this.setIdx({
          mode_TA: (i.mode_TA + 1) % 4
        }), 14 === h && this.setIdx({
          mode_TB: (i.mode_TB + 1) % 4
        });
        return
      }
      let a = "UPR" === t ? 1 : -1,
        l = t => s && t % 10 == 0 ? 10 : 1;
      switch (h) {
        case 0:
          this.editCp || (this.selIndex = y(this.selIndex, e.INDEX_PER_PLAN - 1, 0, s && this.selIndex % 10 == 0 ? 10 : 1, a, !0));
          return;
        case 1:
          1 === i.sensor_type && this.setIdx({
            sensor_value: y(i.sensor_value, e.SENSOR_MODE.length - 1, 0, 1, a, !0)
          });
          return;
        case 2: {
          let t = y(i.ACT, 5, 0, 1, a, !0),
            s = {
              ACT: t
            };
          return 5 === t ? Object.assign(s, {
            L: this.host.activePlan(),
            R: 0
          }) : e.DEFAULT_ACTION[t] && Object.assign(s, e.DEFAULT_ACTION[t]), this.setIdx(s)
        }
        case 3:
          return this.setIdx({
            B: y(i.B, 99, 0, 1, a, !0)
          });
        case 4:
          return this.setIdx({
            L: r ? y(i.L, e.NUM_PLANS - 1, 0, 1, a, !0) : y(i.L, 255, -255, l(i.L), a, !0)
          });
        case 5:
          return this.setIdx({
            R: r ? y(i.R, e.INDEX_PER_PLAN - 1, 0, l(i.R), a, !0) : y(i.R, 255, -255, l(i.R), a, !0)
          });
        case 6: {
          let t = 1 !== i.mode_delay;
          return this.setIdx({
            D: y(i.D, t ? 9999 : 500, t ? 0 : -500, l(i.D), a, !0)
          })
        }
        case 7:
          return this.setIdx({
            gripper_status: y(i.gripper_status, 6, 0, 1, a, !0)
          });
        case 8:
          return this.setIdx({
            fan_status: y(i.fan_status, 9, 0, 1, a, !0)
          });
        case 9:
          return this.setIdx({
            SA: y(i.SA, 255, 0, l(i.SA), a, !0)
          });
        case 10:
          return this.setIdx({
            TA: y(i.TA, 99999, 0, l(i.TA), a, !0)
          });
        case 11:
          if (!this.xSub) return;
          if (0 === this.xSubCur) return this.setIdx({
            line_color: y(i.line_color, 1, 0, 1, a, !0)
          });
          return this.setIdx({
            PID_NUM: y(i.PID_NUM, e.NUM_PID - 1, 0, 1, a, !0)
          });
        case 12:
          return this.setIdx({
            RUN_MODE: y(i.RUN_MODE, 2, 0, 1, a, !0)
          });
        case 13:
          return this.setIdx({
            SB: y(i.SB, 255, 0, l(i.SB), a, !0)
          });
        case 14:
          return this.setIdx({
            TB: y(i.TB, 99999, 0, l(i.TB), a, !0)
          });
        case 15:
          if (!this.xSub) return;
          if (0 === this.xSubCur) return this.setIdx({
            SB_MODE: y(i.SB_MODE, 1, 0, 1, a, !0)
          });
          return this.setIdx({
            NUM_CAL: y(i.NUM_CAL, 4, 0, 1, a, !0)
          })
      }
    }
    render(t) {
      if (t.clear(), this.info) return this.info.loading ? ((0, i.drawFont)(t, 34, 0, "LOADING", !1), (0, i.displayTextCenter)(t, this.info.text, 25)) : this.info.plain ? (0, i.displayTextCenter)(t, this.info.text, 30) : (0, i.information)(t, this.info.text, this.info.ok);
      switch (this.screen) {
        case "planx":
          return this.drawExpert(t);
        case "main":
          return this.drawMain(t);
        case "menu":
          return this.drawMenu(t);
        case "keyboard":
          return this.drawKeyboard(t);
        case "cal":
          return this.drawCal(t);
        case "check":
          return this.drawCheck(t);
        case "motor":
          return this.drawMotor(t);
        case "home":
          return this.drawHome(t);
        case "plan":
          return this.drawPlan(t);
        case "advance":
          return (0, i.setTitle)(t, `${i.CHAR_BACK_ARROW} Advance i:${g(this.selIndex)}`), (0, i.updateMenu)(t, x, this.advCursor);
        case "confirm":
          return (0, i.confirmation)(t, this.conf.text, this.confirmYes, this.conf.yes, this.conf.no);
        case "ready":
          return (0, i.displayTextCenter)(t, "Ready to go", 30);
        case "running":
          return (0, i.displayTextCenter)(t, "Running...", 56);
        case "finish":
          return this.drawFinish(t)
      }
    }
    drawMain(t) {
      let e = this.mainItems();
      (0, i.setTitle)(t, "MAIN MENU");
      let s = this.mainCursor,
        n = e.length - 1,
        h = [17, 45, 73, 101],
        a = s % 4,
        l = s - a;
      t.fillRect(0, h[a], 123, 23, i.WHITE);
      for (let s = 0; s < 4; s++) {
        let n = e[l + s];
        if (!n) continue;
        let o = a === s;
        (0, i.drawFont)(t, 26, h[s] + 2, n[0], o), (0, i.displayText)(t, 26, h[s] + 14, n[1], o ? i.BLACK : i.WHITE), t.drawBitmap(2, h[s] + 2, r.MAIN_ICONS[n[2]], 19, 19, o ? i.BLACK : i.WHITE)
      }
      t.line(126, 17, 126, 124, i.WHITE), t.fillRect(125, 0 === s ? 17 : 17 + Math.trunc(103 * s / n), 3, 4, i.WHITE);
      let o = String(s + 1);
      (0, i.displayText)(t, 126 - 6 * o.length, 1, o, i.WHITE)
    }
    drawMenu(t) {
      let e = this.menus[this.menus.length - 1];
      if (!e) return;
      let s = e.rows();
      e.cursor > s.length - 1 && (e.cursor = s.length - 1), (0, i.setTitle)(t, e.title), (0, i.updateMenu)(t, s.map(t => [t.label(), t.value?.() ?? ""]), e.cursor)
    }
    drawKeyboard(t) {
      let e = this.kb;
      t.drawRoundRect(6, 4, 116, 12, 3, i.WHITE), t.setTextColor(i.WHITE), t.setCursor(10, 6), t.print(e.text.length > 18 ? "..." + e.text.slice(-15) : e.text);
      let s = (e, s, r, n, h, a) => {
          let l = 4 + 10 * s,
            o = 20 + 12 * e,
            c = 9 * r + (r - 1) * 1,
            d = a ? Math.max(l, l + Math.trunc((c - (6 * n.length - 1)) / 2)) : l + 2;
          h ? t.fillRoundRect(l, o, c, 11, 2, i.WHITE) : t.drawRoundRect(l, o, c, 11, 2, i.WHITE), t.setTextColor(h ? i.BLACK : i.WHITE), t.setCursor(d, o + 2), t.print(n), t.setTextColor(i.WHITE)
        },
        r = S.length;
      for (let t = 0; t < r; t++) s(Math.floor(t / 12), t % 12, 1, S[t], e.cursor === t, !1);
      let n = Math.ceil(r / 12);
      s(n - 1, r % 12, 12 - r % 12, "del", e.cursor === R, !0), s(n, 0, 9, "space", e.cursor === T, !0), s(n, 9, 3, "OK", e.cursor === C, !0)
    }
    drawCalStep(t, e, s) {
      t.fillRect(23, 0, 4, 18, i.WHITE), t.drawBitmap(9, 20, r.ROBOT_ICON, 32, 32, i.WHITE), t.fillRect(23, 52, 4, 10, i.WHITE), t.drawCircle(60, 7, 7, i.WHITE), t.setTextColor(i.WHITE), t.setCursor(75, 4), t.print("Step"), t.fillRoundRect(93, 49, 30, 15, 5, i.WHITE), t.setTextColor(i.BLACK, i.WHITE), t.setCursor(103, 53), t.print("OK"), t.setTextColor(i.WHITE), t.setCursor(58, 4), t.print(String(e)), s.forEach((e, s) => {
        t.setCursor(58, 18 + 10 * s), t.print(e)
      })
    }
    drawCal(t) {
      switch (this.calStep) {
        case "step1":
          return this.drawCalStep(t, 1, ["Put Center", "the line", ""]);
        case "wait":
          return (0, i.displayTextCenter)(t, "Waiting..", 35);
        case "run":
          return (0, i.drawFont)(t, 34, 0, "LOADING", !1), (0, i.displayTextCenter)(t, "Calibrating Line Sensor, Please Wait...", 25);
        case "sens":
          return this.drawCalStep(t, 2, ["Set sensor", "sensivity", `${String(this.calSens).padStart(2,"0")}%`]);
        case "mem":
          this.drawCalStep(t, 3, ["Select cal.", "memory to", "save data"]), t.setCursor(50, 53), t.print(`CAL:${this.calSlot}`)
      }
    }
    drawCheck(t) {
      let s = this.check,
        r = this.host.settings(),
        n = this.checkSel,
        h = s.cal,
        a = this.host.adc(),
        l = (14 - n) * 8;
      for (let e of ((0, i.fillTriangle)(t, l, 32, l + 3, 28, l + 6, 32, i.WHITE), [
          [2, 0, 35, 13],
          [39, 0, 23, 13],
          [65, 0, 38, 13],
          [105, 0, 20, 13],
          [2, 51, 60, 13],
          [2, 35, 60, 13],
          [66, 51, 60, 13],
          [66, 35, 60, 13]
        ])) t.drawRoundRect(e[0], e[1], e[2], e[3], 3, i.WHITE);
      for (let n = 0; n < e.NUM_SENSOR; n++) {
        let e = r.calMin[n][h],
          l = r.calMax[n][h],
          o = l > e ? (a[n] - e) / (l - e) : 0;
        1 === s.color && (o = 1 - o);
        let c = Math.max(1, Math.min(10, Math.round(10 * o)));
        t.fillRect(113 - (1 + 8 * n), 16 + (10 - c), 7, c, i.WHITE)
      }
      let o = [
        [2, 51, 60, 13],
        [2, 0, 35, 13],
        [39, 0, 23, 13],
        [65, 0, 38, 13],
        [66, 35, 60, 13],
        [66, 51, 60, 13]
      ][s.setMenu];
      t.fillRoundRect(o[0], o[1], o[2], o[3], 3, i.WHITE);
      let c = (e, s, r, n) => {
          n ? t.setTextColor(i.BLACK, i.WHITE) : t.setTextColor(i.WHITE), t.setCursor(e, s), t.print(r)
        },
        d = t => String(Math.max(0, Math.trunc(t))).padStart(4, "0"),
        u = 0 === s.color ? r.limBlack[n][h] : r.limWhite[n][h];
      c(110, 3, String(n).padStart(2, "0"), !1), c(69, 3, 0 === s.color ? "BLACK" : "WHITE", 3 === s.setMenu), c(5, 3, `Cal:${h}`, 1 === s.setMenu), c(42, 3, `${String(r.sensorSensitivity).padStart(2,"0")}%`, 2 === s.setMenu), c(6, 38, `Read:${d(a[n])}`, !1), c(6, 54, `Limt:${d(u)}`, 0 === s.setMenu), c(70, 38, `High:${d(r.calMax[n][h])}`, 4 === s.setMenu), c(70, 54, `Low :${d(r.calMin[n][h])}`, 5 === s.setMenu), t.setTextColor(i.WHITE), (0, i.displayTextCenter)(t, "OKL: next sensor", 80), (0, i.displayTextCenter)(t, "UPL/DWNL: field", 92), (0, i.displayTextCenter)(t, "UPR/DWNR: value", 104)
    }
    drawMotor(t) {
      let e = this.host.task();
      if (0 === e.step) return (0, i.displayTextCenter)(t, "Motor Testing Process", 30);
      (0, i.displayTextCenter)(t, `Motor Testing ${e.step}/3`, 2), (0, i.displayTextCenter)(t, e.label, 14);
      let s = Math.max(0, Math.trunc(e.remainMs)),
        r = `${Math.floor(s/1e3)}.${Math.floor(s%1e3/100)}s`;
      O(t, Math.trunc((128 - 12 * r.length) / 2), 28, r, i.WHITE), t.drawRect(4, 46, 120, 5, i.WHITE), t.fillRect(4, 46, Math.trunc(120 * s / Math.max(1, e.phaseMs)), 5, i.WHITE), (0, i.displayTextCenter)(t, "OKR: Stop", 55)
    }
    drawExpert(t) {
      let s = this.idx(),
        r = 5 === s.ACT,
        n = this.xCursor,
        h = i.WHITE,
        a = i.BLACK,
        l = t => n === t ? a : h;
      for (let [e, s, i, r] of [
          [0, 11, 128, 1],
          [0, 29, 128, 1],
          [0, 127, 128, 1],
          [0, 29, 1, 99],
          [63, 29, 1, 99],
          [127, 29, 1, 99],
          [0, 100, 64, 1],
          [64, 85, 64, 1]
        ]) t.fillRect(e, s, i, r, h);
      if ((n <= 5 || !r) && t.fillRect(...{
          0: [0, 0, 128, 11],
          1: [0, 12, 128, 15],
          2: [1, 30, 62, 14],
          3: [1, 44, 62, 14],
          4: [1, 58, 62, 14],
          5: [1, 72, 62, 14],
          6: [1, 86, 62, 14],
          7: [1, 100, 62, 14],
          8: [1, 114, 62, 14],
          9: [63, 30, 64, 14],
          10: [63, 44, 64, 14],
          11: [63, 58, 64, 14],
          12: [63, 72, 64, 14],
          13: [63, 86, 64, 14],
          14: [63, 100, 64, 14],
          15: [63, 114, 64, 14]
        } [n], h), this.editCp ? (0, i.displayText)(t, 20, 2, `CP${this.editCp} after i:${g(this.plan().settings.cpIndex[this.editCp]??0)}`, l(0)) : (0, i.displayText)(t, 23, 2, `SET P${this.host.activePlan()+1} - I:${g(this.selIndex)}`, l(0)), 1 === s.sensor_type) {
        let r = e.SENSOR_MODE[s.sensor_value] ?? 0;
        for (let e = 0; e < 14; e++) {
          let s = r >> e & 1 ? 7 : 1;
          t.fillRect(95 - (1 + 5 * e), 16 + (7 - s), 4, s, l(1))
        }(0, i.displayText)(t, 11, 16, m[e.LSM[s.sensor_value] ?? 0], l(1)), (0, i.displayText)(t, 105, 16, String(s.sensor_value).padStart(2, "0"), l(1))
      } else(0, i.displayText)(t, 28, 16, "Motion/Direct", l(1));
      if ((0, i.drawFont)(t, 13, 32, L[s.ACT], 2 === n), (0, i.drawFont)(t, 3, 46, "B", 3 === n), (0, i.displayText)(t, 14, 48, `:${String(s.B).padStart(2,"0")}`, l(3)), (0, i.drawFont)(t, 3, 60, r ? "P" : "L", 4 === n), (0, i.displayText)(t, 14, 62, r ? `:${s.L+1}` : `:${_(s.L,3)}`, l(4)), (0, i.drawFont)(t, 3, 74, r ? "i" : "R", 5 === n), (0, i.displayText)(t, 14, 76, `:${_(s.R,3)}`, l(5)), r) return;
      (0, i.drawFont)(t, 3, 88, "D", 6 === n), (0, i.displayText)(t, 14, 90, `:${_(s.D,4)}`, l(6)), (0, i.displayText)(t, 47, 90, ["mS", "dg", "eL", "eR"][s.mode_delay], l(6)), (0, i.displayText)(t, 3, 104, "GRP:" + ["STBNY", "PICK", "PICK", "PICK", "DROP", "DROP", "DROP"][s.gripper_status] + ["", "1", "2", "3", "1", "2", "3"][s.gripper_status], l(7)), (0, i.displayText)(t, 3, 117, "FAN:" + (0 === s.fan_status ? "OFF" : `ON${s.fan_status}`), l(8)), (0, i.drawFont)(t, 67, 32, "SA", 9 === n), (0, i.displayText)(t, 88, 34, `:${g(s.SA)}`, l(9)), (0, i.displayText)(t, 67, 48, `t:${String(s.TA).padStart(5,"0")}`, l(10)), (0, i.displayText)(t, 111, 48, ["mS", "cm", "eL", "eR"][s.mode_TA], l(10));
      let o = (t, e) => n === t && this.xSub && this.xSubCur === e,
        c = (t, e) => o(t, e) ? h : n === t ? a : h;
      o(11, 0) && t.fillRect(66, 60, 20, 10, a), o(11, 1) && t.fillRect(99, 60, 25, 10, a), (0, i.displayText)(t, 67, 61, 1 === s.line_color ? "WHT" : "BLK", c(11, 0)), (0, i.displayText)(t, 100, 61, `${this.host.controlName()}${s.PID_NUM+1}`, c(11, 1)), (0, i.displayText)(t, 67, 75, ["F.CENTER", "F.LEFT", "F.RIGHT"][s.RUN_MODE], l(12)), (0, i.drawFont)(t, 67, 88, "SB", 13 === n), (0, i.displayText)(t, 88, 90, `:${g(s.SB)}`, l(13)), (0, i.displayText)(t, 67, 104, `t:${String(s.TB).padStart(5,"0")}`, l(14)), (0, i.displayText)(t, 111, 104, ["mS", "cm", "eL", "eR"][s.mode_TB], l(14)), o(15, 0) && t.fillRect(66, 116, 26, 10, a), o(15, 1) && t.fillRect(99, 116, 26, 10, a), (0, i.displayText)(t, 67, 117, 1 === s.SB_MODE ? "FREE" : "LOCK", c(15, 0)), (0, i.displayText)(t, 100, 117, `CAL${s.NUM_CAL}`, c(15, 1))
    }
    drawHome(t) {
      let e = this.plan().settings,
        s = this.homeCursor;
      t.fillRect(3, 54, 122, 18, 0 === s ? i.WHITE : i.BLACK), t.fillRect(3, 73, 122, 15, 1 === s ? i.WHITE : i.BLACK), t.fillRect(3, 89, 122, 16, 2 === s ? i.WHITE : i.BLACK), t.fillRect(2, 106, 81, 15, 3 === s ? i.WHITE : i.BLACK), t.fillRect(84, 106, 41, 15, 4 === s ? i.WHITE : i.BLACK), (0, i.drawFont)(t, 18, 58, `SET PLAN ${this.host.activePlan()+1}`, 0 === s);
      let n = (e, s, r) => (0, i.displayText)(t, Math.max(0, Math.floor((128 - 6 * s.length) / 2)), e, s, r);
      for (let [r, h, a, l] of(n(77, `Stop i:${g(e.stopAtIndex)} ${M[e.stopAtStep]}`, 1 === s ? i.BLACK : i.WHITE), n(93, 0 === e.selectedCp ? "Checkpoint START" : `Checkpoint ${e.selectedCp} i:${g(e.cpIndex[e.selectedCp]??0)}`, 2 === s ? i.BLACK : i.WHITE), (0, i.displayText)(t, 6, 110, "to MAIN MENU", 3 === s ? i.BLACK : i.WHITE), (0, i.displayText)(t, 90, 110, `V:${g(e.defaultSpeed)}`, 4 === s ? i.BLACK : i.WHITE), [
          [1, 56, 1, 66],
          [2, 55, 1, 67],
          [125, 55, 1, 67],
          [126, 56, 1, 66],
          [4, 53, 120, 1],
          [3, 72, 122, 1],
          [3, 88, 122, 1],
          [3, 105, 122, 1],
          [3, 121, 122, 1],
          [83, 106, 1, 15],
          [3, 54, 1, 1],
          [124, 54, 1, 1]
        ])) t.drawRect(r, h, a, l, i.WHITE);
      let h = [e.planName, "Robot Stop Position", "Choose Checkpoint", "Press OK Enter Menu", "Change Default Speed"][s];
      (0, i.displayTextCenter)(t, h, 37);
      let a = this.host.sensorBits();
      for (let e = 0; e < 14; e++) {
        let s = a >> e & 1 ? 10 : 1;
        t.fillRect(113 - (1 + 8 * e), 20 + (10 - s), 7, s, i.WHITE)
      }
      let l = this.host.settings().botName,
        o = 6 * l.length;
      l !== this.nameScroll.text && (this.nameScroll = {
        text: l,
        t0: this.now
      });
      let c = o <= 37 ? 42 + Math.floor((37 - o) / 2) : 79 - Math.floor((this.now - this.nameScroll.t0) / 60) % (37 + o + 1);
      t.wrap = !1, t.setCursor(c, 6), t.print(l), t.wrap = !0, t.fillRect(0, 5, 42, 10, i.BLACK), t.fillRect(79, 5, 49, 10, i.BLACK);
      let d = `${this.host.battery().toFixed(1)}V`;
      (0, i.displayText)(t, Math.max(0, 115 - 6 * d.length), 6, d, i.WHITE), t.drawRoundRect(117, 6, 9, 7, 2, i.WHITE), t.fillRoundRect(126, 7, 1, 5, 1, i.WHITE), t.drawBitmap(0, 5, r.ICON_WIFI, 12, 9, i.WHITE), t.drawBitmap(17, 5, r.ICON_BT, 6, 9, i.WHITE), e.inverseStatus && Math.floor(this.now / 300) % 2 != 0 || t.drawBitmap(28, 5, r.ICON_INVERSE, 8, 9, i.WHITE)
    }
    drawPlan(t) {
      let s = this.idx(),
        r = 5 === s.ACT,
        M = this.isSelectIndex,
        f = this.isMenu,
        x = this.isSubmenu;
      t.fillRect(0, 0, 128, 13, M ? i.WHITE : i.BLACK), this.editCp ? (0, i.displayText)(t, 3, 3, `CP${this.editCp} Action i:${g(this.plan().settings.cpIndex[this.editCp]??0)}`, M ? i.BLACK : i.WHITE) : (0, i.displayText)(t, 16, 3, `SET P${this.host.activePlan()+1} - i:${g(this.selIndex)}`, M ? i.BLACK : i.WHITE), t.line(0, 13, 127, 13, i.WHITE);
      let S = 5 * Math.floor(this.cursorMenu / 5);
      for (let e = 0; e < 5; e++) {
        let s = S + e,
          r = 19 + 22 * e;
        if (s > 9) continue;
        let n = this.cursorMenu === s && !M;
        f && n ? t.fillRect(0, r, 15, 17, i.WHITE) : (x && n && t.fillRect(3, r + 3, 9, 11, i.WHITE), t.drawRect(0, r, 15, 17, i.WHITE)), (0, i.displayText)(t, 5, r + 5, "TABCDEFGHI" [s], (x || f) && n ? i.BLACK : i.WHITE)
      }
      let R = (t, e) => this.cursorMenu === t && x && this.cursorSub === e ? i.BLACK : i.WHITE;
      for (let M = 0; M < 5; M++) {
        let f = S + M,
          x = 19 + 22 * M,
          T = x + 10;
        switch (f) {
          case 0:
            1 === s.sensor_type ? ((0, i.displayText)(t, 20, x, "If Line sensor", R(0, 0)), (0, i.displaySensorBit)(t, e.SENSOR_MODE[s.sensor_value] ?? 0, 100, T), (0, i.displayText)(t, 108, T, m[e.LSM[s.sensor_value] ?? 0], i.WHITE), (0, i.displayText)(t, 108, x, String(s.sensor_value).padStart(2, "0"), i.WHITE)) : ((0, i.displayText)(t, 20, x, "Motion", R(0, 0)), (0, i.displayText)(t, 20, T, "Not Use Sensor", i.WHITE));
            break;
          case 1:
            (0, i.displayText)(t, 20, x, "Then " + n[s.ACT], R(1, 0)), r ? ((0, i.displayText)(t, 20, T, `P:${s.L+1}`, R(1, 1)), (0, i.displayText)(t, 58, T, `i:${g(s.R)}`, R(1, 2))) : ((0, i.displayText)(t, 20, T, s.L < 0 ? `L${_(s.L,4)}` : `L:${_(s.L,3)}`, R(1, 1)), (0, i.displayText)(t, 58, T, s.R < 0 ? `R${_(s.R,4)}` : `R:${_(s.R,3)}`, R(1, 2)), (0, i.displayText)(t, 96, T, `b:${String(s.B).padStart(2,"0")}`, R(1, 3)));
            break;
          case 2:
            (0, i.displayText)(t, 20, x, n[s.ACT] + " for", i.WHITE), (0, i.displayText)(t, 20, T, s.D >= 0 ? `d:${_(s.D,4)}` : `d:-${String(-s.D).padStart(3,"0")}`, R(2, 0)), (0, i.displayText)(t, 65, T, h[s.mode_delay], R(2, 1));
            break;
          case 3:
            (0, i.displayText)(t, 20, x, "Run on line", i.WHITE), (0, i.displayText)(t, 20, T, c[s.line_color], R(3, 0));
            break;
          case 4:
            (0, i.displayText)(t, 20, x, "Then set Fan", i.WHITE), (0, i.displayText)(t, 20, T, d[s.fan_status], R(4, 0));
            break;
          case 5:
            (0, i.displayText)(t, 20, x, "Then Gripper", i.WHITE), (0, i.displayText)(t, 20, T, u[s.gripper_status], R(5, 0));
            break;
          case 6:
            (0, i.displayText)(t, 20, x, "Then Set SA", i.WHITE), (0, i.displayText)(t, 20, T, `v:${g(s.SA)}`, R(6, 0)), (0, i.displayText)(t, 55, T, P(s.TA), R(6, 1)), (0, i.displayText)(t, 94, T, a[s.mode_TA], R(6, 2));
            break;
          case 7:
            (0, i.displayText)(t, 20, x, "Then Set SB", i.WHITE), (0, i.displayText)(t, 20, T, `v:${g(s.SB)}`, R(7, 0)), (0, i.displayText)(t, 55, T, P(s.TB), R(7, 1)), (0, i.displayText)(t, 94, T, l[s.mode_TB], R(7, 2)), (0, i.displayText)(t, 109, T, o[s.SB_MODE], R(7, 3));
            break;
          case 8:
            (0, i.displayText)(t, 20, x, "Run SA with mode", i.WHITE), (0, i.displayText)(t, 20, T, p[s.RUN_MODE], R(8, 0));
            break;
          case 9:
            (0, i.displayText)(t, 20, x, "Run with Control", i.WHITE), (0, i.displayText)(t, 20, T, `${this.host.controlName()}:${s.PID_NUM+1}`, R(9, 0)), (0, i.displayText)(t, 55, T, `CAL:${s.NUM_CAL}`, R(9, 1)), this.editCp || (0, i.displayText)(t, 105, T, "...", R(9, 2))
        }
      }
    }
    drawFinish(t) {
      let e = this.host.finished();
      if (!e) return;
      t.drawBitmap(5, 32, r.CLOCK_IMG, 32, 32, i.WHITE);
      let s = Math.round(e.timeMs),
        n = Math.floor(s / 1e3) % 60,
        h = Math.floor(s / 6e4),
        a = Math.floor(s % 1e3 / 10);
      O(t, 43, 49, `${String(h).padStart(2,"0")}:${String(n).padStart(2,"0")}`, i.WHITE), t.setCursor(102, 56), t.print(`.${String(a).padStart(2,"0")}`), t.fillRect(0, 72, 128, 24, i.WHITE), (0, i.displayText)(t, 43, 36, "ROBOT STOP AT", i.WHITE), O(t, 10, 78, `P${e.plan}`, i.BLACK), O(t, 50, 78, `I:${g(e.index)}`, i.BLACK), e.lostLine && (0, i.displayTextCenter)(t, "LOST LINE", 102)
    }
  }

  function O(t, e, s, i, n) {
    for (let h = 0; h < i.length; h++) {
      let a = i.charCodeAt(h);
      for (let i = 0; i < 5; i++) {
        let l = r.GLCD[5 * a + i] ?? 0;
        for (let r = 0; r < 8; r++) 1 & l && t.fillRect(e + 12 * h + 2 * i, s + 2 * r, 2, 2, n), l >>= 1
      }
    }
  }
  t.s(["RobotUi", () => w])
}, {
  776710: _fw,
  207294: _fw,
  838462: _lcd,
  668985: _lcd,
});

export const { RobotUi } = _mod;
