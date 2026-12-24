/*
 * Hosted verification flow — orchestrates the steps and talks to the gateway
 * endpoints. Entry point for the flow page.
 *
 *   consent → [capture → review]×(selfie, INE front, INE back) → liveness → processing → redirect
 *
 * Each capture step auto-snaps when the subject is aligned and held steady
 * (face for the selfie, card edges for the INE), with a manual button as
 * fallback, then a confirm/repeat review before uploading.
 *
 * Config is injected by the Blade view as window.VG_FLOW:
 *   { sessionId, mediaUrl, completeUrl, statusUrl }
 */
import { http, toast, loading } from '../app.js';
import { Camera } from './camera.js';
import { Liveness } from './liveness.js';
import { FaceAligner } from './face-aligner.js';
import { DocumentScanner } from './document-scanner.js';
import { preloadOpenCV } from './opencv-loader.js';
import { assessQuality } from './image-quality.js';
import { autoCrop } from './document-cropper.js';
import { openManualCrop } from './manual-cropper.js';

const cfg = window.VG_FLOW;

const captureSteps = [
  {
    type: 'selfie', badge: 'Paso 1 de 4', frame: 'selfie', facing: 'user', detector: 'face',
    titleHtml: 'Tómate una <em>selfie</em>', subtitle: 'Mira de frente a la cámara, con buena luz.',
    hint: 'Centra tu rostro en el marco', holdHint: '¡Perfecto! No te muevas…',
    review: { titleHtml: '¿Se ve bien tu <em>selfie</em>?', tip: 'Tu rostro debe verse completo, de frente y sin sombras.' },
  },
  {
    type: 'ine_front', badge: 'Paso 2 de 4', frame: 'id', facing: 'environment', detector: 'document',
    titleHtml: 'Captura el <em>frente</em>', subtitle: 'El lado con tu foto y tus datos.',
    hint: 'Acerca tu credencial hasta llenar el recuadro', holdHint: '¡Perfecto! Mantén firme…',
    review: { titleHtml: '¿Se ve <em>clara y legible</em>?', tip: 'Revisa que no haya brillos, sombras ni dedos tapando la credencial.' },
  },
  {
    type: 'ine_back', badge: 'Paso 3 de 4', frame: 'id', facing: 'environment', detector: 'document',
    titleHtml: 'Ahora el <em>reverso</em>', subtitle: 'El lado de los códigos QR y la firma.',
    hint: 'Evita reflejos sobre los códigos', holdHint: '¡Perfecto! Mantén firme…',
    review: { titleHtml: '¿Se ve <em>clara y legible</em>?', tip: 'Confirma que el código y la firma se lean perfectamente.' },
  },
];
const TOTAL = captureSteps.length + 2; // + liveness + processing

const $ = (id) => document.getElementById(id);

function showScreen(id) {
  document.querySelectorAll('.vg-screen').forEach((el) => el.classList.add('vg-hidden'));
  const el = $(id);
  el?.classList.remove('vg-hidden');
  // reset scroll + compact state on each screen change
  const scroll = el?.querySelector('.vg-screen__scroll');
  if (scroll) scroll.scrollTop = 0;
  document.querySelector('.vg-card')?.classList.remove('is-compact');
}

function setProgress(index) {
  document.querySelectorAll('.vg-steps__dot').forEach((dot, i) => {
    dot.classList.toggle('vg-steps__dot--done', i < index);
    dot.classList.toggle('vg-steps__dot--active', i === index);
  });
}

let camera, detector, cur, currentIndex, capturing = false, reviewUrl = null, reviewBlob = null;

/* --- Consent ------------------------------------------------------------ */
function startConsent() {
  showScreen('screenConsent');
  setProgress(0);
  const check = $('vgConsentCheck');
  const btn = $('vgConsentBtn');
  btn.disabled = !check.checked;
  check.addEventListener('change', () => { btn.disabled = !check.checked; });
  btn.addEventListener('click', () => runCapture(0), { once: true });
}

