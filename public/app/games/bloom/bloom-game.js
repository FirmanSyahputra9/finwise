// ═══════════════════════════════════════════════════════════
//  PANELS — open / close
// ═══════════════════════════════════════════════════════════
function openShop() {
    shopPanelOpen = true;
    document.getElementById("shop-panel").classList.add("open");
    document.getElementById("shop-arrow-btn").style.display = "none";
    renderShop();
}
function closeShop() {
    shopPanelOpen = false;
    document.getElementById("shop-panel").classList.remove("open");
    document.getElementById("shop-arrow-btn").style.display = "";
}

// Swipe gesture (shop only) — disabled while the Pass panel or any modal/overlay sits on top,
// otherwise a swipe made *inside* those screens was also toggling the shop underneath them.
function isBlockingOverlayOpen() {
    const ids = [
        "sell-overlay",
        "lb-open-overlay",
        "prismatic-open-overlay",
        "prismatic-pass-info-overlay",
        "profile-overlay",
        "fav-picker-overlay",
        "lb-list-overlay",
        "wheel-overlay",
        "quests-overlay",
        "patch-overlay",
        "lbinfo-overlay",
        "weatherinfo-overlay",
    ];
    return ids.some((id) => {
        const el = document.getElementById(id);
        return el && el.classList.contains("open");
    });
}
let swipeX = 0,
    swipeY = 0;
document.addEventListener("click", (event) => {
    if (
        inventoryPanelOpen &&
        event.target instanceof Element &&
        !event.target.closest("#inventory-panel, #inventory-fab")
    ) {
        closeInventory();
    }
});
document.addEventListener(
    "touchstart",
    (e) => {
        swipeX = e.touches[0].clientX;
        swipeY = e.touches[0].clientY;
    },
    { passive: true },
);
document.addEventListener(
    "touchend",
    (e) => {
        if (passPanelOpen || inventoryPanelOpen || isBlockingOverlayOpen())
            return;
        const dx = e.changedTouches[0].clientX - swipeX;
        const dy = Math.abs(e.changedTouches[0].clientY - swipeY);
        if (dy > 55) return;
        if (!shopPanelOpen && dx < -60) openShop();
        if (shopPanelOpen && dx > 60) closeShop();
    },
    { passive: true },
);

// ═══════════════════════════════════════════════════════════
//  GENERIC OVERLAYS
// ═══════════════════════════════════════════════════════════
function openOverlay(id) {
    document.getElementById(id).classList.add("open");
}
function closeOverlay(id) {
    document.getElementById(id).classList.remove("open");
}

// ═══════════════════════════════════════════════════════════
//  UI HELPERS
// ═══════════════════════════════════════════════════════════
let toastTmr;
function showToast(msg) {
    const el = document.getElementById("toast");
    el.textContent = translateBloomText(msg);
    el.classList.add("show");
    clearTimeout(toastTmr);
    toastTmr = setTimeout(() => el.classList.remove("show"), 2400);
}
function showFloatingCoins(amount, emoji) {
    const el = document.createElement("div");
    el.className = "coin-float";
    el.textContent = emoji ? emoji : "+" + amount + " 🪙";
    el.style.left = 25 + Math.random() * 50 + "%";
    el.style.top = "55%";
    document.body.appendChild(el);
    setTimeout(() => el.remove(), 1400);
}
// ═══════════════════════════════════════════════════════════
//  rAF GAME LOOP
// ═══════════════════════════════════════════════════════════
let lastShopTs = 0,
    lastCrateTs = 0,
    lastSeasonTs = 0,
    lastWeatherTs = 0,
    lastQuestsTs = 0,
    lastWheelTs = 0;
function gameLoop(ts) {
    tickGarden();
    tickAutoSeller(ts);
    if (ts - lastWeatherTs > 1000) {
        tickWeatherAndMutations();
        lastWeatherTs = ts;
    }
    if (ts - lastSeasonTs > 5000) {
        checkSeasonReset();
        lastSeasonTs = ts;
        if (
            document
                .getElementById("lb-list-overlay")
                .classList.contains("open")
        )
            renderLeaderboard();
    }
    if (ts - lastQuestsTs > 3000) {
        maybeRefreshQuests();
        updateQuestsFabBadge();
        if (
            document.getElementById("quests-overlay").classList.contains("open")
        )
            renderQuests();
        lastQuestsTs = ts;
    }
    if (ts - lastWheelTs > 2000) {
        if (
            document
                .getElementById("wheel-overlay")
                .classList.contains("open") &&
            !wheelSpinning
        )
            renderWheelUI();
        lastWheelTs = ts;
    }
    if (shopPanelOpen) {
        if (ts - lastShopTs > 1000) {
            updateShopTimer();
            lastShopTs = ts;
        }
        if (ts - lastCrateTs > 2000) {
            renderShopCrates();
            updatePrismaticCrateCard();
            lastCrateTs = ts;
        }
    }
    requestAnimationFrame(gameLoop);
}

