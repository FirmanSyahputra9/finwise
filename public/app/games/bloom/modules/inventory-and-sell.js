function invAdd(key, n) {
    state.inventory[key] = (state.inventory[key] || 0) + n;
    saveState();
    renderInventory();
}
function invRemove(key, n) {
    state.inventory[key] = Math.max(0, (state.inventory[key] || 0) - n);
    if (!state.inventory[key]) delete state.inventory[key];
    saveState();
    renderInventory();
}
function invGet(key) {
    return state.inventory[key] || 0;
}
function isSeedKey(k) {
    return k.startsWith("seed_");
}
function isMutKey(k) {
    return k.startsWith("mut_");
}
function mutMeta(k) {
    const rest = k.slice(4);
    const us = rest.indexOf("_");
    return { weatherType: rest.slice(0, us), plantKey: rest.slice(us + 1) };
}
function makeMutKey(weatherType, plantKey) {
    return `mut_${weatherType}_${plantKey}`;
}
function fruitKey(k) {
    if (isSeedKey(k)) return k.slice(5);
    if (isMutKey(k)) return mutMeta(k).plantKey;
    return k;
}
function effectiveSellPrice(key) {
    const plant = PLANTS[fruitKey(key)];
    if (!plant) return 0;
    if (isMutKey(key)) {
        const wt = WEATHER_TYPES[mutMeta(key).weatherType];
        return Math.round(plant.sellPrice * (1 + (wt ? wt.bonus : 0) / 100));
    }
    return plant.sellPrice;
}

// Earning coins — also tracks season and global stats for leaderboards.
// Spending (state.coins -= ...) not affects on leaderboard, so purchases not hurt rank.
function addCoins(amount) {
    if (amount <= 0) {
        state.coins += amount;
        return;
    }
    state.coins += amount;
    state.totalCoinsEarned += amount;
    state.season.coinsEarned += amount;
}

function favoriteItem(key) {
    const cnt = invGet(key);
    if (cnt <= 0) return;
    state.favorites[key] = (state.favorites[key] || 0) + cnt;
    delete state.inventory[key];
    saveState();
    renderInventory();
    renderFavorites();
    showToast("⭐ " + bloomT("msg_favorites_added"));
}
function unfavoriteItem(key) {
    const cnt = state.favorites[key] || 0;
    if (cnt <= 0) return;
    state.inventory[key] = (state.inventory[key] || 0) + cnt;
    delete state.favorites[key];
    saveState();
    renderInventory();
    renderFavorites();
    showToast("📦 " + bloomT("msg_inventory_returned"));
}
function openFavPicker() {
    const grid = document.getElementById("fav-picker-grid");
    const keys = Object.keys(state.inventory).filter(
        (k) =>
            !k.startsWith("tool_") &&
            state.inventory[k] > 0 &&
            PLANTS[fruitKey(k)],
    );
    if (!keys.length) {
        grid.innerHTML = `<div class="fav-picker-empty">${bloomT("msg_no_favorites")}</div>`;
    } else {
        grid.innerHTML = "";
        keys.forEach((key) => {
            const pk = fruitKey(key);
            const plant = PLANTS[pk];
            if (!plant) return;
            const seed = isSeedKey(key);
            const mutated = isMutKey(key);
            const isPrismatic = plant.rarity === "prismatic";
            const mv = mutated
                ? MUTATION_VISUALS[mutMeta(key).weatherType]
                : null;
            const el = document.createElement("div");
            el.className =
                "inv-slot" +
                (isPrismatic ? " prismatic-item" : "") +
                (mutated && mv ? ` mut-tint ${mv.css}` : "");
            const nameHtml = isPrismatic
                ? `<span class="inv-name shimmer-text">${plant.name}${seed ? " 🌱" : ""}</span>`
                : `<span class="inv-name">${plant.name}${seed ? " 🌱" : ""}</span>`;
            const badge =
                mutated && mv
                    ? `<span class="mutation-badge">${WEATHER_TYPES[mutMeta(key).weatherType].emoji}</span>`
                    : "";
            el.innerHTML = `${badge}<span class="inv-emoji">${plant.emoji}</span><span class="inv-count">×${state.inventory[key]}</span>${nameHtml}`;
            el.addEventListener("click", () => {
                favoriteItem(key);
                closeOverlay("fav-picker-overlay");
            });
            grid.appendChild(el);
        });
    }
    openOverlay("fav-picker-overlay");
}

