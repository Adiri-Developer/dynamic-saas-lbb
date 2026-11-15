import React from 'react';
import { Head, Link } from '@inertiajs/react';

export default function Welcome({ auth, tenants = [] }) {
    return (
        <div className="min-h-screen bg-slate-900 text-slate-100 font-sans selection:bg-blue-600 selection:text-white">
            <Head title="SaaS Manajemen Lembaga Bimbingan Belajar (LBB) - Platform Multi-Tenant" />

            {/* Navigation Header */}
            <header className="sticky top-0 z-50 bg-slate-900/80 backdrop-blur-md border-b border-slate-800">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
                    <div className="flex items-center space-x-3">
                        <div className="h-11 w-11 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white font-extrabold text-xl shadow-lg shadow-blue-500/20">
                            🎓
                        </div>
                        <div>
                            <span className="text-xl font-black tracking-tight text-white block leading-tight">
                                EduLBB<span className="text-blue-500">.id</span>
                            </span>
                            <span className="text-xs text-slate-400 font-medium tracking-wide">
                                Platform SaaS Multi-Tenant LBB
                            </span>
                        </div>
                    </div>

                    <nav className="hidden md:flex items-center space-x-8 text-sm font-medium text-slate-300">
                        <a href="#fitur" className="hover:text-white transition">Fitur Utama</a>
                        <a href="#cara-kerja" className="hover:text-white transition">Cara Kerja</a>
                        {tenants.length > 0 && <a href="#lembaga" className="hover:text-white transition">Lembaga Terdaftar</a>}
                    </nav>

                    <div className="flex items-center space-x-4">
                        {auth?.user ? (
                            <Link
                                href="/app"
                                className="inline-flex items-center px-4 py-2 rounded-xl text-sm font-semibold text-white bg-blue-600 hover:bg-blue-500 transition shadow-lg shadow-blue-600/30"
                            >
                                Buka Panel Admin &rarr;
                            </Link>
                        ) : (
                            <>
                                <Link
                                    href="/app/login"
                                    className="text-sm font-semibold text-slate-300 hover:text-white transition px-3 py-2"
                                >
                                    Masuk Panel
                                </Link>
                                <Link
                                    href="/register"
                                    className="inline-flex items-center px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 transition shadow-lg shadow-blue-500/25"
                                >
                                    Daftar Lembaga Baru
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            </header>

            {/* Hero Section */}
            <section className="relative overflow-hidden pt-20 pb-28">
                {/* Background Glows */}
                <div className="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[350px] bg-blue-600/20 rounded-full blur-[120px] pointer-events-none" />
                <div className="absolute top-1/3 right-10 w-[400px] h-[250px] bg-indigo-600/15 rounded-full blur-[100px] pointer-events-none" />

                <div className="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                    <div className="inline-flex items-center space-x-2 px-3.5 py-1.5 rounded-full bg-slate-800/80 border border-slate-700 text-xs font-semibold text-blue-400 mb-8 shadow-inner">
                        <span className="w-2 h-2 rounded-full bg-blue-500 animate-pulse" />
                        <span>Platform Manajemen LBB Multi-Tenant Siap Pakai</span>
                    </div>

                    <h1 className="text-4xl sm:text-6xl font-black text-white tracking-tight leading-[1.15]">
                        Kelola Lembaga Bimbingan Belajar <br className="hidden sm:inline" />
                        Lebih <span className="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-indigo-300 to-sky-400">Cerdas, Rapi & Modern</span>
                    </h1>

                    <p className="mt-6 text-lg sm:text-xl text-slate-300 max-w-3xl mx-auto font-normal leading-relaxed">
                        Satu platform lengkap untuk semua kebutuhan bimbingan belajar: website publik per-lembaga, formulir pendaftaran siswa baru, jadwal kelas otomatis, database siswa & tutor, hingga portal operasional.
                    </p>

                    <div className="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4">
                        <Link
                            href="/register"
                            className="w-full sm:w-auto inline-flex justify-center items-center px-8 py-4 rounded-xl font-bold text-white bg-blue-600 hover:bg-blue-500 transition shadow-xl shadow-blue-600/30 text-base"
                        >
                            🚀 Daftarkan LBB Anda Sekarang
                        </Link>
                        <Link
                            href="/app/login"
                            className="w-full sm:w-auto inline-flex justify-center items-center px-7 py-4 rounded-xl font-bold text-slate-200 bg-slate-800/80 border border-slate-700 hover:bg-slate-700/80 transition text-base"
                        >
                            🔑 Masuk ke Panel Manajemen
                        </Link>
                    </div>

                    {/* Quick Stats or Highlights */}
                    <div className="mt-16 pt-12 border-t border-slate-800/80 grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
                        <div className="p-4 rounded-2xl bg-slate-800/40 border border-slate-800">
                            <span className="text-3xl font-extrabold text-white block">100%</span>
                            <span className="text-xs text-slate-400 mt-1 block">Multi-Tenant Terisolasi</span>
                        </div>
                        <div className="p-4 rounded-2xl bg-slate-800/40 border border-slate-800">
                            <span className="text-3xl font-extrabold text-blue-400 block">Subdomain</span>
                            <span className="text-xs text-slate-400 mt-1 block">Otomatis Per-Lembaga</span>
                        </div>
                        <div className="p-4 rounded-2xl bg-slate-800/40 border border-slate-800">
                            <span className="text-3xl font-extrabold text-indigo-400 block">Online</span>
                            <span className="text-xs text-slate-400 mt-1 block">Formulir Pendaftaran</span>
                        </div>
                        <div className="p-4 rounded-2xl bg-slate-800/40 border border-slate-800">
                            <span className="text-3xl font-extrabold text-emerald-400 block">WhatsApp</span>
                            <span className="text-xs text-slate-400 mt-1 block">Integrasi Notifikasi Cepat</span>
                        </div>
                    </div>
                </div>
            </section>

            {/* Fitur Utama Section */}
            <section id="fitur" className="py-20 bg-slate-950/60 border-t border-slate-800">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="text-center max-w-3xl mx-auto mb-16">
                        <span className="text-xs font-bold uppercase tracking-widest text-blue-400 block mb-2">
                            Fitur Lengkap & Terintegrasi
                        </span>
                        <h2 className="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">
                            Semua yang Dibutuhkan untuk Operasional LBB
                        </h2>
                        <p className="mt-4 text-slate-400">
                            Dirancang khusus menjawab kebutuhan pengelolaan lembaga kursus dan bimbingan belajar mulai dari skala privat hingga bimbel skala besar.
                        </p>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        {/* Feature 1 */}
                        <div className="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-slate-700 transition flex flex-col justify-between">
                            <div>
                                <div className="h-12 w-12 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400 flex items-center justify-center text-2xl mb-6">
                                    🌐
                                </div>
                                <h3 className="text-xl font-bold text-white mb-2">Website Publik & Subdomain</h3>
                                <p className="text-sm text-slate-400 leading-relaxed">
                                    Setiap LBB mendapatkan landing page profesional dengan subdomain khusus (misal: <code className="text-blue-300">bintang.edulbb.id</code>), lengkap dengan logo, warna tema, dan katalog program.
                                </p>
                            </div>
                        </div>

                        {/* Feature 2 */}
                        <div className="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-slate-700 transition flex flex-col justify-between">
                            <div>
                                <div className="h-12 w-12 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 flex items-center justify-center text-2xl mb-6">
                                    📝
                                </div>
                                <h3 className="text-xl font-bold text-white mb-2">Pendaftaran Siswa Baru Online</h3>
                                <p className="text-sm text-slate-400 leading-relaxed">
                                    Calon siswa dapat mengisi formulir pendaftaran langsung di website. Admin dapat memantau pendaftar baru, follow-up via WhatsApp 1-klik, dan konversi ke siswa resmi.
                                </p>
                            </div>
                        </div>

                        {/* Feature 3 */}
                        <div className="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-slate-700 transition flex flex-col justify-between">
                            <div>
                                <div className="h-12 w-12 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-indigo-400 flex items-center justify-center text-2xl mb-6">
                                    📅
                                </div>
                                <h3 className="text-xl font-bold text-white mb-2">Jadwal Kelas & Sesi Belajar</h3>
                                <p className="text-sm text-slate-400 leading-relaxed">
                                    Pengelolaan rombongan belajar (kelas), alokasi tutor pengajar, kapasitas siswa, ruangan belajar, serta jadwal sesi rutin mingguan tanpa risiko tumpang tindih.
                                </p>
                            </div>
                        </div>

                        {/* Feature 4 */}
                        <div className="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-slate-700 transition flex flex-col justify-between">
                            <div>
                                <div className="h-12 w-12 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-2xl mb-6">
                                    👥
                                </div>
                                <h3 className="text-xl font-bold text-white mb-2">Database Siswa & Tutor</h3>
                                <p className="text-sm text-slate-400 leading-relaxed">
                                    Pencatatan data lengkap siswa (NIS, sekolah asal, kontak ortu) dan profil tutor (bidang ajar, jadwal, riwayat kelas) dalam database yang rapi dan terpusat.
                                </p>
                            </div>
                        </div>

                        {/* Feature 5 */}
                        <div className="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-slate-700 transition flex flex-col justify-between">
                            <div>
                                <div className="h-12 w-12 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-400 flex items-center justify-center text-2xl mb-6">
                                    🔒
                                </div>
                                <h3 className="text-xl font-bold text-white mb-2">Keamanan Multi-Tenant</h3>
                                <p className="text-sm text-slate-400 leading-relaxed">
                                    Setiap data lembaga terisolasi otomatis dengan Tenant Scope tingkat query. Tidak ada risiko kebocoran data antar-lembaga bimbingan belajar.
                                </p>
                            </div>
                        </div>

                        {/* Feature 6 */}
                        <div className="p-8 rounded-2xl bg-slate-900 border border-slate-800 hover:border-slate-700 transition flex flex-col justify-between">
                            <div>
                                <div className="h-12 w-12 rounded-xl bg-sky-500/10 border border-sky-500/20 text-sky-400 flex items-center justify-center text-2xl mb-6">
                                    ⚡
                                </div>
                                <h3 className="text-xl font-bold text-white mb-2">Panel Operasional Cepat</h3>
                                <p className="text-sm text-slate-400 leading-relaxed">
                                    Panel administrasi berbasis Filament yang super kencang, responsif, dan mudah dipelajari oleh staf admin operasional harian.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {/* Cara Kerja Section */}
            <section id="cara-kerja" className="py-20 border-t border-slate-800">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="text-center max-w-3xl mx-auto mb-16">
                        <span className="text-xs font-bold uppercase tracking-widest text-indigo-400 block mb-2">
                            Alur Singkat
                        </span>
                        <h2 className="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">
                            Mudah Dimulai Dalam 3 Langkah
                        </h2>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
                        <div className="p-6 rounded-2xl bg-slate-800/40 border border-slate-800 text-center">
                            <div className="h-12 w-12 mx-auto rounded-full bg-blue-600 text-white font-black text-lg flex items-center justify-center mb-4">
                                1
                            </div>
                            <h3 className="text-lg font-bold text-white mb-2">Daftar & Pilih Subdomain</h3>
                            <p className="text-sm text-slate-400">
                                Isi nama lembaga Anda dan tentukan subdomain unik untuk website bimbingan belajar Anda.
                            </p>
                        </div>

                        <div className="p-6 rounded-2xl bg-slate-800/40 border border-slate-800 text-center">
                            <div className="h-12 w-12 mx-auto rounded-full bg-indigo-600 text-white font-black text-lg flex items-center justify-center mb-4">
                                2
                            </div>
                            <h3 className="text-lg font-bold text-white mb-2">Input Program & Tutor</h3>
                            <p className="text-sm text-slate-400">
                                Masukkan program belajar yang dibuka, tarif biaya, data tutor pengajar, dan rombongan belajar.
                            </p>
                        </div>

                        <div className="p-6 rounded-2xl bg-slate-800/40 border border-slate-800 text-center">
                            <div className="h-12 w-12 mx-auto rounded-full bg-emerald-600 text-white font-black text-lg flex items-center justify-center mb-4">
                                3
                            </div>
                            <h3 className="text-lg font-bold text-white mb-2">Terima Pendaftaran Online</h3>
                            <p className="text-sm text-slate-400">
                                Sebarkan tautan website LBB Anda ke calon siswa dan orang tua untuk langsung mendaftar online.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {/* Showcase Lembaga Terdaftar (if any) */}
            {tenants.length > 0 && (
                <section id="lembaga" className="py-20 bg-slate-950/80 border-t border-slate-800">
                    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="text-center max-w-2xl mx-auto mb-12">
                            <h2 className="text-3xl font-extrabold text-white tracking-tight">
                                Lembaga yang Telah Bergabung
                            </h2>
                            <p className="mt-3 text-slate-400">
                                Contoh website publik lembaga bimbingan belajar yang berjalan di platform ini.
                            </p>
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                            {tenants.map((t) => (
                                <a
                                    key={t.id}
                                    href={`http://${t.slug}.localhost:8000/`}
                                    className="p-6 rounded-2xl bg-slate-900 border border-slate-800 hover:border-blue-500/50 hover:bg-slate-850 transition block group"
                                >
                                    <div className="flex items-center space-x-3 mb-3">
                                        <div className="h-10 w-10 rounded-xl bg-blue-600/20 text-blue-400 font-bold flex items-center justify-center">
                                            {t.name.charAt(0)}
                                        </div>
                                        <div>
                                            <h3 className="text-base font-bold text-white group-hover:text-blue-400 transition">
                                                {t.name}
                                            </h3>
                                            <span className="text-xs text-slate-500 block">
                                                {t.slug}.localhost
                                            </span>
                                        </div>
                                    </div>
                                    <p className="text-xs text-slate-400 line-clamp-2">
                                        {t.description || 'Lembaga bimbingan belajar mitra platform EduLBB.'}
                                    </p>
                                </a>
                            ))}
                        </div>
                    </div>
                </section>
            )}

            {/* CTA Section */}
            <section className="py-20 relative overflow-hidden">
                <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div className="p-10 sm:p-14 rounded-3xl bg-gradient-to-r from-blue-700 to-indigo-700 text-center shadow-2xl relative">
                        <h2 className="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">
                            Siap Mengembangkan Lembaga Bimbingan Belajar Anda?
                        </h2>
                        <p className="mt-4 text-base sm:text-lg text-blue-100 max-w-2xl mx-auto">
                            Daftarkan lembaga Anda hari ini dan rasakan kemudahan pengelolaan operasional LBB secara terpadu.
                        </p>
                        <div className="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                            <Link
                                href="/register"
                                className="w-full sm:w-auto px-8 py-3.5 rounded-xl font-bold text-blue-900 bg-white hover:bg-blue-50 transition shadow-lg text-base"
                            >
                                Mulai Sekarang (Gratis)
                            </Link>
                            <Link
                                href="/app/login"
                                className="w-full sm:w-auto px-6 py-3.5 rounded-xl font-bold text-white bg-blue-800/80 hover:bg-blue-800 transition text-base border border-blue-400/30"
                            >
                                Masuk ke Akun
                            </Link>
                        </div>
                    </div>
                </div>
            </section>

            {/* Footer */}
            <footer className="py-10 bg-slate-950 border-t border-slate-800 text-xs text-slate-500 text-center">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div className="flex items-center space-x-2">
                        <span className="font-bold text-slate-300">EduLBB.id</span>
                        <span>&mdash; Platform SaaS Manajemen Lembaga Bimbingan Belajar</span>
                    </div>
                    <div>
                        &copy; {new Date().getFullYear()} Hak Cipta Dilindungi.
                    </div>
                </div>
            </footer>
        </div>
    );
}