/* --- Photo capture ------------------------------------------------------ */
// Global kill-switch for the OpenCV features (#2 crop, #5 blur). Set
// window.VG_DISABLE_CV = true to fall back to the plain capture flow — handy
// for isolating performance issues on a device.
const cvEnabled = () => !window.VG_DISABLE_CV;

async function runCapture(index) {
  currentIndex = index;
  cur = captureSteps[index];
  // OpenCV.js compiles a ~10 MB WASM module on the main thread, which stalls
  // the live camera (black preview). Keep it OFF by default: auto-crop (#2)
  // then no-ops and the blur check (#5) uses its canvas fallback — the flow
  // stays smooth. Opt in with window.VG_ENABLE_OPENCV once OpenCV is moved to
  // a Web Worker (off the main thread).
  if (cur.detector === 'document' && cvEnabled() && window.VG_ENABLE_OPENCV) {
    preloadOpenCV();
  }
  setProgress(index);
  showScreen('screenCapture');

  $('vgCaptureBadge').textContent = cur.badge;
  $('vgCaptureTitle').innerHTML = cur.titleHtml;
  $('vgCaptureSubtitle').textContent = cur.subtitle;
  $('vgCameraWrap').className = 'vg-camera vg-camera--' + cur.frame;
  resetScan();

  // Wire the manual button BEFORE starting the camera so it is never left dead.
  $('vgCaptureBtn').onclick = () => doCapture();

  camera = new Camera($('vgVideo'));
  try {
    await camera.start({ facingMode: cur.facing });
  } catch (e) {
    console.error('Camera error', e);
    toast.error('No se pudo acceder a la cámara. Revisa los permisos.');
    return;
  }

  startDetector(cur);
}

function startDetector(step) {
  const hooks = {
    onState: (s) => setScanState(s),
    onProgress: (p) => setScanMeter(p),
    onReady: () => doCapture(),
    onUnavailable: () => setScanMeter(0), // auto-capture off; manual still works
  };
  detector = step.detector === 'face'
    ? new FaceAligner($('vgVideo'), hooks)
    : new DocumentScanner($('vgVideo'), hooks);
  detector.start().catch(() => {});
}

async function doCapture() {
  if (capturing) return;
  capturing = true;
  try { detector?.stop(); } catch {}
  const btn = $('vgCaptureBtn');
  loading.start(btn, 'Capturando…');
  let blob = null;
  try { blob = await camera.capture(); } catch (e) { console.error('Capture error', e); }

  if (!blob || !blob.size) {
    loading.stop(btn);
    capturing = false;
    toast.error('La cámara aún no está lista. Intenta de nuevo.');
    startDetector(cur); // camera is still running — keep auto-capture alive
    return;
  }

  // Post-process: auto-crop INE cards, then check sharpness. Everything here
  // fails open — on any error we fall back to the raw capture and today's flow.
  let processed = blob;
  let quality = null;
  btn.textContent = 'Procesando…';
  try {
    if (cvEnabled()) {
      if (cur.detector === 'document') {
        const res = await autoCrop(blob);
        if (res && res.blob) processed = res.blob;
      }
      quality = await assessQuality(processed);
    }
  } catch (e) {
    console.warn('Post-process skipped', e);
  }
  loading.stop(btn);
  capturing = false;

  camera.stop();
  showReview(currentIndex, processed, quality);
}

/* --- Review (confirm / repeat) ------------------------------------------ */
function setReviewImage(blob, step) {
  if (reviewUrl) URL.revokeObjectURL(reviewUrl);
  reviewUrl = URL.createObjectURL(blob);
  const img = $('vgReviewImg');
  img.src = reviewUrl;
  img.classList.toggle('vg-review__img--selfie', step.frame === 'selfie');
}

