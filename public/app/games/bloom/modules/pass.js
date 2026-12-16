function grantPassXp(amount) {
    if (amount <= 0) return;
    state.pass.xp += amount;
    saveState();
}
function passLevel() {
    return Math.min(
        PASS_MAX_LEVEL,
        Math.floor(state.pass.xp / PASS_XP_PER_LEVEL),
    );
}
function passXpIntoLevel() {
    return state.pass.xp - passLevel() * PASS_XP_PER_LEVEL;
}
function grantPassReward(r) {
    switch (r.type) {
        case "coins":
            addCoins(r.amount);
            break;
        case "fragments":
            state.fragments += r.amount;
            while (state.fragments >= 100) {
                state.fragments -= 100;
                state.xpCrates++;
            }
            break;
        case "tool":
            state.inventory[r.kind === "water" ? "tool_water" : "tool_shovel"] =
                (state.inventory[
                    r.kind === "water" ? "tool_water" : "tool_shovel"
                ] || 0) + r.amount;
            break;
        case "seed":
            state.inventory["seed_" + r.plantKey] =
                (state.inventory["seed_" + r.plantKey] || 0) + r.qty;
            break;
        case "keys":
            state.keys += r.amount;
            break;
        case "epic_random": {
            for (let i = 0; i < r.qty; i++) {
                const k =
                    EPIC_POOL[Math.floor(Math.random() * EPIC_POOL.length)];
                state.inventory["seed_" + k] =
                    (state.inventory["seed_" + k] || 0) + 1;
            }
            break;
        }
        case "final_free":
            state.fragments += r.amount;
            while (state.fragments >= 100) {
                state.fragments -= 100;
                state.xpCrates++;
            }
            state.inventory["seed_" + r.plantKey] =
                (state.inventory["seed_" + r.plantKey] || 0) + r.qty;
            break;
        case "final_paid":
            addCoins(r.amount);
            state.inventory["seed_" + r.plantKey] =
                (state.inventory["seed_" + r.plantKey] || 0) + r.qty;
            break;
    }
}
function claimPassLevel(track, level) {
    const arr = track === "free" ? PASS_FREE_REWARDS : PASS_PAID_REWARDS;
    const claimedArr =
        track === "free" ? state.pass.freeClaimed : state.pass.paidClaimed;
    if (track === "paid" && !state.pass.paidUnlocked) {
        showToast("💠 " + bloomT("msg_prismatic_pass_locked"));
        return;
    }
    if (level > passLevel()) return;
    if (claimedArr.includes(level)) return;
    const r = arr[level - 1];
    const rewardLabel = r.labelKey ? bloomT(r.labelKey) : r.label;
    claimedArr.push(level);
    saveState();
    // Crate rewards open immediately with the full reveal animation, just like buying one.
    if (r.type === "crate") {
        grantAndRevealCrate(
            r.kind,
            `🎫 ${bloomT("static_pass_reward")} — ${rewardLabel}`,
        );
        renderPass();
        return;
    }
    grantPassReward(r);
    saveState();
    renderCoins();
    renderInventory();
    renderPass();
    playSound("buy");
    const qtyTxt = r.qty
        ? ` ×${r.qty}`
        : r.amount && r.type !== "final_free" && r.type !== "final_paid"
          ? ` ×${r.amount}`
          : "";
    showToast(bloomT("msg_received", { reward: `${rewardLabel}${qtyTxt}` }));
}
function buyPrismaticPass() {
    if (state.pass.paidUnlocked) return;
    if (state.coins < PRISMATIC_PASS_PRICE) {
        showToast(bloomT("msg_insufficient_coins"));
        return;
    }
    state.coins -= PRISMATIC_PASS_PRICE;
    state.pass.paidUnlocked = true;
    saveState();
    renderCoins();
    renderPass();
    playSound("buy");
    updatePrismaticPassShopCard();
    closeOverlay("prismatic-pass-info-overlay");
    showToast("💠 " + bloomT("msg_prismatic_pass_unlocked"));
}
function updatePrismaticPassShopCard() {
    const sub = document.getElementById("prismatic-pass-shop-sub");
    const price = document.getElementById("prismatic-pass-shop-price");
    const buyBtn = document.getElementById("prismatic-pass-buy-btn");
    if (state.pass.paidUnlocked) {
        if (sub) sub.textContent = bloomT("static_pass_unlocked_rewards");
        if (price) {
            price.textContent = "✅ " + bloomT("static_unlocked");
            price.classList.add("owned");
        }
        if (buyBtn) {
            buyBtn.disabled = true;
            buyBtn.textContent = bloomT("static_unlocked") + " ✓";
        }
    } else {
        if (sub) sub.textContent = bloomT("static_pass_premium_rewards");
        if (price) {
            price.textContent =
                "🪙 " + PRISMATIC_PASS_PRICE.toLocaleString(bloomLocale());
            price.classList.remove("owned");
        }
        if (buyBtn) {
            buyBtn.disabled = false;
            buyBtn.textContent =
                bloomT("static_open_for") +
                " 🪙" +
                PRISMATIC_PASS_PRICE.toLocaleString(bloomLocale());
        }
    }
}
function openPrismaticPassInfo() {
    updatePrismaticPassShopCard();
    openOverlay("prismatic-pass-info-overlay");
}

