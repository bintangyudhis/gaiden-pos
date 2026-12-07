import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import { router, useForm } from '@inertiajs/react';

export default function ApiTokenForm({ tokens = [], newToken = null, className = '' }) {
    const { data, setData, post, errors, processing, reset } = useForm({
        name: '',
        expires_in_days: '30',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('profile.tokens.store'), {
            onSuccess: () => reset('name'),
        });
    };

    const revoke = (id) => {
        if (window.confirm('Cabut token ini? Integrasi yang memakainya akan berhenti.')) {
            router.delete(route('profile.tokens.destroy', id));
        }
    };

    const formatDate = (value) =>
        value ? new Date(value).toLocaleDateString('id-ID') : '-';

    return (
        <section className={className}>
            <header>
                <h2 className="text-lg font-medium text-gray-900">Token API</h2>

                <p className="mt-1 text-sm text-gray-600">
                    Token Sanctum untuk menghubungkan aplikasi lain ke API Gaiden POS.
                    Token hanya tampil sekali setelah dibuat, jadi salin dan simpan
                    baik-baik.
                </p>
            </header>

            {newToken && (
                <div className="mt-6 rounded-md border border-green-600/30 bg-green-50 px-4 py-3">
                    <p className="text-sm font-medium text-green-800">
                        Token baru (hanya tampil sekali):
                    </p>
                    <p className="mt-1 break-all font-mono text-sm text-green-900">{newToken}</p>
                </div>
            )}

            <form onSubmit={submit} className="mt-6 space-y-6">
                <div>
                    <InputLabel htmlFor="token_name" value="Nama token" />

                    <TextInput
                        id="token_name"
                        className="mt-1 block w-full"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        placeholder="mis. integrasi-toko-online"
                        required
                        maxLength={100}
                    />

                    <InputError className="mt-2" message={errors.name} />
                </div>

                <div>
                    <InputLabel htmlFor="token_expiry" value="Masa berlaku" />

                    <select
                        id="token_expiry"
                        className="mt-1 block w-full min-h-[44px] rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        value={data.expires_in_days}
                        onChange={(e) => setData('expires_in_days', e.target.value)}
                    >
                        <option value="7">7 hari</option>
                        <option value="30">30 hari</option>
                        <option value="90">90 hari</option>
                        <option value="365">1 tahun</option>
                        <option value="">Tanpa batas</option>
                    </select>

                    <InputError className="mt-2" message={errors.expires_in_days} />
                </div>

                <div className="flex items-center gap-4">
                    <PrimaryButton disabled={processing}>Buat token</PrimaryButton>
                </div>
            </form>

            {tokens.length > 0 && (
                <ul className="mt-6 divide-y divide-gray-200 border-t border-gray-200">
                    {tokens.map((token) => (
                        <li key={token.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p className="text-sm font-medium text-gray-900">{token.name}</p>
                                <p className="text-xs text-gray-500">
                                    Dibuat {formatDate(token.created_at)}
                                    {' | '}Terakhir dipakai {formatDate(token.last_used_at)}
                                    {' | '}Kedaluwarsa {formatDate(token.expires_at)}
                                </p>
                            </div>
                            <DangerButton type="button" onClick={() => revoke(token.id)}>
                                Cabut
                            </DangerButton>
                        </li>
                    ))}
                </ul>
            )}

            {tokens.length === 0 && (
                <p className="mt-6 text-sm text-gray-500">Belum ada token API.</p>
            )}
        </section>
    );
}
