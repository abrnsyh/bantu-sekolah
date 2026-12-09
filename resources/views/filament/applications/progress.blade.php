@php
    $palette = [
        'success' => 'var(--success-500)',
        'danger' => 'var(--danger-500)',
        'warning' => 'var(--warning-500)',
        'info' => 'var(--info-500)',
        'gray' => 'var(--gray-400)',
    ];

    $tone = $palette[$color] ?? $palette['gray'];
@endphp

@once
    <style>
        .app-progress {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .app-progress-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .app-progress-label {
            font-size: 1rem;
            font-weight: 700;
            color: var(--gray-950);
        }

        .dark .app-progress-label {
            color: var(--gray-50);
        }

        .app-progress-description {
            margin-top: 0.25rem;
            font-size: 0.875rem;
            color: var(--gray-500);
        }

        .dark .app-progress-description {
            color: var(--gray-400);
        }

        .app-progress-stamp {
            flex-shrink: 0;
            transform: rotate(-6deg);
            border: 3px solid var(--app-progress-tone);
            border-radius: 0.4rem;
            padding: 0.35rem 1rem;
            color: var(--app-progress-tone);
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.12em;
            line-height: 1;
            white-space: nowrap;
        }

        .app-progress-steps {
            display: flex;
            align-items: flex-start;
        }

        .app-progress-step {
            position: relative;
            flex: 1;
            min-width: 0;
            text-align: center;
        }

        .app-progress-connector {
            position: absolute;
            top: 11px;
            left: 50%;
            width: 100%;
            height: 2px;
            background: var(--gray-200);
        }

        .dark .app-progress-connector {
            background: var(--gray-700);
        }

        .app-progress-connector.is-complete {
            background: var(--app-progress-tone);
        }

        .app-progress-dot {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            margin: 0 auto;
            border: 2px solid var(--gray-300);
            border-radius: 9999px;
            background: var(--gray-50);
            color: var(--gray-500);
            font-size: 0.7rem;
            font-weight: 700;
        }

        .dark .app-progress-dot {
            border-color: var(--gray-600);
            background: var(--gray-900);
            color: var(--gray-400);
        }

        .app-progress-dot.is-complete {
            border-color: var(--app-progress-tone);
            background: var(--app-progress-tone);
            color: #ffffff;
        }

        .app-progress-dot.is-current {
            border-color: var(--app-progress-tone);
            background: var(--gray-50);
            color: var(--app-progress-tone);
        }

        .dark .app-progress-dot.is-current {
            background: var(--gray-900);
            color: var(--app-progress-tone);
        }

        .app-progress-dot.is-skipped {
            border-style: dashed;
            color: var(--gray-400);
        }

        .app-progress-step-label {
            margin-top: 0.45rem;
            font-size: 0.72rem;
            font-weight: 500;
            line-height: 1.2;
            color: var(--gray-500);
        }

        .dark .app-progress-step-label {
            color: var(--gray-400);
        }

        .app-progress-step-label.is-current {
            font-weight: 700;
            color: var(--gray-950);
        }

        .dark .app-progress-step-label.is-current {
            color: var(--gray-50);
        }

        .app-progress-step-label.is-skipped {
            color: var(--gray-400);
            text-decoration: line-through;
        }
    </style>
@endonce

<div class="app-progress" style="--app-progress-tone: {{ $tone }};">
    <div class="app-progress-header">
        <div>
            <div class="app-progress-label">{{ $label }}</div>
            <div class="app-progress-description">{{ $description }}</div>
        </div>

        @if ($stamp !== null)
            <div class="app-progress-stamp">{{ $stamp['label'] }}</div>
        @endif
    </div>

    <div class="app-progress-steps">
        @foreach ($steps as $step)
            @php
                $state = $step['state'];
                $isComplete = $state === 'complete';
                $isCurrent = $state === 'current';
                $isSkipped = $state === 'skipped';
            @endphp

            <div class="app-progress-step">
                @unless ($loop->last)
                    <div class="app-progress-connector @if ($isComplete) is-complete @endif"></div>
                @endunless

                <div class="app-progress-dot @if ($isComplete) is-complete @elseif ($isCurrent) is-current @elseif ($isSkipped) is-skipped @endif">
                    {{ $isComplete ? '✓' : ($isSkipped ? '–' : $loop->iteration) }}
                </div>

                <div class="app-progress-step-label @if ($isCurrent) is-current @elseif ($isSkipped) is-skipped @endif">
                    {{ $step['label'] }}
                </div>
            </div>
        @endforeach
    </div>
</div>
