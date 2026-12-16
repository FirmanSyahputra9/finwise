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
