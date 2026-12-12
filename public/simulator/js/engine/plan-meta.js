/**
 * Ichibot Simulator — Plan Metadata, Labels & Checksum Helpers (Vanilla ES Module)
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

const _meta = __runFactory(t => {
  "use strict";
  let e = ["sensor_type", "sensor_value", "ACT", "D", "B", "mode_delay", "L", "R", "fan_status", "gripper_status", "SA", "SB", "TA", "TB", "line_color", "mode_TA", "mode_TB", "SB_MODE", "RUN_MODE", "PID_NUM", "NUM_CAL"],
    r = ["OFF", "ON 1 SECOND", "ON 2 SECOND", "ON 3 SECOND", "ON 4 SECOND", "ON 5 SECOND", "ON 6 SECOND", "ON 7 SECOND", "ON 8 SECOND", "ON 9 SECOND"],
    n = ["FORWARD", "Turn LEFT", "Turn RIGHT", "BACKWARD", "PAUSE", "JUMP PLAN"],
    i = ["STAND BY", "PICK 1", "PICK 2", "PICK 3", "DROP 1", "DROP 2", "DROP 3"],
    o = t => t >= 2 && t <= 5,
    a = [1560, 8193, 12291, 14343, 15375, 15903, 1, 3, 7, 31, 483, 966, 972, 8192, 12288, 14336, 15872, 12768, 6384, 3312, 16383, 0, 16383, 1, 2, 4, 8, 16, 32, 64, 128, 256, 512, 1024, 2048, 4096, 8192],
    s = [2, 1, 1, 1, 1, 1, 0, 0, 0, 0, 1, 1, 1, 0, 0, 0, 0, 1, 1, 1, 2, 2, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
    f = {
      0: "OR",
      1: "XOR",
      2: "EQUAL"
    },
    u = [{
      key: "indexNo",
      label: "Index",
      width: "40px",
      editable: !1
    }, {
      key: "trigger",
      label: "Trigger",
      width: "100px",
      editable: !0,
      inputType: "trigger"
    }, {
      key: "ACT",
      label: "Action",
      width: "60px",
      editable: !0,
      inputType: "select",
      options: n.map((t, e) => ({
        label: t,
        value: e
      })),
      bgColor: "bg-blue-500/5"
    }, {
      key: "B",
      label: "Break",
      width: "35px",
      editable: !0,
      min: 0,
      max: 99,
      bgColor: "bg-blue-500/5"
    }, {
      key: "D",
      label: "Delay",
      width: "70px",
      editable: !0,
      inputType: "delay",
      min: 0,
      max: 9999,
      bgColor: "bg-blue-500/5"
    }, {
      key: "L",
      label: "Left",
      width: "35px",
      editable: !0,
      min: -255,
      max: 255,
      bgColor: "bg-blue-500/5"
    }, {
      key: "R",
      label: "Right",
      width: "35px",
      editable: !0,
      min: -255,
      max: 255,
      bgColor: "bg-blue-500/5"
    }, {
      key: "fan_status",
      label: "Fan",
      width: "60px",
      editable: !0,
      inputType: "select",
      options: r.map((t, e) => ({
        label: t,
        value: e
      }))
    }, {
      key: "gripper_status",
      label: "Gripper",
      width: "60px",
      editable: !0,
      inputType: "select",
      options: i.map((t, e) => ({
        label: t,
        value: e
      }))
    }, {
      key: "SA",
      label: "Speed A",
      width: "40px",
      editable: !0,
      min: 0,
      max: 255,
      bgColor: "bg-green-500/5"
    }, {
      key: "TA",
      label: "Timer A",
      width: "80px",
      editable: !0,
      inputType: "timer_a",
      min: 0,
      max: 99999,
      bgColor: "bg-green-500/5"
    }, {
      key: "SB",
      label: "Speed B",
      width: "40px",
      editable: !0,
      min: 0,
      max: 255,
      bgColor: "bg-orange-500/5"
    }, {
      key: "TB",
      label: "Timer B",
      width: "80px",
      editable: !0,
      inputType: "timer_b",
      min: 0,
      max: 99999,
      bgColor: "bg-orange-500/5"
    }, {
      key: "line_color",
      label: "Line",
      width: "45px",
      editable: !0,
      inputType: "select",
      options: [{
        label: "BLACK",
        value: 0
      }, {
        label: "WHITE",
        value: 1
      }]
    }, {
      key: "PID_NUM",
      label: "PID",
      width: "40px",
      editable: !0,
      inputType: "select",
      options: [0, 1, 2, 3, 4].map(t => ({
        label: `PID ${t+1}`,
        value: t
      }))
    }, {
      key: "NUM_CAL",
      label: "CAL",
      width: "35px",
      editable: !0
    }];

  function h(t) {
    let e = "";
    for (let r = 13; r >= 0; r--) e += t >> r & 1 ? "■" : "_";
    return e
  }

  function l(t, e) {
    if (0 === t) return "Direct not Use Sensor";
    if (o(t)) return `Analog ${t<=3?"A0":"A15"}, ambang 0-255`;
    if (e >= 0 && e < a.length) {
      let t = f[s[e]] ?? "";
      return h(a[e]) + " " + t
    }
    return String(e)
  }
  let c = new Set(["B", "D", "fan_status", "gripper_status", "SA", "TA", "SB", "TB", "line_color", "PID_NUM", "NUM_CAL"]),
    p = Array.from({
      length: 9
    }, (t, e) => ({
      label: `Plan ${e+1}`,
      value: e
    }));

  function y(t, e) {
    return "D" === t.key && 1 === e.mode_delay && 5 !== e.ACT ? {
      ...t,
      min: -500,
      max: 500
    } : 5 !== e.ACT ? t : "L" === t.key ? {
      ...t,
      label: "Plan tujuan",
      inputType: "select",
      options: p,
      format: t => `P:${t+1}`
    } : "R" === t.key ? {
      ...t,
      label: "Index tujuan",
      min: 0,
      max: 150,
      format: t => `i:${String(t).padStart(3,"0")}`
    } : c.has(t.key) ? {
      ...t,
      editable: !1,
      hidden: !0
    } : t
  }

  function d(t) {
    return 0 === t ? "LQR" : 1 === t ? "PID" : void 0
  }

  function g(t, e) {
    return e ? t.map(t => "PID_NUM" === t.key ? {
      ...t,
      label: e,
      options: t.options?.map(t => ({
        ...t,
        label: `${e} ${t.value+1}`
      })),
      format: t => `${e} ${t+1}`
    } : t) : t
  }

  function m(t) {
    let r = {},
      n = e => {
        let n = Number(t[e]),
          [i, o] = function(t, e) {
            switch (t) {
              case "sensor_type":
              case "ACT":
                return [0, 5];
              case "sensor_value":
                return 1 === e.sensor_type ? [0, 36] : [0, 255];
              case "D":
                return 1 === e.mode_delay ? [-500, 500] : [0, 9999];
              case "B":
                return [0, 99];
              case "mode_delay":
              case "mode_TA":
              case "mode_TB":
                return [0, 3];
              case "L":
                return 5 === e.ACT ? [0, 8] : [-255, 255];
              case "R":
                return 5 === e.ACT ? [0, 150] : [-255, 255];
              case "fan_status":
                return [0, 9];
              case "gripper_status":
                return [0, 6];
              case "SA":
              case "SB":
                return [0, 255];
              case "TA":
                return 1 === e.mode_TA ? [-99999, 99999] : [0, 99999];
              case "TB":
                return 1 === e.mode_TB ? [-99999, 99999] : [0, 99999];
              case "line_color":
              case "SB_MODE":
                return [0, 1];
              case "RUN_MODE":
                return [0, 2];
              case "PID_NUM":
              case "NUM_CAL":
                return [0, 4]
            }
          }(e, r);
        r[e] = Number.isInteger(n) && n >= i && n <= o ? n : 0
      };
    return ["sensor_type", "ACT", "mode_delay", "mode_TA", "mode_TB"].forEach(n), e.forEach(t => {
      t in r || n(t)
    }), r
  }
  t.s(["ACTION_LABELS", 0, n, "ACT_JUMP_PLAN", 0, 5, "COLUMNS", 0, u, "DELAY_MODE_LABELS", 0, ["mS", "degree", "encL", "encR"], "FAN_STATUS_LABELS", 0, r, "GRIPPER_STATUS_LABELS", 0, i, "LSM_LABELS", 0, f, "LSM_MODES", 0, s, "PAGE_SIZE", 0, 20, "RUN_MODE_LABELS", 0, ["FL.CENTER", "FL.LEFT", "FL.RIGHT"], "SB_MODE_LABELS", 0, ["LOCK", "FREE"], "SENSOR_MODES", 0, a, "SENSOR_TYPE_LABELS", 0, {
    0: "Motion",
    1: "If Line Sensor",
    2: "If A0 <",
    3: "If A0 >",
    4: "If A15 <",
    5: "If A15 >"
  }, "TA_MODE_LABELS", 0, ["mS", "cm", "encL", "encR"], "TB_MODE_LABELS", 0, ["mS", "cm", "encL", "encR"], "binaryToVisual", () => h, "columnForRow", () => y, "columnsForRunControl", () => g, "getSensorValueLabel", () => l, "isAnalogSensorType", 0, o, "normalizeIndexFields", () => m, "runControlName", () => d], 827291)
});
const _chk = __runFactory(t => {
  "use strict";
  let e = ["sensor_type", "sensor_value", "ACT", "D", "B", "mode_delay", "L", "R", "fan_status", "gripper_status", "SA", "SB", "TA", "TB", "line_color", "mode_TA", "mode_TB", "SB_MODE", "RUN_MODE", "PID_NUM", "NUM_CAL"];

  function r(t, n = 151, i = e) {
    let o = new Map;
    for (let e of t) {
      let t = Number(e.index ?? e.indexNo);
      Number.isInteger(t) && o.set(t, e)
    }
    let a = Math.min(Math.max(n, 0), 151),
      s = [];
    for (let t = 0; t < a; t++) {
      let e = o.get(t);
      if (!e) return null;
      let r = i.map(t => Math.trunc(Number(e[t] ?? 0)));
      if (r.some(t => !Number.isFinite(t))) return null;
      s.push([t, ...r].join(","))
    }
    return s.join("")
  }
  t.s(["CHECKSUM_FIELDS", 0, e, "CP_ACTION_COUNT", 0, 10, "TOTAL_INDEX", 0, 151, "checksumPayload", () => r])
});

export const { ACTION_LABELS, ACT_JUMP_PLAN, COLUMNS, DELAY_MODE_LABELS, FAN_STATUS_LABELS, GRIPPER_STATUS_LABELS, LSM_LABELS, LSM_MODES, PAGE_SIZE, RUN_MODE_LABELS, SB_MODE_LABELS, SENSOR_MODES, SENSOR_TYPE_LABELS, TA_MODE_LABELS, TB_MODE_LABELS, binaryToVisual, columnForRow, columnsForRunControl, getSensorValueLabel, isAnalogSensorType, normalizeIndexFields, runControlName } = _meta;
export const { CHECKSUM_FIELDS, CP_ACTION_COUNT, TOTAL_INDEX, checksumPayload } = _chk;