// ═══════════════════════════════════════════════════════════
//  INIT
// ═══════════════════════════════════════════════════════════
function init() {
    const root = document.getElementById("bloom-game-component");
    if (
        !root ||
        root.dataset.initialized === "true" ||
        !window.bloomGardenBridge
    )
        return;
    root.dataset.initialized = "true";
    applyBloomAdminSettings();
    loadBloomTranslations(root);
    loadBattleSoundConfig(root);
    loadState();
    if (!window.bloomGardenViewportFitBound) {
        window.bloomGardenViewportFitBound = true;
        window.addEventListener("resize", fitGardenToViewport, {
            passive: true,
        });
        window.visualViewport?.addEventListener("resize", fitGardenToViewport, {
            passive: true,
        });
        window.addEventListener(
            "resize",
            () => {
                fitInventoryControls();
                if (inventoryPanelOpen)
                    requestAnimationFrame(syncInventoryPanelPosition);
            },
            { passive: true },
        );
        window.visualViewport?.addEventListener(
            "resize",
            () => {
                fitInventoryControls();
                if (inventoryPanelOpen)
                    requestAnimationFrame(syncInventoryPanelPosition);
            },
            { passive: true },
        );
    }

    const hasAny = Object.keys(state.inventory).some(
        (k) => (k.startsWith("seed_") || PLANTS[k]) && state.inventory[k] > 0,
    );
    const noProgress =
        state.coins === 0 && !state.fields[0].plots.some((p) => p);
    if (!hasAny && noProgress) {
        state.inventory["seed_carrot"] = 9;
        state.inventory["tool_water"] = 3;
        state.inventory["tool_shovel"] = 1;
    }
    state.inventory["tool_water"] ||= 3;
    state.inventory["tool_shovel"] ||= 1;

    normalizeField(0);
    normalizeField(1);
    maybeRefreshShop();
    maybeRefreshQuests();
    ensureQuestRerollDay();
    maybeRefreshWheelSlots();
    if (!state.wheel.lastRegenAt) state.wheel.lastRegenAt = Date.now();

    if (!state.season.startedAt) state.season.startedAt = Date.now();
    if (state.totalCoinsEarned < state.coins)
        state.totalCoinsEarned = state.coins;

    saveState();

    buildGardenDOM();
    markAllDirty();
    renderInventory();
    renderTools();
    renderCoins();
    renderAutoSellUI();
    fitInventoryControls();
    updateFieldTabsUI();
    updateQuestsFabBadge();
    currentWeather = getWeatherState();
    renderWeatherUI();
    loadAccountProfile();

    document.querySelectorAll(".overlay-backdrop").forEach((el) =>
        el.addEventListener("click", function (e) {
            if (e.target === this) closeOverlay(this.id);
        }),
    );
    document
        .getElementById("sell-overlay")
        .addEventListener("click", function (e) {
            if (e.target === this) closeSellPopup();
        });
    document
        .getElementById("lb-open-overlay")
        .addEventListener("click", function (e) {
            if (e.target === this) closeLootboxPopup();
        });

    if (!localStorage.getItem("bloom_patch_05_1")) {
        setTimeout(() => openOverlay("patch-overlay"), 700);
        localStorage.setItem("bloom_patch_05_1", "1");
    }

    requestAnimationFrame(gameLoop);
    showToast(bloomT("msg_welcome"));
}

window.initializeBloomGarden = init;
document.addEventListener("visibilitychange", () => {
    document.documentElement.classList.toggle(
        "battle-tab-hidden",
        document.hidden,
    );
    if (document.hidden) {
        stopBattleIdleMotion();
        stopBattleSounds();
    }
    if (document.hidden && state.fantasy.battle && !battlePaused) {
        battleResumeAfterPause = true;
        battlePaused = true;
        pauseBattleAnimations();
    } else if (
        !document.hidden &&
        battleResumeAfterPause &&
        document
            .getElementById("spirit-grove-overlay")
            ?.classList.contains("open")
    ) {
        battleResumeAfterPause = false;
        battlePaused = false;
        resumeBattleAnimations();
        runBattleSequence();
    } else if (
        !document.hidden &&
        document
            .getElementById("spirit-grove-overlay")
            ?.classList.contains("open")
    ) {
        scheduleBattleIdleMotion();
    }
});
window.addEventListener("bloom:bridge-ready", init);
document.addEventListener("livewire:navigated", init);
init();
