export function bindPetInteractions() {
    const cat = document.getElementById('dashboard-cat');
    const preview = document.getElementById('profile-cat-preview');
    const swatches = document.querySelectorAll('[data-pet-kind][data-pet-color]');
    const sparkleControls = document.querySelectorAll('[data-sparkle-setting][data-sparkle-value]');
    const allowed = { coat: ['black', 'gray', 'white'], ball: ['pink', 'blue', 'yellow', 'purple'] };
    const sparkleAllowed = { type: ['heart', 'star', 'twinkle', 'flower'], count: ['4', '8', '12', '16'], color: ['pink', 'yellow', 'blue', 'purple', 'green', 'red'] };
    const sparkleDefault = { type: 'twinkle', count: '8', color: 'pink' };
    const getColor = (kind) => {
        try {
            const saved = localStorage.getItem(`finwise-cat-${kind}`);
            return allowed[kind].includes(saved) ? saved : (kind === 'coat' ? 'black' : 'pink');
        } catch (_) { return kind === 'coat' ? 'black' : 'pink'; }
    };
    const setColor = (kind, color) => {
        if (!allowed[kind]?.includes(color)) return;
        try { localStorage.setItem(`finwise-cat-${kind}`, color); } catch (_) {}
        document.querySelectorAll(`[data-pet-kind="${kind}"]`).forEach((swatch) => {
            swatch.setAttribute('aria-pressed', String(swatch.dataset.petColor === color));
        });
        if (cat) cat.dataset[kind] = color;
        if (preview) preview.dataset[kind] = color;
    };
    const getSparkleSetting = (setting) => {
        try {
            const value = localStorage.getItem(`finwise-cat-sparkle-${setting}`);
            return sparkleAllowed[setting].includes(value) ? value : sparkleDefault[setting];
        } catch (_) { return sparkleDefault[setting]; }
    };
    const setSparkleSetting = (setting, value) => {
        if (!sparkleAllowed[setting]?.includes(value)) return;
        try { localStorage.setItem(`finwise-cat-sparkle-${setting}`, value); } catch (_) {}
        document.querySelectorAll(`[data-sparkle-setting="${setting}"]`).forEach((control) => {
            control.setAttribute('aria-pressed', String(control.dataset.sparkleValue === value));
        });
    };

    if (preview) {
        preview.dataset.coat = getColor('coat');
        preview.dataset.ball = getColor('ball');
    }

    if (cat) {
        cat.dataset.coat = getColor('coat');
        cat.dataset.ball = getColor('ball');
    }

    swatches.forEach((swatch) => {
        const kind = swatch.dataset.petKind;
        const color = getColor(kind);
        swatch.setAttribute('aria-pressed', String(swatch.dataset.petColor === color));
        if (swatch.dataset.bound === 'true') return;
        swatch.dataset.bound = 'true';
        swatch.addEventListener('click', () => setColor(kind, swatch.dataset.petColor));
    });

    sparkleControls.forEach((control) => {
        const setting = control.dataset.sparkleSetting;
        control.setAttribute('aria-pressed', String(control.dataset.sparkleValue === getSparkleSetting(setting)));
        if (control.dataset.sparkleBound === 'true') return;
        control.dataset.sparkleBound = 'true';
        control.addEventListener('click', () => setSparkleSetting(setting, control.dataset.sparkleValue));
    });

    if (!cat) return;

    const catSound = new Audio(cat.dataset.sound);
    catSound.preload = 'auto';
    catSound.addEventListener('play', () => cat.classList.add('cat-speaking'));
    const stopCatSpeaking = () => cat.classList.remove('cat-speaking');
    catSound.addEventListener('ended', stopCatSpeaking);
    catSound.addEventListener('pause', stopCatSpeaking);
    catSound.addEventListener('error', stopCatSpeaking);

    if (cat.dataset.interactive !== 'true') {
        cat.dataset.interactive = 'true';

        cat.addEventListener('pointermove', (event) => {
            const bounds = cat.getBoundingClientRect();
            const x = Math.max(-3, Math.min(3, ((event.clientX - bounds.left) / bounds.width - 0.5) * 6));
            const y = Math.max(-2, Math.min(2, ((event.clientY - bounds.top) / bounds.height - 0.37) * 4));
            cat.style.setProperty('--cat-gaze-x', `${x}px`);
            cat.style.setProperty('--cat-gaze-y', `${y}px`);
        });
        cat.addEventListener('pointerleave', () => {
            cat.style.setProperty('--cat-gaze-x', '0px');
            cat.style.setProperty('--cat-gaze-y', '0px');
        });

        const showSparkles = (event) => {
            const types = { heart: '♥', star: '★', twinkle: '✦', flower: '❀' };
            const colors = { pink: '#e5516b', yellow: '#eabf37', blue: '#3984d8', purple: '#9272dc', green: '#00a982', red: '#e66e70' };
            const type = getSparkleSetting('type');
            const count = Number(getSparkleSetting('count'));
            const color = colors[getSparkleSetting('color')];
            const bounds = cat.getBoundingClientRect();
            const originX = Number.isFinite(event?.clientX) && event.clientX ? event.clientX : bounds.left + bounds.width / 2;
            const originY = Number.isFinite(event?.clientY) && event.clientY ? event.clientY : bounds.top + bounds.height / 2;
            const layer = document.createElement('div');
            layer.className = 'cat-sparkle-layer';
            layer.setAttribute('aria-hidden', 'true');

            for (let index = 0; index < count; index += 1) {
                const angle = (Math.PI * 2 * index / count) + (Math.random() - .5) * .28;
                const startDistance = 24 + Math.random() * 22;
                const startX = Math.cos(angle) * startDistance;
                const startY = Math.sin(angle) * startDistance;
                const endX = startX + Math.cos(angle) * (18 + Math.random() * 24);
                const endY = startY - (58 + Math.random() * 58);
                const particle = document.createElement('span');
                particle.className = 'cat-sparkle-particle';
                particle.textContent = types[type];
                particle.style.left = `${originX}px`;
                particle.style.top = `${originY}px`;
                particle.style.setProperty('--sparkle-color', color);
                particle.style.setProperty('--sparkle-start-x', `${startX}px`);
                particle.style.setProperty('--sparkle-start-y', `${startY}px`);
                particle.style.setProperty('--sparkle-mid-x', `${startX + (endX - startX) * .72}px`);
                particle.style.setProperty('--sparkle-mid-y', `${startY + (endY - startY) * .72}px`);
                particle.style.setProperty('--sparkle-end-x', `${endX}px`);
                particle.style.setProperty('--sparkle-end-y', `${endY}px`);
                particle.style.animationDelay = `${index * 48}ms`;
                layer.append(particle);
            }

            document.body.append(layer);
            window.setTimeout(() => layer.remove(), 2400);
        };

        const play = (event) => {
            showSparkles(event);
            catSound.currentTime = 0;
            catSound.play().catch(stopCatSpeaking);
            cat.classList.remove('cat-playing');
            void cat.getBoundingClientRect();
            cat.classList.add('cat-playing');
            window.setTimeout(() => cat.classList.remove('cat-playing'), 1800);
        };
        cat.addEventListener('click', play);
        cat.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                play();
            }
        });
    }

}
