// Tes unit antrean offline kasir (node:test, tanpa runner tambahan).
// Jalankan: npm run test:js
import test from 'node:test';
import assert from 'node:assert/strict';

const store = new Map();

globalThis.window = {
    localStorage: {
        getItem: (key) => (store.has(key) ? store.get(key) : null),
        setItem: (key, value) => store.set(key, value),
        removeItem: (key) => store.delete(key),
    },
    crypto: { randomUUID: () => 'uuid-tes-1' },
};

const { loadQueue, enqueueSale, removeQueuedSale } = await import('./offlineQueue.js');

test('antrean kosong di awal', () => {
    assert.deepEqual(loadQueue(), []);
});

test('enqueue menyimpan payload beserta kunci', () => {
    const item = enqueueSale({ outlet_id: 1, items: [] });

    assert.equal(item.key, 'uuid-tes-1');
    assert.deepEqual(loadQueue(), [item]);
});

test('remove menghapus item dari antrean', () => {
    enqueueSale({ outlet_id: 1, items: [] });
    removeQueuedSale('uuid-tes-1');

    assert.deepEqual(loadQueue(), []);
});

test('data rusak di localStorage dibaca sebagai antrean kosong', () => {
    store.set('gaiden-pos-offline-queue', '{bukan-json');

    assert.deepEqual(loadQueue(), []);
});
