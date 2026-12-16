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
