import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

const TABS = [
    { key: 'schedule', label: 'Jadwal Kelas' },
    { key: 'attendance', label: 'Absensi' },
    { key: 'invoices', label: 'Tagihan / SPP' },
    { key: 'grades', label: 'Rapor & Nilai' },
    { key: 'materials', label: 'Materi' },
];

const formatRupiah = (val) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val || 0);

const invoiceBadge = (status) => {
    switch (status) {
        case 'paid':
            return 'bg-emerald-100 text-emerald-700';
        case 'pending_verification':
            return 'bg-blue-100 text-blue-700';
        case 'overdue':
        case 'cancelled':
            return 'bg-rose-100 text-rose-700';
        default:
            return 'bg-amber-100 text-amber-700';
    }
};

const attendanceBadge = (status) => {
    switch (status) {
        case 'present':
            return 'bg-emerald-100 text-emerald-700';
        case 'excused':
            return 'bg-blue-100 text-blue-700';
        case 'sick':
            return 'bg-amber-100 text-amber-700';
        default:
            return 'bg-rose-100 text-rose-700';
    }
};

const DAY_LABELS = {
    monday: 'Senin',
    tuesday: 'Selasa',
    wednesday: 'Rabu',
    thursday: 'Kamis',
    friday: 'Jumat',
    saturday: 'Sabtu',
    sunday: 'Minggu',
    1: 'Senin',
    2: 'Selasa',
    3: 'Rabu',
    4: 'Kamis',
    5: 'Jumat',
    6: 'Sabtu',
    7: 'Minggu',
};

