function generateShopSeeds() {
    const pool = [];
    Object.keys(PLANTS).forEach((k) => {
        const r = PLANTS[k].rarity;
        if (r === "prismatic") return; // never in normal rotation
        const w = { common: 8, rare: 4, epic: 2, legendary: 1 }[r];
        for (let i = 0; i < w; i++) pool.push(k);
    });
    const picked = [],
        used = new Set();
    let att = 0;
    while (picked.length < 6 && att++ < 400) {
        const k = pool[Math.floor(Math.random() * pool.length)];
        if (!used.has(k)) {
            used.add(k);
            picked.push({
                plantKey: k,
                qty: Math.max(
                    1,
                    Math.floor(
                        Math.random() * RARITY_MAX_QTY[PLANTS[k].rarity],
                    ) + 1,
                ),
            });
        }
    }
    return picked;
}
function maybeRefreshShop() {
    const now = Date.now();
    if (
        now - state.shopState.lastRefresh >= SHOP_REFRESH_MS ||
        !state.shopState.seeds.length
    ) {
        state.shopState.seeds = generateShopSeeds();
        state.shopState.toolWater = 10 + Math.floor(Math.random() * 41);
        state.shopState.toolShovel = 10 + Math.floor(Math.random() * 41);
        state.shopState.lastRefresh = now;
        shopJustRefreshed = true;
        saveState();
    }
}

// ═══════════════════════════════════════════════════════════
//  FORMAT HELPERS
// ═══════════════════════════════════════════════════════════
function renderFieldUpgradeCard() {
    const wrap = document.getElementById("shop-upgrade-wrap");
    const f = curField(),
        stage = FIELD_STAGES[f.level],
        next = FIELD_STAGES[f.level + 1];
    let html = `
    <div class="shop-upgrade-card">
      <span class="upgrade-icon">🟫</span>
      <div class="upgrade-info">
        <div class="upgrade-title">Field expansion ${state.activeField === 0 ? "1" : "2"}</div>
        <div class="upgrade-level">Level ${f.level + 1}/${FIELD_STAGES.length} — ${stage.plots} beds (${stage.label})</div>
        ${
            next
                ? `<div class="upgrade-next">→ Level ${f.level + 2}: ${next.plots} beds for 🪙${next.price}</div>`
                : `<div class="upgrade-next">✅ Maximum level!</div>`
        }
      </div>
      ${
          next
              ? `<button class="buy-btn brown-btn" id="btn-buy-upgrade" onclick="buyFieldUpgrade()" ${state.coins < next.price ? "disabled" : ""}>${bloomT("buy")}</button>`
              : ``
      }
    </div>
  `;
    if (
        state.activeField === 0 &&
        f.level === FIELD_STAGES.length - 1 &&
        !state.fields[1].unlocked
    ) {
        html += `
      <div class="field2-card">
        <span class="upgrade-icon">🌊</span>
        <div class="upgrade-info">
          <div class="upgrade-title">${bloomT("open_field")}</div>
          <div class="upgrade-level">${bloomT("static_field_upgrade_info")}</div>
          <div class="upgrade-next">Price: 🪙${SECOND_FIELD_PRICE}</div>
        </div>
        <button class="buy-btn cyan-btn" onclick="buyField2()" ${state.coins < SECOND_FIELD_PRICE ? "disabled" : ""}>${bloomT("buy")}</button>
      </div>
    `;
    }
    wrap.innerHTML = html;
}

