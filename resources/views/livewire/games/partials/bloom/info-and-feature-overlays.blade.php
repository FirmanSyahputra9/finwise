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
