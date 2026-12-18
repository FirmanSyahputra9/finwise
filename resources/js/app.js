import './voice-calls.js';
import './mario-game.js';
import './quiz-token-suggestions.js';

function bindQuizCardInteractions() {
    if (document.documentElement.dataset.quizCardInteractionsBound === 'true') return;
    document.documentElement.dataset.quizCardInteractionsBound = 'true';

    const closeMenu = (menu) => {
        menu.querySelector('[data-quiz-card-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        const panel = menu.querySelector('[data-quiz-card-menu-panel]');
        if (panel) panel.hidden = true;
    };

    document.addEventListener('click', (event) => {
        const expandButton = event.target.closest('[data-quiz-card-toggle]');
        if (expandButton) {
            const card = expandButton.closest('[data-quiz-card]');
            const expanded = expandButton.getAttribute('aria-expanded') !== 'true';
            expandButton.setAttribute('aria-expanded', String(expanded));
            const label = expanded ? expandButton.dataset.lessLabel : expandButton.dataset.moreLabel;
            expandButton.title = label;
            expandButton.setAttribute('aria-label', label);
            card?.querySelector('[data-quiz-card-title]')?.classList.toggle('line-clamp-none', expanded);
            card?.querySelector('[data-quiz-card-title]')?.classList.toggle('line-clamp-2', !expanded);
            card?.querySelector('[data-quiz-card-description]')?.classList.toggle('line-clamp-1', !expanded);
            card?.querySelector('[data-quiz-card-expand-icon]')?.classList.toggle('hidden', expanded);
            card?.querySelector('[data-quiz-card-collapse-icon]')?.classList.toggle('hidden', !expanded);
        }

        const menuToggle = event.target.closest('[data-quiz-card-menu-toggle]');
        const activeMenu = menuToggle?.closest('[data-quiz-card-menu]');
        document.querySelectorAll('[data-quiz-card-menu]').forEach((menu) => {
            if (menu !== activeMenu) closeMenu(menu);
        });
        if (activeMenu) {
            const expanded = menuToggle.getAttribute('aria-expanded') !== 'true';
            menuToggle.setAttribute('aria-expanded', String(expanded));
            const panel = activeMenu.querySelector('[data-quiz-card-menu-panel]');
            if (panel) panel.hidden = !expanded;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('[data-quiz-card-menu]').forEach(closeMenu);
    });
}

bindQuizCardInteractions();

function bindLandingAppearance() {
    const controls = [...document.querySelectorAll('[data-landing-appearance][data-value]')];
    if (controls.length === 0 || document.documentElement.dataset.landingAppearanceBound === 'true') return;
    document.documentElement.dataset.landingAppearanceBound = 'true';

    const allowed = {
        theme: ['light', 'dark'],
        accent: ['green', 'blue', 'pink', 'purple', 'orange', 'red'],
        pattern: ['none', 'fuzzy-duck-40', 'rare-snake-68'],
    };
    const read = () => {
        try { return JSON.parse(localStorage.getItem('finwise-appearance') || '{}'); }
        catch (_) { return {}; }
    };
    const apply = (appearance) => {
        const settings = { ...appearance };
        Object.entries(allowed).forEach(([key, values]) => {
            const fallback = key === 'theme' ? 'light' : key === 'accent' ? 'green' : 'none';
            settings[key] = values.includes(settings[key]) ? settings[key] : fallback;
            if (key === 'pattern' && settings[key] === 'none') delete document.documentElement.dataset.pattern;
            else document.documentElement.dataset[key] = settings[key];
        });
        controls.forEach((control) => {
            control.setAttribute('aria-pressed', String(settings[control.dataset.landingAppearance] === control.dataset.value));
        });
        return settings;
    };

    apply(read());
    controls.forEach((control) => control.addEventListener('click', () => {
        const settings = apply({ ...read(), [control.dataset.landingAppearance]: control.dataset.value });
        try { localStorage.setItem('finwise-appearance', JSON.stringify(settings)); } catch (_) {}
    }));
}

function bindLandingDrawer() {
    const opener = document.querySelector('[data-landing-drawer-open]');
    const drawer = document.querySelector('[data-landing-drawer]');
    if (!opener || !drawer || drawer.dataset.bound === 'true') return;
    drawer.dataset.bound = 'true';

    const panel = drawer.querySelector('[role="dialog"]');
    const menuIcon = opener.querySelector('[data-landing-menu-icon]');
    const closeIcon = opener.querySelector('[data-landing-close-icon]');
    let previousOverflow = '';
    let closeTimer = null;
    let idleTimer = null;
    const wake = () => {
        window.clearTimeout(idleTimer);
        opener.classList.remove('is-idle');
    };
    const scheduleIdle = () => {
        window.clearTimeout(idleTimer);
        idleTimer = window.setTimeout(() => {
            if (drawer.hidden && !opener.matches(':hover, :focus-visible')) opener.classList.add('is-idle');
        }, 250);
    };
    const close = () => {
        drawer.classList.remove('is-open');
        opener.setAttribute('aria-expanded', 'false');
        opener.setAttribute('aria-label', opener.dataset.openLabel);
        opener.title = opener.dataset.openLabel;
        menuIcon?.classList.remove('hidden');
        closeIcon?.classList.add('hidden');
        document.body.style.overflow = previousOverflow;
        window.clearTimeout(closeTimer);
        closeTimer = window.setTimeout(() => { drawer.hidden = true; }, 220);
        opener.focus({ preventScroll: true });
        scheduleIdle();
    };
    opener.addEventListener('pointerenter', wake);
    opener.addEventListener('pointerleave', scheduleIdle);
    opener.addEventListener('focus', wake);
    opener.addEventListener('blur', scheduleIdle);
    opener.addEventListener('touchstart', wake, { passive: true });
    opener.addEventListener('touchend', scheduleIdle, { passive: true });
    opener.addEventListener('click', () => {
        wake();
        if (!drawer.hidden && drawer.classList.contains('is-open')) {
            close();
            return;
        }
        window.clearTimeout(closeTimer);
        previousOverflow = document.body.style.overflow;
        drawer.hidden = false;
        document.body.style.overflow = 'hidden';
        opener.setAttribute('aria-expanded', 'true');
        opener.setAttribute('aria-label', opener.dataset.closeLabel);
        opener.title = opener.dataset.closeLabel;
        menuIcon?.classList.add('hidden');
        closeIcon?.classList.remove('hidden');
        requestAnimationFrame(() => {
            drawer.classList.add('is-open');
            (panel.querySelector('select, button, a[href]') || panel).focus({ preventScroll: true });
        });
    });
    drawer.querySelectorAll('[data-landing-drawer-close]').forEach((button) => button.addEventListener('click', close));
    document.addEventListener('keydown', (event) => {
        if (drawer.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }
        if (event.key !== 'Tab') return;
        const focusable = [...panel.querySelectorAll('a[href], button:not(:disabled), select:not(:disabled), [tabindex="0"]')];
        if (focusable.length === 0) return;
        const first = focusable[0];
        const last = focusable.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
    scheduleIdle();
}

function bindLandingMotion() {
    const elements = [...document.querySelectorAll('[data-landing-reveal]:not([data-landing-reveal-bound])')];
    if (elements.length === 0) return;

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
        elements.forEach((element) => {
            element.classList.add('is-visible');
            element.dataset.landingRevealBound = 'true';
        });
        return;
    }

    document.documentElement.classList.add('landing-motion-ready');
    const observer = new IntersectionObserver((entries, currentObserver) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            currentObserver.unobserve(entry.target);
        });
    }, { threshold: 0.16, rootMargin: '0px 0px -36px 0px' });

    elements.forEach((element, index) => {
        element.dataset.landingRevealBound = 'true';
        element.style.setProperty('--reveal-delay', `${Math.min(index % 3, 2) * 90}ms`);
        observer.observe(element);
    });

    document.querySelectorAll('[data-landing-tilt]:not([data-landing-tilt-bound])').forEach((card) => {
        card.dataset.landingTiltBound = 'true';
        if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
        card.addEventListener('pointermove', (event) => {
            const bounds = card.getBoundingClientRect();
            const x = (event.clientX - bounds.left) / bounds.width - 0.5;
            const y = (event.clientY - bounds.top) / bounds.height - 0.5;
            card.style.setProperty('--tilt-x', `${-y * 3}deg`);
            card.style.setProperty('--tilt-y', `${x * 4}deg`);
        });
        card.addEventListener('pointerleave', () => {
            card.style.setProperty('--tilt-x', '0deg');
            card.style.setProperty('--tilt-y', '0deg');
        });
    });
}

