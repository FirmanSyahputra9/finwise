function generateWheelSlots() {
    const slots = WHEEL_SLOT_TEMPLATES.map((t) => {
        const pool =
            t.rarity === "common"
                ? COMMON_POOL
                : t.rarity === "rare"
                  ? RARE_POOL
                  : t.rarity === "epic"
                    ? EPIC_POOL
                    : Object.keys(PLANTS).filter(
                          (k) => PLANTS[k].rarity === "legendary",
                      );
        const plantKey = pool[Math.floor(Math.random() * pool.length)];
        const qty = randInt(t.qtyRange[0], t.qtyRange[1]);
        return { type: "seed", plantKey, qty, chance: t.chance };
    });
    slots.push({ type: "prismatic", chance: 8 });
    // shuffle
    for (let i = slots.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [slots[i], slots[j]] = [slots[j], slots[i]];
    }
    return slots;
}
function maybeRefreshWheelSlots() {
    const now = Date.now();
    if (
        now - state.wheel.lastSlotRefresh >= WHEEL_SLOT_REFRESH_MS ||
        !state.wheel.slots.length
    ) {
        state.wheel.slots = generateWheelSlots();
        state.wheel.lastSlotRefresh = now;
        saveState();
    }
}
function regenWheelSpins() {
    const w = state.wheel;
    if (!w.lastRegenAt) w.lastRegenAt = Date.now();
    if (w.spins >= WHEEL_MAX_SPINS) {
        w.lastRegenAt = Date.now();
        return;
    }
    const elapsed = Date.now() - w.lastRegenAt;
    const gained = Math.floor(elapsed / WHEEL_REGEN_MS);
    if (gained > 0) {
        w.spins = Math.min(WHEEL_MAX_SPINS, w.spins + gained);
        w.lastRegenAt += gained * WHEEL_REGEN_MS;
    }
}

function rollPrismaticCrateRewards() {
    const rewards = [];
    const leaningOdds = { common: 10, rare: 40, epic: 35, legendary: 15 };
    for (let i = 0; i < 3; i++) {
        const rarity = rollRarityFromOdds(leaningOdds);
        const pool = Object.keys(PLANTS).filter(
            (k) => PLANTS[k].rarity === rarity,
        );
        const plantKey = pool[Math.floor(Math.random() * pool.length)];
        rewards.push({ plantKey, qty: randInt(10, 25) });
    }
    const prismPool = Object.keys(PLANTS).filter(
        (k) => PLANTS[k].rarity === "prismatic",
    );
    const prismKey = prismPool[Math.floor(Math.random() * prismPool.length)];
    rewards.push({ plantKey: prismKey, qty: randInt(1, 3), guaranteed: true });
    return rewards;
}

