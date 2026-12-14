/**
 * Ichibot Simulator — Excel (.xlsx) Backup Export & Import
 * Format identik 100% dengan `ichibot-robot-backup-v1` (SIMULATOR_Backup_YYYY-MM-DD.xlsx):
 *   1. Info
 *   2. Pengaturan Plan
 *   3. Plan 1 .. Plan 9 (index 0..150)
 *   4. Checkpoint (plan 1..9 × cp 1..9)
 *   5. Setting Robot
 */
import {
  INDEX_PER_PLAN,
  MAX_NUM_CP,
  NUM_PLANS,
  PLAN_NAME_MAX,
  defaultIndex,
  defaultCpAction,
  defaultRobotSettings,
} from "../engine/firmware.js";
import { parseSavedState } from "../engine/physics.js";

export const EXCEL_BACKUP_FORMAT = "ichibot-robot-backup-v1";

export const INDEX_FIELDS = [
  "sensor_type",
  "sensor_value",
  "ACT",
  "D",
  "B",
  "mode_delay",
  "L",
  "R",
  "fan_status",
  "gripper_status",
  "SA",
  "SB",
  "TA",
  "TB",
  "line_color",
  "mode_TA",
  "mode_TB",
  "SB_MODE",
  "RUN_MODE",
  "PID_NUM",
  "NUM_CAL",
];

function getXlsxLib(xlsxLib) {
  const lib = xlsxLib || (typeof window !== "undefined" ? window.XLSX : globalThis.XLSX);
  if (!lib) {
    throw new Error("Library Excel (SheetJS) belum termuat.");
  }
  return lib;
}

function toInt(val, fallback = 0) {
  if (val === "" || val === null || val === undefined) return fallback;
  const n = Math.trunc(Number(val));
  return Number.isFinite(n) ? n : fallback;
}

function clampInt(val, min, max, fallback = min) {
  const n = toInt(val, fallback);
  return Math.max(min, Math.min(max, n));
}

function formatLocalDate(date = new Date()) {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, "0");
  const d = String(date.getDate()).padStart(2, "0");
  return `${y}-${m}-${d}`;
}

/**
 * Bangun SheetJS Workbook dengan 13 sheet identik `SIMULATOR_Backup_YYYY-MM-DD.xlsx`.
 */
export function buildBackupWorkbook(state, { robotCode = "SIMULATOR", exportedAt = new Date().toISOString(), xlsxLib } = {}) {
  const XLSX = getXlsxLib(xlsxLib);
  const wb = XLSX.utils.book_new();
  const plans = Array.isArray(state?.plans) ? state.plans : [];

  // 1. Sheet "Info"
  const infoRows = [
    ["field", "value"],
    ["format", EXCEL_BACKUP_FORMAT],
    ["robotCode", String(robotCode || "SIMULATOR")],
    ["exportedAt", String(exportedAt)],
  ];
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(infoRows), "Info");

  // 2. Sheet "Pengaturan Plan"
  const planSettingsHeader = [
    "planNo",
    "planName",
    "stopAtIndex",
    "stopAtStep",
    "selectedCpNumber",
    "inverseStatus",
    "defaultSpeed",
    "cpIndex",
    "version",
    "schemaVersion",
    "fwVersion",
  ];
  const planSettingsRows = [planSettingsHeader];
  for (let p = 0; p < NUM_PLANS; p++) {
    const plan = plans[p];
    const s = plan?.settings || {};
    const cpIndexArr = Array.from({ length: MAX_NUM_CP }, (_, c) =>
      clampInt(s.cpIndex?.[c], 0, INDEX_PER_PLAN - 1, 0)
    );
    planSettingsRows.push([
      p + 1,
      String(s.planName ?? `Plan ${p + 1}`).slice(0, PLAN_NAME_MAX),
      clampInt(s.stopAtIndex, 0, INDEX_PER_PLAN - 1, 150),
      clampInt(s.stopAtStep, 0, 1, 0),
      clampInt(s.selectedCp, 0, MAX_NUM_CP - 1, 0),
      Number(!!s.inverseStatus),
      clampInt(s.defaultSpeed, 0, 255, 60),
      JSON.stringify(cpIndexArr),
      "",
      "",
      "",
    ]);
  }
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(planSettingsRows), "Pengaturan Plan");

  // 3..11. Sheets "Plan 1" .. "Plan 9"
  const planHeader = ["indexNo", ...INDEX_FIELDS];
  for (let p = 0; p < NUM_PLANS; p++) {
    const indexes = plans[p]?.indexes || [];
    const rows = [planHeader];
    for (let idx = 0; idx < INDEX_PER_PLAN; idx++) {
      const def = defaultIndex();
      if (idx === 0) def.sensor_type = 0;
      const src = indexes[idx] || def;
      rows.push([
        idx,
        ...INDEX_FIELDS.map((field) => toInt(src[field], def[field])),
      ]);
    }
    XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(rows), `Plan ${p + 1}`);
  }

  // 12. Sheet "Checkpoint" (planNo 1..9 × cp 1..9)
  const cpHeader = ["planNo", "cp", "runAfter", ...INDEX_FIELDS];
  const cpRows = [cpHeader];
  for (let p = 0; p < NUM_PLANS; p++) {
    const plan = plans[p];
    const cpIndex = plan?.settings?.cpIndex || [];
    const cpActions = plan?.cpActions || [];
    for (let cp = 1; cp < MAX_NUM_CP; cp++) {
      const def = defaultCpAction();
      const act = cpActions[cp] || def;
      const runAfter = clampInt(cpIndex[cp], 0, INDEX_PER_PLAN - 1, 0);
      cpRows.push([
        p + 1,
        cp,
        runAfter,
        ...INDEX_FIELDS.map((field) => toInt(act[field], def[field])),
      ]);
    }
  }
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(cpRows), "Checkpoint");

  // 13. Sheet "Setting Robot"
  const settingRows = [["part", "key", "type", "value"]];
  XLSX.utils.book_append_sheet(wb, XLSX.utils.aoa_to_sheet(settingRows), "Setting Robot");

  return wb;
}

