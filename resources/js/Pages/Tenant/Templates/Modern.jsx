import { Head, Link } from '@inertiajs/react';

export default function ModernTemplate({
    tenant,
    programs = [],
    tutors = [],
    classrooms = [],
    flash = {},
    primaryColor,
    data,
    setData,
    submit,
    processing,
    errors,
    recentlySuccessful,
    selectedProgramName,
    handleSelectProgram,
    waUrl,
    formatRupiah,
}) {
    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 font-sans antialiased">
            <Head title={`${tenant?.name || 'Bimbingan Belajar'} - Modern Landing`} />

            <header className="sticky top-0 z-40 border-b border-white/10 bg-slate-950/90 backdrop-blur">
                <div className="mx-auto flex h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center space-x-3">
                        {tenant?.logo_url ? (
                            <img src={tenant.logo_url} alt={tenant.name} className="h-10 w-auto rounded-lg bg-white p-1 object-contain" />
                        ) : (
                            <div
                                className="flex h-10 w-10 items-center justify-center rounded-xl text-lg font-bold text-white"
                                style={{ backgroundColor: primaryColor }}
                            >
                                {tenant?.name?.charAt(0) || 'L'}
                            </div>
                        )}
                        <span className="text-lg font-bold tracking-tight text-white">{tenant?.name}</span>
                    </div>

                    <div className="flex items-center gap-3">
                        <a href="#program" className="hidden text-sm text-slate-300 hover:text-white md:inline">Program</a>
                        <a href="#tutor" className="hidden text-sm text-slate-300 hover:text-white md:inline">Tutor</a>
                        <Link href="/portal/siswa" className="hidden rounded-lg bg-white/10 px-3.5 py-2 text-xs font-semibold text-white hover:bg-white/20 sm:inline-flex">
                            Portal Siswa
                        </Link>
                        <a
                            href="#daftar"
                            className="rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-lg transition hover:opacity-90"
                            style={{ backgroundColor: primaryColor }}
                        >
                            Daftar
                        </a>
                    </div>
                </div>
            </header>

            {/* Split Hero */}
            <section className="relative overflow-hidden py-20">
                <div
                    className="pointer-events-none absolute -top-24 right-0 h-96 w-96 rounded-full opacity-20 blur-3xl"
                    style={{ backgroundColor: primaryColor }}
                />
                <div className="mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                    <div>
                        <span
                            className="inline-flex rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wider text-white"
                            style={{ backgroundColor: `${primaryColor}55` }}
                        >
                            Modern Learning Experience
                        </span>
                        <h1 className="mt-5 text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl">
                            Akselerasi Prestasi Bersama {tenant?.name}
                        </h1>
                        <p className="mt-5 text-lg leading-relaxed text-slate-300">
                            {tenant?.description || 'Pendampingan belajar intensif dengan kurikulum terukur, tutor berpengalaman, dan laporan perkembangan rutin untuk orang tua.'}
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <a
                                href="#daftar"
                                className="rounded-xl px-6 py-3 text-sm font-semibold text-white shadow-lg transition hover:opacity-90"
                                style={{ backgroundColor: primaryColor }}
                            >
                                Mulai Pendaftaran Online
                            </a>
                            {waUrl && (
                                <a
                                    href={waUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="rounded-xl border border-white/20 bg-white/5 px-6 py-3 text-sm font-semibold text-white hover:bg-white/10"
                                >
                                    Konsultasi WhatsApp
                                </a>
                            )}
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-4">
                        <div className="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur">
                            <p className="text-3xl font-extrabold text-white">{programs.length}+</p>
                            <p className="mt-1 text-sm text-slate-400">Program Pilihan</p>
                        </div>
                        <div className="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur">
                            <p className="text-3xl font-extrabold text-white">{tutors.length}+</p>
                            <p className="mt-1 text-sm text-slate-400">Tutor Berpengalaman</p>
                        </div>
                        <div className="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur">
                            <p className="text-3xl font-extrabold text-white">{classrooms.length}+</p>
                            <p className="mt-1 text-sm text-slate-400">Kelas Aktif</p>
                        </div>
                        <div className="rounded-2xl border border-white/10 p-6" style={{ backgroundColor: `${primaryColor}33` }}>
                            <p className="text-3xl font-extrabold text-white">24/7</p>
                            <p className="mt-1 text-sm text-slate-200">Akses Portal Siswa</p>
                        </div>
                    </div>
                </div>
            </section>

            {/* Programs */}
            <section id="program" className="bg-slate-900 py-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <h2 className="text-3xl font-bold text-white">Program Unggulan</h2>
                    <div className="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                        {programs.map((program) => (
                            <div key={program.id} className="flex flex-col justify-between rounded-2xl border border-white/10 bg-slate-950 p-6">
                                <div>
                                    {program.level && (
                                        <span className="text-xs font-semibold uppercase tracking-wider" style={{ color: primaryColor }}>
                                            {program.level}
                                        </span>
                                    )}
                                    <h3 className="mt-2 text-xl font-bold text-white">{program.name}</h3>
                                    <p className="mt-2 text-sm text-slate-400">{program.description}</p>
                                </div>
                                <div className="mt-6 flex items-center justify-between border-t border-white/10 pt-4">
                                    <span className="text-lg font-extrabold text-white">{formatRupiah(program.price)}</span>
                                    <button
                                        type="button"
                                        onClick={() => handleSelectProgram(program)}
                                        className="rounded-lg px-3.5 py-2 text-xs font-semibold text-white"
                                        style={{ backgroundColor: primaryColor }}
                                    >
                                        Pilih
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </section>

            {/* Tutors */}
            {tutors.length > 0 && (
                <section id="tutor" className="py-16">
                    <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                        <h2 className="text-3xl font-bold text-white">Tim Pengajar</h2>
                        <div className="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                            {tutors.map((tutor) => (
                                <div key={tutor.id} className="rounded-2xl border border-white/10 bg-white/5 p-5">
                                    <div
                                        className="flex h-12 w-12 items-center justify-center rounded-xl text-lg font-bold text-white"
                                        style={{ backgroundColor: primaryColor }}
                                    >
                                        {tutor.name?.charAt(0)}
                                    </div>
                                    <h3 className="mt-4 font-bold text-white">{tutor.name}</h3>
                                    <p className="text-xs text-slate-400">{tutor.subjects || 'Tutor Profesional'}</p>
                                    {tutor.bio && <p className="mt-2 text-xs text-slate-300">{tutor.bio}</p>}
                                </div>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {/* Registration Form */}
            <section id="daftar" className="bg-slate-900 py-16">
                <div className="mx-auto max-w-2xl px-4 sm:px-6 lg:px-8">
                    <div className="rounded-3xl border border-white/10 bg-slate-950 p-8 shadow-2xl">
                        <h2 className="text-2xl font-bold text-white">Formulir Pendaftaran Siswa</h2>
                        {selectedProgramName && (
                            <p className="mt-1 text-sm text-emerald-400">Program dipilih: {selectedProgramName}</p>
                        )}
                        {(flash?.success || recentlySuccessful) && (
                            <div className="mt-4 rounded-xl bg-emerald-500/20 p-4 text-sm text-emerald-200">
                                {flash?.success || 'Pendaftaran berhasil dikirim!'}
                            </div>
                        )}
                        <form onSubmit={submit} className="mt-6 space-y-4">
                            <input
                                type="text"
                                placeholder="Nama Lengkap Siswa *"
                                value={data.student_name}
                                onChange={(e) => setData('student_name', e.target.value)}
                                className="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 text-sm text-white placeholder-slate-400"
                                required
                            />
                            {errors.student_name && <p className="text-xs text-rose-400">{errors.student_name}</p>}
                            <input
                                type="tel"
                                placeholder="Nomor WhatsApp *"
                                value={data.phone}
                                onChange={(e) => setData('phone', e.target.value)}
                                className="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 text-sm text-white placeholder-slate-400"
                                required
                            />
                            <select
                                value={data.program_id}
                                onChange={(e) => setData('program_id', e.target.value)}
                                className="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 text-sm text-white"
                            >
                                <option value="">Pilih Program (Opsional)</option>
                                {programs.map((p) => (
                                    <option key={p.id} value={p.id}>{p.name}</option>
                                ))}
                            </select>
                            <textarea
                                rows={3}
                                placeholder="Catatan tambahan"
                                value={data.notes}
                                onChange={(e) => setData('notes', e.target.value)}
                                className="w-full rounded-xl border border-white/10 bg-slate-900 px-4 py-3 text-sm text-white placeholder-slate-400"
                            />
                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full rounded-xl px-6 py-3.5 text-sm font-bold text-white shadow-lg transition hover:opacity-90 disabled:opacity-50"
                                style={{ backgroundColor: primaryColor }}
                            >
                                {processing ? 'Mengirim...' : 'Kirim Pendaftaran'}
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            <footer className="border-t border-white/10 py-8 text-center text-xs text-slate-500">
                © {new Date().getFullYear()} {tenant?.name}. {tenant?.address ? `· ${tenant.address}` : ''}
            </footer>
        </div>
    );
}
