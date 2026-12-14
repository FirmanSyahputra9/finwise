(function (root, factory) {
  const battle = factory();
  if (typeof module === 'object' && module.exports) module.exports = battle;
  if (root) root.BloomBattle = battle;
})(typeof window === 'undefined' ? null : window, function () {
  'use strict';

  function create(boss, roster, attackBonus, wins, enemies = []) {
    const members = roster.map(member => ({ ...member, level:member.level || 1, hp:member.hp, maxHp:member.maxHp || member.hp, maxMp:member.maxMp || 60, mp:member.mp ?? 30, skillCooldown:member.skillCooldown || 0 }));
    const opponents = enemies.slice(0, 2).map(enemy => ({ ...enemy, hp:enemy.hp, maxHp:enemy.maxHp || enemy.hp, maxMp:enemy.maxMp || 60, mp:enemy.mp ?? 30, skillCooldown:enemy.skillCooldown || 0 }));
    const maxHp = members.reduce((sum, member) => sum + member.maxHp, 0);
    const bossLevel = Math.min(100, (boss.level || 1) + Math.floor(wins / 3));
    return {
      boss: boss.id, bossLevel, bossAttack:boss.attack + Math.floor(wins / 2),
      bossSkillId:boss.skillId, bossSkillKind:boss.skillKind || 'damage', bossSkillStyle:boss.skillStyle || 'boss',
      bossSkillPower:boss.skillPower || 180, bossSkillCost:boss.skillCost || 36,
      bossSkillCooldownMax:boss.skillCooldownMax || 1, bossSkillCooldown:0,
      bossMp:boss.mp ?? 30, maxBossMp:boss.maxMp || 60,
      hp: maxHp, maxHp, bossHp: boss.hp + Math.min(180, wins * 10),
      maxBossHp: boss.hp + Math.min(180, wins * 10), enemies:opponents,
      attack: members.reduce((sum, member) => sum + member.attack, 0),
      defense: members.reduce((sum, member) => sum + member.defense, 0),
      attackBonus, roster: members, partyCount: members.length, phase: 'player',
      nextPartyIndex: 0, nextEnemyIndex:0, bossTargetIndex: 0, round: 1, actionSequence: 0,
      pendingAction: null, status: 'active', rewardGranted: false,
    };
  }

  function spiritProgression(base, level, attributes, skill, skillLevel) {
    const hpBonus = (attributes.hp || 0) * 10;
    const attackBonus = (attributes.attack || 0) * 2;
    const defenseBonus = attributes.defense || 0;
    return {
      level, skillLevel,
      hp:base.hp + (level - 1) * 6 + hpBonus,
      attack:base.attack + (level - 1) * 2 + attackBonus,
      defense:base.defense + Math.floor((level - 1) / 3) + defenseBonus,
      attributeBonuses:{ hp:hpBonus, attack:attackBonus, defense:defenseBonus },
      skillId:skill.id, skillKind:skill.kind, skillStyle:skill.style,
      skillPower:skill.power + (skillLevel - 1) * 15, skillCost:skill.cost,
      skillCooldownMax:skill.cooldown,
    };
  }

  function totalHp(battle) {
    return battle.roster.reduce((sum, member) => sum + member.hp, 0);
  }

  function skillFor(unit) {
    if (!unit.skillId || unit.skillCooldown > 0 || unit.mp < unit.skillCost) {
      if (unit.skillCooldown > 0) unit.skillCooldown--;
      return null;
    }
    unit.mp -= unit.skillCost;
    unit.skillCooldown = unit.skillCooldownMax;
    return { id:unit.skillId, kind:unit.skillKind || 'damage', style:unit.skillStyle || unit.style, power:unit.skillPower || 150 };
  }

  function healingTarget(units) {
    return units.map((unit, index) => ({ unit, index })).filter(item => item.unit.hp > 0 && item.unit.hp < item.unit.maxHp)
      .sort((a, b) => a.unit.hp / a.unit.maxHp - b.unit.hp / b.unit.maxHp)[0] || null;
  }

  function restoreMp(battle) {
    for (const unit of [...battle.roster, ...battle.enemies]) {
      if (unit.hp > 0) unit.mp = Math.min(unit.maxMp, unit.mp + 16);
    }
    if (battle.bossHp > 0) battle.bossMp = Math.min(battle.maxBossMp, battle.bossMp + 16);
  }

  function resolveNext(battle, boss) {
    if (!battle || battle.status !== 'active' || battle.pendingAction) return null;

    if (battle.phase === 'player') {
      while (battle.nextPartyIndex < battle.roster.length && battle.roster[battle.nextPartyIndex].hp <= 0) {
        battle.nextPartyIndex++;
      }
      if (battle.nextPartyIndex < battle.roster.length) {
        const actorIndex = battle.nextPartyIndex++;
        const actor = battle.roster[actorIndex];
        let skill = skillFor(actor);
        const healTarget = skill?.kind === 'heal' ? healingTarget(battle.roster) : null;
        if (skill?.kind === 'heal' && !healTarget) {
          actor.mp = Math.min(actor.maxMp, actor.mp + actor.skillCost);
          actor.skillCooldown = 0;
          skill = null;
        }
        const bonus = battle.attackBonus;
        const damage = skill && skill.kind === 'damage' ? Math.max(1, Math.floor((actor.attack + bonus) * skill.power / 100)) : actor.attack + bonus;
        if (skill?.kind !== 'heal') battle.attackBonus = 0;
        let enemyIndex = battle.enemies.findIndex(enemy => enemy.hp > 0);
        let target = enemyIndex >= 0 ? 'enemy' : 'boss';
        let targetIndex = null;
        let heal = 0;
        if (skill?.kind === 'heal') {
          target = 'spirit'; targetIndex = healTarget.index;
          heal = Math.min(healTarget.unit.maxHp - healTarget.unit.hp, Math.max(1, Math.floor(healTarget.unit.maxHp * skill.power / 100)));
          healTarget.unit.hp += heal;
        } else if (target === 'enemy') battle.enemies[enemyIndex].hp = Math.max(0, battle.enemies[enemyIndex].hp - damage);
        else battle.bossHp = Math.max(0, battle.bossHp - damage);
        if (battle.bossHp === 0) battle.status = 'victory';
        else if (battle.nextPartyIndex >= battle.roster.length) battle.phase = battle.enemies.some(enemy => enemy.hp > 0) ? 'enemy' : 'boss';
        return setPending(battle, {
          type:skill ? 'player-skill' : 'player-attack', actorIndex, target, enemyIndex:target === 'enemy' ? enemyIndex : null, targetIndex, damage, heal,
          skillId:skill?.id || null, style:skill?.style || actor.style, critical:false, outcome:battle.status === 'victory' ? 'victory' : null,
        });
      }
      battle.phase = battle.enemies.some(enemy => enemy.hp > 0) ? 'enemy' : 'boss';
    }

    if (battle.phase === 'enemy') {
      while (battle.nextEnemyIndex < battle.enemies.length && battle.enemies[battle.nextEnemyIndex].hp <= 0) battle.nextEnemyIndex++;
      if (battle.nextEnemyIndex < battle.enemies.length) {
        const actorEnemyIndex = battle.nextEnemyIndex++;
        const actor = battle.enemies[actorEnemyIndex];
        let skill = skillFor(actor);
        const healTarget = skill?.kind === 'heal' ? healingTarget(battle.enemies) : null;
        if (skill?.kind === 'heal' && !healTarget) {
          actor.mp = Math.min(actor.maxMp, actor.mp + actor.skillCost);
          actor.skillCooldown = 0;
          skill = null;
        }
        const living = battle.roster.map((member, index) => ({ member, index })).filter(item => item.member.hp > 0);
        if (!living.length) {
          battle.status = 'defeat';
          return setPending(battle, { type:'defeat', target:null, damage:0, outcome:'defeat' });
        }
        const target = living.find(item => item.index >= battle.bossTargetIndex) || living[0];
        const damage = skill?.kind === 'damage'
          ? Math.max(3, Math.floor(actor.attack * skill.power / 100) - Math.floor(battle.defense / Math.max(1, battle.partyCount)))
          : Math.max(3, actor.attack - Math.floor(battle.defense / Math.max(1, battle.partyCount)));
        let heal = 0;
        let targetSide = 'spirit';
        let targetIndex = target.index;
        if (skill?.kind === 'heal') {
          targetIndex = healTarget.index; targetSide = 'enemy';
          heal = Math.min(healTarget.unit.maxHp - healTarget.unit.hp, Math.max(1, Math.floor(healTarget.unit.maxHp * skill.power / 100)));
          healTarget.unit.hp += heal;
        } else target.member.hp = Math.max(0, target.member.hp - damage);
        battle.hp = totalHp(battle);
        if (targetSide === 'spirit') battle.bossTargetIndex = target.index + 1;
        if (battle.roster.every(member => member.hp <= 0)) battle.status = 'defeat';
        else if (battle.nextEnemyIndex >= battle.enemies.length) battle.phase = 'boss';
        return setPending(battle, {
          type:skill ? 'enemy-skill' : 'enemy-attack', actorEnemyIndex, target:targetSide, enemyIndex:targetSide === 'enemy' ? targetIndex : null,
          targetIndex:targetSide === 'spirit' ? target.index : null, damage, heal,
          skillId:skill?.id || null, style:skill?.style || actor.style, critical:false,
          outcome:battle.status === 'defeat' ? 'defeat' : null,
        });
      }
      battle.phase = 'boss';
    }

    if (battle.phase === 'boss' && battle.bossHp > 0) {
      const living = battle.roster.map((member, index) => ({ member, index })).filter(item => item.member.hp > 0);
      if (!living.length) {
        battle.status = 'defeat';
        return setPending(battle, { type: 'defeat', target: null, damage: 0, outcome: 'defeat' });
      }
      const target = living.find(item => item.index >= battle.bossTargetIndex) || living[0];
      const bossActor = {
        skillId:battle.bossSkillId, skillKind:battle.bossSkillKind, skillStyle:battle.bossSkillStyle,
        skillPower:battle.bossSkillPower, skillCost:battle.bossSkillCost,
        skillCooldownMax:battle.bossSkillCooldownMax, skillCooldown:battle.bossSkillCooldown,
        mp:battle.bossMp, maxMp:battle.maxBossMp,
      };
      const skill = skillFor(bossActor);
      battle.bossMp = bossActor.mp;
      battle.bossSkillCooldown = bossActor.skillCooldown;
      const damage = Math.max(3, skill
        ? Math.floor((battle.bossAttack || boss.attack) * skill.power / 100) - Math.floor(battle.defense / Math.max(1, battle.partyCount))
        : (battle.bossAttack || boss.attack) - Math.floor(battle.defense / Math.max(1, battle.partyCount)));
      target.member.hp = Math.max(0, target.member.hp - damage);
      battle.hp = totalHp(battle);
      battle.bossTargetIndex = target.index + 1;
      if (battle.roster.every(member => member.hp <= 0)) battle.status = 'defeat';
      else {
        restoreMp(battle);
        battle.phase = 'player';
        battle.nextPartyIndex = 0;
        battle.nextEnemyIndex = 0;
        battle.round++;
      }
      return setPending(battle, {
        type:skill ? 'boss-skill' : 'boss-attack', actor:'boss', target:'spirit', targetIndex:target.index,
        damage, skillId:skill?.id || null, style:skill?.style || 'boss', critical:false,
        outcome: battle.status === 'defeat' ? 'defeat' : null,
      });
    }
    return null;
  }

  function setPending(battle, action) {
    action.id = ++battle.actionSequence;
    battle.hp = totalHp(battle);
    battle.pendingAction = action;
    return action;
  }

  function clearPending(battle, actionId) {
    if (!battle || battle.pendingAction?.id !== actionId) return false;
    battle.pendingAction = null;
    return true;
  }

  return { create, resolveNext, clearPending, spiritProgression, totalHp };
});
