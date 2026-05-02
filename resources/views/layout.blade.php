<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IMsb Link — @yield('title', 'Jobs')</title>
    <style>
        body { font: 14px/1.45 system-ui, sans-serif; max-width: 980px; margin: 2rem auto; padding: 0 1rem; color: #111; }
        h1, h2 { margin-top: 0; }
        nav a { margin-right: 1rem; }
        table { border-collapse: collapse; width: 100%; margin: 1rem 0; }
        th, td { border-bottom: 1px solid #ddd; padding: .5rem; text-align: left; vertical-align: top; }
        th { background: #f6f6f6; }
        .status { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 12px; }
        .status-draft { background: #eee; }
        .status-exported { background: #cfe; }
        .status-imported { background: #cef; }
        .status-cancelled { background: #fcc; }
        form.inline { display: inline; }
        .alert { padding: .75rem 1rem; background: #efe; border: 1px solid #cdc; border-radius: 4px; margin-bottom: 1rem; }
        .warnings { background: #ffd; border: 1px solid #cc8; padding: .75rem; border-radius: 4px; }
        button, .btn { background: #0a58ca; color: #fff; padding: .4rem .9rem; border: 0; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        button.secondary, .btn.secondary { background: #555; }
        label { display: block; margin: .5rem 0 .25rem; font-weight: 600; }
        input[type=text], select { padding: .4rem; min-width: 280px; }
    </style>
</head>
<body>
    <nav>
        <strong>IMsb Link</strong>
        <a href="{{ route('imsb.index') }}">Jobs</a>
        <a href="{{ route('imsb.create') }}">New export</a>
    </nav>
    <hr>
    @if (session('status'))
        <div class="alert">{{ session('status') }}</div>
    @endif
    @yield('content')
</body>
</html>