function renderShop() {
    maybeRefreshShop();
    document.getElementById("shop-coins-disp").textContent =
        "🪙 " + state.coins;

    updatePrismaticCrateCard();
    updatePrismaticPassShopCard();
    regenWheelSpins();
    const wsub = document.getElementById("wheel-card-sub");
    if (wsub)
        wsub.textContent =
            state.wheel.spins > 0
                ? `${state.wheel.spins} ${bloomT("static_spins_available")}`
                : bloomT("static_wheel_schedule");

    renderFieldUpgradeCard();

    // Tools
    const toolRow = document.getElementById("shop-tools-row");
    toolRow.innerHTML = "";
    TOOL_SHOP.forEach((t) => {
        const stock = state.shopState[t.stockKey],
            ok = state.coins >= t.price && stock > 0;
        const card = document.createElement("div");
        card.className = `shop-tool-card ${t.id === "wateringcan" ? "water-card" : "shovel-card"}`;
        card.innerHTML = `
      <span class="shop-tool-emoji">${t.emoji}</span>
      <span class="shop-tool-name">${bloomT(t.id === "wateringcan" ? "water_can" : "shovel")}</span>
      <span class="shop-tool-price">🪙 ${t.price}</span>
      <span class="shop-tool-stock">${bloomT("static_in_stock")} ${stock}</span>
      <button class="buy-btn" onclick="buyTool('${t.id}')" ${ok ? "" : "disabled"}>${bloomT("buy")}</button>
    `;
        toolRow.appendChild(card);
    });

    const essenceRow = document.getElementById("shop-essence-row");
    if (essenceRow) {
        const canBuyEssence =
            state.fantasy.essence + ESSENCE_PACK_AMOUNT <= 1_000_000;
        essenceRow.innerHTML = `<div class="shop-essence-card"><span class="shop-tool-emoji">✨</span><span class="shop-tool-name">${bloomT("static_essence_pack")}</span><span class="shop-tool-price">🪙 ${ESSENCE_PACK_PRICE}</span><span class="shop-tool-stock">+${ESSENCE_PACK_AMOUNT} ✨</span><button class="buy-btn" onclick="buyEssence()" ${state.coins < ESSENCE_PACK_PRICE || !canBuyEssence ? "disabled" : ""}>${bloomT("buy")}</button></div>`;
    }

    renderShopCrates();

    // Seeds — show ALL slots even if sold out
    const seedGrid = document.getElementById("shop-seeds-grid");
    seedGrid.innerHTML = "";
    const wasRefreshed = shopJustRefreshed;
    shopJustRefreshed = false;

    state.shopState.seeds.forEach((item, idx) => {
        const p = PLANTS[item.plantKey];
        const row = document.createElement("div");
        if (item.qty <= 0) {
            row.className = "shop-seed-row sold-out";
            row.innerHTML = `
        <span class="shop-seed-emoji">${p.emoji}</span>
        <div class="shop-seed-info">
          <span class="shop-seed-name">${p.name}</span>
          <span style="font-size:10px;color:rgba(255,255,255,0.38);">${bloomT("not_available")}</span>
        </div>
        <div style="font-size:12px;color:rgba(255,255,255,0.25);">—</div>
      `;
        } else {
            const ok = state.coins >= p.seedPrice;
            row.className = `shop-seed-row rarity-${p.rarity}`;
            row.innerHTML = `
        <span class="shop-seed-emoji">${p.emoji}</span>
        <div class="shop-seed-info">
          <span class="shop-seed-name">${p.name}</span>
          <span class="rarity-badge">${rarityLabel(p.rarity)}</span>
          <span class="shop-seed-meta">⏱ ${fmtSecs(p.growTime)} · sell 🪙${p.sellPrice}</span>
        </div>
        <div class="shop-seed-buy">
          <span class="shop-seed-price">🪙 ${p.seedPrice}</span>
          <span class="shop-seed-qty">×${item.qty}</span>
          <button class="buy-btn" onclick="buySeed(${idx})" ${ok ? "" : "disabled"}>${bloomT("buy")}</button>
        </div>
      `;
        }
        if (wasRefreshed) {
            row.classList.add("flip-anim");
            row.style.animationDelay = idx * 0.08 + "s";
        }
        seedGrid.appendChild(row);
    });

    updateShopTimer();
}

function renderShopCrates() {
    const row = document.getElementById("shop-crates-row");
    if (!row) return;
    row.innerHTML = "";
    const now = Date.now();

    // Free crate
    const freeLeft = Math.max(
        0,
        CRATE_TYPES.free.cooldownMs -
            (now - (state.shopState.freeCrateLastOpened || 0)),
    );
    const freeOk = freeLeft <= 0;
    row.innerHTML += `
    <div class="crate-card crate-free ${freeOk ? "" : "disabled"}" ${freeOk ? `onclick="openCratePopup('free')"` : ""}>
      <span class="crate-emoji">📦</span>
      <span class="crate-name">${bloomT("static_free")}</span>
      <span class="crate-sub">${freeOk ? "Open!" : "⏳ " + fmtMs(freeLeft)}</span>
    </div>
  `;
    // Paid crate
    const paidOk = state.coins >= CRATE_TYPES.paid.costAmount;
    row.innerHTML += `
    <div class="crate-card crate-paid ${paidOk ? "" : "disabled"}" ${paidOk ? `onclick="openCratePopup('paid')"` : ""}>
      <span class="crate-emoji">🎁</span>
      <span class="crate-name">${bloomT("static_paid")}</span>
      <span class="crate-sub">🪙 ${CRATE_TYPES.paid.costAmount}</span>
    </div>
  `;
    // XP crate
    const xpOk = state.xpCrates >= 1;
    row.innerHTML += `
    <div class="crate-card crate-xp ${xpOk ? "" : "disabled"}" ${xpOk ? `onclick="openCratePopup('xp')"` : ""}>
      <span class="crate-emoji">🪅</span>
      <span class="crate-name">${bloomT("static_xp_crate")}</span>
      <span class="crate-sub">${bloomT("static_you_have")} ${state.xpCrates}</span>
    </div>
  `;

    const xpWrap = document.getElementById("xp-progress-display");
    if (xpWrap) {
        xpWrap.innerHTML = `
      <div class="xp-progress-wrap">
        <span style="font-size:18px;">🎫</span>
        <div class="xp-progress-bar-bg"><div class="xp-progress-bar" style="width:${state.fragments}%"></div></div>
        <span class="xp-progress-text">${state.fragments}/100 to 🪅</span>
      </div>
    `;
    }
}

