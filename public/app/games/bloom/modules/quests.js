// ═══════════════════════════════════════════════════════════
//  v0.5 — QUESTS
// ═══════════════════════════════════════════════════════════
let QUEST_REFRESH_MS = 30 * 60 * 1000;
const QUEST_REROLL_COOLDOWN_MS = 30 * 60 * 1000;
let QUEST_REROLL_MAX_PER_DAY = 5;
let QUEST_ALL_DONE_BONUS = { keys: 1, coins: 500, paidCrates: 2 };
let QUEST_TEMPLATES = [
    {
        id: "harvest",
        icon: "🧺",
        mk: (t) => `Collect harvest ×${t}`,
        target: () => randInt(5, 20),
    },
    {
        id: "plant",
        icon: "🌱",
        mk: (t) => `Plant seeds ×${t}`,
        target: () => randInt(5, 20),
    },
    {
        id: "sellcoins",
        icon: "💰",
        mk: (t) => `Earn by selling 🪙${t}`,
        target: () => randInt(80, 400),
    },
    {
        id: "crate",
        icon: "📦",
        mk: (t) => `Unlock crates ×${t}`,
        target: () => randInt(1, 3),
    },
    {
        id: "tool",
        icon: "🛠️",
        mk: (t) => `Use tool ×${t}`,
        target: () => randInt(3, 10),
    },
    {
        id: "spin",
        icon: "🎡",
        mk: (t) => `Spin the wheel of fortune ×${t}`,
        target: () => randInt(1, 3),
    },
    {
        id: "fragments",
        icon: "🎫",
        mk: (t) => `Collect 🎫 fragments ×${t}`,
        target: () => randInt(15, 60),
    },
];
function newQuestFromTemplate(tpl, isBonusSlot) {
    const target = tpl.target();
    return {
        id: tpl.id,
        icon: tpl.icon,
        desc: tpl.mk(target),
        target,
        progress: 0,
        reward: randInt(10, 50),
        claimed: false,
        isBonusSlot: !!isBonusSlot,
    };
}
function generateQuests() {
    const shuffled = [...QUEST_TEMPLATES]
        .sort(() => Math.random() - 0.5)
        .slice(0, 5);
    return shuffled.map((t) => newQuestFromTemplate(t));
}
function normalizeStoredQuestPresentation() {
    if (!Array.isArray(state.quests.list)) {
        state.quests.list = [];
        return;
    }

    state.quests.list = state.quests.list.map((quest) => {
        if (!quest || typeof quest !== "object") return quest;
        const template = QUEST_TEMPLATES.find((item) => item.id === quest.id);
        if (!template) return quest;

        const target =
            Number.isFinite(Number(quest.target)) && Number(quest.target) > 0
                ? Math.floor(Number(quest.target))
                : template.target();

        return {
            ...quest,
            icon: template.icon,
            desc: template.mk(target),
            target,
        };
    });
}
function questsDayKey() {
    const d = new Date();
    return d.getFullYear() + "-" + d.getMonth() + "-" + d.getDate();
}
function ensureQuestRerollDay() {
    const key = questsDayKey();
    if (state.quests.rerollDayKey !== key) {
        state.quests.rerollDayKey = key;
        state.quests.rerollsUsedToday = 0;
        saveState();
    }
}
function maybeRefreshQuests() {
    ensureQuestRerollDay();
    const now = Date.now();
    if (
        now - state.quests.lastRefresh >= QUEST_REFRESH_MS ||
        !state.quests.list.length
    ) {
        state.quests.list = generateQuests();
        state.quests.lastRefresh = now;
        state.quests.bonusClaimed = false;
        saveState();
    }
}
function rerollQuests() {
    ensureQuestRerollDay();
    const now = Date.now();
    if (state.quests.rerollsUsedToday >= QUEST_REROLL_MAX_PER_DAY) {
        showToast(bloomT("msg_daily_refresh_limit"));
        return;
    }
    const cd =
        QUEST_REROLL_COOLDOWN_MS - (now - (state.quests.lastRerollAt || 0));
    if (state.quests.lastRerollAt && cd > 0) {
        showToast("⏳ " + bloomT("msg_cooldown") + " " + fmtMs(cd));
        return;
    }
    state.quests.list = generateQuests();
    const bonusTpl =
        QUEST_TEMPLATES[Math.floor(Math.random() * QUEST_TEMPLATES.length)];
    state.quests.list.push(newQuestFromTemplate(bonusTpl, true));
    state.quests.lastRefresh = now;
    state.quests.bonusClaimed = false;
    state.quests.rerollsUsedToday++;
    state.quests.lastRerollAt = now;
    saveState();
    renderQuests();
    updateQuestsFabBadge();
    showToast("🆕 " + bloomT("msg_quests_refreshed"));
}
function questProgress(id, amount) {
    if (amount <= 0) return;
    let changed = false;
    state.quests.list.forEach((q) => {
        if (q.claimed) return;
        if (q.id === id) {
            q.progress = Math.min(q.target, q.progress + amount);
            changed = true;
        }
    });
    if (changed) {
        saveState();
        updateQuestsFabBadge();
        if (
            document.getElementById("quests-overlay").classList.contains("open")
        )
            renderQuests();
    }
}
function questsAllBaseDone() {
    const base = state.quests.list.slice(0, 5);
    return base.length >= 5 && base.every((q) => q.claimed);
}
function updateQuestsFabBadge() {
    const claimable =
        state.quests.list.filter((q) => !q.claimed && q.progress >= q.target)
            .length +
        (questsAllBaseDone() && !state.quests.bonusClaimed ? 1 : 0);
    const badge = document.getElementById("quests-fab-badge");
    if (badge) {
        badge.textContent = claimable;
        badge.classList.toggle("show", claimable > 0);
    }
    const passBadge = document.getElementById("pass-quests-btn-badge");
    if (passBadge) {
        passBadge.textContent = claimable;
        passBadge.classList.toggle("show", claimable > 0);
    }
}
function claimQuest(idx) {
    const q = state.quests.list[idx];
    if (!q || q.claimed || q.progress < q.target) return;
    q.claimed = true;
    grantPassXp(q.reward);
    saveState();
    renderQuests();
    updateQuestsFabBadge();
    renderCoins();
    playSound("buy");
    showToast(bloomT("msg_quest_complete", { reward: q.reward }));
}
function claimQuestsBonus() {
    if (state.quests.bonusClaimed || !questsAllBaseDone()) return;
    state.quests.bonusClaimed = true;
    state.keys += QUEST_ALL_DONE_BONUS.keys;
    addCoins(QUEST_ALL_DONE_BONUS.coins);
    for (let i = 0; i < QUEST_ALL_DONE_BONUS.paidCrates; i++)
        rollCrateReward("paid");
    saveState();
    renderQuests();
    updateQuestsFabBadge();
    renderCoins();
    renderInventory();
    playSound("buy");
    showToast(
        bloomT("msg_all_quests_bonus", {
            keys: QUEST_ALL_DONE_BONUS.keys,
            coins: QUEST_ALL_DONE_BONUS.coins,
            crates: QUEST_ALL_DONE_BONUS.paidCrates,
        }),
    );
}