/**
 * Download file Excel backup `SIMULATOR_Backup_YYYY-MM-DD.xlsx`.
 */
export function downloadExcelBackup(state, opts = {}) {
  const XLSX = getXlsxLib(opts.xlsxLib);
  const robotCode = opts.robotCode || "SIMULATOR";
  const wb = buildBackupWorkbook(state, { ...opts, robotCode, xlsxLib: XLSX });
  const filename = opts.filename || `${robotCode}_Backup_${formatLocalDate()}.xlsx`;
  XLSX.writeFile(wb, filename);
  return filename;
}

/**
 * Parse ArrayBuffer / Uint8Array dari file `.xlsx` format `ichibot-robot-backup-v1`
 * dan gabungkan ke `currentState` (mempertahankan lintasan & posisi start yang sedang aktif).
 */
export function importExcelBackup(data, currentState, availableTracks = [], { xlsxLib } = {}) {
  const XLSX = getXlsxLib(xlsxLib);
  const wb = XLSX.read(data, { type: data instanceof ArrayBuffer ? "array" : "buffer" });

  if (!wb || !Array.isArray(wb.SheetNames) || wb.SheetNames.length === 0) {
    throw new Error("File Excel kosong atau tidak dapat dibaca.");
  }

  const hasPlanSettings = wb.SheetNames.includes("Pengaturan Plan");
  const hasAnyPlanSheet = Array.from({ length: NUM_PLANS }, (_, i) => `Plan ${i + 1}`)
    .some((name) => wb.SheetNames.includes(name));
  if (!hasPlanSettings && !hasAnyPlanSheet) {
    throw new Error("Format Excel tidak dikenali. Pastikan file memiliki sheet Pengaturan Plan / Plan 1–9.");
  }

  // Clone base state (pertahankan trackId, startId, trackStarts, activePlan, physics, cpPoses, settings)
  const base = parseSavedState(currentState, availableTracks);
  const nextPlans = base.plans.map((p) => ({
    settings: {
      ...p.settings,
      cpIndex: [...p.settings.cpIndex],
    },
    indexes: p.indexes.map((row) => ({ ...row })),
    cpActions: p.cpActions.map((act) => ({ ...act })),
  }));

  // 1. Read Info (metadata opsional)
  let robotCode = "SIMULATOR";
  let exportedAt = "";
  if (wb.SheetNames.includes("Info")) {
    const infoRows = XLSX.utils.sheet_to_json(wb.Sheets["Info"], { defval: "" });
    for (const row of infoRows) {
      const f = String(row.field ?? "").trim();
      const v = String(row.value ?? "").trim();
      if (f === "robotCode" && v) robotCode = v;
      if (f === "exportedAt" && v) exportedAt = v;
    }
  }

  // 2. Read "Pengaturan Plan"
  if (hasPlanSettings) {
    const rows = XLSX.utils.sheet_to_json(wb.Sheets["Pengaturan Plan"], { defval: "" });
    for (const row of rows) {
      const planNo = toInt(row.planNo, 0);
      if (planNo < 1 || planNo > NUM_PLANS) continue;
      const target = nextPlans[planNo - 1].settings;

      if (row.planName !== "" && row.planName !== undefined) {
        target.planName = String(row.planName).slice(0, PLAN_NAME_MAX);
      }
      if (row.stopAtIndex !== "" && row.stopAtIndex !== undefined) {
        target.stopAtIndex = clampInt(row.stopAtIndex, 0, INDEX_PER_PLAN - 1, target.stopAtIndex);
      }
      if (row.stopAtStep !== "" && row.stopAtStep !== undefined) {
        target.stopAtStep = clampInt(row.stopAtStep, 0, 1, target.stopAtStep);
      }
      const selCp = row.selectedCpNumber !== undefined ? row.selectedCpNumber : row.selectedCp;
      if (selCp !== "" && selCp !== undefined) {
        target.selectedCp = clampInt(selCp, 0, MAX_NUM_CP - 1, target.selectedCp);
      }
      if (row.inverseStatus !== "" && row.inverseStatus !== undefined) {
        target.inverseStatus = Number(!!toInt(row.inverseStatus, 0));
      }
      if (row.defaultSpeed !== "" && row.defaultSpeed !== undefined) {
        target.defaultSpeed = clampInt(row.defaultSpeed, 0, 255, target.defaultSpeed);
      }
      if (row.cpIndex !== "" && row.cpIndex !== undefined) {
        try {
          const parsed = typeof row.cpIndex === "string" ? JSON.parse(row.cpIndex) : row.cpIndex;
          if (Array.isArray(parsed)) {
            target.cpIndex = Array.from({ length: MAX_NUM_CP }, (_, c) =>
              clampInt(parsed[c], 0, INDEX_PER_PLAN - 1, 0)
            );
          }
        } catch {}
      }
    }
  }

  // 3. Read "Plan 1" .. "Plan 9"
  let importedPlansCount = 0;
  for (let p = 0; p < NUM_PLANS; p++) {
    const sheetName = `Plan ${p + 1}`;
    if (!wb.SheetNames.includes(sheetName)) continue;
    const rows = XLSX.utils.sheet_to_json(wb.Sheets[sheetName], { defval: "" });
    if (rows.length > 0) importedPlansCount++;
    for (const row of rows) {
      const idx = toInt(row.indexNo, -1);
      if (idx < 0 || idx >= INDEX_PER_PLAN) continue;
      const def = defaultIndex();
      if (idx === 0) def.sensor_type = 0;
      const item = { ...def };
      for (const field of INDEX_FIELDS) {
        if (row[field] !== "" && row[field] !== undefined) {
          item[field] = toInt(row[field], def[field]);
        }
      }
      nextPlans[p].indexes[idx] = item;
    }
  }

  // 4. Read "Checkpoint"
  let importedCheckpointsCount = 0;
  if (wb.SheetNames.includes("Checkpoint")) {
    const rows = XLSX.utils.sheet_to_json(wb.Sheets["Checkpoint"], { defval: "" });
    for (const row of rows) {
      const planNo = toInt(row.planNo, 0);
      const cp = toInt(row.cp, 0);
      if (planNo < 1 || planNo > NUM_PLANS || cp < 1 || cp >= MAX_NUM_CP) continue;

      if (row.runAfter !== "" && row.runAfter !== undefined) {
        nextPlans[planNo - 1].settings.cpIndex[cp] = clampInt(row.runAfter, 0, INDEX_PER_PLAN - 1, 0);
      }

      const def = defaultCpAction();
      const act = { ...def };
      for (const field of INDEX_FIELDS) {
        if (row[field] !== "" && row[field] !== undefined) {
          act[field] = toInt(row[field], def[field]);
        }
      }
      act.sensor_type = 0;
      nextPlans[planNo - 1].cpActions[cp] = act;
      importedCheckpointsCount++;
    }
  }

  // 5. Read "Setting Robot" (opsional, bila terisi dari backup robot fisik)
  const nextSettings = { ...base.settings };
  if (wb.SheetNames.includes("Setting Robot")) {
    const defSettings = defaultRobotSettings();
    const rows = XLSX.utils.sheet_to_json(wb.Sheets["Setting Robot"], { defval: "" });
    for (const row of rows) {
      const key = String(row.key ?? "").trim();
      if (!key || !(key in defSettings)) continue;
      const type = String(row.type ?? "").trim().toLowerCase();
      const rawVal = row.value;
      if (rawVal === "" || rawVal === undefined || rawVal === null) continue;
      try {
        if (type === "json" || typeof defSettings[key] === "object") {
          nextSettings[key] = typeof rawVal === "string" ? JSON.parse(rawVal) : rawVal;
        } else if (type === "boolean" || typeof defSettings[key] === "boolean") {
          nextSettings[key] = rawVal === true || rawVal === 1 || String(rawVal).toLowerCase() === "true" || String(rawVal) === "1";
        } else if (type === "number" || typeof defSettings[key] === "number") {
          const n = Number(rawVal);
          if (Number.isFinite(n)) nextSettings[key] = n;
        } else {
          nextSettings[key] = String(rawVal);
        }
      } catch {}
    }
  }

  const merged = parseSavedState(
    {
      ...base,
      plans: nextPlans,
      settings: nextSettings,
    },
    availableTracks
  );

  // Pertahankan trackStarts dari state sebelumnya
  if (currentState?.trackStarts && typeof currentState.trackStarts === "object") {
    merged.trackStarts = { ...currentState.trackStarts };
  }

  return {
    state: merged,
    importedPlansCount,
    importedCheckpointsCount,
    robotCode,
    exportedAt,
  };
}