// ═══════════════════════════════════════════════════════════
//  v0.5 — QUESTS UI
// ═══════════════════════════════════════════════════════════
let wheelSpinning = false;
function openWheel() {
    maybeRefreshWheelSlots();
    regenWheelSpins();
    buildWheelSVG();
    renderWheelUI();
    document.getElementById("wheel-overlay").classList.add("open");
}
function closeWheel() {
    if (wheelSpinning) return;
    document.getElementById("wheel-overlay").classList.remove("open");
}
function slotVisual(slot) {
    if (slot.type === "prismatic") return { emoji: "💠", label: "Prismatic" };
    const p = PLANTS[slot.plantKey];
    return { emoji: p.emoji, label: `×${slot.qty}` };
}
function buildWheelSVG() {
    const svg = document.getElementById("wheel-svg");
    const n = state.wheel.slots.length || 8;
    const cx = 120,
        cy = 120,
        r = 112;
    const seg = 360 / n;
    let html = "";
    const colors = [
        "#065f46",
        "#047857",
        "#0e7490",
        "#0369a1",
        "#5b21b6",
        "#7c3aed",
        "#9d174d",
        "#be185d",
    ];
    state.wheel.slots.forEach((slot, i) => {
        const a0 = ((i * seg - 90) * Math.PI) / 180,
            a1 = (((i + 1) * seg - 90) * Math.PI) / 180;
        const x0 = cx + r * Math.cos(a0),
            y0 = cy + r * Math.sin(a0);
        const x1 = cx + r * Math.cos(a1),
            y1 = cy + r * Math.sin(a1);
        const large = seg > 180 ? 1 : 0;
        const fill =
            slot.type === "prismatic"
                ? "url(#prismGrad)"
                : colors[i % colors.length];
        html += `<path d="M${cx},${cy} L${x0.toFixed(1)},${y0.toFixed(1)} A${r},${r} 0 ${large} 1 ${x1.toFixed(1)},${y1.toFixed(1)} Z" fill="${fill}" stroke="rgba(255,255,255,0.25)" stroke-width="1.5"/>`;
        const mid = (a0 + a1) / 2;
        const tx = cx + r * 0.68 * Math.cos(mid),
            ty = cy + r * 0.68 * Math.sin(mid);
        const v = slotVisual(slot);
        html += `<text x="${tx.toFixed(1)}" y="${ty.toFixed(1)}" font-size="20" text-anchor="middle" dominant-baseline="middle">${v.emoji}</text>`;
    });
    svg.innerHTML =
        `<defs><linearGradient id="prismGrad" x1="0" y1="0" x2="1" y2="1">
    <stop offset="0%" stop-color="#f472b6"/><stop offset="33%" stop-color="#facc15"/><stop offset="66%" stop-color="#38bdf8"/><stop offset="100%" stop-color="#a78bfa"/>
  </linearGradient></defs>` + html;
    svg.style.transition = "none";
    svg.style.transform = "rotate(0deg)";
    void svg.offsetWidth;
    svg.style.transition = "";
}
function renderWheelUI() {
    regenWheelSpins();
    for (let i = 0; i < 3; i++)
        document
            .getElementById("wheel-dot-" + i)
            .classList.toggle("filled", i < state.wheel.spins);
    document.getElementById("wheel-spin-btn").disabled =
        state.wheel.spins <= 0 || wheelSpinning;
    document.getElementById("wheel-paid-spin-btn").disabled =
        state.coins < WHEEL_PAID_SPIN_COST || wheelSpinning;
    document.getElementById("wheel-paid-spin-btn").textContent =
        `🪙 ${WHEEL_PAID_SPIN_COST} — spin for coins`;
    const nextIn = Math.max(
        0,
        WHEEL_REGEN_MS - (Date.now() - (state.wheel.lastRegenAt || Date.now())),
    );
    document.getElementById("wheel-timer-text").textContent =
        state.wheel.spins >= WHEEL_MAX_SPINS
            ? bloomT("msg_spins_replenished")
            : bloomT("msg_next_spin") + " " + fmtMs(nextIn);
    const lw = state.wheel.lastWin;
    document.getElementById("wheel-last-win").innerHTML = lw
        ? `Last win: ${lw.emoji} <b>${lw.name}</b>`
        : "";
    const sub = document.getElementById("wheel-card-sub");
    if (sub)
        sub.textContent =
            state.wheel.spins > 0
                ? `${state.wheel.spins} ${bloomT("msg_spins_available")}`
                : bloomT("msg_in_time") + " " + fmtMs(nextIn);
}
function spinWheel(paid) {
    if (wheelSpinning) return;
    regenWheelSpins();
    if (paid) {
        if (state.coins < WHEEL_PAID_SPIN_COST) {
            showToast(bloomT("msg_insufficient_coins"));
            return;
        }
    } else {
        if (state.wheel.spins <= 0) {
            showToast(bloomT("msg_no_free_spins"));
            return;
        }
    }
    wheelSpinning = true;
    if (paid) state.coins -= WHEEL_PAID_SPIN_COST;
    else state.wheel.spins -= 1;
    saveState();
    renderCoins();
    renderWheelUI();

    const slots = state.wheel.slots,
        n = slots.length,
        seg = 360 / n;
    const rarity = rollRarityFromOdds(
        Object.fromEntries(slots.map((s, i) => [i, s.chance])),
    );
    const winIdx = parseInt(rarity, 10);
    const svg = document.getElementById("wheel-svg");
    const currentRot =
        parseFloat((svg.style.transform.match(/-?\d+(\.\d+)?/) || [0])[0]) || 0;
    const targetSegCenter = winIdx * seg + seg / 2;
    const fullSpins = 5 + Math.floor(Math.random() * 2);
    const targetRot =
        currentRot -
        (currentRot % 360) +
        fullSpins * 360 +
        (360 - targetSegCenter);
    svg.style.transform = `rotate(${targetRot}deg)`;
    playSound("lootbox");

    setTimeout(() => {
        const slot = slots[winIdx];
        let name, emoji, qty;
        if (slot.type === "prismatic") {
            const prismPool = Object.keys(PLANTS).filter(
                (k) => PLANTS[k].rarity === "prismatic",
            );
            const pk = prismPool[Math.floor(Math.random() * prismPool.length)];
            qty = 1;
            emoji = PLANTS[pk].emoji;
            name = PLANTS[pk].name;
            state.inventory["seed_" + pk] =
                (state.inventory["seed_" + pk] || 0) + qty;
        } else {
            qty = slot.qty;
            emoji = PLANTS[slot.plantKey].emoji;
            name = PLANTS[slot.plantKey].name;
            state.inventory["seed_" + slot.plantKey] =
                (state.inventory["seed_" + slot.plantKey] || 0) + qty;
        }
        state.wheel.lastWin = { emoji, name: `${name} ×${qty}` };
        questProgress("spin", 1);
        saveState();
        renderInventory();
        renderCoins();
        wheelSpinning = false;
        renderWheelUI();
        playSound("harvest");
        showToast(bloomT("msg_wheel_won", { emoji, name, count: qty }));
    }, 4300);
}

