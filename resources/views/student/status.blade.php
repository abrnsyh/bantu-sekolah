@extends('student.layout')

@section('title', 'Cek Status Pengajuan')

@push('styles')
    <style>
        .status-lead {
            margin: 0.75rem 0 1.25rem;
            color: #52606d;
            line-height: 1.6;
        }

        .status-form {
            padding: 1rem;
            border: 1px solid #e4e7eb;
            border-radius: 8px;
            background: #fbfcfd;
        }

        .status-form label {
            margin-top: 0;
        }

        .status-form button {
            margin-top: 1rem;
        }

        .status-result {
            margin-top: 1.5rem;
            padding: 1.25rem;
            border: 1px solid #e4e7eb;
            border-radius: 8px;
        }

        .status-result-header {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
        }

        .status-result-kicker {
            margin: 0;
            color: #616e7c;
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .status-result h2 {
            margin: 0.2rem 0 0;
            font-size: 1.5rem;
        }

        .status-result-meta {
            margin: 0.25rem 0 0;
            color: #616e7c;
            font-size: 0.9rem;
        }

        .status-stamp {
            transform: rotate(-6deg);
            border: 3px solid var(--status-stamp-tone);
            border-radius: 0.4rem;
            padding: 0.4rem 0.9rem;
            color: var(--status-stamp-tone);
            font-size: 1.1rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            line-height: 1;
            white-space: nowrap;
        }

        .status-summary {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e4e7eb;
        }

        .status-summary strong {
            display: block;
            font-size: 1rem;
        }

        .status-summary p {
            margin: 0.25rem 0 0;
            color: #52606d;
            font-size: 0.9rem;
            line-height: 1.55;
        }

        .status-steps {
            display: flex;
            align-items: flex-start;
            margin: 1.5rem 0 0;
            padding: 0;
            list-style: none;
        }

        .status-step {
            position: relative;
            flex: 1;
            min-width: 0;
            text-align: center;
        }

        .status-step::before {
            content: '';
            position: absolute;
            top: 11px;
            left: 50%;
            width: 100%;
            height: 2px;
            background: #e4e7eb;
        }

        .status-step:last-child::before {
            display: none;
        }

        .status-step.is-complete::before {
            background: var(--status-tone);
        }

        .status-dot {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            margin: 0 auto;
            border: 2px solid #cbd2d9;
            border-radius: 999px;
            background: #ffffff;
            color: #616e7c;
            font-size: 0.7rem;
            font-weight: 700;
        }

        .status-step.is-complete .status-dot {
            border-color: var(--status-tone);
            background: var(--status-tone);
            color: #ffffff;
        }

        .status-step.is-current .status-dot {
            border-color: var(--status-tone);
            color: var(--status-tone);
        }

        .status-step.is-skipped .status-dot {
            border-style: dashed;
            color: #9aa5b1;
        }

        .status-step-label {
            display: block;
            margin-top: 0.45rem;
            color: #616e7c;
            font-size: 0.72rem;
            font-weight: 500;
            line-height: 1.2;
        }

        .status-step.is-current .status-step-label {
            color: #1f2933;
            font-weight: 700;
        }

        .status-step.is-skipped .status-step-label {
            color: #9aa5b1;
            text-decoration: line-through;
        }

        .status-back {
            margin-top: 1.5rem;
            font-size: 0.9rem;
        }
    </style>
@endpush

@section('content')
    <h1>Cek Status Pengajuan</h1>
    <p class="status-lead">
        Masukkan nomor pengajuan yang tercatat pada halaman konfirmasi untuk melihat progres dan keputusan terbaru.
    </p>

    <form class="status-form" method="GET" action="{{ route('student.status') }}">
        <label for="application_id">Nomor Pengajuan</label>
        <input
            type="text"
            name="application_id"
            id="application_id"
            value="{{ old('application_id', request('application_id')) }}"
            inputmode="numeric"
            placeholder="Contoh: 123"
            autocomplete="off"
        >
        @error('application_id')
            <span class="error">{{ $message }}</span>
        @enderror

        <button type="submit">Cek Status</button>
    </form>

    @if ($application !== null)
        @php
            $progress = \App\Services\ApplicationProgress::for($application);

            $tones = [
                'success' => '#15803d',
                'danger' => '#b91c1c',
                'warning' => '#b45309',
                'info' => '#1d4ed8',
                'gray' => '#616e7c',
            ];

            $tone = $tones[$progress['color']] ?? $tones['gray'];
            $stampTone = $progress['stamp'] === null
                ? $tone
                : ($tones[$progress['stamp']['tone']] ?? $tones['gray']);
        @endphp

        <section class="status-result" style="--status-tone: {{ $tone }}; --status-stamp-tone: {{ $stampTone }};">
            <div class="status-result-header">
                <div>
                    <p class="status-result-kicker">Nomor pengajuan</p>
                    <h2>#{{ $application->getKey() }}</h2>
                    <p class="status-result-meta">Tahun ajaran {{ $application->academic_year }}</p>
                </div>

                @if ($progress['stamp'] !== null)
                    <div class="status-stamp">{{ $progress['stamp']['label'] }}</div>
                @endif
            </div>

            <div class="status-summary">
                <strong>{{ $progress['label'] }}</strong>
                <p>{{ $progress['description'] }}</p>
            </div>

            <ol class="status-steps" aria-label="Progres pengajuan">
                @foreach ($progress['steps'] as $step)
                    <li class="status-step is-{{ $step['state'] }}">
                        <span class="status-dot">
                            @if ($step['state'] === 'complete')
                                ✓
                            @elseif ($step['state'] === 'skipped')
                                –
                            @else
                                {{ $loop->iteration }}
                            @endif
                        </span>
                        <span class="status-step-label">{{ $step['label'] }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    @elseif (! $errors->any())
        <p class="status-back">Masukkan nomor pengajuan untuk mulai mencari.</p>
    @endif

    <p class="status-back">
        <a href="{{ route('home') }}">Kembali ke beranda</a>
    </p>
@endsection
