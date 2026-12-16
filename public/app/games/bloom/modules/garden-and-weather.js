function fmtSecs(s) {
    s = Math.ceil(s);
    const locale = bloomLocale();
    const hours = Math.floor(s / 3600);
    const minutes = Math.floor((s % 3600) / 60);
    const seconds = s % 60;

    if (locale === "id") {
        if (s >= 3600) return `${hours}j ${minutes}m`;
        if (s >= 60) return `${minutes}m${seconds ? ` ${seconds} dtk` : ""}`;
        return `${s} dtk`;
    }
    if (locale === "ja") {
        if (s >= 3600) return `${hours}時間${minutes}分`;
        if (s >= 60) return `${minutes}分${seconds ? `${seconds}秒` : ""}`;
        return `${s}秒`;
    }

    if (s >= 3600) return `${hours}h ${minutes}m`;
    if (s >= 60) return `${minutes}m${seconds ? ` ${seconds}s` : ""}`;
    return `${s}s`;
}
function fmtMs(ms) {
    return fmtSecs(Math.max(0, Math.ceil(ms / 1000)));
}
function growthEmoji(plantKey, prog) {
    if (prog < 0.33) return "🌱";
    if (prog < 0.75) return "🌿";
    return PLANTS[plantKey].emoji;
}
function randInt(a, b) {
    return a + Math.floor(Math.random() * (b - a + 1));
}

// ═══════════════════════════════════════════════════════════
//  CRATE ROLLING
// ═══════════════════════════════════════════════════════════
function rollRarityFromOdds(odds) {
    const total = Object.values(odds).reduce((a, b) => a + b, 0);
    let r = Math.random() * total,
        acc = 0;
    for (const k in odds) {
        acc += odds[k];
        if (r < acc) return k;
    }
    return Object.keys(odds)[0];
}

// ═══════════════════════════════════════════════════════════
//  GARDEN — cached DOM, rAF-optimised
// ═══════════════════════════════════════════════════════════
const plotEls = [],
    plotDirty = [],
    plotAnimRefs = [];
function fitGardenToViewport() {
    const main = document.getElementById("main-content");
    const grid = document.getElementById("garden-grid");
    const label = grid?.parentElement?.querySelector(".section-label");
    const tabs = document.getElementById("field-tabs");
    if (!main || !grid || !label || !tabs) return;

    const mainStyle = getComputedStyle(main);
    const gridStyle = getComputedStyle(grid);
    const labelStyle = getComputedStyle(label);
    const tabsStyle = getComputedStyle(tabs);
    const verticalPadding =
        parseFloat(mainStyle.paddingTop) + parseFloat(mainStyle.paddingBottom);
    const fixedContentHeight =
        label.offsetHeight +
        parseFloat(labelStyle.marginBottom) +
        tabs.offsetHeight +
        parseFloat(tabsStyle.marginBottom);
    const stage = curStage();
    const rows = Math.max(1, Math.ceil(curPlots().length / stage.cols));
    const rowGap = parseFloat(gridStyle.rowGap) || 0;
    const columnGap = parseFloat(gridStyle.columnGap) || 0;
    const availableHeight = Math.max(
        0,
        main.clientHeight - verticalPadding - fixedContentHeight,
    );
    const cellSize = Math.max(
        0,
        (availableHeight - rowGap * (rows - 1)) / rows,
    );
    const widthByHeight = cellSize * stage.cols + columnGap * (stage.cols - 1);
    const availableWidth = Math.max(
        0,
        main.clientWidth -
            parseFloat(mainStyle.paddingLeft) -
            parseFloat(mainStyle.paddingRight),
    );

    grid.style.width = `${Math.floor(Math.min(300, availableWidth, widthByHeight))}px`;
}

