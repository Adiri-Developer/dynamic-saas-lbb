import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

export default function MockCheckout({ payment }) {
    const [submitting, setSubmitting] = useState(false);

    const formatRupiah = (val) =>
        new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(val || 0);

    const handleAction = (action) => {
        setSubmitting(true);
        router.post(
            route('payments.mock.complete', payment.order_id),
            { action },
            {
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const isPending = payment.status === 'pending';

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Simulasi Pembayaran Online
                </h2>
            }
        >
            <Head title={`Checkout ${payment.order_id}`} />

            <div className="py-12">
                <div className="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
                    <div className="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                        <div className="border-b border-amber-200 bg-amber-50 px-6 py-3 text-xs font-medium text-amber-800">
                            Mode Simulasi (Mock Gateway) — Gunakan untuk pengujian alur pembayaran tanpa biaya nyata.
                        </div>

                        <div className="p-6 sm:p-8 space-y-6">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    Nomor Order
                                </p>
                                <p className="mt-1 font-mono text-sm font-bold text-gray-900">
                                    {payment.order_id}
                                </p>
                            </div>

                            <div className="rounded-xl bg-gray-50 p-4 border border-gray-100">
                                <p className="text-sm text-gray-600">{payment.label}</p>
                                <p className="mt-2 text-3xl font-extrabold text-gray-900">
                                    {formatRupiah(payment.amount)}
                                </p>
                                <p className="mt-2 text-xs text-gray-500">
                                    Status:{' '}
                                    <span
                                        className={`inline-flex rounded-full px-2 py-0.5 font-semibold ${
                                            payment.status === 'paid'
                                                ? 'bg-emerald-100 text-emerald-700'
                                                : payment.status === 'pending'
                                                  ? 'bg-amber-100 text-amber-700'
                                                  : 'bg-rose-100 text-rose-700'
                                        }`}
                                    >
                                        {payment.status_label}
                                    </span>
                                </p>
                            </div>

                            {isPending ? (
                                <div className="space-y-3">
                                    <button
                                        type="button"
                                        disabled={submitting}
                                        onClick={() => handleAction('pay')}
                                        className="w-full rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-50"
                                    >
                                        {submitting ? 'Memproses...' : 'Simulasikan Pembayaran Berhasil'}
                                    </button>
                                    <div className="grid grid-cols-2 gap-3">
                                        <button
                                            type="button"
                                            disabled={submitting}
                                            onClick={() => handleAction('expire')}
                                            className="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                                        >
                                            Kedaluwarsa
                                        </button>
                                        <button
                                            type="button"
                                            disabled={submitting}
                                            onClick={() => handleAction('fail')}
                                            className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-100 disabled:opacity-50"
                                        >
                                            Gagal
                                        </button>
                                    </div>
                                </div>
                            ) : (
                                <div className="rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
                                    Transaksi ini sudah diproses dengan status <strong>{payment.status_label}</strong>.
                                </div>
                            )}

                            <div className="pt-2 text-center">
                                <a
                                    href={payment.return_url}
                                    className="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                                >
                                    Kembali ke halaman sebelumnya
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
