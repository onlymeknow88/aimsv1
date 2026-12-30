import { useEffect, useRef } from 'react';
import { router } from '@inertiajs/react';
import axios from 'axios';

// ponytail: BroadcastChannel with storage fallback covers cross-tab; DOM CustomEvent covers same-tab.
export const CHANNEL_NAME = 'aims_ds_reload_channel';
export const STORAGE_KEY  = 'aims_ds_reload_event';
export const DOM_EVENT    = 'ds:datatable-reload';
export const NOTIF_EVENT  = 'ds:refresh-notifications';

let lastBroadcast = 0;
let lastKey = '';

export function broadcastDatatableReload({ type = 'all', action = 'reload', id = null } = {}) {
    if (typeof window === 'undefined') return;

    const key = `${type}:${action}:${id || ''}`;
    const now = Date.now();
    // Debounce duplicate broadcasts within 300ms
    if (now - lastBroadcast < 300 && lastKey === key) {
        return;
    }
    lastBroadcast = now;
    lastKey = key;

    const payload = {
        timestamp: now,
        type,
        action,
        id,
    };

    // 1. Same-tab DOM CustomEvents
    try {
        window.dispatchEvent(new CustomEvent(DOM_EVENT, { detail: payload }));
        window.dispatchEvent(new CustomEvent(NOTIF_EVENT));
    } catch (e) {}

    // 2. Cross-tab BroadcastChannel
    try {
        if ('BroadcastChannel' in window) {
            const bc = new BroadcastChannel(CHANNEL_NAME);
            bc.postMessage(payload);
            bc.close();
        }
    } catch (e) {}

    // 3. Cross-tab localStorage fallback (remove then set to guarantee change event)
    try {
        localStorage.removeItem(STORAGE_KEY);
        localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
    } catch (e) {}
}

export function useDatatableReload(onReload, filterType = null, { enablePolling = true, pollInterval = 30000 } = {}) {
    const onReloadRef = useRef(onReload);
    useEffect(() => {
        onReloadRef.current = onReload;
    }, [onReload]);

    useEffect(() => {
        if (typeof window === 'undefined') return;

        let debounceTimer = null;
        let lastHandled = Date.now();
        let inFlight = false;

        const triggerReload = (silent = false) => {
            if (silent && inFlight) return;
            if (debounceTimer) clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                if (silent && inFlight) return;
                if (typeof onReloadRef.current === 'function') {
                    inFlight = true;
                    Promise.resolve(onReloadRef.current(silent)).finally(() => {
                        inFlight = false;
                    });
                }
            }, 50);
        };

        const handlePayload = (payload, isCrossTab = false) => {
            if (!payload) return;
            if (payload.timestamp) {
                lastHandled = Math.max(lastHandled, payload.timestamp);
            }
            if (isCrossTab) {
                try {
                    window.dispatchEvent(new CustomEvent(NOTIF_EVENT));
                } catch (e) {}
            }
            triggerReload(false);
        };

        // 1. Same-tab DOM event
        const onCustomEvent = (e) => handlePayload(e?.detail, false);
        window.addEventListener(DOM_EVENT, onCustomEvent);

        // 2. Cross-tab BroadcastChannel
        let bc = null;
        try {
            if ('BroadcastChannel' in window) {
                bc = new BroadcastChannel(CHANNEL_NAME);
                bc.onmessage = (e) => handlePayload(e?.data, true);
            }
        } catch (e) {}

        // 3. Cross-tab localStorage event
        const onStorage = (e) => {
            if (e.key === STORAGE_KEY && e.newValue) {
                try {
                    handlePayload(JSON.parse(e.newValue), true);
                } catch (err) {}
            }
        };
        window.addEventListener('storage', onStorage);

        // 4. Back-Forward cache restore / history navigation
        const onPageShow = () => {
            triggerReload(false);
        };
        window.addEventListener('pageshow', onPageShow);

        // 5. Visibility / focus check for frozen or background tabs
        const checkPendingReload = () => {
            try {
                const raw = localStorage.getItem(STORAGE_KEY);
                if (!raw) return;
                const data = JSON.parse(raw);
                if (data?.timestamp && data.timestamp > lastHandled) {
                    lastHandled = data.timestamp;
                    handlePayload(data, true);
                }
            } catch (e) {}
        };

        const onVisibilityChange = () => {
            if (document.visibilityState === 'visible') {
                checkPendingReload();
                triggerReload(true);
            }
        };

        const onFocus = () => {
            checkPendingReload();
            triggerReload(true);
        };

        window.addEventListener('visibilitychange', onVisibilityChange);
        window.addEventListener('focus', onFocus);

        // 6. Inertia navigation finish listener
        let removeRouter = null;
        try {
            if (router && typeof router.on === 'function') {
                removeRouter = router.on('finish', () => {
                    checkPendingReload();
                });
            }
        } catch (e) {}

        // 7. Cross-user & cross-browser background sync (silent polling when tab is active)
        let pollTimer = null;
        if (enablePolling) {
            pollTimer = setInterval(() => {
                if (typeof document !== 'undefined' && document.visibilityState === 'visible') {
                    triggerReload(true);
                }
            }, pollInterval);
        }

        return () => {
            if (debounceTimer) clearTimeout(debounceTimer);
            if (pollTimer) clearInterval(pollTimer);
            window.removeEventListener(DOM_EVENT, onCustomEvent);
            window.removeEventListener('storage', onStorage);
            window.removeEventListener('pageshow', onPageShow);
            window.removeEventListener('visibilitychange', onVisibilityChange);
            window.removeEventListener('focus', onFocus);
            if (bc) bc.close();
            if (typeof removeRouter === 'function') removeRouter();
        };
    }, [filterType, enablePolling, pollInterval]);
}

