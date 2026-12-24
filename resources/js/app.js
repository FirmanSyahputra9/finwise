import './features/chat/voice-calls.js';
import './features/games/mario-game.js';
import './features/quiz/quiz-token-suggestions.js';
import { bindLandingAppearance, bindLandingDrawer, bindLandingMotion } from './features/landing/landing.js';
import { bindQuizCardInteractions } from './features/quiz/quiz-card-interactions.js';
import { bindPetInteractions } from './features/pets/pet-interactions.js';
import { bindBottomNavSwipe } from './shared/navigation/bottom-nav-swipe.js';
import { bindCustomConfirmations } from './shared/ui/custom-confirmations.js';
import { bindScreenScroll } from './shared/ui/screen-scroll.js';
import { bindAmountFit, bindDashboardBalanceVisibility } from './features/finance/financial-display.js';
import { bindNotificationToast } from './shared/ui/notification-toasts.js';
import { bindChatLocalTimes } from './features/chat/chat-local-times.js';
import { bindChatComposerKeyboard, bindChatMentions } from './features/chat/chat-composer.js';
import { bindChatImageViewer } from './features/chat/chat-image-viewer.js';
import { bindChatReadObserver } from './features/chat/chat-read-observer.js';
import { bindChatPhotoInputs } from './features/chat/chat-photo-inputs.js';
import { bindProfilePhotoInput } from './features/profile/profile-photo-input.js';
import { bindPasswordVisibility } from './shared/ui/password-visibility.js';
import { bindZoomLock } from './shared/ui/zoom-lock.js';

bindQuizCardInteractions();
bindNotificationToast();

window.finwiseToast = window.finwiseToast || {
    show(message, type = 'success', duration = 3000, key = null) {
        window.dispatchEvent(new CustomEvent('app-toast', { detail: { message, type, duration, key } }));
    },
    dismiss(key = null) {
        window.dispatchEvent(new CustomEvent('app-toast-dismiss', { detail: { key } }));
    },
};

bindPetInteractions();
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
    bindPetInteractions();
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
