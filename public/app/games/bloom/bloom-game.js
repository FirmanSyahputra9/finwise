// ⚠️ Server (real, with all players) leaderboard — next step,
// when you are ready. While leaderboard works locally: season + global
// are calculated from your own coins and compared with demo-rivals.

// ═══════════════════════════════════════════════════════════
//  CONSTANTS & PLANT DATA
// ═══════════════════════════════════════════════════════════
let SHOP_REFRESH_MS = 600_000; // 10 minutes

let bloomTranslations = {};
let bloomTextSources = {};
function bloomT(key, values = {}) {
    return Object.entries(values).reduce(
        (text, [name, value]) => text.replaceAll(`:${name}`, String(value)),
        bloomTranslations[key] || key,
    );
}
function bloomLocale() {
    return (
        document.getElementById("bloom-game-component")?.dataset.locale || "en"
    );
}
function translateBloomText(value) {
    const source = String(value);
    if (!source.trim()) return source;
    let translated = source;
    for (const [key, english] of Object.entries(bloomTextSources).sort(
        (a, b) => b[1].length - a[1].length,
    )) {
        if (english.length < 4) continue;
        const escaped = english.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        const phrase = new RegExp(escaped, "gu");
        translated = translated.replace(phrase, bloomT(key));
    }
    return translated;
}
function localizeBloomNode(node) {
    if (node.nodeType === Node.TEXT_NODE) {
        if (
            node.parentElement?.closest(
                ".lb-player-name, #profile-account-name",
            )
        )
            return;
        const translated = translateBloomText(node.nodeValue || "");
        if (translated !== node.nodeValue) node.nodeValue = translated;
        return;
    }
    if (
        node.nodeType !== Node.ELEMENT_NODE ||
        ["SCRIPT", "STYLE"].includes(node.tagName) ||
        node.closest(".lb-player-name, #profile-account-name")
    )
        return;
    for (const attribute of ["title", "placeholder", "aria-label"]) {
        if (node.hasAttribute(attribute)) {
            const value = node.getAttribute(attribute);
            const translated = translateBloomText(value);
            if (translated !== value) node.setAttribute(attribute, translated);
        }
    }
    for (const child of node.childNodes) localizeBloomNode(child);
}
function loadBloomTranslations(root) {
    try {
        const translations = JSON.parse(root.dataset.bloomTranslations || "{}");
        bloomTranslations = translations.keys || {};
        bloomTextSources = translations.text || {};
    } catch {
        bloomTranslations = {};
        bloomTextSources = {};
    }
    const labels = {
        "sell-no-btn": "no",
        "lb-tap-hint": "tap_crate",
        "lb-close-btn": "take",
        "lb-list-title": "leaderboard",
        "lb-last-updated": "loading",
        "lb-tab-season": "season",
        "lb-tab-global": "global",
        "profile-tab-btn-main": "profile",
        "profile-tab-btn-fav": "favorites",
        "sell-yes-btn": "yes",
        "inventory-panel-title": "inventory",
    };
    for (const [id, key] of Object.entries(labels)) {
        const element = document.getElementById(id);
        if (element) element.textContent = bloomT(key);
    }
    const groups = [
        ["#main-content > div:nth-child(2) .section-label", "tools"],
        ["#shop-arrow-btn .side-btn-label", "shop"],
        ["#shop-panel .panel-title", "shop"],
        ["#btn-water .tool-label", "water_can"],
        ["#btn-shovel .tool-label", "shovel"],
    ];
    for (const [selector, key] of groups) {
        const element = document.querySelector(selector);
        if (element) element.textContent = bloomT(key);
    }
    localizeBloomNode(root);
    const observer = new MutationObserver((records) =>
        records.forEach((record) => {
            if (record.type === "characterData")
                localizeBloomNode(record.target);
            else if (record.type === "attributes")
                localizeBloomNode(record.target);
            else record.addedNodes.forEach(localizeBloomNode);
        }),
    );
    observer.observe(root, {
        childList: true,
        characterData: true,
        attributes: true,
        subtree: true,
        attributeFilter: ["title", "placeholder", "aria-label"],
    });
}

let FIELD_STAGES = [
    { plots: 9, cols: 3, rows: 3, label: "3×3", price: 0 },
    { plots: 12, cols: 3, rows: 4, label: "3×4", price: 250 },
    { plots: 16, cols: 4, rows: 4, label: "4×4", price: 750 },
    { plots: 20, cols: 5, rows: 4, label: "5×4", price: 2000 },
];
let SECOND_FIELD_PRICE = 5000;

let PLANTS = {
    carrot: {
        name: "Carrot",
        emoji: "🥕",
        growTime: 5,
        sellPrice: 12,
        seedPrice: 5,
        rarity: "common",
    },
    wheat: {
        name: "Wheat",
        emoji: "🌾",
        growTime: 6,
        sellPrice: 14,
        seedPrice: 6,
        rarity: "common",
    },
    tomato: {
        name: "Tomato",
        emoji: "🍅",
        growTime: 8,
        sellPrice: 18,
        seedPrice: 7,
        rarity: "common",
    },
    potato: {
        name: "Potato",
        emoji: "🥔",
        growTime: 10,
        sellPrice: 22,
        seedPrice: 9,
        rarity: "common",
    },
    bean: {
        name: "Beans",
        emoji: "🫘",
        growTime: 12,
        sellPrice: 26,
        seedPrice: 10,
        rarity: "common",
    },
    corn: {
        name: "Corn",
        emoji: "🌽",
        growTime: 15,
        sellPrice: 32,
        seedPrice: 13,
        rarity: "common",
    },
    onion: {
        name: "Onion",
        emoji: "🧅",
        growTime: 7,
        sellPrice: 16,
        seedPrice: 6,
        rarity: "common",
    },
    melon: {
        name: "Melon",
        emoji: "🍈",
        growTime: 13,
        sellPrice: 30,
        seedPrice: 12,
        rarity: "common",
    },
    strawberry: {
        name: "Strawberry",
        emoji: "🍓",
        growTime: 15,
        sellPrice: 58,
        seedPrice: 23,
        rarity: "rare",
    },
    cherry: {
        name: "Cherry",
        emoji: "🍒",
        growTime: 18,
        sellPrice: 68,
        seedPrice: 27,
        rarity: "rare",
    },
    blueberry: {
        name: "Blueberry",
        emoji: "🫐",
        growTime: 20,
        sellPrice: 75,
        seedPrice: 30,
        rarity: "rare",
    },
    pepper: {
        name: "Pepper",
        emoji: "🌶️",
        growTime: 24,
        sellPrice: 85,
        seedPrice: 34,
        rarity: "rare",
    },
    eggplant: {
        name: "Eggplant",
        emoji: "🍆",
        growTime: 28,
        sellPrice: 98,
        seedPrice: 39,
        rarity: "rare",
    },
    lemon: {
        name: "Lemon",
        emoji: "🍋",
        growTime: 16,
        sellPrice: 60,
        seedPrice: 24,
        rarity: "rare",
    },
    pear: {
        name: "Pear",
        emoji: "🍐",
        growTime: 19,
        sellPrice: 70,
        seedPrice: 28,
        rarity: "rare",
    },
    kiwi: {
        name: "Kiwi",
        emoji: "🥝",
        growTime: 30,
        sellPrice: 155,
        seedPrice: 62,
        rarity: "epic",
    },
    cactus: {
        name: "Cactus",
        emoji: "🌵",
        growTime: 35,
        sellPrice: 175,
        seedPrice: 70,
        rarity: "epic",
    },
    pineapple: {
        name: "Pineapple",
        emoji: "🍍",
        growTime: 40,
        sellPrice: 195,
        seedPrice: 78,
        rarity: "epic",
    },
    peach: {
        name: "Peach",
        emoji: "🍑",
        growTime: 50,
        sellPrice: 230,
        seedPrice: 92,
        rarity: "epic",
    },
    watermelon: {
        name: "Watermelon",
        emoji: "🍉",
        growTime: 60,
        sellPrice: 270,
        seedPrice: 108,
        rarity: "epic",
    },
    coconut: {
        name: "Coconut",
        emoji: "🥥",
        growTime: 32,
        sellPrice: 165,
        seedPrice: 66,
        rarity: "epic",
    },
    dragonfruit: {
        name: "Dragon Fruit",
        emoji: "🐉",
        growTime: 60,
        sellPrice: 400,
        seedPrice: 160,
        rarity: "legendary",
    },
    starfruit: {
        name: "Starfruit",
        emoji: "🌟",
        growTime: 75,
        sellPrice: 490,
        seedPrice: 196,
        rarity: "legendary",
    },
    goldapple: {
        name: "Golden Apple",
        emoji: "🍎",
        growTime: 90,
        sellPrice: 590,
        seedPrice: 236,
        rarity: "legendary",
    },
    lotus: {
        name: "Lotus",
        emoji: "🌺",
        growTime: 100,
        sellPrice: 680,
        seedPrice: 272,
        rarity: "legendary",
    },
    grape: {
        name: "Grapes",
        emoji: "🍇",
        growTime: 20,
        sellPrice: 62,
        seedPrice: 25,
        rarity: "rare",
    },
    avocado: {
        name: "Avocado",
        emoji: "🥑",
        growTime: 35,
        sellPrice: 188,
        seedPrice: 75,
        rarity: "epic",
    },
    mango: {
        name: "Mango",
        emoji: "🥭",
        growTime: 18,
        sellPrice: 64,
        seedPrice: 26,
        rarity: "rare",
    },
    nut: {
        name: "Nut",
        emoji: "🌰",
        growTime: 10,
        sellPrice: 6,
        seedPrice: 3,
        rarity: "common",
    },
    orange: {
        name: "Orange",
        emoji: "🍊",
        growTime: 40,
        sellPrice: 208,
        seedPrice: 83,
        rarity: "epic",
    },
    // ── Prismatic (only from paid and XP-crates, 1%) ──
    moonflower: {
        name: "Moonflower",
        emoji: "🌙",
        growTime: 1800,
        sellPrice: 1500,
        seedPrice: 0,
        rarity: "prismatic",
    },
    crystallotus: {
        name: "Crystal Lotus",
        emoji: "🪷",
        growTime: 1800,
        sellPrice: 1650,
        seedPrice: 0,
        rarity: "prismatic",
    },
    prismsakura: {
        name: "Prismatic Sakura",
        emoji: "🌸",
        growTime: 1800,
        sellPrice: 1800,
        seedPrice: 0,
        rarity: "prismatic",
    },
};
function rarityLabel(rarity) {
    return bloomT(rarity === "common" ? "ordinary" : rarity);
}
const RARITY_COLORS = {
    common: "#9ca3af",
    rare: "#60a5fa",
    epic: "#c084fc",
    legendary: "#fbbf24",
    prismatic: "#f472b6",
};
const RARITY_MAX_QTY = { common: 50, rare: 20, epic: 8, legendary: 2 };
const QTY_RANGE = {
    common: [5, 15],
    rare: [3, 10],
    epic: [2, 6],
    legendary: [1, 3],
    prismatic: [1, 1],
};
let TOOL_SHOP = [
    {
        id: "wateringcan",
        invKey: "tool_water",
        name: "Watering can",
        emoji: "💧",
        price: 15,
        stockKey: "toolWater",
    },
    {
        id: "shovel",
        invKey: "tool_shovel",
        name: "Shovel",
        emoji: "🪏",
        price: 20,
        stockKey: "toolShovel",
    },
];
const ESSENCE_PACK_AMOUNT = 5;
const ESSENCE_PACK_PRICE = 5000;
let CRATE_TYPES = {
    free: {
        name: "Free",
        emoji: "📦",
        cooldownMs: 1_200_000,
        costType: "free",
        costAmount: 0,
        odds: { common: 61, rare: 25, epic: 10, legendary: 4 },
    },
    paid: {
        name: "Paid",
        emoji: "🎁",
        cooldownMs: 0,
        costType: "coins",
        costAmount: 500,
        odds: { common: 40, rare: 30, epic: 20, legendary: 9, prismatic: 1 },
    },
    xp: {
        name: "XP-crate",
        emoji: "🪅",
        cooldownMs: 0,
        costType: "xp",
        costAmount: 1,
        odds: { common: 40, rare: 30, epic: 20, legendary: 9, prismatic: 1 },
    },
};
let BONUS_KEY_DROP_CHANCE = 0.05; // paid/xp crates have a 5% bonus chance to also drop a 🔑 key

// ═══════════════════════════════════════════════════════════
//  v0.5 — WEATHER & MUTATIONS
// ═══════════════════════════════════════════════════════════
let WEATHER_TYPES = {
    clear: { name: "Clear", emoji: "☀️", bonus: 0, bg: null },
    rain: {
        name: "Rain",
        emoji: "🌧️",
        bonus: 10,
        bg: "linear-gradient(170deg,#64748b 0%,#475569 45%,#334155 100%)",
        particle: "💧",
    },
    leaves: {
        name: "Falling leaves",
        emoji: "🍁",
        bonus: 20,
        bg: "linear-gradient(170deg,#c2703d 0%,#92400e 45%,#5c2e0a 100%)",
        particle: "🍂",
    },
    snow: {
        name: "Snow",
        emoji: "❄️",
        bonus: 30,
        bg: "linear-gradient(170deg,#e0f2fe 0%,#93c5fd 45%,#60a5fa 100%)",
        particle: "❄️",
    },
    rainbow: { name: "Rainbow", emoji: "🌈", bonus: 70, bg: "rainbow" },
    luck: {
        name: "Good luck",
        emoji: "🍀",
        bonus: 110,
        bg: "linear-gradient(170deg,#fde68a 0%,#f59e0b 45%,#b45309 100%)",
    },
    prism: { name: "Prism", emoji: "🔘", bonus: 110, bg: "prism" },
};
// Visuals used to tint a mutated plant/inv-slot per weather type it mutated under.
const MUTATION_VISUALS = {
    rain: { css: "mut-rain", label: "Rain" },
    leaves: { css: "mut-leaves", label: "Falling leaves" },
    snow: { css: "mut-snow", label: "Snow" },
    rainbow: { css: "mut-rainbow", label: "Rainbow" },
    luck: { css: "mut-luck", label: "Good luck" },
    prism: { css: "mut-prism", label: "Prism" },
};
const WEATHER_NORMAL_POOL = ["clear", "rain", "leaves", "snow"];
let WEATHER_DURATION_MS = 10 * 60 * 1000;
let MUTATION_CHANCE = 0.3;

function seededRandom(seed) {
    const x = Math.sin(seed) * 10000;
    return x - Math.floor(x);
}
// Deterministic weather pick for a given hour-epoch, so it stays stable across re-renders.
function pickWeatherForHour(hourEpoch) {
    const rPrism = seededRandom(hourEpoch * 133.771 + 2);
    if (rPrism < 0.05) return "prism";
    const rLuck = seededRandom(hourEpoch * 91.731 + 3);
    if (rLuck < 0.1) return "luck";
    const rRainbow = seededRandom(hourEpoch * 41.113 + 7);
    if (rRainbow < 0.25) return "rainbow";
    const rNormal = seededRandom(hourEpoch * 17.919 + 11);
    return WEATHER_NORMAL_POOL[
        Math.floor(rNormal * WEATHER_NORMAL_POOL.length)
    ];
}
function getWeatherState() {
    const now = new Date();
    const hourEpoch = Math.floor(now.getTime() / 3600000);
    const minutes = now.getMinutes(),
        seconds = now.getSeconds();
    const secondsIntoHour = minutes * 60 + seconds;
    const active = minutes < 10;
    if (active) {
        return {
            type: pickWeatherForHour(hourEpoch),
            active: true,
            timeLeftMs: WEATHER_DURATION_MS - secondsIntoHour * 1000,
            windowId: hourEpoch,
        };
    }
    return {
        type: "clear",
        active: false,
        timeLeftMs: 3600000 - secondsIntoHour * 1000,
        windowId: hourEpoch,
    };
}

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
//  v0.5 — GARDEN PASS / PRISMATIC PASS
// ═══════════════════════════════════════════════════════════
let PASS_MAX_LEVEL = 35;
let PASS_XP_PER_LEVEL = 100;
let PRISMATIC_PASS_PRICE = 10000;

function seedR(plantKey, qty) {
    return {
        type: "seed",
        plantKey,
        qty,
        emoji: PLANTS[plantKey].emoji,
        label: PLANTS[plantKey].name,
    };
}
function coinsR(amount) {
    return { type: "coins", amount, emoji: "🪙", label: "Coins" };
}
function fragR(amount) {
    return { type: "fragments", amount, emoji: "🎫", label: "Fragments" };
}
function toolR(kind, amount) {
    return {
        type: "tool",
        kind,
        amount,
        emoji: kind === "water" ? "💧" : "🪏",
        label: kind === "water" ? "Watering can" : "Shovel",
    };
}
function crateR(kind) {
    const map = {
        free: ["📦", "static_pass_free_crate"],
        paid: ["🎁", "static_pass_paid_crate"],
        xp: ["🪅", "static_pass_xp_crate"],
    };
    return {
        type: "crate",
        kind,
        amount: 1,
        emoji: map[kind][0],
        labelKey: map[kind][1],
    };
}
function keyR(amount) {
    return { type: "keys", amount, emoji: "🔑", label: "Prismatic Key" };
}
function epicRandomR(qty) {
    return { type: "epic_random", qty, emoji: "🎲", label: "Random Epic" };
}