function buildGardenDOM() {
    const grid = document.getElementById("garden-grid");
    const stage = curStage();
    grid.style.gridTemplateColumns = `repeat(${stage.cols},1fr)`;
    grid.innerHTML = "";
    plotEls.length = 0;
    plotDirty.length = 0;
    plotAnimRefs.length = 0;
    const plots = curPlots();
    for (let i = 0; i < plots.length; i++) {
        const el = document.createElement("div");
        el.className = "plot";
        el.addEventListener("click", () => onPlotClick(i));
        grid.appendChild(el);
        plotEls.push(el);
        plotDirty.push(true);
        plotAnimRefs.push({ bar: null, timer: null });
    }
    fitGardenToViewport();
}
function markDirty(i) {
    if (i < plotDirty.length) plotDirty[i] = true;
}
function markAllDirty() {
    for (let i = 0; i < plotDirty.length; i++) plotDirty[i] = true;
}

function rebuildPlot(i) {
    const el = plotEls[i],
        plot = curPlots()[i],
        now = Date.now();
    el.className = "plot";
    plotAnimRefs[i].bar = null;
    plotAnimRefs[i].timer = null;
    if (!plot) {
        el.classList.add("empty");
        el.innerHTML = '<span class="plot-dirt">🟫</span>';
    } else {
        const plant = PLANTS[plot.plantKey];
        const isPrismatic = plant.rarity === "prismatic";
        const elapsed = (now - plot.plantedAt) / 1000;
        const prog = Math.min(elapsed / plot.growTime, 1);
        if (isPrismatic) el.classList.add("prismatic-plot");
        const mv =
            plot.mutated && plot.mutationType
                ? MUTATION_VISUALS[plot.mutationType]
                : null;
        if (mv) el.classList.add("mut-tint", mv.css);
        const wtInfo = mv ? WEATHER_TYPES[plot.mutationType] : null;
        const mutBadge = mv
            ? `<span class="mutation-badge" title="Mutation «${mv.label}» +${wtInfo.bonus}%">${wtInfo.emoji}</span>`
            : "";
        if (prog >= 1) {
            el.classList.add("ready");
            const nameHtml = isPrismatic
                ? `<span class="plot-name shimmer-text">${plant.name}</span>`
                : `<span class="plot-name">${plant.name}</span>`;
            el.innerHTML = `${mutBadge}<span class="plot-emoji">${plant.emoji}</span>${nameHtml}<span class="plot-ready-badge">✅ Ready!</span>`;
        } else {
            el.classList.add("planted");
            const rem = Math.max(0, plot.growTime - elapsed);
            const nameHtml = isPrismatic
                ? `<span class="plot-name shimmer-text">${plant.name}</span>`
                : `<span class="plot-name">${plant.name}</span>`;
            el.innerHTML = `
        ${mutBadge}
        ${plot.boostCount ? `<span class="plot-boost-icon">💧${plot.boostCount > 1 ? "×" + plot.boostCount : ""}</span>` : ""}
        <span class="plot-timer">${fmtSecs(rem)}</span>
        <span class="plot-emoji">${growthEmoji(plot.plantKey, prog)}</span>
        ${nameHtml}
        <div class="plot-prog-wrap"><div class="plot-prog-bar" style="width:${(prog * 100).toFixed(2)}%"></div></div>
      `;
            plotAnimRefs[i].bar = el.querySelector(".plot-prog-bar");
            plotAnimRefs[i].timer = el.querySelector(".plot-timer");
        }
    }
    if (activeTool && plot) el.classList.add("tool-target");
    plotDirty[i] = false;
}
function tickGarden() {
    const now = Date.now();
    const plots = curPlots();
    for (let i = 0; i < plotEls.length; i++) {
        if (plotDirty[i]) {
            rebuildPlot(i);
            continue;
        }
        const plot = plots[i];
        if (!plot) continue;
        const elapsed = (now - plot.plantedAt) / 1000;
        const prog = Math.min(elapsed / plot.growTime, 1);
        if (prog >= 1) {
            markDirty(i);
            continue;
        }
        const r = plotAnimRefs[i];
        if (r.bar) r.bar.style.width = (prog * 100).toFixed(2) + "%";
        if (r.timer)
            r.timer.textContent = fmtSecs(Math.max(0, plot.growTime - elapsed));
        const ne = growthEmoji(plot.plantKey, prog);
        const eEl = plotEls[i].querySelector(".plot-emoji");
        if (eEl && eEl.textContent !== ne) eEl.textContent = ne;
    }
}