window.finwiseToast = window.finwiseToast || {
    show(message, type = 'success', duration = 3000, key = null) {
        window.dispatchEvent(new CustomEvent('app-toast', { detail: { message, type, duration, key } }));
    },
    dismiss(key = null) {
        window.dispatchEvent(new CustomEvent('app-toast-dismiss', { detail: { key } }));
    },
};

function bindNotificationToast() {
    if (document.documentElement.dataset.notificationToastBound === 'true') return;
    document.documentElement.dataset.notificationToastBound = 'true';

    const queue = [];
    let active = false;
    let activeDetail = null;
    let activeStartedAt = 0;
    let timer = null;
    let hideTimer = null;
    let replacementTimer = null;

    const finish = () => {
        const card = document.querySelector('[data-notification-toast-card]');
        if (card) {
            card.classList.remove('is-visible');
            card.classList.add('is-hiding');
        }
        window.clearTimeout(timer);
        window.clearTimeout(hideTimer);
        window.clearTimeout(replacementTimer);
        replacementTimer = null;
        hideTimer = window.setTimeout(() => {
            if (card) {
                card.classList.add('hidden');
                card.classList.remove('is-hiding');
            }
            active = false;
            activeDetail = null;
            showNext();
        }, 250);
    };

    const updateActiveToast = (detail, card, title) => {
        const type = detail.type || 'success';
        activeDetail = detail;
        title.textContent = detail.title || detail.message || '';
        card.dataset.toastType = type;
        const spinner = card.querySelector('[data-notification-toast-spinner]');
        if (spinner) spinner.style.display = type === 'loading' ? 'inline-block' : 'none';
        const check = card.querySelector('[data-notification-toast-check]');
        if (check) check.style.display = type === 'success' ? 'inline-flex' : 'none';

        window.clearTimeout(timer);
        if (detail.duration !== 0) timer = window.setTimeout(finish, detail.duration || 3500);
    };

    const showNext = () => {
        if (active || queue.length === 0) return;
        const host = document.querySelector('[data-notification-toast]');
        const card = host?.querySelector('[data-notification-toast-card]');
        const title = host?.querySelector('[data-notification-toast-title]');
        if (!host || !card || !title) return;

        const detail = queue.shift();
        activeStartedAt = performance.now();
        updateActiveToast(detail, card, title);
        card.classList.remove('hidden', 'is-hiding');
        active = true;
        requestAnimationFrame(() => card.classList.add('is-visible'));
    };

    const enqueue = (detail) => {
        if (!detail) return;
        if (detail.key) {
            for (let index = queue.length - 1; index >= 0; index -= 1) {
                if (queue[index].key === detail.key) queue.splice(index, 1);
            }
        }
        if (detail.key && active && activeDetail?.key === detail.key) {
            const minimumVisibleTime = activeDetail.minDuration || 0;
            const elapsed = performance.now() - activeStartedAt;
            const remaining = Math.max(0, minimumVisibleTime - elapsed);
            const card = document.querySelector('[data-notification-toast-card]');
            const title = card?.querySelector('[data-notification-toast-title]');
            if (!card || !title) return;
            const replace = () => {
                replacementTimer = null;
                if (active && activeDetail?.key === detail.key) updateActiveToast(detail, card, title);
            };
            window.clearTimeout(replacementTimer);
            if (remaining > 0) replacementTimer = window.setTimeout(replace, remaining);
            else replace();
            return;
        }
        queue.push(detail);
        showNext();
    };

    const dismiss = (key = null) => {
        for (let index = queue.length - 1; index >= 0; index -= 1) {
            if (!key || queue[index].key === key) queue.splice(index, 1);
        }
        if (active && (!key || activeDetail?.key === key)) finish();
    };

    window.addEventListener('app-toast', (event) => enqueue(event.detail));
    window.addEventListener('app-toast-dismiss', (event) => dismiss(event.detail?.key || null));
    window.addEventListener('notification-arrived', (event) => {
        const sound = document.querySelector('[data-notification-sound]');
        if (sound) {
            sound.currentTime = 0;
            sound.play().catch(() => {});
        }
        (event.detail?.notifications || []).forEach((notification) => enqueue({ ...notification, type: 'success', duration: 5000 }));
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest?.('[data-notification-toast-close]') || !active) return;
        finish();
    });
}

bindNotificationToast();

function bindPasswordVisibility() {
    if (document.documentElement.dataset.passwordVisibilityBound === 'true') return;
    document.documentElement.dataset.passwordVisibilityBound = 'true';

    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-password-toggle]');
        if (!button) return;

        const wrapper = button.parentElement;
        const input = wrapper?.querySelector('[data-password-input]');
        if (!input) return;

        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', show ? button.dataset.hideLabel : button.dataset.showLabel);
        button.title = show ? button.dataset.hideLabel : button.dataset.showLabel;
        wrapper.querySelector('[data-password-eye-show]')?.classList.toggle('hidden', show);
        wrapper.querySelector('[data-password-eye-hide]')?.classList.toggle('hidden', !show);
        input.focus({ preventScroll: true });
    });
}

