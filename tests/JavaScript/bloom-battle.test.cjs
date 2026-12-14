const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const battleModule = { exports: {} };
vm.runInNewContext(fs.readFileSync('public/app/games/bloom/bloom-battle.js', 'utf8'), { module: battleModule, window: {} });
const BloomBattle = battleModule.exports;

const boss = { id: 'bramble_guardian', hp: 82, attack: 9, coins: 120, essence: 2 };
const party = [
  { id: 'sprout_fox', hp: 56, attack: 13, defense: 5, style: 'melee' },
  { id: 'moon_owl', hp: 68, attack: 21, defense: 6, style: 'magic' },
  { id: 'dew_deer', hp: 72, attack: 11, defense: 8, style: 'support' },
];

test('resolves each living spirit once in roster order before the boss turn', () => {
  const battle = BloomBattle.create(boss, party, 4, 0);

  const first = BloomBattle.resolveNext(battle, boss);
  assert.equal(first.type, 'player-attack');
  assert.equal(first.actorIndex, 0);
  assert.equal(first.damage, 17);
  assert.equal(first.style, 'melee');
  assert.equal(battle.bossHp, 65);
  assert.equal(BloomBattle.resolveNext(battle, boss), null, 'pending action must not resolve twice');
  BloomBattle.clearPending(battle, first.id);

  const second = BloomBattle.resolveNext(battle, boss);
  assert.equal(second.actorIndex, 1);
  assert.equal(second.damage, 21);
  BloomBattle.clearPending(battle, second.id);

  const third = BloomBattle.resolveNext(battle, boss);
  assert.equal(third.actorIndex, 2);
  assert.equal(battle.phase, 'boss');
  BloomBattle.clearPending(battle, third.id);

  const retaliation = BloomBattle.resolveNext(battle, boss);
  assert.equal(retaliation.type, 'boss-attack');
  assert.equal(retaliation.targetIndex, 0);
  assert.equal(retaliation.damage, 3);
  assert.equal(battle.roster[0].hp, 53);
  assert.equal(battle.round, 2);
});

test('skips defeated spirits and targets only living party members', () => {
  const battle = BloomBattle.create(boss, party, 0, 0);
  battle.roster[0].hp = 0;
  battle.hp = BloomBattle.totalHp(battle);

  const firstAction = BloomBattle.resolveNext(battle, boss);
  assert.equal(firstAction.actorIndex, 1);
  BloomBattle.clearPending(battle, firstAction.id);
  const secondAction = BloomBattle.resolveNext(battle, boss);
  assert.equal(secondAction.actorIndex, 2);
  BloomBattle.clearPending(battle, secondAction.id);
  const retaliation = BloomBattle.resolveNext(battle, boss);
  assert.notEqual(retaliation.targetIndex, 0);
});

test('ends immediately on victory and never schedules another attacker or boss action', () => {
  const battle = BloomBattle.create(boss, [party[0]], 0, 0);
  battle.bossHp = 10;
  const finalHit = BloomBattle.resolveNext(battle, boss);

  assert.equal(finalHit.damage, 13);
  assert.equal(finalHit.outcome, 'victory');
  assert.equal(battle.status, 'victory');
  BloomBattle.clearPending(battle, finalHit.id);
  assert.equal(BloomBattle.resolveNext(battle, boss), null);
});

test('ends the encounter after the final spirit falls', () => {
  const battle = BloomBattle.create(boss, [party[0]], 0, 0);
  battle.phase = 'boss';
  battle.nextPartyIndex = 1;
  battle.roster[0].hp = 3;
  battle.hp = 3;
  const lastHit = BloomBattle.resolveNext(battle, boss);

  assert.equal(lastHit.type, 'boss-attack');
  assert.equal(lastHit.outcome, 'defeat');
  assert.equal(battle.status, 'defeat');
  BloomBattle.clearPending(battle, lastHit.id);
  assert.equal(BloomBattle.resolveNext(battle, boss), null);
});