let COMMON_POOL = Object.keys(PLANTS).filter(
    (k) => PLANTS[k].rarity === "common",
);
let RARE_POOL = Object.keys(PLANTS).filter((k) => PLANTS[k].rarity === "rare");
let EPIC_POOL = Object.keys(PLANTS).filter((k) => PLANTS[k].rarity === "epic");

// Garden Pass (free) — deliberately low-variety: only 100/500 coins, mostly free crates
// with a handful of paid crates, tools and basic seeds sprinkled in.
function buildFreeRewards() {
    const r = [
        coinsR(100),
        crateR("free"),
        toolR("water", 2),
        coinsR(500),
        crateR("free"),
        seedR("carrot", 6),
        coinsR(100),
        crateR("free"),
        toolR("shovel", 2),
        coinsR(500),
        crateR("paid"),
        crateR("free"),
        seedR("wheat", 6),
        coinsR(100),
        crateR("free"),
        toolR("water", 2),
        coinsR(500),
        crateR("paid"),
        crateR("free"),
        seedR("tomato", 6),
        coinsR(100),
        crateR("free"),
        toolR("shovel", 2),
        coinsR(500),
        crateR("paid"),
        crateR("free"),
        seedR("onion", 6),
        coinsR(100),
        crateR("free"),
        toolR("water", 3),
        coinsR(500),
        crateR("paid"),
        crateR("free"),
        crateR("paid"),
    ];
    r.push({
        type: "final_free",
        emoji: "🐉",
        label: "Dragon Fruit + 300 🎫",
        amount: 300,
        plantKey: "dragonfruit",
        qty: 1,
    });
    return r; // 34 + final = 35
}
// Prismatic Pass (paid) — noticeably better: bigger coin drops (500/1000), mostly paid + XP crates,
// plus keys, epic plants and dragonfruit seeds you simply can't get on the free track.
function buildPaidRewards() {
    const r = [
        coinsR(500),
        crateR("paid"),
        crateR("paid"),
        coinsR(1000),
        crateR("xp"),
        epicRandomR(2),
        coinsR(500),
        crateR("paid"),
        keyR(1),
        coinsR(1000),
        crateR("paid"),
        crateR("xp"),
        seedR("dragonfruit", 1),
        coinsR(500),
        crateR("paid"),
        coinsR(1000),
        crateR("xp"),
        epicRandomR(2),
        coinsR(500),
        crateR("paid"),
        keyR(1),
        coinsR(1000),
        crateR("paid"),
        crateR("xp"),
        seedR("dragonfruit", 1),
        crateR("paid"),
        crateR("paid"),
        coinsR(1000),
        crateR("xp"),
        epicRandomR(2),
        coinsR(500),
        crateR("paid"),
        keyR(1),
        seedR("dragonfruit", 1),
    ];
    r.push({
        type: "final_paid",
        emoji: "🌙",
        label: "Prismatic Moon + 🪙1000",
        amount: 1000,
        plantKey: "moonflower",
        qty: 1,
    });
    return r; // 34 + final = 35
}
let PASS_FREE_REWARDS = buildFreeRewards();
let PASS_PAID_REWARDS = buildPaidRewards();

function buildConfiguredPassReward(reward, fallback) {
    if (!reward || typeof reward !== "object") return fallback;
    const amount = Number.isFinite(Number(reward.amount))
        ? Math.max(0, Math.floor(Number(reward.amount)))
        : 0;
    const qty = Number.isFinite(Number(reward.qty))
        ? Math.max(1, Math.floor(Number(reward.qty)))
        : 1;
    if (reward.type === "coins") return coinsR(amount);
    if (reward.type === "crate" && CRATE_TYPES[reward.kind])
        return crateR(reward.kind);
    if (reward.type === "tool" && ["water", "shovel"].includes(reward.kind))
        return toolR(reward.kind, amount);
    if (reward.type === "seed" && PLANTS[reward.plantKey])
        return seedR(reward.plantKey, qty);
    if (reward.type === "keys") return keyR(amount);
    if (reward.type === "epic_random") return epicRandomR(qty);
    if (reward.type === "final_free" && PLANTS[reward.plantKey])
        return {
            type: "final_free",
            emoji: PLANTS[reward.plantKey].emoji,
            label: `${PLANTS[reward.plantKey].name} + ${amount} 🎫`,
            amount,
            plantKey: reward.plantKey,
            qty,
        };
    if (reward.type === "final_paid" && PLANTS[reward.plantKey])
        return {
            type: "final_paid",
            emoji: PLANTS[reward.plantKey].emoji,
            label: `${PLANTS[reward.plantKey].name} + 🪙${amount}`,
            amount,
            plantKey: reward.plantKey,
            qty,
        };
    return fallback;
}
function applyConfiguredPassRewards(current, changes) {
    if (Array.isArray(changes))
        return changes
            .map((reward, i) => buildConfiguredPassReward(reward, current[i]))
            .filter(Boolean);
    if (!changes || typeof changes !== "object") return current;
    const updated = [...current];
    for (const [levelText, reward] of Object.entries(changes)) {
        const level = Number(levelText);
        if (!Number.isInteger(level) || level < 1 || level > updated.length)
            continue;
        updated[level - 1] = buildConfiguredPassReward(
            reward,
            updated[level - 1],
        );
    }
    return updated;
}
function applyBloomAdminSettings() {
    const root = document.getElementById("bloom-game-component");
    let settings = {};
    try {
        settings = JSON.parse(root?.dataset.gameSettings || "{}");
    } catch {
        settings = {};
    }
    if (!settings || typeof settings !== "object" || Array.isArray(settings))
        return;
    if (settings.plants && typeof settings.plants === "object") {
        const numericFields = ["growTime", "sellPrice", "seedPrice"];
        for (const [key, values] of Object.entries(settings.plants))
            if (PLANTS[key] && values && typeof values === "object") {
                for (const field of numericFields)
                    if (Number.isFinite(Number(values[field])))
                        PLANTS[key][field] = Math.max(0, Number(values[field]));
                if (typeof values.name === "string")
                    PLANTS[key].name = values.name;
                if (typeof values.emoji === "string")
                    PLANTS[key].emoji = values.emoji;
                if (
                    [
                        "common",
                        "rare",
                        "epic",
                        "legendary",
                        "prismatic",
                    ].includes(values.rarity)
                )
                    PLANTS[key].rarity = values.rarity;
            }
    }
    if (
        Array.isArray(settings.fieldStages) &&
        settings.fieldStages.length > 0 &&
        settings.fieldStages.length <= 12 &&
        settings.fieldStages.every(
            (stage) =>
                stage &&
                Number(stage.plots) > 0 &&
                Number(stage.cols) > 0 &&
                Number(stage.rows) > 0 &&
                Number.isFinite(Number(stage.price)),
        )
    ) {
        FIELD_STAGES = settings.fieldStages.map((stage) => ({
            plots: Math.floor(Number(stage.plots)),
            cols: Math.floor(Number(stage.cols)),
            rows: Math.floor(Number(stage.rows)),
            label: `${Number(stage.cols)}×${Number(stage.rows)}`,
            price: Math.max(0, Number(stage.price)),
        }));
    }
    if (Number.isFinite(Number(settings.secondFieldPrice)))
        SECOND_FIELD_PRICE = Math.max(0, Number(settings.secondFieldPrice));
    if (Array.isArray(settings.toolShop))
        for (const item of settings.toolShop) {
            const tool = TOOL_SHOP.find((entry) => entry.id === item?.id);
            if (tool && Number.isFinite(Number(item.price)))
                tool.price = Math.max(0, Number(item.price));
        }
    if (settings.crates && typeof settings.crates === "object")
        for (const [key, values] of Object.entries(settings.crates)) {
            if (CRATE_TYPES[key] && values && typeof values === "object") {
                if (Number.isFinite(Number(values.costAmount)))
                    CRATE_TYPES[key].costAmount = Math.max(
                        0,
                        Number(values.costAmount),
                    );
                if (Number.isFinite(Number(values.cooldownMs)))
                    CRATE_TYPES[key].cooldownMs = Math.max(
                        0,
                        Number(values.cooldownMs),
                    );
                if (values.odds && typeof values.odds === "object")
                    for (const [rarity, chance] of Object.entries(
                        values.odds,
                    )) {
                        if (
                            rarity in CRATE_TYPES[key].odds &&
                            Number.isFinite(Number(chance))
                        )
                            CRATE_TYPES[key].odds[rarity] = Math.min(
                                100,
                                Math.max(0, Number(chance)),
                            );
                    }
            }
        }
    if (Number.isFinite(Number(settings.bonusKeyDropChance)))
        BONUS_KEY_DROP_CHANCE = Math.min(
            1,
            Math.max(0, Number(settings.bonusKeyDropChance)),
        );
    if (Number.isFinite(Number(settings.weatherDurationMs)))
        WEATHER_DURATION_MS = Math.max(
            60_000,
            Number(settings.weatherDurationMs),
        );
    if (Number.isFinite(Number(settings.mutationChance)))
        MUTATION_CHANCE = Math.min(
            1,
            Math.max(0, Number(settings.mutationChance)),
        );
    if (settings.weatherBonuses && typeof settings.weatherBonuses === "object")
        for (const [key, bonus] of Object.entries(settings.weatherBonuses)) {
            if (WEATHER_TYPES[key] && Number.isFinite(Number(bonus)))
                WEATHER_TYPES[key].bonus = Number(bonus);
        }
    if (settings.questTargets && typeof settings.questTargets === "object")
        for (const [id, range] of Object.entries(settings.questTargets)) {
            const quest = QUEST_TEMPLATES.find((item) => item.id === id);
            if (
                quest &&
                Array.isArray(range) &&
                range.length === 2 &&
                range.every((value) => Number.isFinite(Number(value))) &&
                Number(range[0]) > 0 &&
                Number(range[1]) >= Number(range[0])
            ) {
                const [min, max] = range.map(Number);
                quest.target = () => randInt(min, max);
            }
        }
    if (Number.isFinite(Number(settings.questRefreshMs)))
        QUEST_REFRESH_MS = Math.max(60_000, Number(settings.questRefreshMs));
    if (Number.isFinite(Number(settings.questRerollMaxPerDay)))
        QUEST_REROLL_MAX_PER_DAY = Math.max(
            0,
            Math.floor(Number(settings.questRerollMaxPerDay)),
        );
    if (
        settings.questAllDoneBonus &&
        typeof settings.questAllDoneBonus === "object"
    )
        for (const key of ["keys", "coins", "paidCrates"]) {
            if (Number.isFinite(Number(settings.questAllDoneBonus[key])))
                QUEST_ALL_DONE_BONUS[key] = Math.max(
                    0,
                    Number(settings.questAllDoneBonus[key]),
                );
        }
    if (settings.pass && typeof settings.pass === "object") {
        if (Number.isFinite(Number(settings.pass.xpPerLevel)))
            PASS_XP_PER_LEVEL = Math.max(1, Number(settings.pass.xpPerLevel));
        if (Number.isFinite(Number(settings.pass.unlockPrice)))
            PRISMATIC_PASS_PRICE = Math.max(
                0,
                Number(settings.pass.unlockPrice),
            );
        PASS_FREE_REWARDS = applyConfiguredPassRewards(
            PASS_FREE_REWARDS,
            settings.pass.freeRewards,
        );
        PASS_PAID_REWARDS = applyConfiguredPassRewards(
            PASS_PAID_REWARDS,
            settings.pass.paidRewards,
        );
        const maxConfiguredLevel = Math.min(
            PASS_FREE_REWARDS.length,
            PASS_PAID_REWARDS.length,
        );
        if (Number.isFinite(Number(settings.pass.maxLevel)))
            PASS_MAX_LEVEL = Math.max(
                1,
                Math.min(
                    maxConfiguredLevel,
                    Math.floor(Number(settings.pass.maxLevel)),
                ),
            );
    }
    if (Number.isFinite(Number(settings.seasonLengthMs)))
        SEASON_LENGTH_MS = Math.max(60_000, Number(settings.seasonLengthMs));
    if (Number.isFinite(Number(settings.seasonParticipationReward)))
        SEASON_PARTICIPATION_REWARD = Math.max(
            0,
            Number(settings.seasonParticipationReward),
        );
    if (Array.isArray(settings.seasonRewards))
        SEASON_REWARDS = settings.seasonRewards.slice(0, 10).map((reward) => ({
            coins: Math.max(0, Number(reward.coins) || 0),
            crates: Math.max(0, Number(reward.crates) || 0),
        }));
    if (Number.isFinite(Number(settings.shopRefreshMs)))
        SHOP_REFRESH_MS = Math.max(60_000, Number(settings.shopRefreshMs));
    if (Number.isFinite(Number(settings.prismaticCrateKeyCost)))
        PRISMATIC_CRATE_KEY_COST = Math.max(
            0,
            Number(settings.prismaticCrateKeyCost),
        );
    if (Number.isFinite(Number(settings.autoSellerPrice)))
        AUTO_SELLER_PRICE = Math.max(0, Number(settings.autoSellerPrice));
    if (settings.wheel && typeof settings.wheel === "object") {
        if (Number.isFinite(Number(settings.wheel.maxSpins)))
            WHEEL_MAX_SPINS = Math.max(1, Number(settings.wheel.maxSpins));
        if (Number.isFinite(Number(settings.wheel.regenMs)))
            WHEEL_REGEN_MS = Math.max(60_000, Number(settings.wheel.regenMs));
        if (Number.isFinite(Number(settings.wheel.slotRefreshMs)))
            WHEEL_SLOT_REFRESH_MS = Math.max(
                60_000,
                Number(settings.wheel.slotRefreshMs),
            );
        if (Number.isFinite(Number(settings.wheel.paidSpinCost)))
            WHEEL_PAID_SPIN_COST = Math.max(
                0,
                Number(settings.wheel.paidSpinCost),
            );
        if (Array.isArray(settings.wheel.slots))
            WHEEL_SLOT_TEMPLATES = settings.wheel.slots
                .slice(0, 12)
                .filter(
                    (slot) =>
                        slot &&
                        ["common", "rare", "epic", "legendary"].includes(
                            slot.rarity,
                        ) &&
                        Array.isArray(slot.qtyRange) &&
                        slot.qtyRange.length === 2,
                )
                .map((slot) => ({
                    rarity: slot.rarity,
                    chance: Math.max(0, Number(slot.chance) || 0),
                    qtyRange: slot.qtyRange.map((value) =>
                        Math.max(1, Number(value) || 1),
                    ),
                }));
    }
    COMMON_POOL = Object.keys(PLANTS).filter(
        (key) => PLANTS[key].rarity === "common",
    );
    RARE_POOL = Object.keys(PLANTS).filter(
        (key) => PLANTS[key].rarity === "rare",
    );
    EPIC_POOL = Object.keys(PLANTS).filter(
        (key) => PLANTS[key].rarity === "epic",
    );
}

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
//  v0.5 — WHEEL OF FORTUNE
// ═══════════════════════════════════════════════════════════
let WHEEL_MAX_SPINS = 3;
let WHEEL_REGEN_MS = 40 * 60 * 1000; // 3 spins per 2h
let WHEEL_SLOT_REFRESH_MS = 24 * 3600 * 1000;
let WHEEL_PAID_SPIN_COST = 500;
// 7 normal slots (sum 92%) + 1 guaranteed prismatic slot (8%)
let WHEEL_SLOT_TEMPLATES = [
    { rarity: "common", chance: 26, qtyRange: [5, 15] },
    { rarity: "common", chance: 22, qtyRange: [5, 15] },
    { rarity: "rare", chance: 18, qtyRange: [3, 10] },
    { rarity: "rare", chance: 12, qtyRange: [3, 10] },
    { rarity: "epic", chance: 8, qtyRange: [2, 6] },
    { rarity: "epic", chance: 4, qtyRange: [2, 6] },
    { rarity: "legendary", chance: 2, qtyRange: [1, 2] },
];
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