// ═══════════════════════════════════════════════════════════
//  v0.5 — MUTATION TICK (runs every game loop tick)
// ═══════════════════════════════════════════════════════════
let currentWeather = {
    type: "clear",
    active: false,
    timeLeftMs: 0,
    windowId: 0,
};
function tickWeatherAndMutations() {
    currentWeather = getWeatherState();
    renderWeatherUI();
    maybeSpawnPrismGift();
    if (!currentWeather.active || currentWeather.type === "clear") return;
    const wt = WEATHER_TYPES[currentWeather.type];
    const isPrism = currentWeather.type === "prism";
    const chance = isPrism ? 1 : MUTATION_CHANCE; // 🔘 Prism: mutation guaranteed on 100%
    let anyChanged = false;
    state.fields.forEach((field, fIdx) => {
        field.plots.forEach((plot, i) => {
            if (!plot) return;
            // Every plant on every field can mutate — growing OR already ready to harvest.
            if (plot.mutRolledWindow === currentWeather.windowId) return;
            plot.mutRolledWindow = currentWeather.windowId;
            anyChanged = true;
            if (Math.random() < chance) {
                plot.mutated = true;
                plot.mutationType = currentWeather.type;
                playSound("mutation");
                showToast(bloomT("msg_mutation", { bonus: wt.bonus }));
                if (fIdx === state.activeField && plotEls[i]) {
                    plotEls[i].classList.add("mut-flash");
                    setTimeout(
                        () =>
                            plotEls[i] &&
                            plotEls[i].classList.remove("mut-flash"),
                        700,
                    );
                }
                if (fIdx === state.activeField) markDirty(i);
            }
        });
    });
    if (anyChanged) saveState();
}
// ═══════════════════════════════════════════════════════════
//  🔘 PRISM — unique feature this weather: while it active, with sky occasionally
//  fall tappable "gifts Prism" (keys / coins / fragments), which disappear
//  in a few seconds, if them not collect in time.
// ═══════════════════════════════════════════════════════════
let prismGiftEl = null,
    lastPrismGiftCheck = 0;
function maybeSpawnPrismGift() {
    if (!(currentWeather.active && currentWeather.type === "prism")) {
        if (prismGiftEl) {
            prismGiftEl.remove();
            prismGiftEl = null;
        }
        return;
    }
    if (prismGiftEl) return; // one gift for times
    const now = Date.now();
    if (now - lastPrismGiftCheck < 15000) return;
    lastPrismGiftCheck = now;
    if (Math.random() > 0.5) return; // ~50% chance times in 15 seconds
    spawnPrismGift();
}
function spawnPrismGift() {
    const el = document.createElement("div");
    el.className = "prism-gift";
    el.textContent = "💠";
    el.style.left = 12 + Math.random() * 66 + "vw";
    el.style.top = 22 + Math.random() * 42 + "vh";
    el.onclick = () => {
        if (prismGiftEl !== el) return;
        el.remove();
        prismGiftEl = null;
        const roll = Math.random();
        if (roll < 0.3) {
            state.keys += 1;
            showToast(bloomT("msg_gift_key"));
        } else if (roll < 0.8) {
            const c = randInt(50, 150);
            addCoins(c);
            showFloatingCoins(c);
            showToast(bloomT("msg_gift_coins", { amount: c }));
        } else {
            const f = randInt(10, 20);
            state.fragments += f;
            while (state.fragments >= 100) {
                state.fragments -= 100;
                state.xpCrates++;
            }
            showToast(bloomT("msg_gift_fragments", { amount: f }));
        }
        saveState();
        renderCoins();
        playSound("mutation");
    };
    document.body.appendChild(el);
    prismGiftEl = el;
    setTimeout(() => {
        if (prismGiftEl === el) {
            el.remove();
            prismGiftEl = null;
        }
    }, 12000);
}
function renderWeatherUI() {
    const wt = WEATHER_TYPES[currentWeather.type];
    const pillEmoji = document.getElementById("weather-pill-emoji");
    const pillTimer = document.getElementById("weather-pill-timer");
    if (pillEmoji) pillEmoji.textContent = wt.emoji;
    if (pillTimer)
        pillTimer.textContent = currentWeather.active
            ? "Remaining " + fmtMs(currentWeather.timeLeftMs)
            : "In " + fmtMs(currentWeather.timeLeftMs);
    const bgLayer = document.getElementById("weather-bg-layer");
    const prismFrame = document.getElementById("prism-border-frame");
    if (bgLayer) {
        if (currentWeather.active && wt.bg) {
            bgLayer.classList.add("active");
            bgLayer.classList.toggle("rainbow-bg", wt.bg === "rainbow");
            bgLayer.classList.toggle("prism-bg", wt.bg === "prism");
            bgLayer.style.background =
                wt.bg === "rainbow" || wt.bg === "prism" ? "" : wt.bg;
        } else {
            bgLayer.classList.remove("active", "rainbow-bg", "prism-bg");
        }
    }
    if (prismFrame)
        prismFrame.classList.toggle(
            "active",
            currentWeather.active && wt.bg === "prism",
        );
    updateWeatherParticles();
}
let lastParticleSpawn = 0,
    lastParticleType = null;
