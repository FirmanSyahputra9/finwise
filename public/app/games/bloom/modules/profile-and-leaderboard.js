// ═══════════════════════════════════════════════════════════
//  PROFILE
// ═══════════════════════════════════════════════════════════
function loadAccountProfile() {
    const root = document.getElementById("bloom-game-component");
    const photoUrl = root?.dataset.accountPhotoUrl || "";
    const accountNameEl = document.getElementById("profile-account-name");
    if (accountNameEl)
        accountNameEl.textContent = root?.dataset.accountName || "";

    const img = document.getElementById("profile-btn-img");
    const em = document.getElementById("profile-btn-emoji");
    if (photoUrl) {
        img.src = photoUrl;
        img.style.display = "block";
        em.style.display = "none";
    } else {
        img.style.display = "none";
        em.style.display = "";
    }

    const pImg = document.getElementById("profile-avatar-img");
    const pEm = document.getElementById("profile-avatar-emoji");
    if (photoUrl) {
        pImg.src = photoUrl;
        pImg.style.display = "block";
        pEm.style.display = "none";
    } else {
        pImg.style.display = "none";
        pEm.style.display = "";
    }
}
function openProfile() {
    switchProfileTab("main");
    _updateProfileStats();
    document.getElementById("profile-overlay").classList.add("open");
}
function closeProfile() {
    document.getElementById("profile-overlay").classList.remove("open");
}
function switchProfileTab(tab) {
    document.getElementById("profile-tab-main").style.display =
        tab === "main" ? "" : "none";
    document.getElementById("profile-tab-fav").style.display =
        tab === "fav" ? "" : "none";
    document
        .getElementById("profile-tab-btn-main")
        .classList.toggle("active", tab === "main");
    document
        .getElementById("profile-tab-btn-fav")
        .classList.toggle("active", tab === "fav");
    if (tab === "fav") renderFavorites();
}
function _updateProfileStats() {
    document.getElementById("profile-stat-coins").textContent =
        "🪙 " + state.coins.toLocaleString(bloomLocale());
    document.getElementById("profile-stat-fragments").textContent =
        "🎫 " + state.fragments;
    const total = Object.keys(state.inventory)
        .filter((k) => PLANTS[k])
        .reduce((s, k) => s + (state.inventory[k] || 0), 0);
    document.getElementById("profile-stat-plants").textContent = total;
}
let lbActiveTab = "season";

let seasonResetInProgress = false;
async function checkSeasonReset() {
    if (seasonResetInProgress) return;
    if (!state.season.startedAt) {
        state.season.startedAt = Date.now();
        saveState();
        return;
    }
    const now = Date.now();
    const elapsed = now - state.season.startedAt;
    if (elapsed < SEASON_LENGTH_MS) return;

    seasonResetInProgress = true;
    let rank = -1;
    try {
        const players =
            (await window.bloomGardenBridge?.leaderboard("season")) || [];
        rank = players.findIndex((player) => player.isMe);
    } catch (_) {}
    let rewardMsg = "";
    if (rank >= 0 && rank < SEASON_REWARDS.length) {
        const r = SEASON_REWARDS[rank];
        addCoins(r.coins);
        if (r.crates) state.xpCrates += r.crates;
        rewardMsg = bloomT("msg_season_rank", {
            rank: rank + 1,
            coins: r.coins,
            crates: r.crates ? ` + 🎫${r.crates}` : "",
        });
    } else if (rank >= 0 && state.season.coinsEarned > 0) {
        addCoins(SEASON_PARTICIPATION_REWARD);
        rewardMsg = bloomT("msg_season_participation", {
            coins: SEASON_PARTICIPATION_REWARD,
        });
    } else {
        rewardMsg = bloomT("msg_season_started");
    }
    state.season.coinsEarned = 0;
    state.season.startedAt = now;
    saveState();
    renderCoins();
    showToast(rewardMsg);
    seasonResetInProgress = false;
}

function openLeaderboard() {
    lbActiveTab = "season";
    document.getElementById("lb-list-overlay").classList.add("open");
    renderLeaderboard();
}
function closeLeaderboard() {
    document.getElementById("lb-list-overlay").classList.remove("open");
}
function switchLbTab(tab) {
    lbActiveTab = tab;
    document
        .getElementById("lb-tab-season")
        .classList.toggle("active", tab === "season");
    document
        .getElementById("lb-tab-global")
        .classList.toggle("active", tab === "global");
    renderLeaderboard();
}