function bindZoomLock() {
    if (document.documentElement.dataset.zoomLockBound === 'true') return;
    document.documentElement.dataset.zoomLockBound = 'true';

    const isLocked = () => document.documentElement.dataset.disableZoom === 'true';
    const preventZoom = (event) => {
        if (isLocked() && event.cancelable) event.preventDefault();
    };

    document.addEventListener('touchmove', (event) => {
        if (isLocked() && event.touches?.length > 1 && event.cancelable) event.preventDefault();
    }, { capture: true, passive: false });
    ['gesturestart', 'gesturechange', 'gestureend'].forEach((name) => {
        document.addEventListener(name, preventZoom, { capture: true, passive: false });
    });
    document.addEventListener('wheel', (event) => {
        if (isLocked() && (event.ctrlKey || event.metaKey) && event.cancelable) event.preventDefault();
    }, { capture: true, passive: false });
    document.addEventListener('keydown', (event) => {
        if (!isLocked() || !(event.ctrlKey || event.metaKey)) return;
        if (['+', '-', '=', '0'].includes(event.key) || ['NumpadAdd', 'NumpadSubtract', 'Numpad0'].includes(event.code)) {
            event.preventDefault();
        }
    }, true);
}

function bindDashboardCat() {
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

function bindProfilePhotoInput() {
    const input = document.querySelector('[data-profile-photo-input]');
    if (!input || input.dataset.bound === 'true') return;
    input.dataset.bound = 'true';

    input.addEventListener('change', async () => {
        const file = input.files?.[0];
        if (!file) return;

        const status = input.closest('div')?.querySelector('[data-profile-photo-status]');
        const toastKey = 'profile-photo';
        const setStatus = (message, type = 'success', duration = 3000) => {
            if (status) status.textContent = message;
            if (message) window.finwiseToast.show(message, type, duration, toastKey);
            else window.finwiseToast.dismiss(toastKey);
        };
        const conversionError = input.dataset.photoError || 'Could not convert this image to WebP.';
        const uploadError = input.dataset.photoUploadError || 'Could not upload this photo. Please try again.';
        const saveError = input.dataset.photoSaveError || 'Could not save this photo. Please try again.';

        let bitmap;
        try {
            if (!file.type.startsWith('image/')) throw new Error(conversionError);
            setStatus(input.dataset.photoCrop || 'Adjust the crop, then save.', 'info');

            bitmap = await createImageBitmap(file);
            const modal = input.parentElement.querySelector('[data-photo-crop-modal]');
            const canvas = modal.querySelector('[data-photo-crop-canvas]');
            const context = canvas.getContext('2d');
            if (!context) throw new Error(conversionError);
            const zoom = modal.querySelector('[data-photo-crop-zoom]');
            zoom.value = '1';
            const cropSize = canvas.width;
            let scale = Math.max(cropSize / bitmap.width, cropSize / bitmap.height);
            let offsetX = (cropSize - bitmap.width * scale) / 2;
            let offsetY = (cropSize - bitmap.height * scale) / 2;
            const draw = () => {
                context.clearRect(0, 0, cropSize, cropSize);
                context.fillStyle = '#f1f5f9';
                context.fillRect(0, 0, cropSize, cropSize);
                context.drawImage(bitmap, offsetX, offsetY, bitmap.width * scale, bitmap.height * scale);
            };
            const clamp = () => {
                const width = bitmap.width * scale;
                const height = bitmap.height * scale;
                offsetX = Math.min(0, Math.max(cropSize - width, offsetX));
                offsetY = Math.min(0, Math.max(cropSize - height, offsetY));
            };
            let dragging = false;
            let pointer = null;
            const canvasPoint = (event) => {
                const bounds = canvas.getBoundingClientRect();
                return {
                    x: (event.clientX - bounds.left) * cropSize / bounds.width,
                    y: (event.clientY - bounds.top) * cropSize / bounds.height,
                };
            };
            const move = (event) => {
                if (!dragging || !pointer) return;
                const point = canvasPoint(event);
                offsetX += point.x - pointer.x;
                offsetY += point.y - pointer.y;
                pointer = point;
                clamp(); draw();
            };
            const endDrag = () => { dragging = false; pointer = null; };
            canvas.onpointerdown = (event) => {
                dragging = true;
                pointer = canvasPoint(event);
                canvas.setPointerCapture(event.pointerId);
            };
            canvas.onpointermove = move;
            canvas.onpointerup = endDrag;
            canvas.onpointercancel = endDrag;
            zoom.oninput = () => {
                const oldScale = scale;
                const centerX = (cropSize / 2 - offsetX) / oldScale;
                const centerY = (cropSize / 2 - offsetY) / oldScale;
                scale = Math.max(cropSize / bitmap.width, cropSize / bitmap.height) * Number(zoom.value);
                offsetX = cropSize / 2 - centerX * scale;
                offsetY = cropSize / 2 - centerY * scale;
                clamp(); draw();
            };
            const cleanup = () => {
                modal.hidden = true;
                zoom.oninput = null;
                canvas.onpointerdown = canvas.onpointermove = canvas.onpointerup = canvas.onpointercancel = null;
                bitmap.close();
            };
            modal.hidden = false;
            draw();

            const result = await new Promise((resolve) => {
                modal.querySelector('[data-photo-crop-cancel]').onclick = () => resolve(null);
                modal.querySelector('[data-photo-crop-save]').onclick = async () => {
                    setStatus(input.dataset.photoConverting || 'Converting photo to WebP…', 'loading', 0);
                    const output = document.createElement('canvas');
                    output.width = output.height = 1024;
                    const out = output.getContext('2d');
                    const sourceX = -offsetX / scale;
                    const sourceY = -offsetY / scale;
                    const sourceSize = cropSize / scale;
                    out.drawImage(bitmap, sourceX, sourceY, sourceSize, sourceSize, 0, 0, output.width, output.height);
                    try {
                        let blob = null;
                        for (const quality of [.86, .76, .66, .56]) {
                            blob = await new Promise((done) => output.toBlob(done, 'image/webp', quality));
                            if (blob && blob.size <= 1.5 * 1024 * 1024) break;
                        }
                        resolve(blob);
                    }
                    catch (_) { resolve(null); }
                };
            });
            cleanup();
            if (!result) { setStatus(''); return; }
            if (result.type !== 'image/webp' || result.size > 1.5 * 1024 * 1024) throw new Error(conversionError);

            setStatus(input.dataset.photoUploading || 'Uploading photo…', 'loading', 0);
            const form = new FormData();
            form.append('photo', result, `profile-${Date.now()}.webp`);
            const response = await fetch(input.dataset.photoUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Accept': 'application/json',
                },
                body: form,
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(payload.message || payload.errors?.photo?.[0] || uploadError);

            const avatar = document.querySelector('[data-profile-avatar]');
            if (avatar && payload.url) {
                avatar.innerHTML = '';
                const image = document.createElement('img');
                image.src = payload.url;
                image.alt = input.dataset.photoAlt || 'Profile photo';
                image.className = 'h-full w-full object-cover';
                avatar.append(image);
            }
            setStatus(payload.message || input.dataset.photoSaved || 'Profile photo saved.');
        } catch (error) {
            setStatus(error.message || saveError, 'error');
            if (bitmap && !bitmap.closed) bitmap.close();
        } finally {
            input.value = '';
        }
    });
}

async function compressChatPhoto(file) {
    const bitmap = await createImageBitmap(file);
    try {
        let best = null;
        for (const maxDimension of [1600, 1400, 1200, 1000, 800]) {
            const ratio = Math.min(1, maxDimension / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * ratio));
            canvas.height = Math.max(1, Math.round(bitmap.height * ratio));
            const context = canvas.getContext('2d');
            if (!context) throw new Error('Canvas is unavailable.');
            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

            for (const quality of [.84, .74, .64, .54]) {
                const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
                if (!blob || blob.type !== 'image/webp') throw new Error('WebP encoding is unavailable.');
                if (!best || blob.size < best.size) best = blob;
                if (blob.size <= 1.5 * 1024 * 1024) return blob;
            }
        }

        if (!best || best.size > 5 * 1024 * 1024) throw new Error('The compressed photo is too large.');
        return best;
    } finally {
        bitmap.close();
    }
}