function updateShopTimer() {
    const left = Math.max(
        0,
        SHOP_REFRESH_MS - (Date.now() - state.shopState.lastRefresh),
    );
    document.getElementById("shop-refresh-info").textContent =
        "🔄 " + bloomT("static_seeds_refresh_in") + " " + fmtMs(left);
}

// ═══════════════════════════════════════════════════════════
//  CRATE OPEN POPUP
// ═══════════════════════════════════════════════════════════
// Rolls a crate's contents and applies them to state (inventory + possible bonus key).
// Does NOT touch cost/cooldown — caller is responsible for that.
function rollCrateReward(typeKey) {
    const ct = CRATE_TYPES[typeKey];
    const rarity = rollRarityFromOdds(ct.odds);
    const keys = Object.keys(PLANTS).filter((k) => PLANTS[k].rarity === rarity);
    const plantKey = keys[Math.floor(Math.random() * keys.length)];
    const range = QTY_RANGE[rarity] || [1, 1];
    const qty = randInt(range[0], range[1]);
    const sk = "seed_" + plantKey;
    state.inventory[sk] = (state.inventory[sk] || 0) + qty;
    questProgress("crate", 1);
    let bonusKey = false;
    if (
        (typeKey === "paid" || typeKey === "xp") &&
        Math.random() < BONUS_KEY_DROP_CHANCE
    ) {
        state.keys += 1;
        bonusKey = true;
    }
    return { rarity, plantKey, qty, bonusKey };
}
// Displays the big reward-reveal card (image-1 style) for a rolled crate result.
function showCrateRewardReveal(heading, result) {
    const plant = PLANTS[result.plantKey];
    document.getElementById("lb-popup-heading").textContent = heading;
    document.getElementById("lb-box-stage").style.display = "none";
    document.getElementById("lb-open-popup").className =
        "reward-" + result.rarity;
    const rs = document.getElementById("lb-reward-stage");
    rs.style.display = "block";
    const re = document.getElementById("lb-reward-emoji");
    re.textContent = plant.emoji;
    re.style.animation = "none";
    void re.offsetWidth;
    re.style.animation = "rewardPop 0.55s cubic-bezier(0.34,1.56,0.64,1) both";
    const nameEl = document.getElementById("lb-reward-name");
    nameEl.textContent = plant.name;
    nameEl.className = result.rarity === "prismatic" ? "shimmer-text" : "";
    const rEl = document.getElementById("lb-reward-rarity");
    rEl.textContent = rarityLabel(result.rarity);
    rEl.style.color =
        result.rarity === "prismatic" ? "#fff" : RARITY_COLORS[result.rarity];
    document.getElementById("lb-reward-qty").textContent =
        bloomT("msg_reward_seeds", { count: result.qty }) +
        (result.bonusKey ? bloomT("msg_key_bonus") : "");
    document.getElementById("lb-close-btn").style.display = "block";
    document.getElementById("lb-open-overlay").classList.add("open");
    saveState();
    renderInventory();
    renderCoins();
    if (shopPanelOpen) renderShop();
    playSound("harvest");
    if (result.bonusKey) showToast("🔑 " + bloomT("msg_bonus_key"));
}
// Used when a crate is granted "for free" (Pass reward, quest bonus) — rolls and reveals immediately,
// skipping the tap-3-times step, exactly like the moment you'd see after tapping a bought crate.
function grantAndRevealCrate(typeKey, heading) {
    const ct = CRATE_TYPES[typeKey];
    const result = rollCrateReward(typeKey);
    crateTypeKeyOpen = typeKey;
    lbPopupTaps = 3;
    showCrateRewardReveal(heading || `${ct.emoji} ${ct.name}`, result);
}
function openCratePopup(typeKey) {
    const ct = CRATE_TYPES[typeKey],
        now = Date.now();
    if (typeKey === "free") {
        const left = Math.max(
            0,
            ct.cooldownMs - (now - (state.shopState.freeCrateLastOpened || 0)),
        );
        if (left > 0) {
            showToast("⏳ " + bloomT("msg_cooldown") + " " + fmtMs(left));
            return;
        }
    } else if (typeKey === "paid") {
        if (state.coins < ct.costAmount) {
            showToast(bloomT("msg_insufficient_coins"));
            return;
        }
    } else if (typeKey === "xp") {
        if (state.xpCrates < 1) {
            showToast(bloomT("msg_no_xp_crates"));
            return;
        }
    }
    crateTypeKeyOpen = typeKey;
    lbPopupTaps = 0;
    document.getElementById("lb-popup-heading").textContent =
        `${ct.emoji} ${ct.name}`;
    document.getElementById("lb-box-stage").style.display = "";
    const popup = document.getElementById("lb-open-popup");
    popup.className = "";
    document.getElementById("lb-reward-stage").style.display = "none";
    document.getElementById("lb-close-btn").style.display = "none";
    document.getElementById("lb-box-emoji").textContent = ct.emoji;
    document.getElementById("lb-box-emoji").style.animation = "";
    document.getElementById("lb-tap-dots").textContent = "○○○";
    document.getElementById("lb-tap-hint").textContent =
        "Tap the crate 3 times!";
    document.getElementById("lb-open-overlay").classList.add("open");
}
function tapLootbox() {
    if (lbPopupTaps >= 3) return;
    lbPopupTaps++;
    playSound("lootbox");
    const emojiEl = document.getElementById("lb-box-emoji");
    emojiEl.style.animation = "none";
    void emojiEl.offsetWidth;
    emojiEl.style.animation = "lbTapShake 0.28s ease";
    const dotsMap = ["○○○", "●○○", "●●○", "●●●"];
    document.getElementById("lb-tap-dots").textContent = dotsMap[lbPopupTaps];
    if (lbPopupTaps === 1) {
        emojiEl.textContent = "📦";
        document.getElementById("lb-tap-hint").textContent =
            bloomT("msg_two_more_taps");
    } else if (lbPopupTaps === 2) {
        emojiEl.textContent = "📦";
        document.getElementById("lb-tap-hint").textContent =
            bloomT("msg_final_tap");
    } else {
        emojiEl.textContent = "💥";
        document.getElementById("lb-tap-hint").textContent = "";
        setTimeout(() => {
            const ct = CRATE_TYPES[crateTypeKeyOpen];
            // pay cost now
            if (crateTypeKeyOpen === "free")
                state.shopState.freeCrateLastOpened = Date.now();
            else if (crateTypeKeyOpen === "paid") state.coins -= ct.costAmount;
            else if (crateTypeKeyOpen === "xp") state.xpCrates -= 1;
            const result = rollCrateReward(crateTypeKeyOpen);
            showCrateRewardReveal(`${ct.emoji} ${ct.name}`, result);
        }, 500);
    }
}
function closeLootboxPopup() {
    document.getElementById("lb-open-overlay").classList.remove("open");
    document.getElementById("lb-open-popup").className = "";
    crateTypeKeyOpen = null;
}

