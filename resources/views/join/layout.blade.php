<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Sparkhouse: thrift finder</title>
    <style>
        :root { --bg: #f7f5f2; --card: #fff; --ink: #1c1917; --muted: #78716c; --line: rgb(120 113 108 / .22); --accent: #1d6b52; --accent-ink: #fff; --soft: rgb(29 107 82 / .08); }
        @media (prefers-color-scheme: dark) { :root { --bg: #151311; --card: #1f1c19; --ink: #f5f5f4; --muted: #a8a29e; --line: rgb(214 211 209 / .15); --accent: #4fae8a; --accent-ink: #0c0a09; --soft: rgb(79 174 138 / .12); } }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink); font: 16px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, sans-serif; -webkit-text-size-adjust: 100%; }
        main { max-width: 480px; margin: 0 auto; padding: calc(1.5rem + env(safe-area-inset-top)) 16px 2rem; display: grid; gap: 1rem; }
        h1 { font-size: 1.6rem; line-height: 1.2; margin: 0; }
        p { margin: 0; } .muted { color: var(--muted); }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: .9rem; padding: 1rem; }
        form { display: grid; gap: .75rem; }
        label { display: grid; gap: .25rem; font-size: .9rem; font-weight: 600; }
        input { font: inherit; font-size: 16px; width: 100%; padding: .65rem .75rem; border-radius: .6rem; border: 1px solid var(--line); background: var(--bg); color: var(--ink); }
        button { font: inherit; font-weight: 700; padding: .75rem; border: 0; border-radius: 999px; background: var(--accent); color: var(--accent-ink); }
        .err { color: #b42318; font-size: .85rem; font-weight: 600; }
        .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
        ul { margin: 0; padding-left: 1.2rem; } a { color: var(--accent); }
    </style>
</head>
<body><main>@yield('body')</main></body>
</html>
