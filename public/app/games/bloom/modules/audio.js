const BATTLE_SOUND_STORAGE_KEY = "finwise_bloom_battle_sound_muted";
const BATTLE_SOUND_FILES = {
    "battle-start": "battle-start.mp3",
    "skill-charge": "skill-charge.mp3",
    "attack-melee": "attack-melee.mp3",
    "attack-ranged": "attack-ranged.mp3",
    "attack-magic": "attack-magic.mp3",
    "attack-breath": "attack-breath.mp3",
    "skill-heal": "skill-heal.mp3",
    "hit-impact": "hit-impact.mp3",
    "unit-defeat": "unit-defeat.mp3",
    "battle-victory": "battle-victory.mp3",
    "battle-defeat": "battle-defeat.mp3",
};
let battleSoundBaseUrl = "";
let battleSoundMuted = readBattleSoundMuted();
const battleSoundCache = new Map();
const activeBattleAudios = new Set();

function readBattleSoundMuted() {
    try {
        return localStorage.getItem(BATTLE_SOUND_STORAGE_KEY) === "1";
    } catch (_) {
        return false;
    }
}

// Crate popup state
let _ac;
function getAC() {
    if (!_ac) _ac = new (window.AudioContext || window.webkitAudioContext)();
    if (_ac.state === "suspended") _ac.resume();
    return _ac;
}
function playSound(type) {
    try {
        const ac = getAC(),
            now = ac.currentTime;
        if (type === "plant") {
            const o = ac.createOscillator(),
                g = ac.createGain();
            o.connect(g);
            g.connect(ac.destination);
            o.frequency.setValueAtTime(880, now);
            o.frequency.exponentialRampToValueAtTime(440, now + 0.1);
            g.gain.setValueAtTime(0.22, now);
            g.gain.exponentialRampToValueAtTime(0.001, now + 0.1);
            o.start(now);
            o.stop(now + 0.11);
        } else if (type === "harvest") {
            [0, 0.07, 0.15].forEach((t, i) => {
                const o = ac.createOscillator(),
                    g = ac.createGain();
                o.connect(g);
                g.connect(ac.destination);
                o.frequency.value = [523, 659, 784][i];
                g.gain.setValueAtTime(0.2, now + t);
                g.gain.exponentialRampToValueAtTime(0.001, now + t + 0.14);
                o.start(now + t);
                o.stop(now + t + 0.15);
            });
        } else if (type === "buy") {
            [0, 0.07, 0.14, 0.22].forEach((t, i) => {
                const o = ac.createOscillator(),
                    g = ac.createGain();
                o.type = "square";
                o.connect(g);
                g.connect(ac.destination);
                o.frequency.value = [330, 440, 554, 659][i];
                g.gain.setValueAtTime(0.1, now + t);
                g.gain.exponentialRampToValueAtTime(0.001, now + t + 0.12);
                o.start(now + t);
                o.stop(now + t + 0.13);
            });
        } else if (type === "sell") {
            [0, 0.06].forEach((t, i) => {
                const o = ac.createOscillator(),
                    g = ac.createGain();
                o.type = "triangle";
                o.connect(g);
                g.connect(ac.destination);
                o.frequency.value = [660, 990][i];
                g.gain.setValueAtTime(0.18, now + t);
                g.gain.exponentialRampToValueAtTime(0.001, now + t + 0.1);
                o.start(now + t);
                o.stop(now + t + 0.11);
            });
        } else if (type === "mutation") {
            [0, 0.09, 0.18].forEach((t, i) => {
                const o = ac.createOscillator(),
                    g = ac.createGain();
                o.type = "sine";
                o.connect(g);
                g.connect(ac.destination);
                o.frequency.value = [740, 988, 1318][i];
                g.gain.setValueAtTime(0.16, now + t);
                g.gain.exponentialRampToValueAtTime(0.001, now + t + 0.16);
                o.start(now + t);
                o.stop(now + t + 0.17);
            });
        } else if (type === "lootbox") {
            const len = Math.floor(ac.sampleRate * 0.35);
            const buf = ac.createBuffer(1, len, ac.sampleRate);
            const d = buf.getChannelData(0);
            for (let i = 0; i < len; i++)
                d[i] = (Math.random() * 2 - 1) * Math.exp(-i / (len * 0.15));
            const src = ac.createBufferSource(),
                g = ac.createGain();
            src.buffer = buf;
            src.connect(g);
            g.connect(ac.destination);
            g.gain.value = 0.35;
            src.start(now);
            src.stop(now + 0.35);
            const o = ac.createOscillator(),
                g2 = ac.createGain();
            o.frequency.value = 2400;
            o.connect(g2);
            g2.connect(ac.destination);
            g2.gain.setValueAtTime(0.28, now);
            g2.gain.exponentialRampToValueAtTime(0.001, now + 0.28);
            o.start(now);
            o.stop(now + 0.28);
        }
    } catch (_) {}
}

