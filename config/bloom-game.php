<?php

$coins = fn (int $amount): array => ['type' => 'coins', 'amount' => $amount];
$crate = fn (string $kind): array => ['type' => 'crate', 'kind' => $kind, 'amount' => 1];
$tool = fn (string $kind, int $amount): array => ['type' => 'tool', 'kind' => $kind, 'amount' => $amount];
$seed = fn (string $plantKey, int $qty): array => ['type' => 'seed', 'plantKey' => $plantKey, 'qty' => $qty];
$key = fn (int $amount): array => ['type' => 'keys', 'amount' => $amount];
$epic = fn (int $qty): array => ['type' => 'epic_random', 'qty' => $qty];

$freeRewards = [
    $coins(100), $crate('free'), $tool('water', 2), $coins(500), $crate('free'),
    $seed('carrot', 6), $coins(100), $crate('free'), $tool('shovel', 2), $coins(500),
    $crate('paid'), $crate('free'), $seed('wheat', 6), $coins(100), $crate('free'),
    $tool('water', 2), $coins(500), $crate('paid'), $crate('free'), $seed('tomato', 6),
    $coins(100), $crate('free'), $tool('shovel', 2), $coins(500), $crate('paid'),
    $crate('free'), $seed('onion', 6), $coins(100), $crate('free'), $tool('water', 3),
    $coins(500), $crate('paid'), $crate('free'), $crate('paid'),
    ['type' => 'final_free', 'plantKey' => 'dragonfruit', 'amount' => 300, 'qty' => 1],
];
$paidRewards = [
    $coins(500), $crate('paid'), $crate('paid'), $coins(1000), $crate('xp'),
    $epic(2), $coins(500), $crate('paid'), $key(1), $coins(1000),
    $crate('paid'), $crate('xp'), $seed('dragonfruit', 1), $coins(500), $crate('paid'),
    $coins(1000), $crate('xp'), $epic(2), $coins(500), $crate('paid'),
    $key(1), $coins(1000), $crate('paid'), $crate('xp'), $seed('dragonfruit', 1),
    $crate('paid'), $crate('paid'), $coins(1000), $crate('xp'), $epic(2),
    $coins(500), $crate('paid'), $key(1), $seed('dragonfruit', 1),
    ['type' => 'final_paid', 'plantKey' => 'moonflower', 'amount' => 1000, 'qty' => 1],
];