// ═══════════════════════════════════════════════════════════
//  v0.5 — PRISMATIC CRATE UI
// ═══════════════════════════════════════════════════════════
let prismaticTaps = 0;
function updatePrismaticCrateCard() {
    const sub = document.getElementById("prismatic-crate-sub");
    const btn = document.getElementById("prismatic-crate-btn");
    if (!sub || !btn) return;
    sub.textContent = bloomT("msg_need_keys", {
        required: PRISMATIC_CRATE_KEY_COST,
        owned: state.keys,
    });
    btn.disabled = state.keys < PRISMATIC_CRATE_KEY_COST;
}
function openPrismaticCratePopup() {
    if (state.keys < PRISMATIC_CRATE_KEY_COST) {
        showToast(
            bloomT("msg_need_keys", {
                required: PRISMATIC_CRATE_KEY_COST,
                owned: state.keys,
            }),
        );
        return;
    }
    prismaticTaps = 0;
    document.getElementById("prismatic-box-stage").style.display = "";
    document.getElementById("prismatic-reward-stage").style.display = "none";
    document.getElementById("prismatic-close-btn").style.display = "none";
    document.getElementById("prismatic-box-emoji").textContent = "💠";
    document.getElementById("prismatic-tap-dots").textContent = "○○○";
    document.getElementById("prismatic-tap-hint").textContent =
        "Tap the crate 3 times!";
    openOverlay("prismatic-open-overlay");
}
function closePrismaticCratePopup() {
    closeOverlay("prismatic-open-overlay");
    updatePrismaticCrateCard();
}
function tapPrismaticCrate() {
    if (prismaticTaps >= 3) return;
    prismaticTaps++;
    playSound("lootbox");
    const emojiEl = document.getElementById("prismatic-box-emoji");
    emojiEl.classList.remove("lb-shaking-strong");
    void emojiEl.offsetWidth;
    emojiEl.classList.add("lb-shaking-strong");
    const dotsMap = ["○○○", "●○○", "●●○", "●●●"];
    document.getElementById("prismatic-tap-dots").textContent =
        dotsMap[prismaticTaps];
    // particle burst on every tap for extra event "feel"
    const stage = document.getElementById("prismatic-box-stage");
    for (let i = 0; i < 6; i++) {
        const p = document.createElement("span");
        p.className = "lb-burst-particle";
        p.textContent = ["💠", "✨", "🌟"][i % 3];
        p.style.left = "50%";
        p.style.top = "50%";
        p.style.setProperty("--bx", Math.random() * 180 - 90 + "px");
        p.style.setProperty("--by", Math.random() * 180 - 90 + "px");
        stage.appendChild(p);
        setTimeout(() => p.remove(), 950);
    }
    if (prismaticTaps < 3) {
        document.getElementById("prismatic-tap-hint").textContent =
            prismaticTaps === 1 ? "2 more taps!" : "Final tap!";
        return;
    }
    document.getElementById("prismatic-tap-hint").textContent = "";
    emojiEl.textContent = "💥";
    setTimeout(() => {
        state.keys -= PRISMATIC_CRATE_KEY_COST;
        const rewards = rollPrismaticCrateRewards();
        rewards.forEach((rw) => {
            state.inventory["seed_" + rw.plantKey] =
                (state.inventory["seed_" + rw.plantKey] || 0) + rw.qty;
        });
        saveState();
        renderInventory();
        renderCoins();
        document.getElementById("prismatic-box-stage").style.display = "none";
        const listEl = document.getElementById("prismatic-reward-list");
        listEl.innerHTML = rewards
            .map((rw) => {
                const p = PLANTS[rw.plantKey];
                const shimmer = p.rarity === "prismatic" ? " shimmer-text" : "";
                return `<div style="display:flex;align-items:center;gap:10px;background:rgba(255,255,255,0.08);border-radius:12px;padding:8px 12px;">
        <span style="font-size:26px;">${p.emoji}</span>
        <span style="flex:1;text-align:left;font-weight:800;font-size:13px;color:#fff;" class="${shimmer}">${p.name}</span>
        <span style="font-weight:800;color:#fde047;">×${rw.qty}</span>
      </div>`;
            })
            .join("");
        document.getElementById("prismatic-reward-stage").style.display = "";
        document.getElementById("prismatic-close-btn").style.display = "";
        playSound("harvest");
        updatePrismaticCrateCard();
        if (shopPanelOpen) renderShop();
    }, 900);
}

