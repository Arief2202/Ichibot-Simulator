/**
 * Ichibot Simulator — Complete Multi-Scale Track Topology Analyzer
 * (Tikungan Tajam, Belokan Lengkung, Pertigaan, Perempatan, & Garis Putus-Putus)
 *
 * Pipeline:
 * 1. High-resolution downsample (~760px) + color-aware black line & invert-zone white line extraction
 * 2. Morphological closing + Zhang-Suen skeletonization (1px centerline)
 * 3. Gap-bridging BFS from Start (respecting Start heading) so dashed lines / color boxes never cut off analysis
 * 4. Junction clustering (pertigaan / perempatan / cabang Y)
 * 5. True chain decomposition + multi-scale local-maximum curvature detection (sharp corners + sweeping curves)
 * 6. Non-maximum suppression + topological ordering from Start -> Finish
 */

const DIRS_8 = [
  [-1, 0], [1, 0], [0, -1], [0, 1],
  [-1, -1], [1, -1], [-1, 1], [1, 1],
];

/**
 * Count distinct 8-connected components among the 8 neighbors around (x, y) in `skel`.
 * A true branch/junction pixel has >= 3 distinct branches (transitions >= 3).
 */
function countBranches(skel, w, idx) {
  const n = [
    skel[idx - w],     // 0: N
    skel[idx - w + 1], // 1: NE
    skel[idx + 1],     // 2: E
    skel[idx + w + 1], // 3: SE
    skel[idx + w],     // 4: S
    skel[idx + w - 1], // 5: SW
    skel[idx - 1],     // 6: W
    skel[idx - w - 1], // 7: NW
  ];
  let transitions = 0;
  let count = 0;
  for (let k = 0; k < 8; k++) {
    if (n[k]) count++;
    if (!n[k] && n[(k + 1) % 8]) transitions++;
  }
  return { count, transitions };
}

/**
 * Analyze a loaded HTMLImageElement of a track and return ordered waypoint dots:
 *   [{ g: 1, x, y, r, kind }, ...]
 *
 * @param {HTMLImageElement} img
 * @param {number} widthMm
 * @param {number} heightMm
 * @param {{x:number, y:number, heading:number}} startPose
 * @param {{a:{x:number,y:number}, b:{x:number,y:number}}|null} finishLine
 * @param {object} opts
 */
