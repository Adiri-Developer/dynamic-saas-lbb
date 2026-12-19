import InputError from '@/Components/InputError';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

const TABS = [
    { key: 'attendance', label: 'Absensi Sesi' },
    { key: 'grades', label: 'Input Nilai' },
    { key: 'materials', label: 'Upload Materi' },
];

export default function TutorPortalDashboard({
    tutor,
    classrooms = [],
    sessions = [],
    grades = [],
    materials = [],
}) {
    const { flash, tenant } = usePage().props;
    const [activeTab, setActiveTab] = useState('attendance');
    const [selectedSessionId, setSelectedSessionId] = useState(sessions[0]?.id || null);
    const [attendanceDrafts, setAttendanceDrafts] = useState({});

    const sessionForm = useForm({
        classroom_id: classrooms[0]?.id || '',
        session_date: new Date().toISOString().slice(0, 10),
        start_time: '15:00',
        end_time: '16:30',
        topic: '',
        notes: '',
    });

    const gradeForm = useForm({
        classroom_id: classrooms[0]?.id || '',
        student_id: classrooms[0]?.students?.[0]?.id || '',
        subject: tutor?.subjects?.split(',')[0]?.trim() || '',
        assessment_title: '',
        assessment_type: 'quiz',
        score: '',
        max_score: 100,
        assessed_at: new Date().toISOString().slice(0, 10),
        notes: '',
    });

    const materialForm = useForm({
        classroom_id: classrooms[0]?.id || '',
        title: '',
        description: '',
        file: null,
        external_url: '',
    });

    const activeSession = sessions.find((s) => s.id === selectedSessionId) || sessions[0] || null;
    const selectedGradeClassroom = classrooms.find(
        (c) => String(c.id) === String(gradeForm.data.classroom_id),
    );

    const getDraftAttendances = (session) => {
        if (!session) return [];
        return attendanceDrafts[session.id] || session.attendances || [];
    };

    const updateAttendanceField = (session, studentId, field, value) => {
        const current = getDraftAttendances(session).map((row) =>
            row.student_id === studentId ? { ...row, [field]: value } : row,
        );
        setAttendanceDrafts((prev) => ({ ...prev, [session.id]: current }));
    };

    const submitSession = (e) => {
        e.preventDefault();
        sessionForm.post(route('portal.tutor.sessions.store'), {
            preserveScroll: true,
            onSuccess: () => sessionForm.reset('topic', 'notes'),
        });
    };

    const submitAttendance = (session) => {
        router.post(
            route('portal.tutor.sessions.attendance', session.id),
            {
                tutor_status: session.tutor_status || 'present',
                topic: session.topic || '',
                attendances: getDraftAttendances(session).map((row) => ({
                    student_id: row.student_id,
                    status: row.status,
                    notes: row.notes || '',
                })),
            },
            { preserveScroll: true },
        );
    };

    const submitGrade = (e) => {
        e.preventDefault();
        gradeForm.post(route('portal.tutor.grades.store'), {
            preserveScroll: true,
            onSuccess: () => gradeForm.reset('assessment_title', 'score', 'notes'),
        });
    };

    const submitMaterial = (e) => {
        e.preventDefault();
        materialForm.post(route('portal.tutor.materials.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => materialForm.reset('title', 'description', 'file', 'external_url'),
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 className="text-xl font-semibold leading-tight text-gray-800">
                            Portal Tutor
                        </h2>
                        {tutor && (
                            <p className="text-sm text-gray-500">
                                {tutor.name}
                                {tutor.subjects ? ` · ${tutor.subjects}` : ''}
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
            <Head title="Portal Tutor" />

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

                    {!tutor ? (
                        <div className="rounded-2xl border border-amber-200 bg-amber-50 p-8 text-center">
                            <h3 className="text-lg font-bold text-amber-900">
                                Akun belum tertaut ke data tutor
                            </h3>
                            <p className="mt-2 text-sm text-amber-700">
                                Hubungi admin lembaga untuk menautkan akun email Anda ke profil tutor agar dapat mengelola absensi, nilai, dan materi.
                            </p>
                        </div>
                    ) : (
                        <>
                            {/* Stats */}
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-medium text-gray-500">Kelas Diampu</p>
                                    <p className="mt-1 text-2xl font-bold text-gray-900">{classrooms.length}</p>
                                </div>
                                <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-medium text-gray-500">Total Sesi</p>
                                    <p className="mt-1 text-2xl font-bold text-indigo-600">{sessions.length}</p>
                                </div>
                                <div className="rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-medium text-gray-500">Materi Dibagikan</p>
                                    <p className="mt-1 text-2xl font-bold text-emerald-600">{materials.length}</p>
                                </div>
                            </div>

                            {/* Tabs */}
                            <div className="overflow-x-auto border-b border-gray-200">
                                <nav className="flex space-x-6">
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

                            {/* Attendance Tab */}
                            {activeTab === 'attendance' && (
                                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                                    <form onSubmit={submitSession} className="space-y-4 rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                                        <h3 className="text-base font-bold text-gray-900">Buat Sesi Baru</h3>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Kelas</label>
                                            <select
                                                value={sessionForm.data.classroom_id}
                                                onChange={(e) => sessionForm.setData('classroom_id', e.target.value)}
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                required
                                            >
                                                <option value="">Pilih Kelas</option>
                                                {classrooms.map((c) => (
                                                    <option key={c.id} value={c.id}>
                                                        {c.name}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Tanggal</label>
                                            <input
                                                type="date"
                                                value={sessionForm.data.session_date}
                                                onChange={(e) => sessionForm.setData('session_date', e.target.value)}
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                required
                                            />
                                        </div>
                                        <div className="grid grid-cols-2 gap-3">
                                            <div>
                                                <label className="block text-xs font-semibold text-gray-600">Mulai</label>
                                                <input
                                                    type="time"
                                                    value={sessionForm.data.start_time}
                                                    onChange={(e) => sessionForm.setData('start_time', e.target.value)}
                                                    className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                />
                                            </div>
                                            <div>
                                                <label className="block text-xs font-semibold text-gray-600">Selesai</label>
                                                <input
                                                    type="time"
                                                    value={sessionForm.data.end_time}
                                                    onChange={(e) => sessionForm.setData('end_time', e.target.value)}
                                                    className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                />
                                            </div>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Topik Materi</label>
                                            <input
                                                type="text"
                                                value={sessionForm.data.topic}
                                                onChange={(e) => sessionForm.setData('topic', e.target.value)}
                                                placeholder="Contoh: Turunan Fungsi"
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                            />
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={sessionForm.processing || classrooms.length === 0}
                                            className="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                        >
                                            {sessionForm.processing ? 'Menyimpan...' : 'Buat Sesi & Muat Siswa'}
                                        </button>
                                    </form>

                                    <div className="lg:col-span-2 rounded-xl border border-gray-100 bg-white p-6 shadow-sm space-y-4">
                                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                            <h3 className="text-base font-bold text-gray-900">Input Absensi Siswa</h3>
                                            {sessions.length > 0 && (
                                                <select
                                                    value={activeSession?.id || ''}
                                                    onChange={(e) => setSelectedSessionId(Number(e.target.value))}
                                                    className="rounded-lg border-gray-300 text-sm"
                                                >
                                                    {sessions.map((s) => (
                                                        <option key={s.id} value={s.id}>
                                                            {s.session_date} — {s.classroom_name} ({s.topic || 'Tanpa topik'})
                                                        </option>
                                                    ))}
                                                </select>
                                            )}
                                        </div>

                                        {!activeSession ? (
                                            <p className="text-sm text-gray-500">Belum ada sesi. Buat sesi baru di sebelah kiri.</p>
                                        ) : (
                                            <>
                                                <div className="overflow-x-auto">
                                                    <table className="min-w-full divide-y divide-gray-200 text-sm">
                                                        <thead className="bg-gray-50 text-xs uppercase text-gray-500">
                                                            <tr>
                                                                <th className="px-3 py-2 text-left">Siswa</th>
                                                                <th className="px-3 py-2 text-left">Status</th>
                                                                <th className="px-3 py-2 text-left">Catatan</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody className="divide-y divide-gray-100">
                                                            {getDraftAttendances(activeSession).map((row) => (
                                                                <tr key={row.student_id}>
                                                                    <td className="px-3 py-2 font-medium text-gray-900">
                                                                        {row.student_name}
                                                                    </td>
                                                                    <td className="px-3 py-2">
                                                                        <select
                                                                            value={row.status}
                                                                            onChange={(e) =>
                                                                                updateAttendanceField(
                                                                                    activeSession,
                                                                                    row.student_id,
                                                                                    'status',
                                                                                    e.target.value,
                                                                                )
                                                                            }
                                                                            className="rounded-md border-gray-300 text-xs"
                                                                        >
                                                                            <option value="present">Hadir</option>
                                                                            <option value="excused">Izin</option>
                                                                            <option value="sick">Sakit</option>
                                                                            <option value="absent">Alpa</option>
                                                                        </select>
                                                                    </td>
                                                                    <td className="px-3 py-2">
                                                                        <input
                                                                            type="text"
                                                                            value={row.notes || ''}
                                                                            onChange={(e) =>
                                                                                updateAttendanceField(
                                                                                    activeSession,
                                                                                    row.student_id,
                                                                                    'notes',
                                                                                    e.target.value,
                                                                                )
                                                                            }
                                                                            className="w-full rounded-md border-gray-300 text-xs"
                                                                            placeholder="Opsional"
                                                                        />
                                                                    </td>
                                                                </tr>
                                                            ))}
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <div className="flex justify-end">
                                                    <button
                                                        type="button"
                                                        onClick={() => submitAttendance(activeSession)}
                                                        className="rounded-lg bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                                                    >
                                                        Simpan Absensi
                                                    </button>
                                                </div>
                                            </>
                                        )}
                                    </div>
                                </div>
                            )}

                            {/* Grades Tab */}
                            {activeTab === 'grades' && (
                                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                                    <form onSubmit={submitGrade} className="space-y-4 rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                                        <h3 className="text-base font-bold text-gray-900">Input Nilai Siswa</h3>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Kelas</label>
                                            <select
                                                value={gradeForm.data.classroom_id}
                                                onChange={(e) => {
                                                    const cid = e.target.value;
                                                    const cls = classrooms.find((c) => String(c.id) === String(cid));
                                                    gradeForm.setData({
                                                        ...gradeForm.data,
                                                        classroom_id: cid,
                                                        student_id: cls?.students?.[0]?.id || '',
                                                    });
                                                }}
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                required
                                            >
                                                {classrooms.map((c) => (
                                                    <option key={c.id} value={c.id}>{c.name}</option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Siswa</label>
                                            <select
                                                value={gradeForm.data.student_id}
                                                onChange={(e) => gradeForm.setData('student_id', e.target.value)}
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                required
                                            >
                                                <option value="">Pilih Siswa</option>
                                                {(selectedGradeClassroom?.students || []).map((s) => (
                                                    <option key={s.id} value={s.id}>{s.name}</option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Mata Pelajaran</label>
                                            <input
                                                type="text"
                                                value={gradeForm.data.subject}
                                                onChange={(e) => gradeForm.setData('subject', e.target.value)}
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                required
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Judul Evaluasi</label>
                                            <input
                                                type="text"
                                                value={gradeForm.data.assessment_title}
                                                onChange={(e) => gradeForm.setData('assessment_title', e.target.value)}
                                                placeholder="Contoh: Kuis Bab 3"
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                required
                                            />
                                        </div>
                                        <div className="grid grid-cols-3 gap-2">
                                            <div>
                                                <label className="block text-xs font-semibold text-gray-600">Jenis</label>
                                                <select
                                                    value={gradeForm.data.assessment_type}
                                                    onChange={(e) => gradeForm.setData('assessment_type', e.target.value)}
                                                    className="mt-1 block w-full rounded-lg border-gray-300 text-xs"
                                                >
                                                    <option value="quiz">Kuis</option>
                                                    <option value="assignment">Tugas</option>
                                                    <option value="exam">Ujian</option>
                                                    <option value="tryout">Tryout</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label className="block text-xs font-semibold text-gray-600">Nilai</label>
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    value={gradeForm.data.score}
                                                    onChange={(e) => gradeForm.setData('score', e.target.value)}
                                                    className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                    required
                                                />
                                            </div>
                                            <div>
                                                <label className="block text-xs font-semibold text-gray-600">Maks.</label>
                                                <input
                                                    type="number"
                                                    step="0.01"
                                                    value={gradeForm.data.max_score}
                                                    onChange={(e) => gradeForm.setData('max_score', e.target.value)}
                                                    className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                    required
                                                />
                                            </div>
                                        </div>
                                        <InputError message={gradeForm.errors.score} />
                                        <button
                                            type="submit"
                                            disabled={gradeForm.processing}
                                            className="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                        >
                                            {gradeForm.processing ? 'Menyimpan...' : 'Simpan Nilai'}
                                        </button>
                                    </form>

                                    <div className="lg:col-span-2 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-sm">
                                        <div className="overflow-x-auto">
                                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                                <thead className="bg-gray-50 text-xs uppercase text-gray-500">
                                                    <tr>
                                                        <th className="px-4 py-3 text-left">Siswa</th>
                                                        <th className="px-4 py-3 text-left">Mapel / Evaluasi</th>
                                                        <th className="px-4 py-3 text-left">Nilai</th>
                                                        <th className="px-4 py-3 text-right">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody className="divide-y divide-gray-100">
                                                    {grades.length === 0 ? (
                                                        <tr>
                                                            <td colSpan={4} className="px-4 py-6 text-center text-gray-400">
                                                                Belum ada nilai yang diinput.
                                                            </td>
                                                        </tr>
                                                    ) : (
                                                        grades.map((g) => (
                                                            <tr key={g.id}>
                                                                <td className="px-4 py-3 font-medium text-gray-900">
                                                                    {g.student_name}
                                                                    <div className="text-xs text-gray-400">{g.classroom_name}</div>
                                                                </td>
                                                                <td className="px-4 py-3">
                                                                    <div className="font-medium text-gray-800">{g.subject}</div>
                                                                    <div className="text-xs text-gray-500">{g.assessment_title} · {g.assessment_type_label}</div>
                                                                </td>
                                                                <td className="px-4 py-3 font-bold text-gray-900">
                                                                    {g.score} / {g.max_score}
                                                                </td>
                                                                <td className="px-4 py-3 text-right">
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => router.delete(route('portal.tutor.grades.destroy', g.id), { preserveScroll: true })}
                                                                        className="text-xs font-semibold text-rose-600 hover:underline"
                                                                    >
                                                                        Hapus
                                                                    </button>
                                                                </td>
                                                            </tr>
                                                        ))
                                                    )}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {/* Materials Tab */}
                            {activeTab === 'materials' && (
                                <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                                    <form onSubmit={submitMaterial} className="space-y-4 rounded-xl border border-gray-100 bg-white p-6 shadow-sm">
                                        <h3 className="text-base font-bold text-gray-900">Upload Materi Belajar</h3>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Kelas</label>
                                            <select
                                                value={materialForm.data.classroom_id}
                                                onChange={(e) => materialForm.setData('classroom_id', e.target.value)}
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                required
                                            >
                                                {classrooms.map((c) => (
                                                    <option key={c.id} value={c.id}>{c.name}</option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Judul Materi</label>
                                            <input
                                                type="text"
                                                value={materialForm.data.title}
                                                onChange={(e) => materialForm.setData('title', e.target.value)}
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                                required
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Deskripsi</label>
                                            <textarea
                                                rows={2}
                                                value={materialForm.data.description}
                                                onChange={(e) => materialForm.setData('description', e.target.value)}
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">File Materi (PDF/DOC/PPT/Gambar)</label>
                                            <input
                                                type="file"
                                                onChange={(e) => materialForm.setData('file', e.target.files?.[0] || null)}
                                                className="mt-1 block w-full text-xs text-gray-600"
                                            />
                                            <InputError message={materialForm.errors.file} />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-semibold text-gray-600">Atau Tautan Eksternal</label>
                                            <input
                                                type="url"
                                                value={materialForm.data.external_url}
                                                onChange={(e) => materialForm.setData('external_url', e.target.value)}
                                                placeholder="https://..."
                                                className="mt-1 block w-full rounded-lg border-gray-300 text-sm"
                                            />
                                            <InputError message={materialForm.errors.external_url} />
                                        </div>
                                        <button
                                            type="submit"
                                            disabled={materialForm.processing}
                                            className="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                                        >
                                            {materialForm.processing ? 'Mengunggah...' : 'Bagikan Materi'}
                                        </button>
                                    </form>

                                    <div className="lg:col-span-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        {materials.length === 0 ? (
                                            <div className="col-span-full rounded-xl bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
                                                Belum ada materi yang diunggah.
                                            </div>
                                        ) : (
                                            materials.map((m) => (
                                                <div key={m.id} className="flex flex-col justify-between rounded-xl border border-gray-100 bg-white p-5 shadow-sm">
                                                    <div>
                                                        <span className="text-xs font-semibold text-indigo-600">{m.classroom_name}</span>
                                                        <h4 className="mt-1 text-base font-bold text-gray-900">{m.title}</h4>
                                                        {m.description && <p className="mt-1 text-sm text-gray-600">{m.description}</p>}
                                                        <p className="mt-2 text-xs text-gray-400">{m.created_at}</p>
                                                    </div>
                                                    <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
                                                        <div className="flex gap-2">
                                                            {m.download_url && (
                                                                <a href={m.download_url} className="text-xs font-semibold text-indigo-600 hover:underline">
                                                                    Unduh
                                                                </a>
                                                            )}
                                                            {m.external_url && (
                                                                <a href={m.external_url} target="_blank" rel="noopener noreferrer" className="text-xs font-semibold text-gray-600 hover:underline">
                                                                    Tautan
                                                                </a>
                                                            )}
                                                        </div>
                                                        <button
                                                            type="button"
                                                            onClick={() => router.delete(route('portal.tutor.materials.destroy', m.id), { preserveScroll: true })}
                                                            className="text-xs font-semibold text-rose-600 hover:underline"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </div>
                                            ))
                                        )}
                                    </div>
                                </div>
                            )}
                        </>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
