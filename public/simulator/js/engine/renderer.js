/**
 * Ichibot Simulator — Multi-Robot HTML5 Canvas 2D Arena Renderer
 * Supports both Single-Robot Simulator Mode and 2-Robot Head-to-Head Battle Mode (Red vs Blue).
 */
import { ROBOT_SPRITE, SENSOR_LAYOUT, NUM_SENSOR } from "./firmware.js";

const FLOOR_COLOR = "#faf9f5";
const LED_COLORS = {
  action: "#ef4444",
  sa: "#22c55e",
  sb: "#3b82f6",
};

let robotSpriteImg = null;
const rawImageCache = new Map();
const brightenedCanvasCache = new Map();

function getRobotSprite() {
  if (!robotSpriteImg && typeof Image !== "undefined") {
    robotSpriteImg = new Image();
    robotSpriteImg.src = ROBOT_SPRITE.src;
  }
  return robotSpriteImg;
}

function getTrackImage(src, rotated90 = false) {
  const cacheKey = rotated90 ? `${src}#rot90` : src;
  const cached = brightenedCanvasCache.get(cacheKey);
  if (cached) return cached;

  let img = rawImageCache.get(src);
  if (!img && typeof Image !== "undefined") {
    img = new Image();
    img.src = src;
    rawImageCache.set(src, img);
  }
  if (!img?.complete || !img.naturalWidth) return null;

  let out = img;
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
    out = off;
  }
  brightenedCanvasCache.set(cacheKey, out);
  return out;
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

  // Raster Track PNG
  if (track.raster) {
    const img = getTrackImage(track.raster.image, !!track.raster.rotated90);
    if (img) {
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = "high";
      ctx.drawImage(img, toX(0), toY(track.raster.heightMm), track.raster.widthMm * scale, track.raster.heightMm * scale);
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

  // Draw Trails for each robot (batched single-path stroke when accentColor is set -> 1000x faster on mobile!)
  for (const bot of robots) {
    if (bot.showTrail === false || !bot.trail?.length || bot.trail.length < 2) continue;
    const trail = bot.trail;
    ctx.lineWidth = 2;
    if (bot.accentColor) {
      ctx.strokeStyle = bot.accentColor;
      ctx.beginPath();
      ctx.moveTo(toX(trail[0].x), toY(trail[0].y));
      for (let i = 1; i < trail.length; i++) {
        ctx.lineTo(toX(trail[i].x), toY(trail[i].y));
      }
      ctx.stroke();
    } else {
      let prevColor = "";
      ctx.beginPath();
      for (let i = 1; i < trail.length; i++) {
        const slip = Math.min(1, trail[i].slip ?? 0);
        const col = slip > 0.95 ? "#ef4444" : slip > 0.75 ? "#f59e0b" : "#10b981";
        if (col !== prevColor) {
          if (prevColor) ctx.stroke();
          prevColor = col;
          ctx.strokeStyle = col;
          ctx.beginPath();
          ctx.moveTo(toX(trail[i - 1].x), toY(trail[i - 1].y));
        }
        ctx.lineTo(toX(trail[i].x), toY(trail[i].y));
      }
      if (prevColor) ctx.stroke();
    }
  }

  // Draw Each Robot Sprite + Sensors + LED + Optional Battle Label
  const sprite = getRobotSprite();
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
    const k = scale / ROBOT_SPRITE.pxPerMm;
    if (sprite?.complete && sprite.naturalWidth) {
      ctx.drawImage(
        sprite,
        -ROBOT_SPRITE.axleX * k,
        -ROBOT_SPRITE.axleY * k,
        ROBOT_SPRITE.width * k,
        ROBOT_SPRITE.height * k
      );
    } else {
      ctx.fillStyle = "#22252b";
      ctx.fillRect(-90 * scale, -150 * scale, 180 * scale, 170 * scale);
    }
    ctx.restore();

    // 14 Line Sensors Overlay
    const bits = bot.sensorBits ?? 0;
    for (let s = 0; s < NUM_SENSOR; s++) {
      if (!((bits >> s) & 1)) continue;
      const layout = SENSOR_LAYOUT[s];
      const worldPt = bot.phys
        ? bot.phys.bodyToWorld(layout.x, layout.y)
        : bodyToWorldFromPose(pose, layout.x, layout.y);
      ctx.beginPath();
      ctx.arc(toX(worldPt.x), toY(worldPt.y), Math.max(2.5, 3.6 * scale), 0, 2 * Math.PI);
      ctx.fillStyle = "#f43f5e";
      ctx.shadowColor = "#f43f5e";
      ctx.shadowBlur = 8;
      ctx.fill();
      ctx.shadowBlur = 0;
    }

    // Status LED
    const ledColor = LED_COLORS[bot.led || ""] ?? null;
    if (ledColor) {
      const worldPt = bot.phys
        ? bot.phys.bodyToWorld(68, 0)
        : bodyToWorldFromPose(pose, 68, 0);
      ctx.beginPath();
      ctx.arc(toX(worldPt.x), toY(worldPt.y), Math.max(3, 8 * scale), 0, 2 * Math.PI);
      ctx.fillStyle = ledColor;
      ctx.shadowColor = ledColor;
      ctx.shadowBlur = 16;
      ctx.fill();
      ctx.shadowBlur = 0;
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
      ctx.fillStyle = bot.accentColor || "#0f172a";
      ctx.beginPath();
      ctx.roundRect(bx - tw / 2 - padX, by - boxH / 2, tw + padX * 2, boxH, 6 * dpr);
      ctx.fill();
      ctx.fillStyle = "#ffffff";
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";
      ctx.fillText(bot.label, bx, by);
      ctx.restore();
    }
  }
}