function loadBattleSoundConfig(root) {
    battleSoundBaseUrl = (root?.dataset.bloomSoundUrl || "").replace(/\/+$/, "");
    preloadBattleSounds();
}

function preloadBattleSounds() {
    if (!battleSoundBaseUrl || typeof Audio !== "function") return;
    for (const [key, filename] of Object.entries(BATTLE_SOUND_FILES)) {
        if (battleSoundCache.has(key)) continue;
        try {
            const audio = new Audio(`${battleSoundBaseUrl}/${filename}`);
            audio.preload = "auto";
            battleSoundCache.set(key, audio);
        } catch (_) {}
    }
}

function stopBattleSounds() {
    for (const audio of activeBattleAudios) {
        try {
            audio.pause();
            audio.currentTime = 0;
        } catch (_) {}
    }
    activeBattleAudios.clear();
}

function syncBattleSoundButton() {
    const button = document.querySelector(".battle-sound-toggle");
    if (!button) return;
    const label = bloomT(
        battleSoundMuted ? "msg_battle_sound_off" : "msg_battle_sound_on",
    );
    button.classList.toggle("is-muted", battleSoundMuted);
    button.setAttribute("aria-pressed", battleSoundMuted ? "true" : "false");
    button.setAttribute("aria-label", label);
    button.textContent = `${battleSoundMuted ? "🔇" : "🔊"} ${label}`;
}

function toggleBattleSound() {
    battleSoundMuted = !battleSoundMuted;
    try {
        localStorage.setItem(
            BATTLE_SOUND_STORAGE_KEY,
            battleSoundMuted ? "1" : "0",
        );
    } catch (_) {}
    if (battleSoundMuted) stopBattleSounds();
    else playBattleSound("battle-start", { volume: 0.35 });
    syncBattleSoundButton();
}

function playBattleSynthFallback(type) {
    try {
        const ac = getAC();
        const now = ac.currentTime;
        const notes = {
            "battle-start": [392, 523],
            "skill-charge": [330, 494, 659],
            "attack-melee": [240, 140],
            "attack-ranged": [720, 480],
            "attack-magic": [587, 880],
            "attack-breath": [196, 294, 147],
            "skill-heal": [523, 659, 784],
            "hit-impact": [160, 90],
            "unit-defeat": [280, 180, 110],
            "battle-victory": [523, 659, 784, 1046],
            "battle-defeat": [349, 311, 261],
        }[type] || [440];
        notes.forEach((freq, index) => {
            const osc = ac.createOscillator();
            const gain = ac.createGain();
            osc.type = type === "hit-impact" ? "triangle" : "sine";
            osc.frequency.setValueAtTime(freq, now + index * 0.06);
            gain.gain.setValueAtTime(0.14, now + index * 0.06);
            gain.gain.exponentialRampToValueAtTime(
                0.001,
                now + index * 0.06 + 0.14,
            );
            osc.connect(gain);
            gain.connect(ac.destination);
            osc.start(now + index * 0.06);
            osc.stop(now + index * 0.06 + 0.15);
        });
    } catch (_) {}
}

function playBattleSound(type, options = {}) {
    if (battleSoundMuted || document.hidden) return;
    const filename = BATTLE_SOUND_FILES[type];
    if (!filename || !battleSoundBaseUrl || typeof Audio !== "function") {
        playBattleSynthFallback(type);
        return;
    }
    try {
        const template = battleSoundCache.get(type);
        const src = `${battleSoundBaseUrl}/${filename}`;
        const audio = template?.cloneNode ? template.cloneNode() : new Audio(src);
        audio.src ||= src;
        audio.volume = Math.max(0, Math.min(1, options.volume ?? 0.65));
        audio.playbackRate = options.heavy
            ? 0.92
            : battleSpeed === 2
              ? 1.15
              : 1;
        const cleanup = () => activeBattleAudios.delete(audio);
        audio.addEventListener("ended", cleanup, { once: true });
        audio.addEventListener("error", cleanup, { once: true });
        activeBattleAudios.add(audio);
        const playPromise = audio.play();
        if (playPromise && typeof playPromise.catch === "function") {
            playPromise.catch(() => {
                cleanup();
                playBattleSynthFallback(type);
            });
        }
    } catch (_) {
        playBattleSynthFallback(type);
    }
}

// ═══════════════════════════════════════════════════════════
//  INVENTORY HELPERS
// ═══════════════════════════════════════════════════════════