function showReview(index, blob, quality = null) {
  const step = captureSteps[index];
  reviewBlob = blob;
  setReviewImage(blob, step);
  $('vgReviewBadge').textContent = step.badge;
  $('vgReviewTitle').innerHTML = step.review.titleHtml;
  $('vgReviewTip').textContent = step.review.tip;

  applyQualityWarning(quality);

  setProgress(index);
  showScreen('screenReview');

  // OK uploads whatever the current review blob is (raw, auto-cropped, or
  // manually cropped), so manual crop just has to update reviewBlob.
  $('vgReviewOkBtn').onclick = () => uploadAndNext(index, reviewBlob);
  $('vgReviewRetryBtn').onclick = () => {
    if (reviewUrl) { URL.revokeObjectURL(reviewUrl); reviewUrl = null; }
    runCapture(index);
  };

  // Manual crop is offered only for the INE steps, not the selfie.
  const cropBtn = $('vgReviewCropBtn');
  if (cropBtn) {
    const canCrop = step.detector === 'document' && cvEnabled();
    cropBtn.classList.toggle('vg-hidden', !canCrop);
    cropBtn.onclick = canCrop ? () => startManualCrop(index) : null;
  }
}

async function startManualCrop(index) {
  const step = captureSteps[index];
  let result = null;
  try {
    result = await openManualCrop(reviewBlob);
  } catch (e) {
    console.warn('Manual crop failed', e);
    toast.error('No se pudo abrir el recorte.');
    return;
  }
  if (!result) return; // cancelled — keep the current image

  reviewBlob = result;
  setReviewImage(result, step);

  let quality = null;
  try { quality = await assessQuality(result); } catch { /* fail open */ }
  applyQualityWarning(quality);
}

/*
 * Show a sharpness / brightness warning on the review screen and hide the
 * generic glare tip while it's up. Non-blocking: the user can still continue,
 * but the retake button is right there. Reuses the existing .vg-warn styling.
 */
function applyQualityWarning(quality) {
  const tipWarn = $('vgReviewTip')?.closest('.vg-warn');
  $('vgQualityWarn')?.remove();

  const bad = !!(quality && (quality.blurry || quality.warn || quality.dark));
  if (tipWarn) tipWarn.classList.toggle('vg-hidden', bad);
  if (!bad) return;

  const msg = quality.dark
    ? 'La imagen se ve muy oscura. Busca mejor luz y vuelve a capturar.'
    : quality.blurry
      ? 'La imagen se ve borrosa y el texto podría no leerse bien. Te recomendamos repetir la captura.'
      : 'La imagen podría verse algo borrosa. Si el texto no se lee claro, repite la captura.';

  const scroll = document.querySelector('#screenReview .vg-screen__scroll');
  const img = $('vgReviewImg');
  if (!scroll || !img) return;

  const el = document.createElement('div');
  el.id = 'vgQualityWarn';
  el.className = 'vg-warn';
  el.setAttribute('role', 'alert');
  el.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3L2 20h20z"/><path d="M12 9v5M12 17h.01"/></svg><span></span>';
  el.querySelector('span').textContent = msg;
  scroll.insertBefore(el, img);
}

async function uploadAndNext(index, blob) {
  const step = captureSteps[index];
  const btn = $('vgReviewOkBtn');
  loading.start(btn, 'Subiendo…');
  try {
    const fd = new FormData();
    fd.append('type', step.type);
    fd.append('file', blob, `${step.type}.jpg`);
    await http.postForm(cfg.mediaUrl, fd);
  } catch (err) {
    toast.error(err.message || 'No se pudo subir la imagen.');
    loading.stop(btn);
    return;
  }
  loading.stop(btn);
  if (reviewUrl) { URL.revokeObjectURL(reviewUrl); reviewUrl = null; }
  index + 1 < captureSteps.length ? runCapture(index + 1) : runLiveness();
}

