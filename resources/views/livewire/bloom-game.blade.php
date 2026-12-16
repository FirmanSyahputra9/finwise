@push('game-styles')
    <link rel="stylesheet" href="{{ asset('app/games/bloom/bloom-game.css') }}?v=29">
@endpush

<div id="bloom-game-component" class="bloom-game-host" wire:ignore data-user-id="{{ $userId }}"
    data-locale="{{ app()->getLocale() }}" data-account-name="{{ $accountName }}"
    data-account-photo-url="{{ $accountPhotoUrl ?? '' }}" data-bloom-updated-at="{{ $saveUpdatedAt }}"
    data-bloom-sound-url="{{ asset('app/games/bloom/sounds') }}"
    data-bloom-translations="{{ json_encode($bloomTranslations, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) }}"
    data-game-settings="{{ json_encode($gameSettings, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) }}"
    data-bloom-state="{{ json_encode($gameState, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG) }}">
    <div id="weather-bg-layer"></div>
    <div id="weather-particles"></div>
    <div id="prism-border-frame"></div>
    <div id="app">
        <div id="topbar">
            <a id="finwise-exit-btn" href="{{ route('more') }}" aria-label="{{ __('ui.sudoku_exit_app') }}"
                title="{{ __('ui.sudoku_exit_app') }}">‹</a>
            <div id="weather-pill" onclick="openOverlay('weatherinfo-overlay')">
                <span class="wp-emoji" id="weather-pill-emoji">☀️</span>
                <span class="wp-timer" id="weather-pill-timer">—</span>
            </div>
            <div id="topbar-right">
                <div id="autosell-indicator">📼 {{ __('ui.bloom_auto') }}</div>
                <div id="keys-display">🔑 <span id="keys-val">0</span></div>
                <div id="fragments-display">🎫 <span id="fragments-val">0</span></div>
                <div id="coins-display">🪙 <span id="coins-val">0</span></div>
                <div class="topbar-icon-btn" id="profile-btn" onclick="openProfile()">
                    <img id="profile-btn-img" src="" alt="">
                    <span id="profile-btn-emoji">🌸</span>
                </div>
            </div>
        </div>
        <div id="main-content">
            <div id="garden-section">
                <div class="section-label">🌱 {{ __('ui.bloom.beds') }}</div>
                <div id="field-tabs">
                    <button class="field-tab-btn active" id="field-tab-0"
                        onclick="switchField(0)">{{ __('ui.bloom_field_one') }}</button>
                    <button class="field-tab-btn locked" id="field-tab-1" onclick="switchField(1)">🔒
                        {{ __('ui.bloom_field_two') }}</button>
                </div>
                <div id="pass-fab" onclick="openPass()">
                    🌱 <span id="quests-fab-badge">0</span>
                </div>
                <button id="leaderboard-fab" type="button" onclick="openLeaderboard()"
                    aria-label="{{ __('ui.bloom.leaderboard') }}" title="{{ __('ui.bloom.leaderboard') }}">🏆</button>
                <button id="spirit-grove-fab" type="button" onclick="openSpiritGrove()"
                    aria-label="{{ __('ui.bloom_messages.spirit_grove') }}" title="{{ __('ui.bloom_messages.spirit_grove') }}">⚔️</button>
                <div id="garden-grid"></div>
            </div>
        </div>
        <div id="tools-dock">
            <div class="section-label">🛠️ {{ __('ui.bloom.tools') }}</div>
            <div id="tools-row">
                <button class="tool-btn" id="btn-water" onclick="activateTool('water')">
                    <span class="tool-emoji">💧</span><span id="water-count" class="tool-count">×0</span><span
                        class="tool-label">{{ __('ui.bloom.water_can') }}</span>
                </button>
                <button class="tool-btn" id="btn-shovel" onclick="activateTool('shovel')">
                    <span class="tool-emoji">🪏</span><span id="shovel-count" class="tool-count">×0</span><span
                        class="tool-label">{{ __('ui.bloom.shovel') }}</span>
                </button>
            </div>
            <button id="collect-all-btn" onclick="collectAll()">🧺 {{ __('ui.bloom.collect_all') }}</button>
        </div>
    </div>

    <script defer src="{{ asset('app/games/bloom/bloom-battle.js') }}?v=4"></script>
    <script defer src="{{ asset('app/games/bloom/modules/i18n.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/config-and-economy.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/pass-config-and-admin.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/fantasy-data.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/audio.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/persistence.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/quests.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/pass.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/wheel-and-prismatic-crate.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/inventory-and-sell.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/garden-and-weather.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/shop-and-crates.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/profile-and-leaderboard.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/spirit-grove-and-codex.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/battle-arena-ui.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/modules/battle-animation-and-flow.js') }}?v=1"></script>
    <script defer src="{{ asset('app/games/bloom/bloom-game.js') }}?v=34"></script>

    @script
        <script>
            window.bloomGardenBridge = {
                save(gameState) {
                    return $wire.saveProgress(JSON.stringify(gameState));
                },
                leaderboard(period) {
                    return $wire.getLeaderboard(period);
                },
            };
            window.dispatchEvent(new CustomEvent('bloom:bridge-ready'));

            if (!window.bloomGardenBridgeBound) {
                window.bloomGardenBridgeBound = true;
                let pendingSnapshot = null;
                let saveTimer = null;
                let saveChain = Promise.resolve();
                const flush = () => {
                    window.clearTimeout(saveTimer);
                    if (!pendingSnapshot) return saveChain;
                    const snapshot = pendingSnapshot;
                    pendingSnapshot = null;
                    saveChain = saveChain
                        .catch(() => {})
                        .then(() => window.bloomGardenBridge.save(snapshot.gameState))
                        .catch(() => window.finwiseToasts.show(@js(__('ui.bloom_save_failed')), 'error'));
                    return saveChain;
                };

                window.addEventListener('bloom:save-progress', (event) => {
                    pendingSnapshot = event.detail;
                    window.clearTimeout(saveTimer);
                    saveTimer = window.setTimeout(flush, 700);
                });
                document.addEventListener('livewire:navigating', flush);
                document.addEventListener('visibilitychange', () => {
                    if (document.hidden) flush();
                });
                window.addEventListener('pagehide', flush);
            }
        </script>
    @endscript

    <!-- Right: Main Shop arrow -->
    <div id="shop-arrow-btn" class="side-btn" onclick="openShop()">
        <span>🛒</span>
        <span class="side-btn-label">{{ __('ui.bloom.shop') }}</span>
    </div>

    <!-- Top-left: Quests button, floats over the garden -->
    <!-- Top-left: Garden Pass button, floats over the garden -->


    <button id="inventory-fab" type="button" onclick="toggleInventory()" aria-label="{{ __('ui.bloom.inventory') }}"
        aria-expanded="false" aria-controls="inventory-panel">
        <span id="inventory-fab-icon">🎒</span>
    </button>
    <div id="inventory-panel" aria-hidden="true">
        <div class="inventory-panel-header">
            <span id="inventory-panel-title">🎒 {{ __('ui.bloom.inventory') }}</span>
            <button type="button" onclick="closeInventory()" aria-label="{{ __('ui.bloom.close') }}">✕</button>
        </div>
        <div id="inventory-grid"></div>
    </div>

    <!-- ═══ MAIN SHOP PANEL (right) ═══ -->
    <div id="shop-panel" class="side-panel">
        <div class="panel-header">
            <div class="panel-title">🛒 {{ __('ui.bloom.shop') }}</div>
            <div class="panel-coins" id="shop-coins-disp">🪙 0</div>
            <button class="panel-close-btn" onclick="closeShop()">✕ {{ __('ui.bloom.close') }}</button>
        </div>
        <div class="panel-body" id="shop-body">

            <div id="prismatic-crate-card" onclick="openPrismaticCratePopup()">
                <span class="pc-emoji">💠</span>
                <div class="pc-info">
                    <div class="pc-title">{{ __('ui.bloom_static.prismatic_crate') }}</div>
                    <div class="pc-sub" id="prismatic-crate-sub">
                        {{ __('ui.bloom_messages.need_keys', ['required' => 5, 'owned' => 0]) }}</div>
                </div>
                <button class="pc-btn" id="prismatic-crate-btn" disabled>{{ __('ui.bloom.open') }}</button>
            </div>

            <div id="wheel-card" onclick="openWheel()">
                <span class="wc-emoji">🎡</span>
                <div class="wc-info">
                    <div class="wc-title">{{ __('ui.bloom_static.wheel_name') }}</div>
                    <div class="wc-sub" id="wheel-card-sub">{{ __('ui.bloom_static.wheel_schedule') }}</div>
                </div>
            </div>

            <div id="prismatic-pass-shop-card" onclick="openPrismaticPassInfo()">
                <div class="ppc-emojis"><span class="ppc-side">🔑</span><span class="ppc-main">💠</span><span
                        class="ppc-side">🎁</span></div>
                <div class="ppc-title">{{ __('ui.bloom_static.prismatic_pass') }}</div>
                <div class="ppc-sub" id="prismatic-pass-shop-sub">{{ __('ui.bloom_static.pass_premium_rewards') }}
                </div>
                <div class="ppc-price" id="prismatic-pass-shop-price">🪙 10 000</div>
            </div>

            <div>
                <div class="shop-section-label">🌾 {{ __('ui.bloom_static.field_upgrades') }}</div>
                <div id="shop-upgrade-wrap"></div>
            </div>
            <div>
                <div class="shop-section-label">🛠️ {{ __('ui.bloom.tools') }}</div>
                <div id="shop-tools-row"></div>
            </div>
            <div>
                <div class="shop-section-label">✨ {{ __('ui.bloom_static.essence_shop') }}</div>
                <div id="shop-essence-row"></div>
            </div>
            <div>
                <div class="shop-section-label">
                    📦 {{ __('ui.bloom_static.crates') }}
                    <span class="crate-info-btn-label"
                        style="margin-left:auto;font-size:14px;cursor:pointer;opacity:0.7"
                        onclick="openOverlay('lbinfo-overlay')">ℹ️</span>
                </div>
                <div id="shop-crates-row"></div>
                <div id="xp-progress-display"></div>
            </div>
            <div>
                <div class="shop-section-label">🌱 {{ __('ui.bloom_static.season_seeds') }}</div>
                <div id="shop-seeds-grid"></div>
            </div>
            <div id="shop-refresh-info"></div>
        </div>
    </div>

    <!-- ═══ SELL POPUP ═══ -->
    <div id="sell-overlay">
        <div id="sell-popup">
            <span id="sell-popup-emoji">🥕</span>
            <div id="sell-popup-title">{{ __('ui.bloom_sell_prompt') }}</div>
            <div id="sell-popup-price">{{ __('ui.bloom_messages.sell_price', ['price' => 10]) }}</div>
            <div id="sell-popup-btns">
                <button id="sell-yes-btn" onclick="confirmSell()">{{ __('ui.bloom.yes') }} ×1</button>
                <button id="eat-harvest-btn" onclick="eatHarvest()">{{ __('ui.bloom_messages.eat_crop') }}</button>
                <button id="sell-no-btn" onclick="closeSellPopup()">{{ __('ui.bloom.no') }}</button>
            </div>
            <button id="sell-all-btn" onclick="confirmSellAll()">{{ __('ui.bloom.sell_all') }}</button>
        </div>
    </div>

    <!-- ═══ CRATE OPEN POPUP ═══ -->
    <div id="lb-open-overlay">
        <div id="lb-open-popup">
            <h3 id="lb-popup-heading">{{ __('ui.bloom_static.crates') }}</h3>
            <div id="lb-box-stage" onclick="tapLootbox()">
                <span id="lb-box-emoji">🎁</span>
                <div id="lb-tap-dots">○○○</div>
                <div id="lb-tap-hint">{{ __('ui.bloom.tap_crate') }}</div>
            </div>
            <div id="lb-reward-stage">
                <span id="lb-reward-emoji">🥕</span>
                <div id="lb-reward-name"></div>
                <div id="lb-reward-rarity"></div>
                <div id="lb-reward-qty"></div>
            </div>
            <button id="lb-close-btn" onclick="closeLootboxPopup()">{{ __('ui.bloom.take') }} 🎉</button>
        </div>
    </div>

    <!-- ═══ CRATE INFO ═══ -->
    <div class="overlay-backdrop" id="lbinfo-overlay">
        <div class="generic-popup" id="lbinfo-popup">
            <h2>📦 {{ __('ui.bloom_static.crate_odds') }}</h2>
            <h3>📦 {{ __('ui.bloom_static.free_crate') }}</h3>
            <div class="rate-row"><span class="rate-label" style="color:#9ca3af">⬜
                    {{ __('ui.bloom.ordinary') }}</span><span class="rate-val" style="color:#9ca3af">61%</span></div>
            <div class="rate-row"><span class="rate-label" style="color:#60a5fa">🟦
                    {{ __('ui.bloom.rare') }}</span><span class="rate-val" style="color:#60a5fa">25%</span></div>
            <div class="rate-row"><span class="rate-label" style="color:#c084fc">🟪
                    {{ __('ui.bloom.epic') }}</span><span class="rate-val" style="color:#c084fc">10%</span></div>
            <div class="rate-row"><span class="rate-label" style="color:#fbbf24">🟨
                    {{ __('ui.bloom.legendary') }}</span><span class="rate-val" style="color:#fbbf24">4%</span></div>
            <h3>{{ __('ui.bloom_static.paid_crates') }}</h3>
            <div class="rate-row"><span class="rate-label" style="color:#9ca3af">⬜
                    {{ __('ui.bloom.ordinary') }}</span><span class="rate-val" style="color:#9ca3af">40%</span></div>
            <div class="rate-row"><span class="rate-label" style="color:#60a5fa">🟦
                    {{ __('ui.bloom.rare') }}</span><span class="rate-val" style="color:#60a5fa">30%</span></div>
            <div class="rate-row"><span class="rate-label" style="color:#c084fc">🟪
                    {{ __('ui.bloom.epic') }}</span><span class="rate-val" style="color:#c084fc">20%</span></div>
            <div class="rate-row"><span class="rate-label" style="color:#fbbf24">🟨
                    {{ __('ui.bloom.legendary') }}</span><span class="rate-val" style="color:#fbbf24">9%</span></div>
            <div class="rate-row"><span class="rate-label shimmer-text">🌈 {{ __('ui.bloom.prismatic') }}</span><span
                    class="rate-val shimmer-text">1%</span></div>
            <p style="margin-top:12px;font-size:11px;color:rgba(255,255,255,0.4);">
                {{ __('ui.bloom_static.crate_odds_description') }}</p>
            <button class="popup-close-btn"
                onclick="closeOverlay('lbinfo-overlay')">{{ __('ui.bloom.understood') }}</button>
        </div>
    </div>

    <!-- ═══ PATCH NOTES 0.5 ═══ -->
    <div class="overlay-backdrop" id="patch-overlay">
        <div class="generic-popup" id="patch-popup">
            <h2>🌸 {{ __('ui.bloom_static.patch_title') }}</h2>
            <div class="patch-item"><span
                    class="patch-dot">✦</span><span>{{ __('ui.bloom_static.patch_mutations') }}</span></div>
            <div class="patch-item"><span
                    class="patch-dot">✦</span><span>{{ __('ui.bloom_static.patch_prism') }}</span></div>
            <div class="patch-item"><span
                    class="patch-dot">✦</span><span>{{ __('ui.bloom_static.patch_pass') }}</span></div>
            <div class="patch-item"><span
                    class="patch-dot">✦</span><span>{{ __('ui.bloom_static.patch_quests') }}</span></div>
            <div class="patch-item"><span
                    class="patch-dot">✦</span><span>{{ __('ui.bloom_static.patch_premium_pass') }}</span></div>
            <div class="patch-item"><span
                    class="patch-dot">✦</span><span>{{ __('ui.bloom_static.patch_crates') }}</span></div>
            <div class="patch-item"><span
                    class="patch-dot">✦</span><span>{{ __('ui.bloom_static.patch_prices') }}</span></div>
            <div class="patch-item"><span
                    class="patch-dot">✦</span><span>{{ __('ui.bloom_static.patch_fixes') }}</span></div>
            <button class="popup-close-btn"
                onclick="closeOverlay('patch-overlay')">{{ __('ui.bloom_static.play') }}</button>
        </div>
    </div>

    <!-- ═══ PROFILE SLIDE-UP ═══ -->
    <div id="profile-overlay" onclick="if(event.target===this)closeProfile()">
        <div id="profile-popup">
            <div class="profile-drag-handle"></div>
            <div id="profile-tabs">
                <button class="profile-tab-btn active" id="profile-tab-btn-main"
                    onclick="switchProfileTab('main')">👤 Profile</button>
                <button class="profile-tab-btn" id="profile-tab-btn-fav" onclick="switchProfileTab('fav')">⭐
                    Favorites</button>
            </div>

            <div id="profile-tab-main">
                <div id="profile-avatar-wrap">
                    <div id="profile-avatar-ring">
                        <img id="profile-avatar-img" src="" alt="">
                        <span id="profile-avatar-emoji">🌸</span>
                    </div>
                </div>
                <div id="profile-fields">
                    <div class="profile-input" id="profile-account-name" aria-live="polite"></div>
                </div>
                <div id="profile-stats-section">
                    <div class="profile-stats-label">📊 Statistics</div>
                    <div class="profile-stat-row">
                        <span class="profile-stat-name">Current coins</span>
                        <span class="profile-stat-val" id="profile-stat-coins">🪙 0</span>
                    </div>
                    <div class="profile-stat-row">
                        <span class="profile-stat-name">Fragments</span>
                        <span class="profile-stat-val" id="profile-stat-fragments">🎫 0</span>
                    </div>
                    <div class="profile-stat-row">
                        <span class="profile-stat-name">Crops in inventory</span>
                        <span class="profile-stat-val" id="profile-stat-plants">0</span>
                    </div>
                </div>
            </div>

            <div id="profile-tab-fav" style="display:none">
                <div id="favorites-grid"></div>
            </div>
        </div>
    </div>

    <!-- ═══ FAVORITES PICKER (choose item from inventory) ═══ -->
    <div class="overlay-backdrop" id="fav-picker-overlay">
        <div class="generic-popup" id="fav-picker-popup">
            <h2>⭐ Choose a plant</h2>
            <div id="fav-picker-grid"></div>
            <button class="popup-close-btn"
                onclick="closeOverlay('fav-picker-overlay')">{{ __('ui.bloom.close') }}</button>
        </div>
    </div>

    <!-- ═══ LEADERBOARD SLIDE-UP ═══ -->
    <div id="lb-list-overlay" onclick="if(event.target===this)closeLeaderboard()">
        <div id="lb-list-popup">
            <div id="lb-list-header">
                <div class="lb-drag-handle"></div>
                <div class="lb-header-row">
                    <div id="lb-list-title">🏆 Leaderboard</div>
                    <button id="lb-close-list-btn" onclick="closeLeaderboard()">✕ {{ __('ui.bloom.close') }}</button>
                </div>
                <div id="lb-last-updated">Loading...</div>
                <div id="lb-tabs">
                    <button class="lb-tab-btn active" id="lb-tab-season" onclick="switchLbTab('season')">🌱
                        Season</button>
                    <button class="lb-tab-btn" id="lb-tab-global" onclick="switchLbTab('global')">🌍 Global</button>
                </div>
                <div id="lb-season-timer"
                    style="font-size:10px;color:rgba(255,255,255,0.4);margin-top:8px;text-align:center;"></div>
            </div>
            <div id="lb-list-body"></div>
        </div>
    </div>

    <!-- ═══ WEATHER INFO ═══ -->
    <div class="overlay-backdrop" id="weatherinfo-overlay">
        <div class="generic-popup" id="weatherinfo-popup">
            <h2>🌦️ Weather and mutations</h2>
            <div class="rate-row"><span class="rate-label">☀️ Clear</span><span class="rate-val">No bonus</span>
            </div>
            <div class="rate-row"><span class="rate-label">🌧️ Rain</span><span class="rate-val"
                    style="color:#93c5fd">+10%</span></div>
            <div class="rate-row"><span class="rate-label">🍁 Falling leaves</span><span class="rate-val"
                    style="color:#fdba74">+20%</span></div>
            <div class="rate-row"><span class="rate-label">❄️ Snow</span><span class="rate-val"
                    style="color:#bae6fd">+30%</span></div>
            <div class="rate-row"><span class="rate-label">🌈 Rainbow (rare)</span><span class="rate-val"
                    style="color:#f0abfc">+70%</span></div>
            <div class="rate-row"><span class="rate-label">🍀 Good luck (rare)</span><span class="rate-val"
                    style="color:#86efac">+110%</span></div>
            <div class="rate-row"><span class="rate-label shimmer-text">🔘 Prism (event, very rare)</span><span
                    class="rate-val shimmer-text">+110%</span></div>
            <p style="margin-top:12px;font-size:11px;color:rgba(255,255,255,0.5);line-height:1.5;">Weather begins at
                the top of every hour and lasts 10 minutes. While it is active, every plant in the garden has a 30%
                chance to mutate, even if it is ready to harvest. Mutated crops stay in a separate inventory stack and
                sell for more with the weather bonus.</p>
            <p style="margin-top:8px;font-size:11px;color:rgba(240,171,252,0.85);line-height:1.5;">🔘 <b>Prism is
                    special:</b> mutations are guaranteed (100%), and tappable Prism Gifts 💠 occasionally fall from the
                sky. Collect them before they disappear for keys, coins, or fragments!</p>
            <button class="popup-close-btn"
                onclick="closeOverlay('weatherinfo-overlay')">{{ __('ui.bloom.understood') }}</button>
        </div>
    </div>

    <!-- ═══ QUESTS PANEL ═══ -->
    <div id="quests-overlay" onclick="if(event.target===this)closeQuests()">
        <div id="quests-popup">
            <div class="quest-top-row" style="margin-bottom:2px; align-items:flex-start;">
                <div id="quests-header-row"
                    style="flex:1;display:flex;align-items:center;justify-content:space-between; gap:8px;">
                    <div id="quests-title">📋 Quests</div>
                    <button id="quests-reroll-btn" onclick="rerollQuests()">
                        <span>🆕 New</span>
                        <span id="quests-reroll-sub">5/5</span>
                    </button>
                    <button class="panel-close-btn" onclick="closeQuests()">✕ {{ __('ui.bloom.close') }}</button>
                </div>
            </div>
            <div id="quests-refresh-timer">Refresh in —</div>
            <div id="quests-bonus-wrap"></div>
            <div id="quests-list"></div>
        </div>
    </div>

    <!-- ═══ GARDEN / PRISMATIC PASS PANEL ═══ -->
    <div id="pass-panel" class="side-panel">
        <div class="panel-header" style="flex-direction:column; align-items:stretch;">
            <div id="pass-header-row">
                <div class="panel-title">🌱 Garden Pass</div>
                <button id="pass-quests-btn" onclick="openQuests()">
                    📋 Quests
                    <span id="pass-quests-btn-badge">0</span>
                </button>
                <button class="panel-close-btn" onclick="closePass()">✕ {{ __('ui.bloom.close') }}</button>
            </div>
            <div id="pass-level-bar-wrap">
                <span id="pass-level-badge">Lv. 0/35</span>
                <div class="pass-xp-bg">
                    <div class="pass-xp-bar" id="pass-xp-bar" style="width:0%"></div>
                </div>
                <span id="pass-xp-text">0/100</span>
            </div>
            <div id="pass-upsell-card" style="display:none">
                <span style="font-size:26px;">💠</span>
                <div class="pu-text">Unlock <b>{{ __('ui.bloom_static.prismatic_pass') }}</b> in the Shop for extra
                    rewards at every level and an exclusive 🌙 Prismatic Moon at the end!</div>
            </div>
        </div>
        <div id="pass-track-scroll">
            <div id="pass-tracks-flex">
                <div class="pass-track-col">
                    <div class="pass-track-label free-label">🌱 Garden Pass</div>
                    <div id="pass-free-col"></div>
                </div>
                <div class="pass-track-col">
                    <div class="pass-track-label paid-label">💠 {{ __('ui.bloom_static.prismatic_pass') }}</div>
                    <div id="pass-paid-col"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══ WHEEL OF FORTUNE ═══ -->
    <div id="wheel-overlay" onclick="if(event.target===this)closeWheel()">
        <div id="wheel-popup">
            <span id="wheel-close-x" onclick="closeWheel()">✕</span>
            <h3>🎡 Wheel of Fortune</h3>
            <div id="wheel-svg-wrap">
                <span id="wheel-pointer">🔻</span>
                <svg id="wheel-svg" viewBox="0 0 240 240"></svg>
            </div>
            <div id="wheel-spins-row">
                <span>Spins:</span>
                <span class="wheel-spin-dot" id="wheel-dot-0"></span>
                <span class="wheel-spin-dot" id="wheel-dot-1"></span>
                <span class="wheel-spin-dot" id="wheel-dot-2"></span>
            </div>
            <div id="wheel-timer-text">Next spin in —</div>
            <button id="wheel-spin-btn" onclick="spinWheel(false)">🎡 Spin for free</button>
            <button id="wheel-paid-spin-btn" onclick="spinWheel(true)">🪙 500 — spin for coins</button>
            <div id="wheel-last-win"></div>
        </div>
    </div>

    <!-- ═══ PRISMATIC CRATE OPEN (reuses lootbox-style visuals but its own overlay for extra FX) ═══ -->
    <div id="prismatic-open-overlay" class="overlay-backdrop" style="z-index:230;">
        <div class="generic-popup" id="prismatic-open-popup"
            style="text-align:center;background:linear-gradient(160deg,#4c1d95,#0f172a);border-color:#f0abfc;">
            <h2 style="color:#f0abfc;">💠 Prismatic Crate</h2>
            <div id="prismatic-box-stage" onclick="tapPrismaticCrate()" style="cursor:pointer;">
                <span id="prismatic-box-emoji" style="font-size:88px;display:block;margin:0 auto 10px;">💠</span>
                <div id="prismatic-tap-dots"
                    style="font-size:22px;letter-spacing:8px;color:#f0abfc;margin-bottom:8px;">○○○</div>
                <div id="prismatic-tap-hint" style="font-size:13px;color:rgba(255,255,255,0.55);">
                    {{ __('ui.bloom.tap_crate') }}</div>
            </div>
            <div id="prismatic-reward-stage" style="display:none;">
                <div id="prismatic-reward-list" style="display:flex;flex-direction:column;gap:10px;margin:10px 0;">
                </div>
            </div>
            <button class="popup-close-btn" id="prismatic-close-btn" style="display:none"
                onclick="closePrismaticCratePopup()">{{ __('ui.bloom.take') }} 🎉</button>
        </div>
    </div>

    <!-- ═══ PRISMATIC PASS PURCHASE POPUP ═══ -->
    <div class="overlay-backdrop" id="prismatic-pass-info-overlay">
        <div class="generic-popup" id="prismatic-pass-info-popup" style="text-align:center;">
            <h2 style="color:#f0abfc;">Prismatic Pass</h2>
            <div class="ppi-emojis">
                <span class="ppi-side">🔑</span>
                <span class="ppi-main">💠</span>
                <span class="ppi-side">🎁</span>
            </div>
            <div class="ppi-rewards">
                Rewards across all 35 pass levels:<br>
                • 🪙 Up to 7,500 coins<br>
                • 🎁 10 paid crates + 🪅 5 XP-crates<br>
                • 🔑 3 Prismatic Keys<br>
                • 🐉 3 Dragon Fruit seeds<br>
                • 🎲 3 random Epic plants<br>
                • 🌙 Final exclusive: Prismatic Moon
            </div>
            <button class="buy-btn purple-btn" id="prismatic-pass-buy-btn"
                style="width:100%;margin-top:16px;padding:13px;font-size:14px;" onclick="buyPrismaticPass()">Open for
                🪙10 000</button>
            <button class="popup-close-btn"
                onclick="closeOverlay('prismatic-pass-info-overlay')">{{ __('ui.bloom.close') }}</button>
        </div>
    </div>

    <div class="overlay-backdrop" id="spirit-grove-overlay" onclick="if(event.target===this)closeSpiritGrove()">
        <section class="generic-popup spirit-grove-popup" role="dialog" aria-modal="true" aria-labelledby="spirit-grove-title">
            <div class="spirit-grove-heading">
                <div><h2 id="spirit-grove-title">⚔️ {{ __('ui.bloom_messages.spirit_grove') }}</h2><p>{{ __('ui.bloom_messages.spirit_grove_hint') }}</p></div>
                <button type="button" class="panel-close-btn" onclick="closeSpiritGrove()" aria-label="{{ __('ui.bloom.close') }}">×</button>
            </div>
            <div id="spirit-grove-content"></div>
        </section>
    </div>
    <div id="toast"></div>
</div>