// ═══════════════════════════════════════════════════════════
function openQuests() {
    maybeRefreshQuests();
    ensureQuestRerollDay();
    renderQuests();
    document.getElementById("quests-overlay").classList.add("open");
}
function closeQuests() {
    document.getElementById("quests-overlay").classList.remove("open");
}
function renderQuests() {
    const list = document.getElementById("quests-list");
    list.innerHTML = "";
    state.quests.list.forEach((q, idx) => {
        const done = q.progress >= q.target;
        const template = QUEST_TEMPLATES.find((item) => item.id === q.id);
        const icon = template?.icon || q.icon || "🌱";
        const description =
            template && Number.isFinite(Number(q.target))
                ? template.mk(Number(q.target))
                : q.desc;
        const card = document.createElement("div");
        card.className =
            "quest-card" +
            (q.claimed ? " quest-done" : "") +
            (q.isBonusSlot ? " quest-bonus-slot" : "");
        card.innerHTML = `
      <div class="quest-top-row">
        <span class="quest-icon">${icon}</span>
        <span class="quest-desc">${description}${q.isBonusSlot ? ' <span style="opacity:0.6;font-size:10px;">(extra.)</span>' : ""}</span>
        <span class="quest-reward">+${q.reward} 🧩</span>
      </div>
      <div class="quest-progress-wrap"><div class="quest-progress-bar" style="width:${Math.min(100, (q.progress / q.target) * 100)}%"></div></div>
      <div class="quest-bottom-row">
        <span class="quest-progress-text">${Math.min(q.progress, q.target)}/${q.target}</span>
        <button class="quest-claim-btn" ${!done || q.claimed ? "disabled" : ""} onclick="claimQuest(${idx})">${q.claimed ? "Claimed ✓" : "Claim"}</button>
      </div>
    `;
        list.appendChild(card);
    });
    const left = Math.max(
        0,
        QUEST_REFRESH_MS - (Date.now() - state.quests.lastRefresh),
    );
    document.getElementById("quests-refresh-timer").textContent =
        bloomT("msg_refresh_in") + " " + fmtMs(left);

    const bonusWrap = document.getElementById("quests-bonus-wrap");
    if (questsAllBaseDone() && !state.quests.bonusClaimed) {
        bonusWrap.innerHTML = `
      <div id="quests-bonus-card">
        <span style="font-size:26px;">🎁</span>
        <div class="qb-text">All 5 quests complete! Claim your bonus: 🔑${QUEST_ALL_DONE_BONUS.keys} + 🪙${QUEST_ALL_DONE_BONUS.coins} + 🎁×${QUEST_ALL_DONE_BONUS.paidCrates}</div>
        <button class="qb-claim-btn" onclick="claimQuestsBonus()">Collect!</button>
      </div>`;
    } else {
        bonusWrap.innerHTML = "";
    }

    const rerollBtn = document.getElementById("quests-reroll-btn");
    const rerollSub = document.getElementById("quests-reroll-sub");
    const usesLeft = QUEST_REROLL_MAX_PER_DAY - state.quests.rerollsUsedToday;
    const cd =
        QUEST_REROLL_COOLDOWN_MS -
        (Date.now() - (state.quests.lastRerollAt || 0));
    const onCooldown = state.quests.lastRerollAt && cd > 0;
    rerollBtn.disabled = usesLeft <= 0 || onCooldown;
    rerollSub.textContent =
        usesLeft <= 0
            ? bloomT("msg_on_tomorrow")
            : onCooldown
              ? fmtMs(cd)
              : usesLeft + "/" + QUEST_REROLL_MAX_PER_DAY;

    updateQuestsFabBadge();
}

// ═══════════════════════════════════════════════════════════
//  v0.5 — PASS UI
