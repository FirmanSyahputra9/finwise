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

    @include('livewire.games.partials.bloom.panels')
    @include('livewire.games.partials.bloom.loot-and-leaderboard-overlays')
    @include('livewire.games.partials.bloom.info-and-feature-overlays')
    <div id="toast"></div>
</div>
