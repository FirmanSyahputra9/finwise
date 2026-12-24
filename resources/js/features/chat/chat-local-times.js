export function bindChatLocalTimes() {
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
