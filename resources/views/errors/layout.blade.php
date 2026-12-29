{{-- Standalone on purpose: error pages must render without database, theme or built assets. --}}
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title')</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; background: #F4F7F6; color: #334155; font: 16px/1.5 system-ui, sans-serif; }
        main { max-width: 28rem; background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; padding: 1.5rem; }
        h1 { margin: 0 0 .5rem; font-size: 1.25rem; color: #0f172a; }
        a { display: inline-block; margin-top: 1rem; padding: .6rem 1.2rem; border-radius: .75rem; background: #3D5E50; color: #fff; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Zur Startseite</a>
    </main>
</body>
</html>