// ═══════════════════════════════════════════════════════════
//  FRAGMENTS / XP
// ═══════════════════════════════════════════════════════════
function grantHarvestFragments() {
    if (Math.random() >= 0.3) return 0;
    const amt = 5 + Math.floor(Math.random() * 6);
    state.fragments += amt;
    while (state.fragments >= 100) {
        state.fragments -= 100;
        state.xpCrates++;
    }
    return amt;
}

// ═══════════════════════════════════════════════════════════
//  SHOP GENERATION
// ═══════════════════════════════════════════════════════════
function renderInventory() {
    const grid = document.getElementById("inventory-grid");
    const seeds = [],
        fruits = [];
    Object.keys(state.inventory).forEach((key) => {
        if (key.startsWith("tool_") || !state.inventory[key]) return;
        const pk = fruitKey(key);
        const plant = PLANTS[pk];
        if (!plant) return;
        const obj = {
            key,
            pk,
            plant,
            count: state.inventory[key],
            mutated: isMutKey(key),
        };
        if (isSeedKey(key)) seeds.push(obj);
        else fruits.push(obj);
    });
    const items = [...seeds, ...fruits];
    const slots = Math.max(10, items.length + 2);
    grid.innerHTML = "";
    for (let i = 0; i < slots; i++) {
        const el = document.createElement("div");
        el.className = "inv-slot";
        if (i < items.length) {
            const { key, pk, plant, count, mutated } = items[i];
            const seed = isSeedKey(key);
            const isPrismatic = plant.rarity === "prismatic";
            if (isPrismatic) el.classList.add("prismatic-item");
            let badge = "";
            if (mutated) {
                const mv = MUTATION_VISUALS[mutMeta(key).weatherType];
                if (mv) {
                    el.classList.add("mut-tint", mv.css);
                    badge = `<span class="mutation-badge">${WEATHER_TYPES[mutMeta(key).weatherType].emoji}</span>`;
                }
            }
            const nameHtml = isPrismatic
                ? `<span class="inv-name shimmer-text">${plant.name}${seed ? " 🌱" : ""}</span>`
                : `<span class="inv-name">${plant.name}${seed ? " 🌱" : ""}</span>`;
            el.innerHTML = `${badge}<span class="inv-emoji">${plant.emoji}</span><span class="inv-count">×${count}</span>${nameHtml}`;
            if (seed && selectedSeedKey === pk)
                el.classList.add("seed-selected");
            el.addEventListener("click", () =>
                seed ? onSeedClick(pk) : onFruitClick(key),
            );
        } else {
            el.classList.add("empty");
        }
        grid.appendChild(el);
    }
    updateInventoryFabIcon();
    if (!inventoryPanelOpen) fitInventoryControls();
}
function updateInventoryFabIcon() {
    const button = document.getElementById("inventory-fab");
    const icon = document.getElementById("inventory-fab-icon");
    if (!button || !icon) return;

    const selectedPlant =
        selectedSeedKey && invGet("seed_" + selectedSeedKey) > 0
            ? PLANTS[selectedSeedKey]
            : null;
    icon.textContent = selectedPlant?.emoji || "🎒";
    button.setAttribute("aria-label", bloomT("inventory"));
    button.classList.toggle("has-selected-seed", Boolean(selectedPlant));
}
function renderFavorites() {
    const grid = document.getElementById("favorites-grid");
    if (!grid) return;
    const items = Object.keys(state.favorites).filter(
        (k) => state.favorites[k] > 0,
    );
    grid.innerHTML = "";
    items.forEach((key) => {
        const pk = fruitKey(key);
        const plant = PLANTS[pk];
        if (!plant) return;
        const seed = isSeedKey(key);
        const mutated = isMutKey(key);
        const count = state.favorites[key];
        const isPrismatic = plant.rarity === "prismatic";
        const el = document.createElement("div");
        let mutClass = "",
            badge = "";
        if (mutated) {
            const mv = MUTATION_VISUALS[mutMeta(key).weatherType];
            if (mv) {
                mutClass = ` mut-tint ${mv.css}`;
                badge = `<span class="mutation-badge">${WEATHER_TYPES[mutMeta(key).weatherType].emoji}</span>`;
            }
        }
        el.className =
            "inv-slot" + (isPrismatic ? " prismatic-item" : "") + mutClass;
        const nameHtml = isPrismatic
            ? `<span class="inv-name shimmer-text">${plant.name}${seed ? " 🌱" : ""}</span>`
            : `<span class="inv-name">${plant.name}${seed ? " 🌱" : ""}</span>`;
        el.innerHTML = `
      ${badge}
      <span class="fav-remove-badge" title="Return in inventory">✕</span>
      <span class="inv-emoji">${plant.emoji}</span><span class="inv-count">×${count}</span>${nameHtml}
    `;
        el.querySelector(".fav-remove-badge").addEventListener("click", (e) => {
            e.stopPropagation();
            unfavoriteItem(key);
        });
        grid.appendChild(el);
    });
    const addEl = document.createElement("div");
    addEl.className = "fav-add-slot";
    addEl.textContent = "+";
    addEl.title = "Add plant";
    addEl.addEventListener("click", openFavPicker);
    grid.appendChild(addEl);
    if (!items.length) {
        const note = document.createElement("div");
        note.className = "fav-empty-note";
        note.textContent = bloomT("msg_no_favorites");
        grid.appendChild(note);
    }
}

