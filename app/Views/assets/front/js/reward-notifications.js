(() => {
    const link = document.querySelector('[data-notification-count]');
    if (!link) return;

    const badge = link.querySelector('.cp-notification-count');
    let previous = Number(link.dataset.notificationCount);
    let toast;
    let timer;

    function showToast() {
        if (!toast) {
            toast = document.createElement('a');
            toast.className = 'cp-notification-toast';
            toast.href = link.href;
            toast.textContent = '🔔 Nouvelle notification · Voir';
            toast.setAttribute('role', 'status');
            document.body.appendChild(toast);
        }
        toast.hidden = false;
        clearTimeout(timer);
        timer = setTimeout(() => { toast.hidden = true; }, 7000);
    }

    async function refresh() {
        if (document.hidden) return;
        try {
            const response = await fetch(link.dataset.countUrl, { cache: 'no-store' });
            if (!response.ok) return;
            const data = await response.json();
            const count = Number(data.unread);
            if (!Number.isFinite(count) || count < 0) return;
            badge.textContent = String(count);
            badge.hidden = count === 0;
            if (count > previous) showToast();
            previous = count;
        } catch (_) {
            // Une prochaine vérification actualisera le compteur.
        }
    }
    setInterval(refresh, 30000);
    document.addEventListener('visibilitychange', refresh);
})();