return [
    'plants' => [
        'carrot' => ['name' => 'Carrot', 'growTime' => 5, 'sellPrice' => 12, 'seedPrice' => 5, 'rarity' => 'common'],
        'wheat' => ['name' => 'Wheat', 'growTime' => 6, 'sellPrice' => 14, 'seedPrice' => 6, 'rarity' => 'common'],
        'tomato' => ['name' => 'Tomato', 'growTime' => 8, 'sellPrice' => 18, 'seedPrice' => 7, 'rarity' => 'common'],
        'potato' => ['name' => 'Potato', 'growTime' => 10, 'sellPrice' => 22, 'seedPrice' => 9, 'rarity' => 'common'],
        'bean' => ['name' => 'Beans', 'growTime' => 12, 'sellPrice' => 26, 'seedPrice' => 10, 'rarity' => 'common'],
        'corn' => ['name' => 'Corn', 'growTime' => 15, 'sellPrice' => 32, 'seedPrice' => 13, 'rarity' => 'common'],
        'onion' => ['name' => 'Onion', 'growTime' => 7, 'sellPrice' => 16, 'seedPrice' => 6, 'rarity' => 'common'],
        'melon' => ['name' => 'Melon', 'growTime' => 13, 'sellPrice' => 30, 'seedPrice' => 12, 'rarity' => 'common'],
        'strawberry' => ['name' => 'Strawberry', 'growTime' => 15, 'sellPrice' => 58, 'seedPrice' => 23, 'rarity' => 'rare'],
        'cherry' => ['name' => 'Cherry', 'growTime' => 18, 'sellPrice' => 68, 'seedPrice' => 27, 'rarity' => 'rare'],
        'blueberry' => ['name' => 'Blueberry', 'growTime' => 20, 'sellPrice' => 75, 'seedPrice' => 30, 'rarity' => 'rare'],
        'pepper' => ['name' => 'Pepper', 'growTime' => 24, 'sellPrice' => 85, 'seedPrice' => 34, 'rarity' => 'rare'],
        'eggplant' => ['name' => 'Eggplant', 'growTime' => 28, 'sellPrice' => 98, 'seedPrice' => 39, 'rarity' => 'rare'],
        'lemon' => ['name' => 'Lemon', 'growTime' => 16, 'sellPrice' => 60, 'seedPrice' => 24, 'rarity' => 'rare'],
        'pear' => ['name' => 'Pear', 'growTime' => 19, 'sellPrice' => 70, 'seedPrice' => 28, 'rarity' => 'rare'],
        'kiwi' => ['name' => 'Kiwi', 'growTime' => 30, 'sellPrice' => 155, 'seedPrice' => 62, 'rarity' => 'epic'],
        'cactus' => ['name' => 'Cactus', 'growTime' => 35, 'sellPrice' => 175, 'seedPrice' => 70, 'rarity' => 'epic'],
        'pineapple' => ['name' => 'Pineapple', 'growTime' => 40, 'sellPrice' => 195, 'seedPrice' => 78, 'rarity' => 'epic'],
        'peach' => ['name' => 'Peach', 'growTime' => 50, 'sellPrice' => 230, 'seedPrice' => 92, 'rarity' => 'epic'],
        'watermelon' => ['name' => 'Watermelon', 'growTime' => 60, 'sellPrice' => 270, 'seedPrice' => 108, 'rarity' => 'epic'],
        'coconut' => ['name' => 'Coconut', 'growTime' => 32, 'sellPrice' => 165, 'seedPrice' => 66, 'rarity' => 'epic'],
        'dragonfruit' => ['name' => 'Dragon Fruit', 'growTime' => 60, 'sellPrice' => 400, 'seedPrice' => 160, 'rarity' => 'legendary'],
        'starfruit' => ['name' => 'Starfruit', 'growTime' => 75, 'sellPrice' => 490, 'seedPrice' => 196, 'rarity' => 'legendary'],
        'goldapple' => ['name' => 'Golden Apple', 'growTime' => 90, 'sellPrice' => 590, 'seedPrice' => 236, 'rarity' => 'legendary'],
        'lotus' => ['name' => 'Lotus', 'growTime' => 100, 'sellPrice' => 680, 'seedPrice' => 272, 'rarity' => 'legendary'],
        'grape' => ['name' => 'Grapes', 'growTime' => 20, 'sellPrice' => 62, 'seedPrice' => 25, 'rarity' => 'rare'],
        'avocado' => ['name' => 'Avocado', 'growTime' => 35, 'sellPrice' => 188, 'seedPrice' => 75, 'rarity' => 'epic'],
        'mango' => ['name' => 'Mango', 'growTime' => 18, 'sellPrice' => 64, 'seedPrice' => 26, 'rarity' => 'rare'],
        'nut' => ['name' => 'Nut', 'growTime' => 10, 'sellPrice' => 6, 'seedPrice' => 3, 'rarity' => 'common'],
        'orange' => ['name' => 'Orange', 'growTime' => 40, 'sellPrice' => 208, 'seedPrice' => 83, 'rarity' => 'epic'],
        'moonflower' => ['name' => 'Moonflower', 'growTime' => 1800, 'sellPrice' => 1500, 'seedPrice' => 0, 'rarity' => 'prismatic'],
        'crystallotus' => ['name' => 'Crystal Lotus', 'growTime' => 1800, 'sellPrice' => 1650, 'seedPrice' => 0, 'rarity' => 'prismatic'],
        'prismsakura' => ['name' => 'Prismatic Sakura', 'growTime' => 1800, 'sellPrice' => 1800, 'seedPrice' => 0, 'rarity' => 'prismatic'],
    ],
    'fieldStages' => [
        ['plots' => 9, 'cols' => 3, 'rows' => 3, 'label' => '3×3', 'price' => 0],
        ['plots' => 12, 'cols' => 3, 'rows' => 4, 'label' => '3×4', 'price' => 250],
        ['plots' => 16, 'cols' => 4, 'rows' => 4, 'label' => '4×4', 'price' => 750],
        ['plots' => 20, 'cols' => 5, 'rows' => 4, 'label' => '5×4', 'price' => 2000],
    ],
    'secondFieldPrice' => 5000,
    'toolShop' => [['id' => 'wateringcan', 'price' => 15], ['id' => 'shovel', 'price' => 20]],
    'crates' => [
        'free' => ['costAmount' => 0, 'cooldownMs' => 1200000, 'odds' => ['common' => 61, 'rare' => 25, 'epic' => 10, 'legendary' => 4]],
        'paid' => ['costAmount' => 500, 'cooldownMs' => 0, 'odds' => ['common' => 40, 'rare' => 30, 'epic' => 20, 'legendary' => 9, 'prismatic' => 1]],
        'xp' => ['costAmount' => 1, 'cooldownMs' => 0, 'odds' => ['common' => 40, 'rare' => 30, 'epic' => 20, 'legendary' => 9, 'prismatic' => 1]],
    ],
    'bonusKeyDropChance' => 0.05,
    'weatherBonuses' => ['clear' => 0, 'rain' => 10, 'leaves' => 20, 'snow' => 30, 'rainbow' => 70, 'luck' => 110, 'prism' => 110],
    'weatherDurationMs' => 600000,
    'mutationChance' => 0.3,
    'questTargets' => ['harvest' => [5, 20], 'plant' => [5, 20], 'sellcoins' => [80, 400], 'crate' => [1, 3], 'tool' => [3, 10], 'spin' => [1, 3], 'fragments' => [15, 60]],
    'questRefreshMs' => 1800000,
    'questRerollMaxPerDay' => 5,
    'questAllDoneBonus' => ['keys' => 1, 'coins' => 500, 'paidCrates' => 2],
    'pass' => ['maxLevel' => 35, 'xpPerLevel' => 100, 'unlockPrice' => 10000, 'freeRewards' => $freeRewards, 'paidRewards' => $paidRewards],
    'seasonLengthMs' => 86400000,
    'seasonRewards' => [['coins' => 500, 'crates' => 1], ['coins' => 250, 'crates' => 0], ['coins' => 120, 'crates' => 0]],
    'seasonParticipationReward' => 30,
    'shopRefreshMs' => 600000,
    'wheel' => [
        'maxSpins' => 3, 'regenMs' => 2400000, 'slotRefreshMs' => 86400000, 'paidSpinCost' => 500,
        'slots' => [
            ['rarity' => 'common', 'chance' => 26, 'qtyRange' => [5, 15]],
            ['rarity' => 'common', 'chance' => 22, 'qtyRange' => [5, 15]],
            ['rarity' => 'rare', 'chance' => 18, 'qtyRange' => [3, 10]],
            ['rarity' => 'rare', 'chance' => 12, 'qtyRange' => [3, 10]],
            ['rarity' => 'epic', 'chance' => 8, 'qtyRange' => [2, 6]],
            ['rarity' => 'epic', 'chance' => 4, 'qtyRange' => [2, 6]],
            ['rarity' => 'legendary', 'chance' => 2, 'qtyRange' => [1, 2]],
        ],
    ],
    'prismaticCrateKeyCost' => 5,
    'autoSellerPrice' => 250,
];
