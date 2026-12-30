(function () {
    const QUEUE_KEY = 'sf_offline_queue_v1';
    const META_KEY = 'sf_offline_meta_v1';
    const FORCE_OFFLINE_KEY = 'sf_force_offline_v1';
    const SNAP_BASE_DEFAULT = 'https://send.snapfunstudio.id';

    let serverReachable = navigator.onLine;
    let lastProbeAt = 0;

    function isForcedOffline() {
        try { return localStorage.getItem(FORCE_OFFLINE_KEY) === '1'; } catch (e) { return false; }
    }

    function setForcedOffline(flag) {
        try { localStorage.setItem(FORCE_OFFLINE_KEY, flag ? '1' : '0'); } catch (e) {}
        emitUpdated();
        if (!flag) {
            checkConnectivity(true);
        }
    }

    function isEffectivelyOnline() {
        return !isForcedOffline() && navigator.onLine && serverReachable;
    }

    function emitUpdated() {
        window.dispatchEvent(new CustomEvent('sf-offline-updated', {
            detail: { count: getPendingCount(), online: isEffectivelyOnline(), forcedOffline: isForcedOffline() },
        }));
    }

    async function checkConnectivity(force) {
        if (isForcedOffline()) {
            serverReachable = false;
            emitUpdated();
            return false;
        }
        if (!navigator.onLine) {
            serverReachable = false;
            emitUpdated();
            return false;
        }
        const now = Date.now();
        if (!force && now - lastProbeAt < 4000) {
            return serverReachable;
        }
        lastProbeAt = now;

        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 3000);
        try {
            const res = await fetch('/api/photobooth/offline-bootstrap?_t=' + now, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: controller.signal,
            });
            clearTimeout(timer);
            if (res.ok) {
                const wasOffline = !serverReachable;
                serverReachable = true;
                try {
                    const data = await res.json();
                    if (data && data.ok) {
                        saveMeta({
                            snaplink_base: data.snaplink_base || SNAP_BASE_DEFAULT,
                            events: Array.isArray(data.events) ? data.events : [],
                        });
                    }
                } catch (e) {}
                emitUpdated();
                if (wasOffline && getPendingCount() > 0) {
                    syncNow();
                }
                return true;
            }
            serverReachable = false;
        } catch (e) {
            clearTimeout(timer);
            serverReachable = false;
        }
        emitUpdated();
        return false;
    }

    function safeJsonParse(raw, fallback) {
        try {
            const parsed = JSON.parse(raw);
            return parsed ?? fallback;
        } catch (e) {
            return fallback;
        }
    }

    function randomAlbumId() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let out = '';
        for (let i = 0; i < 6; i++) {
            out += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return out;
    }

    function randomUid() {
        return 'sf_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 10);
    }

    function formatTitleCase(str) {
        return String(str || '')
            .trim()
            .replace(/\s+/g, ' ')
            .toLowerCase()
            .replace(/(^|\s)\S/g, (l) => l.toUpperCase());
    }

    function getMeta() {
        return safeJsonParse(localStorage.getItem(META_KEY), {
            snaplink_base: SNAP_BASE_DEFAULT,
            events: [],
            updated_at: null,
        });
    }

    function saveMeta(meta) {
        try {
            localStorage.setItem(META_KEY, JSON.stringify({
                ...getMeta(),
                ...meta,
                updated_at: new Date().toISOString(),
            }));
        } catch (e) {}
    }

    function getQueue() {
        const list = safeJsonParse(localStorage.getItem(QUEUE_KEY), []);
        return Array.isArray(list) ? list : [];
    }

    function saveQueue(list) {
        try {
            localStorage.setItem(QUEUE_KEY, JSON.stringify(list));
            window.dispatchEvent(new CustomEvent('sf-offline-updated', { detail: { count: list.length } }));
        } catch (e) {}
    }

    function getPendingCount() {
        return getQueue().length;
    }

    function getEventMeta(eventId) {
        const meta = getMeta();
        const events = Array.isArray(meta.events) ? meta.events : [];
        if (eventId) {
            const found = events.find((e) => Number(e.id) === Number(eventId));
            if (found) return found;
        }
        return events[0] || null;
    }

    function bumpEventLastQueue(eventId, num) {
        const meta = getMeta();
        const events = Array.isArray(meta.events) ? meta.events : [];
        const idx = events.findIndex((e) => Number(e.id) === Number(eventId));
        if (idx >= 0 && num > (Number(events[idx].last_queue_num) || 0)) {
            events[idx].last_queue_num = num;
            saveMeta({ events });
        }
    }

    function nextLocalQueueNumber(eventId) {
        const ev = getEventMeta(eventId);
        let maxNum = ev ? (Number(ev.last_queue_num) || 0) : 0;
        const queue = getQueue();
        queue.forEach((item) => {
            if (!eventId || Number(item.event_id) === Number(eventId)) {
                const n = parseInt(String(item.queue_number || '').replace(/\D+/g, ''), 10) || 0;
                if (n > maxNum) maxNum = n;
            }
        });
        const nextNum = maxNum + 1;
        bumpEventLastQueue(eventId || (ev ? ev.id : null), nextNum);
        return 'SF' + String(nextNum).padStart(3, '0');
    }

    function addOfflineRegistration(payload) {
        const meta = getMeta();
        const ev = getEventMeta(payload.event_id);
        const eventId = payload.event_id || (ev ? ev.id : null);
        const queueNumber = payload.queue_number || nextLocalQueueNumber(eventId);
        const albumId = payload.album_id || randomAlbumId();
        const base = String(meta.snaplink_base || SNAP_BASE_DEFAULT).replace(/\/+$/, '');
        const galleryUrl = base + '/gallery/' + albumId;

        const record = {
            client_uid: payload.client_uid || randomUid(),
            event_id: eventId,
            event_name: payload.event_name || (ev ? ev.nama_event : 'Snap Fun Photobooth'),
            nama: formatTitleCase(payload.nama || ''),
            email: String(payload.email || '').trim().toLowerCase(),
            telpon: String(payload.telpon || '').trim(),
            jumlah: Math.max(0, parseInt(payload.jumlah, 10) || 0),
            cetak: Math.max(0, parseInt(payload.cetak, 10) || 0),
            additional: Math.max(0, parseInt(payload.additional, 10) || 0),
            bg_choice: payload.bg_choice || null,
            is_foto: Boolean(payload.is_foto),
            is_print: Boolean(payload.is_print),
            transaction_type: payload.transaction_type || 'tunai',
            queue_number: queueNumber,
            album_id: albumId,
            gallery_url: galleryUrl,
            created_at: new Date().toISOString(),
        };

        const q = getQueue();
        q.push(record);
        saveQueue(q);
        return record;
    }

    function updateLocalRecord(clientUid, patch) {
        const q = getQueue();
        const idx = q.findIndex((r) => r.client_uid === clientUid);
        if (idx < 0) return null;
        q[idx] = { ...q[idx], ...patch };
        saveQueue(q);
        return q[idx];
    }

    function removeLocalRecord(clientUid) {
        const q = getQueue().filter((r) => r.client_uid !== clientUid);
        saveQueue(q);
    }

    // Generate crisp offline QR Code PNG Data URL using local qrcode-generator library
    function makeQrDataUrl(text, sizePx) {
        const targetSize = sizePx || 240;
        if (typeof window.qrcode !== 'function') {
            return '';
        }
        try {
            const qr = window.qrcode(0, 'M');
            qr.addData(String(text || 'https://snapfunstudio.id'));
            qr.make();

            const count = qr.getModuleCount();
            const margin = 4;
            const totalModules = count + margin * 2;
            const scale = Math.max(4, Math.floor(targetSize / totalModules));
            const dim = totalModules * scale;

            const canvas = document.createElement('canvas');
            canvas.width = dim;
            canvas.height = dim;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, dim, dim);
            ctx.fillStyle = '#000000';

            for (let r = 0; r < count; r++) {
                for (let c = 0; c < count; c++) {
                    if (qr.isDark(r, c)) {
                        ctx.fillRect((c + margin) * scale, (r + margin) * scale, scale, scale);
                    }
                }
            }
            return canvas.toDataURL('image/png');
        } catch (e) {
            return '';
        }
    }

    async function refreshBootstrap() {
        return checkConnectivity(true);
    }

    let syncing = false;
    async function syncNow() {
        if (syncing || isForcedOffline() || !navigator.onLine) {
            return { synced: 0, remaining: getPendingCount() };
        }
        const queue = getQueue();
        if (!queue.length) return { synced: 0, remaining: 0 };

        syncing = true;
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 8000);
        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('/api/photobooth/sync', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ records: queue }),
                signal: controller.signal,
            });
            clearTimeout(timer);

            if (!res.ok) {
                return { synced: 0, remaining: queue.length, error: 'HTTP ' + res.status };
            }

            serverReachable = true;
            const data = await res.json();
            const syncedUids = new Set((data.synced || []).map((s) => s.client_uid));
            const failedItems = Array.isArray(data.failed) ? data.failed : [];
            const failedUids = new Set(failedItems.map((f) => f.client_uid).filter(Boolean));

            if (failedItems.length > 0) {
                try {
                    const prevFailed = JSON.parse(localStorage.getItem('sf_offline_failed_v1') || '[]');
                    const failMap = new Map(failedItems.map((f) => [f.client_uid, f.error || 'Sync failed']));
                    const newlyFailed = getQueue()
                        .filter((r) => failMap.has(r.client_uid))
                        .map((r) => ({ ...r, last_error: failMap.get(r.client_uid), failed_at: new Date().toISOString() }));
                    localStorage.setItem('sf_offline_failed_v1', JSON.stringify([...prevFailed, ...newlyFailed].slice(-100)));
                } catch (_) {}
            }

            if (syncedUids.size > 0 || failedUids.size > 0) {
                const remaining = getQueue().filter((r) => !syncedUids.has(r.client_uid) && !failedUids.has(r.client_uid));
                saveQueue(remaining);
                if (syncedUids.size > 0) {
                    window.dispatchEvent(new CustomEvent('sf-offline-synced', {
                        detail: { syncedCount: syncedUids.size, remainingCount: remaining.length, failedCount: failedUids.size },
                    }));
                }
                emitUpdated();
                return { synced: syncedUids.size, failed: failedUids.size, remaining: remaining.length };
            }
            return { synced: 0, remaining: queue.length };
        } catch (e) {
            clearTimeout(timer);
            serverReachable = false;
            emitUpdated();
            return { synced: 0, remaining: queue.length, error: e?.message || 'offline' };
        } finally {
            syncing = false;
        }
    }

    function registerServiceWorker() {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw-photobooth.js', { scope: '/' }).catch(() => {});
        }
    }

    window.sfOffline = {
        randomAlbumId,
        randomUid,
        formatTitleCase,
        getMeta,
        saveMeta,
        getEventMeta,
        getQueue,
        getPendingCount,
        nextLocalQueueNumber,
        addOfflineRegistration,
        updateLocalRecord,
        removeLocalRecord,
        makeQrDataUrl,
        isForcedOffline,
        setForcedOffline,
        isEffectivelyOnline,
        checkConnectivity,
        refreshBootstrap,
        syncNow,
        registerServiceWorker,
    };

    // Auto probe & sync berkala (deteksi Wi-Fi nyala tapi tidak ada internet)
    window.addEventListener('online', () => {
        checkConnectivity(true);
    });
    window.addEventListener('offline', () => {
        serverReachable = false;
        emitUpdated();
    });
    setInterval(() => {
        if (!isForcedOffline()) {
            checkConnectivity(false);
        }
    }, 10000);
})();