let inventoryPanelOpen = false;
function syncInventoryPanelPosition() {
    const root = document.getElementById("bloom-game-component");
    const panel = document.getElementById("inventory-panel");
    const fab = document.getElementById("inventory-fab");
    const closeButton = panel?.querySelector(".inventory-panel-header button");
    if (!root || !panel || !fab || !closeButton) return;

    const rootRect = root.getBoundingClientRect();
    const fabRect = fab.getBoundingClientRect();
    const panelTop = panel.getBoundingClientRect().top;
    const closeCenterOffset =
        closeButton.getBoundingClientRect().top +
        closeButton.offsetHeight / 2 -
        panelTop;
    const top =
        fabRect.top - rootRect.top + fabRect.height / 2 - closeCenterOffset;
    root.style.setProperty("--bloom-inventory-top", `${top}px`);
}
function fitInventoryControls() {
    const root = document.getElementById("bloom-game-component");
    const dock = document.getElementById("tools-dock");
    const panel = document.getElementById("inventory-panel");
    const fab = document.getElementById("inventory-fab");
    const topbar = document.getElementById("topbar");
    const closeButton = panel?.querySelector(".inventory-panel-header button");
    if (!root || !dock || !panel || !fab || !topbar || !closeButton) return;

    const rootRect = root.getBoundingClientRect();
    const dockTop = dock.getBoundingClientRect().top - rootRect.top;
    const safeTop = topbar.getBoundingClientRect().bottom - rootRect.top + 8;
    const maxPanelBottom = dockTop - 8;
    const panelHeight = panel.getBoundingClientRect().height;
    const closeCenterOffset =
        closeButton.getBoundingClientRect().top -
        panel.getBoundingClientRect().top +
        closeButton.offsetHeight / 2;
    const currentFabCenter =
        fab.getBoundingClientRect().top - rootRect.top + fab.offsetHeight / 2;
    const neededFabCenter = maxPanelBottom - panelHeight + closeCenterOffset;
    const maxRise = Math.max(0, currentFabCenter - safeTop - closeCenterOffset);
    const rise = Math.min(
        maxRise,
        Math.max(0, currentFabCenter - neededFabCenter),
    );
    root.style.setProperty("--bloom-floating-rise", `${rise}px`);
    syncInventoryPanelPosition();
}
function toggleInventory() {
    if (inventoryPanelOpen) closeInventory();
    else {
        inventoryPanelOpen = true;
        renderInventory();
        document.getElementById("inventory-panel").classList.add("open");
        document
            .getElementById("inventory-panel")
            .setAttribute("aria-hidden", "false");
        document
            .getElementById("inventory-fab")
            .setAttribute("aria-expanded", "true");
        requestAnimationFrame(syncInventoryPanelPosition);
    }
}
function closeInventory() {
    inventoryPanelOpen = false;
    document.getElementById("inventory-panel").classList.remove("open");
    document
        .getElementById("inventory-panel")
        .setAttribute("aria-hidden", "true");
    document
        .getElementById("inventory-fab")
        .setAttribute("aria-expanded", "false");
}
function onSeedClick(pk) {
    if (activeTool) {
        activeTool = null;
        renderTools();
        markAllDirty();
    }
    selectedSeedKey = selectedSeedKey === pk ? null : pk;
    if (selectedSeedKey)
        showToast(bloomT("msg_seed_selected", { plant: PLANTS[pk].name }));
    renderInventory();
    closeInventory();
}
function onFruitClick(key) {
    const pk = fruitKey(key),
        plant = PLANTS[pk];
    if (!plant || invGet(key) <= 0) return;
    sellTarget = { key };
    const count = invGet(key);
    const price = effectiveSellPrice(key);
    const mutated = isMutKey(key);
    closeInventory();
    const mv = mutated ? MUTATION_VISUALS[mutMeta(key).weatherType] : null;
    document.getElementById("sell-popup-emoji").textContent = plant.emoji;
    document.getElementById("sell-popup-title").textContent =
        bloomT("msg_sell_plant", { plant: plant.name }) +
        (mutated && mv ? ` ✨ (${mv.label})` : "");
    document.getElementById("sell-popup-price").textContent = bloomT(
        "msg_sell_price",
        { price },
    );
    const eatButton = document.getElementById("eat-harvest-btn");
    const canEat = !isSeedKey(key) && !state.fantasy.buff;
    eatButton.style.display = canEat ? "" : "none";
    if (canEat) eatButton.textContent = bloomT("msg_eat_crop");
    document.getElementById("sell-yes-btn").textContent = `Yes! ×1`;
    document.getElementById("sell-all-btn").textContent =
        `Sell all ×${count} for 🪙${price * count}`;
    document.getElementById("sell-overlay").classList.add("open");
    document.getElementById("sell-yes-btn").textContent =
        bloomT("msg_sell_one");
    document.getElementById("sell-all-btn").textContent = bloomT(
        "msg_sell_many_offer",
        { count, price: price * count },
    );
}
function eatHarvest() {
    if (!sellTarget || state.fantasy.buff) return;
    const { key } = sellTarget;
    const plantKey = fruitKey(key);
    const plant = PLANTS[plantKey];
    if (!plant || isSeedKey(key) || invGet(key) <= 0) return;
    const buffByRarity = {
        common: [4, 10],
        rare: [8, 20],
        epic: [12, 30],
        legendary: [18, 40],
        prismatic: [25, 50],
    };
    const [attack, heal] = buffByRarity[plant.rarity] || buffByRarity.common;
    invRemove(key, 1);
    state.fantasy.buff = { plant: plantKey, attack, heal };
    saveState();
    renderInventory();
    closeSellPopup();
    showToast(bloomT("msg_crop_buff", { plant: plant.name, attack, heal }));
}
function confirmSell() {
    if (!sellTarget) return;
    const { key } = sellTarget,
        plant = PLANTS[fruitKey(key)];
    if (invGet(key) <= 0) {
        closeSellPopup();
        return;
    }
    const price = effectiveSellPrice(key);
    invRemove(key, 1);
    addCoins(price);
    questProgress("sellcoins", price);
    saveState();
    renderCoins();
    closeSellPopup();
    showFloatingCoins(price);
    playSound("sell");
    showToast(bloomT("msg_sold", { amount: price }));
}
function confirmSellAll() {
    if (!sellTarget) return;
    const { key } = sellTarget,
        plant = PLANTS[fruitKey(key)];
    const count = invGet(key);
    if (count <= 0) {
        closeSellPopup();
        return;
    }
    const total = count * effectiveSellPrice(key);
    delete state.inventory[key];
    addCoins(total);
    questProgress("sellcoins", total);
    saveState();
    renderCoins();
    renderInventory();
    closeSellPopup();
    playSound("sell");
    showFloatingCoins(total);
    showToast(bloomT("msg_sold_many", { count, amount: total }));
}
function closeSellPopup() {
    document.getElementById("sell-overlay").classList.remove("open");
    sellTarget = null;
}

// ═══════════════════════════════════════════════════════════
//  COLLECT ALL
// ═══════════════════════════════════════════════════════════
