/**
 * Ichibot Simulator — 128x128 Monochrome LCD Emulator & 6 Physical Buttons Controller
 */
import { Lcd } from "../engine/lcd.js";

const KEY_TO_BTN = {
  ArrowUp: "UPL",
  ArrowDown: "DWNL",
  Enter: "OKL",
  NumpadEnter: "OKL",
  Equal: "UPR",
  NumpadAdd: "UPR",
  ArrowRight: "UPR",
  Minus: "DWNR",
  NumpadSubtract: "DWNR",
  ArrowLeft: "DWNR",
  Backspace: "OKR",
  Escape: "OKR",
};

const INPUT_TYPES = ["text", "number", "search", "email", "password", "tel", "url"];

function isTypingTarget(el) {
  if (!el) return false;
  return (
    el.tagName === "TEXTAREA" ||
    el.tagName === "SELECT" ||
    el.isContentEditable ||
    (el instanceof HTMLInputElement && INPUT_TYPES.includes(el.type))
  );
}

export class LcdPanelController {
  constructor({ canvas, buttonsRoot, gelengBar, robotUi, onTurn, isBlocked }) {
    this.canvas = canvas;
    this.buttonsRoot = buttonsRoot;
    this.gelengBar = gelengBar;
    this.robotUi = robotUi;
    this.onTurn = onTurn;
    this.isBlocked = isBlocked || (() => false);

    this.lcd = new Lcd();
    this.turnDir = 0;
    this.rafId = 0;
    this.lastTs = performance.now();
    this.gelengVisible = false;

    this._bindButtons();
    this._bindKeyboard();
    this._startLoop();
  }

  _bindButtons() {
    if (!this.buttonsRoot) return;
    this.buttonsRoot.querySelectorAll("[data-robot-btn]").forEach((btn) => {
      const code = btn.getAttribute("data-robot-btn");
      const down = (e) => {
        e.preventDefault();
        btn.setPointerCapture?.(e.pointerId);
        btn.classList.add("active");
        this.robotUi.down(code, performance.now());
      };
      const up = (e) => {
        e.preventDefault();
        btn.classList.remove("active");
        this.robotUi.up(code, performance.now());
      };
      btn.addEventListener("pointerdown", down);
      btn.addEventListener("pointerup", up);
      btn.addEventListener("pointercancel", up);
      btn.addEventListener("lostpointercapture", () => {
        btn.classList.remove("active");
        this.robotUi.up(code, performance.now());
      });
    });

    if (this.gelengBar) {
      this.gelengBar.querySelectorAll("[data-geleng-dir]").forEach((btn) => {
        const dir = Number(btn.getAttribute("data-geleng-dir"));
        const down = (e) => {
          e.preventDefault();
          btn.setPointerCapture?.(e.pointerId);
          this.turnDir = dir;
        };
        const up = () => {
          this.turnDir = 0;
        };
        btn.addEventListener("pointerdown", down);
        btn.addEventListener("pointerup", up);
        btn.addEventListener("pointercancel", up);
      });
    }
  }

  _bindKeyboard() {
    this._onKeyDown = (e) => {
      if (isTypingTarget(e.target) || this.isBlocked()) return;
      const inGeleng =
        this.robotUi.screen === "check" ||
        (this.robotUi.screen === "cal" && this.robotUi.calStep === "step1");

      if ((e.key === "ArrowLeft" || e.key === "ArrowRight") && inGeleng) {
        e.preventDefault();
        this.turnDir = e.key === "ArrowLeft" ? 1 : -1;
        return;
      }

      const btn = KEY_TO_BTN[e.code];
      if (btn) {
        if (document.activeElement instanceof HTMLElement && document.activeElement !== document.body) {
          document.activeElement.blur();
        }
        if (!e.repeat) {
          e.preventDefault();
          this.robotUi.down(btn, performance.now());
        }
      }
    };

    this._onKeyUp = (e) => {
      if (isTypingTarget(e.target) || this.isBlocked()) return;
      if (e.key === "ArrowLeft" || e.key === "ArrowRight") {
        this.turnDir = 0;
      }
      const btn = KEY_TO_BTN[e.code];
      if (btn) this.robotUi.up(btn, performance.now());
    };

    window.addEventListener("keydown", this._onKeyDown);
    window.addEventListener("keyup", this._onKeyUp);
  }

  _startLoop() {
    const tick = (now) => {
      const dt = Math.min(50, now - this.lastTs) / 1000;
      this.lastTs = now;
      this.robotUi.tick(now);

      const showGeleng =
        this.robotUi.screen === "check" ||
        (this.robotUi.screen === "cal" && this.robotUi.calStep === "step1");
      if (showGeleng !== this.gelengVisible) {
        this.gelengVisible = showGeleng;
        if (this.gelengBar) this.gelengBar.classList.toggle("d-none", !showGeleng);
      }
      if (showGeleng && this.turnDir && this.onTurn) {
        this.onTurn(this.turnDir * 1.4 * dt);
      }

      const ctx = this.canvas?.getContext("2d");
      if (ctx) {
        this.robotUi.render(this.lcd);
        const img = ctx.createImageData(128, 128);
        const buf = this.lcd.buf;
        for (let i = 0; i < buf.length; i++) {
          const on = buf[i];
          img.data[i * 4] = on ? 235 : 8;
          img.data[i * 4 + 1] = on ? 235 : 8;
          img.data[i * 4 + 2] = on ? 255 : 12;
          img.data[i * 4 + 3] = 255;
        }
        ctx.putImageData(img, 0, 0);
      }
      this.rafId = requestAnimationFrame(tick);
    };
    this.rafId = requestAnimationFrame(tick);
  }

  destroy() {
    cancelAnimationFrame(this.rafId);
    window.removeEventListener("keydown", this._onKeyDown);
    window.removeEventListener("keyup", this._onKeyUp);
  }
}
