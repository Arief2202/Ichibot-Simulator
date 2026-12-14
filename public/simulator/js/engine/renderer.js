/**
 * Ichibot Simulator — Multi-Robot HTML5 Canvas 2D Arena Renderer
 * Supports both Single-Robot Simulator Mode and 2-Robot Head-to-Head Battle Mode (Red vs Blue).
 */
import { ROBOT_SPRITE, SENSOR_LAYOUT, NUM_SENSOR } from "./firmware.js";

const FLOOR_COLOR = "#faf9f5";

/**
 * Hitung warna teks kontras otomatis (#0f172a gelap untuk latar cerah seperti kuning/cyan/lime,
 * #ffffff putih untuk latar gelap seperti merah/biru/hijau tua/ungu).
 */
export function contrastTextColor(hex, threshold = 0.58) {
  if (!hex || typeof hex !== "string") return "#ffffff";
  let clean = hex.trim().replace(/^#/, "");
  if (clean.length === 3) {
    clean = clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2];
  }
  if (!/^[0-9a-fA-F]{6}$/.test(clean)) return "#ffffff";
  const r = parseInt(clean.slice(0, 2), 16);
  const g = parseInt(clean.slice(2, 4), 16);
  const b = parseInt(clean.slice(4, 6), 16);
  const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
  return lum >= threshold ? "#0f172a" : "#ffffff";
}
const LED_COLORS = {
  action: "#ef4444",
  sa: "#22c55e",
  sb: "#3b82f6",
};

let robotSpriteImg = null;
let robotSpriteMips = null; // [{ img, scale }] pre-downsampled crisp mipmaps for fast zoom-out rendering
const rawImageCache = new Map();
const trackPyramidCache = new Map(); // cacheKey -> { full, mips: [full, half, quarter], fitCanvas, fitW, fitH }

function buildDownsampledCanvas(src, targetW, targetH) {
  const c = document.createElement("canvas");
  c.width = Math.max(1, Math.round(targetW));
  c.height = Math.max(1, Math.round(targetH));
  const ctx = c.getContext("2d");
  if (ctx) {
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = "high";
    ctx.drawImage(src, 0, 0, c.width, c.height);
  }
  return c;
}

function getRobotSprite(destWidthPx) {
  if (!robotSpriteImg && typeof Image !== "undefined") {
    robotSpriteImg = new Image();
    robotSpriteImg.src = ROBOT_SPRITE.src;
  }
  if (!robotSpriteImg?.complete || !robotSpriteImg.naturalWidth) return null;

  if (!robotSpriteMips && typeof document !== "undefined") {
    const m256 = buildDownsampledCanvas(
      robotSpriteImg,
      256,
      Math.round((256 * robotSpriteImg.naturalHeight) / robotSpriteImg.naturalWidth)
    );
    const m128 = buildDownsampledCanvas(
      m256,
      128,
      Math.round((128 * robotSpriteImg.naturalHeight) / robotSpriteImg.naturalWidth)
    );
    robotSpriteMips = { full: robotSpriteImg, m256, m128 };
  }
  if (!robotSpriteMips) return robotSpriteImg;
  if (destWidthPx <= 128) return robotSpriteMips.m128;
  if (destWidthPx <= 256) return robotSpriteMips.m256;
  return robotSpriteMips.full;
}