function updateWeatherParticles() {
    const wrap = document.getElementById("weather-particles");
    if (!wrap) return;
    const wt = WEATHER_TYPES[currentWeather.type];
    if (!currentWeather.active || !wt.particle) {
        if (lastParticleType !== null) {
            wrap.innerHTML = "";
            lastParticleType = null;
        }
        return;
    }
    lastParticleType = currentWeather.type;
    const now = performance.now();
    if (now - lastParticleSpawn < 260) return;
    lastParticleSpawn = now;
    if (wrap.childElementCount > 40)
        wrap.firstChild && wrap.removeChild(wrap.firstChild);
    const p = document.createElement("span");
    p.className = "wparticle";
    p.textContent = wt.particle;
    const left = Math.random() * 100;
    const dur = 3.5 + Math.random() * 2.5;
    const drift = Math.random() * 60 - 30 + "px";
    p.style.left = left + "vw";
    p.style.fontSize = 10 + Math.random() * 10 + "px";
    p.style.setProperty("--drift", drift);
    p.style.setProperty("--rot", Math.random() * 360 + "deg");
    p.style.animation = `fallDown ${dur}s linear forwards`;
    wrap.appendChild(p);
    setTimeout(() => p.remove(), dur * 1000 + 100);
}

// Adds a harvested plant to the inventory, tagging it as mutated (its own stack, boosted sell price)
// when applicable. Returns { key, mutated, weatherType } for toast/UI purposes.
function harvestToInventory(plot) {
    const plantKey = plot.plantKey;
    if (plot.mutated && plot.mutationType) {
        const key = makeMutKey(plot.mutationType, plantKey);
        state.inventory[key] = (state.inventory[key] || 0) + 1;
        return { key, mutated: true, weatherType: plot.mutationType };
    }
    state.inventory[plantKey] = (state.inventory[plantKey] || 0) + 1;
    return { key: plantKey, mutated: false };
}

// ═══════════════════════════════════════════════════════════
//  FIELD SWITCHING
// ═══════════════════════════════════════════════════════════
function switchField(idx) {
    if (idx === 1 && !state.fields[1].unlocked) {
        showToast("🔒 " + bloomT("msg_first_unlock_field"));
        return;
    }
    if (state.activeField === idx) return;
    state.activeField = idx;
    activeTool = null;
    saveState();
    buildGardenDOM();
    markAllDirty();
    renderTools();
    renderInventory();
    updateFieldTabsUI();
}
function updateFieldTabsUI() {
    const t0 = document.getElementById("field-tab-0"),
        t1 = document.getElementById("field-tab-1");
    t0.classList.toggle("active", state.activeField === 0);
    t1.classList.toggle("active", state.activeField === 1);
    t1.classList.toggle("locked", !state.fields[1].unlocked);
    t1.textContent = state.fields[1].unlocked
        ? bloomT("field_two")
        : `🔒 ${bloomT("field_two")}`;
}