// ═══════════════════════════════════════════════════════════
//  v0.5 — PRISMATIC CRATE (event)
// ═══════════════════════════════════════════════════════════
let PRISMATIC_CRATE_KEY_COST = 5;
let AUTO_SELLER_PRICE = 250;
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
//  STATE
// ═══════════════════════════════════════════════════════════
let SEASON_LENGTH_MS = 24 * 3600 * 1000; // season resets daily
function freshField() {
    return { plots: Array(9).fill(null), level: 0, unlocked: true };
}
const FAMILIARS = {
    sprout_fox: {
        emoji: "🦊",
        rarity: "common",
        hp: 56,
        attack: 13,
        defense: 5,
        style: "melee",
    },
    dew_deer: {
        emoji: "🦌",
        rarity: "common",
        hp: 72,
        attack: 11,
        defense: 8,
        style: "support",
    },
    cinder_cat: {
        emoji: "🐈‍⬛",
        rarity: "rare",
        hp: 48,
        attack: 19,
        defense: 3,
        style: "melee",
    },
    storm_hare: {
        emoji: "🐇",
        rarity: "rare",
        hp: 54,
        attack: 16,
        defense: 5,
        style: "ranged",
    },
    moon_owl: {
        emoji: "🦉",
        rarity: "epic",
        hp: 68,
        attack: 21,
        defense: 6,
        style: "magic",
    },
    prism_dragon: {
        emoji: "🐉",
        rarity: "legendary",
        hp: 96,
        attack: 26,
        defense: 9,
        style: "breath",
    },
};
const FAMILIAR_IDS = Object.keys(FAMILIARS);
const SPIRIT_HUNT_COOLDOWN_MS = 30_000;
const SPIRIT_BOSSES = [
    {
        id: "bramble_guardian",
        level: 3,
        hp: 190,
        attack: 24,
        skillId: "thorn_slam",
        skillKind: "damage",
        skillStyle: "boss",
        skillPower: 175,
        skillCost: 34,
        skillCooldownMax: 1,
        coins: 120,
        essence: 2,
    },
    {
        id: "ember_wyrm",
        level: 8,
        hp: 285,
        attack: 34,
        skillId: "inferno_breath",
        skillKind: "damage",
        skillStyle: "breath",
        skillPower: 195,
        skillCost: 40,
        skillCooldownMax: 1,
        coins: 220,
        essence: 4,
    },
    {
        id: "prism_titan",
        level: 14,
        hp: 400,
        attack: 45,
        skillId: "prism_crush",
        skillKind: "damage",
        skillStyle: "magic",
        skillPower: 215,
        skillCost: 46,
        skillCooldownMax: 2,
        coins: 380,
        essence: 7,
    },
];
const SPIRIT_SKILLS = {
    sprout_fox: {
        id: "fox_pounce",
        kind: "damage",
        style: "melee",
        power: 170,
        cost: 24,
        cooldown: 1,
    },
    dew_deer: {
        id: "forest_mend",
        kind: "heal",
        style: "support",
        power: 24,
        cost: 28,
        cooldown: 2,
    },
    cinder_cat: {
        id: "ember_claw",
        kind: "damage",
        style: "melee",
        power: 185,
        cost: 28,
        cooldown: 1,
    },
    storm_hare: {
        id: "gale_arrow",
        kind: "damage",
        style: "ranged",
        power: 160,
        cost: 27,
        cooldown: 1,
    },
    moon_owl: {
        id: "lunar_bolt",
        kind: "damage",
        style: "magic",
        power: 190,
        cost: 34,
        cooldown: 2,
    },
    prism_dragon: {
        id: "prism_breath",
        kind: "damage",
        style: "breath",
        power: 220,
        cost: 42,
        cooldown: 2,
    },
};
function skillPowerSummary(skillId, currentPower) {
    const basePower =
        SPIRIT_SKILLS[
            FAMILIAR_IDS.find((id) => SPIRIT_SKILLS[id].id === skillId)
        ]?.power ??
        Object.values(ENEMY_SKILLS).find((skill) => skill.id === skillId)
            ?.power ??
        SPIRIT_BOSSES.find((boss) => boss.skillId === skillId)?.skillPower ??
        currentPower;
    const bonus = Math.max(0, Number(currentPower) - basePower);
    return bonus
        ? bloomT("msg_skill_power_bonus", { power: basePower, bonus })
        : bloomT("msg_skill_power", { power: basePower });
}
function spiritSkillIcon(style) {
    const paths = {
        melee: '<path d="M5 19 19 5M7 5l12 12M4 4l4 4m8 8 4 4"/>',
        support: '<path d="M12 4v16M4 12h16"/>',
        ranged: '<path d="M4 12h15m-6-6 6 6-6 6"/>',
        magic: '<path d="m12 3 2.4 6.6L21 12l-6.6 2.4L12 21l-2.4-6.6L3 12l6.6-2.4L12 3Z"/>',
        breath: '<path d="M4 14c3-5 5 3 8-2s5 3 8-3M4 19c3-5 5 3 8-2s5 3 8-3"/>',
    };
    return `<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">${paths[style] || paths.magic}</svg>`;
}
const ENEMY_SKILLS = {
    enemy_fox: {
        id: "enemy_fox_pounce",
        kind: "damage",
        style: "melee",
        power: 155,
        cost: 22,
        cooldown: 1,
    },
    enemy_deer: {
        id: "enemy_deer_mend",
        kind: "heal",
        style: "support",
        power: 18,
        cost: 26,
        cooldown: 2,
    },
    enemy_cat: {
        id: "enemy_cat_flare",
        kind: "damage",
        style: "melee",
        power: 165,
        cost: 24,
        cooldown: 1,
    },
    enemy_hare: {
        id: "enemy_hare_gale",
        kind: "damage",
        style: "ranged",
        power: 150,
        cost: 24,
        cooldown: 1,
    },
    enemy_owl: {
        id: "enemy_owl_moonbolt",
        kind: "damage",
        style: "magic",
        power: 165,
        cost: 28,
        cooldown: 2,
    },
    enemy_drake: {
        id: "enemy_drake_breath",
        kind: "damage",
        style: "breath",
        power: 185,
        cost: 34,
        cooldown: 2,
    },
    enemy_wolf: {
        id: "enemy_wolf_howl",
        kind: "damage",
        style: "melee",
        power: 160,
        cost: 26,
        cooldown: 1,
    },
    enemy_treant: {
        id: "enemy_treant_rootslam",
        kind: "damage",
        style: "melee",
        power: 170,
        cost: 28,
        cooldown: 2,
    },
    enemy_golem: {
        id: "enemy_golem_crush",
        kind: "damage",
        style: "melee",
        power: 190,
        cost: 32,
        cooldown: 2,
    },
};
const SPIRIT_ENEMIES = [
    {
        id: "enemy_fox",
        sprite: "sprout_fox",
        hp: 48,
        attack: 10,
        defense: 2,
        style: "melee",
    },
    {
        id: "enemy_deer",
        sprite: "dew_deer",
        hp: 58,
        attack: 9,
        defense: 5,
        style: "support",
    },
    {
        id: "enemy_cat",
        sprite: "cinder_cat",
        hp: 44,
        attack: 12,
        defense: 2,
        style: "melee",
    },
    {
        id: "enemy_hare",
        sprite: "storm_hare",
        hp: 48,
        attack: 11,
        defense: 3,
        style: "ranged",
    },
    {
        id: "enemy_owl",
        sprite: "moon_owl",
        hp: 52,
        attack: 12,
        defense: 4,
        style: "magic",
    },
    {
        id: "enemy_drake",
        sprite: "prism_dragon",
        hp: 70,
        attack: 14,
        defense: 5,
        style: "breath",
    },
    {
        id: "enemy_wolf",
        sprite: "asset_wolf",
        hp: 58,
        attack: 13,
        defense: 4,
        style: "melee",
    },
    {
        id: "enemy_treant",
        sprite: "asset_treant",
        hp: 76,
        attack: 10,
        defense: 8,
        style: "melee",
    },
    {
        id: "enemy_golem",
        sprite: "asset_golem",
        hp: 82,
        attack: 13,
        defense: 9,
        style: "melee",
    },
];
let state = {
    coins: 0,
    fragments: 0,
    xpCrates: 0,
    totalCoinsEarned: 0, // 🌍 not resets — for global leaderboard
    season: { coinsEarned: 0, startedAt: 0 }, // 🌱 resets daily
    activeField: 0,
    fields: [
        freshField(),
        { plots: Array(9).fill(null), level: 0, unlocked: false },
    ],
    inventory: {},
    favorites: {},
    autoSeller: false,
    hasAutoSeller: false,
    shopState: {
        seeds: [],
        toolWater: 30,
        toolShovel: 15,
        lastRefresh: 0,
        freeCrateLastOpened: 0,
    },
    // ── v0.5 additions ──
    keys: 0, // 🔑 Prismatic Keys
    quests: {
        list: [],
        lastRefresh: 0,
        rerollsUsedToday: 0,
        lastRerollAt: 0,
        rerollDayKey: "",
        bonusClaimed: false,
    },
    pass: { xp: 0, freeClaimed: [], paidClaimed: [], paidUnlocked: false },
    wheel: {
        spins: 3,
        lastRegenAt: 0,
        slots: [],
        lastSlotRefresh: 0,
        lastWin: null,
    },
    fantasy: {
        hunts: 0,
        lastHuntAt: 0,
        creatures: {},
        levels: {},
        skillLevels: {},
        attributes: {},
        party: [],
        wins: 0,
        essence: 0,
        buff: null,
        battle: null,
    },
};
let openSpiritSkillInfo = null;
let pinnedSpiritSkillInfo = null;
let spiritSkillTooltipTimer = null;
let openBattleSkillInfo = null;
let pinnedBattleSkillInfo = null;
let battleSkillTooltipTimer = null;
let fantasyCodexOpen = false;
let fantasyCodexCategory = "spirits";

let activeTool = null;
let selectedSeedKey = null;
let sellTarget = null;
let shopPanelOpen = false;
let shopJustRefreshed = false;
let spiritGroveTimer = null;
let battleSpeed = 1;
let battlePaused = false;
let battleSequenceRunning = false;
let battleFleeRequested = false;
let battleAnimations = [];
let battleResumeAfterPause = false;
let battleIdleTimer = null;
let battleIdleEndTimer = null;
const BATTLE_SOUND_STORAGE_KEY = "finwise_bloom_battle_sound_muted";
const BATTLE_SOUND_FILES = {
    "battle-start": "battle-start.mp3",
    "skill-charge": "skill-charge.mp3",
    "attack-melee": "attack-melee.mp3",
    "attack-ranged": "attack-ranged.mp3",
    "attack-magic": "attack-magic.mp3",
    "attack-breath": "attack-breath.mp3",
    "skill-heal": "skill-heal.mp3",
    "hit-impact": "hit-impact.mp3",
    "unit-defeat": "unit-defeat.mp3",
    "battle-victory": "battle-victory.mp3",
    "battle-defeat": "battle-defeat.mp3",
};
let battleSoundBaseUrl = "";
let battleSoundMuted = readBattleSoundMuted();
const battleSoundCache = new Map();
const activeBattleAudios = new Set();

function readBattleSoundMuted() {
    try {
        return localStorage.getItem(BATTLE_SOUND_STORAGE_KEY) === "1";
    } catch (_) {
        return false;
    }
}

// Crate popup state
let crateTypeKeyOpen = null;
let lbPopupTaps = 0;

