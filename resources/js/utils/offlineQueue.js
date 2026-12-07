/**
 * Antrean transaksi offline kasir (mode offline issue #10).
 *
 * Saat kasir offline, checkout disimpan di localStorage beserta kunci
 * idempotency-nya. Begitu online kembali, antrean diputar ke server
 * lewat /kasir; server menolak duplikat dari kunci yang sama, jadi
 * kirim ulang yang tidak sengaja tidak membuat dua transaksi.
 * Hanya checkout baru yang diantrekan; menyelesaikan transaksi
 * ditahan tetap butuh koneksi.
 */

const STORAGE_KEY = 'gaiden-pos-offline-queue';

export function loadQueue() {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];

        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

function saveQueue(queue) {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(queue));
}

function newKey() {
    if (window.crypto?.randomUUID) {
        return window.crypto.randomUUID();
    }

    return 'offline-' + Date.now() + '-' + Math.random().toString(36).slice(2);
}

export function enqueueSale(payload) {
    const queue = loadQueue();
    const item = {
        key: newKey(),
        payload,
        createdAt: new Date().toISOString(),
    };

    queue.push(item);
    saveQueue(queue);

    return item;
}

export function removeQueuedSale(key) {
    saveQueue(loadQueue().filter((item) => item.key !== key));
}
