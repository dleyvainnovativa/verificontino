<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#eef1f6">
    <title>Verificación de identidad</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&family=JetBrains+Mono&display=swap" rel="stylesheet">

    @vite(['resources/css/theme.css', 'resources/js/verification/flow.js'])
</head>
<body class="vg-body">
    <div class="vg-shell">
        <main class="vg-card" aria-live="polite">

            {{-- Fixed header — brand + progress; condenses on scroll --}}
            <header class="vg-top">
                <div class="vg-brand">
                    {{-- Replace .vg-logo contents with <img src="…" alt="ContiSign"> to drop in the real logo --}}
                    <span class="vg-logo" role="img" aria-label="ContiSign">
                        <span class="vg-logo__conti">Verifi</span><span class="vg-logo__dot"></span><span class="vg-logo__sign">Contino</span>
                    </span>
                </div>
                <div class="vg-steps" aria-hidden="true">
                    <span class="vg-steps__dot"></span>
                    <span class="vg-steps__dot"></span>
                    <span class="vg-steps__dot"></span>
                    <span class="vg-steps__dot"></span>
                    <span class="vg-steps__dot"></span>
                </div>
            </header>

            <div class="vg-screens">

                {{-- 1 · Consent ------------------------------------------ --}}
                <section id="screenConsent" class="vg-screen">
                    <div class="vg-screen__scroll">
                        <h1 class="vg-title">Confirma tu <em>identidad</em></h1>
                        <p class="vg-subtitle">Verificaremos tu identidad validando tu credencial para votar (INE) junto con una sencilla prueba de vida en video.</p>
                        <div class="vg-info">
                            <div class="vg-info__row">
                                <span class="vg-info__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2.5"/><circle cx="8" cy="12" r="2.3"/><path d="M13 10h5M13 13.5h5"/></svg></span>
                                <span class="vg-info__text">Ten tu INE original a la mano</span>
                            </div>
                            <div class="vg-info__row">
                                <span class="vg-info__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8.5A2.5 2.5 0 0 1 5.5 6h1.2l1-1.6A1 1 0 0 1 8.6 4h6.8a1 1 0 0 1 .85.4l1 1.6h1.3A2.5 2.5 0 0 1 21 8.5v8A2.5 2.5 0 0 1 18.5 19h-13A2.5 2.5 0 0 1 3 16.5z"/><circle cx="12" cy="12.5" r="3.4"/></svg></span>
                                <span class="vg-info__text">Da permiso para usar la cámara cuando te lo pida</span>
                            </div>
                        </div>
                        <div class="vg-consent">
                            <div class="vg-check">
                                <input type="checkbox" id="vgConsentCheck">
                                <label for="vgConsentCheck">Acepto los <a href="#" class="vg-link">Términos y Condiciones</a> y el <a href="#" class="vg-link">Aviso de Privacidad</a>, y el tratamiento de mis datos biométricos para esta verificación conforme a la LFPDPPP.</label>
                            </div>
                        </div>
                    </div>
                    <footer class="vg-screen__foot">
                        <button id="vgConsentBtn" class="vg-btn vg-btn--primary" disabled>Iniciar validación</button>
                    </footer>
                </section>

                {{-- 2 · Capture (selfie / INE front / INE back) ---------- --}}
                <section id="screenCapture" class="vg-screen vg-hidden">
                    <div class="vg-screen__scroll">
                        <span class="vg-badge" id="vgCaptureBadge">Paso 1 de 4</span>
                        <h1 class="vg-title" id="vgCaptureTitle">Tómate una selfie</h1>
                        <p class="vg-subtitle" id="vgCaptureSubtitle">Mira de frente a la cámara.</p>

                        <div id="vgCameraWrap" class="vg-camera vg-camera--selfie">
                            <video id="vgVideo" playsinline muted></video>
                            <div class="vg-camera__pill" id="vgCameraPill">Acerca la credencial</div>
                            <div class="vg-camera__frame"></div>
                            <div class="vg-scan"><span id="vgScanMeter"></span></div>
                            <div class="vg-camera__hint" id="vgCaptureHint">Centra tu rostro en el marco</div>
                        </div>
                        <p class="vg-note">La foto se toma sola al alinear. También puedes tocar <b>Capturar</b>.</p>
                    </div>
                    <footer class="vg-screen__foot">
                        <button id="vgCaptureBtn" class="vg-btn vg-btn--primary">Capturar</button>
                    </footer>
                </section>

                {{-- 3 · Review (confirm / repeat) ------------------------ --}}
                <section id="screenReview" class="vg-screen vg-hidden">
                    <div class="vg-screen__scroll">
                        <span class="vg-badge" id="vgReviewBadge">Revisión</span>
                        <h1 class="vg-title" id="vgReviewTitle">¿Se ve <em>clara y legible</em>?</h1>
                        <div class="vg-warn" role="note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3L2 20h20z"/><path d="M12 9v5M12 17h.01"/></svg>
                            <span id="vgReviewTip">Revisa que no haya brillos, sombras ni dedos tapando la credencial.</span>
                        </div>
                        <img id="vgReviewImg" class="vg-review__img" alt="Captura">
                    </div>
                    <footer class="vg-screen__foot">
                        <button id="vgReviewOkBtn" class="vg-btn vg-btn--primary">Sí, se ve bien — continuar</button>
                        <button id="vgReviewCropBtn" class="vg-btn vg-btn--ghost vg-hidden">✂ Ajustar recorte</button>
                        <button id="vgReviewRetryBtn" class="vg-btn vg-btn--ghost">↺ No, repetir captura</button>
                    </footer>
                </section>

                {{-- 4 · Liveness --------------------------------------- --}}
                <section id="screenLiveness" class="vg-screen vg-hidden">
                    <div class="vg-screen__scroll">
                        <span class="vg-badge">Paso 4 de 4</span>
                        <h1 class="vg-title">Verificación de <em>rostro</em></h1>
                        <p class="vg-subtitle">Prueba de vida biométrica para confirmar tu identidad.</p>

                        {{-- Active instruction cue — above the oval so it is never clipped --}}
                        <div class="vg-live-cue vg-hidden" id="vgLivenessCue" role="status" aria-live="assertive">
                            <span class="vg-live-cue__icon" id="vgLivenessIcon"></span>
                            <div class="vg-live-cue__body">
                                <span class="vg-live-cue__step" id="vgLivenessStep"></span>
                                <span class="vg-live-cue__text" id="vgLivenessPrompt"></span>
                            </div>
                        </div>

                        <div class="vg-oval">
                            <div class="vg-oval__placeholder" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/></svg>
                            </div>
                            <video id="vgVideoLive" playsinline muted></video>
                        </div>

                        <div class="vg-live-progress vg-hidden" id="vgLivenessProgress"><span id="vgLivenessMeter"></span></div>
                        <p class="vg-note" id="vgLivenessNote">Te pediremos unos movimientos sencillos. Mantén el rostro dentro del óvalo.</p>

                        <div class="vg-info">
                            <div class="vg-info__row vg-info__row--plain"><span class="vg-info__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4"/></svg></span><span class="vg-info__text"><b>Sube el brillo</b> <span>de tu pantalla al máximo</span></span></div>
                            <div class="vg-info__row vg-info__row--plain"><span class="vg-info__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.6 3.9L17.5 8l-3.9 1.6L12 13.5l-1.6-3.9L6.5 8l3.9-1.1z"/><path d="M18 14l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z"/></svg></span><span class="vg-info__text"><span>Tu pantalla emitirá destellos de colores:</span> <b>deben reflejarse en tu cara</b></span></div>
                            <div class="vg-info__row vg-info__row--plain"><span class="vg-info__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-4 10.5c.6.6 1 1.4 1 2.2V16h6v-.3c0-.8.4-1.6 1-2.2A6 6 0 0 0 12 3z"/></svg></span><span class="vg-info__text"><span>Ponte en un lugar bien iluminado, de frente a la luz</span></span></div>
                            <div class="vg-info__row vg-info__row--plain"><span class="vg-info__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="15" r="3"/><circle cx="18" cy="15" r="3"/><path d="M9 14c1-2 5-2 6 0"/></svg></span><span class="vg-info__text"><span>Retírate lentes, gorra o cubrebocas</span></span></div>
                        </div>
                        <div class="vg-warn" role="note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3L2 20h20z"/><path d="M12 9v5M12 17h.01"/></svg>
                            <span><b>Fotosensibilidad:</b> esta prueba usa destellos de colores.</span>
                        </div>
                    </div>
                    <footer class="vg-screen__foot">
                        <button id="vgLivenessStartBtn" class="vg-btn vg-btn--primary">Iniciar prueba de vida</button>
                    </footer>
                </section>

                {{-- 5 · Processing ------------------------------------- --}}
                <section id="screenProcessing" class="vg-screen vg-hidden">
                    <div class="vg-screen__scroll vg-screen__scroll--center">
                        <div class="vg-center">
                            <div class="vg-spinner" role="status" aria-label="Procesando"></div>
                            <h1 class="vg-title">Procesando verificación…</h1>
                            <p class="vg-subtitle">Procesando tus datos en segundo plano. Por favor, no cierres esta ventana.</p>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>

    <script>
        window.VG_FLOW = {
            sessionId: @json($session->id),
            mediaUrl: @json(route('verification.media', $session)),
            completeUrl: @json(route('verification.complete', $session)),
            statusUrl: @json(route('verification.status', $session)),
            livenessPhrase: @json($session->metadata['liveness']['phrase']['text'] ?? null),
        };
    </script>
</body>
</html>