// ═══════════════════════════════════════════════════════════
//  RENDER
// ═══════════════════════════════════════════════════════════
function renderCoins() {
    document.getElementById("coins-val").textContent = state.coins;
    document.getElementById("fragments-val").textContent = state.fragments;
    const kv = document.getElementById("keys-val");
    if (kv) kv.textContent = state.keys;
    const scd = document.getElementById("shop-coins-disp");
    if (scd) scd.textContent = "🪙 " + state.coins;
}
function renderTools() {
    const wc = invGet("tool_water"),
        sc = invGet("tool_shovel");
    document.getElementById("water-count").textContent = "×" + wc;
    document.getElementById("shovel-count").textContent = "×" + sc;
    const bw = document.getElementById("btn-water"),
        bs = document.getElementById("btn-shovel");
    bw.disabled = wc <= 0 && activeTool !== "water";
    bs.disabled = sc <= 0 && activeTool !== "shovel";
    bw.classList.toggle("active", activeTool === "water");
    bs.classList.toggle("active", activeTool === "shovel");
}
function renderAutoSellUI() {
    const ind = document.getElementById("autosell-indicator");
    if (ind)
        ind.classList.toggle(
            "visible",
            state.hasAutoSeller && state.autoSeller,
        );
}
function collectAll() {
    const now = Date.now();
    const plots = curPlots();
    let count = 0,
        fragGained = 0,
        mutCount = 0;
    for (let i = 0; i < plots.length; i++) {
        const plot = plots[i];
        if (!plot) continue;
        if ((now - plot.plantedAt) / 1000 < plot.growTime) continue;
        const res = harvestToInventory(plot);
        if (res.mutated) mutCount++;
        fragGained += grantHarvestFragments();
        plots[i] = null;
        markDirty(i);
        count++;
    }
    if (count === 0) {
        showToast(bloomT("msg_no_crops_ready"));
        return;
    }
    questProgress("harvest", count);
    questProgress("fragments", fragGained);
    saveState();
    renderInventory();
    renderCoins();
    playSound("harvest");
    showFloatingCoins(0, "🧺");
    const details = `${fragGained ? ` +🎫${fragGained}` : ""}${mutCount ? ` ✨×${mutCount} mutated` : ""}`;
    showToast(bloomT("msg_harvested", { count, details }));
}