test('runs a one-at-a-time enemy formation before the stronger boss turn', () => {
  const enemies = [
    { id:'enemy_fox', level:1, hp:34, maxHp:34, attack:8, defense:2, style:'melee' },
    { id:'enemy_wolf', level:1, hp:40, maxHp:40, attack:9, defense:3, style:'melee' },
    { id:'enemy_golem', level:1, hp:48, maxHp:48, attack:10, defense:5, style:'melee' },
  ];
  const battle = BloomBattle.create({ ...boss, level:3, attack:24, hp:190 }, party, 0, 0, enemies);
  assert.equal(battle.enemies.length, 2, 'an encounter can have at most two minions beside its boss');
  assert.equal(battle.bossLevel, 3);
  assert.equal(battle.bossAttack, 24);

  const first = BloomBattle.resolveNext(battle, boss);
  assert.equal(first.target, 'enemy');
  assert.equal(first.enemyIndex, 0);
  BloomBattle.clearPending(battle, first.id);
  const second = BloomBattle.resolveNext(battle, boss);
  assert.equal(second.enemyIndex, 0);
  BloomBattle.clearPending(battle, second.id);
  const third = BloomBattle.resolveNext(battle, boss);
  assert.equal(third.enemyIndex, 1);
  assert.equal(battle.phase, 'enemy');
  BloomBattle.clearPending(battle, third.id);

  const minionAttack = BloomBattle.resolveNext(battle, boss);
  assert.equal(minionAttack.type, 'enemy-attack');
  assert.equal(minionAttack.actorEnemyIndex, 1, 'defeated minions never receive a turn');
  assert.equal(minionAttack.targetIndex, 0);
  BloomBattle.clearPending(battle, minionAttack.id);
  const nextMinionAttack = BloomBattle.resolveNext(battle, boss);
  assert.equal(nextMinionAttack.type, 'boss-attack');
  assert.equal(nextMinionAttack.damage, 18);
  BloomBattle.clearPending(battle, nextMinionAttack.id);
  assert.equal(battle.round, 2);
});

test('keeps the boss protected by living minions and targets it after they fall', () => {
  const enemies = [{ id:'enemy_wolf', level:1, hp:30, maxHp:30, attack:9, defense:3, style:'melee' }];
  const battle = BloomBattle.create(boss, [party[0]], 0, 0, enemies);
  battle.bossHp = 10;
  battle.enemies.forEach(enemy => { enemy.hp = 30; });
  const lastHit = BloomBattle.resolveNext(battle, boss);

  assert.equal(lastHit.target, 'enemy', 'living minions must be cleared before the boss can be targeted');
  assert.equal(battle.status, 'active');
  battle.enemies[0].hp = 0;
  BloomBattle.clearPending(battle, lastHit.id);
  battle.phase = 'player';
  battle.nextPartyIndex = 0;
  battle.roster[0].attack = 13;
  battle.bossHp = 10;
  const bossHit = BloomBattle.resolveNext(battle, boss);
  assert.equal(bossHit.target, 'boss');
  assert.equal(bossHit.outcome, 'victory');
  BloomBattle.clearPending(battle, bossHit.id);
  assert.equal(BloomBattle.resolveNext(battle, boss), null);
});

test('spends MP for an available skill, honors its cooldown, and restores MP each round', () => {
  const skillBoss = {
    id:'bramble_guardian', hp:100, attack:8, skillId:'thorn_slam', skillKind:'damage',
    skillStyle:'boss', skillPower:200, skillCost:20, skillCooldownMax:1, mp:30, maxMp:60,
  };
  const skillParty = [{
    id:'sprout_fox', hp:50, maxHp:50, attack:10, defense:0, style:'melee',
    mp:30, maxMp:60, skillId:'fox_pounce', skillKind:'damage', skillStyle:'melee',
    skillPower:200, skillCost:20, skillCooldownMax:1, skillCooldown:0,
  }];
  const battle = BloomBattle.create(skillBoss, skillParty, 0, 0);

  const opening = BloomBattle.resolveNext(battle, skillBoss);
  assert.equal(opening.type, 'player-skill');
  assert.equal(opening.skillId, 'fox_pounce');
  assert.equal(opening.damage, 20);
  assert.equal(battle.roster[0].mp, 10);
  BloomBattle.clearPending(battle, opening.id);

  const bossTurn = BloomBattle.resolveNext(battle, skillBoss);
  assert.equal(bossTurn.type, 'boss-skill');
  assert.equal(battle.round, 2);
  assert.equal(battle.roster[0].mp, 26, 'living party members regenerate MP after a full round');
  BloomBattle.clearPending(battle, bossTurn.id);

  const cooldownTurn = BloomBattle.resolveNext(battle, skillBoss);
  assert.equal(cooldownTurn.type, 'player-attack');
  assert.equal(battle.roster[0].skillCooldown, 0);
});