// ═══════════════════════════════════════════════════════════
//  PERSISTENCE  (key: bloom_v5, migrates from bloom_v4/v3)
// ═══════════════════════════════════════════════════════════
function saveState() {
    try {
        const root = document.getElementById("bloom-game-component");
        const userId = root?.dataset.userId;
        if (userId) {
            localStorage.setItem(
                `finwise_bloom_${userId}_v6`,
                JSON.stringify({ savedAt: Date.now(), gameState: state }),
            );
        }
    } catch (_) {}
    window.dispatchEvent(
        new CustomEvent("bloom:save-progress", {
            detail: { gameState: state },
        }),
    );
}
function migrateOldSave() {
    try {
        const root = document.getElementById("bloom-game-component");
        const prefix = `finwise_bloom_${root?.dataset.userId || ""}`;
        const raw =
            localStorage.getItem(`${prefix}_v4`) ||
            localStorage.getItem(`${prefix}_v3`);
        if (!raw) return;
        const s = JSON.parse(raw);
        if (typeof s.coins === "number") {
            state.coins = s.coins;
            state.totalCoinsEarned = s.coins;
        }
        if (s.inventory) state.inventory = s.inventory;
        if (typeof s.autoSeller === "boolean") state.autoSeller = s.autoSeller;
        if (typeof s.hasAutoSeller === "boolean")
            state.hasAutoSeller = s.hasAutoSeller;
        if (Array.isArray(s.plots)) {
            state.fields[0].plots = s.plots;
            const validCounts = FIELD_STAGES.map((u) => u.plots);
            const lvlIdx = validCounts.indexOf(s.plotCount);
            state.fields[0].level = lvlIdx >= 0 ? lvlIdx : 0;
        }
        if (s.shopState) {
            state.shopState.seeds = s.shopState.seeds || [];
            state.shopState.toolWater = s.shopState.toolWater ?? 30;
            state.shopState.toolShovel = s.shopState.toolShovel ?? 15;
            state.shopState.lastRefresh = s.shopState.lastRefresh || 0;
        }
    } catch (_) {}
}
function loadState() {
    try {
        const root = document.getElementById("bloom-game-component");
        const prefix = `finwise_bloom_${root?.dataset.userId || ""}`;
        const serverRaw = root?.dataset.bloomState;
        let serverState = null;
        if (serverRaw && serverRaw !== "[]") {
            const parsed = JSON.parse(serverRaw);
            if (parsed && typeof parsed === "object" && !Array.isArray(parsed))
                serverState = parsed;
        }

        let localState = null;
        let localSavedAt = 0;
        try {
            const localRaw = localStorage.getItem(`${prefix}_v6`);
            const parsed = localRaw ? JSON.parse(localRaw) : null;
            if (
                parsed &&
                typeof parsed === "object" &&
                !Array.isArray(parsed)
            ) {
                if (
                    parsed.gameState &&
                    typeof parsed.gameState === "object" &&
                    !Array.isArray(parsed.gameState)
                ) {
                    localState = parsed.gameState;
                    localSavedAt = Number(parsed.savedAt) || 0;
                } else {
                    localState = parsed;
                }
            }
        } catch (_) {}

        const serverSavedAt = Number(root?.dataset.bloomUpdatedAt) || 0;
        let s = serverState;
        if (localState && (!serverState || localSavedAt > serverSavedAt))
            s = localState;

        if (!s) {
            // migrate from v5 (pre-0.5) if present
            const oldRaw = localStorage.getItem(`${prefix}_v5`);
            if (!oldRaw) {
                migrateOldSave();
                return;
            }
            s = JSON.parse(oldRaw);
        }
        if (typeof s.coins === "number") state.coins = s.coins;
        if (typeof s.fragments === "number") state.fragments = s.fragments;
        if (typeof s.xpCrates === "number") state.xpCrates = s.xpCrates;
        if (typeof s.totalCoinsEarned === "number")
            state.totalCoinsEarned = s.totalCoinsEarned;
        if (s.season && typeof s.season.coinsEarned === "number")
            state.season = s.season;
        if (typeof s.activeField === "number")
            state.activeField = s.activeField;
        if (Array.isArray(s.fields) && s.fields.length === 2)
            state.fields = s.fields;
        if (s.inventory) state.inventory = s.inventory;
        if (s.favorites) state.favorites = s.favorites;
        if (typeof s.autoSeller === "boolean") state.autoSeller = s.autoSeller;
        if (typeof s.hasAutoSeller === "boolean")
            state.hasAutoSeller = s.hasAutoSeller;
        if (s.shopState)
            state.shopState = Object.assign({}, state.shopState, s.shopState);
        if (typeof s.keys === "number") state.keys = s.keys;
        if (s.quests) state.quests = Object.assign({}, state.quests, s.quests);
        normalizeStoredQuestPresentation();
        if (s.pass) state.pass = Object.assign({}, state.pass, s.pass);
        if (s.wheel) state.wheel = Object.assign({}, state.wheel, s.wheel);
        if (s.fantasy && typeof s.fantasy === "object") {
            state.fantasy = Object.assign({}, state.fantasy, s.fantasy);
            const savedCreatures =
                state.fantasy.creatures &&
                typeof state.fantasy.creatures === "object"
                    ? state.fantasy.creatures
                    : {};
            const savedLevels =
                state.fantasy.levels && typeof state.fantasy.levels === "object"
                    ? state.fantasy.levels
                    : {};
            const savedSkillLevels =
                state.fantasy.skillLevels &&
                typeof state.fantasy.skillLevels === "object"
                    ? state.fantasy.skillLevels
                    : {};
            const savedAttributes =
                state.fantasy.attributes &&
                typeof state.fantasy.attributes === "object"
                    ? state.fantasy.attributes
                    : {};
            state.fantasy.creatures = Object.fromEntries(
                FAMILIAR_IDS.filter((id) => Number(savedCreatures[id]) > 0).map(
                    (id) => [
                        id,
                        Math.min(
                            100000,
                            Math.floor(Number(savedCreatures[id])),
                        ),
                    ],
                ),
            );
            state.fantasy.levels = Object.fromEntries(
                FAMILIAR_IDS.filter((id) => Number(savedLevels[id]) > 1).map(
                    (id) => [
                        id,
                        Math.min(100, Math.floor(Number(savedLevels[id]))),
                    ],
                ),
            );
            state.fantasy.skillLevels = Object.fromEntries(
                FAMILIAR_IDS.filter(
                    (id) => Number(savedSkillLevels[id]) > 1,
                ).map((id) => [
                    id,
                    Math.min(20, Math.floor(Number(savedSkillLevels[id]))),
                ]),
            );
            state.fantasy.attributes = Object.fromEntries(
                FAMILIAR_IDS.filter(
                    (id) =>
                        savedAttributes[id] &&
                        typeof savedAttributes[id] === "object",
                ).map((id) => [
                    id,
                    {
                        hp: Math.min(
                            99,
                            Math.max(
                                0,
                                Math.floor(Number(savedAttributes[id].hp) || 0),
                            ),
                        ),
                        attack: Math.min(
                            99,
                            Math.max(
                                0,
                                Math.floor(
                                    Number(savedAttributes[id].attack) || 0,
                                ),
                            ),
                        ),
                        defense: Math.min(
                            99,
                            Math.max(
                                0,
                                Math.floor(
                                    Number(savedAttributes[id].defense) || 0,
                                ),
                            ),
                        ),
                    },
                ]),
            );
            for (const id of FAMILIAR_IDS) {
                let points = Math.max(0, (state.fantasy.levels[id] || 1) - 1);
                const allocation = state.fantasy.attributes[id] || {};
                for (const key of ["hp", "attack", "defense"]) {
                    allocation[key] = Math.min(points, allocation[key] || 0);
                    points -= allocation[key];
                }
            }
            state.fantasy.party = Array.isArray(state.fantasy.party)
                ? [
                      ...new Set(
                          state.fantasy.party.filter(
                              (id) =>
                                  FAMILIARS[id] &&
                                  state.fantasy.creatures[id] > 0,
                          ),
                      ),
                  ].slice(0, 3)
                : [];
            for (const key of ["hunts", "wins", "essence"])
                state.fantasy[key] = Math.max(
                    0,
                    Math.floor(Number(state.fantasy[key]) || 0),
                );
            state.fantasy.lastHuntAt = Math.max(
                0,
                Number(state.fantasy.lastHuntAt) || 0,
            );
            if (
                state.fantasy.buff &&
                (!PLANTS[state.fantasy.buff.plant] ||
                    !Number.isFinite(Number(state.fantasy.buff.attack)) ||
                    !Number.isFinite(Number(state.fantasy.buff.heal)))
            )
                state.fantasy.buff = null;
            if (state.fantasy.buff) {
                state.fantasy.buff.attack = Math.min(
                    50,
                    Math.max(0, Math.floor(Number(state.fantasy.buff.attack))),
                );
                state.fantasy.buff.heal = Math.min(
                    100,
                    Math.max(0, Math.floor(Number(state.fantasy.buff.heal))),
                );
            }
            if (state.fantasy.battle) {
                const battle = state.fantasy.battle;
                if (
                    !SPIRIT_BOSSES.some((boss) => boss.id === battle.boss) ||
                    ![
                        "hp",
                        "maxHp",
                        "bossHp",
                        "maxBossHp",
                        "attack",
                        "defense",
                    ].every((key) => Number.isFinite(Number(battle[key])))
                )
                    state.fantasy.battle = null;
                else {
                    for (const key of [
                        "hp",
                        "maxHp",
                        "bossHp",
                        "maxBossHp",
                        "attack",
                        "defense",
                        "attackBonus",
                    ])
                        battle[key] = Math.min(
                            10000,
                            Math.max(0, Math.floor(Number(battle[key]) || 0)),
                        );
                    battle.maxHp = Math.max(1, battle.maxHp);
                    battle.hp = Math.min(battle.hp, battle.maxHp);
                    battle.maxBossHp = Math.max(1, battle.maxBossHp);
                    battle.bossHp = Math.min(battle.bossHp, battle.maxBossHp);
                    const bossTemplate = SPIRIT_BOSSES.find(
                        (boss) => boss.id === battle.boss,
                    );
                    battle.bossLevel = Math.min(
                        100,
                        Math.max(
                            1,
                            Math.floor(
                                Number(battle.bossLevel) ||
                                    bossTemplate.level +
                                        Math.floor(state.fantasy.wins / 3),
                            ),
                        ),
                    );
                    battle.bossAttack = Math.min(
                        1000,
                        Math.max(
                            1,
                            Math.floor(
                                Number(battle.bossAttack) ||
                                    bossTemplate.attack,
                            ),
                        ),
                    );
                    battle.maxBossMp = Math.min(
                        100,
                        Math.max(1, Math.floor(Number(battle.maxBossMp) || 60)),
                    );
                    battle.bossMp = Math.min(
                        battle.maxBossMp,
                        Math.max(
                            0,
                            Math.floor(
                                Number.isFinite(Number(battle.bossMp))
                                    ? Number(battle.bossMp)
                                    : 30,
                            ),
                        ),
                    );
                    battle.bossSkillId = bossTemplate.skillId;
                    battle.bossSkillKind = bossTemplate.skillKind;
                    battle.bossSkillStyle = bossTemplate.skillStyle;
                    battle.bossSkillPower = Math.min(
                        500,
                        Math.max(
                            1,
                            Math.floor(
                                Number(battle.bossSkillPower) ||
                                    bossTemplate.skillPower,
                            ),
                        ),
                    );
                    battle.bossSkillCost = bossTemplate.skillCost;
                    battle.bossSkillCooldownMax = bossTemplate.skillCooldownMax;
                    battle.bossSkillCooldown = Math.min(
                        10,
                        Math.max(
                            0,
                            Math.floor(Number(battle.bossSkillCooldown) || 0),
                        ),
                    );
                    battle.enemies = Array.isArray(battle.enemies)
                        ? battle.enemies
                              .filter((enemy) =>
                                  SPIRIT_ENEMIES.some(
                                      (template) => template.id === enemy.id,
                                  ),
                              )
                              .slice(0, 2)
                              .map((enemy) => {
                                  const template = SPIRIT_ENEMIES.find(
                                      (item) => item.id === enemy.id,
                                  );
                                  const skill = ENEMY_SKILLS[template.id];
                                  const level = Math.min(
                                      100,
                                      Math.max(
                                          1,
                                          Math.floor(Number(enemy.level) || 1),
                                      ),
                                  );
                                  const skillLevel = Math.min(
                                      5,
                                      Math.max(
                                          1,
                                          Math.floor(
                                              Number(enemy.skillLevel) ||
                                                  1 +
                                                      Math.floor(
                                                          (level - 1) / 4,
                                                      ),
                                          ),
                                      ),
                                  );
                                  const maxHp = Math.min(
                                      10000,
                                      Math.max(
                                          1,
                                          Math.floor(
                                              Number(enemy.maxHp) ||
                                                  template.hp + (level - 1) * 6,
                                          ),
                                      ),
                                  );
                                  return {
                                      id: template.id,
                                      sprite: template.sprite,
                                      style: template.style,
                                      level,
                                      attack: Math.min(
                                          1000,
                                          Math.max(
                                              1,
                                              Math.floor(
                                                  Number(enemy.attack) ||
                                                      template.attack +
                                                          Math.floor(
                                                              (level - 1) * 0.8,
                                                          ),
                                              ),
                                          ),
                                      ),
                                      defense: Math.min(
                                          1000,
                                          Math.max(
                                              0,
                                              Math.floor(
                                                  Number(enemy.defense) ||
                                                      template.defense,
                                              ),
                                          ),
                                      ),
                                      mp: Math.min(
                                          100,
                                          Math.max(
                                              0,
                                              Math.floor(
                                                  Number.isFinite(
                                                      Number(enemy.mp),
                                                  )
                                                      ? Number(enemy.mp)
                                                      : 30,
                                              ),
                                          ),
                                      ),
                                      maxMp: Math.min(
                                          100,
                                          Math.max(
                                              1,
                                              Math.floor(
                                                  Number(enemy.maxMp) || 60,
                                              ),
                                          ),
                                      ),
                                      skillLevel,
                                      skillId: skill.id,
                                      skillKind: skill.kind,
                                      skillStyle: skill.style,
                                      skillPower: Math.min(
                                          500,
                                          Math.max(
                                              1,
                                              Math.floor(
                                                  Number(enemy.skillPower) ||
                                                      skill.power +
                                                          (skillLevel - 1) * 12,
                                              ),
                                          ),
                                      ),
                                      skillCost: skill.cost,
                                      skillCooldownMax: skill.cooldown,
                                      skillCooldown: Math.min(
                                          10,
                                          Math.max(
                                              0,
                                              Math.floor(
                                                  Number(enemy.skillCooldown) ||
                                                      0,
                                              ),
                                          ),
                                      ),
                                      maxHp,
                                      hp: Math.min(
                                          maxHp,
                                          Math.max(
                                              0,
                                              Math.floor(Number(enemy.hp) || 0),
                                          ),
                                      ),
                                  };
                              })
                        : [];
                    if (
                        battle.pendingAction &&
                        [
                            battle.pendingAction.actorEnemyIndex,
                            battle.pendingAction.enemyIndex,
                        ].some(
                            (index) =>
                                Number.isInteger(index) &&
                                index >= battle.enemies.length,
                        )
                    ) {
                        battle.pendingAction = null;
                    }
                    if (
                        !Array.isArray(battle.roster) ||
                        !battle.roster.length
                    ) {
                        const members = state.fantasy.party.map((id) => ({
                            id,
                            ...familiarStats(id),
                        }));
                        if (!members.length) state.fantasy.battle = null;
                        else {
                            const roster = members.map((member) => ({
                                id: member.id,
                                level: member.level,
                                style: member.style,
                                attack: member.attack,
                                defense: member.defense,
                                hp: member.hp,
                                maxHp: member.hp,
                            }));
                            const extraHp = Math.max(
                                0,
                                battle.maxHp -
                                    roster.reduce(
                                        (sum, member) => sum + member.maxHp,
                                        0,
                                    ),
                            );
                            roster[0].hp += extraHp;
                            roster[0].maxHp += extraHp;
                            let lost = battle.maxHp - battle.hp;
                            for (const member of roster) {
                                const amount = Math.min(member.hp, lost);
                                member.hp -= amount;
                                lost -= amount;
                            }
                            battle.roster = roster;
                            battle.partyCount = roster.length;
                            battle.phase = "player";
                            battle.nextPartyIndex = 0;
                            battle.bossTargetIndex = 0;
                            battle.round = 1;
                            battle.actionSequence = 0;
                            battle.pendingAction = null;
                            battle.status = "active";
                            battle.rewardGranted = false;
                        }
                    }
                    if (battle.roster) {
                        battle.roster = battle.roster
                            .filter((member) => FAMILIARS[member.id])
                            .slice(0, 3)
                            .map((member) => {
                                const familiar = FAMILIARS[member.id];
                                const skill = SPIRIT_SKILLS[member.id];
                                const skillLevel = Math.min(
                                    20,
                                    Math.max(
                                        1,
                                        Math.floor(
                                            Number(member.skillLevel) ||
                                                Number(
                                                    state.fantasy.skillLevels[
                                                        member.id
                                                    ],
                                                ) ||
                                                1,
                                        ),
                                    ),
                                );
                                const maxMp = Math.min(
                                    100,
                                    Math.max(
                                        1,
                                        Math.floor(Number(member.maxMp) || 60),
                                    ),
                                );
                                const maxHp = Math.max(
                                    1,
                                    Math.floor(Number(member.maxHp) || 1),
                                );
                                return {
                                    id: member.id,
                                    level: Math.min(
                                        100,
                                        Math.max(
                                            1,
                                            Math.floor(
                                                Number(member.level) || 1,
                                            ),
                                        ),
                                    ),
                                    style: familiar.style,
                                    attack: Math.max(
                                        0,
                                        Math.floor(Number(member.attack) || 0),
                                    ),
                                    defense: Math.max(
                                        0,
                                        Math.floor(Number(member.defense) || 0),
                                    ),
                                    maxHp,
                                    hp: Math.min(
                                        Math.max(
                                            0,
                                            Math.floor(Number(member.hp) || 0),
                                        ),
                                        maxHp,
                                    ),
                                    mp: Math.min(
                                        maxMp,
                                        Math.max(
                                            0,
                                            Math.floor(
                                                Number.isFinite(
                                                    Number(member.mp),
                                                )
                                                    ? Number(member.mp)
                                                    : 30,
                                            ),
                                        ),
                                    ),
                                    maxMp,
                                    skillLevel,
                                    skillId: skill.id,
                                    skillKind: skill.kind,
                                    skillStyle: skill.style,
                                    skillPower: Math.min(
                                        1000,
                                        Math.max(
                                            1,
                                            Math.floor(
                                                Number(member.skillPower) ||
                                                    skill.power +
                                                        (skillLevel - 1) * 15,
                                            ),
                                        ),
                                    ),
                                    skillCost: skill.cost,
                                    skillCooldownMax: skill.cooldown,
                                    skillCooldown: Math.min(
                                        10,
                                        Math.max(
                                            0,
                                            Math.floor(
                                                Number(member.skillCooldown) ||
                                                    0,
                                            ),
                                        ),
                                    ),
                                };
                            });
                        battle.partyCount = battle.roster.length;
                        battle.hp = BloomBattle.totalHp(battle);
                        if (!["player", "enemy", "boss"].includes(battle.phase))
                            battle.phase = "player";
                        if (
                            !["active", "victory", "defeat"].includes(
                                battle.status,
                            )
                        )
                            battle.status = "active";
                        battle.nextPartyIndex = Math.max(
                            0,
                            Math.min(
                                battle.roster.length,
                                Math.floor(Number(battle.nextPartyIndex) || 0),
                            ),
                        );
                        battle.nextEnemyIndex = Math.max(
                            0,
                            Math.min(
                                battle.enemies.length,
                                Math.floor(Number(battle.nextEnemyIndex) || 0),
                            ),
                        );
                        battle.actionSequence = Math.max(
                            0,
                            Math.floor(Number(battle.actionSequence) || 0),
                        );
                    }
                }
            }
        }
        // sanity clamps
        state.fields.forEach((f) => {
            if (
                typeof f.level !== "number" ||
                f.level < 0 ||
                f.level >= FIELD_STAGES.length
            )
                f.level = 0;
            if (!Array.isArray(f.plots))
                f.plots = Array(FIELD_STAGES[f.level].plots).fill(null);
        });
        if (state.activeField !== 0 && state.activeField !== 1)
            state.activeField = 0;
    } catch (_) {}
}
function normalizeField(idx) {
    const f = state.fields[idx],
        stage = FIELD_STAGES[f.level];
    while (f.plots.length < stage.plots) f.plots.push(null);
}
function curField() {
    return state.fields[state.activeField];
}
function curPlots() {
    return curField().plots;
}
function curStage() {
    return FIELD_STAGES[curField().level];
}

// ═══════════════════════════════════════════════════════════
//  SOUNDS  (Web Audio API)
// ═══════════════════════════════════════════════════════════
let _ac;
function getAC() {
    if (!_ac) _ac = new (window.AudioContext || window.webkitAudioContext)();
    if (_ac.state === "suspended") _ac.resume();
    return _ac;
}
function playSound(type) {
    try {
        const ac = getAC(),
            now = ac.currentTime;
        if (type === "plant") {
            const o = ac.createOscillator(),
                g = ac.createGain();
            o.connect(g);
            g.connect(ac.destination);
            o.frequency.setValueAtTime(880, now);
            o.frequency.exponentialRampToValueAtTime(440, now + 0.1);
            g.gain.setValueAtTime(0.22, now);
            g.gain.exponentialRampToValueAtTime(0.001, now + 0.1);
            o.start(now);
            o.stop(now + 0.11);
        } else if (type === "harvest") {
            [0, 0.07, 0.15].forEach((t, i) => {
                const o = ac.createOscillator(),
                    g = ac.createGain();
                o.connect(g);
                g.connect(ac.destination);
                o.frequency.value = [523, 659, 784][i];
                g.gain.setValueAtTime(0.2, now + t);
                g.gain.exponentialRampToValueAtTime(0.001, now + t + 0.14);
                o.start(now + t);
                o.stop(now + t + 0.15);
            });
        } else if (type === "buy") {
            [0, 0.07, 0.14, 0.22].forEach((t, i) => {
                const o = ac.createOscillator(),
                    g = ac.createGain();
                o.type = "square";
                o.connect(g);
                g.connect(ac.destination);
                o.frequency.value = [330, 440, 554, 659][i];
                g.gain.setValueAtTime(0.1, now + t);
                g.gain.exponentialRampToValueAtTime(0.001, now + t + 0.12);
                o.start(now + t);
                o.stop(now + t + 0.13);
            });
        } else if (type === "sell") {
            [0, 0.06].forEach((t, i) => {
                const o = ac.createOscillator(),
                    g = ac.createGain();
                o.type = "triangle";
                o.connect(g);
                g.connect(ac.destination);
                o.frequency.value = [660, 990][i];
                g.gain.setValueAtTime(0.18, now + t);
                g.gain.exponentialRampToValueAtTime(0.001, now + t + 0.1);
                o.start(now + t);
                o.stop(now + t + 0.11);
            });
        } else if (type === "mutation") {
            [0, 0.09, 0.18].forEach((t, i) => {
                const o = ac.createOscillator(),
                    g = ac.createGain();
                o.type = "sine";
                o.connect(g);
                g.connect(ac.destination);
                o.frequency.value = [740, 988, 1318][i];
                g.gain.setValueAtTime(0.16, now + t);
                g.gain.exponentialRampToValueAtTime(0.001, now + t + 0.16);
                o.start(now + t);
                o.stop(now + t + 0.17);
            });
        } else if (type === "lootbox") {
            const len = Math.floor(ac.sampleRate * 0.35);
            const buf = ac.createBuffer(1, len, ac.sampleRate);
            const d = buf.getChannelData(0);
            for (let i = 0; i < len; i++)
                d[i] = (Math.random() * 2 - 1) * Math.exp(-i / (len * 0.15));
            const src = ac.createBufferSource(),
                g = ac.createGain();
            src.buffer = buf;
            src.connect(g);
            g.connect(ac.destination);
            g.gain.value = 0.35;
            src.start(now);
            src.stop(now + 0.35);
            const o = ac.createOscillator(),
                g2 = ac.createGain();
            o.frequency.value = 2400;
            o.connect(g2);
            g2.connect(ac.destination);
            g2.gain.setValueAtTime(0.28, now);
            g2.gain.exponentialRampToValueAtTime(0.001, now + 0.28);
            o.start(now);
            o.stop(now + 0.28);
        }
    } catch (_) {}
}

function loadBattleSoundConfig(root) {
    battleSoundBaseUrl = (root?.dataset.bloomSoundUrl || "").replace(/\/+$/, "");
    preloadBattleSounds();
}

