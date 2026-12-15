<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Entrar · Gateway</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{
            --navy:#15294d; --navy-700:#0f1f3d; --blue:#1f6fe0;
            --bg:#f6f8fb; --surface:#fff; --border:#e8ecf2;
            --text:#1a2230; --muted:#6a7382; --faint:#9aa3b2; --danger:#c23b36;
        }
        *{box-sizing:border-box}
        body{
            margin:0;min-height:100vh;min-height:100dvh;
            font-family:"Inter",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
            color:var(--text);background:var(--bg);
            -webkit-font-smoothing:antialiased;
        }
        .wrap{display:grid;grid-template-columns:1fr 1fr;min-height:100vh;min-height:100dvh}

        /* Left brand panel (desktop only) */
        .aside{
            position:relative;overflow:hidden;
            background:linear-gradient(160deg,#1b335e 0%,#15294d 55%,#0f1f3d 100%);
            color:#fff;padding:56px 56px;display:flex;flex-direction:column;justify-content:space-between;
        }
        .aside::after{
            content:"";position:absolute;right:-120px;top:-120px;width:420px;height:420px;border-radius:50%;
            background:radial-gradient(circle at center,rgba(31,111,224,.35),transparent 70%);
        }
        .brand{display:inline-flex;align-items:flex-end;gap:2px;font-weight:800;font-size:26px;letter-spacing:-.02em}
        .brand .b1{color:#fff}
        .brand .dot{width:9px;height:9px;border-radius:50%;background:#e0932f;margin:0 2px 4px}
        .brand .b2{color:#7fb0f2;font-style:italic}
        .aside__mid{position:relative;z-index:1;max-width:420px}
        .aside__mid h2{font-size:30px;font-weight:800;line-height:1.15;letter-spacing:-.02em;margin:0 0 14px}
        .aside__mid p{color:#aec3e6;font-size:16px;line-height:1.55;margin:0}
        .aside__list{list-style:none;padding:0;margin:26px 0 0;display:grid;gap:14px}
        .aside__list li{display:flex;align-items:center;gap:12px;color:#d4e0f3;font-size:14.5px}
        .aside__list svg{flex:none;width:20px;height:20px;color:#7fb0f2}
        .aside__foot{position:relative;z-index:1;color:#7f93b8;font-size:12.5px}

        /* Right form panel */
        .main{display:flex;align-items:center;justify-content:center;padding:32px 24px}
        .card{width:100%;max-width:380px}
        .card__brand{display:none;align-items:flex-end;gap:2px;font-weight:800;font-size:24px;letter-spacing:-.02em;margin-bottom:28px}
        .card__brand .b1{color:var(--navy)} .card__brand .dot{width:8px;height:8px;border-radius:50%;background:#e0932f;margin:0 2px 4px} .card__brand .b2{color:var(--blue);font-style:italic}
        h1{font-size:24px;font-weight:800;letter-spacing:-.02em;margin:0 0 6px}
        .sub{color:var(--muted);font-size:15px;margin:0 0 26px}
        label{display:block;font-weight:600;font-size:13px;color:var(--muted);margin-bottom:7px}
        .field{width:100%;padding:13px 14px;border:1.5px solid var(--border);border-radius:11px;font:inherit;font-size:15px;color:var(--text);background:var(--surface);transition:border-color .15s,box-shadow .15s}
        .field::placeholder{color:var(--faint)}
        .field:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 3px rgba(31,111,224,.15)}
        .field+label{margin-top:16px}
        .btn{width:100%;margin-top:22px;padding:14px;border:0;border-radius:12px;background:var(--navy);color:#fff;font:inherit;font-size:16px;font-weight:700;cursor:pointer;box-shadow:0 8px 20px rgba(21,41,77,.22);transition:background .15s,transform .05s}
        .btn:hover{background:var(--navy-700)} .btn:active{transform:translateY(1px)}
        .btn:disabled{opacity:.6;cursor:not-allowed}
        .err{color:var(--danger);font-size:13.5px;font-weight:500;margin-top:12px;min-height:1em}
        .hint{color:var(--faint);font-size:12.5px;margin-top:18px}
        .hint code{background:#eef1f6;padding:1px 6px;border-radius:5px;font-size:12px}

        @media (max-width:860px){
            .wrap{grid-template-columns:1fr}
            .aside{display:none}
            .card__brand{display:inline-flex}
        }
    </style>
</head>
<body>
@php($fake = config('verification.admin.firebase_driver') === 'fake')
<div class="wrap">
    <aside class="aside">
        <div class="brand"><span class="b1">Conti</span><span class="dot"></span><span class="b2">Sign</span></div>
        <div class="aside__mid">
            <h2>Panel de verificación de identidad</h2>
            <p>Administra sesiones, revisa decisiones y gestiona integradores desde un solo lugar.</p>
            <ul class="aside__list">
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/></svg> Validación INE + biometría</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2 5 4-12 2 7h3"/></svg> Decisiones y webhooks en vivo</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M8 4v16"/></svg> Cumplimiento LFPDPPP</li>
            </ul>
        </div>
        <div class="aside__foot">© {{ date('Y') }} ContiSign · Verification Gateway</div>
    </aside>

    <div class="main">
        <div class="card">
            <div class="card__brand"><span class="b1">Conti</span><span class="dot"></span><span class="b2">Sign</span></div>
            <h1>Entrar al panel</h1>
            <p class="sub">Ingresa tu correo para continuar.</p>

            <form id="loginForm" novalidate>
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" class="field" placeholder="tu@correo.com" required autofocus autocomplete="email">
                @unless($fake)
                <label for="password">Contraseña</label>
                <input type="password" id="password" class="field" required autocomplete="current-password">
                @endunless
                <button class="btn" type="submit">Entrar</button>
                <div id="loginError" class="err"></div>
                @if($fake)
                <p class="hint">Modo desarrollo: ingresa un correo de la lista permitida, sin contraseña.</p>
                @endif
            </form>
        </div>
    </div>
</div>

<script type="module">
    const FAKE = @json($fake);
    const sessionUrl = @json(route('admin.session'));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const form = document.getElementById('loginForm');
    const btn = form.querySelector('button[type="submit"]');
    const errEl = document.getElementById('loginError');

    async function postToken(idToken) {
        const res = await fetch(sessionUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ id_token: idToken }),
        });
        if (!res.ok) throw new Error((await res.json().catch(() => ({}))).message || 'No se pudo iniciar sesión');
        window.location.href = (await res.json()).redirect;
    }

    let signIn;
    if (FAKE) {
        signIn = async () => document.getElementById('email').value.trim(); // token == email
    } else {
        const { initializeApp } = await import('https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js');
        const { getAuth, signInWithEmailAndPassword } =
            await import('https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js');
        const app = initializeApp(@json(config('verification.admin.web')));
        const auth = getAuth(app);
        signIn = async () => {
            const cred = await signInWithEmailAndPassword(
                auth,
                document.getElementById('email').value.trim(),
                document.getElementById('password').value,
            );
            return cred.user.getIdToken();
        };
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errEl.textContent = '';
        btn.disabled = true;
        const prev = btn.textContent;
        btn.textContent = 'Entrando…';
        try {
            await postToken(await signIn());
        } catch (err) {
            errEl.textContent = err.message || 'No se pudo iniciar sesión';
            btn.disabled = false;
            btn.textContent = prev;
        }
    });
</script>
</body>
</html>