test('uses support skills to heal the most injured living ally', () => {
  const skillBoss = { id:'bramble_guardian', hp:100, attack:1 };
  const skillParty = [
    { id:'dew_deer', hp:20, maxHp:72, attack:10, defense:2, style:'support', mp:40, maxMp:60, skillId:'forest_mend', skillKind:'heal', skillStyle:'support', skillPower:25, skillCost:20, skillCooldownMax:1 },
    { id:'sprout_fox', hp:30, maxHp:56, attack:10, defense:2, style:'melee', mp:30, maxMp:60 },
  ];
  const battle = BloomBattle.create(skillBoss, skillParty, 0, 0);
  const heal = BloomBattle.resolveNext(battle, skillBoss);

  assert.equal(heal.type, 'player-skill');
  assert.equal(heal.target, 'spirit');
  assert.equal(heal.targetIndex, 0);
  assert.equal(heal.heal, 18);
  assert.equal(battle.roster[0].hp, 38);
});

test('applies allocated attributes and upgraded skill power to the actual challenge roster and turns', () => {
  const trainedSpirit = BloomBattle.spiritProgression(
    { hp:56, attack:13, defense:5, style:'melee' },
    3,
    { hp:1, attack:2, defense:1 },
    { id:'fox_pounce', kind:'damage', style:'melee', power:170, cost:24, cooldown:1 },
    3,
  );

  assert.equal(trainedSpirit.hp, 78);
  assert.equal(trainedSpirit.attack, 21);
  assert.equal(trainedSpirit.defense, 6);
  assert.equal(trainedSpirit.attributeBonuses.hp, 10);
  assert.equal(trainedSpirit.attributeBonuses.attack, 4);
  assert.equal(trainedSpirit.attributeBonuses.defense, 1);
  assert.equal(trainedSpirit.skillPower, 200, 'skill level 3 applies its +30% power increase');

  const challengeBoss = { id:'bramble_guardian', hp:500, attack:24 };
  const battle = BloomBattle.create(challengeBoss, [{
    id:'sprout_fox', ...trainedSpirit, hp:trainedSpirit.hp, maxHp:trainedSpirit.hp,
    mp:30, maxMp:60, skillCooldown:0,
  }], 0, 0);
  assert.equal(battle.roster[0].maxHp, 78);
  assert.equal(battle.attack, 21);
  assert.equal(battle.defense, 6);

  const upgradedSkill = BloomBattle.resolveNext(battle, challengeBoss);
  assert.equal(upgradedSkill.type, 'player-skill');
  assert.equal(upgradedSkill.damage, 42, 'the challenge uses 200% skill power against the boss');
  BloomBattle.clearPending(battle, upgradedSkill.id);

  const bossReply = BloomBattle.resolveNext(battle, challengeBoss);
  assert.equal(bossReply.damage, 18, 'allocated defense reduces damage received in the challenge');
  assert.equal(battle.roster[0].hp, 60);
});

test('supports level 100 spirit progression, skill level 20 power, and caps boss level at 100 in battle', () => {
  const maxDragon = BloomBattle.spiritProgression(
    { hp:96, attack:26, defense:9, style:'breath' },
    100,
    { hp:0, attack:99, defense:0 },
    { id:'prism_breath', kind:'damage', style:'breath', power:220, cost:42, cooldown:2 },
    20,
  );

  assert.equal(maxDragon.level, 100);
  assert.equal(maxDragon.hp, 690);
  assert.equal(maxDragon.attack, 422);
  assert.equal(maxDragon.defense, 42);
  assert.equal(maxDragon.skillLevel, 20);
  assert.equal(maxDragon.skillPower, 505);

  const titan = { id:'prism_titan', level:14, hp:400, attack:45 };
  const battle = BloomBattle.create(titan, [{
    id:'prism_dragon', ...maxDragon, hp:maxDragon.hp, maxHp:maxDragon.hp,
    mp:42, maxMp:60, skillCooldown:0,
  }], 0, 300);

  assert.equal(battle.bossLevel, 100);
  assert.equal(battle.roster[0].level, 100);

  const opening = BloomBattle.resolveNext(battle, titan);
  assert.equal(opening.type, 'player-skill');
  assert.equal(opening.damage, 2131);
  assert.equal(opening.outcome, 'victory');
});