function bindChatPhotoInputs() {
    if (document.documentElement.dataset.chatPhotoBound === 'true') return;
    document.documentElement.dataset.chatPhotoBound = 'true';
    let queueActive = false;

    document.addEventListener('change', async (event) => {
        const input = event.target.closest?.('[data-chat-photo-input]');
        if (!input) return;
        event.preventDefault();
        event.stopImmediatePropagation();

        const files = Array.from(input.files || []);
        input.value = '';
        if (files.length === 0) return;

        const form = input.closest('form');
        const queue = form.querySelector('[data-chat-photo-queue]');
        const sendButton = form.querySelector('[data-chat-send-button]');
        if (form.dataset.photoQueueActive === 'true') {
            window.finwiseToast.show(input.dataset.chatPhotoBusy || 'Wait for the current photo queue to finish.', 'info', 4000);
            return;
        }
        const queuedCount = Number(form.dataset.photoCount || 0);
        if (files.length + queuedCount > 20) {
            window.finwiseToast.show(input.dataset.chatPhotoLimitError || 'You can send up to 20 photos in one message.', 'error', 5000);
            return;
        }

        const component = window.Livewire?.all().find((item) => item.el.contains(input));
        const wire = component?.$wire;
        if (!wire?.uploadMultiple) {
            window.finwiseToast.show(input.dataset.chatPhotoError || 'Could not process this photo.', 'error', 5000);
            return;
        }

        form.dataset.photoQueueActive = 'true';
        queueActive = true;
        input.disabled = true;
        sendButton.disabled = true;
        queue.hidden = false;

        const total = queuedCount + files.length;
        let completed = queuedCount;
        let failed = 0;
        let cancelled = false;
        const counter = queue.querySelector('[data-chat-photo-count]');
        const state = queue.querySelector('[data-chat-photo-state]');
        const track = queue.querySelector('[data-chat-photo-progress]');
        const bar = queue.querySelector('[data-chat-photo-progress-bar]');
        const cancelButton = queue.querySelector('[data-chat-photo-cancel]');
        const temporaryNames = form._chatTemporaryPhotoNames ??= [];
        state.textContent = input.dataset.chatPhotoConverting || 'Compressing photos to WebP…';
        bar.style.width = `${total > 0 ? (completed / total) * 100 : 0}%`;

        const cancelQueue = () => {
            if (cancelled) return;
            cancelled = true;
            wire.cancelUpload('photos');
            temporaryNames.splice(0).forEach((filename) => wire.removeUpload('photos', filename));
            form.dataset.photoCount = '0';
            cancelButton.onclick = null;
            queue.hidden = true;
        };
        cancelButton.onclick = cancelQueue;

        const updateProgress = (currentProgress = 0) => {
            counter.textContent = `${Math.min(total, completed + (completed < total ? 1 : 0))}/${total}`;
            const percentage = ((completed + currentProgress / 100) / total) * 100;
            bar.style.width = `${Math.min(100, percentage)}%`;
            track.setAttribute('aria-valuenow', String(Math.round(Math.min(100, percentage))));
        };
        updateProgress();

        for (let index = 0; index < files.length; index++) {
            if (cancelled) break;
            const file = files[index];
            updateProgress();

            try {
                if (!file.type.startsWith('image/')) throw new Error('Unsupported photo.');
                const blob = await compressChatPhoto(file);
                const converted = new File([blob], `chat-photo-${Date.now()}-${index}.webp`, { type: 'image/webp' });
                if (cancelled) break;
                state.textContent = input.dataset.chatPhotoUploading || 'Uploading photo…';
                await new Promise((resolve, reject) => {
                    wire.uploadMultiple(
                        'photos',
                        [converted],
                        (filenames) => {
                            const uploadedNames = Array.isArray(filenames) ? filenames : [filenames];
                            if (cancelled) uploadedNames.forEach((filename) => wire.removeUpload('photos', filename));
                            else temporaryNames.push(...uploadedNames);
                            resolve();
                        },
                        () => reject(new Error('Upload failed.')),
                        (progressEvent) => updateProgress(progressEvent.detail?.progress ?? 0),
                        () => reject(new Error('Upload cancelled.')),
                    );
                });
                if (cancelled) break;
                form.dataset.photoCount = String(Number(form.dataset.photoCount || 0) + 1);
            } catch (_) {
                if (cancelled) break;
                failed++;
                bar.classList.add('bg-red-500');
            }
            completed++;
            updateProgress();
            state.textContent = index < files.length - 1
                ? (input.dataset.chatPhotoConverting || 'Compressing photos to WebP…')
                : (failed > 0 ? (input.dataset.chatPhotoFailed || 'Some photos could not be processed.') : (input.dataset.chatPhotoReady || 'Photos ready to send'));
        }

        input.disabled = false;
        sendButton.disabled = false;
        delete form.dataset.photoQueueActive;
        queueActive = false;
    }, true);

    document.addEventListener('paste', (event) => {
        const form = event.target?.closest?.('[data-chat-composer]');
        if (!form) return;

        const clipboard = event.clipboardData;
        const itemFiles = Array.from(clipboard?.items || [])
            .filter((item) => item.kind === 'file' && item.type.startsWith('image/'))
            .map((item) => item.getAsFile())
            .filter(Boolean);
        // Some mobile keyboards expose pasted stickers through files instead of items.
        const files = itemFiles.length > 0 ? itemFiles : Array.from(clipboard?.files || [])
            .filter((file) => file.type.startsWith('image/'));
        const input = form.querySelector('[data-chat-photo-input]');
        if (files.length === 0 || !input || typeof DataTransfer === 'undefined') return;

        event.preventDefault();
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        const textarea = form.querySelector('textarea');
        const pastedText = clipboard?.getData('text/plain');
        if (textarea && pastedText) {
            textarea.setRangeText(pastedText, textarea.selectionStart, textarea.selectionEnd, 'end');
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        }

        input.files = transfer.files;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest?.('[data-chat-composer]');
        if (queueActive || form?.dataset.photoQueueActive === 'true') {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);

    document.addEventListener('chat-photos-sent', () => {
        const queue = document.querySelector('[data-chat-photo-queue]');
        if (queue) {
            queue.hidden = true;
            const progress = queue.querySelector('[data-chat-photo-progress-bar]');
            if (progress) progress.style.width = '0%';
            const cancelButton = queue.querySelector('[data-chat-photo-cancel]');
            if (cancelButton) cancelButton.onclick = null;
        }
        const form = document.querySelector('[data-chat-composer]');
        if (form) {
            delete form.dataset.photoCount;
            form._chatTemporaryPhotoNames = [];
        }
    });
}

function bindChatComposerKeyboard() {
    if (document.documentElement.dataset.chatComposerKeyboardBound === 'true') return;
    document.documentElement.dataset.chatComposerKeyboardBound = 'true';

    document.addEventListener('keydown', (event) => {
        const textarea = event.target.closest?.('[data-chat-composer] textarea');
        if (!textarea || event.defaultPrevented || event.key !== 'Enter' || event.shiftKey || event.isComposing || event.keyCode === 229) return;

        event.preventDefault();
        textarea.closest('form')?.requestSubmit();
    });
}

function bindChatMentions() {
    if (document.documentElement.dataset.chatMentionsBound === 'true') return;
    document.documentElement.dataset.chatMentionsBound = 'true';

    const close = (form) => {
        const list = form?.querySelector('[data-chat-mention-list]');
        if (!list) return;
        list.hidden = true;
        list.replaceChildren();
        if (form._chatMentionState) form._chatMentionState.open = false;
    };

    const choose = (form, index) => {
        const state = form?._chatMentionState;
        const textarea = form?.querySelector('[data-chat-mention-input]');
        const item = state?.matches?.[index];
        if (!state || !textarea || !item) return;
        textarea.setRangeText(`${item.token} `, state.start, state.end, 'end');
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
        close(form);
        textarea.focus();
    };

    document.addEventListener('input', (event) => {
        const textarea = event.target.closest?.('[data-chat-mention-input]');
        const form = textarea?.closest('[data-chat-composer]');
        if (!textarea || !form) return;

        let state = form._chatMentionState;
        if (!state) {
            try {
                state = { options: JSON.parse(form.dataset.chatMentionOptions || '[]'), matches: [], active: 0, start: 0, end: 0, open: false };
            } catch (_) {
                state = { options: [], matches: [], active: 0, start: 0, end: 0, open: false };
            }
            form._chatMentionState = state;
        }

        const before = textarea.value.slice(0, textarea.selectionStart);
        const match = before.match(/(^|\s)@([^\s@]*)$/u);
        const list = form.querySelector('[data-chat-mention-list]');
        if (!match || !list) { close(form); return; }

        state.start = textarea.selectionStart - match[0].length + match[1].length;
        state.end = textarea.selectionStart;
        state.matches = state.options.filter((item) => item.search.toLocaleLowerCase().includes(match[2].toLocaleLowerCase()));
        state.active = 0;
        state.open = state.matches.length > 0;
        list.replaceChildren();
        state.matches.forEach((item, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.role = 'option';
            button.dataset.chatMentionIndex = String(index);
            button.className = 'block w-full rounded-lg px-3 py-2 text-left text-sm text-dark hover:bg-light';
            button.textContent = item.label;
            list.append(button);
        });
        list.hidden = !state.open;
    });

    document.addEventListener('keydown', (event) => {
        const textarea = event.target.closest?.('[data-chat-mention-input]');
        const form = textarea?.closest('[data-chat-composer]');
        const state = form?._chatMentionState;
        if (!state?.open) {
            if (event.key === 'Escape' && form) close(form);
            return;
        }

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            state.active = (state.active + step + state.matches.length) % state.matches.length;
            form.querySelectorAll('[data-chat-mention-index]').forEach((button, index) => {
                button.classList.toggle('bg-light', index === state.active);
                button.setAttribute('aria-selected', String(index === state.active));
            });
        } else if (event.key === 'Enter') {
            event.preventDefault();
            choose(form, state.active);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close(form);
        }
    });

    document.addEventListener('mousedown', (event) => {
        if (event.target.closest?.('[data-chat-mention-index]')) event.preventDefault();
    });
    document.addEventListener('click', (event) => {
        const button = event.target.closest?.('[data-chat-mention-index]');
        if (!button) return;
        const form = button.closest('[data-chat-composer]');
        choose(form, Number(button.dataset.chatMentionIndex));
    });
}

function bindChatImageViewer() {
    if (document.documentElement.dataset.chatImageViewerBound === 'true') return;
    document.documentElement.dataset.chatImageViewerBound = 'true';

    let lastImageButton = null;
    let imageGallery = [];
    let imageIndex = 0;
    let swipeStart = null;
    const renderImageStrip = (viewer) => {
        const strip = viewer.querySelector('[data-chat-image-strip]');
        const position = viewer.querySelector('[data-chat-image-position]');
        strip.replaceChildren();
        strip.hidden = imageGallery.length < 2;
        position.hidden = imageGallery.length < 2;

        imageGallery.forEach((image, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.chatImageThumb = 'true';
            button.dataset.imageIndex = String(index);
            button.className = 'relative size-14 shrink-0 overflow-hidden rounded-lg border-2 border-transparent';
            button.setAttribute('aria-label', `${index + 1} / ${imageGallery.length}`);
            const thumbnail = document.createElement('img');
            thumbnail.src = image.url;
            thumbnail.alt = '';
            thumbnail.loading = 'lazy';
            thumbnail.className = 'size-full object-cover';
            const number = document.createElement('span');
            number.className = 'absolute bottom-0 right-0 rounded-tl bg-black/70 px-1 text-[9px] text-white';
            number.textContent = String(index + 1);
            button.append(thumbnail, number);
            strip.append(button);
        });
    };
    const showImage = (viewer, index) => {
        imageIndex = (index + imageGallery.length) % imageGallery.length;
        const image = imageGallery[imageIndex];
        viewer.querySelector('[data-chat-image-full]').src = image.url;
        const download = viewer.querySelector('[data-chat-image-download]');
        download.href = image.downloadUrl;
        download.download = image.downloadName;
        const position = viewer.querySelector('[data-chat-image-position]');
        position.textContent = viewer.dataset.photoPosition
            .replace(':current', String(imageIndex + 1))
            .replace(':total', String(imageGallery.length));
        viewer.querySelectorAll('[data-chat-image-thumb]').forEach((button, index) => {
            button.classList.toggle('border-white', index === imageIndex);
            button.classList.toggle('border-transparent', index !== imageIndex);
            button.setAttribute('aria-current', index === imageIndex ? 'true' : 'false');
            if (index === imageIndex) button.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
        });
    };
    const closeViewer = (viewer) => {
        const image = viewer.querySelector('[data-chat-image-full]');
        const download = viewer.querySelector('[data-chat-image-download]');
        viewer.hidden = true;
        image.removeAttribute('src');
        download.href = '#';
        download.removeAttribute('download');
        imageGallery = [];
        imageIndex = 0;
        viewer.querySelector('[data-chat-image-strip]').replaceChildren();
        viewer.querySelector('[data-chat-image-position]').textContent = '';
        lastImageButton?.focus();
        lastImageButton = null;
    };

    document.addEventListener('click', (event) => {
        const openButton = event.target.closest?.('[data-chat-image-open]');
        if (openButton) {
            const viewer = document.querySelector('[data-chat-image-viewer]');
            if (!viewer) return;
            lastImageButton = openButton;
            try {
                imageGallery = JSON.parse(openButton.dataset.imageGallery || '[]');
            } catch (_) { imageGallery = []; }
            if (imageGallery.length === 0) return;
            viewer.hidden = false;
            renderImageStrip(viewer);
            showImage(viewer, Number(openButton.dataset.imageIndex || 0));
            viewer.querySelector('[data-chat-image-close]').focus();
            return;
        }

        const viewer = document.querySelector('[data-chat-image-viewer]');
        const thumbnail = event.target.closest?.('[data-chat-image-thumb]');
        if (viewer && !viewer.hidden && thumbnail) {
            showImage(viewer, Number(thumbnail.dataset.imageIndex));
            return;
        }
        if (viewer && !viewer.hidden && (event.target === viewer || event.target.closest?.('[data-chat-image-close]'))) {
            closeViewer(viewer);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        const viewer = document.querySelector('[data-chat-image-viewer]');
        if (viewer && !viewer.hidden) closeViewer(viewer);
    });

    document.addEventListener('keydown', (event) => {
        const viewer = document.querySelector('[data-chat-image-viewer]');
        if (!viewer || viewer.hidden || imageGallery.length < 2) return;
        if (event.key === 'ArrowLeft') showImage(viewer, imageIndex - 1);
        if (event.key === 'ArrowRight') showImage(viewer, imageIndex + 1);
    });

    document.addEventListener('pointerdown', (event) => {
        const stage = event.target.closest?.('[data-chat-image-stage]');
        const viewer = document.querySelector('[data-chat-image-viewer]');
        if (!stage || !viewer || viewer.hidden || imageGallery.length < 2) return;
        swipeStart = { x: event.clientX, y: event.clientY, pointerId: event.pointerId };
    });

    document.addEventListener('pointerup', (event) => {
        if (!swipeStart || swipeStart.pointerId !== event.pointerId) return;
        const deltaX = event.clientX - swipeStart.x;
        const deltaY = event.clientY - swipeStart.y;
        swipeStart = null;
        if (Math.abs(deltaX) < 45 || Math.abs(deltaX) <= Math.abs(deltaY) * 1.2) return;
        const viewer = document.querySelector('[data-chat-image-viewer]');
        if (viewer && !viewer.hidden) showImage(viewer, imageIndex + (deltaX < 0 ? 1 : -1));
    });

    document.addEventListener('pointercancel', () => { swipeStart = null; });
}

function bindChatLocalTimes() {
    const messages = document.getElementById('chat-messages');
    if (!messages) return;

    const localize = () => {
        const locale = document.documentElement.lang || undefined;
        messages.querySelectorAll('time[data-chat-local-time][datetime]').forEach((time) => {
            const date = new Date(time.dateTime);
            if (Number.isNaN(date.getTime())) return;
            const formatted = new Intl.DateTimeFormat(locale, {
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23',
            }).format(date);
            if (time.textContent !== formatted) time.textContent = formatted;
        });
    };

    localize();
    if (messages.dataset.localTimeBound === 'true') return;
    messages.dataset.localTimeBound = 'true';
    new MutationObserver(localize).observe(messages, { childList: true, characterData: true, subtree: true });
}

function bindChatReadObserver() {
    const feed = document.getElementById('chat-messages');
    if (!feed || feed.dataset.readObserverBound === 'true') return;
    feed.dataset.readObserverBound = 'true';

    let root = feed;
    while (root && !root.hasAttribute('wire:id')) root = root.parentElement;
    const componentId = root?.getAttribute('wire:id');
    const seen = new Set();
    const pending = new Set();
    let timer = null;
    let flushing = false;

    const flush = async () => {
        timer = null;
        if (flushing || pending.size === 0 || !feed.isConnected) return;
        const component = componentId && window.Livewire?.find(componentId);
        if (!component) {
            timer = setTimeout(flush, 500);
            return;
        }

        const ids = [...pending].slice(0, 100);
        ids.forEach((id) => pending.delete(id));
        flushing = true;
        try {
            await component.$wire.markMessagesRead(ids);
            ids.forEach((id) => seen.add(id));
        } catch (_) {
            ids.forEach((id) => pending.add(id));
        } finally {
            flushing = false;
            if (pending.size > 0 && !timer) timer = setTimeout(flush, 250);
        }
    };
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            const minimumVisibleHeight = Math.min(entry.boundingClientRect.height * 0.1, 48);
            if (!entry.isIntersecting || entry.intersectionRect.height <= 0 || entry.intersectionRect.height < minimumVisibleHeight) continue;
            const message = entry.target;
            const id = message.dataset.chatMessageId;
            if (!id || message.dataset.chatSenderId === feed.dataset.chatUserId || seen.has(id) || pending.has(id)) continue;
            pending.add(id);
            if (!timer) timer = setTimeout(flush, 250);
            observer.unobserve(message);
        }
    }, { root: feed, threshold: [0, 0.01, 0.05, 0.1, 0.5] });

    const watch = (node) => {
        if (!(node instanceof Element)) return;
        if (node.matches('[data-chat-message-id]')) observer.observe(node);
        node.querySelectorAll('[data-chat-message-id]').forEach((message) => observer.observe(message));
    };
    feed.querySelectorAll('[data-chat-message-id]').forEach((message) => observer.observe(message));
    new MutationObserver((mutations) => {
        mutations.forEach((mutation) => mutation.addedNodes.forEach(watch));
    }).observe(feed, { childList: true, subtree: true });

    const unread = feed.querySelector('[data-chat-first-unread]');
    if (unread) {
        feed.scrollTop = unread.getBoundingClientRect().top - feed.getBoundingClientRect().top + feed.scrollTop;
    } else {
        feed.scrollTop = feed.scrollHeight;
    }
}

