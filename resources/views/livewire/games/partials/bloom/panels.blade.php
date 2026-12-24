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
