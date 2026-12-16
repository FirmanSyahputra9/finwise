function freshField() {
    return { plots: Array(9).fill(null), level: 0, unlocked: true };
}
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
