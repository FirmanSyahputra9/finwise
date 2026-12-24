export function bindChatReadObserver() {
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