function bindBottomNavSwipe() {
    if (document.documentElement.dataset.bottomNavSwipeBound === 'true') return;
    document.documentElement.dataset.bottomNavSwipeBound = 'true';

    let start = null;
    let navigating = false;
    let lastNavigation = 0;
    const ignored = 'input, textarea, select, button, a, [contenteditable="true"], [data-no-swipe]';
    const routes = ['dashboard', 'analysis', 'transactions', 'savings-goals', 'profile'];
    const syncActiveItem = () => {
        const nav = document.getElementById('bottom-navigation');
        if (!nav) return;
        const currentPath = window.location.pathname.replace(/\/$/, '') || '/';
        nav.querySelectorAll('[data-bottom-nav-item]').forEach((item) => {
            const itemPath = new URL(item.href, window.location.origin).pathname.replace(/\/$/, '') || '/';
            const active = itemPath === currentPath;
            item.setAttribute('aria-current', active ? 'page' : 'false');
            item.classList.toggle('bg-main', active);
            item.classList.toggle('text-on-main', active);
            item.classList.toggle('text-nav', !active);
        });
    };

    syncActiveItem();

    document.addEventListener('touchstart', (event) => {
        const touch = event.changedTouches[0];
        if (!touch || navigating || Date.now() - lastNavigation < 450 || !event.target.closest('main') || event.target.closest(ignored)) {
            start = null;
            return;
        }
        start = { x: touch.clientX, y: touch.clientY };
    }, { passive: true });

    document.addEventListener('touchend', (event) => {
        const touch = event.changedTouches[0];
        if (!start || !touch) return;
        const dx = touch.clientX - start.x;
        const dy = touch.clientY - start.y;
        start = null;
        if (Math.abs(dx) < 75 || Math.abs(dx) < Math.abs(dy) * 1.25) return;

        const nav = document.getElementById('bottom-navigation');
        if (!nav) return;
        const items = [...nav.querySelectorAll('[data-bottom-nav-item]')]
            .filter((item) => routes.includes(item.dataset.bottomNavRoute))
            .sort((a, b) => Number(a.dataset.bottomNavItem) - Number(b.dataset.bottomNavItem));
        const currentPath = window.location.pathname.replace(/\/$/, '') || '/';
        const current = items.findIndex((item) => {
            const itemPath = new URL(item.href, window.location.origin).pathname.replace(/\/$/, '') || '/';
            return itemPath === currentPath;
        });
        if (current < 0) return;
        const next = items[current + (dx > 0 ? 1 : -1)];
        if (!next) return;
        navigating = true;
        lastNavigation = Date.now();
        next.click();
    }, { passive: true });

    document.addEventListener('touchcancel', () => { start = null; }, { passive: true });
    document.addEventListener('livewire:navigated', () => {
        navigating = false;
        syncActiveItem();
    }, { passive: true });
}

