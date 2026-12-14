/**
 * Ichibot Simulator — Tracks, SDF TrackSampler, Loader & Dynamic DB Track Helpers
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
  let e, r, n, i, o, a, s, f, u, h, l, c, p, y, d;

  function g(t, e, r, n) {
    let i = [{
        x: t,
        y: e
      }],
      o = r;
    for (let r of n)
      if ("S" === r[0]) {
        let n = Math.max(1, Math.ceil(r[1] / 5));
        for (let a = 1; a <= n; a++) i.push({
          x: t + Math.cos(o) * (r[1] * a) / n,
          y: e + Math.sin(o) * (r[1] * a) / n
        });
        t += Math.cos(o) * r[1], e += Math.sin(o) * r[1]
      } else {
        let [n, a, s] = r, f = "L" === n ? 1 : -1, u = t - Math.sin(o) * a * f, h = e + Math.cos(o) * a * f, l = Math.atan2(e - h, t - u), c = s * Math.PI / 180, p = Math.max(2, Math.ceil(a * c / 5));
        for (let t = 1; t <= p; t++) {
          let e = l + c * t * f / p;
          i.push({
            x: u + Math.cos(e) * a,
            y: h + Math.sin(e) * a
          })
        }
        o += f * c;
        let y = l + f * c;
        t = u + Math.cos(y) * a, e = h + Math.sin(y) * a
      } return {
      pts: i,
      end: {
        x: t,
        y: e,
        heading: o
      }
    }
  }

  function m(t, e = 300) {
    let r = 1 / 0,
      n = 1 / 0,
      i = -1 / 0,
      o = -1 / 0;
    for (let e of t)
      for (let t of e) r = Math.min(r, t.x), n = Math.min(n, t.y), i = Math.max(i, t.x), o = Math.max(o, t.y);
    return {
      minX: r - e,
      minY: n - e,
      maxX: i + e,
      maxY: o + e
    }
  }
  let b = Math.PI / 2;

  function x(t, e, r, n, i) {
    let o = {
      image: `/simulator/tracks/${t}.png`,
      sdf: `/simulator/tracks/${t}-sdf.png`,
      widthMm: r,
      heightMm: n,
      gridMm: 2
    };
    return {
      id: t,
      name: e,
      description: "",
      lineWidthMm: 18,
      lines: [],
      invertZones: [],
      start: i,
      raster: o,
      bounds: {
        minX: 0,
        minY: 0,
        maxX: r,
        maxY: n
      }
    }
  }
  let v = [{
    id: "oval",
    name: "Oval Latihan",
    lineWidthMm: 20,
    lines: e = [g(0, 0, 0, [
      ["S", 1200],
      ["L", 350, 180],
      ["S", 1200],
      ["L", 350, 180]
    ]).pts],
    invertZones: [],
    description: "Lintasan lingkaran tertutup: dua lurusan 1,2 m dan dua belokan radius 35 cm. Untuk mencoba LQR/PID dan kecepatan.",
    start: {
      x: 200,
      y: 0,
      heading: 0
    },
    bounds: m(e),
    finish: {
      a: {
        x: 600,
        y: -60
      },
      b: {
        x: 600,
        y: 60
      }
    }
  }, (r = g(0, 0, 0, [
    ["S", 900]
  ]), n = g(900, 0, -b, [
    ["S", 600]
  ]), i = g(900, -600, 0, [
    ["S", 1100]
  ]), o = g(1400, -300, -b, [
    ["S", 600]
  ]), a = g(2e3, -600, b, [
    ["S", 700]
  ]), s = g(1750, 100, 0, [
    ["S", 500]
  ]), {
    id: "siku",
    name: "Siku 90° dan Persimpangan",
    lineWidthMm: 20,
    lines: f = [r.pts, n.pts, i.pts, o.pts, a.pts, s.pts],
    invertZones: [],
    description: "Belokan siku kanan dan kiri, persimpangan +, lalu garis finish melintang. Butuh plan (contoh plan tersedia).",
    start: {
      x: 120,
      y: 0,
      heading: 0
    },
    bounds: m(f)
  }), {
    id: "warna",
    name: "Zona Warna Terbalik",
    lineWidthMm: 20,
    lines: u = [g(0, 0, 0, [
      ["S", 900],
      ["L", 300, 90],
      ["S", 600],
      ["L", 300, 90],
      ["S", 1500],
      ["L", 300, 90],
      ["S", 600],
      ["L", 300, 90],
      ["S", 600]
    ]).pts],
    invertZones: [{
      x: 300,
      y: 1050,
      w: 700,
      h: 300
    }],
    description: "Lintasan lingkaran dengan satu zona lantai hitam bergaris putih. Index harus mengganti Warna Garis di zona itu.",
    start: {
      x: 150,
      y: 0,
      heading: 0
    },
    bounds: m(u),
    finish: {
      a: {
        x: 400,
        y: -60
      },
      b: {
        x: 400,
        y: 60
      }
    }
  }, x("technowars", "Technowars 5", 2400, 4051, {
    x: 375,
    y: 241,
    heading: b
  }), {
    ...x("krpy", "KRPY Track 1", 6600, 3400, h = {
      x: 3089.5,
      y: 2745,
      heading: Math.PI
    }),
    starts: [{
      id: "red",
      label: "Merah",
      color: "#e11d48",
      start: h
    }, {
      id: "blue",
      label: "Biru",
      color: "#3b5bdb",
      start: {
        x: 3511.5,
        y: 2745,
        heading: 0
      }
    }]
  }, {
    ...x("krpy2", "KRPY Track 2", 6600, 4400, l = {
      x: 3035.5,
      y: 3740,
      heading: Math.PI
    }),
    lineWidthMm: 20,
    starts: [{
      id: "red",
      label: "Merah",
      color: "#e11d48",
      start: l
    }, {
      id: "blue",
      label: "Biru",
      color: "#3b5bdb",
      start: {
        x: 3457.5,
        y: 3740,
        heading: 0
      }
    }]
  }, {
    ...x("elsemar", "ELSEMAR 2026", 4500, 3500, c = {
      x: 123.5,
      y: 196,
      heading: 0
    }),
    starts: [{
      id: "red",
      label: "Merah",
      color: "#e11d48",
      start: c
    }, {
      id: "blue",
      label: "Biru",
      color: "#3b5bdb",
      start: {
        x: 4380.5,
        y: 3325,
        heading: Math.PI
      }
    }]
  }, {
    ...x("pe2026", "PE 2026 LF Advance", 4500, 8e3, p = {
      x: 485.5,
      y: 7650.5,
      heading: -b
    }),
    starts: [{
      id: "red",
      label: "Merah",
      color: "#e11d48",
      start: p
    }, {
      id: "blue",
      label: "Biru",
      color: "#0891b2",
      start: {
        x: 483,
        y: 392.5,
        heading: b
      }
    }]
  }, {
    ...x("brc2026", "Arena LF BRC 2026", 6e3, 3e3, y = {
      x: 289.5,
      y: 300,
      heading: 0
    }),
    starts: [{
      id: "red",
      label: "Merah",
      color: "#e11d48",
      start: y
    }, {
      id: "blue",
      label: "Biru",
      color: "#3b5bdb",
      start: {
        x: 5710.5,
        y: 300,
        heading: Math.PI
      }
    }]
  }, {
    ...x("kompetisi1", "Kompetisi Ichibot #1", 5800, 3420, d = {
      x: 2739.5,
      y: 3015,
      heading: Math.PI
    }),
    lineWidthMm: 20,
    description: "Gabungan bagian lintasan Technowars 5, KRPY, PE 2026, BRC 2026 dan ELSEMAR 2026, dengan tulisan ICHIBOT yang bisa dilewati robot.",
    starts: [{
      id: "red",
      label: "Merah",
      color: "#e11d48",
      start: d
    }, {
      id: "blue",
      label: "Biru",
      color: "#3b5bdb",
      start: {
        x: 3060.5,
        y: 3015,
        heading: 0
      }
    }]
  }];

  function w(t, e) {
    let r = t.starts?.find(t => t.id === e);
    return r ? {
      ...t,
      start: r.start,
      finish: r.finish ?? t.finish,
      waypoints: r.waypoints ?? t.waypoints
    } : t
  }
  async function M(t) {
    let e = t.raster;
    if (!e || e.data || "u" < typeof document) return;
    let r = new Image;
    r.src = e.sdf, await r.decode();
    let n = document.createElement("canvas");
    if (e.rotated90) {
      n.width = r.naturalHeight, n.height = r.naturalWidth;
      let i = n.getContext("2d", {
        willReadFrequently: !0
      });
      if (!i) return;
      i.translate(n.width, 0), i.rotate(Math.PI / 2), i.drawImage(r, 0, 0);
      let o = i.getImageData(0, 0, n.width, n.height).data,
        a = new Uint8Array(n.width * n.height);
      for (let t = 0; t < a.length; t++) a[t] = o[4 * t];
      e.w = n.width, e.h = n.height, e.data = a;
      return;
    }
    n.width = r.naturalWidth, n.height = r.naturalHeight;
    let i = n.getContext("2d", {
      willReadFrequently: !0
    });
    if (!i) return;
    i.drawImage(r, 0, 0);
    let o = i.getImageData(0, 0, n.width, n.height).data,
      a = new Uint8Array(n.width * n.height);
    for (let t = 0; t < a.length; t++) a[t] = o[4 * t];
    e.w = n.width, e.h = n.height, e.data = a
  }

  function A(t) {
    let e = Math.abs(t) / Math.SQRT2,
      r = 1 / (1 + .3275911 * e),
      n = 1 - ((((1.061405429 * r - 1.453152027) * r + 1.421413741) * r - .284496736) * r + .254829592) * r * Math.exp(-e * e);
    return t >= 0 ? .5 * (1 + n) : .5 * (1 - n)
  }
  class k {
    track;
    cell;
    grid;
    constructor(t) {
      this.track = t, this.cell = 40, this.grid = new Map;
      const e = t.lineWidthMm / 2 + 8.5;
      for (const r of t.lines)
        for (let t = 1; t < r.length; t++) {
          const n = r[t - 1],
            i = r[t],
            o = [n.x, n.y, i.x, i.y],
            a = Math.floor((Math.min(n.x, i.x) - e) / this.cell),
            s = Math.floor((Math.max(n.x, i.x) + e) / this.cell),
            f = Math.floor((Math.min(n.y, i.y) - e) / this.cell),
            u = Math.floor((Math.max(n.y, i.y) + e) / this.cell);
          for (let t = a; t <= s; t++)
            for (let e = f; e <= u; e++) {
              const r = t + "," + e,
                n = this.grid.get(r);
              n ? n.push(o) : this.grid.set(r, [o])
            }
        }
    }
    onLine(t, e) {
      let r = this.grid.get(Math.floor(t / this.cell) + "," + Math.floor(e / this.cell));
      if (!r) return !1;
      let n = (this.track.lineWidthMm / 2) ** 2;
      for (let [i, o, a, s] of r) {
        let r = a - i,
          f = s - o,
          u = r * r + f * f,
          h = u > 0 ? ((t - i) * r + (e - o) * f) / u : 0,
          l = i + (h = h < 0 ? 0 : h > 1 ? 1 : h) * r - t,
          c = o + h * f - e;
        if (l * l + c * c <= n) return !0
      }
      return !1
    }
    inverted(t, e) {
      return this.track.invertZones.some(r => t >= r.x && t <= r.x + r.w && e >= r.y && e <= r.y + r.h)
    }
    rasterDistance(t, e, r) {
      let n = t.w,
        i = t.h,
        o = t.data,
        a = e / t.gridMm - .5,
        s = (t.heightMm - r) / t.gridMm - .5;
      if (a < 0 || s < 0 || a > n - 1 || s > i - 1) return 32;
      let f = Math.floor(a),
        u = Math.floor(s),
        h = Math.min(n - 1, f + 1),
        l = Math.min(i - 1, u + 1),
        c = a - f,
        p = s - u;
      return ((o[u * n + f] * (1 - c) + o[u * n + h] * c) * (1 - p) + (o[l * n + f] * (1 - c) + o[l * n + h] * c) * p - 128) / 4
    }
    edgeDistance(t, e) {
      let r = this.track.raster;
      if (r) return r.data ? this.rasterDistance(r, t, e) : 0;
      let n = this.distance(t, e);
      return n === 1 / 0 ? 1 / 0 : n - this.track.lineWidthMm / 2
    }
    distance(t, e) {
      let r = this.grid.get(Math.floor(t / this.cell) + "," + Math.floor(e / this.cell));
      if (!r) return 1 / 0;
      let n = 1 / 0;
      for (let [i, o, a, s] of r) {
        let r = a - i,
          f = s - o,
          u = r * r + f * f,
          h = u > 0 ? ((t - i) * r + (e - o) * f) / u : 0,
          l = i + (h = h < 0 ? 0 : h > 1 ? 1 : h) * r - t,
          c = o + h * f - e,
          p = l * l + c * c;
        p < n && (n = p)
      }
      return Math.sqrt(n)
    }
    reflectance(t, e) {
      let r = this.track.raster;
      if (r) return r.data ? .92 - .86 * A((.5 - this.rasterDistance(r, t, e)) / 2) : .92;
      let n = this.track.lineWidthMm / 2 + .5,
        i = this.distance(t, e),
        o = i === 1 / 0 ? 0 : A((n - i) / 2) - A((-n - i) / 2);
      return this.inverted(t, e) && (o = 1 - o), .92 - .86 * o
    }
  }

  function E(t, e) {
    return t.starts?.length ? t.starts.find(t => t.id === e)?.id ?? t.starts[0].id : ""
  }

  function S(t) {
    let e = new Map;
    return t.forEach((t, r) => e.set(t.g, [...e.get(t.g) ?? [], r])), [...e.keys()].sort((t, e) => t - e).map(t => e.get(t))
  }

  function B(t, e, r) {
    let n = t.x,
      i = t.y,
      o = 0;
    for (let t of r) o += Math.hypot(e[t].x - n, e[t].y - i), n = e[t].x, i = e[t].y;
    return o
  }

  function T(t, e) {
    let r = [],
      n = t.x,
      i = t.y;
    for (let t of S(e)) {
      let o = t[0];
      for (let r of t) Math.hypot(e[r].x - n, e[r].y - i) < Math.hypot(e[o].x - n, e[o].y - i) && (o = r);
      r.push(o), n = e[o].x, i = e[o].y
    }
    return r
  }
  t.s(["TRACKS", 0, v, "TrackSampler", () => k, "loadTrackRaster", () => M, "trackWithStart", () => w], 395354);
  class L {
    cfg;
    reached;
    picks;
    steps;
    finished;
    shortcutAt;
    shortcutPick;
    timeMs;
    constructor(t) {
      this.cfg = t, this.reached = 0, this.picks = [], this.finished = !1, this.shortcutAt = 0, this.shortcutPick = -1, this.timeMs = 0, this.steps = S(t.waypoints)
    }
    update(t, e, r, n) {
      if (this.finished) return;
      let i = this.cfg.waypoints,
        o = 1 / 0,
        a = 1 / 0,
        s = -1 / 0,
        f = -1 / 0;
      for (let e of t) e.x < o && (o = e.x), e.x > s && (s = e.x), e.y < a && (a = e.y), e.y > f && (f = e.y);
      let u = ({
        x: e,
        y: r,
        r: n
      }) => {
        if (e + n < o || e - n > s || r + n < a || r - n > f || !t.length) return !1;
        if (t.length === 1) return Math.hypot(t[0].x - e, t[0].y - r) <= n;
        for (let idx = 0; idx < t.length - 1; idx++) {
          let p1 = t[idx],
            p2 = t[idx + 1],
            dx = p2.x - p1.x,
            dy = p2.y - p1.y,
            lenSq = dx * dx + dy * dy,
            proj = lenSq > 0 ? ((e - p1.x) * dx + (r - p1.y) * dy) / lenSq : 0;
          proj = proj < 0 ? 0 : proj > 1 ? 1 : proj;
          if (Math.hypot(p1.x + proj * dx - e, p1.y + proj * dy - r) <= n) return !0;
        }
        return !1;
      };
      for (let t = this.reached; t < this.steps.length; t++) {
        let e = this.steps[t].find(t => u(i[t]));
        if (void 0 !== e) {
          t === this.reached ? (this.reached++, this.picks.push(e), this.timeMs = n) : this.shortcutAt || (this.shortcutAt = t + 1, this.shortcutPick = e);
          break
        }
      }
      let h = this.cfg.finish;
      if (h && this.reached === this.steps.length && e.every(t => {
          var e, r;
          return e = h.a, r = h.b, (r.x - e.x) * (t.y - e.y) - (r.y - e.y) * (t.x - e.x) > 0
        })) {
        let t = h.b.x - h.a.x,
          e = h.b.y - h.a.y,
          i = t * t + e * e,
          o = i > 0 ? ((r.x - h.a.x) * t + (r.y - h.a.y) * e) / i : 0;
        o >= -.5 && o <= 1.5 && (this.finished = !0, this.timeMs = n)
      }
    }
    progress() {
      return {
        reached: this.reached,
        picks: [...this.picks],
        total: this.steps.length,
        finished: this.finished,
        shortcutAt: this.shortcutAt,
        shortcutPick: this.shortcutPick,
        timeMs: this.timeMs
      }
    }
  }

  function _(t, e, r, n) {
    let i = function(t, e, r) {
      let n = t.starts?.find(t => t.id === e)?.start,
        i = t.starts?.find(t => t.id === r)?.start;
      if (!n || !i) return null;
      let o = n.x + i.x,
        a = n.y + i.y,
        s = Math.abs(i.x - n.x),
        f = Math.abs(i.y - n.y);
      return f <= 25 && s > f ? {
        map: t => ({
          x: o - t.x,
          y: t.y
        }),
        flips: !0,
        kind: "vertikal"
      } : s <= 25 && f > s ? {
        map: t => ({
          x: t.x,
          y: a - t.y
        }),
        flips: !0,
        kind: "horizontal"
      } : {
        map: t => ({
          x: o - t.x,
          y: a - t.y
        }),
        flips: !1,
        kind: "putar"
      }
    }(t, e, r);
    if (!i) return null;
    let o = t => ({
        x: Math.round(10 * t.x) / 10,
        y: Math.round(10 * t.y) / 10
      }),
      a = n.waypoints.map(t => ({
        ...t,
        ...o(i.map(t))
      })),
      s = null;
    if (n.finish) {
      let t = o(i.map(n.finish.a)),
        e = o(i.map(n.finish.b));
      s = i.flips ? {
        a: e,
        b: t
      } : {
        a: t,
        b: e
      }
    }
    return {
      waypoints: a,
      finish: s,
      kind: i.kind
    }
  }
  t.s(["CompetitionTracker", () => L, "DEFAULT_WP_RADIUS", 0, 15, "MAX_WP_RADIUS", 0, 300, "MIN_WP_RADIUS", 0, 15, "TEST_RUNS", 0, 2, "distanceForPicks", () => B, "effectiveStartId", () => E, "mirrorRules", () => _, "shortestPicks", () => T, "stepsOf", () => S], 81102)
});

export const { TRACKS, TrackSampler, loadTrackRaster, trackWithStart, CompetitionTracker, DEFAULT_WP_RADIUS, MAX_WP_RADIUS, MIN_WP_RADIUS, TEST_RUNS, distanceForPicks, effectiveStartId, mirrorRules, shortestPicks, stepsOf } = _mod;

/**
 * Jika lintasan raster berbentuk vertikal (tinggi > lebar), otomatis putar 90° searah jarum jam
 * menjadi horizontal beserta koordinat start, starts[], finish, dan bounds.
 */