async function renderLeaderboard() {
    const isSeason = lbActiveTab === "season";
    const body = document.getElementById("lb-list-body");
    const escapeHtml = (value) =>
        String(value).replace(
            /[&<>"']/g,
            (char) =>
                ({
                    "&": "&amp;",
                    "<": "&lt;",
                    ">": "&gt;",
                    '"': "&quot;",
                    "'": "&#039;",
                })[char],
        );
    body.textContent = bloomT("msg_loading_leaderboard");
    let list = [];
    try {
        list =
            (await window.bloomGardenBridge?.leaderboard(
                isSeason ? "season" : "global",
            )) || [];
    } catch {
        body.textContent = bloomT("msg_leaderboard_failed");
        return;
    }

    const MEDALS = ["🥇", "🥈", "🥉"];
    const ROW_CLS = ["lb-top1", "lb-top2", "lb-top3"];
    const RANK_CLS = ["gold", "silver", "bronze"];

    let html = "";
    if (isSeason) {
        html += `
      <div class="lb-prize-section">
        <div class="lb-prize-title">🌱 Season rewards (daily)</div>
        <div class="lb-prize-row"><span class="lb-prize-medal">🥇</span><span class="lb-prize-desc">1st place — 🪙${SEASON_REWARDS[0].coins} + 🪅${SEASON_REWARDS[0].crates}</span></div>
        <div class="lb-prize-row"><span class="lb-prize-medal">🥈</span><span class="lb-prize-desc">2nd place — 🪙${SEASON_REWARDS[1].coins}</span></div>
        <div class="lb-prize-row"><span class="lb-prize-medal">🥉</span><span class="lb-prize-desc">3rd place — 🪙${SEASON_REWARDS[2].coins}</span></div>
        <div class="lb-prize-row"><span class="lb-prize-medal">🌱</span><span class="lb-prize-desc">Participation — 🪙${SEASON_PARTICIPATION_REWARD}</span></div>
      </div>`;
    } else {
        html += `
      <div class="lb-prize-section">
        <div class="lb-prize-title">🌍 Global leaderboard</div>
        <div class="lb-prize-row"><span class="lb-prize-medal">∞</span><span class="lb-prize-desc">Total coins earned across all time — never resets</span></div>
      </div>`;
    }

    list.forEach((p, i) => {
        const rank = i + 1;
        const rankEl =
            rank <= 3
                ? `<span class="lb-rank ${RANK_CLS[rank - 1]}">${MEDALS[rank - 1]}</span>`
                : `<span class="lb-rank">${rank}</span>`;
        const rowCls =
            (p.isMe ? "lb-me " : "") + (rank <= 3 ? ROW_CLS[rank - 1] : "");
        const avHtml = p.avatarUrl
            ? `<div class="lb-avatar-circle"><img src="${escapeHtml(p.avatarUrl)}" alt=""></div>`
            : `<div class="lb-avatar-circle">${p.emoji || "🌸"}</div>`;
        const badge = p.isMe ? '<span class="lb-me-badge">YOU</span>' : "";
        html += `
      <div class="lb-player-row ${rowCls}">
        ${rankEl}
        ${avHtml}
        <div class="lb-player-info">
          <div class="lb-player-name">${escapeHtml(p.nickname)}</div>
          <div class="lb-player-coins">🪙 ${p.coins.toLocaleString(bloomLocale())}</div>
        </div>
        ${badge}
      </div>`;
    });
    body.innerHTML = html;
    document.getElementById("lb-last-updated").textContent = isSeason
        ? bloomT("msg_season_leaderboard")
        : bloomT("msg_all_time_leaderboard");

    const left = Math.max(
        0,
        SEASON_LENGTH_MS -
            (Date.now() - (state.season.startedAt || Date.now())),
    );
    document.getElementById("lb-season-timer").textContent = isSeason
        ? `⏳ ${bloomT("msg_season_resets")} ${fmtMs(left)}`
        : "";
}