function bindCustomConfirmations() {
    const modal = document.querySelector('[data-confirm-modal]');
    if (!modal || modal.dataset.bound === 'true') return;
    modal.dataset.bound = 'true';

    const message = modal.querySelector('#app-confirm-message');
    const cancel = modal.querySelector('[data-confirm-cancel]');
    const accept = modal.querySelector('[data-confirm-accept]');
    let pendingButton = null;
    let previousFocus = null;
    const close = (confirmed, restoreFocus = true) => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        modal.inert = true;
        const button = pendingButton;
        pendingButton = null;
        if (confirmed && button?.isConnected && !button.disabled) {
            button.dataset.confirmApproved = 'true';
            button.click();
        }
        if (restoreFocus) previousFocus?.focus();
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-confirm]');
        if (!button) return;
        if (button.dataset.confirmApproved === 'true') {
            delete button.dataset.confirmApproved;
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        if (pendingButton) return;
        pendingButton = button;
        previousFocus = button;
        message.textContent = button.dataset.confirm;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        modal.inert = false;
        cancel.focus();
    }, true);

    cancel.addEventListener('click', () => close(false));
    accept.addEventListener('click', () => close(true));
    modal.addEventListener('click', (event) => { if (event.target === modal) close(false); });
    document.addEventListener('livewire:navigating', () => close(false, false));
    window.addEventListener('pageshow', () => close(false, false));
    document.addEventListener('keydown', (event) => {
        if (!pendingButton) return;
        if (event.key === 'Escape') { event.preventDefault(); close(false); }
        if (event.key === 'Enter') { event.preventDefault(); close(true); }
    });
}