function preloadBattleSounds() {
    if (!battleSoundBaseUrl || typeof Audio !== "function") return;
    for (const [key, filename] of Object.entries(BATTLE_SOUND_FILES)) {
        if (battleSoundCache.has(key)) continue;
        try {
            const audio = new Audio(`${battleSoundBaseUrl}/${filename}`);
            audio.preload = "auto";
            battleSoundCache.set(key, audio);
        } catch (_) {}
    }
}

function stopBattleSounds() {
    for (const audio of activeBattleAudios) {
        try {
            audio.pause();
            audio.currentTime = 0;
        } catch (_) {}
    }
    activeBattleAudios.clear();
}

function syncBattleSoundButton() {
    const button = document.querySelector(".battle-sound-toggle");
    if (!button) return;
    const label = bloomT(
        battleSoundMuted ? "msg_battle_sound_off" : "msg_battle_sound_on",
    );
    button.classList.toggle("is-muted", battleSoundMuted);
    button.setAttribute("aria-pressed", battleSoundMuted ? "true" : "false");
    button.setAttribute("aria-label", label);
    button.textContent = `${battleSoundMuted ? "🔇" : "🔊"} ${label}`;
}

function toggleBattleSound() {
    battleSoundMuted = !battleSoundMuted;
    try {
        localStorage.setItem(
            BATTLE_SOUND_STORAGE_KEY,
            battleSoundMuted ? "1" : "0",
        );
    } catch (_) {}
    if (battleSoundMuted) stopBattleSounds();
    else playBattleSound("battle-start", { volume: 0.35 });
    syncBattleSoundButton();
}

function playBattleSynthFallback(type) {
    try {
        const ac = getAC();
        const now = ac.currentTime;
        const notes = {
            "battle-start": [392, 523],
            "skill-charge": [330, 494, 659],
            "attack-melee": [240, 140],
            "attack-ranged": [720, 480],
            "attack-magic": [587, 880],
            "attack-breath": [196, 294, 147],
            "skill-heal": [523, 659, 784],
            "hit-impact": [160, 90],
            "unit-defeat": [280, 180, 110],
            "battle-victory": [523, 659, 784, 1046],
            "battle-defeat": [349, 311, 261],
        }[type] || [440];
        notes.forEach((freq, index) => {
            const osc = ac.createOscillator();
            const gain = ac.createGain();
            osc.type = type === "hit-impact" ? "triangle" : "sine";
            osc.frequency.setValueAtTime(freq, now + index * 0.06);
            gain.gain.setValueAtTime(0.14, now + index * 0.06);
            gain.gain.exponentialRampToValueAtTime(
                0.001,
                now + index * 0.06 + 0.14,
            );
            osc.connect(gain);
            gain.connect(ac.destination);
            osc.start(now + index * 0.06);
            osc.stop(now + index * 0.06 + 0.15);
        });
    } catch (_) {}
}

function playBattleSound(type, options = {}) {
    if (battleSoundMuted || document.hidden) return;
    const filename = BATTLE_SOUND_FILES[type];
    if (!filename || !battleSoundBaseUrl || typeof Audio !== "function") {
        playBattleSynthFallback(type);
        return;
    }
    try {
        const template = battleSoundCache.get(type);
        const src = `${battleSoundBaseUrl}/${filename}`;
        const audio = template?.cloneNode ? template.cloneNode() : new Audio(src);
        audio.src ||= src;
        audio.volume = Math.max(0, Math.min(1, options.volume ?? 0.65));
        audio.playbackRate = options.heavy
            ? 0.92
            : battleSpeed === 2
              ? 1.15
              : 1;
        const cleanup = () => activeBattleAudios.delete(audio);
        audio.addEventListener("ended", cleanup, { once: true });
        audio.addEventListener("error", cleanup, { once: true });
        activeBattleAudios.add(audio);
        const playPromise = audio.play();
        if (playPromise && typeof playPromise.catch === "function") {
            playPromise.catch(() => {
                cleanup();
                playBattleSynthFallback(type);
            });
        }
    } catch (_) {
        playBattleSynthFallback(type);
    }
}

// ═══════════════════════════════════════════════════════════
//  INVENTORY HELPERS
// ═══════════════════════════════════════════════════════════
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
function openSpiritGrove() {
    renderSpiritGrove();
    openOverlay("spirit-grove-overlay");
    if (battleResumeAfterPause && !document.hidden) {
        battlePaused = false;
        battleResumeAfterPause = false;
        resumeBattleAnimations();
    }
    if (state.fantasy.battle) {
        scheduleBattleIdleMotion();
        runBattleSequence();
    }
    window.clearInterval(spiritGroveTimer);
    spiritGroveTimer = window.setInterval(() => {
        if (
            state.fantasy.lastHuntAt &&
            Date.now() - state.fantasy.lastHuntAt >= SPIRIT_HUNT_COOLDOWN_MS
        ) {
            window.clearInterval(spiritGroveTimer);
            spiritGroveTimer = null;
        }
        if (!state.fantasy.battle && !openSpiritSkillInfo && !fantasyCodexOpen)
            renderSpiritGrove();
    }, 1000);
}
function closeSpiritGrove() {
    battleResumeAfterPause = !battlePaused;
    battlePaused = true;
    pauseBattleAnimations();
    stopBattleSounds();
    closeOverlay("spirit-grove-overlay");
    window.clearInterval(spiritGroveTimer);
    spiritGroveTimer = null;
}
function familiarStats(id) {
    const base = FAMILIARS[id];
    const level = Math.min(
        100,
        Math.max(1, Number(state.fantasy.levels[id]) || 1),
    );
    const attributes = state.fantasy.attributes[id] || {};
    const skill = SPIRIT_SKILLS[id];
    const skillLevel = Math.min(
        20,
        Math.max(1, Number(state.fantasy.skillLevels[id]) || 1),
    );
    return {
        ...base,
        ...BloomBattle.spiritProgression(
            base,
            level,
            attributes,
            skill,
            skillLevel,
        ),
    };
}
function availableSpiritAttributePoints(id) {
    const level = familiarStats(id).level;
    const allocated = Object.values(state.fantasy.attributes[id] || {}).reduce(
        (sum, amount) => sum + amount,
        0,
    );
    return Math.max(0, level - 1 - allocated);
}
function renderSpiritGrove() {
    if (openSpiritSkillInfo) hideSpiritSkillInfo(openSpiritSkillInfo);
    const root = document.getElementById("spirit-grove-content");
    if (!root) return;
    const fantasy = state.fantasy;
    if (fantasy.battle) {
        if (root.dataset.battleRendered !== "true")
            renderBattleArena(root, fantasy.battle);
        else syncBattleUi(fantasy.battle);
        return;
    }
    delete root.dataset.battleRendered;
    const cooldown = Math.max(
        0,
        SPIRIT_HUNT_COOLDOWN_MS - (Date.now() - fantasy.lastHuntAt),
    );
    const known = FAMILIAR_IDS.filter(
        (id) => Number(fantasy.creatures[id]) > 0,
    ).sort((a, b) => {
        const partyOrderA = fantasy.party.indexOf(a);
        const partyOrderB = fantasy.party.indexOf(b);
        if (partyOrderA >= 0 || partyOrderB >= 0)
            return (
                (partyOrderA < 0 ? Infinity : partyOrderA) -
                (partyOrderB < 0 ? Infinity : partyOrderB)
            );
        return (
            familiarStats(b).level - familiarStats(a).level ||
            FAMILIAR_IDS.indexOf(a) - FAMILIAR_IDS.indexOf(b)
        );
    });
    const partyPower = fantasy.party.reduce((sum, id) => {
        const stats = familiarStats(id);
        return sum + stats.attack + stats.defense;
    }, 0);
    const secondsLeft = Math.ceil(cooldown / 1000);
    const partyCards = known.length
        ? known
              .map((id) => {
                  const familiar = familiarStats(id);
                  const assigned = fantasy.party.includes(id);
                  const trainingCost = familiar.level * 3;
                  const skillCost = familiar.skillLevel;
                  const skillName = bloomT(`msg_skill_${familiar.skillId}`);
                  const skillDescription = bloomT(
                      `msg_skill_desc_${familiar.skillId}`,
                  );
                  const freePoints = availableSpiritAttributePoints(id);
                  return `<article class="spirit-card ${assigned ? "is-assigned" : ""}"><span class="spirit-card-portrait spirit-${id}" aria-hidden="true"><i class="sprite-art"></i></span>
      <div class="spirit-card-info"><strong>${bloomT(`msg_spirit_${id}`)} · Lv. ${familiar.level}</strong><span>${bloomT(`msg_rarity_${familiar.rarity}`)} · HP <i class="spirit-attribute-base">${familiar.hp - familiar.attributeBonuses.hp}</i>${familiar.attributeBonuses.hp ? ` <i class="spirit-attribute-bonus">(+${familiar.attributeBonuses.hp})</i>` : ""} · ATK <i class="spirit-attribute-base">${familiar.attack - familiar.attributeBonuses.attack}</i>${familiar.attributeBonuses.attack ? ` <i class="spirit-attribute-bonus">(+${familiar.attributeBonuses.attack})</i>` : ""} · DEF <i class="spirit-attribute-base">${familiar.defense - familiar.attributeBonuses.defense}</i>${familiar.attributeBonuses.defense ? ` <i class="spirit-attribute-bonus">(+${familiar.attributeBonuses.defense})</i>` : ""}</span><small>${bloomT("msg_owned_count", { count: fantasy.creatures[id] })}</small></div>
      <div class="spirit-card-actions"><button type="button" onclick="toggleSpiritParty('${id}')" ${fantasy.battle ? "disabled" : ""}>${bloomT(assigned ? "msg_party_remove" : "msg_party_add")}</button><button type="button" onclick="trainSpirit('${id}')" ${fantasy.battle || familiar.level >= 100 || fantasy.essence < trainingCost ? "disabled" : ""}>${familiar.level >= 100 ? bloomT("msg_level_max") : bloomT("msg_train", { cost: trainingCost })}</button></div>
      <div class="spirit-card-progression"><span class="spirit-skill-info"><button type="button" class="spirit-skill-icon spirit-skill-${familiar.skillStyle}" onclick="toggleSpiritSkillInfo('${id}')" onpointerenter="showSpiritSkillInfo('${id}')" onpointerleave="scheduleHideSpiritSkillInfo('${id}')" onfocus="showSpiritSkillInfo('${id}')" onblur="scheduleHideSpiritSkillInfo('${id}')" aria-describedby="spirit-skill-tooltip-${id}" aria-label="${bloomT("msg_skill_info", { skill: skillName })}" aria-expanded="${openSpiritSkillInfo === id ? "true" : "false"}">${spiritSkillIcon(familiar.skillStyle)}</button><span id="spirit-skill-tooltip-${id}" class="spirit-skill-tooltip" role="tooltip" popover="manual" onpointerenter="keepSpiritSkillInfoOpen()" onpointerleave="scheduleHideSpiritSkillInfo('${id}')"><strong>${skillName} · Lv. ${familiar.skillLevel}</strong><span>${skillDescription}</span><small>${skillPowerSummary(familiar.skillId, familiar.skillPower)}</small><small>${bloomT("msg_skill_cost", { cost: familiar.skillCost })} · ${bloomT("msg_skill_cooldown", { turns: familiar.skillCooldownMax })}</small></span></span><button type="button" onclick="upgradeSpiritSkill('${id}')" ${fantasy.battle || familiar.skillLevel >= 20 || fantasy.creatures[id] - 1 < skillCost ? "disabled" : ""}>${familiar.skillLevel >= 20 ? bloomT("msg_skill_max") : bloomT("msg_skill_upgrade", { count: skillCost })}</button></div>
      <div class="spirit-attribute-allocation"><span>${bloomT("msg_attribute_points")}: ${freePoints}</span><div><button type="button" onclick="allocateSpiritAttribute('${id}','hp')" ${fantasy.battle || freePoints < 1 ? "disabled" : ""}>${bloomT("msg_attribute_hp")} +</button><button type="button" onclick="allocateSpiritAttribute('${id}','attack')" ${fantasy.battle || freePoints < 1 ? "disabled" : ""}>${bloomT("msg_attribute_attack")} +</button><button type="button" onclick="allocateSpiritAttribute('${id}','defense')" ${fantasy.battle || freePoints < 1 ? "disabled" : ""}>${bloomT("msg_attribute_defense")} +</button></div></div></article>`;
              })
              .join("")
        : `<p class="spirit-empty">${bloomT("msg_collection_empty")}</p>`;
    const battlePanel = `<button type="button" class="spirit-primary-btn" onclick="startSpiritBattle()" ${fantasy.party.length === 0 ? "disabled" : ""}>${bloomT("msg_battle_start")}</button>`;
    const buffNote = fantasy.buff
        ? `<p class="spirit-buff-note">🍲 ${bloomT("msg_buff_ready", { plant: translateBloomText(PLANTS[fantasy.buff.plant]?.name || fantasy.buff.plant), attack: fantasy.buff.attack, heal: fantasy.buff.heal })}</p>`
        : `<p class="spirit-buff-note">🍲 ${bloomT("msg_buff_hint")}</p>`;
    root.innerHTML = `<div class="spirit-summary"><span>${bloomT("msg_hunts")}: ${fantasy.hunts}</span><span>${bloomT("msg_battles_won")}: ${fantasy.wins}</span><span>✨ ${bloomT("msg_essence")}: ${fantasy.essence}</span></div>
    <button type="button" class="spirit-hunt-btn" onclick="huntSpirit()" ${cooldown > 0 || fantasy.battle ? "disabled" : ""}>${fantasy.battle ? bloomT("msg_hunt_battle_lock") : cooldown > 0 ? bloomT("msg_hunt_cooldown", { seconds: secondsLeft }) : bloomT("msg_explore_hunt")}</button>
    <div class="spirit-section-heading"><strong>${bloomT("msg_party")}</strong><span>${fantasy.party.length}/3 · ${bloomT("msg_power")}: ${partyPower}</span></div><div class="spirit-collection">${partyCards}</div>
    <details class="fantasy-codex" ${fantasyCodexOpen ? "open" : ""} ontoggle="setFantasyCodexOpen(this.open)"><summary>${bloomT("msg_codex_open")}</summary>${renderFantasyCodex()}</details>
    ${buffNote}<div class="spirit-section-heading"><strong>${bloomT("msg_boss_gate")}</strong><span>${bloomT("msg_boss_progress", { wins: fantasy.wins })}</span></div>${battlePanel}`;
}

function setFantasyCodexOpen(isOpen) {
    fantasyCodexOpen = Boolean(isOpen);
}

function selectFantasyCodexCategory(category) {
    if (!["spirits", "minions", "bosses"].includes(category)) return;
    fantasyCodexCategory = category;
    document.querySelectorAll("[data-codex-tab]").forEach((button) => {
        const selected = button.dataset.codexTab === category;
        button.classList.toggle("is-selected", selected);
        button.setAttribute("aria-selected", selected ? "true" : "false");
    });
    document.querySelectorAll("[data-codex-panel]").forEach((panel) => {
        panel.hidden = panel.dataset.codexPanel !== category;
    });
}

function fantasyCodexPortrait(kind, id, sprite) {
    if (kind === "boss")
        return `<span class="fantasy-codex-portrait fantasy-codex-boss battle-boss-sprite" data-boss="${id}"><i class="boss-art" aria-hidden="true"></i></span>`;
    if (kind === "minion") {
        const spriteClass = sprite.startsWith("asset_")
            ? `enemy-${sprite.replace("_", "-")}`
            : `spirit-${sprite}`;
        return `<span class="fantasy-codex-portrait arena-enemy-sprite ${spriteClass}"><i class="sprite-art" aria-hidden="true"></i></span>`;
    }
    return `<span class="fantasy-codex-portrait spirit-card-portrait spirit-${id}"><i class="sprite-art" aria-hidden="true"></i></span>`;
}

function renderFantasyCodexEntry({
    id,
    kind,
    sprite,
    name,
    category,
    level,
    hp,
    attack,
    defense,
    attackStyle,
    skill,
    skillPower,
    skillLevel = 1,
    attributePoints = 0,
}) {
    const defenseValue =
        defense === null ? bloomT("msg_codex_not_applicable") : defense;
    return `<details class="fantasy-codex-entry"><summary><span class="fantasy-codex-creature">${fantasyCodexPortrait(kind, id, sprite)}</span><span class="fantasy-codex-name"><strong>${name}</strong><small>${category} · ${bloomT("msg_codex_max_level", { level })}</small></span><span class="fantasy-codex-expand" aria-hidden="true">+</span><span class="fantasy-codex-stats"><span>${bloomT("msg_codex_hp")} <b>${hp}</b></span><span>${bloomT("msg_codex_attack")} <b>${attack}</b></span><span>${bloomT("msg_codex_defense")} <b>${defenseValue}</b></span><span>${bloomT("msg_codex_mp")} <b>60</b></span>${attributePoints ? `<span class="codex-attribute-points">${bloomT("msg_codex_attribute_points")} <b>${attributePoints}</b></span>` : ""}</span></summary><div class="fantasy-codex-details"><p class="fantasy-codex-type"><b>${bloomT("msg_codex_attack_type")}:</b> ${bloomT(`msg_codex_type_${attackStyle}`)}</p><div class="fantasy-codex-skill"><strong>${bloomT("msg_codex_skill")}: ${bloomT(`msg_skill_${skill.id}`)} · Lv. ${skillLevel}</strong><small>${bloomT("msg_codex_type_label")}: ${bloomT(`msg_codex_type_${skill.style}`)}</small><small>${skillPowerSummary(skill.id, skillPower)} · ${bloomT("msg_skill_cost", { cost: skill.cost })} · ${bloomT("msg_skill_cooldown", { turns: skill.cooldown })}</small><p>${bloomT(`msg_skill_desc_${skill.id}`)}</p></div></div></details>`;
}