export function analyzeTrackWaypoints(img, widthMm, heightMm, startPose, finishLine = null, opts = {}) {
  const maxDim = opts.maxDim || 760;
  const radiusMm = opts.radiusMm || 45;
  const minDistMm = opts.minDistMm || 115;
  const maxDots = opts.maxDots || 120;

  // 1. Downsample track image onto offscreen canvas
  const scale = Math.min(1, maxDim / Math.max(img.naturalWidth, img.naturalHeight));
  const w = Math.max(60, Math.round(img.naturalWidth * scale));
  const h = Math.max(60, Math.round(img.naturalHeight * scale));
  const mmPerPxX = widthMm / w;
  const mmPerPxY = heightMm / h;
  const mmPerPx = (mmPerPxX + mmPerPxY) / 2;

  const canvas = document.createElement("canvas");
  canvas.width = w;
  canvas.height = h;
  const ctx = canvas.getContext("2d", { willReadFrequently: true });
  ctx.fillStyle = "#ffffff";
  ctx.fillRect(0, 0, w, h);
  ctx.drawImage(img, 0, 0, w, h);
  const rgba = ctx.getImageData(0, 0, w, h).data;

  // 2. Color-aware dark pixel mask (ignores saturated Red/Blue/Yellow/Green start & finish markers!)
  const mask = new Uint8Array(w * h);
  for (let i = 0, p = 0; i < mask.length; i++, p += 4) {
    const r = rgba[p], g = rgba[p + 1], b = rgba[p + 2];
    const maxC = r > g ? (r > b ? r : b) : (g > b ? g : b);
    if (maxC < 128) {
      const minC = r < g ? (r < b ? r : b) : (g < b ? g : b);
      if (maxC - minC < 54) mask[i] = 1;
    }
  }

  // Integral image for fast O(W*H) invert-zone detection
  const integral = new Int32Array((w + 1) * (h + 1));
  for (let y = 0; y < h; y++) {
    let rowSum = 0;
    for (let x = 0; x < w; x++) {
      rowSum += mask[y * w + x];
      integral[(y + 1) * (w + 1) + (x + 1)] = integral[y * (w + 1) + (x + 1)] + rowSum;
    }
  }
  const boxSum = (x0, y0, x1, y1) => {
    x0 = Math.max(0, x0); y0 = Math.max(0, y0);
    x1 = Math.min(w - 1, x1); y1 = Math.min(h - 1, y1);
    return (
      integral[(y1 + 1) * (w + 1) + (x1 + 1)] -
      integral[y0 * (w + 1) + (x1 + 1)] -
      integral[(y1 + 1) * (w + 1) + x0] +
      integral[y0 * (w + 1) + x0]
    );
  };

  // Detect solid black invert-floor zones (~55mm half-box with > 65% dark fill)
  const invertArea = new Uint8Array(w * h);
  const bigRad = Math.max(5, Math.round(52 / mmPerPx));
  for (let y = 0; y < h; y++) {
    for (let x = 0; x < w; x++) {
      const area =
        (Math.min(w - 1, x + bigRad) - Math.max(0, x - bigRad) + 1) *
        (Math.min(h - 1, y + bigRad) - Math.max(0, y - bigRad) + 1);
      const sum = boxSum(x - bigRad, y - bigRad, x + bigRad, y + bigRad);
      if (sum > area * 0.65) invertArea[y * w + x] = 1;
    }
  }

  // Unified line mask: black lines on white floor + white lines inside black invert zones
  const lineMask = new Uint8Array(w * h);
  for (let i = 0; i < mask.length; i++) {
    lineMask[i] = invertArea[i] ? (mask[i] ? 0 : 1) : mask[i];
  }

  // Morphological 1px closing (dilate small gaps + fill pinholes) before thinning
  const skel = new Uint8Array(lineMask);
  for (let y = 1; y < h - 1; y++) {
    const row = y * w;
    for (let x = 1; x < w - 1; x++) {
      const idx = row + x;
      if (!lineMask[idx]) {
        const n4 = lineMask[idx - 1] + lineMask[idx + 1] + lineMask[idx - w] + lineMask[idx + w];
        if (n4 >= 3) skel[idx] = 1;
      }
    }
  }

  // 3. Zhang-Suen Thinning -> clean 1-pixel centerline
  const toRemove = new Uint8Array(w * h);
  for (let iter = 0; iter < 50; iter++) {
    let changed = false;
    for (let step = 0; step < 2; step++) {
      toRemove.fill(0);
      for (let y = 1; y < h - 1; y++) {
        const row = y * w;
        for (let x = 1; x < w - 1; x++) {
          const i = row + x;
          if (!skel[i]) continue;
          const p2 = skel[i - w];
          const p3 = skel[i - w + 1];
          const p4 = skel[i + 1];
          const p5 = skel[i + w + 1];
          const p6 = skel[i + w];
          const p7 = skel[i + w - 1];
          const p8 = skel[i - 1];
          const p9 = skel[i - w - 1];
          const B = p2 + p3 + p4 + p5 + p6 + p7 + p8 + p9;
          if (B < 2 || B > 6) continue;
          const A =
            (!p2 && p3 ? 1 : 0) +
            (!p3 && p4 ? 1 : 0) +
            (!p4 && p5 ? 1 : 0) +
            (!p5 && p6 ? 1 : 0) +
            (!p6 && p7 ? 1 : 0) +
            (!p7 && p8 ? 1 : 0) +
            (!p8 && p9 ? 1 : 0) +
            (!p9 && p2 ? 1 : 0);
          if (A !== 1) continue;
          if (step === 0) {
            if (p2 * p4 * p6 !== 0) continue;
            if (p4 * p6 * p8 !== 0) continue;
          } else {
            if (p2 * p4 * p8 !== 0) continue;
            if (p2 * p6 * p8 !== 0) continue;
          }
          toRemove[i] = 1;
          changed = true;
        }
      }
      for (let i = 0; i < skel.length; i++) {
        if (toRemove[i]) skel[i] = 0;
      }
    }
    if (!changed) break;
  }

  // Prune tiny border frame artifacts (1-2px near canvas border)
  for (let x = 0; x < w; x++) {
    skel[x] = 0;
    skel[(h - 1) * w + x] = 0;
  }
  for (let y = 0; y < h; y++) {
    skel[y * w] = 0;
    skel[y * w + (w - 1)] = 0;
  }

  // Coordinate helpers
  const pxToMm = (px, py) => ({
    x: Math.round((px + 0.5) * mmPerPxX * 2) / 2,
    y: Math.round((heightMm - (py + 0.5) * mmPerPxY) * 2) / 2,
  });
  const mmToPx = (xMm, yMm) => ({
    x: Math.max(1, Math.min(w - 2, Math.round(xMm / mmPerPxX))),
    y: Math.max(1, Math.min(h - 2, Math.round((heightMm - yMm) / mmPerPxY))),
  });

  // 4. Find all skeleton connected components & filter out tiny dust (< 10px, e.g., logos/text specks)
  const compId = new Int32Array(w * h).fill(-1);
  const compPixels = [];
  for (let y = 1; y < h - 1; y++) {
    for (let x = 1; x < w - 1; x++) {
      const startI = y * w + x;
      if (!skel[startI] || compId[startI] !== -1) continue;
      const cid = compPixels.length;
      const q = [startI];
      compId[startI] = cid;
      let qh = 0;
      while (qh < q.length) {
        const cur = q[qh++];
        const cx = cur % w, cy = Math.floor(cur / w);
        for (const [dx, dy] of DIRS_8) {
          const ni = (cy + dy) * w + (cx + dx);
          if (skel[ni] && compId[ni] === -1) {
            compId[ni] = cid;
            q.push(ni);
          }
        }
      }
      if (q.length < 10) {
        for (const p of q) {
          skel[p] = 0;
          compId[p] = -1;
        }
      } else {
        compPixels.push(q);
      }
    }
  }
  if (compPixels.length === 0) return [];

  // 5. Gap-Bridging Topological BFS from Start (respects Start heading & crosses dashed-line / color-box gaps!)
  const startPx = startPose ? mmToPx(startPose.x, startPose.y) : { x: Math.floor(w / 2), y: Math.floor(h / 2) };
  let seedIdx = -1;
  let bestSeedD = Infinity;
  for (const list of compPixels) {
    for (const i of list) {
      const x = i % w, y = Math.floor(i / w);
      const d = (x - startPx.x) ** 2 + (y - startPx.y) ** 2;
      if (d < bestSeedD) {
        bestSeedD = d;
        seedIdx = i;
      }
    }
  }
  if (seedIdx < 0) return [];

  const distFromStart = new Float32Array(w * h).fill(-1);
  const visitedList = [];
  const hx = Math.cos(startPose?.heading ?? 0);
  const hy = -Math.sin(startPose?.heading ?? 0);
  const seedX = seedIdx % w, seedY = Math.floor(seedIdx / w);

  const runBfsFrom = (startNode, initialDist, respectHeading) => {
    const q = [startNode];
    distFromStart[startNode] = initialDist;
    visitedList.push(startNode);
    let qh = 0;
    while (qh < q.length) {
      const cur = q[qh++];
      const cx = cur % w, cy = Math.floor(cur / w);
      const cd = distFromStart[cur];
      for (const [dx, dy] of DIRS_8) {
        const nx = cx + dx, ny = cy + dy;
        if (nx < 1 || ny < 1 || nx >= w - 1 || ny >= h - 1) continue;
        const ni = ny * w + nx;
        if (!skel[ni] || distFromStart[ni] >= 0) continue;
        if (respectHeading && cd < 8) {
          const dot = (nx - seedX) * hx + (ny - seedY) * hy;
          if (dot < -1.5) continue;
        }
        distFromStart[ni] = cd + (dx && dy ? 1.414 : 1);
        visitedList.push(ni);
        q.push(ni);
      }
    }
  };

  runBfsFrom(seedIdx, 0, true);

  // If heading filter left behind a small tail directly behind start, visit it last;
  // also bridge across any disconnected track segments (dashed lines / jump gaps / colored boxes!)
  const maxBridgePx = Math.round(320 / mmPerPx);
  const maxBridgeSq = maxBridgePx * maxBridgePx;

  for (let bridgeIter = 0; bridgeIter < 40; bridgeIter++) {
    // Collect sample of unvisited components
    const unvisitedComps = [];
    for (let cid = 0; cid < compPixels.length; cid++) {
      const list = compPixels[cid];
      if (list.some((p) => distFromStart[p] < 0)) {
        unvisitedComps.push(list);
      }
    }
    if (!unvisitedComps.length) break;

    // Sample visited boundary endpoints/pixels to find closest unvisited segment
    const visitedEndpoints = [];
    for (let i = 0; i < visitedList.length; i += 2) {
      visitedEndpoints.push(visitedList[i]);
    }
    let bestU = -1;
    let bestV = -1;
    let bestD2 = Infinity;

    for (const uList of unvisitedComps) {
      const step = Math.max(1, Math.floor(uList.length / 80));
      for (let j = 0; j < uList.length; j += step) {
        const u = uList[j];
        if (distFromStart[u] >= 0) continue;
        const ux = u % w, uy = Math.floor(u / w);
        for (let k = 0; k < visitedEndpoints.length; k++) {
          const v = visitedEndpoints[k];
          const vx = v % w, vy = Math.floor(v / w);
          const d2 = (ux - vx) ** 2 + (uy - vy) ** 2;
          if (d2 < bestD2) {
            bestD2 = d2;
            bestU = u;
            bestV = v;
          }
        }
      }
    }

    if (bestU === -1 || bestD2 > maxBridgeSq) break;
    const gapDist = Math.sqrt(bestD2);
    runBfsFrom(bestU, distFromStart[bestV] + gapDist, false);
  }

  // 6. Classify Junctions vs Chain Pixels
  const isJunction = new Uint8Array(w * h);
  const junctionPixels = [];
  const skipNearStartPx = Math.round(95 / mmPerPx);

  for (let i = 0; i < visitedList.length; i++) {
    const idx = visitedList[i];
    const { transitions } = countBranches(skel, w, idx);
    if (transitions >= 3) {
      isJunction[idx] = 1;
      junctionPixels.push(idx);
    }
  }

  // Cluster adjacent junction pixels (within 36mm) into single clean junction centroids
  const candidates = []; // { mmX, mmY, kind, score, orderDist }
  const jVisited = new Uint8Array(junctionPixels.length);
  const clusterRadPx = Math.max(4, Math.round(36 / mmPerPx));

  for (let i = 0; i < junctionPixels.length; i++) {
    if (jVisited[i]) continue;
    const cluster = [junctionPixels[i]];
    jVisited[i] = 1;
    for (let k = 0; k < cluster.length; k++) {
      const cx = cluster[k] % w, cy = Math.floor(cluster[k] / w);
      for (let j = i + 1; j < junctionPixels.length; j++) {
        if (jVisited[j]) continue;
        const jx = junctionPixels[j] % w, jy = Math.floor(junctionPixels[j] / w);
        if (Math.abs(jx - cx) <= clusterRadPx && Math.abs(jy - cy) <= clusterRadPx) {
          jVisited[j] = 1;
          cluster.push(junctionPixels[j]);
        }
      }
    }
    let sx = 0, sy = 0, minOrder = Infinity;
    for (const p of cluster) {
      sx += p % w;
      sy += Math.floor(p / w);
      if (distFromStart[p] < minOrder) minOrder = distFromStart[p];
    }
    if (minOrder < skipNearStartPx) continue;
    const mx = sx / cluster.length;
    const my = sy / cluster.length;
    const mm = pxToMm(mx, my);
    candidates.push({
      mmX: mm.x,
      mmY: mm.y,
      kind: "junction",
      score: 200 + Math.min(40, cluster.length * 4),
      orderDist: minOrder,
    });
  }

  // 7. Decompose Non-Junction Skeleton Into True Ordered Chains (handles loops, S-curves, & branches!)
  const chainVisited = new Uint8Array(w * h);
  const chains = [];

  const getNonJunctionNeighbors = (idx) => {
    const cx = idx % w, cy = Math.floor(idx / w);
    const out = [];
    for (const [dx, dy] of DIRS_8) {
      const ni = (cy + dy) * w + (cx + dx);
      if (skel[ni] && !isJunction[ni] && distFromStart[ni] >= 0) out.push(ni);
    }
    return out;
  };

  // Pass A: start chains from endpoints or pixels adjacent to a junction
  const traceChain = (startNode) => {
    const path = [startNode];
    chainVisited[startNode] = 1;
    let cur = startNode;
    while (true) {
      const nbrs = getNonJunctionNeighbors(cur).filter((n) => !chainVisited[n]);
      if (!nbrs.length) break;
      // Prefer orthogonal neighbor first for cleanest 1px chain ordering
      const cx = cur % w, cy = Math.floor(cur / w);
      nbrs.sort((a, b) => {
        const da = Math.abs((a % w) - cx) + Math.abs(Math.floor(a / w) - cy);
        const db = Math.abs((b % w) - cx) + Math.abs(Math.floor(b / w) - cy);
        return da - db;
      });
      cur = nbrs[0];
      chainVisited[cur] = 1;
      path.push(cur);
    }
    if (path.length >= 6) chains.push(path);
  };

  // Start at natural chain endpoints (degree <= 1 in non-junction graph)
  for (const idx of visitedList) {
    if (isJunction[idx] || chainVisited[idx]) continue;
    if (getNonJunctionNeighbors(idx).length <= 1) {
      traceChain(idx);
    }
  }
  // Pass B: closed loops (every pixel has degree 2)
  for (const idx of visitedList) {
    if (isJunction[idx] || chainVisited[idx]) continue;
    traceChain(idx);
  }

  // 8. Multi-Scale Local-Maximum Curvature Detection along every chain!
  //    Scale 1 (~55mm): sharp 90° / hairpin / chicane turns
  //    Scale 2 (~115mm): smooth / wide sweeping curves & U-turns
  const stepSmall = Math.max(4, Math.round(55 / mmPerPx));
  const stepLarge = Math.max(8, Math.round(115 / mmPerPx));

  const analyzeChainAtScale = (path, step, minAngleDeg) => {
    const L = path.length;
    if (L < step * 2 + 1) return;
    const angles = new Float32Array(L);
    for (let i = step; i < L - step; i++) {
      const pPrev = path[i - step];
      const pCur = path[i];
      const pNext = path[i + step];
      const v1x = (pCur % w) - (pPrev % w);
      const v1y = Math.floor(pCur / w) - Math.floor(pPrev / w);
      const v2x = (pNext % w) - (pCur % w);
      const v2y = Math.floor(pNext / w) - Math.floor(pCur / w);
      const l1 = Math.hypot(v1x, v1y);
      const l2 = Math.hypot(v2x, v2y);
      if (l1 < 2 || l2 < 2) continue;
      const cosA = Math.max(-1, Math.min(1, (v1x * v2x + v1y * v2y) / (l1 * l2)));
      angles[i] = (Math.acos(cosA) * 180) / Math.PI;
    }

    // Pick strict local peaks (apex of each turn!) within a window of `step`
    const peakWin = Math.max(3, Math.round(step * 0.85));
    for (let i = step; i < L - step; i++) {
      const a = angles[i];
      if (a < minAngleDeg) continue;
      let isPeak = true;
      for (let j = Math.max(step, i - peakWin); j <= Math.min(L - step - 1, i + peakWin); j++) {
        if (angles[j] > a || (angles[j] === a && j < i)) {
          isPeak = false;
          break;
        }
      }
      if (!isPeak) continue;
      const idx = path[i];
      const dStart = distFromStart[idx];
      if (dStart < skipNearStartPx) continue;
      const mm = pxToMm(idx % w, Math.floor(idx / w));
      candidates.push({
        mmX: mm.x,
        mmY: mm.y,
        kind: "corner",
        score: a + (step === stepSmall ? 15 : 0),
        orderDist: dStart,
      });
    }
  };

  for (const chain of chains) {
    analyzeChainAtScale(chain, stepSmall, 28);
    analyzeChainAtScale(chain, stepLarge, 34);
  }

  // 9. Non-maximum suppression (keep junctions first, then sharpest apex turns; prevent double-dots within minDistMm)
  candidates.sort((a, b) => b.score - a.score);
  const picked = [];
  for (const c of candidates) {
    const tooClose = picked.some((p) => Math.hypot(p.mmX - c.mmX, p.mmY - c.mmY) < minDistMm);
    if (!tooClose) {
      picked.push(c);
    }
  }

  // Sort sequentially by topological distance from Start -> Finish
  picked.sort((a, b) => a.orderDist - b.orderDist);
  const finalDots = picked.slice(0, maxDots);

  return finalDots.map((pt, idx) => ({
    g: idx + 1,
    x: pt.mmX,
    y: pt.mmY,
    r: radiusMm,
    kind: pt.kind,
  }));
}
