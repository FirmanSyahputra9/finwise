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
