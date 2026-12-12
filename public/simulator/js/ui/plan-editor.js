/**
 * Ichibot Simulator — Bootstrap 5 Plan Table (Index 0-150) & Checkpoint (CP 1-9) Editor
 */
import {
  ACTION_LABELS,
  DELAY_MODE_LABELS,
  FAN_STATUS_LABELS,
  GRIPPER_STATUS_LABELS,
  RUN_MODE_LABELS,
  SB_MODE_LABELS,
  SENSOR_TYPE_LABELS,
  TA_MODE_LABELS,
  TB_MODE_LABELS,
  PAGE_SIZE,
  getSensorValueLabel,
  binaryToVisual,
  isAnalogSensorType,
} from "../engine/plan-meta.js";
import { DEFAULT_ACTION, INDEX_PER_PLAN, MAX_NUM_CP } from "../engine/firmware.js";

const LINE_COLOR_LABELS = ["HITAM", "PUTIH"];
const STOP_STEP_LABELS = ["SEBELUM TA", "SETELAH TA"];

function esc(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function sensorLabel(row) {
  const type = Number(row.sensor_type ?? 0);
  if (type === 0) return "DIRECT";
  if (type === 1) return getSensorValueLabel(Number(row.sensor_value ?? 0)) || `S:${row.sensor_value}`;
  if (isAnalogSensorType(type)) return `${SENSOR_TYPE_LABELS[type] || "ANALOG"} (${row.sensor_value})`;
  if (type === 2) return binaryToVisual(Number(row.sensor_value ?? 0));
  return `${SENSOR_TYPE_LABELS[type] || type}:${row.sensor_value}`;
}

export class PlanEditorController {
  constructor({ container, modalEl, getState, onUpdatePlan, isRunning }) {
    this.container = container;
    this.modalEl = modalEl;
    this.getState = getState;
    this.onUpdatePlan = onUpdatePlan;
    this.isRunning = isRunning;

    this.page = 0;
    this.subTab = "indexes"; // indexes | checkpoints
    this.editing = null; // { kind: 'index'|'cp', num: number }
    this.bsModal = null;
    this.dtInstance = null;
    this.savedSearch = "";

    this._bindEvents();
  }

  _getModal() {
    if (!this.bsModal && this.modalEl && window.bootstrap?.Modal) {
      this.bsModal = new window.bootstrap.Modal(this.modalEl);
    }
    return this.bsModal;
  }

  _bindEvents() {
    if (!this.container) return;

    this.container.addEventListener("click", (e) => {
      const tabBtn = e.target.closest("[data-pe-tab]");
      if (tabBtn) {
        const nextTab = tabBtn.getAttribute("data-pe-tab");
        if (nextTab !== this.subTab) {
          this.subTab = nextTab;
          this.page = 0;
          this.savedSearch = "";
          this.render();
        }
        return;
      }

      const editIdx = e.target.closest("[data-edit-index]");
      if (editIdx && !this.isRunning()) {
        this.openEditor("index", Number(editIdx.getAttribute("data-edit-index")));
        return;
      }

      const editCp = e.target.closest("[data-edit-cp]");
      if (editCp && !this.isRunning()) {
        this.openEditor("cp", Number(editCp.getAttribute("data-edit-cp")));
        return;
      }
    });

    this.container.addEventListener("change", (e) => {
      const settingInput = e.target.closest("[data-plan-setting]");
      if (!settingInput || this.isRunning()) return;
      const field = settingInput.getAttribute("data-plan-setting");
      const val =
        settingInput.type === "checkbox"
          ? Number(settingInput.checked)
          : settingInput.type === "number" || settingInput.tagName === "SELECT"
            ? Number(settingInput.value)
            : settingInput.value;
      this.onUpdatePlan((plan) => {
        plan.settings = { ...plan.settings, [field]: val };
      });
    });

    if (this.modalEl) {
      this.modalEl.addEventListener("change", (e) => {
        if (e.target.id === "peFieldACT") {
          const act = Number(e.target.value);
          const def = DEFAULT_ACTION[act];
          if (def) {
            const setVal = (id, v) => {
              const el = this.modalEl.querySelector(`#${id}`);
              if (el) el.value = v;
            };
            setVal("peFieldL", def.L);
            setVal("peFieldR", def.R);
            setVal("peFieldD", def.D);
            setVal("peFieldB", def.B);
          }
        }
      });

      const saveBtn = this.modalEl.querySelector("#peModalSaveBtn");
      saveBtn?.addEventListener("click", () => this._saveModal());
    }
  }

  openEditor(kind, num) {
    const state = this.getState();
    const plan = state.plans[state.activePlan];
    const row = kind === "index" ? plan.indexes[num] : plan.cpActions[num];
    if (!row || !this.modalEl) return;

    this.editing = { kind, num };
    const titleEl = this.modalEl.querySelector("#peModalTitle");
    if (titleEl) {
      titleEl.textContent =
        kind === "index"
          ? `Edit Plan ${state.activePlan + 1} — Index i:${String(num).padStart(3, "0")}`
          : `Edit Plan ${state.activePlan + 1} — Checkpoint CP${num}`;
    }

    const runAfterWrap = this.modalEl.querySelector("#peRunAfterWrap");
    const sensorWrap = this.modalEl.querySelector("#peSensorWrap");
    if (runAfterWrap) runAfterWrap.classList.toggle("d-none", kind !== "cp");
    if (sensorWrap) sensorWrap.classList.toggle("d-none", kind === "cp");

    const set = (id, val) => {
      const el = this.modalEl.querySelector(`#${id}`);
      if (el) el.value = val ?? 0;
    };

    if (kind === "cp") {
      set("peFieldRunAfter", plan.settings.cpIndex[num] ?? 0);
    } else {
      set("peFieldSensorType", row.sensor_type);
      set("peFieldSensorValue", row.sensor_value);
    }

    set("peFieldACT", row.ACT);
    set("peFieldL", row.L);
    set("peFieldR", row.R);
    set("peFieldD", row.D);
    set("peFieldB", row.B);
    set("peFieldModeDelay", row.mode_delay);
    set("peFieldSA", row.SA);
    set("peFieldTA", row.TA);
    set("peFieldModeTA", row.mode_TA);
    set("peFieldSB", row.SB);
    set("peFieldTB", row.TB);
    set("peFieldModeTB", row.mode_TB);
    set("peFieldSBMode", row.SB_MODE);
    set("peFieldLineColor", row.line_color);
    set("peFieldRunMode", row.RUN_MODE);
    set("peFieldPIDNum", row.PID_NUM);
    set("peFieldFan", row.fan_status);
    set("peFieldGripper", row.gripper_status);

    this._getModal()?.show();
  }

  _saveModal() {
    if (!this.editing || !this.modalEl) return;
    const { kind, num } = this.editing;
    const numVal = (id, fallback = 0) => {
      const el = this.modalEl.querySelector(`#${id}`);
      const n = Number(el?.value);
      return Number.isFinite(n) ? Math.trunc(n) : fallback;
    };

    const patch = {
      ACT: numVal("peFieldACT"),
      L: numVal("peFieldL"),
      R: numVal("peFieldR"),
      D: numVal("peFieldD"),
      B: numVal("peFieldB"),
      mode_delay: numVal("peFieldModeDelay"),
      SA: numVal("peFieldSA"),
      TA: numVal("peFieldTA"),
      mode_TA: numVal("peFieldModeTA"),
      SB: numVal("peFieldSB"),
      TB: numVal("peFieldTB"),
      mode_TB: numVal("peFieldModeTB"),
      SB_MODE: numVal("peFieldSBMode"),
      line_color: numVal("peFieldLineColor"),
      RUN_MODE: numVal("peFieldRunMode"),
      PID_NUM: numVal("peFieldPIDNum"),
      fan_status: numVal("peFieldFan"),
      gripper_status: numVal("peFieldGripper"),
    };

    if (kind === "index") {
      patch.sensor_type = numVal("peFieldSensorType");
      patch.sensor_value = numVal("peFieldSensorValue");
      this.onUpdatePlan((plan) => {
        plan.indexes[num] = { ...plan.indexes[num], ...patch };
      });
    } else {
      const runAfter = Math.max(0, Math.min(INDEX_PER_PLAN - 1, numVal("peFieldRunAfter")));
      patch.sensor_type = 0;
      this.onUpdatePlan((plan) => {
        const cpIndex = plan.settings.cpIndex.slice();
        cpIndex[num] = runAfter;
        plan.settings = { ...plan.settings, cpIndex };
        plan.cpActions[num] = { ...plan.cpActions[num], ...patch };
      });
    }

    this._getModal()?.hide();
    this.render();
  }

  render() {
    if (!this.container) return;

    // Save current DataTables page & search before re-rendering
    if (this.dtInstance) {
      try {
        this.page = this.dtInstance.page() || 0;
        this.savedSearch = this.dtInstance.search() || "";
        this.dtInstance.destroy();
      } catch {}
      this.dtInstance = null;
    }

    const state = this.getState();
    const plan = state.plans[state.activePlan];
    const disabledAttr = this.isRunning() ? "disabled" : "";
    const controlLabel = state.settings.runControl === 1 ? "PID" : "LQR";

    let bodyHtml = "";
    if (this.subTab === "indexes") {
      const rows = [];
      for (let i = 0; i < INDEX_PER_PLAN; i++) {
        const r = plan.indexes[i];
        const isStop = i === plan.settings.stopAtIndex;
        rows.push(`
          <tr class="sim-pe-row ${isStop ? "table-warning-subtle" : ""}" data-edit-index="${i}" role="button" title="Klik untuk edit Index ${i}">
            <td class="font-mono fw-semibold text-nowrap" data-order="${i}">i:${String(i).padStart(3, "0")}${isStop ? ' <span class="badge text-bg-danger ms-1">STOP</span>' : ""}</td>
            <td class="text-nowrap small">${esc(sensorLabel(r))}</td>
            <td class="text-nowrap small">${esc(ACTION_LABELS[r.ACT] ?? r.ACT)}</td>
            <td class="font-mono small">${r.L}/${r.R}</td>
            <td class="font-mono small">${r.D} <span class="text-secondary">${esc(DELAY_MODE_LABELS[r.mode_delay] ?? "")}</span></td>
            <td class="font-mono small">${r.SA} / ${r.TA}<span class="text-secondary">${esc(TA_MODE_LABELS?.[r.mode_TA] ?? "")}</span></td>
            <td class="font-mono small">${r.SB} / ${r.TB}<span class="text-secondary">${esc(TB_MODE_LABELS?.[r.mode_TB] ?? "")}</span></td>
            <td class="small">${esc(LINE_COLOR_LABELS[r.line_color] ?? r.line_color)}</td>
            <td class="font-mono small">${controlLabel}${r.PID_NUM}</td>
          </tr>
        `);
      }

      bodyHtml = `
        <div class="table-responsive">
          <table id="simPlanDataTable" class="table table-dark table-hover table-sm align-middle mb-0 sim-plan-table w-100">
            <thead>
              <tr>
                <th>Idx</th>
                <th>Sensor</th>
                <th>ACT</th>
                <th>L/R</th>
                <th>Delay</th>
                <th>SA/TA</th>
                <th>SB/TB</th>
                <th>Line</th>
                <th>${controlLabel}</th>
              </tr>
            </thead>
            <tbody>${rows.join("")}</tbody>
          </table>
        </div>
        <div class="small text-secondary mt-2">Klik baris mana saja untuk mengedit parameter lengkap Index tersebut.</div>
      `;
    } else {
      const cpRows = [];
      for (let cp = 1; cp < MAX_NUM_CP; cp++) {
        const r = plan.cpActions[cp];
        const runAfter = plan.settings.cpIndex[cp] ?? 0;
        cpRows.push(`
          <tr class="sim-pe-row" data-edit-cp="${cp}" role="button" title="Klik untuk edit CP${cp}">
            <td class="font-mono fw-semibold" data-order="${cp}">CP${cp}</td>
            <td class="font-mono" data-order="${runAfter}">i:${String(runAfter).padStart(3, "0")}</td>
            <td class="small">${esc(ACTION_LABELS[r.ACT] ?? r.ACT)}</td>
            <td class="font-mono small">${r.L}/${r.R}</td>
            <td class="font-mono small">${r.D} ${esc(DELAY_MODE_LABELS[r.mode_delay] ?? "")}</td>
            <td class="font-mono small">${r.SA} / ${r.TA}</td>
            <td class="small">${esc(LINE_COLOR_LABELS[r.line_color] ?? r.line_color)}</td>
            <td class="font-mono small">${controlLabel}${r.PID_NUM}</td>
          </tr>
        `);
      }

      bodyHtml = `
        <div class="table-responsive">
          <table id="simPlanDataTable" class="table table-dark table-hover table-sm align-middle mb-0 sim-plan-table w-100">
            <thead>
              <tr>
                <th>CP</th>
                <th>Run After</th>
                <th>ACT</th>
                <th>L/R</th>
                <th>Delay</th>
                <th>SA/TA</th>
                <th>Line</th>
                <th>${controlLabel}</th>
              </tr>
            </thead>
            <tbody>${cpRows.join("")}</tbody>
          </table>
        </div>
        <div class="small text-secondary mt-2">Klik baris Checkpoint untuk mengubah Run After Index & aksi start dari CP tersebut.</div>
      `;
    }

    this.container.innerHTML = `
      <div class="card bg-dark border-secondary-subtle mb-2">
        <div class="card-body p-2">
          <div class="row g-2 align-items-end">
            <div class="col-12 col-sm-5">
              <label class="form-label form-label-xs text-secondary mb-1">Nama Plan (P${state.activePlan + 1})</label>
              <input type="text" maxlength="20" class="form-control form-control-sm bg-black text-light border-secondary"
                data-plan-setting="planName" value="${esc(plan.settings.planName)}" ${disabledAttr}>
            </div>
            <div class="col-4 col-sm-2">
              <label class="form-label form-label-xs text-secondary mb-1">Stop Idx</label>
              <input type="number" min="0" max="150" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-plan-setting="stopAtIndex" value="${plan.settings.stopAtIndex}" ${disabledAttr}>
            </div>
            <div class="col-4 col-sm-3">
              <label class="form-label form-label-xs text-secondary mb-1">Stop Step</label>
              <select class="form-select form-select-sm bg-black text-light border-secondary" data-plan-setting="stopAtStep" ${disabledAttr}>
                ${STOP_STEP_LABELS.map((lbl, idx) => `<option value="${idx}" ${plan.settings.stopAtStep === idx ? "selected" : ""}>${lbl}</option>`).join("")}
              </select>
            </div>
            <div class="col-4 col-sm-2">
              <label class="form-label form-label-xs text-secondary mb-1">Speed</label>
              <input type="number" min="0" max="255" class="form-control form-control-sm bg-black text-light border-secondary font-mono"
                data-plan-setting="defaultSpeed" value="${plan.settings.defaultSpeed}" ${disabledAttr}>
            </div>
          </div>
        </div>
      </div>

      <div class="btn-group btn-group-sm mb-2 w-100" role="group">
        <button type="button" class="btn ${this.subTab === "indexes" ? "btn-primary" : "btn-outline-secondary"}" data-pe-tab="indexes">
          Index (0–150)
        </button>
        <button type="button" class="btn ${this.subTab === "checkpoints" ? "btn-primary" : "btn-outline-secondary"}" data-pe-tab="checkpoints">
          Checkpoint (CP1–CP9)
        </button>
      </div>

      ${bodyHtml}
    `;

    // Initialize offline DataTables on the rendered Plan / Checkpoint table
    const tableEl = this.container.querySelector("#simPlanDataTable");
    if (tableEl && window.DataTable) {
      this.dtInstance = new window.DataTable(tableEl, {
        language: window.ICHIBOT_DT_LANG || {},
        pageLength: this.subTab === "indexes" ? PAGE_SIZE : 10,
        lengthMenu: this.subTab === "indexes" ? [10, 20, 50, 151] : [10],
        order: [[0, "asc"]],
        autoWidth: false,
      });
      if (this.savedSearch) {
        this.dtInstance.search(this.savedSearch).draw(false);
      }
      if (this.page > 0) {
        this.dtInstance.page(this.page).draw("page");
      }
    }
  }
}

export function populatePlanEditorModalOptions(modalEl) {
  if (!modalEl) return;
  const fill = (id, entries) => {
    const sel = modalEl.querySelector(`#${id}`);
    if (!sel) return;
    sel.innerHTML = entries
      .map(([val, label]) => `<option value="${val}">${esc(label)}</option>`)
      .join("");
  };

  fill("peFieldSensorType", Object.entries(SENSOR_TYPE_LABELS));
  fill("peFieldACT", ACTION_LABELS.map((l, i) => [i, l]));
  fill("peFieldModeDelay", DELAY_MODE_LABELS.map((l, i) => [i, l]));
  fill("peFieldModeTA", (TA_MODE_LABELS || DELAY_MODE_LABELS).map((l, i) => [i, l]));
  fill("peFieldModeTB", (TB_MODE_LABELS || DELAY_MODE_LABELS).map((l, i) => [i, l]));
  fill("peFieldSBMode", SB_MODE_LABELS.map((l, i) => [i, l]));
  fill("peFieldLineColor", LINE_COLOR_LABELS.map((l, i) => [i, l]));
  fill("peFieldRunMode", RUN_MODE_LABELS.map((l, i) => [i, l]));
  fill("peFieldFan", FAN_STATUS_LABELS.map((l, i) => [i, l]));
  fill("peFieldGripper", GRIPPER_STATUS_LABELS.map((l, i) => [i, l]));
}
