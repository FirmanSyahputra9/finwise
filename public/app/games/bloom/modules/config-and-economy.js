// ⚠️ Server (real, with all players) leaderboard — next step,
// when you are ready. While leaderboard works locally: season + global
// are calculated from your own coins and compared with demo-rivals.

// ═══════════════════════════════════════════════════════════
//  CONSTANTS & PLANT DATA
// ═══════════════════════════════════════════════════════════
let SHOP_REFRESH_MS = 600_000; // 10 minutes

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
// ═══════════════════════════════════════════════════════════
//  v0.5 — PRISMATIC CRATE (event)
// ═══════════════════════════════════════════════════════════
let PRISMATIC_CRATE_KEY_COST = 5;
let AUTO_SELLER_PRICE = 250;
// ═══════════════════════════════════════════════════════════
//  STATE
// ═══════════════════════════════════════════════════════════
let SEASON_LENGTH_MS = 24 * 3600 * 1000; // season resets daily
// ═══════════════════════════════════════════════════════════
//  LEADERBOARD — seasonal and all-time scores from the database.
// ═══════════════════════════════════════════════════════════
let SEASON_REWARDS = [
    { coins: 500, crates: 1 }, // 🥇
    { coins: 250, crates: 0 }, // 🥈
    { coins: 120, crates: 0 }, // 🥉
];
let SEASON_PARTICIPATION_REWARD = 30; // if not ranked in top-3, but played