const registeredInstances = new Set();

export function setupDatatableReloadInterceptor(axiosInstance = (typeof window !== 'undefined' ? window.axios : null)) {
    if (!axiosInstance || registeredInstances.has(axiosInstance)) return;
    registeredInstances.add(axiosInstance);

    axiosInstance.interceptors.request.use((config) => {
        if ((config.method || 'get').toLowerCase() === 'get' && config.url?.includes('/api/document-system/')) {
            config.params = config.params || {};
            config.params._t = Date.now();
            config.headers = config.headers || {};
            config.headers['Cache-Control'] = 'no-cache, no-store, must-revalidate';
            config.headers['Pragma'] = 'no-cache';
        }
        return config;
    });

    axiosInstance.interceptors.response.use(
        (response) => {
            try {
                const url = response.config?.url || '';
                const method = (response.config?.method || '').toLowerCase();
                if (['post', 'put', 'patch', 'delete'].includes(method)) {
                    const docMatch = /\/api\/document-system\/documents\/(approve|reject|route)\/([^/?#]+)/.exec(url);
                    if (docMatch) {
                        broadcastDatatableReload({ type: 'document', action: docMatch[1], id: docMatch[2] });
                        return response;
                    }

                    const jsaMatch = /\/api\/document-system\/jsa\/([^/?#]+)\/(approve|reject|submit-review)/.exec(url);
                    if (jsaMatch) {
                        broadcastDatatableReload({ type: 'jsa', action: jsaMatch[2], id: jsaMatch[1] });
                        return response;
                    }

                    const ptwMatch = /\/api\/document-system\/ptw\/([^/?#]+)\/(approve|reject|submit-review|deactivate|reactivate)/.exec(url);
                    if (ptwMatch) {
                        broadcastDatatableReload({ type: 'ptw', action: ptwMatch[2], id: ptwMatch[1] });
                        return response;
                    }
                }
            } catch (e) {}
            return response;
        },
        (error) => Promise.reject(error)
    );
}

// Auto-register interceptor on default axios instance
setupDatatableReloadInterceptor(axios);
if (typeof window !== 'undefined' && window.axios && window.axios !== axios) {
    setupDatatableReloadInterceptor(window.axios);
}