export function normalizeTrackHorizontal(track) {
  if (!track?.raster || track.raster.rotated90) return track;
  const origW = Number(track.raster.widthMm);
  const origH = Number(track.raster.heightMm);
  if (!(origH > origW)) return track;

  const rotPt = (pt) => ({ x: pt.y, y: origW - pt.x });
  const rotPose = (p) => ({
    x: p.y,
    y: origW - p.x,
    heading: (p.heading ?? 0) - Math.PI / 2,
  });
  const rotWps = (wps) =>
    Array.isArray(wps)
      ? wps.map((wp) => ({ ...wp, x: wp.y, y: origW - wp.x }))
      : wps;

  return {
    ...track,
    start: track.start ? rotPose(track.start) : track.start,
    starts: Array.isArray(track.starts)
      ? track.starts.map((s) => ({
          ...s,
          start: rotPose(s.start),
          finish: s.finish ? { a: rotPt(s.finish.a), b: rotPt(s.finish.b) } : s.finish,
          waypoints: rotWps(s.waypoints),
        }))
      : track.starts,
    finish: track.finish
      ? { a: rotPt(track.finish.a), b: rotPt(track.finish.b) }
      : track.finish,
    waypoints: rotWps(track.waypoints),
    bounds: { minX: 0, maxX: origH, minY: 0, maxY: origW },
    raster: {
      ...track.raster,
      widthMm: origH,
      heightMm: origW,
      origWidthMm: origW,
      origHeightMm: origH,
      rotated90: true,
    },
  };
}