// ═══════════════════════════════════════════════════════════
//  AUTO-SELLER TICK
// ═══════════════════════════════════════════════════════════
let lastAutoTs = 0;
function tickAutoSeller(ts) {
    if (!state.hasAutoSeller || !state.autoSeller) return;
    if (ts - lastAutoTs < 800) return;
    lastAutoTs = ts;
    let earned = 0,
        changed = false;
    Object.keys(state.inventory).forEach((k) => {
        if (
            !k.startsWith("seed_") &&
            !k.startsWith("tool_") &&
            (PLANTS[k] || isMutKey(k)) &&
            state.inventory[k] > 0
        ) {
            earned += state.inventory[k] * effectiveSellPrice(k);
            delete state.inventory[k];
            changed = true;
        }
    });
    if (changed) {
        addCoins(earned);
        saveState();
        renderCoins();
        renderInventory();
        if (earned > 0) {
            showFloatingCoins(earned);
            playSound("sell");
        }
    }
}

// ═══════════════════════════════════════════════════════════
//  INTERACTIONS: INVENTORY
// ═══════════════════════════════════════════════════════════
function buyFieldUpgrade() {
    const f = curField();
    const next = FIELD_STAGES[f.level + 1];
    if (!next) {
        showToast(bloomT("msg_max_field_level"));
        return;
    }
    if (state.coins < next.price) {
        showToast(bloomT("msg_insufficient_coins"));
        return;
    }
    state.coins -= next.price;
    f.level++;
    normalizeField(state.activeField);
    saveState();
    renderCoins();
    buildGardenDOM();
    markAllDirty();
    renderShop();
    playSound("buy");
    showToast(bloomT("msg_field_expanded", { size: next.label }));
}
function buyField2() {
    if (state.fields[1].unlocked) {
        showToast(bloomT("msg_already_unlocked"));
        return;
    }
    if (state.fields[0].level < FIELD_STAGES.length - 1) {
        showToast(bloomT("msg_upgrade_first_field"));
        return;
    }
    if (state.coins < SECOND_FIELD_PRICE) {
        showToast(bloomT("msg_insufficient_coins"));
        return;
    }
    state.coins -= SECOND_FIELD_PRICE;
    state.fields[1].unlocked = true;
    normalizeField(1);
    saveState();
    renderCoins();
    renderShop();
    updateFieldTabsUI();
    playSound("buy");
    showToast("🌊 " + bloomT("msg_second_field_unlocked"));
}
function buyAutoSell() {
    if (state.hasAutoSeller) return;
    if (state.coins < AUTO_SELLER_PRICE) {
        showToast(bloomT("msg_insufficient_coins"));
        return;
    }
    state.coins -= AUTO_SELLER_PRICE;
    state.hasAutoSeller = true;
    saveState();
    renderCoins();
    renderAutoSellUI();
    playSound("buy");
    showToast("📼 " + bloomT("msg_auto_harvester_purchased"));
}
function buyTool(id) {
    const t = TOOL_SHOP.find((x) => x.id === id);
    if (!t) return;
    if (state.coins < t.price) {
        showToast(bloomT("msg_insufficient_coins"));
        return;
    }
    if (state.shopState[t.stockKey] <= 0) {
        showToast(bloomT("msg_out_of_stock"));
        return;
    }
    state.coins -= t.price;
    state.shopState[t.stockKey]--;
    state.inventory[t.invKey] = (state.inventory[t.invKey] || 0) + 1;
    saveState();
    renderCoins();
    renderTools();
    renderShop();
    playSound("buy");
    showToast(
        bloomT("msg_purchased", {
            item: bloomT(t.id === "wateringcan" ? "water_can" : "shovel"),
        }),
    );
}
function buyEssence() {
    if (state.coins < ESSENCE_PACK_PRICE) {
        showToast(bloomT("msg_insufficient_coins"));
        return;
    }
    if (state.fantasy.essence + ESSENCE_PACK_AMOUNT > 1_000_000) {
        showToast(bloomT("msg_essence_limit"));
        return;
    }

    state.coins -= ESSENCE_PACK_PRICE;
    state.fantasy.essence += ESSENCE_PACK_AMOUNT;
    saveState();
    renderCoins();
    renderShop();
    if (
        document
            .getElementById("spirit-grove-overlay")
            ?.classList.contains("open")
    ) {
        renderSpiritGrove();
    }
    playSound("buy");
    showToast(bloomT("msg_purchased", { item: bloomT("msg_essence") }));
}
function buySeed(idx) {
    const item = state.shopState.seeds[idx];
    if (!item || item.qty <= 0) return;
    const p = PLANTS[item.plantKey];
    if (state.coins < p.seedPrice) {
        showToast(bloomT("msg_insufficient_coins"));
        return;
    }
    state.coins -= p.seedPrice;
    state.shopState.seeds[idx].qty--;
    const sk = "seed_" + item.plantKey;
    state.inventory[sk] = (state.inventory[sk] || 0) + 1;
    saveState();
    renderCoins();
    renderInventory();
    renderShop();
    playSound("buy");
    showToast(bloomT("msg_seed_purchased", { emoji: p.emoji, plant: p.name }));
}

