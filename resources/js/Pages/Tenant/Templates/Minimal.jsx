import { Head, Link } from '@inertiajs/react';

export default function MinimalTemplate({
    tenant,
    programs = [],
    tutors = [],
    flash = {},
    primaryColor,
    data,
    setData,
    submit,
    processing,
    errors,
    recentlySuccessful,
    handleSelectProgram,
    waUrl,
    formatRupiah,
}) {
    return (
        <div className="min-h-screen bg-[#faf9f6] text-stone-900 font-serif antialiased">
            <Head title={`${tenant?.name || 'Bimbingan Belajar'} - Minimal Landing`} />

            <header className="border-b border-stone-200">
                <div className="mx-auto flex h-20 max-w-5xl items-center justify-between px-6">
                    <div className="flex items-center gap-3">
                        {tenant?.logo_url && (
                            <img src={tenant.logo_url} alt={tenant.name} className="h-9 w-auto object-contain" />
                        )}
                        <span className="text-xl font-semibold tracking-tight">{tenant?.name}</span>
                    </div>
                    <div className="flex items-center gap-5 font-sans text-sm">
                        <a href="#program" className="text-stone-600 hover:text-stone-900">Program</a>
                        <a href="#tutor" className="text-stone-600 hover:text-stone-900">Tutor</a>
                        <Link href="/portal/siswa" className="text-stone-600 hover:text-stone-900">Portal</Link>
                        <a
                            href="#daftar"
                            className="rounded-full px-5 py-2 font-semibold text-white"
                            style={{ backgroundColor: primaryColor }}
                        >
                            Daftar
                        </a>
                    </div>
                </div>
            </header>

            <section className="mx-auto max-w-4xl px-6 py-24 text-center">
                <p className="font-sans text-xs font-semibold uppercase tracking-[0.2em]" style={{ color: primaryColor }}>
                    Bimbingan Belajar Pilihan
                </p>
                <h1 className="mt-6 text-5xl font-medium leading-tight tracking-tight sm:text-6xl">
                    Belajar terarah bersama {tenant?.name}
                </h1>
                <p className="mx-auto mt-6 max-w-2xl font-sans text-lg leading-relaxed text-stone-600">
                    {tenant?.description || 'Pendekatan personal untuk membantu setiap siswa memahami konsep secara mendalam dan meraih hasil terbaik.'}
                </p>
                <div className="mt-10 flex justify-center gap-4 font-sans text-sm">
                    <a
                        href="#daftar"
                        className="rounded-full px-8 py-3.5 font-semibold text-white"
                        style={{ backgroundColor: primaryColor }}
                    >
                        Daftar Sekarang
                    </a>
                    {waUrl && (
                        <a
                            href={waUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="rounded-full border border-stone-300 px-8 py-3.5 font-semibold text-stone-800 hover:bg-stone-100"
                        >
                            Hubungi Kami
                        </a>
                    )}
                </div>
            </section>

            <section id="program" className="mx-auto max-w-5xl border-t border-stone-200 px-6 py-16">
                <h2 className="text-3xl font-medium">Program</h2>
                <div className="mt-8 divide-y divide-stone-200 font-sans">
                    {programs.map((program) => (
                        <div key={program.id} className="flex flex-col justify-between gap-4 py-6 sm:flex-row sm:items-center">
                            <div>
                                <h3 className="text-lg font-semibold text-stone-900">{program.name}</h3>
                                <p className="mt-1 text-sm text-stone-600">{program.description}</p>
                            </div>
                            <div className="flex items-center gap-4">
                                <span className="font-semibold text-stone-900">{formatRupiah(program.price)}</span>
                                <button
                                    type="button"
                                    onClick={() => handleSelectProgram(program)}
                                    className="rounded-full border px-4 py-1.5 text-xs font-semibold transition hover:text-white"
                                    style={{ borderColor: primaryColor, color: primaryColor }}
                                >
                                    Pilih
                                </button>
                            </div>
                        </div>
                    ))}
                </div>
            </section>

            {tutors.length > 0 && (
                <section id="tutor" className="mx-auto max-w-5xl border-t border-stone-200 px-6 py-16">
                    <h2 className="text-3xl font-medium">Pengajar</h2>
                    <div className="mt-8 grid grid-cols-1 gap-8 font-sans sm:grid-cols-3">
                        {tutors.map((tutor) => (
                            <div key={tutor.id}>
                                <h3 className="font-semibold text-stone-900">{tutor.name}</h3>
                                <p className="mt-0.5 text-xs uppercase tracking-wider" style={{ color: primaryColor }}>
                                    {tutor.subjects}
                                </p>
                                {tutor.bio && <p className="mt-2 text-sm text-stone-600">{tutor.bio}</p>}
                            </div>
                        ))}
                    </div>
                </section>
            )}

            <section id="daftar" className="mx-auto max-w-2xl border-t border-stone-200 px-6 py-16 font-sans">
                <h2 className="font-serif text-3xl font-medium text-center">Pendaftaran</h2>
                {(flash?.success || recentlySuccessful) && (
                    <div className="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">
                        {flash?.success || 'Pendaftaran berhasil dikirim!'}
                    </div>
                )}
                <form onSubmit={submit} className="mt-8 space-y-4">
                    <input
                        type="text"
                        placeholder="Nama Lengkap Siswa *"
                        value={data.student_name}
                        onChange={(e) => setData('student_name', e.target.value)}
                        className="w-full border-0 border-b border-stone-300 bg-transparent px-0 py-3 text-sm focus:border-stone-900 focus:ring-0"
                        required
                    />
                    {errors.student_name && <p className="text-xs text-rose-600">{errors.student_name}</p>}
                    <input
                        type="tel"
                        placeholder="No. WhatsApp *"
                        value={data.phone}
                        onChange={(e) => setData('phone', e.target.value)}
                        className="w-full border-0 border-b border-stone-300 bg-transparent px-0 py-3 text-sm focus:border-stone-900 focus:ring-0"
                        required
                    />
                    <select
                        value={data.program_id}
                        onChange={(e) => setData('program_id', e.target.value)}
                        className="w-full border-0 border-b border-stone-300 bg-transparent px-0 py-3 text-sm focus:border-stone-900 focus:ring-0"
                    >
                        <option value="">Pilih Program</option>
                        {programs.map((p) => (
                            <option key={p.id} value={p.id}>{p.name}</option>
                        ))}
                    </select>
                    <button
                        type="submit"
                        disabled={processing}
                        className="mt-6 w-full rounded-full py-3.5 text-sm font-semibold text-white disabled:opacity-50"
                        style={{ backgroundColor: primaryColor }}
                    >
                        {processing ? 'Mengirim...' : 'Kirim Formulir'}
                    </button>
                </form>
            </section>

            <footer className="border-t border-stone-200 py-8 text-center font-sans text-xs text-stone-500">
                © {new Date().getFullYear()} {tenant?.name}
            </footer>
        </div>
    );
}
