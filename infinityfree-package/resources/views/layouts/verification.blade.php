<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Email Verification') | U-SMART DSS</title>
    <style>
        :root{--green:#176b3a;--deep:#104b2b;--pale:#eaf3ed;--ink:#1c2b21;--muted:#637269;--line:#d6e0d8}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;background:#f0f2f5;color:var(--ink);font:15px Poppins,Arial,Helvetica,sans-serif;display:grid;place-items:center;padding:24px}
        .shell{width:min(100%,560px)}.brand{display:flex;justify-content:center;align-items:center;gap:14px;margin-bottom:22px}.brand img{width:66px;height:76px;object-fit:contain}.brand small{display:block;color:var(--muted);font-size:10px;font-weight:800;letter-spacing:.12em}.brand b{color:var(--green);font-size:23px;letter-spacing:-.5px}
        .card{background:#fff;padding:clamp(24px,6vw,44px);border:1px solid #e4eae5;border-radius:18px;box-shadow:0 12px 38px #173b2415;text-align:center}.icon{width:70px;height:70px;margin:0 auto 18px;border-radius:50%;display:grid;place-items:center;background:var(--pale);color:var(--green)}.icon svg{width:34px;height:34px}.icon.success{background:#e8f6ed}.icon.error{background:#fff0ef;color:#a83c34}h1{margin:0 0 12px;font-size:clamp(24px,5vw,30px);letter-spacing:-.5px}p{color:var(--muted);line-height:1.7;margin:0 0 16px}.email{display:block;overflow-wrap:anywhere;color:var(--deep);font-weight:700;margin:18px 0 24px}.notice{padding:12px 14px;border-radius:9px;background:#e7f5eb;color:#155b32;margin-bottom:18px;text-align:left}.notice.error{background:#fff0f0;color:#a52626}
        .actions{display:grid;gap:11px;margin-top:24px}.button{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:11px 18px;border:0;border-radius:9px;background:var(--green);color:#fff;text-decoration:none;font-family:inherit;font-size:15px;font-weight:700;cursor:pointer}.button:hover{background:var(--deep)}.button.secondary{background:#edf3ef;color:var(--deep)}.button.secondary:hover{background:#dfeae2}.fine{font-size:12px;margin:20px 0 0}@media(max-width:420px){body{padding:16px}.brand b{font-size:19px}.brand img{width:54px;height:64px}}
    </style>
</head>
<body>
    <main class="shell">
        <header class="brand"><img src="{{ asset('images/qsu-logo.webp') }}" alt="Quirino State University seal"><div><small>QUIRINO STATE UNIVERSITY</small><b>U-SMART DSS</b></div></header>
        <section class="card">@yield('content')</section>
    </main>
</body>
</html>
