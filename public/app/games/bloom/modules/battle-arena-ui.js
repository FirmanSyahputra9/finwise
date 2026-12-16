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
