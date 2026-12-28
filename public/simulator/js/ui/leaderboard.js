/**
 * Ichibot Simulator — Track Leaderboard Controller (Desktop Card + Mobile Modal)
 * Menampilkan Top 10 tercepat per lintasan + garis pemisah & peringkat user sendiri bila di luar 10 besar.
 */

function escHtml(str) {
  return String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function fmtSec(ms) {
  return `${(Math.max(0, Number(ms) || 0) / 1000).toFixed(2)} s`;
}

function rankBadgeHtml(rank) {
  if (rank === 1) return `<span class="sim-lb-rank sim-lb-gold">#1</span>`;
  if (rank === 2) return `<span class="sim-lb-rank sim-lb-silver">#2</span>`;
  if (rank === 3) return `<span class="sim-lb-rank sim-lb-bronze">#3</span>`;
  return `<span class="sim-lb-rank">#${rank}</span>`;
}

function rowHtml(item) {
  const meClass = item.is_me ? " sim-lb-me" : "";
  const meTag = item.is_me ? `<span class="badge text-bg-info text-dark ms-1" style="font-size:0.62rem;">Anda</span>` : "";
  const teamTitle = item.team_name ? ` title="${escHtml(item.team_name)}"` : "";
  return `
    <div class="sim-lb-row${meClass}"${teamTitle}>
      ${rankBadgeHtml(item.rank)}
      <span class="sim-lb-name text-truncate">${escHtml(item.name)}${meTag}</span>
      <span class="sim-lb-time font-mono">${fmtSec(item.best_time_ms)}</span>
    </div>
  `;
}

export class TrackLeaderboardController {
  constructor({ csrfToken = "", isAuthenticated = false, onToast = null } = {}) {
    this.csrfToken = csrfToken;
    this.isAuthenticated = Boolean(isAuthenticated);
    this.onToast = onToast;
    this.currentSlug = null;
    this.currentStartId = null;
    this.lastPayload = null;
    this.submitting = false;

    this.desktopBody = document.getElementById("lbDesktopBody");
    this.desktopTotal = document.getElementById("lbDesktopTotal");
    this.mobileBody = document.getElementById("lbMobileBody");
    this.mobileTotal = document.getElementById("lbMobileTotal");
    this.mobileTitle = document.getElementById("lbMobileTitle");

    document.getElementById("btnRefreshLeaderboard")?.addEventListener("click", () => {
      if (this.currentSlug) this.load(this.currentSlug, this.currentStartId);
    });
    document.getElementById("btnOpenMobileLeaderboard")?.addEventListener("click", () => {
      if (this.currentSlug) this.load(this.currentSlug, this.currentStartId);
      const modalEl = document.getElementById("leaderboardModal");
      if (modalEl && window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    });
  }

  renderLoading() {
    const html = `<div class="text-center text-secondary py-3 small"><span class="spinner-border spinner-border-sm me-1"></span>Memuat peringkat…</div>`;
    if (this.desktopBody) this.desktopBody.innerHTML = html;
    if (this.mobileBody) this.mobileBody.innerHTML = html;
  }

  render(payload) {
    this.lastPayload = payload;
    const limit = Number(payload?.limit) || 5;
    const topList = Array.isArray(payload?.top) ? payload.top : (Array.isArray(payload?.top10) ? payload.top10.slice(0, limit) : []);
    const myEntry = payload?.my_entry || null;
    const total = Number(payload?.total_entries) || 0;
    const trackName = payload?.track_name || "";

    if (this.mobileTitle && trackName) {
      this.mobileTitle.innerHTML = `<i class="bi bi-trophy-fill text-warning me-1"></i>Top ${limit} · ${escHtml(trackName)}`;
    }

    if (payload?.available === false) {
      this.desktopTotal?.classList.add("d-none");
      this.mobileTotal?.classList.add("d-none");
      const msg = payload.unavailable_message || "leaderboard belom tersedia, hubungi admin";
      const html = `<div class="text-center text-secondary py-3 small"><i class="bi bi-info-circle text-warning me-1"></i>${escHtml(msg)}</div>`;
      if (this.desktopBody) this.desktopBody.innerHTML = html;
      if (this.mobileBody) this.mobileBody.innerHTML = html;
      return;
    }

    this.desktopTotal?.classList.remove("d-none");
    this.mobileTotal?.classList.remove("d-none");
    if (this.desktopTotal) this.desktopTotal.textContent = `${total} peserta`;
    if (this.mobileTotal) this.mobileTotal.textContent = `${total} peserta`;

    let html = "";
    if (topList.length === 0) {
      html = `<div class="text-center text-secondary py-3 small">Belum ada catatan waktu di lintasan ini.<br><span style="font-size:0.72rem;">Jadilah yang pertama mencapai Finish dari Start!</span></div>`;
    } else {
      html = topList.map(rowHtml).join("");
      // Jika user login berada di luar Top 5 -> tampilkan garis pemisah + peringkatnya di bawah #5
      if (myEntry && Number(myEntry.rank) > limit) {
        html += `<hr class="sim-lb-divider">${rowHtml(myEntry)}`;
      }
    }

    if (!payload?.authenticated) {
      html += `<div class="text-center text-secondary mt-2 pt-2 border-top border-secondary-subtle" style="font-size:0.72rem;"><i class="bi bi-lock me-1"></i>Login untuk mencatat rekor waktu Anda.</div>`;
    } else if (!myEntry && topList.length > 0) {
      html += `<div class="text-center text-secondary mt-2 pt-2 border-top border-secondary-subtle" style="font-size:0.72rem;">Selesaikan lintasan penuh dari Start untuk masuk peringkat.</div>`;
    }

    if (this.desktopBody) this.desktopBody.innerHTML = html;
    if (this.mobileBody) this.mobileBody.innerHTML = html;
  }

  async load(slug, startId = null) {
    if (!slug) return;
    const normStart = startId ? String(startId) : null;
    const changed = this.currentSlug !== slug || this.currentStartId !== normStart;
    this.currentSlug = slug;
    this.currentStartId = normStart;
    if (!this.lastPayload || changed) {
      this.renderLoading();
    }
    try {
      const qs = normStart ? `?start_id=${encodeURIComponent(normStart)}` : "";
      const res = await fetch(`/api/tracks/${encodeURIComponent(slug)}/leaderboard${qs}`, { cache: "no-store" });
      if (!res.ok) return;
      const payload = await res.json();
      if (this.currentSlug === slug && this.currentStartId === normStart) {
        this.render(payload);
      }
    } catch {}
  }

  async submitTime(slug, timeMs, { startId = null, planNo = null } = {}) {
    if (!this.isAuthenticated || !slug || this.submitting) return null;
    if (this.lastPayload && this.lastPayload.available === false) return null;
    const ms = Math.round(Number(timeMs) || 0);
    if (ms < 300 || ms > 600000) return null;

    this.submitting = true;
    try {
      const token = this.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || "";
      const res = await fetch(`/api/tracks/${encodeURIComponent(slug)}/leaderboard`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "Accept": "application/json",
          "X-CSRF-TOKEN": token,
        },
        body: JSON.stringify({
          time_ms: ms,
          start_id: startId,
          plan_no: planNo,
        }),
      });
      if (!res.ok) return null;
      const json = await res.json();
      if (json.leaderboard && this.currentSlug === slug) {
        this.render(json.leaderboard);
      }
      if (json.improved && this.onToast) {
        const rankStr = json.rank ? ` (Peringkat #${json.rank})` : "";
        this.onToast(`Rekor baru! ${fmtSec(ms)}${rankStr}`);
      }
      return json;
    } catch {
      return null;
    } finally {
      this.submitting = false;
    }
  }
}