/* --- Capture overlay helpers -------------------------------------------- */
function resetScan() {
  $('vgCameraWrap').classList.remove('is-aligned');
  setScanMeter(0);
  $('vgCaptureHint').textContent = cur.hint;
  const pill = $('vgCameraPill');
  if (pill) pill.textContent = 'Acerca la credencial';
}
function setScanState(s) {
  const aligned = s === 'aligned';
  $('vgCameraWrap').classList.toggle('is-aligned', aligned);
  $('vgCaptureHint').textContent = aligned ? cur.holdHint : cur.hint;
  const pill = $('vgCameraPill');
  if (pill) pill.textContent = aligned ? '¡Perfecto!' : 'Acerca la credencial';
}
function setScanMeter(p) {
  const m = $('vgScanMeter');
  if (m) m.style.width = `${Math.round(p * 100)}%`;
}

/* --- Liveness ----------------------------------------------------------- */
const ICON = (p) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">${p}</svg>`;
const LIVE_ICONS = {
  turn_right: ICON('<path d="M5 12h13M13 6l6 6-6 6"/>'),
  turn_left:  ICON('<path d="M19 12H6M11 6l-6 6 6 6"/>'),
  look_up:    ICON('<path d="M12 19V6M6 12l6-6 6 6"/>'),
  say_phrase: ICON('<rect x="9" y="2.5" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3.5"/>'),
  default:    ICON('<path d="M20 6 9 17l-5-5"/>'),
};

function runLiveness() {
  setProgress(captureSteps.length);
  showScreen('screenLiveness');

  const cue = $('vgLivenessCue');
  const icon = $('vgLivenessIcon');
  const step = $('vgLivenessStep');
  const prompt = $('vgLivenessPrompt');
  const meter = $('vgLivenessMeter');
  const progress = $('vgLivenessProgress');
  const note = $('vgLivenessNote');
  const startBtn = $('vgLivenessStartBtn');

  startBtn.onclick = async () => {
    startBtn.classList.add('vg-hidden');
    note?.classList.add('vg-hidden');
    cue.classList.remove('vg-hidden');
    progress.classList.remove('vg-hidden');

    const liveness = new Liveness({
      video: $('vgVideoLive'),
      phrase: cfg.livenessPhrase || null,
      onPrompt: ({ key, label, index, total }) => {
        cue.dataset.dir = key || '';
        icon.innerHTML = LIVE_ICONS[key] || LIVE_ICONS.default;
        step.textContent = `Paso ${index + 1} de ${total}`;
        prompt.textContent = label;
      },
      onMeter: (v) => { meter.style.width = `${Math.round(v * 100)}%`; },
    });

    try {
      await liveness.start();
      const { videoBlob, passed, challenges } = await liveness.run();
      liveness.stop();

      cue.dataset.dir = 'done';
      icon.innerHTML = LIVE_ICONS.default;
      step.textContent = '';
      prompt.textContent = 'Procesando…';
      const fd = new FormData();
      fd.append('type', 'liveness_video');
      fd.append('file', videoBlob, 'liveness.webm');
      await http.postForm(cfg.mediaUrl, fd);
      await http.post(cfg.completeUrl, { liveness: { passed, challenges } });

      runProcessing();
    } catch (err) {
      toast.error(err.message || 'No se pudo completar la prueba de vida.');
      startBtn.classList.remove('vg-hidden');
      cue.classList.add('vg-hidden');
      progress.classList.add('vg-hidden');
      note?.classList.remove('vg-hidden');
    }
  };
}

/* --- Processing --------------------------------------------------------- */
function runProcessing() {
  setProgress(TOTAL - 1);
  showScreen('screenProcessing');

  const poll = async () => {
    try {
      const s = await http.get(cfg.statusUrl);
      if (s.done && s.redirect_url) {
        window.location.href = s.redirect_url;
        return;
      }
    } catch { /* keep polling */ }
    setTimeout(poll, 2500);
  };
  poll();
}

/* --- Header shrink on scroll -------------------------------------------- */
document.querySelectorAll('.vg-screen__scroll').forEach((el) => {
  el.addEventListener('scroll', () => {
    document.querySelector('.vg-card')?.classList.toggle('is-compact', el.scrollTop > 20);
  }, { passive: true });
});

if (cfg && cfg.sessionId) {
  startConsent();
}