function renderFantasyCodex() {
    const maxSkillLevel = 20;
    const maxSpiritLevel = 100;
    const bossMaximumWins = SPIRIT_BOSSES.map((boss, index) =>
        index === 0 ? 2 : index === 1 ? 7 : (100 - boss.level) * 3,
    );
    const maxEnemyLevel = Math.max(
        ...SPIRIT_BOSSES.map(
            (boss, index) =>
                boss.level + Math.floor(bossMaximumWins[index] / 3) - 2,
        ),
    );
    const spiritEntries = FAMILIAR_IDS.map((id) => {
        const stats = BloomBattle.spiritProgression(
            FAMILIARS[id],
            maxSpiritLevel,
            { hp: 0, attack: 0, defense: 0 },
            SPIRIT_SKILLS[id],
            maxSkillLevel,
        );
        return renderFantasyCodexEntry({
            id,
            kind: "spirit",
            name: bloomT(`msg_spirit_${id}`),
            category: bloomT("msg_codex_spirits"),
            level: maxSpiritLevel,
            hp: stats.hp,
            attack: stats.attack,
            defense: stats.defense,
            attackStyle: FAMILIARS[id].style,
            skill: SPIRIT_SKILLS[id],
            skillPower: stats.skillPower,
            skillLevel: maxSkillLevel,
            attributePoints: maxSpiritLevel - 1,
        });
    }).join("");
    const enemyEntries = SPIRIT_ENEMIES.map((enemy) => {
        const skill = ENEMY_SKILLS[enemy.id];
        const levelsAboveBase = maxEnemyLevel - 1;
        const skillLevel = Math.min(5, 1 + Math.floor(levelsAboveBase / 4));
        return renderFantasyCodexEntry({
            id: enemy.id,
            kind: "minion",
            sprite: enemy.sprite,
            name: bloomT(`msg_${enemy.id}`),
            category: bloomT("msg_codex_minions"),
            level: maxEnemyLevel,
            hp: enemy.hp + levelsAboveBase * 6,
            attack: enemy.attack + Math.floor(levelsAboveBase * 0.8),
            defense: enemy.defense + Math.floor(levelsAboveBase / 3),
            attackStyle: enemy.style,
            skill,
            skillPower: skill.power + (skillLevel - 1) * 12,
            skillLevel,
        });
    }).join("");
    const bossEntries = SPIRIT_BOSSES.map((boss) => {
        const skill = {
            id: boss.skillId,
            kind: boss.skillKind,
            style: boss.skillStyle,
            power: boss.skillPower,
            cost: boss.skillCost,
            cooldown: boss.skillCooldownMax,
        };
        const bossIndex = SPIRIT_BOSSES.indexOf(boss);
        const winsAtMaxLevel = bossMaximumWins[bossIndex];
        const maxBossLevel = Math.min(
            100,
            boss.level + Math.floor(winsAtMaxLevel / 3),
        );
        const skillLevel = Math.min(5, 1 + Math.floor((maxBossLevel - 1) / 5));
        return renderFantasyCodexEntry({
            id: boss.id,
            kind: "boss",
            name: bloomT(`msg_boss_${boss.id}`),
            category: bloomT("msg_codex_bosses"),
            level: maxBossLevel,
            hp: boss.hp + Math.min(180, winsAtMaxLevel * 10),
            attack: boss.attack + Math.floor(winsAtMaxLevel / 2),
            defense: null,
            attackStyle: "boss",
            skill,
            skillPower: boss.skillPower + (skillLevel - 1) * 15,
            skillLevel,
        });
    }).join("");
    const categories = [
        {
            id: "spirits",
            label: "msg_codex_spirits",
            count: FAMILIAR_IDS.length,
            entries: spiritEntries,
        },
        {
            id: "minions",
            label: "msg_codex_minions",
            count: SPIRIT_ENEMIES.length,
            entries: enemyEntries,
        },
        {
            id: "bosses",
            label: "msg_codex_bosses",
            count: SPIRIT_BOSSES.length,
            entries: bossEntries,
        },
    ];
    const tabs = categories
        .map(
            (category) =>
                `<button type="button" id="codex-tab-${category.id}" class="fantasy-codex-tab ${fantasyCodexCategory === category.id ? "is-selected" : ""}" role="tab" data-codex-tab="${category.id}" aria-selected="${fantasyCodexCategory === category.id ? "true" : "false"}" onclick="selectFantasyCodexCategory('${category.id}')">${bloomT(`msg_${category.label}`)} <span>${category.count}</span></button>`,
        )
        .join("");
    const panels = categories
        .map(
            (category) =>
                `<section class="fantasy-codex-panel" role="tabpanel" aria-labelledby="codex-tab-${category.id}" data-codex-panel="${category.id}" ${fantasyCodexCategory === category.id ? "" : "hidden"}><div class="fantasy-codex-grid">${category.entries}</div></section>`,
        )
        .join("");
    return `<div class="fantasy-codex-content"><h3>${bloomT("msg_codex_title")}</h3><div class="fantasy-codex-tabs" role="tablist" aria-label="${bloomT("msg_codex_open")}">${tabs}</div>${panels}</div>`;
}
function huntSpirit() {
    if (state.fantasy.battle) return;
    const now = Date.now();
    const cooldown = SPIRIT_HUNT_COOLDOWN_MS - (now - state.fantasy.lastHuntAt);
    if (cooldown > 0) {
        showToast(
            bloomT("msg_hunt_cooldown", {
                seconds: Math.ceil(cooldown / 1000),
            }),
        );
        return;
    }
    state.fantasy.lastHuntAt = now;
    state.fantasy.hunts++;
    if (Math.random() < 0.78) {
        const rarity = rollRarityFromOdds({
            common: 58,
            rare: 27,
            epic: 12,
            legendary: 3,
        });
        const candidates = FAMILIAR_IDS.filter(
            (id) => FAMILIARS[id].rarity === rarity,
        );
        const id = candidates[Math.floor(Math.random() * candidates.length)];
        const isNew = !state.fantasy.creatures[id];
        const essence = { common: 1, rare: 2, epic: 4, legendary: 7 }[rarity];
        state.fantasy.creatures[id] = (state.fantasy.creatures[id] || 0) + 1;
        if (isNew && state.fantasy.party.length < 3)
            state.fantasy.party.push(id);
        if (!isNew) state.fantasy.essence += essence;
        showToast(
            bloomT(isNew ? "msg_hunt_found" : "msg_hunt_duplicate", {
                emoji: FAMILIARS[id].emoji,
                spirit: bloomT(`msg_spirit_${id}`),
                rarity: bloomT(`msg_rarity_${rarity}`),
                essence,
            }),
        );
    } else {
        const coins = randInt(15, 40);
        addCoins(coins);
        showToast(bloomT("msg_hunt_coins", { coins }));
    }
    saveState();
    renderCoins();
    renderSpiritGrove();
}
function toggleSpiritParty(id) {
    if (state.fantasy.battle) return;
    if (!state.fantasy.creatures[id]) return;
    const index = state.fantasy.party.indexOf(id);
    if (index >= 0) state.fantasy.party.splice(index, 1);
    else if (state.fantasy.party.length < 3) state.fantasy.party.push(id);
    else {
        showToast(bloomT("msg_party_full"));
        return;
    }
    saveState();
    renderSpiritGrove();
}
function trainSpirit(id) {
    if (state.fantasy.battle || !state.fantasy.creatures[id]) return;
    const stats = familiarStats(id);
    const cost = stats.level * 3;
    if (stats.level >= 100 || state.fantasy.essence < cost) return;
    state.fantasy.essence -= cost;
    state.fantasy.levels[id] = stats.level + 1;
    saveState();
    renderSpiritGrove();
    showToast(
        bloomT("msg_trained", {
            spirit: bloomT(`msg_spirit_${id}`),
            level: stats.level + 1,
        }),
    );
}
function allocateSpiritAttribute(id, attribute) {
    if (
        state.fantasy.battle ||
        !FAMILIARS[id] ||
        !["hp", "attack", "defense"].includes(attribute) ||
        availableSpiritAttributePoints(id) < 1
    )
        return;
    const root = document.getElementById("spirit-grove-content");
    const collectionScrollTop =
        root?.querySelector(".spirit-collection")?.scrollTop || 0;
    const popup = root?.closest(".spirit-grove-popup");
    const popupScrollTop = popup?.scrollTop || 0;
    state.fantasy.attributes[id] ||= { hp: 0, attack: 0, defense: 0 };
    state.fantasy.attributes[id][attribute] =
        (state.fantasy.attributes[id][attribute] || 0) + 1;
    saveState();
    renderSpiritGrove();
    requestAnimationFrame(() => {
        const updatedRoot = document.getElementById("spirit-grove-content");
        const collection = updatedRoot?.querySelector(".spirit-collection");
        const updatedPopup = updatedRoot?.closest(".spirit-grove-popup");
        if (collection) collection.scrollTop = collectionScrollTop;
        if (updatedPopup) updatedPopup.scrollTop = popupScrollTop;
    });
}
function showSpiritSkillInfo(id) {
    window.clearTimeout(spiritSkillTooltipTimer);
    if (openSpiritSkillInfo && openSpiritSkillInfo !== id)
        hideSpiritSkillInfo(openSpiritSkillInfo);
    const button = document.querySelector(
        `.spirit-skill-icon[onclick="toggleSpiritSkillInfo('${id}')"]`,
    );
    const tooltip = document.getElementById(`spirit-skill-tooltip-${id}`);
    if (!button || !tooltip) return;
    openSpiritSkillInfo = id;
    button.setAttribute("aria-expanded", "true");
    if (
        typeof tooltip.showPopover === "function" &&
        !tooltip.matches(":popover-open")
    )
        tooltip.showPopover();
    tooltip.classList.add("is-open");
    requestAnimationFrame(() => {
        const anchor = button.getBoundingClientRect();
        const width = tooltip.getBoundingClientRect().width;
        const left = Math.max(
            8,
            Math.min(window.innerWidth - width - 8, anchor.left),
        );
        const above = anchor.top - tooltip.offsetHeight - 8;
        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${above >= 8 ? above : Math.min(window.innerHeight - tooltip.offsetHeight - 8, anchor.bottom + 8)}px`;
    });
}
function hideSpiritSkillInfo(id) {
    const tooltip = document.getElementById(`spirit-skill-tooltip-${id}`);
    const button = document.querySelector(
        `.spirit-skill-icon[onclick="toggleSpiritSkillInfo('${id}')"]`,
    );
    if (tooltip?.matches(":popover-open")) tooltip.hidePopover();
    tooltip?.classList.remove("is-open");
    button?.setAttribute("aria-expanded", "false");
    if (openSpiritSkillInfo === id) openSpiritSkillInfo = null;
    if (pinnedSpiritSkillInfo === id) pinnedSpiritSkillInfo = null;
}
function scheduleHideSpiritSkillInfo(id) {
    if (pinnedSpiritSkillInfo === id) return;
    window.clearTimeout(spiritSkillTooltipTimer);
    spiritSkillTooltipTimer = window.setTimeout(
        () => hideSpiritSkillInfo(id),
        220,
    );
}
function keepSpiritSkillInfoOpen() {
    window.clearTimeout(spiritSkillTooltipTimer);
}
function toggleSpiritSkillInfo(id) {
    if (pinnedSpiritSkillInfo === id) hideSpiritSkillInfo(id);
    else {
        pinnedSpiritSkillInfo = id;
        showSpiritSkillInfo(id);
    }
}
function upgradeSpiritSkill(id) {
    if (state.fantasy.battle || !FAMILIARS[id]) return;
    const skillLevel = Math.min(
        20,
        Math.max(1, Number(state.fantasy.skillLevels[id]) || 1),
    );
    const duplicateCost = skillLevel;
    if (skillLevel >= 20 || state.fantasy.creatures[id] - 1 < duplicateCost)
        return;
    state.fantasy.creatures[id] -= duplicateCost;
    state.fantasy.skillLevels[id] = skillLevel + 1;
    saveState();
    renderSpiritGrove();
}
function startSpiritBattle() {
    const party = state.fantasy.party.filter(
        (id) => FAMILIARS[id] && state.fantasy.creatures[id] > 0,
    );
    if (!party.length || state.fantasy.battle) return;
    const boss =
        SPIRIT_BOSSES[
            state.fantasy.wins < 3 ? 0 : state.fantasy.wins < 8 ? 1 : 2
        ];
    const buff = state.fantasy.buff;
    const roster = party.map((id) => {
        const stats = familiarStats(id);
        return {
            id,
            ...stats,
            hp: stats.hp,
            maxHp: stats.hp,
            mp: 30,
            maxMp: 60,
            skillCooldown: 0,
        };
    });
    const baseHp = roster.reduce((sum, member) => sum + member.hp, 0);
    roster[0].hp += Math.floor((baseHp * (buff?.heal || 0)) / 100);
    roster[0].maxHp = roster[0].hp;
    const enemyLevel = Math.min(
        100,
        Math.max(
            1,
            boss.level + Math.floor(state.fantasy.wins / 3) - 2,
        ),
    );
    const enemyPool = [...SPIRIT_ENEMIES];
    const enemies = Array.from({ length: 2 }, () => {
        const [enemy] = enemyPool.splice(
            Math.floor(Math.random() * enemyPool.length),
            1,
        );
        const maxHp = enemy.hp + (enemyLevel - 1) * 6;
        const skill = ENEMY_SKILLS[enemy.id];
        const skillLevel = Math.min(5, 1 + Math.floor((enemyLevel - 1) / 4));
        return {
            id: enemy.id,
            sprite: enemy.sprite,
            style: enemy.style,
            level: enemyLevel,
            hp: maxHp,
            maxHp,
            attack: enemy.attack + Math.floor((enemyLevel - 1) * 0.8),
            defense: enemy.defense + Math.floor((enemyLevel - 1) / 3),
            mp: 30,
            maxMp: 60,
            skillLevel,
            skillId: skill.id,
            skillKind: skill.kind,
            skillStyle: skill.style,
            skillPower: skill.power + (skillLevel - 1) * 12,
            skillCost: skill.cost,
            skillCooldownMax: skill.cooldown,
            skillCooldown: 0,
        };
    });
    const bossLevel = Math.min(
        100,
        boss.level + Math.floor(state.fantasy.wins / 3),
    );
    const bossSkillLevel = Math.min(5, 1 + Math.floor((bossLevel - 1) / 5));
    state.fantasy.battle = BloomBattle.create(
        {
            ...boss,
            mp: 30,
            maxMp: 60,
            skillPower: boss.skillPower + (bossSkillLevel - 1) * 15,
        },
        roster,
        buff?.attack || 0,
        state.fantasy.wins,
        enemies,
    );
    state.fantasy.buff = null;
    battlePaused = false;
    battleSpeed = 1;
    battleFleeRequested = false;
    saveState();
    renderSpiritGrove();
    showToast(
        bloomT("msg_battle_begins", { boss: bloomT(`msg_boss_${boss.id}`) }),
    );
    runBattleSequence(true);
}

function renderBattleArena(root, battle) {
    const boss = SPIRIT_BOSSES.find((item) => item.id === battle.boss);
    root.dataset.battleRendered = "true";
    root.innerHTML = `<section class="fantasy-arena ${battle.status !== "active" ? "is-finished" : ""}" aria-label="${bloomT(`msg_boss_${boss.id}`)}">
      <div class="arena-round-line" id="battle-round-line" aria-live="polite">${bloomT("msg_battle_round", { round: battle.round || 1 })}</div>
      <div class="arena-stage ${battle.status === "victory" ? "is-victory" : battle.status === "defeat" ? "is-defeat" : ""}" id="battle-arena-stage"><div class="arena-ground"></div><div class="arena-party">${battle.roster.map((member, index) => battleSpiritSprite(member, index, battle.roster.length)).join("")}</div>
      <div class="arena-enemies">${battle.enemies.map((enemy, index) => battleEnemySprite(enemy, index, battle.enemies.length)).join("")}</div>
      ${battleBossSprite(boss, battle)}
      <div class="battle-effects" id="battle-effects" aria-hidden="true"></div></div>
    <div class="arena-turn-line" id="battle-turn-line" aria-live="polite">${bloomT("msg_battle_turn", { name: bloomT(`msg_spirit_${battle.roster[0].id}`) })}</div>
    <div class="arena-controls">
      <div class="battle-speeds" aria-label="${bloomT("msg_battle_speed")}"><span>${bloomT("msg_battle_speed")}</span><button type="button" class="${battleSpeed === 1 ? "selected" : ""}" onclick="setBattleSpeed(1)">1×</button><button type="button" class="${battleSpeed === 2 ? "selected" : ""}" onclick="setBattleSpeed(2)">2×</button></div>
      <button type="button" class="battle-sound-toggle ${battleSoundMuted ? "is-muted" : ""}" onclick="toggleBattleSound()" aria-pressed="${battleSoundMuted ? "true" : "false"}" aria-label="${bloomT(battleSoundMuted ? "msg_battle_sound_off" : "msg_battle_sound_on")}">${battleSoundMuted ? "🔇" : "🔊"} ${bloomT(battleSoundMuted ? "msg_battle_sound_off" : "msg_battle_sound_on")}</button>
      ${battle.status === "active" ? `<button type="button" class="battle-flee" onclick="fleeSpiritBattle()">${bloomT("msg_battle_flee")}</button>` : ""}</div>
    <div class="battle-result" id="battle-result" ${battle.status === "active" ? "hidden" : ""}>${bloomT(battle.status === "victory" ? "msg_battle_victory" : "msg_battle_defeat")}<button type="button" onclick="leaveSpiritBattle()">${bloomT("msg_battle_close")}</button></div>
    <p class="battle-team-stats">${bloomT("msg_battle_stats", { attack: battle.attack + battle.attackBonus, defense: battle.defense })}</p></section>`;
    syncBattleUi(battle);
    scheduleBattleIdleMotion();
}

function stopBattleIdleMotion() {
    window.clearTimeout(battleIdleTimer);
    window.clearTimeout(battleIdleEndTimer);
    battleIdleTimer = null;
    battleIdleEndTimer = null;
    document
        .querySelectorAll(".battle-spirit.is-idle-trot")
        .forEach((spirit) => spirit.classList.remove("is-idle-trot"));
}

function scheduleBattleIdleMotion(delay = 1000 + Math.random() * 2200) {
    window.clearTimeout(battleIdleTimer);
    const battle = state.fantasy.battle;
    if (
        !battle ||
        battle.status !== "active" ||
        battlePaused ||
        document.hidden ||
        window.matchMedia?.("(prefers-reduced-motion: reduce)").matches ||
        !document.getElementById("battle-arena-stage")
    )
        return;
    battleIdleTimer = window.setTimeout(
        () => {
            battleIdleTimer = null;
            const current = state.fantasy.battle;
            if (
                !current ||
                current.status !== "active" ||
                battlePaused ||
                document.hidden
            )
                return;
            const candidates = [
                ...document.querySelectorAll(
                    ".arena-spirit-slot:not(.is-dead) .battle-spirit:not(.is-acting)",
                ),
            ];
            if (!candidates.length) {
                scheduleBattleIdleMotion();
                return;
            }
            const spirit =
                candidates[Math.floor(Math.random() * candidates.length)];
            spirit.classList.add("is-idle-trot");
            battleIdleEndTimer = window.setTimeout(() => {
                spirit.classList.remove("is-idle-trot");
                battleIdleEndTimer = null;
                scheduleBattleIdleMotion();
            }, 560);
        },
        Math.max(1000, delay),
    );
}

function battleBossSprite(boss, battle) {
    const percent = battle.maxBossHp
        ? Math.max(0, (battle.bossHp / battle.maxBossHp) * 100)
        : 0;
    const mpPercent = battle.maxBossMp
        ? (battle.bossMp / battle.maxBossMp) * 100
        : 0;
    return `<div class="arena-boss ${battle.status === "victory" ? "is-defeated" : ""}" data-battle-boss="true"><div class="arena-nameplate"><strong>${bloomT(`msg_boss_${boss.id}`)}</strong><span>Lv. ${battle.bossLevel}</span></div><div class="arena-health boss-health"><i id="battle-boss-hp" style="width:${percent}%"></i><span class="arena-health-label" id="battle-boss-hp-label">${battle.bossHp}/${battle.maxBossHp}</span></div><div class="arena-mana"><i data-boss-mp style="width:${mpPercent}%"></i><span class="arena-mana-label" data-battle-mp-label>${bloomT("msg_battle_mp")} ${battle.bossMp}/${battle.maxBossMp}</span></div>${battleSkillStatus("boss", null, { skillId: battle.bossSkillId, skillStyle: battle.bossSkillStyle, skillPower: battle.bossSkillPower, skillCost: battle.bossSkillCost, skillCooldown: battle.bossSkillCooldown, skillCooldownMax: battle.bossSkillCooldownMax })}<div class="battle-boss-sprite" data-boss="${boss.id}"><i class="boss-art" aria-hidden="true"></i></div></div>`;
}

function battleSkillStatus(side, index, unit) {
    const cooldown = Math.max(0, Number(unit.skillCooldown) || 0);
    const cooldownMax = Math.max(1, Number(unit.skillCooldownMax) || 1);
    const progress = Math.max(
        0,
        Math.min(100, ((cooldownMax - cooldown) / cooldownMax) * 100),
    );
    const skillName = bloomT(`msg_skill_${unit.skillId}`);
    const skillDescription = bloomT(`msg_skill_desc_${unit.skillId}`);
    const label = cooldown
        ? bloomT("msg_skill_cooldown_rounds", { rounds: cooldown })
        : "";
    const accessibleCooldown = label || bloomT("msg_skill_ready");
    const key = index ?? "boss";
    const tooltipId = `battle-skill-tooltip-${side}-${key}`;
    return `<div class="arena-skill-status skill-status-${unit.skillStyle || "magic"} ${cooldown ? "is-cooling" : "is-ready"}" data-${side}-skill-status="${key}" data-skill-id="${unit.skillId}" aria-label="${skillName} · ${accessibleCooldown}"><button type="button" class="arena-skill-icon" onclick="toggleBattleSkillInfo('${side}','${key}')" onpointerenter="showBattleSkillInfo('${side}','${key}')" onpointerleave="scheduleHideBattleSkillInfo('${side}','${key}')" onfocus="showBattleSkillInfo('${side}','${key}')" onblur="scheduleHideBattleSkillInfo('${side}','${key}')" aria-label="${bloomT("msg_skill_info", { skill: skillName })}" aria-describedby="${tooltipId}" aria-expanded="${openBattleSkillInfo === `${side}:${key}` ? "true" : "false"}">${spiritSkillIcon(unit.skillStyle || "magic")}</button><span class="arena-skill-progress"><i data-${side}-cooldown-fill="${key}" style="width:${progress}%"></i></span><small data-${side}-cooldown-label="${key}">${label}</small><span class="arena-skill-tooltip" id="${tooltipId}" role="tooltip" popover="manual" onpointerenter="keepBattleSkillInfoOpen()" onpointerleave="scheduleHideBattleSkillInfo('${side}','${key}')"><strong>${skillName}</strong><span>${skillDescription}</span><small>${skillPowerSummary(unit.skillId, unit.skillPower || 0)}</small><small>${bloomT("msg_skill_cost", { cost: unit.skillCost || 0 })} · ${bloomT("msg_skill_cooldown", { turns: cooldownMax })}</small></span></div>`;
}

function showBattleSkillInfo(side, key) {
    window.clearTimeout(battleSkillTooltipTimer);
    const infoKey = `${side}:${key}`;
    if (openBattleSkillInfo && openBattleSkillInfo !== infoKey) {
        const [previousSide, previousKey] = openBattleSkillInfo.split(":");
        hideBattleSkillInfo(previousSide, previousKey);
    }
    const status = document.querySelector(
        `[data-${side}-skill-status="${key}"]`,
    );
    const button = status?.querySelector(".arena-skill-icon");
    const tooltip = document.getElementById(
        `battle-skill-tooltip-${side}-${key}`,
    );
    if (!button || !tooltip) return;
    openBattleSkillInfo = infoKey;
    button.setAttribute("aria-expanded", "true");
    if (
        typeof tooltip.showPopover === "function" &&
        !tooltip.matches(":popover-open")
    )
        tooltip.showPopover();
    tooltip.classList.add("is-open");
    requestAnimationFrame(() => {
        const anchor = button.getBoundingClientRect();
        const width = tooltip.getBoundingClientRect().width;
        const left = Math.max(
            8,
            Math.min(window.innerWidth - width - 8, anchor.left),
        );
        const above = anchor.top - tooltip.offsetHeight - 8;
        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${above >= 8 ? above : Math.min(window.innerHeight - tooltip.offsetHeight - 8, anchor.bottom + 8)}px`;
    });
}
function hideBattleSkillInfo(side, key) {
    const status = document.querySelector(
        `[data-${side}-skill-status="${key}"]`,
    );
    const button = status?.querySelector(".arena-skill-icon");
    const tooltip = document.getElementById(
        `battle-skill-tooltip-${side}-${key}`,
    );
    if (tooltip?.matches(":popover-open")) tooltip.hidePopover();
    tooltip?.classList.remove("is-open");
    button?.setAttribute("aria-expanded", "false");
    if (openBattleSkillInfo === `${side}:${key}`) openBattleSkillInfo = null;
    if (pinnedBattleSkillInfo === `${side}:${key}`)
        pinnedBattleSkillInfo = null;
}
function scheduleHideBattleSkillInfo(side, key) {
    if (pinnedBattleSkillInfo === `${side}:${key}`) return;
    window.clearTimeout(battleSkillTooltipTimer);
    battleSkillTooltipTimer = window.setTimeout(
        () => hideBattleSkillInfo(side, key),
        220,
    );
}
function keepBattleSkillInfoOpen() {
    window.clearTimeout(battleSkillTooltipTimer);
}
function toggleBattleSkillInfo(side, key) {
    const infoKey = `${side}:${key}`;
    if (pinnedBattleSkillInfo === infoKey) hideBattleSkillInfo(side, key);
    else {
        pinnedBattleSkillInfo = infoKey;
        showBattleSkillInfo(side, key);
    }
}