function bindScreenScroll() {
    if (document.documentElement.dataset.screenScrollBound === 'true') return;
    document.documentElement.dataset.screenScrollBound = 'true';

    let frame = 0;
    let collapsed = false;
    const observedHeaders = new Set();
    const updateHeaderHeight = (header) => {
        const screen = header.closest('[data-screen-scroll]');
        if (!screen) return;
        const height = `${Math.ceil(header.getBoundingClientRect().height)}px`;
        if (screen.style.getPropertyValue('--screen-header-height') !== height) {
            screen.style.setProperty('--screen-header-height', height);
        }
    };
    const headerObserver = 'ResizeObserver' in window
        ? new ResizeObserver(entries => entries.forEach(entry => updateHeaderHeight(entry.target)))
        : null;
    const update = () => {
        frame = 0;
        if (!collapsed && window.scrollY > 64) collapsed = true;
        else if (collapsed && window.scrollY < 12) collapsed = false;
        document.querySelectorAll('[data-screen-scroll]').forEach((screen) => {
            const state = String(collapsed);
            if (screen.dataset.scrolled !== state) screen.dataset.scrolled = state;
            const header = screen.querySelector('[data-screen-header]');
            if (!header) return;
            updateHeaderHeight(header);
            if (headerObserver && !observedHeaders.has(header)) {
                observedHeaders.add(header);
                headerObserver.observe(header);
            }
        });
    };
    const requestUpdate = () => {
        if (!frame) frame = requestAnimationFrame(update);
    };

    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', requestUpdate, { passive: true });
    document.addEventListener('livewire:navigated', () => {
        headerObserver?.disconnect();
        observedHeaders.clear();
        requestUpdate();
    }, { passive: true });
    requestUpdate();
}

