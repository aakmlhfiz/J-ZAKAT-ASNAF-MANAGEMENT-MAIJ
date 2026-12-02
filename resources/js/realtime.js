const userId = document.querySelector('meta[name="user-id"]')?.content || '';
const userGuard = document.querySelector('meta[name="user-guard"]')?.content || '';

const reloadResources = new Set();
let reloadTimer = null;

function isCurrentActor(detail) {
    if (!detail?.actor_id || !detail?.actor_guard || !userId) {
        return false;
    }

    return String(detail.actor_id) === String(userId) && detail.actor_guard === userGuard;
}

function scheduleReload() {
    clearTimeout(reloadTimer);
    reloadTimer = setTimeout(() => window.location.reload(), 450);
}

function handleResourceChanged(detail) {
    if (!detail?.resource || isCurrentActor(detail)) {
        return;
    }

    window.dispatchEvent(new CustomEvent('realtime:resource-changed', { detail }));

    if (reloadResources.has('*') || reloadResources.has(detail.resource)) {
        scheduleReload();
    }
}

function updateHadKifayahProgress(progress) {
    const root = document.querySelector('[data-hadkifayah-progress]');

    if (!root || !progress) {
        return;
    }

    const labels = (() => {
        try {
            return JSON.parse(root.dataset.statusLabels || '{}');
        } catch {
            return {};
        }
    })();

    const total = Math.max(1, Number(progress.total || 0));
    const processed = Number(progress.processed || 0);
    const changed = Number(progress.changed || 0);
    const percent = Math.min(100, Math.round((processed / total) * 100));
    const status = progress.status || 'queued';

    const tones = {
        completed: { border: 'border-success/25', bg: 'bg-success-soft/40', text: 'text-success', bar: 'bg-success' },
        failed: { border: 'border-danger/25', bg: 'bg-danger-soft/40', text: 'text-danger', bar: 'bg-danger' },
        running: { border: 'border-primary/25', bg: 'bg-primary-soft/40', text: 'text-primary', bar: 'bg-primary' },
        queued: { border: 'border-warning/25', bg: 'bg-warning-soft/40', text: 'text-warning', bar: 'bg-warning' },
    };
    const tone = tones[status] || tones.queued;

    root.classList.remove('hidden');
    root.className = `mb-5 p-4 rounded-[10px] border ${tone.border} ${tone.bg}`;

    const badge = root.querySelector('[data-progress-badge]');
    if (badge) {
        badge.textContent = labels[status] || status;
        badge.className = `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-pill text-[12px] font-semibold ${tone.bg} ${tone.text}`;
    }

    const icon = root.querySelector('[data-progress-icon]');
    if (icon) {
        icon.className = `fa-solid fa-rotate ${tone.text}`;
    }

    const bar = root.querySelector('[data-progress-bar]');
    if (bar) {
        bar.style.width = `${percent}%`;
        bar.className = `h-full rounded-full ${tone.bar} transition-all`;
    }

    const processedEl = root.querySelector('[data-progress-processed]');
    if (processedEl) {
        processedEl.textContent = (root.dataset.processedLabel || ':processed / :total')
            .replace(':processed', processed)
            .replace(':total', Number(progress.total || 0));
    }

    const changedEl = root.querySelector('[data-progress-changed]');
    if (changedEl) {
        changedEl.textContent = (root.dataset.changedLabel || ':changed updated')
            .replace(':changed', changed);
    }

    const refreshEl = root.querySelector('[data-progress-refresh]');
    if (refreshEl) {
        refreshEl.classList.toggle('hidden', !['queued', 'running'].includes(status));
    }

    const errorEl = root.querySelector('[data-progress-error]');
    if (errorEl) {
        errorEl.textContent = progress.error || '';
        errorEl.classList.toggle('hidden', !progress.error);
    }
}

export function initRealtime() {
    if (!window.Echo) {
        return;
    }

    if (userGuard === 'web') {
        window.Echo.private('admin.resources')
            .listen('.RealtimeResourceChanged', (data) => handleResourceChanged(data));

        window.Echo.private('admin.hadkifayah')
            .listen('.HadKifayahRecalculationProgress', (data) => {
                window.dispatchEvent(new CustomEvent('realtime:hadkifayah-progress', { detail: data }));
                updateHadKifayahProgress(data);
            });
    }

    if (userGuard === 'portal' && userId) {
        window.Echo.private(`portal-user.${userId}`)
            .listen('.RealtimeResourceChanged', (data) => handleResourceChanged(data));
    }
}

window.realtimeReloadOn = (resources = []) => {
    resources.forEach((resource) => reloadResources.add(resource));
};

initRealtime();