// ═══════════════════════════════════════════════════════════
let passPanelOpen = false;
function openPass() {
    passPanelOpen = true;
    renderPass();
    document.getElementById("pass-panel").classList.add("open");
    document.getElementById("pass-fab").style.display = "none";
    document.getElementById("leaderboard-fab").style.display = "none";
}
function closePass() {
    passPanelOpen = false;
    document.getElementById("pass-panel").classList.remove("open");
    document.getElementById("pass-fab").style.display = "";
    document.getElementById("leaderboard-fab").style.display = "";
}
function renderPass() {
    const lvl = passLevel();
    document.getElementById("pass-level-badge").textContent =
        `Lv. ${lvl}/${PASS_MAX_LEVEL}`;
    const intoLevel =
        lvl >= PASS_MAX_LEVEL ? PASS_XP_PER_LEVEL : passXpIntoLevel();
    document.getElementById("pass-xp-bar").style.width =
        (intoLevel / PASS_XP_PER_LEVEL) * 100 + "%";
    document.getElementById("pass-xp-text").textContent =
        lvl >= PASS_MAX_LEVEL ? "MAX" : `${intoLevel}/${PASS_XP_PER_LEVEL}`;
    document.getElementById("pass-upsell-card").style.display = state.pass
        .paidUnlocked
        ? "none"
        : "flex";
    updateQuestsFabBadge();

    const freeCol = document.getElementById("pass-free-col");
    const paidCol = document.getElementById("pass-paid-col");
    freeCol.innerHTML = "";
    paidCol.innerHTML = "";
    for (let level = 1; level <= PASS_MAX_LEVEL; level++) {
        freeCol.appendChild(buildPassSlot("free", level, lvl));
        paidCol.appendChild(buildPassSlot("paid", level, lvl));
    }
}
function buildPassSlot(track, level, curLvl) {
    const arr = track === "free" ? PASS_FREE_REWARDS : PASS_PAID_REWARDS;
    const claimedArr =
        track === "free" ? state.pass.freeClaimed : state.pass.paidClaimed;
    const r = arr[level - 1];
    const claimed = claimedArr.includes(level);
    const unlocked =
        level <= curLvl && (track === "free" || state.pass.paidUnlocked);
    const isFinal = r.type === "final_free" || r.type === "final_paid";
    const slot = document.createElement("div");
    slot.className =
        "pass-reward-slot " +
        (claimed ? "pr-done" : unlocked ? "pr-ready" : "pr-locked") +
        (isFinal ? " pr-final" : "");
    const btnLabel = claimed ? "✓" : unlocked ? "Claim" : level;
    const qty =
        r.qty ||
        (r.type === "coins" ||
        r.type === "fragments" ||
        r.type === "tool" ||
        r.type === "keys"
            ? r.amount
            : null);
    const rewardLabel = r.labelKey ? bloomT(r.labelKey) : r.label;
    slot.innerHTML = `
    <span class="pr-level">${level}</span>
    <span class="pr-emoji">${r.emoji}</span>
    <span class="pr-name">${rewardLabel}</span>
    ${qty ? `<span class="pr-qty">×${qty}</span>` : ""}
    <button class="pass-claim-mini ${claimed ? "done-mini" : ""}" ${!unlocked || claimed ? "disabled" : ""} onclick="claimPassLevel('${track}',${level})">${btnLabel}</button>
  `;
    return slot;
}

// ═══════════════════════════════════════════════════════════
//  v0.5 — WHEEL OF FORTUNE UI