function getTrackPyramid(src, rotated90 = false) {
  const cacheKey = rotated90 ? `${src}#rot90` : src;
  const cached = trackPyramidCache.get(cacheKey);
  if (cached) return cached;

  let img = rawImageCache.get(src);
  if (!img && typeof Image !== "undefined") {
    img = new Image();
    img.src = src;
    rawImageCache.set(src, img);
  }
  if (!img?.complete || !img.naturalWidth) return null;

  const off = document.createElement("canvas");
  if (rotated90) {
    off.width = img.naturalHeight;
    off.height = img.naturalWidth;
  } else {
    off.width = img.naturalWidth;
    off.height = img.naturalHeight;
  }
  const ctx = off.getContext("2d");
  if (ctx) {
    if ("filter" in ctx) ctx.filter = "brightness(1.025)";
    if (rotated90) {
      ctx.translate(off.width, 0);
      ctx.rotate(Math.PI / 2);
    }
    ctx.drawImage(img, 0, 0);
  }

  // Bangun piramida mipmap (half & quarter) sekali saja agar zoom-out tidak pernah downscale 15MP tiap frame!
  const mips = [off];
  let cur = off;
  while (Math.max(cur.width, cur.height) > 1000 && mips.length < 3) {
    cur = buildDownsampledCanvas(cur, Math.round(cur.width / 2), Math.round(cur.height / 2));
    mips.push(cur);
  }

  const entry = {
    full: off,
    mips,
    scaledCanvas: null,
    scaledW: 0,
    scaledH: 0,
    pendingW: 0,
    pendingH: 0,
    pendingSince: 0,
  };
  trackPyramidCache.set(cacheKey, entry);
  return entry;
}

function pickBestMip(entry, destW, destH, minRatio = 0.95) {
  // Pilih mip terkecil yang resolusinya masih >= dest * minRatio (minimal downscale, maksimal tajam!)
  let best = entry.full;
  for (let i = entry.mips.length - 1; i >= 0; i--) {
    const m = entry.mips[i];
    if (m.width >= destW * minRatio && m.height >= destH * minRatio) {
      best = m;
      break;
    }
  }
  return best;
}

function bodyToWorldFromPose(pose, xMm, yMm) {
  const c = Math.cos(pose.heading);
  const s = Math.sin(pose.heading);
  return {
    x: pose.x + c * xMm - s * yMm,
    y: pose.y + s * xMm + c * yMm,
  };
}

/**
 * Render track and 1 or more robots onto a 2D canvas.
 *
 * @param {HTMLCanvasElement} canvas
 * @param {object} track - Track object (vector or raster)
 * @param {Array<object>} robots - Array of robot render descriptors:
 *   {
 *     phys?: RobotPhysics,       // if live local runner
 *     pose?: { x, y, heading },  // if remote battle telemetry
 *     sensorBits?: number,
 *     led?: string,
 *     trail?: Array<{x, y, slip}>,
 *     label?: string,            // optional badge e.g. "Tim Merah"
 *     accentColor?: string,      // optional ring/badge color e.g. "#e11d48"
 *     showTrail?: boolean,
 *   }
 * @param {object} opts - { zoom, insetBottom, checkpoints, followIndex }
 */