function battleSpiritSprite(member, index, count) {
    const title = bloomT(`msg_spirit_${member.id}`);
    const percent = member.maxHp
        ? Math.max(0, (member.hp / member.maxHp) * 100)
        : 0;
    const mpPercent = member.maxMp ? (member.mp / member.maxMp) * 100 : 0;
    const formation =
        count === 1
            ? "front"
            : count === 2
              ? index === 0
                  ? "upper"
                  : "lower"
              : ["upper", "front", "lower"][index];
    return `<div class="arena-spirit-slot ${member.hp <= 0 ? "is-dead" : ""}" data-formation="${formation}" data-spirit-slot="${index}">
    <div class="arena-nameplate"><strong>${title}</strong><span>Lv. ${member.level || 1}</span></div>
    <div class="arena-health"><i data-spirit-hp="${index}" style="width:${percent}%"></i><span class="arena-health-label" data-spirit-hp-label="${index}">${member.hp}/${member.maxHp}</span></div>
    <div class="arena-mana"><i data-spirit-mp="${index}" style="width:${mpPercent}%"></i><span class="arena-mana-label" data-spirit-mp-label="${index}">${bloomT("msg_battle_mp")} ${member.mp}/${member.maxMp}</span></div>
    ${battleSkillStatus("spirit", index, member)}
    <div class="battle-spirit spirit-${member.id}" data-spirit="${index}" data-style="${member.style}" aria-label="${title}"><i class="sprite-shadow"></i><i class="sprite-art" aria-hidden="true"></i><i class="sprite-orb"></i></div>
  </div>`;
}

function battleEnemySprite(enemy, index, count) {
    const title = bloomT(`msg_${enemy.id}`);
    const percent = enemy.maxHp
        ? Math.max(0, (enemy.hp / enemy.maxHp) * 100)
        : 0;
    const mpPercent = enemy.maxMp ? (enemy.mp / enemy.maxMp) * 100 : 0;
    const formation = count === 1 || index === 0 ? "upper" : "lower";
    const assetClass = enemy.sprite.startsWith("asset_")
        ? `enemy-${enemy.sprite.replace("_", "-")}`
        : `spirit-${enemy.sprite}`;
    return `<div class="arena-enemy-slot ${enemy.hp <= 0 ? "is-dead" : ""}" data-enemy-formation="${formation}" data-enemy-slot="${index}">
    <div class="arena-nameplate"><strong>${title}</strong><span>Lv. ${enemy.level}</span></div>
    <div class="arena-health"><i data-enemy-hp="${index}" style="width:${percent}%"></i><span class="arena-health-label" data-enemy-hp-label="${index}">${enemy.hp}/${enemy.maxHp}</span></div>
    <div class="arena-mana"><i data-enemy-mp="${index}" style="width:${mpPercent}%"></i><span class="arena-mana-label" data-enemy-mp-label="${index}">${bloomT("msg_battle_mp")} ${enemy.mp}/${enemy.maxMp}</span></div>
    ${battleSkillStatus("enemy", index, enemy)}
    <div class="arena-enemy-sprite ${assetClass}" data-enemy="${index}" data-style="${enemy.style}" aria-label="${title}"><i class="sprite-art" aria-hidden="true"></i></div>
  </div>`;
}

function syncBattleUi(battle) {
    if (!battle) return;
    if (battle.status !== "active") stopBattleIdleMotion();
    const roundLabel = document.getElementById("battle-round-line");
    const displayedRound = Math.max(
        1,
        (Number(battle.round) || 1) -
            (battle.pendingAction?.type?.startsWith("boss-") ? 1 : 0),
    );
    if (roundLabel)
        roundLabel.textContent = bloomT("msg_battle_round", {
            round: displayedRound,
        });
    const bossBar = document.getElementById("battle-boss-hp");
    const bossLabel = document.getElementById("battle-boss-hp-label");
    const bossMpBar = document.querySelector("[data-boss-mp]");
    const bossMpLabel = document.querySelector(
        ".arena-boss [data-battle-mp-label]",
    );
    if (bossBar)
        bossBar.style.width = `${Math.max(0, (battle.bossHp / battle.maxBossHp) * 100)}%`;
    if (bossLabel)
        bossLabel.textContent = `${battle.bossHp}/${battle.maxBossHp}`;
    if (bossMpBar)
        bossMpBar.style.width = `${Math.max(0, (battle.bossMp / battle.maxBossMp) * 100)}%`;
    if (bossMpLabel)
        bossMpLabel.textContent = `${bloomT("msg_battle_mp")} ${battle.bossMp}/${battle.maxBossMp}`;
    syncBattleSkillStatus("boss", "boss", {
        skillCooldown: battle.bossSkillCooldown,
        skillCooldownMax: battle.bossSkillCooldownMax,
    });
    battle.roster.forEach((member, index) => {
        const bar = document.querySelector(`[data-spirit-hp="${index}"]`);
        const mpBar = document.querySelector(`[data-spirit-mp="${index}"]`);
        const slot = document.querySelector(`[data-spirit-slot="${index}"]`);
        const label = slot?.querySelector("[data-spirit-hp-label]");
        const mpLabel = slot?.querySelector("[data-spirit-mp-label]");
        if (bar)
            bar.style.width = `${member.maxHp ? Math.max(0, (member.hp / member.maxHp) * 100) : 0}%`;
        if (label) label.textContent = `${member.hp}/${member.maxHp}`;
        if (mpBar)
            mpBar.style.width = `${member.maxMp ? (member.mp / member.maxMp) * 100 : 0}%`;
        if (mpLabel)
            mpLabel.textContent = `${bloomT("msg_battle_mp")} ${member.mp}/${member.maxMp}`;
        syncBattleSkillStatus("spirit", index, member);
        slot?.classList.toggle("is-dead", member.hp <= 0);
    });
    battle.enemies.forEach((enemy, index) => {
        const slot = document.querySelector(`[data-enemy-slot="${index}"]`);
        const bar = document.querySelector(`[data-enemy-hp="${index}"]`);
        const mpBar = document.querySelector(`[data-enemy-mp="${index}"]`);
        const label = slot?.querySelector("[data-enemy-hp-label]");
        const mpLabel = slot?.querySelector("[data-enemy-mp-label]");
        if (bar)
            bar.style.width = `${enemy.maxHp ? Math.max(0, (enemy.hp / enemy.maxHp) * 100) : 0}%`;
        if (label) label.textContent = `${enemy.hp}/${enemy.maxHp}`;
        if (mpBar)
            mpBar.style.width = `${enemy.maxMp ? (enemy.mp / enemy.maxMp) * 100 : 0}%`;
        if (mpLabel)
            mpLabel.textContent = `${bloomT("msg_battle_mp")} ${enemy.mp}/${enemy.maxMp}`;
        syncBattleSkillStatus("enemy", index, enemy);
        slot?.classList.toggle("is-dead", enemy.hp <= 0);
    });
    const result = document.getElementById("battle-result");
    if (result && battle.status !== "active") result.hidden = false;
    document
        .querySelector(".arena-boss")
        ?.classList.toggle("is-defeated", battle.status === "victory");
    document
        .getElementById("battle-arena-stage")
        ?.classList.toggle("is-victory", battle.status === "victory");
    document
        .getElementById("battle-arena-stage")
        ?.classList.toggle("is-defeat", battle.status === "defeat");
}
function syncBattleSkillStatus(side, index, unit) {
    const key = index ?? "boss";
    const cooldown = Math.max(0, Number(unit.skillCooldown) || 0);
    const cooldownMax = Math.max(1, Number(unit.skillCooldownMax) || 1);
    const fill = document.querySelector(
        `[data-${side}-cooldown-fill="${key}"]`,
    );
    const label = document.querySelector(
        `[data-${side}-cooldown-label="${key}"]`,
    );
    if (fill)
        fill.style.width = `${Math.max(0, Math.min(100, ((cooldownMax - cooldown) / cooldownMax) * 100))}%`;
    const status = document.querySelector(
        `[data-${side}-skill-status="${key}"]`,
    );
    const cooldownText = cooldown
        ? bloomT("msg_skill_cooldown_rounds", { rounds: cooldown })
        : "";
    if (label) label.textContent = cooldownText;
    status?.classList.toggle("is-cooling", cooldown > 0);
    status?.classList.toggle("is-ready", cooldown === 0);
    if (status)
        status.setAttribute(
            "aria-label",
            `${bloomT(`msg_skill_${status.dataset.skillId}`)} · ${cooldownText || bloomT("msg_skill_ready")}`,
        );
}
function setBattleSpeed(speed) {
    battleSpeed = speed === 2 ? 2 : 1;
    document
        .querySelectorAll(".battle-speeds button")
        .forEach((button, index) =>
            button.classList.toggle("selected", index + 1 === battleSpeed),
        );
}
function pauseBattleAnimations() {
    stopBattleIdleMotion();
    battleAnimations.forEach((animation) => animation.pause());
}
function resumeBattleAnimations() {
    battleAnimations.forEach((animation) => animation.play());
    scheduleBattleIdleMotion();
}

