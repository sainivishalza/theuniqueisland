{{-- Standalone error page: no database, no Vite, so it still renders when the rest of the site is down. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · The Unique Island</title>
    <style>
        :root { --navy: #0B1D2A; --teal: #12727F; --sand: #F4EBDD; --gold: #C9A24B; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: var(--sand); color: var(--navy); font-family: Inter, system-ui, -apple-system, 'Segoe UI', sans-serif; padding: 1.5rem; }
        main { max-width: 32rem; text-align: center; }
        .code { font-family: 'Playfair Display', Georgia, serif; font-size: 5rem; font-weight: 700; margin: 0; color: #6E5A29; line-height: 1; }
        h1 { font-family: 'Playfair Display', Georgia, serif; font-size: 1.9rem; margin: 1rem 0 .5rem; }
        .rule { width: 4rem; height: 1px; background: var(--gold); margin: 1.2rem auto; }
        p { line-height: 1.6; margin: 0 0 1.5rem; }
        a.btn { display: inline-flex; align-items: center; min-height: 44px; padding: 0 1.6rem; border-radius: 999px; background: var(--teal); color: #fff; font-weight: 600; text-decoration: none; }
        a.btn:focus-visible { outline: 3px solid var(--gold); outline-offset: 2px; }
        a.btn:hover { background: var(--navy); }
        a.more { display: inline-flex; align-items: center; min-height: 44px; margin-inline-start: 1rem; color: var(--navy); font-weight: 600; text-decoration: underline; text-decoration-color: var(--gold); text-underline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <p class="code" aria-hidden="true">{{ $code }}</p>
        <h1>{{ $title }}</h1>
        <div class="rule"></div>
        <p>{{ $message }}</p>
        <a class="btn" href="/">Back to the home page</a><a class="more" href="/buy">Browse islands for sale</a>
    </main>
</body>
</html>