export function renderArena(canvas, track, robots = [], opts = {}) {
  if (!canvas || !track) return;
  const rect = canvas.getBoundingClientRect();
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  const targetW = Math.max(1, Math.round(rect.width * dpr));
  const targetH = Math.max(1, Math.round(rect.height * dpr));
  if (canvas.width !== targetW || canvas.height !== targetH) {
    canvas.width = targetW;
    canvas.height = targetH;
  }

  const ctx = canvas.getContext("2d");
  if (!ctx) return;

  const { width, height } = canvas;
  const bounds = track.bounds;
  const usableH = Math.max(1, height - (opts.insetBottom ?? 0));
  const zoom = Math.max(1, opts.zoom ?? 1);
  const baseScale = Math.min(width / (bounds.maxX - bounds.minX), usableH / (bounds.maxY - bounds.minY));
  // Pastikan saat zoom mentok, seluruh bodi robot + bar 14 sensor (~260mm) tetap muat utuh di layar
  const maxSafeScale = Math.max(baseScale, Math.min(width, usableH) / 260);
  const scale = Math.min(baseScale * zoom, maxSafeScale);

  const clampCenter = (val, min, max, halfSpan) =>
    max - min <= 2 * halfSpan ? (min + max) / 2 : Math.max(min + halfSpan, Math.min(max - halfSpan, val));

  const focusRobot = robots[opts.followIndex ?? 0];
  // Pusatkan kamera di tengah visual robot (65mm di depan poros roda agar bar sensor ikut berada di tengah)
  const focusPos = focusRobot
    ? (focusRobot.phys
      ? focusRobot.phys.bodyToWorld(65, 0)
      : bodyToWorldFromPose(focusRobot.pose, 65, 0))
    : { x: (bounds.minX + bounds.maxX) / 2, y: (bounds.minY + bounds.maxY) / 2 };

  const cx = zoom > 1 ? clampCenter(focusPos.x, bounds.minX, bounds.maxX, width / 2 / scale) : (bounds.minX + bounds.maxX) / 2;
  const cy = zoom > 1 ? clampCenter(focusPos.y, bounds.minY, bounds.maxY, usableH / 2 / scale) : (bounds.minY + bounds.maxY) / 2;
  const midY = usableH / 2;

  const toX = (mm) => width / 2 + (mm - cx) * scale;
  const toY = (mm) => midY - (mm - cy) * scale;

  // Background + Track Floor
  ctx.fillStyle = opts.bgColor || "#111827";
  ctx.fillRect(0, 0, width, height);
  ctx.fillStyle = FLOOR_COLOR;
  ctx.fillRect(toX(bounds.minX), toY(bounds.maxY), (bounds.maxX - bounds.minX) * scale, (bounds.maxY - bounds.minY) * scale);

  // Raster Track PNG:
  // - Untuk semua level zoom yang masih downscale (1x, 1.3x, 1.5x, 2x, 2.5x — hingga 3800px):
  //   bangun cache exact-size SEKALI setelah zoom stabil 70ms, lalu tiap frame cukup 1:1 integer blit (0 resampling -> 60 FPS!).
  // - Saat sedang menggeser zoom atau di zoom dalam (3x–12x): pakai mipmap optimal + crop viewport + smoothing cepat.
  if (track.raster) {
    const pyr = getTrackPyramid(track.raster.image, !!track.raster.rotated90);
    if (pyr) {
      const dx = toX(0);
      const dy = toY(track.raster.heightMm);
      const dw = track.raster.widthMm * scale;
      const dh = track.raster.heightMm * scale;
      const targetW = Math.max(1, Math.round(dw));
      const targetH = Math.max(1, Math.round(dh));
      const canUseExactCache = targetW <= 3800 && targetH <= 3800 && targetW <= pyr.full.width * 1.05;

      let blittedExact = false;
      if (canUseExactCache) {
        if (pyr.scaledCanvas && pyr.scaledW === targetW && pyr.scaledH === targetH) {
          blittedExact = true;
        } else {
          const now = performance.now();
          if (pyr.pendingW !== targetW || pyr.pendingH !== targetH) {
            pyr.pendingW = targetW;
            pyr.pendingH = targetH;
            pyr.pendingSince = now;
          }
          // Bangun langsung saat Fit (1x) atau begitu zoom stabil >= 70ms
          if (zoom <= 1.001 || now - pyr.pendingSince >= 70) {
            const srcMip = pickBestMip(pyr, targetW, targetH, 0.95);
            pyr.scaledCanvas = buildDownsampledCanvas(srcMip, targetW, targetH);
            pyr.scaledW = targetW;
            pyr.scaledH = targetH;
            blittedExact = true;
          }
        }
      }

      if (blittedExact) {
        const idx = Math.round(dx);
        const idy = Math.round(dy);
        const visL = Math.max(0, idx);
        const visT = Math.max(0, idy);
        const visR = Math.min(width, idx + pyr.scaledW);
        const visB = Math.min(height, idy + pyr.scaledH);
        const cw = visR - visL;
        const ch = visB - visT;
        if (cw > 0 && ch > 0) {
          ctx.imageSmoothingEnabled = false;
          ctx.drawImage(pyr.scaledCanvas, visL - idx, visT - idy, cw, ch, visL, visT, cw, ch);
          ctx.imageSmoothingEnabled = true;
        }
      } else {
        // Sedang aktif mengubah zoom atau zoom dalam (3x–12x): gunakan mipmap cepat + crop area tampak saja
        const srcImg = pickBestMip(pyr, dw, dh, canUseExactCache ? 0.65 : 0.95);
        const visL = Math.max(0, dx);
        const visT = Math.max(0, dy);
        const visR = Math.min(width, dx + dw);
        const visB = Math.min(height, dy + dh);
        if (visR > visL && visB > visT) {
          const sx = ((visL - dx) / dw) * srcImg.width;
          const sy = ((visT - dy) / dh) * srcImg.height;
          const sw = ((visR - visL) / dw) * srcImg.width;
          const sh = ((visB - visT) / dh) * srcImg.height;
          ctx.imageSmoothingEnabled = true;
          ctx.imageSmoothingQuality = "low";
          ctx.drawImage(srcImg, sx, sy, sw, sh, visL, visT, visR - visL, visB - visT);
        }
      }
    }
  }

  // Vector Invert Zones & Lines (practice tracks)
  for (const z of track.invertZones || []) {
    ctx.fillStyle = "#111111";
    ctx.fillRect(toX(z.x), toY(z.y + z.h), z.w * scale, z.h * scale);
  }
  const strokeLines = (color) => {
    ctx.strokeStyle = color;
    ctx.lineWidth = Math.max(1, (track.lineWidthMm || 20) * scale);
    ctx.lineCap = "butt";
    ctx.lineJoin = "miter";
    for (const poly of track.lines || []) {
      ctx.beginPath();
      poly.forEach((pt, idx) => (idx ? ctx.lineTo(toX(pt.x), toY(pt.y)) : ctx.moveTo(toX(pt.x), toY(pt.y))));
      ctx.stroke();
    }
  };
  if (track.lines?.length) {
    strokeLines("#111111");
    if (track.invertZones?.length) {
      ctx.save();
      ctx.beginPath();
      for (const z of track.invertZones) ctx.rect(toX(z.x), toY(z.y + z.h), z.w * scale, z.h * scale);
      ctx.clip();
      strokeLines(FLOOR_COLOR);
      ctx.restore();
    }
  }

  // Finish line tetap aktif di logika fisika (physics.js), tidak digambar visual di atas lintasan

  // Saved Checkpoints
  for (const cp of opts.checkpoints || []) {
    const px = toX(cp.x);
    const py = toY(cp.y);
    const r = Math.max(7, 14 * scale);
    const color = cp.active ? "#0ea5e9" : "#64748b";
    ctx.strokeStyle = color;
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(px, py);
    ctx.lineTo(px + Math.cos(cp.heading) * r * 2.2, py - Math.sin(cp.heading) * r * 2.2);
    ctx.stroke();
    ctx.beginPath();
    ctx.arc(px, py, r, 0, 2 * Math.PI);
    ctx.fillStyle = color;
    ctx.fill();
    ctx.fillStyle = "#ffffff";
    ctx.font = `bold ${Math.round(1.1 * r)}px system-ui, sans-serif`;
    ctx.textAlign = "center";
    ctx.textBaseline = "middle";
    ctx.fillText(String(cp.cp), px, py + 0.5);
  }

  // Draw Trails for each robot (batched + screen-space decimation agar 6000 titik trail tetap 60 FPS saat zoom out!)
  const minTrailStepSq = (1.5 * dpr) * (1.5 * dpr);
  for (const bot of robots) {
    if (bot.showTrail === false || !bot.trail?.length || bot.trail.length < 2) continue;
    const trail = bot.trail;
    ctx.lineWidth = 2;
    if (bot.accentColor) {
      ctx.strokeStyle = bot.accentColor;
      ctx.beginPath();
      let lastPx = toX(trail[0].x);
      let lastPy = toY(trail[0].y);
      ctx.moveTo(lastPx, lastPy);
      for (let i = 1; i < trail.length; i++) {
        const px = toX(trail[i].x);
        const py = toY(trail[i].y);
        const ddx = px - lastPx;
        const ddy = py - lastPy;
        if (i === trail.length - 1 || ddx * ddx + ddy * ddy >= minTrailStepSq) {
          ctx.lineTo(px, py);
          lastPx = px;
          lastPy = py;
        }
      }
      ctx.stroke();
    } else {
      let prevColor = "";
      let lastPx = toX(trail[0].x);
      let lastPy = toY(trail[0].y);
      ctx.beginPath();
      for (let i = 1; i < trail.length; i++) {
        const px = toX(trail[i].x);
        const py = toY(trail[i].y);
        const slip = Math.min(1, trail[i].slip ?? 0);
        const col = slip > 0.95 ? "#ef4444" : slip > 0.75 ? "#f59e0b" : "#10b981";
        const ddx = px - lastPx;
        const ddy = py - lastPy;
        if (col !== prevColor) {
          if (prevColor) ctx.stroke();
          prevColor = col;
          ctx.strokeStyle = col;
          ctx.beginPath();
          ctx.moveTo(lastPx, lastPy);
          ctx.lineTo(px, py);
          lastPx = px;
          lastPy = py;
        } else if (i === trail.length - 1 || ddx * ddx + ddy * ddy >= minTrailStepSq) {
          ctx.lineTo(px, py);
          lastPx = px;
          lastPy = py;
        }
      }
      if (prevColor) ctx.stroke();
    }
  }

  // Draw Each Robot Sprite + Sensors + LED + Optional Battle Label
  const k = scale / ROBOT_SPRITE.pxPerMm;
  const spriteDrawW = ROBOT_SPRITE.width * k;
  const spriteDrawH = ROBOT_SPRITE.height * k;
  const sprite = getRobotSprite(spriteDrawW);
  for (const bot of robots) {
    const pose = bot.phys ? { ...bot.phys.axleWorld(), heading: bot.phys.heading } : bot.pose;
    if (!pose) continue;

    // Accent halo for multi-robot battle identification (Red / Blue)
    if (bot.accentColor) {
      ctx.save();
      ctx.beginPath();
      ctx.arc(toX(pose.x), toY(pose.y), Math.max(14, 110 * scale), 0, 2 * Math.PI);
      ctx.strokeStyle = bot.accentColor;
      ctx.lineWidth = Math.max(2, 3 * dpr);
      ctx.globalAlpha = 0.85;
      ctx.stroke();
      ctx.restore();
    }

    ctx.save();
    ctx.translate(toX(pose.x), toY(pose.y));
    ctx.rotate(Math.PI / 2 - pose.heading);
    if (sprite) {
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = "medium";
      ctx.drawImage(
        sprite,
        -ROBOT_SPRITE.axleX * k,
        -ROBOT_SPRITE.axleY * k,
        spriteDrawW,
        spriteDrawH
      );
    } else {
      ctx.fillStyle = "#22252b";
      ctx.fillRect(-90 * scale, -150 * scale, 180 * scale, 170 * scale);
    }
    ctx.restore();

    // 14 Line Sensors Overlay (tanpa shadowBlur agar nol software Gaussian blur pass!)
    const bits = bot.sensorBits ?? 0;
    if (bits) {
      const sr = Math.max(2.5, 3.6 * scale);
      for (let s = 0; s < NUM_SENSOR; s++) {
        if (!((bits >> s) & 1)) continue;
        const layout = SENSOR_LAYOUT[s];
        const worldPt = bot.phys
          ? bot.phys.bodyToWorld(layout.x, layout.y)
          : bodyToWorldFromPose(pose, layout.x, layout.y);
        const sx = toX(worldPt.x);
        const sy = toY(worldPt.y);
        ctx.beginPath();
        ctx.arc(sx, sy, sr * 1.9, 0, 2 * Math.PI);
        ctx.fillStyle = "rgba(244, 63, 94, 0.32)";
        ctx.fill();
        ctx.beginPath();
        ctx.arc(sx, sy, sr, 0, 2 * Math.PI);
        ctx.fillStyle = "#f43f5e";
        ctx.fill();
      }
    }

    // Status LED (fast halo tanpa shadowBlur)
    const ledColor = LED_COLORS[bot.led || ""] ?? null;
    if (ledColor) {
      const worldPt = bot.phys
        ? bot.phys.bodyToWorld(68, 0)
        : bodyToWorldFromPose(pose, 68, 0);
      const lx = toX(worldPt.x);
      const ly = toY(worldPt.y);
      const lr = Math.max(3, 8 * scale);
      ctx.save();
      ctx.globalAlpha = 0.32;
      ctx.fillStyle = ledColor;
      ctx.beginPath();
      ctx.arc(lx, ly, lr * 2.1, 0, 2 * Math.PI);
      ctx.fill();
      ctx.globalAlpha = 1;
      ctx.beginPath();
      ctx.arc(lx, ly, lr, 0, 2 * Math.PI);
      ctx.fill();
      ctx.restore();
    }

    // Floating Name Badge (for Battle Panitia View)
    if (bot.label) {
      const bx = toX(pose.x);
      const by = toY(pose.y) - Math.max(22, 125 * scale);
      ctx.save();
      ctx.font = `700 ${Math.round(12 * dpr)}px Inter, system-ui, sans-serif`;
      const tw = ctx.measureText(bot.label).width;
      const padX = 8 * dpr;
      const boxH = 20 * dpr;
      const badgeBg = bot.accentColor || "#0f172a";
      const badgeFg = contrastTextColor(badgeBg);
      ctx.fillStyle = badgeBg;
      ctx.beginPath();
      ctx.roundRect(bx - tw / 2 - padX, by - boxH / 2, tw + padX * 2, boxH, 6 * dpr);
      ctx.fill();
      if (badgeFg === "#0f172a") {
        ctx.strokeStyle = "rgba(15, 23, 42, 0.45)";
        ctx.lineWidth = Math.max(1, 1.2 * dpr);
        ctx.stroke();
      }
      ctx.fillStyle = badgeFg;
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";
      ctx.fillText(bot.label, bx, by);
      ctx.restore();
    }
  }

  // Missed & Shortcut-Hit Waypoints Overlay (hanya tampil saat peringatan shortcut muncul)
  const missedWps = Array.isArray(opts.missedWaypoints) ? opts.missedWaypoints : [];
  if (missedWps.length > 0) {
    const pulse = 0.5 + 0.5 * Math.sin(performance.now() / 180);

    // 1. Garis panduan putus-putus kuning menghubungkan urutan titik yang harus dilewati (terlewat)
    const orderedSteps = [];
    const seenStep = new Set();
    for (const wp of missedWps) {
      if (wp.kind === "shortcut") continue;
      if (!seenStep.has(wp.step)) {
        seenStep.add(wp.step);
        orderedSteps.push(wp);
      }
    }
    if (orderedSteps.length >= 2) {
      ctx.save();
      ctx.strokeStyle = "rgba(245, 158, 11, 0.85)";
      ctx.lineWidth = Math.max(2, 2.5 * dpr);
      ctx.setLineDash([7 * dpr, 5 * dpr]);
      ctx.beginPath();
      orderedSteps.forEach((wp, idx) => {
        const px = toX(wp.x);
        const py = toY(wp.y);
        if (idx === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
      });
      ctx.stroke();
      ctx.restore();
    }

    // 2. Gambar titik terlewat (kuning) dan titik yang dipotong / disentuh duluan (merah)
    const missedStepCounts = new Map();
    for (const wp of missedWps) {
      if (wp.kind !== "shortcut") {
        missedStepCounts.set(wp.step, (missedStepCounts.get(wp.step) || 0) + 1);
      }
    }
    let firstMissed = null;
    for (const wp of missedWps) {
      const px = toX(wp.x);
      const py = toY(wp.y);
      const isShortcutHit = wp.kind === "shortcut";
      const isNext = !isShortcutHit && Boolean(wp.next);
      const isOrBranch = !isShortcutHit && (missedStepCounts.get(wp.step) || 0) > 1;
      if (isNext && !firstMissed) firstMissed = { wp, px, py };

      const zoneR = Math.max(16 * dpr, (Number(wp.r) || 45) * scale);
      const badgeR = Math.max(11 * dpr, Math.min(18 * dpr, zoneR * 0.45));

      ctx.save();
      // Area radius deteksi waypoint
      ctx.beginPath();
      ctx.arc(px, py, zoneR, 0, 2 * Math.PI);
      if (isShortcutHit) {
        ctx.fillStyle = "rgba(239, 68, 68, 0.24)";
        ctx.strokeStyle = "rgba(239, 68, 68, 0.98)";
      } else {
        ctx.fillStyle = isNext ? "rgba(245, 158, 11, 0.24)" : "rgba(245, 158, 11, 0.14)";
        ctx.strokeStyle = isNext ? "rgba(245, 158, 11, 0.95)" : "rgba(245, 158, 11, 0.78)";
      }
      ctx.fill();
      ctx.lineWidth = Math.max(1.5, 2 * dpr);
      ctx.setLineDash([5 * dpr, 4 * dpr]);
      ctx.stroke();
      ctx.setLineDash([]);

      // Cincin berdenyut untuk titik pertama yang harus dilewati dulu (kuning) & titik yang dipotong (merah)
      if (isNext || isShortcutHit) {
        const pulseR = zoneR + (6 + 10 * pulse) * dpr;
        ctx.beginPath();
        ctx.arc(px, py, pulseR, 0, 2 * Math.PI);
        ctx.strokeStyle = isShortcutHit
          ? `rgba(239, 68, 68, ${(0.85 - 0.55 * pulse).toFixed(2)})`
          : `rgba(245, 158, 11, ${(0.85 - 0.55 * pulse).toFixed(2)})`;
        ctx.lineWidth = Math.max(2, 3 * dpr);
        ctx.stroke();
      }

      // Lingkaran nomor tengah (kontras tinggi di lantai putih maupun zona invert hitam)
      ctx.beginPath();
      ctx.arc(px, py, badgeR, 0, 2 * Math.PI);
      ctx.fillStyle = isShortcutHit ? "#ef4444" : "#f59e0b";
      ctx.shadowColor = isShortcutHit ? "rgba(239, 68, 68, 0.65)" : "rgba(245, 158, 11, 0.65)";
      ctx.shadowBlur = 10 * dpr;
      ctx.fill();
      ctx.shadowBlur = 0;
      ctx.lineWidth = Math.max(2, 2.2 * dpr);
      ctx.strokeStyle = "#ffffff";
      ctx.stroke();

      ctx.fillStyle = isShortcutHit ? "#ffffff" : "#0f172a";
      ctx.font = `800 ${Math.round(badgeR * 1.05)}px Inter, system-ui, sans-serif`;
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";
      ctx.fillText(String(wp.step), px, py + 0.5 * dpr);

      // Label bantuan (hanya jika titik terlihat di layar)
      const inViewMargin = 20 * dpr;
      const dotInView = px >= inViewMargin && px <= width - inViewMargin && py >= inViewMargin && py <= usableH - inViewMargin;
      if ((isNext || isShortcutHit) && dotInView) {
        const tag = isShortcutHit
          ? `Tersentuh #${wp.step}`
          : (isOrBranch ? `Lewati #${wp.step} (OR)` : `Lewati #${wp.step} dulu`);
        ctx.font = `700 ${Math.round(11 * dpr)}px Inter, system-ui, sans-serif`;
        const tw = ctx.measureText(tag).width;
        const padX = 8 * dpr;
        const boxH = 20 * dpr;
        const ty = isShortcutHit
          ? py + Math.max(zoneR, badgeR) + 14 * dpr
          : py - Math.max(zoneR, badgeR) - 14 * dpr;
        const clampedTy = Math.max(boxH / 2 + 6 * dpr, Math.min(usableH - boxH / 2 - 6 * dpr, ty));
        const clampedTx = Math.max(tw / 2 + padX + 6 * dpr, Math.min(width - tw / 2 - padX - 6 * dpr, px));
        ctx.fillStyle = isShortcutHit ? "#ef4444" : "#f59e0b";
        ctx.beginPath();
        ctx.roundRect(clampedTx - tw / 2 - padX, clampedTy - boxH / 2, tw + padX * 2, boxH, 6 * dpr);
        ctx.fill();
        ctx.strokeStyle = isShortcutHit ? "#ffffff" : "#0f172a";
        ctx.lineWidth = Math.max(1, 1.2 * dpr);
        ctx.stroke();
        ctx.fillStyle = isShortcutHit ? "#ffffff" : "#0f172a";
        ctx.fillText(tag, clampedTx, clampedTy + 0.5 * dpr);
      }
      ctx.restore();
    }

    // 3. Jika sedang zoom-in dan titik pertama terlewat berada di luar layar, tampilkan panah penunjuk arah di tepi
    if (firstMissed) {
      const margin = 20 * dpr;
      const { wp, px, py } = firstMissed;
      const isOffscreen = px < margin || px > width - margin || py < margin || py > usableH - margin;
      if (isOffscreen) {
        const cxView = width / 2;
        const cyView = usableH / 2;
        const ang = Math.atan2(py - cyView, px - cxView);
        const edgeX = Math.max(76 * dpr, Math.min(width - 76 * dpr, px));
        const edgeY = Math.max(28 * dpr, Math.min(usableH - 28 * dpr, py));
        const label = `Titik #${wp.step} terlewat`;

        ctx.save();
        ctx.font = `700 ${Math.round(11.5 * dpr)}px Inter, system-ui, sans-serif`;
        const tw = ctx.measureText(label).width;
        const boxW = tw + 30 * dpr;
        const boxH = 24 * dpr;
        const bx = Math.max(boxW / 2 + 10 * dpr, Math.min(width - boxW / 2 - 10 * dpr, edgeX));
        const by = Math.max(boxH / 2 + 10 * dpr, Math.min(usableH - boxH / 2 - 10 * dpr, edgeY));

        ctx.fillStyle = "rgba(15, 23, 42, 0.92)";
        ctx.strokeStyle = "#f59e0b";
        ctx.lineWidth = 2 * dpr;
        ctx.beginPath();
        ctx.roundRect(bx - boxW / 2, by - boxH / 2, boxW, boxH, 12 * dpr);
        ctx.fill();
        ctx.stroke();

        // Panah arah di sisi kiri pil
        const ax = bx - boxW / 2 + 13 * dpr;
        ctx.save();
        ctx.translate(ax, by);
        ctx.rotate(ang);
        ctx.fillStyle = "#f59e0b";
        ctx.beginPath();
        ctx.moveTo(6 * dpr, 0);
        ctx.lineTo(-4 * dpr, -4.5 * dpr);
        ctx.lineTo(-2 * dpr, 0);
        ctx.lineTo(-4 * dpr, 4.5 * dpr);
        ctx.closePath();
        ctx.fill();
        ctx.restore();

        ctx.fillStyle = "#fde68a";
        ctx.textAlign = "left";
        ctx.textBaseline = "middle";
        ctx.fillText(label, bx - boxW / 2 + 22 * dpr, by + 0.5 * dpr);
        ctx.restore();
      }
    }
  }
}
