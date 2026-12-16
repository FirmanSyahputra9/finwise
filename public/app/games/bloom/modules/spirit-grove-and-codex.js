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
