@extends('student.layout')

@section('title', 'Bantu Sekolah — Bantuan Pendidikan')

@push('styles')
    <style>
        .home-hero {
            padding-bottom: 1.5rem;
            border-bottom: 1px solid #e4e7eb;
        }

        .home-eyebrow {
            display: inline-block;
            margin: 0 0 0.75rem;
            padding: 0.25rem 0.65rem;
            border-radius: 999px;
            background: #e8f0fe;
            color: #1d4ed8;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .home-hero h1 {
            max-width: 34rem;
            margin: 0;
            font-size: 2rem;
            line-height: 1.2;
        }

        .home-lead {
            max-width: 38rem;
            margin: 1rem 0 0;
            color: #52606d;
            font-size: 1.05rem;
            line-height: 1.65;
        }

        .home-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }

        .home-action {
            display: inline-block;
            padding: 0.75rem 1.15rem;
            border: 1px solid #1d4ed8;
            border-radius: 6px;
            font-weight: 700;
            text-decoration: none;
        }

        .home-action-primary {
            background: #1d4ed8;
            color: #ffffff;
        }

        .home-action-primary:hover {
            background: #1e40af;
            border-color: #1e40af;
        }

        .home-action-secondary {
            background: #ffffff;
            color: #1d4ed8;
        }

        .home-action-secondary:hover {
            background: #eff6ff;
        }

        .home-action:focus-visible {
            outline: 3px solid #93c5fd;
            outline-offset: 2px;
        }

        .home-note {
            margin: 1rem 0 0;
            color: #616e7c;
            font-size: 0.9rem;
        }

        .home-steps {
            margin-top: 1.75rem;
        }

        .home-steps h2 {
            margin-bottom: 1rem;
        }

        .home-step-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.9rem;
        }

        .home-step {
            padding: 1rem;
            border: 1px solid #e4e7eb;
            border-radius: 8px;
            background: #fbfcfd;
        }

        .home-step-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 999px;
            background: #1d4ed8;
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .home-step h3 {
            margin: 0.75rem 0 0.35rem;
            font-size: 1rem;
        }

        .home-step p {
            margin: 0;
            color: #52606d;
            font-size: 0.9rem;
            line-height: 1.55;
        }

        .home-footer {
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #e4e7eb;
            color: #616e7c;
            font-size: 0.85rem;
        }

        @media (max-width: 480px) {
            .home-hero h1 {
                font-size: 1.6rem;
            }

            .home-action {
                width: 100%;
                text-align: center;
            }
        }
    </style>
@endpush

@section('content')
    <section class="home-hero">
        <p class="home-eyebrow">Program Bantuan Pendidikan</p>
        <h1>Bantuan untuk siswa yang membutuhkan</h1>
        <p class="home-lead">
            Bantu Sekolah membantu keluarga mendaftarkan bantuan pendidikan secara online.
            Data diperiksa operator, dinilai dengan aturan yang transparan, lalu ditinjau melalui survei rumah bila diperlukan.
        </p>

        <div class="home-actions">
            <a class="home-action home-action-primary" href="{{ route('student.create') }}">
                Daftar Bantuan Pendidikan
            </a>
            <a class="home-action home-action-secondary" href="{{ route('student.status') }}">
                Cek Status Pengajuan
            </a>
            <a class="home-action home-action-secondary" href="{{ route('filament.admin.auth.login') }}">
                Masuk Panel Staf
            </a>
        </div>

        <p class="home-note">Tidak perlu membuat akun. Siapkan data siswa, data keluarga, dan dokumen pendukung.</p>
    </section>

    <section class="home-steps" aria-labelledby="alur-pengajuan">
        <h2 id="alur-pengajuan">Alur pengajuan</h2>

        <div class="home-step-grid">
            <article class="home-step">
                <span class="home-step-number" aria-hidden="true">1</span>
                <h3>Isi formulir</h3>
                <p>Lengkapi data siswa dan keluarga, lalu unggah dokumen pendukung bila tersedia.</p>
            </article>

            <article class="home-step">
                <span class="home-step-number" aria-hidden="true">2</span>
                <h3>Verifikasi dan penilaian</h3>
                <p>Operator memeriksa data. Skor otomatis menghitung kondisi ekonomi dan kelengkapan dokumen.</p>
            </article>

            <article class="home-step">
                <span class="home-step-number" aria-hidden="true">3</span>
                <h3>Survei dan keputusan</h3>
                <p>Asesor meninjau pengajuan. Survei rumah dilakukan bila perlu, lalu keputusan akhir ditetapkan.</p>
            </article>
        </div>
    </section>

    <p class="home-footer">
        Simpan nomor pengajuan setelah mengirim formulir.
    </p>
@endsection
