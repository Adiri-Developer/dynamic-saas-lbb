import React, { useState } from 'react';
import { Head, useForm, Link } from '@inertiajs/react';
import ModernTemplate from './Templates/Modern';
import MinimalTemplate from './Templates/Minimal';

export default function Landing({ tenant, programs = [], tutors = [], classrooms = [], flash = {} }) {
    const primaryColor = tenant?.primary_color || '#2563eb';

    const { data, setData, post, processing, errors, reset, recentlySuccessful } = useForm({
        student_name: '',
        phone: '',
        program_id: '',
        gender: '',
        school: '',
        grade: '',
        email: '',
        parent_name: '',
        parent_phone: '',
        notes: '',
    });

    const [selectedProgramName, setSelectedProgramName] = useState('');

    const handleSelectProgram = (program) => {
        setData('program_id', program.id.toString());
        setSelectedProgramName(program.name);
        const element = document.getElementById('daftar');
        if (element) {
            element.scrollIntoView({ behavior: 'smooth' });
        }
    };

    const submit = (e) => {
        e.preventDefault();
        post('/daftar', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setSelectedProgramName('');
            },
        });
    };

    const cleanPhone = tenant?.phone ? tenant.phone.replace(/[^0-9]/g, '') : '';
    const waNumber = cleanPhone.startsWith('0') ? '62' + cleanPhone.slice(1) : cleanPhone;
    const waUrl = waNumber ? `https://wa.me/${waNumber}?text=${encodeURIComponent(`Halo ${tenant?.name || 'LBB'}, saya ingin bertanya mengenai program bimbingan belajar.`)}` : null;

    const formatRupiah = (val) => {
        if (!val) return 'Hubungi Kami';
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(val);
    };

    const templateProps = {
        tenant,
        programs,
        tutors,
        classrooms,
        flash,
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
    };

    if (tenant?.landing_template === 'modern') {
        return <ModernTemplate {...templateProps} />;
    }

    if (tenant?.landing_template === 'minimal') {
        return <MinimalTemplate {...templateProps} />;
    }

    return (
        <div className="min-h-screen bg-slate-50 text-slate-800 font-sans antialiased">
            <Head title={`${tenant?.name || 'Bimbingan Belajar'} - Portal Pendaftaran & Info`} />

            {/* Top Navigation */}
            <header className="sticky top-0 z-40 bg-white/90 backdrop-blur border-b border-slate-200">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                    <div className="flex items-center space-x-3">
                        {tenant?.logo_url ? (
                            <img src={tenant.logo_url} alt={tenant.name} className="h-10 w-auto object-contain" />
                        ) : (
                            <div
                                className="h-10 w-10 rounded-xl flex items-center justify-center text-white font-bold text-xl shadow"
                                style={{ backgroundColor: primaryColor }}
                            >
                                {tenant?.name?.charAt(0) || 'L'}
                            </div>
                        )}
                        <div>
                            <span className="text-xl font-bold tracking-tight text-slate-900 block leading-tight">
                                {tenant?.name || 'Lembaga Bimbingan Belajar'}
                            </span>
                            <span className="text-xs text-slate-500 font-medium">Bimbingan Belajar Berkualitas</span>
                        </div>
                    </div>

                    <nav className="hidden md:flex items-center space-x-6 text-sm font-medium text-slate-600">
                        <a href="#program" className="hover:text-slate-900 transition">Program</a>
                        <a href="#tutor" className="hover:text-slate-900 transition">Tutor</a>
                        <a href="#kelas" className="hover:text-slate-900 transition">Kelas</a>
                        <a href="#kontak" className="hover:text-slate-900 transition">Kontak</a>
                    </nav>

                    <div className="flex items-center space-x-3">
                        <a
                            href="#daftar"
                            className="hidden sm:inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold text-white shadow-sm transition hover:opacity-90"
                            style={{ backgroundColor: primaryColor }}
                        >
                            Daftar Sekarang
                        </a>
                        <Link
                            href="/app"
                            className="inline-flex items-center px-3.5 py-2 rounded-lg text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition"
                        >
                            Masuk Portal
                        </Link>
                    </div>
                </div>
            </header>

            {/* Hero Section */}
            <section className="relative overflow-hidden pt-12 pb-20 bg-gradient-to-b from-white to-slate-100 border-b border-slate-200">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="text-center max-w-3xl mx-auto">
                        <span
                            className="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider mb-4"
                            style={{ backgroundColor: `${primaryColor}15`, color: primaryColor }}
                        >
                            Penerimaan Siswa Baru
                        </span>
                        <h1 className="text-4xl sm:text-5xl font-extrabold text-slate-900 tracking-tight leading-tight">
                            Raih Prestasi Impian Bersama <span style={{ color: primaryColor }}>{tenant?.name || 'Kami'}</span>
                        </h1>
                        <p className="mt-5 text-lg text-slate-600 leading-relaxed">
                            {tenant?.description ||
                                'Pendampingan belajar intensif dengan tutor berpengalaman, modul terstruktur, dan bimbingan sampai tuntas.'}
                        </p>

                        <div className="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                            <a
                                href="#daftar"
                                className="w-full sm:w-auto inline-flex justify-center items-center px-7 py-3.5 rounded-xl font-bold text-white shadow-md transition hover:scale-[1.02]"
                                style={{ backgroundColor: primaryColor }}
                            >
                                Isi Formulir Pendaftaran
                            </a>
                            {waUrl && (
                                <a
                                    href={waUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="w-full sm:w-auto inline-flex justify-center items-center px-6 py-3.5 rounded-xl font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 transition"
                                >
                                    <svg className="w-5 h-5 mr-2 fill-current" viewBox="0 0 24 24">
                                        <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.299.144.347.491 1.199.534 1.286.043.087.072.188.014.303-.058.116-.087.188-.173.289l-.26.303c-.086.086-.177.18-.076.353.101.173.451.744.968 1.205.666.594 1.228.778 1.401.865.173.086.275.072.376-.044.101-.116.433-.505.549-.679.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.073.043.419-.101.824z" />
                                    </svg>
                                    Tanya via WhatsApp
                                </a>
                            )}
                        </div>
                    </div>
                </div>
            </section>

            {/* Program Belajar Section */}
            <section id="program" className="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="text-center max-w-2xl mx-auto mb-12">
                    <h2 className="text-3xl font-extrabold text-slate-900 tracking-tight">Program Pilihan</h2>
                    <p className="mt-3 text-slate-600">
                        Pilih program belajar yang sesuai dengan jenjang dan target akademik siswa.
                    </p>
                </div>

                {programs.length === 0 ? (
                    <div className="text-center py-10 bg-white rounded-2xl border border-slate-200">
                        <p className="text-slate-500">Belum ada program belajar yang dibuka saat ini.</p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        {programs.map((p) => (
                            <div
                                key={p.id}
                                className="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex justify-between items-start mb-3">
                                        <span className="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                            {p.level || 'Semua Jenjang'}
                                        </span>
                                    </div>
                                    <h3 className="text-xl font-bold text-slate-900">{p.name}</h3>
                                    <p className="mt-2 text-sm text-slate-600 line-clamp-3">
                                        {p.description || 'Fasilitas modul lengkap, latihan soal berkala, konsultasi belajar tatap muka.'}
                                    </p>
                                </div>
                                <div className="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                                    <div>
                                        <span className="text-xs text-slate-500 block">Biaya Program</span>
                                        <span className="text-lg font-bold text-slate-900">{formatRupiah(p.price)}</span>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => handleSelectProgram(p)}
                                        className="px-4 py-2 rounded-lg text-sm font-semibold text-white transition hover:opacity-90"
                                        style={{ backgroundColor: primaryColor }}
                                    >
                                        Pilih Program
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </section>

            {/* Tim Tutor Section */}
            <section id="tutor" className="py-16 bg-white border-y border-slate-200">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="text-center max-w-2xl mx-auto mb-12">
                        <h2 className="text-3xl font-extrabold text-slate-900 tracking-tight">Tutor Berdedikasi</h2>
                        <p className="mt-3 text-slate-600">
                            Pengajar ahli dan komunikatif yang siap membimbing siswa sampai paham.
                        </p>
                    </div>

                    {tutors.length === 0 ? (
                        <div className="text-center py-10 bg-slate-50 rounded-2xl border border-slate-200">
                            <p className="text-slate-500">Daftar tutor sedang diperbarui.</p>
                        </div>
                    ) : (
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                            {tutors.map((t) => (
                                <div
                                    key={t.id}
                                    className="p-5 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-white hover:shadow-md transition text-center"
                                >
                                    <div
                                        className="h-16 w-16 mx-auto rounded-full flex items-center justify-center text-white font-bold text-xl shadow mb-4"
                                        style={{ backgroundColor: primaryColor }}
                                    >
                                        {t.name.charAt(0)}
                                    </div>
                                    <h3 className="font-bold text-slate-900 text-lg">{t.name}</h3>
                                    <p className="text-xs font-medium text-slate-500 mt-1">{t.subjects || 'Pengajar Akademik'}</p>
                                    {t.bio && <p className="text-xs text-slate-600 mt-3 line-clamp-3">{t.bio}</p>}
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            {/* Kelas & Jadwal Preview */}
            <section id="kelas" className="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="text-center max-w-2xl mx-auto mb-12">
                    <h2 className="text-3xl font-extrabold text-slate-900 tracking-tight">Rombongan Belajar & Kelas</h2>
                    <p className="mt-3 text-slate-600">
                        Kelas intensif dengan kapasitas terbatas untuk menjaga fokus dan interaksi belajar.
                    </p>
                </div>

                {classrooms.length === 0 ? (
                    <div className="text-center py-10 bg-white rounded-2xl border border-slate-200">
                        <p className="text-slate-500">Jadwal kelas akan diumumkan segera.</p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        {classrooms.map((c) => (
                            <div key={c.id} className="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                                <span className="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                    {c.program?.name || 'Program Umum'}
                                </span>
                                <h3 className="text-lg font-bold text-slate-900 mt-2">{c.name}</h3>
                                <div className="mt-3 space-y-1.5 text-xs text-slate-600">
                                    <div className="flex justify-between">
                                        <span>Tutor:</span>
                                        <span className="font-medium text-slate-900">{c.tutor?.name || 'Ditentukan'}</span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span>Ruangan:</span>
                                        <span className="font-medium text-slate-900">{c.room || '-'}</span>
                                    </div>
                                    <div className="flex justify-between">
                                        <span>Kapasitas:</span>
                                        <span className="font-medium text-slate-900">{c.capacity} Siswa</span>
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </section>

            {/* Formulir Pendaftaran Online */}
            <section id="daftar" className="py-16 bg-gradient-to-b from-slate-100 to-white border-t border-slate-200">
                <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="text-center mb-10">
                        <span
                            className="inline-block px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider mb-2"
                            style={{ backgroundColor: `${primaryColor}15`, color: primaryColor }}
                        >
                            Formulir Online
                        </span>
                        <h2 className="text-3xl font-extrabold text-slate-900 tracking-tight">Daftar Bimbingan Belajar</h2>
                        <p className="mt-2 text-slate-600">
                            Isi formulir di bawah ini. Tim kami akan menghubungi Anda untuk konfirmasi jadwal dan informasi pembayaran.
                        </p>
                    </div>

                    <div className="bg-white p-8 rounded-3xl border border-slate-200 shadow-xl">
                        {(flash?.success || recentlySuccessful) && (
                            <div className="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center space-x-3">
                                <svg className="h-6 w-6 text-emerald-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <div>
                                    <p className="font-bold">Pendaftaran Berhasil Terkirim!</p>
                                    <p className="text-sm">Terima kasih, tim kami akan segera menghubungi nomor WhatsApp Anda.</p>
                                </div>
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-5">
                            <div>
                                <label className="block text-sm font-semibold text-slate-700 mb-1">
                                    Nama Lengkap Siswa <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    value={data.student_name}
                                    onChange={(e) => setData('student_name', e.target.value)}
                                    placeholder="Contoh: Muhammad Farhan"
                                    className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                    required
                                />
                                {errors.student_name && <p className="text-xs text-rose-600 mt-1">{errors.student_name}</p>}
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">
                                        Nomor WhatsApp / HP <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        type="tel"
                                        value={data.phone}
                                        onChange={(e) => setData('phone', e.target.value)}
                                        placeholder="08123456789"
                                        className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                        required
                                    />
                                    {errors.phone && <p className="text-xs text-rose-600 mt-1">{errors.phone}</p>}
                                </div>

                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Pilihan Program Belajar</label>
                                    <select
                                        value={data.program_id}
                                        onChange={(e) => setData('program_id', e.target.value)}
                                        className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                    >
                                        <option value="">-- Pilih Program --</option>
                                        {programs.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.name} ({p.level || 'Semua'}) - {formatRupiah(p.price)}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.program_id && <p className="text-xs text-rose-600 mt-1">{errors.program_id}</p>}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                                    <select
                                        value={data.gender}
                                        onChange={(e) => setData('gender', e.target.value)}
                                        className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                    >
                                        <option value="">Pilih</option>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>

                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Asal Sekolah</label>
                                    <input
                                        type="text"
                                        value={data.school}
                                        onChange={(e) => setData('school', e.target.value)}
                                        placeholder="Contoh: SMAN 1"
                                        className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                    />
                                </div>

                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Kelas / Tingkat</label>
                                    <input
                                        type="text"
                                        value={data.grade}
                                        onChange={(e) => setData('grade', e.target.value)}
                                        placeholder="Contoh: 12 SMA"
                                        className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Nama Orang Tua / Wali</label>
                                    <input
                                        type="text"
                                        value={data.parent_name}
                                        onChange={(e) => setData('parent_name', e.target.value)}
                                        placeholder="Nama Bapak/Ibu"
                                        className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                    />
                                </div>
                                <div>
                                    <label className="block text-sm font-semibold text-slate-700 mb-1">Nomor WhatsApp Orang Tua</label>
                                    <input
                                        type="tel"
                                        value={data.parent_phone}
                                        onChange={(e) => setData('parent_phone', e.target.value)}
                                        placeholder="08123456789"
                                        className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                    />
                                </div>
                            </div>

                            <div>
                                <label className="block text-sm font-semibold text-slate-700 mb-1">Catatan Tambahan (Opsional)</label>
                                <textarea
                                    value={data.notes}
                                    onChange={(e) => setData('notes', e.target.value)}
                                    rows="2"
                                    placeholder="Contoh: Jadwal yang diinginkan sore hari"
                                    className="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                                />
                            </div>

                            <button
                                type="submit"
                                disabled={processing}
                                className="w-full py-3.5 px-6 rounded-xl font-bold text-white shadow-lg transition hover:opacity-95 disabled:opacity-50 text-base"
                                style={{ backgroundColor: primaryColor }}
                            >
                                {processing ? 'Mengirim Pendaftaran...' : 'Kirim Pendaftaran Sekarang'}
                            </button>
                        </form>
                    </div>
                </div>
            </section>

            {/* Kontak & Lokasi Section */}
            <section id="kontak" className="py-16 bg-white border-t border-slate-200">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-10 items-center">
                        <div>
                            <span
                                className="inline-block px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider mb-2"
                                style={{ backgroundColor: `${primaryColor}15`, color: primaryColor }}
                            >
                                Hubungi Kami
                            </span>
                            <h2 className="text-3xl font-extrabold text-slate-900 tracking-tight">
                                Informasi & Konsultasi Belajar
                            </h2>
                            <p className="mt-3 text-slate-600">
                                Kunjungi lembaga kami atau konsultasikan kebutuhan belajar putra-putri Anda melalui saluran kontak resmi berikut:
                            </p>

                            <div className="mt-6 space-y-4 text-sm text-slate-700">
                                {tenant?.address && (
                                    <div className="flex items-start space-x-3">
                                        <div className="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center flex-shrink-0 text-slate-600 mt-0.5">
                                            📍
                                        </div>
                                        <span>{tenant.address}</span>
                                    </div>
                                )}
                                {tenant?.phone && (
                                    <div className="flex items-center space-x-3">
                                        <div className="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center flex-shrink-0 text-slate-600">
                                            📞
                                        </div>
                                        <span>{tenant.phone}</span>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="bg-slate-50 p-8 rounded-3xl border border-slate-200 text-center">
                            <h3 className="text-xl font-bold text-slate-900 mb-2">Punya Pertanyaan Langsung?</h3>
                            <p className="text-sm text-slate-600 mb-6">
                                Respon cepat via WhatsApp setiap hari kerja (08.00 - 17.00 WIB)
                            </p>
                            {waUrl ? (
                                <a
                                    href={waUrl}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center px-6 py-3.5 rounded-xl font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md transition"
                                >
                                    Chat dengan Admin via WhatsApp
                                </a>
                            ) : (
                                <p className="text-sm text-slate-500">Nomor kontak belum ditautkan.</p>
                            )}
                        </div>
                    </div>
                </div>
            </section>

            {/* Footer */}
            <footer className="py-8 bg-slate-900 text-slate-400 text-xs text-center border-t border-slate-800">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <p>&copy; {new Date().getFullYear()} {tenant?.name || 'Lembaga Bimbingan Belajar'}. Seluruh hak cipta dilindungi.</p>
                </div>
            </footer>
        </div>
    );
}