let dashboardBalanceHidden = false;
let dashboardBalanceInitialized = false;
let dashboardBalanceRender = null;
let dashboardBalanceSyncScheduled = false;
let amountFitObserver;
let amountFitMutationObserver;

function fitAmount(element, force = false) {
    if (!element.isConnected || !element.clientWidth) return;
    const width = String(element.clientWidth);
    if (!force && element.dataset.fitLastWidth === width) return;
    element.dataset.fitLastWidth = width;
    if (!element.dataset.fitBaseSize) {
        element.dataset.fitBaseSize = getComputedStyle(element).fontSize;
    }

    const baseSize = Number.parseFloat(element.dataset.fitBaseSize);
    const configuredMinSize = Number.parseFloat(element.dataset.fitMinSize);
    const minSize = Number.isFinite(configuredMinSize) && configuredMinSize > 0
        ? configuredMinSize
        : Math.max(10, baseSize * 0.62);
    let size = baseSize;
    element.style.fontSize = `${baseSize}px`;
    while (element.scrollWidth > element.clientWidth + 1 && size > minSize) {
        size = Math.max(minSize, size - 0.5);
        element.style.fontSize = `${size}px`;
    }
}

function bindAmountFit(root = document) {
    if (!amountFitObserver) {
        amountFitObserver = new ResizeObserver((entries) => entries.forEach(({ target }) => fitAmount(target)));
    }

    const observe = (element) => {
        if (element.dataset.fitObserved === 'true') return;
        element.dataset.fitObserved = 'true';
        amountFitObserver.observe(element);
        fitAmount(element, true);
    };

    if (root.matches?.('[data-fit-amount]')) observe(root);
    root.querySelectorAll?.('[data-fit-amount]').forEach(observe);

    if (amountFitMutationObserver || !document.body) return;
    amountFitMutationObserver = new MutationObserver((mutations) => {
        const changed = new Set();
        mutations.forEach((mutation) => {
            const parent = mutation.target.nodeType === Node.ELEMENT_NODE ? mutation.target : mutation.target.parentElement;
            const amount = parent?.closest('[data-fit-amount]');
            if (amount) changed.add(amount);
            mutation.addedNodes?.forEach((node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) return;
                if (node.matches('[data-fit-amount]')) changed.add(node);
                node.querySelectorAll('[data-fit-amount]').forEach((element) => changed.add(element));
            });
        });
        changed.forEach((element) => {
            observe(element);
            fitAmount(element, true);
        });
        if (dashboardBalanceInitialized && dashboardBalanceHidden) {
            if (!dashboardBalanceSyncScheduled) {
                dashboardBalanceSyncScheduled = true;
                window.requestAnimationFrame(() => {
                    dashboardBalanceSyncScheduled = false;
                    dashboardBalanceRender?.();
                });
            }
        }
    });
    amountFitMutationObserver.observe(document.body, { childList: true, characterData: true, subtree: true });
}

function bindDashboardBalanceVisibility() {
    if (!dashboardBalanceInitialized) {
        try { dashboardBalanceHidden = localStorage.getItem('finwise-balance-hidden') === 'true'; } catch (_) {}
        dashboardBalanceInitialized = true;
    }

    const render = () => {
        document.querySelectorAll('[data-balance-value]:not([data-game-title])').forEach((value) => {
            if (dashboardBalanceHidden) {
                if (value.dataset.moneyHidden !== 'true') {
                    value.dataset.moneyVisibleHtml = value.innerHTML;
                    value.dataset.moneyHidden = 'true';
                } else if (!/^•+$/.test(value.textContent.trim())) {
                    value.dataset.moneyVisibleHtml = value.innerHTML;
                }
                if (value.textContent !== '••••••') value.textContent = '••••••';
            } else if (value.dataset.moneyHidden === 'true') {
                value.innerHTML = value.dataset.moneyVisibleHtml ?? '';
                delete value.dataset.moneyVisibleHtml;
                delete value.dataset.moneyHidden;
            }
        });
        document.querySelectorAll('[data-balance-toggle]').forEach((button) => {
            button.setAttribute('aria-pressed', String(dashboardBalanceHidden));
            button.setAttribute('aria-label', dashboardBalanceHidden ? button.dataset.showLabel : button.dataset.hideLabel);
            const openEye = button.querySelector('[data-balance-eye-open]');
            const closedEye = button.querySelector('[data-balance-eye-closed]');
            if (openEye) openEye.classList.toggle('hidden', dashboardBalanceHidden);
            if (closedEye) closedEye.classList.toggle('hidden', !dashboardBalanceHidden);
        });
    };

    dashboardBalanceRender = render;
    render();
    if (document.documentElement.dataset.balanceToggleBound === 'true') return;
    document.documentElement.dataset.balanceToggleBound = 'true';
    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-balance-toggle]')) return;
        dashboardBalanceHidden = !dashboardBalanceHidden;
        try { localStorage.setItem('finwise-balance-hidden', String(dashboardBalanceHidden)); } catch (_) {}
        render();
    });
}

bindDashboardCat();
bindLandingAppearance();
bindLandingDrawer();
bindLandingMotion();
bindPasswordVisibility();
bindZoomLock();
bindProfilePhotoInput();
bindChatPhotoInputs();
bindChatMentions();
bindChatComposerKeyboard();
bindChatImageViewer();
bindChatLocalTimes();
bindChatReadObserver();
bindBottomNavSwipe();
bindCustomConfirmations();
bindScreenScroll();
bindDashboardBalanceVisibility();
bindAmountFit();
document.addEventListener('livewire:navigated', () => {
    bindLandingAppearance();
    bindLandingDrawer();
    bindLandingMotion();
    bindDashboardCat();
    bindProfilePhotoInput();
    bindChatPhotoInputs();
    bindChatImageViewer();
    bindChatLocalTimes();
    bindChatReadObserver();
    bindCustomConfirmations();
    bindScreenScroll();
    bindDashboardBalanceVisibility();
    bindAmountFit();
});
