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