/**
 * Bangun objek track dari record database Laravel (/api/tracks) agar admin
 * dapat menambah/mengubah/menyembunyikan lintasan secara dinamis.
 */
export function buildTrackFromApi(row) {
  const builtIn = TRACKS.find((t) => t.id === row.slug);
  const cfg = row.config_json || {};
  if (row.track_type === "vector" && builtIn) {
    const vStarts = Array.isArray(cfg.starts) && cfg.starts.length ? cfg.starts : builtIn.starts;
    return {
      ...builtIn,
      name: row.name || builtIn.name,
      description: row.description || builtIn.description,
      starts: vStarts || undefined,
      finish: cfg.finish || vStarts?.[0]?.finish || builtIn.finish || undefined,
      waypoints: cfg.waypoints || vStarts?.[0]?.waypoints || builtIn.waypoints || undefined,
      dbId: row.id,
      isVisible: row.is_visible !== false,
    };
  }

  const widthMm = Number(row.width_mm) || builtIn?.raster?.widthMm || 6000;
  const heightMm = Number(row.height_mm) || builtIn?.raster?.heightMm || 3400;
  const starts = Array.isArray(cfg.starts) && cfg.starts.length ? cfg.starts : builtIn?.starts;
  const defaultStart = cfg.start || starts?.[0]?.start || builtIn?.start || { x: widthMm / 2, y: heightMm / 2, heading: 0 };

  return normalizeTrackHorizontal({
    id: row.slug,
    dbId: row.id,
    name: row.name,
    description: row.description || `Lapangan lomba · ${(widthMm / 1000).toFixed(2).replace(".", ",")} × ${(heightMm / 1000).toFixed(2).replace(".", ",")} m`,
    lineWidthMm: Number(row.line_width_mm) || 20,
    lines: builtIn?.lines || [],
    invertZones: cfg.invertZones || builtIn?.invertZones || [],
    start: defaultStart,
    starts: starts || undefined,
    finish: cfg.finish || starts?.[0]?.finish || builtIn?.finish || undefined,
    waypoints: cfg.waypoints || starts?.[0]?.waypoints || builtIn?.waypoints || undefined,
    bounds: cfg.bounds || { minX: 0, maxX: widthMm, minY: 0, maxY: heightMm },
    raster: {
      image: row.image_path || builtIn?.raster?.image || `/simulator/tracks/${row.slug}.png`,
      sdf: row.sdf_path || builtIn?.raster?.sdf || `/simulator/tracks/${row.slug}-sdf.png`,
      widthMm,
      heightMm,
      gridMm: Number(cfg.gridMm) || builtIn?.raster?.gridMm || 2,
    },
    isVisible: row.is_visible !== false,
  });
}

/**
 * Muat daftar lintasan aktif dari Laravel API (/api/tracks), dengan fallback ke TRACKS bawaan.
 */
export async function fetchActiveTracks(apiUrl = "/api/tracks") {
  try {
    const res = await fetch(apiUrl, { cache: "no-store" });
    if (!res.ok) throw new Error("HTTP " + res.status);
    const json = await res.json();
    if (Array.isArray(json.tracks) && json.tracks.length > 0) {
      return json.tracks.map(buildTrackFromApi);
    }
  } catch {
    // Fallback ke daftar lintasan bawaan jika DB belum di-migrate
  }
  return TRACKS.map(normalizeTrackHorizontal);
}