function battleMotion(element, frames, duration) {
    const reduced = window.matchMedia?.(
        "(prefers-reduced-motion: reduce)",
    ).matches;
    const timing = Math.max(25, (reduced ? 35 : duration) / battleSpeed);
    if (!element?.animate)
        return new Promise((resolve) => window.setTimeout(resolve, timing));
    const animation = element.animate(frames, {
        duration: timing,
        easing: "ease-in-out",
        fill: "both",
    });
    if (battlePaused || document.hidden) animation.pause();
    battleAnimations.push(animation);
    return animation.finished
        .catch(() => {})
        .finally(() => {
            battleAnimations = battleAnimations.filter(
                (item) => item !== animation,
            );
        });
}

function showBattleDamage(target, damage, critical, healing = 0) {
    const effects = document.getElementById("battle-effects");
    if (!effects || !target) return;
    const number = document.createElement("span");
    number.className = `battle-damage ${critical ? "is-critical" : ""} ${healing ? "is-heal" : ""}`;
    number.textContent = bloomT(
        healing
            ? "msg_battle_heal"
            : critical
              ? "msg_battle_critical"
              : "msg_battle_hit",
        { damage: healing || damage },
    );
    target.append(number);
    return battleMotion(
        number,
        [
            { transform: "translateY(8px) scale(.8)", opacity: 0 },
            {
                transform: "translateY(-30px) scale(1.1)",
                opacity: 1,
                offset: 0.25,
            },
            { transform: "translateY(-60px) scale(1)", opacity: 0 },
        ],
        700,
    ).then(() => number.remove());
}

async function playBattleCharge(actor, style, isBossAction) {
    const charge = document.createElement("i");
    charge.className = `battle-charge charge-${style}${isBossAction ? " charge-boss" : ""}`;
    actor.append(charge);
    await battleMotion(
        charge,
        [
            {
                transform: "translate(-50%,-50%) scale(.45) rotate(-18deg)",
                opacity: 0,
            },
            {
                transform: "translate(-50%,-50%) scale(1.15) rotate(8deg)",
                opacity: 1,
            },
            {
                transform: "translate(-50%,-50%) scale(1.35) rotate(0)",
                opacity: 0.25,
            },
        ],
        isBossAction ? 560 : 390,
    );
    charge.remove();
}

async function playBattleProjectile(style, isSkill, isEnemyAction) {
    const effects = document.getElementById("battle-effects");
    if (!effects) return;
    const projectile = document.createElement("i");
    projectile.className = `battle-projectile projectile-${style}${isSkill ? " is-skill-projectile" : ""}${isEnemyAction ? " from-enemy" : ""}`;
    effects.append(projectile);
    const direction = isEnemyAction ? -1 : 1;
    await battleMotion(
        projectile,
        [
            { transform: "translate(0,0) scale(.45)", opacity: 0 },
            {
                transform: `translate(${88 * direction}px,-14px) scale(${isSkill ? 1.35 : 0.9})`,
                opacity: 1,
                offset: 0.65,
            },
            {
                transform: `translate(${130 * direction}px,-20px) scale(.2)`,
                opacity: 0,
            },
        ],
        isSkill ? 640 : 430,
    );
    projectile.remove();
}

async function playBattleSlash(target, isSkill) {
    const strikes = isSkill ? 3 : 1;
    for (let index = 0; index < strikes; index++) {
        const slash = document.createElement("i");
        slash.className = `battle-slash${isSkill ? " is-skill-slash" : ""}`;
        target.append(slash);
        const angle = index % 2 ? 38 : -42;
        await battleMotion(
            slash,
            [
                { transform: `rotate(${angle}deg) scaleX(.08)`, opacity: 0 },
                { transform: `rotate(${angle}deg) scaleX(1)`, opacity: 1 },
                { transform: `rotate(${angle}deg) scaleX(.3)`, opacity: 0 },
            ],
            isSkill ? 150 : 230,
        );
        slash.remove();
    }
}

function spawnBattleSparks(target, style, isSkill, isHeal) {
    if (
        !target ||
        window.matchMedia?.("(prefers-reduced-motion: reduce)").matches
    )
        return;
    const count = isSkill || isHeal ? 10 : 6;
    const sparks = document.createElement("span");
    sparks.className = `battle-sparks spark-${isHeal ? "support" : style}${isSkill ? " is-skill-sparks" : ""}`;
    for (let i = 0; i < count; i++) {
        const spark = document.createElement("i");
        spark.className = "battle-spark";
        const angle = (Math.PI * 2 * i) / count + (i % 2 ? 0.2 : -0.15);
        const radius = (isSkill || isHeal ? 32 : 22) + (i % 3) * 6;
        spark.style.setProperty(
            "--spark-tx",
            `${Math.round(Math.cos(angle) * radius)}px`,
        );
        spark.style.setProperty(
            "--spark-ty",
            `${Math.round(Math.sin(angle) * radius)}px`,
        );
        sparks.append(spark);
    }
    target.append(sparks);
    battleMotion(
        sparks,
        [
            { opacity: 1, transform: "translate(-50%,-50%) scale(.45)" },
            { opacity: 0, transform: "translate(-50%,-50%) scale(1.15)" },
        ],
        isSkill || isHeal ? 440 : 300,
    ).then(() => sparks.remove());
}

async function playBattleImpact(target, style, isSkill, isHeal) {
    const impact = document.createElement("i");
    impact.className = `battle-impact impact-${style}${isSkill ? " is-skill-impact" : ""}${isHeal ? " is-heal-impact" : ""}`;
    target.append(impact);
    spawnBattleSparks(target, style, isSkill, isHeal);
    if (isSkill || isHeal) {
        const shockwave = document.createElement("i");
        shockwave.className = `battle-shockwave shockwave-${style}${isHeal ? " is-heal-shockwave" : ""}`;
        target.append(shockwave);
        battleMotion(
            shockwave,
            [
                {
                    transform: "translate(-50%,-50%) scale(.25)",
                    opacity: 0.9,
                },
                {
                    transform: "translate(-50%,-50%) scale(1.9)",
                    opacity: 0,
                },
            ],
            420,
        ).then(() => shockwave.remove());
    }
    await battleMotion(
        impact,
        [
            {
                transform: "translate(-50%,-50%) scale(.2) rotate(0)",
                opacity: 0,
            },
            {
                transform: `translate(-50%,-50%) scale(${isSkill ? 1.5 : 1}) rotate(45deg)`,
                opacity: 1,
            },
            {
                transform: "translate(-50%,-50%) scale(1.9) rotate(90deg)",
                opacity: 0,
            },
        ],
        isSkill ? 430 : 250,
    );
    impact.remove();
}

async function playBattleAction(action) {
    const isBossAction = action.type.startsWith("boss-");
    const isEnemyAction = action.type.startsWith("enemy-");
    const isSkill = action.type.endsWith("-skill");
    const actor = isBossAction
        ? document.querySelector("[data-battle-boss]")
        : isEnemyAction
          ? document.querySelector(`[data-enemy="${action.actorEnemyIndex}"]`)
          : document.querySelector(`[data-spirit="${action.actorIndex}"]`);
    const target =
        action.target === "boss"
            ? document.querySelector("[data-battle-boss]")
            : action.target === "enemy"
              ? document.querySelector(`[data-enemy="${action.enemyIndex}"]`)
              : document.querySelector(`[data-spirit="${action.targetIndex}"]`);
    const turn = document.getElementById("battle-turn-line");
    const actorName = isBossAction
        ? bloomT(`msg_boss_${state.fantasy.battle.boss}`)
        : isEnemyAction
          ? bloomT(
                `msg_${state.fantasy.battle.enemies[action.actorEnemyIndex].id}`,
            )
          : bloomT(
                `msg_spirit_${state.fantasy.battle.roster[action.actorIndex].id}`,
            );
    if (turn)
        turn.textContent = bloomT(
            isSkill ? "msg_battle_skill_turn" : "msg_battle_turn",
            {
                name: actorName,
                skill: isSkill ? bloomT(`msg_skill_${action.skillId}`) : "",
            },
        );
    if (!actor || !target) return;
    actor.classList.remove("is-idle-trot");
    actor.classList.add("is-acting");
    if (isSkill) actor.classList.add("is-skill");
    const style = action.style || "boss";
    const heavyHit = Boolean(isSkill || action.critical || action.damage >= 20);
    if (isSkill) {
        playBattleSound("skill-charge", { volume: 0.55 });
        await playBattleCharge(actor, style, isBossAction);
    }
    if (isBossAction) {
        await battleMotion(
            actor.querySelector(".battle-boss-sprite"),
            [
                { transform: "scale(1)" },
                {
                    transform: `scale(${isSkill ? 1.2 : 1.08}) translateX(-8px)`,
                },
                { transform: "scale(1)" },
            ],
            isSkill ? 620 : 420,
        );
    }
    if (action.heal) {
        playBattleSound("skill-heal", { volume: 0.65 });
        const support = document.createElement("i");
        support.className = "battle-support-wave";
        actor.append(support);
        const direction = isEnemyAction ? -1 : 1;
        await battleMotion(
            support,
            [
                { transform: "translateX(0) scale(.35)", opacity: 0 },
                {
                    transform: `translateX(${45 * direction}px) scale(1.15)`,
                    opacity: 1,
                    offset: 0.7,
                },
                {
                    transform: `translateX(${60 * direction}px) scale(1.5)`,
                    opacity: 0,
                },
            ],
            480,
        );
        support.remove();
        await playBattleImpact(target, "support", true, true);
    } else if (
        style === "magic" ||
        style === "ranged" ||
        style === "breath" ||
        style === "support"
    ) {
        if (!isBossAction && !isEnemyAction) {
            await battleMotion(
                actor,
                [
                    { transform: "translateX(0) scale(1)" },
                    {
                        transform: `translateX(${isSkill ? 14 : 7}px) scale(1.05)`,
                    },
                    { transform: "translateX(0) scale(1)" },
                ],
                isSkill ? 300 : 180,
            );
        }
        playBattleSound(
            BATTLE_SOUND_FILES[`attack-${style}`]
                ? `attack-${style}`
                : "attack-magic",
            { volume: 0.65, heavy: heavyHit },
        );
        await playBattleProjectile(
            style,
            isSkill,
            isEnemyAction || isBossAction,
        );
        playBattleSound("hit-impact", {
            volume: heavyHit ? 0.78 : 0.62,
            heavy: heavyHit,
        });
        await playBattleImpact(target, style, isSkill, false);
    } else if (style === "melee" || style === "boss") {
        const direction = isEnemyAction || isBossAction ? -1 : 1;
        playBattleSound("attack-melee", { volume: 0.65, heavy: heavyHit });
        await battleMotion(
            actor,
            [
                { transform: "translateX(0) scale(1)" },
                {
                    transform: `translateX(${(isSkill ? 70 : 52) * direction}px) scale(${isSkill ? 1.16 : 1.07})`,
                },
                {
                    transform: `translateX(${(isSkill ? 40 : 28) * direction}px) scale(1)`,
                },
            ],
            isSkill ? 440 : 320,
        );
        await playBattleSlash(target, isSkill);
        playBattleSound("hit-impact", {
            volume: heavyHit ? 0.78 : 0.62,
            heavy: heavyHit,
        });
        await playBattleImpact(target, style, isSkill, false);
    } else {
        playBattleSound("attack-magic", { volume: 0.65, heavy: heavyHit });
        await playBattleProjectile(
            style,
            isSkill,
            isEnemyAction || isBossAction,
        );
        playBattleSound("hit-impact", {
            volume: heavyHit ? 0.78 : 0.62,
            heavy: heavyHit,
        });
        await playBattleImpact(target, style, isSkill, false);
    }
    target.classList.add(action.heal ? "is-healed" : "is-hit");
    if (action.target === "boss" && action.damage >= 20)
        target.classList.add("is-heavy-hit");
    if (!action.heal)
        document
            .getElementById("battle-arena-stage")
            ?.classList.add(isSkill ? "is-skill-shaking" : "is-shaking");
    const damageAnimation =
        action.damage || action.heal
            ? showBattleDamage(
                  target,
                  action.damage,
                  action.critical,
                  action.heal,
              )
            : Promise.resolve();
    syncBattleUi(state.fantasy.battle);
    await battleMotion(
        target,
        [
            { filter: "brightness(1)" },
            { filter: "brightness(2.4)" },
            { filter: "brightness(1)" },
        ],
        260,
    );
    await damageAnimation;
    target.classList.remove("is-hit", "is-healed");
    target.classList.remove("is-heavy-hit");
    document
        .getElementById("battle-arena-stage")
        ?.classList.remove("is-shaking", "is-skill-shaking");
    actor.classList.remove("is-acting", "is-skill");
    const down =
        action.target === "boss"
            ? state.fantasy.battle.bossHp <= 0
            : action.target === "enemy"
              ? state.fantasy.battle.enemies[action.enemyIndex].hp <= 0
              : state.fantasy.battle.roster[action.targetIndex].hp <= 0;
    if (down) {
        target.classList.add("is-defeated");
        playBattleSound("unit-defeat", { volume: 0.72 });
    }
    await battleMotion(actor, [{ opacity: 1 }, { opacity: 1 }], 120);
}

function grantBattleOutcome(battle) {
    if (battle.rewardGranted || battle.status !== "victory") return;
    const boss = SPIRIT_BOSSES.find((item) => item.id === battle.boss);
    state.fantasy.wins++;
    state.fantasy.essence += boss.essence;
    addCoins(boss.coins);
    battle.rewardGranted = true;
    renderCoins();
    playBattleSound("battle-victory", { volume: 0.75 });
    showToast(
        bloomT("msg_battle_won", { coins: boss.coins, essence: boss.essence }),
    );
}

async function runBattleSequence(entrance = false) {
    const battle = state.fantasy.battle;
    if (
        !battle ||
        battleSequenceRunning ||
        battlePaused ||
        battle.status !== "active"
    )
        return;
    battleSequenceRunning = true;
    try {
        if (entrance) {
            playBattleSound("battle-start", { volume: 0.6 });
            await battleMotion(
                document.getElementById("battle-arena-stage"),
                [
                    { opacity: 0.3, transform: "scale(.97)" },
                    { opacity: 1, transform: "scale(1)" },
                ],
                500,
            );
        }
        while (
            state.fantasy.battle === battle &&
            !battlePaused &&
            battle.status === "active"
        ) {
            const boss = SPIRIT_BOSSES.find((item) => item.id === battle.boss);
            const action =
                battle.pendingAction || BloomBattle.resolveNext(battle, boss);
            if (!action) break;
            if (battle.status !== "active") grantBattleOutcome(battle);
            saveState();
            await playBattleAction(action);
            if (battleFleeRequested && state.fantasy.battle === battle) {
                BloomBattle.clearPending(battle, action.id);
                finishFleeFromBattle();
                break;
            }
            if (battlePaused || state.fantasy.battle !== battle) break;
            BloomBattle.clearPending(battle, action.id);
            syncBattleUi(battle);
            if (battle.status !== "active") {
                if (battle.status === "defeat") {
                    playBattleSound("battle-defeat", { volume: 0.72 });
                }
                const result = document.getElementById("battle-result");
                if (result) result.hidden = false;
                saveState();
                break;
            }
            saveState();
        }
    } finally {
        battleSequenceRunning = false;
    }
}

function leaveSpiritBattle() {
    stopBattleIdleMotion();
    stopBattleSounds();
    state.fantasy.battle = null;
    battlePaused = false;
    battleResumeAfterPause = false;
    battleFleeRequested = false;
    saveState();
    renderSpiritGrove();
}

function fleeSpiritBattle() {
    if (
        !state.fantasy.battle ||
        state.fantasy.battle.status !== "active" ||
        battleFleeRequested
    )
        return;
    battleFleeRequested = true;
    const button = document.querySelector(".battle-flee");
    if (button) button.disabled = true;
    if (!battleSequenceRunning) finishFleeFromBattle();
}

function finishFleeFromBattle() {
    battleFleeRequested = false;
    leaveSpiritBattle();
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

// ═══════════════════════════════════════════════════════════
//  v0.5 — QUESTS UI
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
// ═══════════════════════════════════════════════════════════
//  LEADERBOARD — seasonal and all-time scores from the database.
// ═══════════════════════════════════════════════════════════
let SEASON_REWARDS = [
    { coins: 500, crates: 1 }, // 🥇
    { coins: 250, crates: 0 }, // 🥈
    { coins: 120, crates: 0 }, // 🥉
];
let SEASON_PARTICIPATION_REWARD = 30; // if not ranked in top-3, but played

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
