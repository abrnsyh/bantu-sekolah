<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Pendaftaran Bantuan Sekolah')</title>
    <style>
        body {
            margin: 0;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: #f4f5f7;
            color: #1f2933;
        }

        main {
            max-width: 720px;
            margin: 2rem auto;
            padding: 2rem;
            background: #ffffff;
            border-radius: 8px;
        }

        h1 {
            margin-top: 0;
            font-size: 1.5rem;
        }

        h2 {
            margin-top: 2rem;
            font-size: 1.1rem;
            border-bottom: 1px solid #e4e7eb;
            padding-bottom: 0.5rem;
        }

        label {
            display: block;
            margin-top: 1rem;
            font-weight: 600;
        }

        input,
        select {
            display: block;
            width: 100%;
            box-sizing: border-box;
            margin-top: 0.25rem;
            padding: 0.5rem;
            border: 1px solid #cbd2d9;
            border-radius: 4px;
            font: inherit;
        }

        input[type="file"] {
            border: none;
        }

        .error {
            display: block;
            margin-top: 0.25rem;
            color: #b91c1c;
            font-size: 0.875rem;
        }

        .hint {
            margin: 0.25rem 0 0;
            color: #616e7c;
            font-size: 0.875rem;
        }

        select:disabled {
            background: #e4e7eb;
            color: #616e7c;
            cursor: not-allowed;
        }

        .honeypot {
            position: absolute;
            left: -9999px;
        }

        button {
            margin-top: 2rem;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            background: #1d4ed8;
            color: #ffffff;
            font: inherit;
            cursor: pointer;
        }

        .meta {
            font-size: 1.1rem;
        }
    </style>
    @stack('styles')
</head>
<body>
<main>
    @yield('content')
</main>
</body>
</html>
