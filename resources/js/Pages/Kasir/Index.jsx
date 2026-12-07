import InputError from '@/Components/InputError';
import Modal from '@/Components/Modal';
import Pagination from '@/Components/Pagination';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { formatRupiah } from '@/utils/format';
import { enqueueSale, loadQueue, removeQueuedSale } from '@/utils/offlineQueue';
import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { useEffect, useMemo, useRef, useState } from 'react';

const inputClass =
    'mt-1 block w-full min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]';

const btnPrimary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md bg-[#DC2626] px-5 py-2 text-sm font-semibold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-[#DC2626] focus:ring-offset-2 disabled:opacity-50';

const btnSecondary =
    'inline-flex min-h-[44px] items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2 text-sm font-semibold text-[#0F172A] hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2';

const PAYMENT_METHODS = [
    { value: 'tunai', label: 'Tunai' },
    { value: 'transfer', label: 'Transfer' },
    { value: 'qris', label: 'QRIS' },
    { value: 'debit', label: 'Debit' },
    { value: 'kartu', label: 'Kartu Kredit' },
];

const QUICK_CASH = [10000, 20000, 50000, 100000];

function calcTotals(cart, globalDiscountPercent, taxMode, taxEnabled, promoDiscount = 0, pointsValue = 0) {
    const subtotal = cart.reduce(
        (sum, item) => sum + (item.price - (item.discount || 0)) * item.qty,
        0,
    );
    const discountTotal = Math.round((subtotal * globalDiscountPercent) / 100);
    const taxable = Math.max(0, subtotal - discountTotal - promoDiscount - pointsValue);
    const taxTotal = !taxEnabled
        ? 0
        : taxMode === 'inclusive'
          ? Math.round((taxable * 11) / 111)
          : Math.round((taxable * 11) / 100);
    const grandTotal = taxMode === 'inclusive' || !taxEnabled ? taxable : taxable + taxTotal;

    return { subtotal, discountTotal, promoDiscount, pointsValue, taxTotal, grandTotal };
}

export default function KasirIndex({
    products,
    outlets,
    defaultOutletId,
    customers,
    heldSales,
    heldSale,
    filters,
}) {
    const [cart, setCart] = useState(() =>
        heldSale
            ? heldSale.items.map((item) => ({
                  product_id: item.product_id,
                  name: item.product_name,
                  sku: item.product?.sku || '',
                  price: Number(item.price),
                  qty: item.qty,
                  discount: Number(item.discount),
                  stock: item.product?.stock ?? 0,
              }))
            : [],
    );
    const [search, setSearch] = useState(filters.search || '');
    const [searchResults, setSearchResults] = useState(null);
    const [outletId, setOutletId] = useState(
        defaultOutletId || outlets[0]?.id || '',
    );
    const [customerId, setCustomerId] = useState(heldSale?.customer_id || '');
    const [globalDiscount, setGlobalDiscount] = useState(
        heldSale ? Number(heldSale.global_discount_percent) : 0,
    );
    const [taxMode, setTaxMode] = useState(heldSale?.tax_mode || 'exclusive');
    const [taxEnabled, setTaxEnabled] = useState(
        heldSale ? Boolean(heldSale.tax_enabled) : true,
    );
    const [notes, setNotes] = useState(heldSale?.notes || '');
    const [heldLabel, setHeldLabel] = useState('');
    const [promoCode, setPromoCode] = useState('');
    const [promo, setPromo] = useState(null);
    const [promoError, setPromoError] = useState('');
    const [checkingPromo, setCheckingPromo] = useState(false);
    const [pointsToRedeem, setPointsToRedeem] = useState('');
    const [showPayment, setShowPayment] = useState(false);
    const [showHeld, setShowHeld] = useState(false);
    const [payments, setPayments] = useState([{ method: 'tunai', amount: '', reference: '' }]);
    const [processing, setProcessing] = useState(false);
    const [isOnline, setIsOnline] = useState(
        typeof navigator === 'undefined' ? true : navigator.onLine,
    );
    const [queue, setQueue] = useState([]);
    const [syncing, setSyncing] = useState(false);
    const [syncMessage, setSyncMessage] = useState('');
    const { errors } = usePage().props;
    const searchTimer = useRef(null);

    useEffect(() => {
        setQueue(loadQueue());

        const goOnline = () => setIsOnline(true);
        const goOffline = () => setIsOnline(false);

        window.addEventListener('online', goOnline);
        window.addEventListener('offline', goOffline);

        return () => {
            window.removeEventListener('online', goOnline);
            window.removeEventListener('offline', goOffline);
        };
    }, []);

    useEffect(() => {
        if (isOnline && queue.length > 0) {
            syncQueue();
        }
        // Hanya jalan saat status koneksi berubah.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isOnline]);

    const selectedCustomer = useMemo(
        () => customers.find((c) => String(c.id) === String(customerId)) || null,
        [customers, customerId],
    );

    const baseTotals = useMemo(
        () => calcTotals(cart, Number(globalDiscount) || 0, taxMode, taxEnabled),
        [cart, globalDiscount, taxMode, taxEnabled],
    );

    const promoDiscount = promo?.discount || 0;
    const taxableAfterPromo = Math.max(
        0,
        baseTotals.subtotal - baseTotals.discountTotal - promoDiscount,
    );
    const maxPoints = selectedCustomer?.is_member
        ? Math.min(selectedCustomer.points, Math.floor(taxableAfterPromo / 100))
        : 0;
    const pointsRedeemed = Math.max(
        0,
        Math.min(Number(pointsToRedeem) || 0, maxPoints),
    );
    const pointsValue = pointsRedeemed * 100;

    const totals = useMemo(
        () =>
            calcTotals(
                cart,
                Number(globalDiscount) || 0,
                taxMode,
                taxEnabled,
                promoDiscount,
                pointsValue,
            ),
        [cart, globalDiscount, taxMode, taxEnabled, promoDiscount, pointsValue],
    );

    const checkPromo = () => {
        if (!promoCode.trim() || cart.length === 0) return;

        setCheckingPromo(true);
        setPromoError('');

        axios
            .post(route('kasir.cek-promo'), {
                code: promoCode.trim().toUpperCase(),
                subtotal: taxableAfterPromo + promoDiscount,
                customer_id: customerId || null,
            })
            .then((res) => setPromo(res.data.data))
            .catch((err) =>
                setPromoError(
                    err.response?.data?.message || 'Kode promo tidak bisa dipakai.',
                ),
            )
            .finally(() => setCheckingPromo(false));
    };

    const changeCustomer = (value) => {
        setCustomerId(value);
        setPromo(null);
        setPromoCode('');
        setPromoError('');
        setPointsToRedeem('');
    };

    const paidTotal = useMemo(
        () => payments.reduce((sum, p) => sum + (Number(p.amount) || 0), 0),
        [payments],
    );
    const hasCash = payments.some((p) => p.method === 'tunai');
    const change = paidTotal - totals.grandTotal;
    const paymentValid =
        cart.length > 0 &&
        paidTotal >= totals.grandTotal &&
        (hasCash || paidTotal === totals.grandTotal);

    const clearCartAfterCheckout = () => {
        setCart([]);
        setShowPayment(false);
        setPromo(null);
        setPromoCode('');
        setPromoError('');
        setPointsToRedeem('');
    };

    /**
     * Putar antrean offline ke server. Tiap item membawa kunci
     * idempotency-nya sendiri, jadi sinkronisasi yang terputus lalu
     * diulang tidak membuat transaksi ganda. Item yang ditolak
     * validasi (422, mis. stok sudah habis) dikeluarkan dari antrean
     * supaya tidak mengulang selamanya; kasir memeriksanya manual.
     */
    const syncQueue = async () => {
        const items = loadQueue();

        if (syncing || items.length === 0) return;

        setSyncing(true);
        setSyncMessage('');

        let done = 0;
        let failed = 0;

        for (const item of items) {
            try {
                await axios.post(route('kasir.store'), item.payload, {
                    headers: {
                        'Idempotency-Key': item.key,
                        'X-Offline-Sync': '1',
                        Accept: 'application/json',
                    },
                });
                removeQueuedSale(item.key);
                done += 1;
            } catch (err) {
                if (err.response?.status === 422) {
                    removeQueuedSale(item.key);
                }

                failed += 1;

                if (!err.response) {
                    break;
                }
            }
        }

        setQueue(loadQueue());
        setSyncing(false);

        if (done > 0 && failed === 0) {
            setSyncMessage(done + ' transaksi offline berhasil disinkronkan.');
        } else if (done > 0) {
            setSyncMessage(
                done +
                    ' transaksi tersinkron, ' +
                    failed +
                    ' gagal. Yang ditolak validasi (mis. stok habis) sudah dikeluarkan dari antrean, periksa riwayat penjualan.',
            );
        } else if (failed > 0) {
            setSyncMessage('Sinkronisasi gagal, antrean tetap tersimpan. Coba lagi saat online.');
        }
    };

    const submitCheckout = (e) => {
        e.preventDefault();
        if (!paymentValid || processing) return;

        const paymentPayload = payments.map((p) => ({
            method: p.method,
            amount: Number(p.amount) || 0,
            reference: p.reference || null,
        }));

        const payload = { ...cartPayload(), payments: paymentPayload };

        const options = {
            onFinish: () => setProcessing(false),
            onSuccess: clearCartAfterCheckout,
        };

        if (heldSale) {
            if (!navigator.onLine) {
                setSyncMessage('Menyelesaikan transaksi ditahan butuh koneksi internet.');
                return;
            }

            setProcessing(true);
            router.post(route('kasir.complete', heldSale.id), { payments: paymentPayload }, options);
            return;
        }

        if (!navigator.onLine) {
            enqueueSale(payload);
            setQueue(loadQueue());
            clearCartAfterCheckout();
            setSyncMessage(
                'Offline: transaksi disimpan di antrean dan akan disinkronkan saat online.',
            );
            return;
        }

        setProcessing(true);
        router.post(route('kasir.store'), payload, options)?.catch?.(() => {
            setProcessing(false);

            if (!navigator.onLine) {
                enqueueSale(payload);
                setQueue(loadQueue());
                setSyncMessage('Koneksi putus: transaksi disimpan di antrean.');
            }
        });
    };

    useEffect(() => {
        if (!search.trim()) {
            setSearchResults(null);
            return;
        }

        clearTimeout(searchTimer.current);
        searchTimer.current = setTimeout(() => {
            fetch(route('kasir.produk') + '?q=' + encodeURIComponent(search), {
                headers: { Accept: 'application/json' },
            })
                .then((res) => res.json())
                .then((json) => setSearchResults(json.data))
                .catch(() => setSearchResults([]));
        }, 250);

        return () => clearTimeout(searchTimer.current);
    }, [search]);

    const addToCart = (product) => {
        setCart((prev) => {
            const found = prev.find((item) => item.product_id === product.id);

            if (found) {
                if (found.qty + 1 > product.stock) return prev;
                return prev.map((item) =>
                    item.product_id === product.id ? { ...item, qty: item.qty + 1 } : item,
                );
            }

            if (product.stock < 1) return prev;

            return [
                ...prev,
                {
                    product_id: product.id,
                    name: product.name,
                    sku: product.sku,
                    price: Number(product.selling_price),
                    qty: 1,
                    discount: 0,
                    stock: product.stock,
                },
            ];
        });
    };

    const updateQty = (productId, qty) => {
        setCart((prev) =>
            prev
                .map((item) =>
                    item.product_id === productId
                        ? { ...item, qty: Math.max(0, Math.min(qty, item.stock)) }
                        : item,
                )
                .filter((item) => item.qty > 0),
        );
    };

    const updateDiscount = (productId, discount) => {
        setCart((prev) =>
            prev.map((item) =>
                item.product_id === productId
                    ? {
                          ...item,
                          discount: Math.max(0, Math.min(Number(discount) || 0, item.price - 1)),
                      }
                    : item,
            ),
        );
    };

    const removeItem = (productId) => {
        setCart((prev) => prev.filter((item) => item.product_id !== productId));
    };

    const cartPayload = () => ({
        outlet_id: outletId,
        customer_id: customerId || null,
        items: cart.map((item) => ({
            product_id: item.product_id,
            qty: item.qty,
            discount: item.discount || 0,
        })),
        global_discount_percent: Number(globalDiscount) || 0,
        promo_code: promo?.code || null,
        points_redeemed: pointsRedeemed,
        tax_mode: taxMode,
        tax_enabled: taxEnabled,
        notes: notes || null,
    });

    const openPayment = () => {
        setPayments([{ method: 'tunai', amount: String(totals.grandTotal), reference: '' }]);
        setShowPayment(true);
    };

    const submitHold = () => {
        router.post(route('kasir.hold'), {
            ...cartPayload(),
            held_label: heldLabel || null,
        });
    };

    const resumeHeld = (id) => {
        router.get(route('kasir.index'), { held: id });
    };

    const deleteHeld = (id) => {
        router.delete(route('kasir.destroy-held', id));
    };

    const visibleProducts = searchResults ?? products.data;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold leading-tight text-[#0F172A]">Kasir</h2>
                    <button
                        type="button"
                        onClick={() => setShowHeld(true)}
                        className={btnSecondary}
                    >
                        Ditahan ({heldSales.length})
                    </button>
                </div>
            }
        >
            <Head title="Kasir" />

            {!isOnline && (
                <div
                    className="mb-4 rounded-md border border-amber-600/30 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800"
                    role="status"
                >
                    Anda sedang offline. Checkout baru disimpan di antrean dan
                    disinkronkan otomatis saat online kembali.
                </div>
            )}

            {queue.length > 0 && (
                <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <p className="text-sm font-medium text-[#0F172A]">
                        Antrean offline: {queue.length} transaksi menunggu sinkronisasi.
                    </p>
                    <button
                        type="button"
                        onClick={syncQueue}
                        disabled={!isOnline || syncing}
                        className={btnPrimary}
                    >
                        {syncing ? 'Menyinkronkan...' : 'Sinkronkan sekarang (' + queue.length + ')'}
                    </button>
                </div>
            )}

            {syncMessage && (
                <p className="mb-4 text-sm font-medium text-slate-700" role="status">
                    {syncMessage}
                </p>
            )}

            <div className="grid gap-6 lg:grid-cols-5">
                {/* Kiri: cari + grid produk */}
                <div className="lg:col-span-3">
                    <div className="mb-4 flex flex-col gap-3 sm:flex-row">
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' && searchResults?.length === 1) {
                                    addToCart(searchResults[0]);
                                    setSearch('');
                                }
                            }}
                            placeholder="Cari nama, SKU, atau scan barcode..."
                            className="min-h-[44px] flex-1 rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]"
                            autoFocus
                        />
                        <select
                            value={outletId}
                            onChange={(e) => setOutletId(e.target.value)}
                            className="min-h-[44px] rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]"
                            aria-label="Outlet"
                        >
                            {outlets.map((outlet) => (
                                <option key={outlet.id} value={outlet.id}>
                                    {outlet.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    {heldSale && (
                        <div className="mb-4 rounded-md border border-amber-600/30 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                            Melanjutkan transaksi ditahan {heldSale.invoice_number}. Selesaikan
                            pembayaran untuk mengurangi stok.
                        </div>
                    )}

                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        {visibleProducts.map((product) => (
                            <button
                                key={product.id}
                                type="button"
                                onClick={() => addToCart(product)}
                                disabled={product.stock < 1}
                                className="rounded-md border border-slate-200 bg-white p-4 text-left shadow-sm hover:border-[#DC2626] disabled:opacity-50"
                            >
                                <p className="text-sm font-semibold text-[#0F172A]">{product.name}</p>
                                <p className="mt-1 text-xs text-slate-500">{product.sku}</p>
                                <p className="mt-2 text-sm font-bold text-[#DC2626]">
                                    {formatRupiah(product.selling_price)}
                                </p>
                                <p
                                    className={
                                        'mt-1 text-xs ' +
                                        (product.stock <= 5 ? 'font-semibold text-[#DC2626]' : 'text-slate-500')
                                    }
                                >
                                    Stok: {product.stock}
                                </p>
                            </button>
                        ))}
                    </div>

                    {visibleProducts.length === 0 && (
                        <p className="mt-6 text-center text-sm text-slate-500">
                            Produk tidak ditemukan.
                        </p>
                    )}

                    {!searchResults && (
                        <div className="mt-5">
                            <Pagination links={products.links} />
                        </div>
                    )}
                </div>

                {/* Kanan: keranjang */}
                <div className="lg:col-span-2">
                    <div className="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 className="text-base font-semibold text-[#0F172A]">Keranjang</h3>

                        <div className="mt-4">
                            <label className="text-sm font-medium text-slate-700" htmlFor="pelanggan">
                                Pelanggan (opsional)
                            </label>
                            <select
                                id="pelanggan"
                                value={customerId}
                                onChange={(e) => changeCustomer(e.target.value)}
                                className={inputClass}
                            >
                                <option value="">Pelanggan umum</option>
                                {customers.map((customer) => (
                                    <option key={customer.id} value={customer.id}>
                                        {customer.name} ({customer.phone})
                                    </option>
                                ))}
                            </select>
                            {selectedCustomer && (
                                <p className="mt-1 text-sm text-slate-600">
                                    {selectedCustomer.is_member
                                        ? `Member, poin: ${selectedCustomer.points} (senilai ${formatRupiah(selectedCustomer.points * 100)})`
                                        : 'Bukan member, tidak mendapat poin.'}
                                </p>
                            )}
                        </div>

                        <div className="mt-4">
                            <label className="text-sm font-medium text-slate-700" htmlFor="kode-promo">
                                Kode promo (opsional)
                            </label>
                            <div className="mt-1 flex gap-2">
                                <input
                                    id="kode-promo"
                                    type="text"
                                    value={promoCode}
                                    onChange={(e) => {
                                        setPromoCode(e.target.value.toUpperCase());
                                        setPromo(null);
                                        setPromoError('');
                                    }}
                                    onKeyDown={(e) => {
                                        if (e.key === 'Enter') {
                                            e.preventDefault();
                                            checkPromo();
                                        }
                                    }}
                                    placeholder="Contoh: HEMAT10"
                                    className="min-h-[44px] flex-1 rounded-md border-slate-300 shadow-sm focus:border-[#DC2626] focus:ring-[#DC2626] text-[#0F172A]"
                                />
                                <button
                                    type="button"
                                    onClick={checkPromo}
                                    disabled={!promoCode.trim() || cart.length === 0 || checkingPromo}
                                    className={btnSecondary}
                                >
                                    {checkingPromo ? 'Mengecek...' : 'Cek Promo'}
                                </button>
                            </div>
                            {promo && (
                                <p className="mt-1 text-sm font-medium text-[#15803D]">
                                    {promo.name}: potongan {formatRupiah(promo.discount)}
                                </p>
                            )}
                            {promoError && <InputError message={promoError} className="mt-1" />}
                        </div>

                        {selectedCustomer?.is_member && selectedCustomer.points > 0 && (
                            <div className="mt-4">
                                <label className="text-sm font-medium text-slate-700" htmlFor="tukar-poin">
                                    Tukar poin (maks {maxPoints} poin = {formatRupiah(maxPoints * 100)})
                                </label>
                                <input
                                    id="tukar-poin"
                                    type="number"
                                    min="0"
                                    max={maxPoints}
                                    value={pointsToRedeem}
                                    onChange={(e) => setPointsToRedeem(e.target.value)}
                                    placeholder="Jumlah poin"
                                    className={inputClass}
                                />
                                {pointsValue > 0 && (
                                    <p className="mt-1 text-sm font-medium text-[#15803D]">
                                        Potongan {formatRupiah(pointsValue)} dari {pointsRedeemed} poin
                                    </p>
                                )}
                            </div>
                        )}

                        {cart.length === 0 ? (
                            <p className="mt-6 text-sm text-slate-500">
                                Keranjang masih kosong. Klik produk atau scan barcode untuk
                                menambahkan.
                            </p>
                        ) : (
                            <ul className="mt-4 divide-y divide-slate-100">
                                {cart.map((item) => (
                                    <li key={item.product_id} className="py-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <p className="text-sm font-semibold text-[#0F172A]">
                                                    {item.name}
                                                </p>
                                                <p className="text-xs text-slate-500">
                                                    {formatRupiah(item.price)} / pcs
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => removeItem(item.product_id)}
                                                className="text-sm font-medium text-[#DC2626] hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                        <div className="mt-2 flex items-center gap-2">
                                            <button
                                                type="button"
                                                onClick={() => updateQty(item.product_id, item.qty - 1)}
                                                className="inline-flex h-9 w-9 items-center justify-center rounded-md border border-slate-300 text-lg font-bold"
                                                aria-label="Kurangi jumlah"
                                            >
                                                -
                                            </button>
                                            <input
                                                type="number"
                                                min="1"
                                                max={item.stock}
                                                value={item.qty}
                                                onChange={(e) =>
                                                    updateQty(item.product_id, Number(e.target.value) || 0)
                                                }
                                                className="h-9 w-16 rounded-md border-slate-300 text-center text-sm"
                                                aria-label="Jumlah"
                                            />
                                            <button
                                                type="button"
                                                onClick={() => updateQty(item.product_id, item.qty + 1)}
                                                className="inline-flex h-9 w-9 items-center justify-center rounded-md border border-slate-300 text-lg font-bold"
                                                aria-label="Tambah jumlah"
                                            >
                                                +
                                            </button>
                                            <input
                                                type="number"
                                                min="0"
                                                value={item.discount || ''}
                                                onChange={(e) =>
                                                    updateDiscount(item.product_id, e.target.value)
                                                }
                                                placeholder="Diskon Rp"
                                                className="h-9 w-28 rounded-md border-slate-300 text-sm"
                                                aria-label="Diskon per barang"
                                            />
                                            <span className="ml-auto text-sm font-semibold text-[#0F172A]">
                                                {formatRupiah((item.price - (item.discount || 0)) * item.qty)}
                                            </span>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}

                        <dl className="mt-4 space-y-2 border-t border-slate-200 pt-4 text-sm">
                            <div className="flex justify-between">
                                <dt className="text-slate-600">Subtotal</dt>
                                <dd className="font-medium">{formatRupiah(totals.subtotal)}</dd>
                            </div>
                            <div className="flex items-center justify-between gap-2">
                                <dt className="text-slate-600">Diskon global (%)</dt>
                                <dd>
                                    <input
                                        type="number"
                                        min="0"
                                        max="100"
                                        value={globalDiscount}
                                        onChange={(e) => setGlobalDiscount(e.target.value)}
                                        className="h-9 w-20 rounded-md border-slate-300 text-right text-sm"
                                        aria-label="Diskon global persen"
                                    />
                                </dd>
                            </div>
                            {totals.discountTotal > 0 && (
                                <div className="flex justify-between">
                                    <dt className="text-slate-600">Diskon</dt>
                                    <dd className="font-medium text-[#DC2626]">
                                        -{formatRupiah(totals.discountTotal)}
                                    </dd>
                                </div>
                            )}
                            {totals.promoDiscount > 0 && (
                                <div className="flex justify-between">
                                    <dt className="text-slate-600">
                                        Promo {promo?.code}
                                    </dt>
                                    <dd className="font-medium text-[#DC2626]">
                                        -{formatRupiah(totals.promoDiscount)}
                                    </dd>
                                </div>
                            )}
                            {totals.pointsValue > 0 && (
                                <div className="flex justify-between">
                                    <dt className="text-slate-600">
                                        Tukar poin ({pointsRedeemed} poin)
                                    </dt>
                                    <dd className="font-medium text-[#DC2626]">
                                        -{formatRupiah(totals.pointsValue)}
                                    </dd>
                                </div>
                            )}
                            <div className="flex items-center justify-between gap-2">
                                <dt className="flex items-center gap-2 text-slate-600">
                                    <input
                                        type="checkbox"
                                        checked={taxEnabled}
                                        onChange={(e) => setTaxEnabled(e.target.checked)}
                                        className="h-4 w-4 rounded border-slate-300 text-[#DC2626] focus:ring-[#DC2626]"
                                    />
                                    PPN 11%
                                </dt>
                                <dd>
                                    <select
                                        value={taxMode}
                                        onChange={(e) => setTaxMode(e.target.value)}
                                        disabled={!taxEnabled}
                                        className="h-9 rounded-md border-slate-300 text-sm disabled:opacity-50"
                                        aria-label="Mode PPN"
                                    >
                                        <option value="exclusive">Di luar harga</option>
                                        <option value="inclusive">Termasuk harga</option>
                                    </select>
                                </dd>
                            </div>
                            {taxEnabled && (
                                <div className="flex justify-between">
                                    <dt className="text-slate-600">PPN 11%</dt>
                                    <dd className="font-medium">{formatRupiah(totals.taxTotal)}</dd>
                                </div>
                            )}
                            <div className="flex justify-between border-t border-slate-200 pt-2 text-base">
                                <dt className="font-semibold text-[#0F172A]">Total</dt>
                                <dd className="font-bold text-[#DC2626]">
                                    {formatRupiah(totals.grandTotal)}
                                </dd>
                            </div>
                        </dl>

                        <div className="mt-4">
                            <label className="text-sm font-medium text-slate-700" htmlFor="catatan">
                                Catatan (opsional)
                            </label>
                            <input
                                id="catatan"
                                type="text"
                                value={notes}
                                onChange={(e) => setNotes(e.target.value)}
                                maxLength="500"
                                className={inputClass}
                                placeholder="Contoh: dibungkus kado"
                            />
                        </div>

                        {errors.items && <InputError message={errors.items} className="mt-3" />}
                        {errors.payments && <InputError message={errors.payments} className="mt-3" />}
                        {errors.promo_code && <InputError message={errors.promo_code} className="mt-3" />}
                        {errors.points_redeemed && <InputError message={errors.points_redeemed} className="mt-3" />}

                        <div className="mt-5 flex gap-2">
                            <button
                                type="button"
                                onClick={openPayment}
                                disabled={cart.length === 0}
                                className={btnPrimary + ' flex-1'}
                            >
                                Bayar {formatRupiah(totals.grandTotal)}
                            </button>
                            <button
                                type="button"
                                onClick={submitHold}
                                disabled={cart.length === 0 || processing || Boolean(heldSale)}
                                className={btnSecondary}
                                title={heldSale ? 'Transaksi yang dilanjutkan tidak bisa ditahan lagi' : ''}
                            >
                                Tahan
                            </button>
                        </div>

                        <div className="mt-3">
                            <label className="text-sm font-medium text-slate-700" htmlFor="label-tahan">
                                Label tahan (opsional, contoh: Meja 3)
                            </label>
                            <input
                                id="label-tahan"
                                type="text"
                                value={heldLabel}
                                onChange={(e) => setHeldLabel(e.target.value)}
                                maxLength="100"
                                className={inputClass}
                                placeholder="Nama pelanggan atau meja"
                            />
                        </div>
                    </div>
                </div>
            </div>

            {/* Modal pembayaran */}
            <Modal show={showPayment} onClose={() => setShowPayment(false)} maxWidth="lg">
                <form onSubmit={submitCheckout} className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">Pembayaran</h3>
                    <p className="mt-1 text-sm text-slate-600">
                        Total yang harus dibayar:{' '}
                        <span className="font-bold text-[#DC2626]">
                            {formatRupiah(totals.grandTotal)}
                        </span>
                    </p>

                    <div className="mt-4 space-y-3">
                        {payments.map((payment, index) => (
                            <div key={index} className="flex flex-col gap-2 rounded-md border border-slate-200 p-3 sm:flex-row">
                                <select
                                    value={payment.method}
                                    onChange={(e) =>
                                        setPayments((prev) =>
                                            prev.map((p, i) =>
                                                i === index ? { ...p, method: e.target.value } : p,
                                            ),
                                        )
                                    }
                                    className="min-h-[44px] rounded-md border-slate-300 text-sm"
                                    aria-label="Metode pembayaran"
                                >
                                    {PAYMENT_METHODS.map((m) => (
                                        <option key={m.value} value={m.value}>
                                            {m.label}
                                        </option>
                                    ))}
                                </select>
                                <input
                                    type="number"
                                    min="0"
                                    value={payment.amount}
                                    onChange={(e) =>
                                        setPayments((prev) =>
                                            prev.map((p, i) =>
                                                i === index ? { ...p, amount: e.target.value } : p,
                                            ),
                                        )
                                    }
                                    placeholder="Jumlah Rp"
                                    className="min-h-[44px] flex-1 rounded-md border-slate-300 text-sm"
                                    aria-label="Jumlah pembayaran"
                                />
                                {payment.method !== 'tunai' && (
                                    <input
                                        type="text"
                                        value={payment.reference}
                                        onChange={(e) =>
                                            setPayments((prev) =>
                                                prev.map((p, i) =>
                                                    i === index ? { ...p, reference: e.target.value } : p,
                                                ),
                                            )
                                        }
                                        placeholder="No. referensi"
                                        maxLength="100"
                                        className="min-h-[44px] flex-1 rounded-md border-slate-300 text-sm"
                                        aria-label="Nomor referensi"
                                    />
                                )}
                                {payments.length > 1 && (
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setPayments((prev) => prev.filter((_, i) => i !== index))
                                        }
                                        className="text-sm font-medium text-[#DC2626] hover:underline"
                                    >
                                        Hapus
                                    </button>
                                )}
                            </div>
                        ))}
                    </div>

                    <button
                        type="button"
                        onClick={() =>
                            setPayments((prev) => [...prev, { method: 'transfer', amount: '', reference: '' }])
                        }
                        className="mt-3 text-sm font-medium text-[#DC2626] hover:underline"
                    >
                        + Tambah pembayaran (split payment)
                    </button>

                    <div className="mt-4 flex flex-wrap gap-2">
                        <span className="text-sm text-slate-600">Uang tunai cepat:</span>
                        {QUICK_CASH.map((amount) => (
                            <button
                                key={amount}
                                type="button"
                                onClick={() =>
                                    setPayments((prev) =>
                                        prev.map((p, i) =>
                                            i === 0 ? { ...p, method: 'tunai', amount: String(amount) } : p,
                                        ),
                                    )
                                }
                                className="rounded-md border border-slate-300 px-3 py-1 text-sm font-medium hover:bg-slate-50"
                            >
                                {formatRupiah(amount)}
                            </button>
                        ))}
                        <button
                            type="button"
                            onClick={() =>
                                setPayments((prev) =>
                                    prev.map((p, i) =>
                                        i === 0 ? { ...p, amount: String(totals.grandTotal) } : p,
                                    ),
                                )
                            }
                            className="rounded-md border border-slate-300 px-3 py-1 text-sm font-medium hover:bg-slate-50"
                        >
                            Uang pas
                        </button>
                    </div>

                    <dl className="mt-4 space-y-1 border-t border-slate-200 pt-3 text-sm">
                        <div className="flex justify-between">
                            <dt className="text-slate-600">Dibayar</dt>
                            <dd className="font-medium">{formatRupiah(paidTotal)}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-slate-600">Kembalian</dt>
                            <dd className="font-semibold text-[#15803D]">
                                {formatRupiah(Math.max(0, change))}
                            </dd>
                        </div>
                        {paidTotal > 0 && paidTotal < totals.grandTotal && (
                            <p className="text-sm font-medium text-[#DC2626]">
                                Kurang {formatRupiah(totals.grandTotal - paidTotal)}.
                            </p>
                        )}
                        {!hasCash && paidTotal > totals.grandTotal && (
                            <p className="text-sm font-medium text-[#DC2626]">
                                Pembayaran non-tunai harus pas dengan total.
                            </p>
                        )}
                    </dl>

                    <div className="mt-5 flex justify-end gap-2">
                        <button type="button" onClick={() => setShowPayment(false)} className={btnSecondary}>
                            Batal
                        </button>
                        <button type="submit" disabled={!paymentValid || processing} className={btnPrimary}>
                            {processing ? 'Memproses...' : 'Selesaikan Transaksi'}
                        </button>
                    </div>
                </form>
            </Modal>

            {/* Modal transaksi ditahan */}
            <Modal show={showHeld} onClose={() => setShowHeld(false)} maxWidth="lg">
                <div className="p-6">
                    <h3 className="text-lg font-semibold text-[#0F172A]">Transaksi Ditahan</h3>
                    {heldSales.length === 0 ? (
                        <p className="mt-3 text-sm text-slate-500">Belum ada transaksi ditahan.</p>
                    ) : (
                        <ul className="mt-4 divide-y divide-slate-100">
                            {heldSales.map((held) => (
                                <li key={held.id} className="flex items-center justify-between gap-3 py-3">
                                    <div>
                                        <p className="text-sm font-semibold text-[#0F172A]">
                                            {held.invoice_number}
                                            {held.held_label ? ' - ' + held.held_label : ''}
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            {held.outlet?.name} &middot; {formatRupiah(held.grand_total)}
                                        </p>
                                    </div>
                                    <div className="flex gap-2">
                                        <button
                                            type="button"
                                            onClick={() => resumeHeld(held.id)}
                                            className={btnPrimary}
                                        >
                                            Lanjutkan
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => deleteHeld(held.id)}
                                            className={btnSecondary}
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                    <div className="mt-5 flex justify-end">
                        <button type="button" onClick={() => setShowHeld(false)} className={btnSecondary}>
                            Tutup
                        </button>
                    </div>
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}