export default function StudentPortalDashboard({
    student,
    classrooms = [],
    attendanceSummary = {},
    attendances = [],
    invoices = [],
    grades = [],
    averageScore = 0,
    materials = [],
    hasOnlinePayment = false,
}) {
    const { flash, tenant } = usePage().props;
    const [activeTab, setActiveTab] = useState('schedule');
    const [uploadingId, setUploadingId] = useState(null);
    const [payingId, setPayingId] = useState(null);

    const unpaidCount = invoices.filter((inv) =>
        ['unpaid', 'overdue'].includes(inv.status),
    ).length;

    const handleUploadProof = (invoiceId, file) => {
        if (!file) return;
        setUploadingId(invoiceId);
        router.post(
            route('portal.student.invoices.proof', invoiceId),
            { proof: file, payment_method: 'transfer' },
            {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => setUploadingId(null),
            },
        );
    };

    const handlePayOnline = (invoiceId) => {
        setPayingId(invoiceId);
        router.post(
            route('portal.student.invoices.pay', invoiceId),
            {},
            {
                onFinish: () => setPayingId(null),
            },
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Portal Siswa & Orang Tua
                        </h2>
                        {student && (
                            <p className="text-sm text-gray-500">
                                {student.name}
                                {student.nis ? ` · NIS ${student.nis}` : ''}
                                {student.grade ? ` · ${student.grade}` : ''}
                            </p>
                        )}
                    </div>
                    {tenant && (
                        <span className="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                            {tenant.name}
                        </span>
                    )}
                </div>
            }
        >
            <Head title="Portal Siswa & Orang Tua" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    {(flash?.status || flash?.success) && (
                        <div className="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800">
                            {flash.status || flash.success}
                        </div>
                    )}
                    {flash?.error && (
                        <div className="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm font-medium text-rose-800">
                            {flash.error}
                        </div>
                    )}

                    {!student ? (
                        <div className="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center">
                            <h3 className="text-lg font-bold text-amber-900">
                                Akun belum tertaut ke data siswa
                            </h3>
                            <p className="mt-2 text-sm text-amber-700">
                                Hubungi admin lembaga untuk menautkan akun email Anda ke profil siswa agar jadwal, absensi, tagihan, dan rapor dapat tampil.
                            </p>
                        </div>
                    ) : (
                        <>
                            {/* Summary Cards */}
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-medium text-gray-500">Kelas Aktif</p>
                                    <p className="mt-1 text-2xl font-bold text-gray-900">{classrooms.length}</p>
                                </div>
                                <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-medium text-gray-500">Persentase Kehadiran</p>
                                    <p className="mt-1 text-2xl font-bold text-emerald-600">
                                        {attendanceSummary.rate}%
                                    </p>
                                    <p className="text-xs text-gray-400">
                                        {attendanceSummary.present} hadir dari {attendanceSummary.total} sesi
                                    </p>
                                </div>
                                <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-medium text-gray-500">Tagihan Belum Lunas</p>
                                    <p className="mt-1 text-2xl font-bold text-amber-600">{unpaidCount}</p>
                                </div>
                                <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-medium text-gray-500">Rata-rata Nilai</p>
                                    <p className="mt-1 text-2xl font-bold text-indigo-600">{averageScore}</p>
                                    <p className="text-xs text-gray-400">{grades.length} penilaian</p>
                                </div>
                            </div>

                            {/* Tab Navigation */}
                            <div className="overflow-x-auto border-b border-gray-200">
                                <nav className="flex space-x-6" aria-label="Tabs">
                                    {TABS.map((tab) => (
                                        <button
                                            key={tab.key}
                                            type="button"
                                            onClick={() => setActiveTab(tab.key)}
                                            className={`whitespace-nowrap border-b-2 pb-3 text-sm font-semibold transition ${
                                                activeTab === tab.key
                                                    ? 'border-indigo-600 text-indigo-600'
                                                    : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700'
                                            }`}
                                        >
                                            {tab.label}
                                        </button>
                                    ))}
                                </nav>
                            </div>

                            {/* Schedule Tab */}
                            {activeTab === 'schedule' && (
                                <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
                                    {classrooms.length === 0 ? (
                                        <div className="col-span-full rounded-xl bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
                                            Belum ada kelas aktif yang diikuti.
                                        </div>
                                    ) : (
                                        classrooms.map((classroom) => (
                                            <div key={classroom.id} className="rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                                                <h3 className="text-lg font-bold text-gray-900">{classroom.name}</h3>
                                                <p className="mt-0.5 text-sm text-gray-500">
                                                    {classroom.program_name || 'Program'} · Tutor: {classroom.tutor_name || '-'}
                                                </p>
                                                <div className="mt-4 space-y-2">
                                                    {classroom.schedules.length === 0 ? (
                                                        <p className="text-xs text-gray-400">Belum ada jadwal rutin.</p>
                                                    ) : (
                                                        classroom.schedules.map((schedule) => (
                                                            <div
                                                                key={schedule.id}
                                                                className="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2 text-sm"
                                                            >
                                                                <span className="font-medium text-gray-800">
                                                                    {DAY_LABELS[schedule.day_of_week] || schedule.day_of_week}
                                                                </span>
                                                                <span className="text-gray-600">
                                                                    {String(schedule.start_time || '').slice(0, 5)} - {String(schedule.end_time || '').slice(0, 5)}
                                                                    {schedule.room ? ` · ${schedule.room}` : ''}
                                                                </span>
                                                            </div>
                                                        ))
                                                    )}
                                                </div>
                                            </div>
                                        ))
                                    )}
                                </div>
                            )}

                            {/* Attendance Tab */}
                            {activeTab === 'attendance' && (
                                <div className="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                                    <div className="overflow-x-auto">
                                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                                            <thead className="bg-gray-50 text-xs uppercase text-gray-500">
                                                <tr>
                                                    <th className="px-4 py-3 text-left">Tanggal</th>
                                                    <th className="px-4 py-3 text-left">Kelas</th>
                                                    <th className="px-4 py-3 text-left">Topik</th>
                                                    <th className="px-4 py-3 text-left">Status</th>
                                                    <th className="px-4 py-3 text-left">Catatan</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-gray-100">
                                                {attendances.length === 0 ? (
                                                    <tr>
                                                        <td colSpan={5} className="px-4 py-6 text-center text-gray-400">
                                                            Belum ada riwayat absensi.
                                                        </td>
                                                    </tr>
                                                ) : (
                                                    attendances.map((item) => (
                                                        <tr key={item.id}>
                                                            <td className="px-4 py-3">{item.session_date || '-'}</td>
                                                            <td className="px-4 py-3 font-medium text-gray-900">{item.classroom_name || '-'}</td>
                                                            <td className="px-4 py-3 text-gray-600">{item.topic || '-'}</td>
                                                            <td className="px-4 py-3">
                                                                <span className={`inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ${attendanceBadge(item.status)}`}>
                                                                    {item.status_label}
                                                                </span>
                                                            </td>
                                                            <td className="px-4 py-3 text-gray-500">{item.notes || '-'}</td>
                                                        </tr>
                                                    ))
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            )}

                            {/* Invoices Tab */}
                            {activeTab === 'invoices' && (
                                <div className="space-y-4">
                                    {invoices.length === 0 ? (
                                        <div className="rounded-xl bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
                                            Belum ada tagihan SPP.
                                        </div>
                                    ) : (
                                        invoices.map((invoice) => {
                                            const canPay = !['paid', 'cancelled'].includes(invoice.status);
                                            return (
                                                <div
                                                    key={invoice.id}
                                                    className="flex flex-col gap-4 rounded-xl border border-gray-100 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between"
                                                >
                                                    <div>
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <span className="font-mono text-sm font-bold text-gray-900">
                                                                {invoice.invoice_number}
                                                            </span>
                                                            <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${invoiceBadge(invoice.status)}`}>
                                                                {invoice.status_label}
                                                            </span>
                                                        </div>
                                                        <p className="mt-1 text-sm text-gray-600">
                                                            {invoice.period_label}
                                                            {invoice.program_name ? ` · ${invoice.program_name}` : ''}
                                                            {invoice.due_date ? ` · Jatuh tempo ${invoice.due_date}` : ''}
                                                        </p>
                                                        <p className="mt-1 text-lg font-extrabold text-gray-900">
                                                            {formatRupiah(invoice.amount)}
                                                        </p>
                                                    </div>

                                                    {canPay && (
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            {hasOnlinePayment && (
                                                                invoice.pending_payment_url ? (
                                                                    <a
                                                                        href={invoice.pending_payment_url}
                                                                        className="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                                                                    >
                                                                        Lanjutkan Bayar Online
                                                                    </a>
                                                                ) : (
                                                                    <button
                                                                        type="button"
                                                                        disabled={payingId === invoice.id}
                                                                        onClick={() => handlePayOnline(invoice.id)}
                                                                        className="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                                                    >
                                                                        {payingId === invoice.id ? 'Memproses...' : 'Bayar Online'}
                                                                    </button>
                                                                )
                                                            )}

                                                            <label className="inline-flex cursor-pointer items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                                                {uploadingId === invoice.id
                                                                    ? 'Mengunggah...'
                                                                    : invoice.has_proof
                                                                      ? 'Ganti Bukti Transfer'
                                                                      : 'Upload Bukti Transfer'}
                                                                <input
                                                                    type="file"
                                                                    className="hidden"
                                                                    accept="image/jpeg,image/png,image/webp,application/pdf"
                                                                    onChange={(e) => handleUploadProof(invoice.id, e.target.files?.[0])}
                                                                />
                                                            </label>
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            )}

                            {/* Grades Tab */}
                            {activeTab === 'grades' && (
                                <div className="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                                    <div className="overflow-x-auto">
                                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                                            <thead className="bg-gray-50 text-xs uppercase text-gray-500">
                                                <tr>
                                                    <th className="px-4 py-3 text-left">Tanggal</th>
                                                    <th className="px-4 py-3 text-left">Mata Pelajaran</th>
                                                    <th className="px-4 py-3 text-left">Evaluasi</th>
                                                    <th className="px-4 py-3 text-left">Jenis</th>
                                                    <th className="px-4 py-3 text-left">Nilai</th>
                                                    <th className="px-4 py-3 text-left">Catatan</th>
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-gray-100">
                                                {grades.length === 0 ? (
                                                    <tr>
                                                        <td colSpan={6} className="px-4 py-6 text-center text-gray-400">
                                                            Belum ada nilai rapor yang diinput.
                                                        </td>
                                                    </tr>
                                                ) : (
                                                    grades.map((grade) => (
                                                        <tr key={grade.id}>
                                                            <td className="px-4 py-3">{grade.assessed_at || '-'}</td>
                                                            <td className="px-4 py-3 font-medium text-gray-900">{grade.subject}</td>
                                                            <td className="px-4 py-3">{grade.assessment_title}</td>
                                                            <td className="px-4 py-3">
                                                                <span className="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700">
                                                                    {grade.assessment_type_label}
                                                                </span>
                                                            </td>
                                                            <td className="px-4 py-3 font-bold text-gray-900">
                                                                {grade.score} / {grade.max_score}
                                                            </td>
                                                            <td className="px-4 py-3 text-gray-500">{grade.notes || '-'}</td>
                                                        </tr>
                                                    ))
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            )}

                            {/* Materials Tab */}
                            {activeTab === 'materials' && (
                                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                    {materials.length === 0 ? (
                                        <div className="col-span-full rounded-xl bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
                                            Belum ada materi belajar yang dibagikan.
                                        </div>
                                    ) : (
                                        materials.map((material) => (
                                            <div key={material.id} className="flex flex-col justify-between rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                                <div>
                                                    <span className="text-xs font-semibold text-indigo-600">
                                                        {material.classroom_name}
                                                    </span>
                                                    <h3 className="mt-1 text-base font-bold text-gray-900">{material.title}</h3>
                                                    {material.description && (
                                                        <p className="mt-1 text-sm text-gray-600">{material.description}</p>
                                                    )}
                                                    <p className="mt-2 text-xs text-gray-400">
                                                        Diunggah oleh {material.tutor_name || 'Tutor'} · {material.created_at}
                                                    </p>
                                                </div>
                                                <div className="mt-4 flex flex-wrap gap-2">
                                                    {material.download_url && (
                                                        <a
                                                            href={material.download_url}
                                                            className="inline-flex items-center rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                                                        >
                                                            Unduh File
                                                        </a>
                                                    )}
                                                    {material.external_url && (
                                                        <a
                                                            href={material.external_url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            className="inline-flex items-center rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                                        >
                                                            Buka Tautan
                                                        </a>
                                                    )}
                                                </div>
                                            </div>
                                        ))
                                    )}
                                </div>
                            )}
                        </>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
