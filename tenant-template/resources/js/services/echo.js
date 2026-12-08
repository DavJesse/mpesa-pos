import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { getTenantBaseUrl, TOKEN_KEY } from './api';

let echoInstance = null;

function getAppKey() {
    return process.env.MIX_REVERB_APP_KEY || process.env.MIX_PUSHER_APP_KEY || '';
}

export function isRealtimeConfigured() {
    return Boolean(getAppKey());
}

export function getEcho() {
    const key = getAppKey();
    if (!key) {
        return null;
    }

    if (echoInstance) {
        return echoInstance;
    }

    if (typeof window !== 'undefined') {
        window.Pusher = Pusher;
    }

    const baseUrl = getTenantBaseUrl();
    let tenantUrl;
    try {
        tenantUrl = new URL(baseUrl);
    } catch {
        tenantUrl = new URL(window.location.origin);
    }

    const scheme = process.env.MIX_REVERB_SCHEME || tenantUrl.protocol.replace(':', '');
    const forceTLS = scheme === 'https';

    echoInstance = new Echo({
        broadcaster: 'pusher',
        key,
        cluster: process.env.MIX_PUSHER_APP_CLUSTER || 'mt1',
        wsHost: process.env.MIX_REVERB_HOST || tenantUrl.hostname,
        wsPort: Number(process.env.MIX_REVERB_PORT || 8080),
        wssPort: Number(process.env.MIX_REVERB_PORT || 443),
        forceTLS,
        enabledTransports: ['ws', 'wss'],
        authEndpoint: `${baseUrl}/broadcasting/auth`,
        auth: {
            headers: {
                Authorization: `Bearer ${localStorage.getItem(TOKEN_KEY) || ''}`,
                Accept: 'application/json',
            },
        },
    });

    return echoInstance;
}

export function subscribeToBranch(branchId, onConfirmed) {
    const echo = getEcho();
    if (!echo || !branchId) {
        return () => {};
    }

    const channelName = `branches.${branchId}`;
    echo.private(channelName).listen('.transaction.confirmed', onConfirmed);

    return () => {
        try {
            echo.leave(channelName);
        } catch {
            // Ignore cleanup errors if socket already closed
        }
    };
}

export function subscribeToTransaction(transactionId, onConfirmed) {
    const echo = getEcho();
    if (!echo || !transactionId) {
        return () => {};
    }

    const channelName = `transactions.${transactionId}`;
    echo.private(channelName).listen('.transaction.confirmed', onConfirmed);

    return () => {
        try {
            echo.leave(channelName);
        } catch {
            // Ignore cleanup errors if socket already closed
        }
    };
}

export function disconnectEcho() {
    if (echoInstance) {
        try {
            echoInstance.disconnect();
        } catch {
            // Ignore disconnect errors
        }
        echoInstance = null;
    }
}
