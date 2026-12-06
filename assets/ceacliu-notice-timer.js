(() => {
    const notices = document.querySelectorAll('[data-ceacliu-notice-timer]');

    for (const notice of notices) {
        const message = notice.querySelector('.ceacliu-notice-timer__message');
        const scheduled = notice.querySelector('[data-scheduled]').content.textContent;
        const regular = notice.querySelector('[data-regular]').content.textContent;
        const start = Number(notice.dataset.start) * 1000;
        const end = Number(notice.dataset.end) * 1000;
        let timeout;

        function refresh() {
            window.clearTimeout(timeout);
            const now = Date.now();
            const active = Boolean(scheduled) && now >= start && now < end;
            const text = active ? scheduled : regular;
            if (message.textContent !== text) {
                message.textContent = text;
            }
            message.hidden = text === '';

            if (scheduled && now < end) {
                const boundary = now < start ? start : end;
                timeout = window.setTimeout(refresh, Math.min(boundary - now, 2147483647));
            }
        }

        document.addEventListener('visibilitychange', refresh);
        window.addEventListener('pageshow', refresh);
        refresh();
    }
})();
