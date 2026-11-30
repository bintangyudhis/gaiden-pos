import { Link } from '@inertiajs/react';

export default function Pagination({ links, from, to, total }) {
    if (!links || links.length <= 3) {
        return null;
    }

    return (
        <div className="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            {from !== null && from !== undefined && (
                <p className="text-sm text-slate-600">
                    Menampilkan {from} sampai {to} dari {total} data
                </p>
            )}

            <nav className="flex flex-wrap items-center gap-1">
                {links.map((link, index) => {
                    if (!link.url) {
                        return (
                            <span
                                key={index}
                                className="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-slate-400"
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        );
                    }

                    return (
                        <Link
                            key={index}
                            href={link.url}
                            preserveScroll
                            className={
                                'inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-md border px-3 py-2 text-sm font-medium ' +
                                (link.active
                                    ? 'border-[#DC2626] bg-[#DC2626] text-white'
                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-400')
                            }
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    );
                })}
            </nav>
        </div>
    );
}