// ═══════════════════════════════════════════════════════════
//  INTERACTIONS: GARDEN
// ═══════════════════════════════════════════════════════════
function onPlotClick(idx) {
    const plots = curPlots();
    const plot = plots[idx];
    if (activeTool === "shovel") {
        if (!plot) {
            showToast(bloomT("msg_empty_bed"));
            return;
        }
        plots[idx] = null;
        invRemove("tool_shovel", 1);
        const leftShovel = invGet("tool_shovel");
        questProgress("tool", 1);
        if (leftShovel <= 0) {
            activeTool = null;
            showToast(bloomT("msg_shovels_empty"));
        } else {
            showToast(bloomT("msg_shovels_left", { count: leftShovel }));
        }
        saveState();
        markDirty(idx);
        markAllDirty();
        renderTools();
        return;
    }
    if (activeTool === "water") {
        if (!plot) {
            showToast(bloomT("msg_no_plant"));
            return;
        }
        const rem = Math.max(
            0,
            plot.growTime - (Date.now() - plot.plantedAt) / 1000,
        );
        if (rem <= 0) {
            showToast(bloomT("msg_already_ready"));
            return;
        }
        plots[idx].plantedAt -= rem * 0.25 * 1000;
        plots[idx].boostCount = (plots[idx].boostCount || 0) + 1;
        invRemove("tool_water", 1);
        const leftWater = invGet("tool_water");
        questProgress("tool", 1);
        if (leftWater <= 0) {
            activeTool = null;
            showToast(bloomT("msg_watering_empty"));
        } else {
            showToast(bloomT("msg_watered", { count: leftWater }));
        }
        saveState();
        markDirty(idx);
        markAllDirty();
        renderTools();
        return;
    }
    if (plot) {
        if ((Date.now() - plot.plantedAt) / 1000 >= plot.growTime) {
            const plant = PLANTS[plot.plantKey];
            const res = harvestToInventory(plot);
            const frag = grantHarvestFragments();
            questProgress("harvest", 1);
            questProgress("fragments", frag);
            plots[idx] = null;
            saveState();
            renderInventory();
            renderCoins();
            markDirty(idx);
            const fl = document.createElement("div");
            fl.className = "harvest-flash";
            plotEls[idx].appendChild(fl);
            setTimeout(() => fl.remove(), 400);
            playSound("harvest");
            if (res.mutated) {
                const mv = MUTATION_VISUALS[res.weatherType],
                    bonus = WEATHER_TYPES[res.weatherType].bonus;
                showToast(
                    bloomT("msg_mutated_harvest", {
                        weather: mv.label,
                        emoji: plant.emoji,
                        plant: plant.name,
                        bonus,
                        details: frag ? ` +🎫${frag}` : "",
                    }),
                );
            } else {
                showToast(
                    bloomT("msg_harvest", {
                        emoji: plant.emoji,
                        plant: plant.name,
                        details: frag ? ` +🎫${frag}` : "",
                    }),
                );
            }
        } else {
            showToast(bloomT("msg_not_ready"));
        }
        return;
    }
    if (selectedSeedKey) {
        const sk = "seed_" + selectedSeedKey;
        if (invGet(sk) <= 0) {
            showToast(bloomT("msg_out_of_seeds"));
            selectedSeedKey = null;
            renderInventory();
            return;
        }
        invRemove(sk, 1);
        plots[idx] = {
            plantKey: selectedSeedKey,
            plantedAt: Date.now(),
            growTime: PLANTS[selectedSeedKey].growTime,
            boostCount: 0,
        };
        questProgress("plant", 1);
        const pName = PLANTS[selectedSeedKey].name;
        const leftOver = invGet(sk);
        if (leftOver <= 0) {
            selectedSeedKey = null;
            showToast(bloomT("msg_planted_empty", { plant: pName }));
        } else {
            showToast(
                bloomT("msg_planted_left", { plant: pName, count: leftOver }),
            );
        }
        saveState();
        markDirty(idx);
        renderInventory();
        playSound("plant");
    } else {
        showToast(bloomT("msg_choose_seed"));
    }
}

// ═══════════════════════════════════════════════════════════
//  TOOL ACTIVATION
// ═══════════════════════════════════════════════════════════
function activateTool(t) {
    if (activeTool === t) {
        activeTool = null;
        renderTools();
        markAllDirty();
        return;
    }
    const ik = t === "water" ? "tool_water" : "tool_shovel";
    if (invGet(ik) <= 0) {
        showToast(bloomT("msg_no_tools"));
        return;
    }
    activeTool = t;
    selectedSeedKey = null;
    renderInventory();
    renderTools();
    markAllDirty();
    showToast(`${t === "water" ? "💧" : "🪏"} ${bloomT("msg_tool_hint")}`);
}

// ═══════════════════════════════════════════════════════════
//  AUTO-SELL TOGGLE
// ═══════════════════════════════════════════════════════════
function toggleAutoSell() {
    if (!state.hasAutoSeller) return;
    state.autoSeller = !state.autoSeller;
    saveState();
    renderAutoSellUI();
    showToast(
        "📼 " +
            bloomT(
                state.autoSeller
                    ? "msg_auto_harvester_enabled"
                    : "msg_auto_harvester_disabled",
            ),
    );
}

// ═══════════════════════════════════════════════════════════
//  SHOP PURCHASES
// ═══════════════════════════════════════════════════════════
