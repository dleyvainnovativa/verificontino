/*
 * DocumentScanner — auto-capture helper for the INE steps.
 *
 * Deliberately lightweight: no OpenCV / WASM. It samples the frame on a tiny
 * 180px canvas (a few ms) and auto-snaps when the view is bright, in focus
 * (enough edge detail) and held steady for HOLD_MS — i.e. the user has framed
 * the card in the brackets and stopped moving. Runs on a throttled setTimeout
 * loop so it never blocks tap handling or video rendering.
 *
 * This is a "hold steady and we'll snap" heuristic, not strict rectangle
 * detection. Manual capture always stays as a fallback. Tune the thresholds
 * below on real devices. (If you later need true edge/quad detection, do it in
 * a Web Worker so it can't freeze the UI thread.)
 */
const DETECT_W = 180;        // tiny sampling canvas
const INTERVAL_MS = 180;     // ~5.5 fps
const HOLD_MS = 1200;        // steady time before auto-capture
const MIN_BRIGHT = 45;       // mean luma 0..255 (too dark = not ready)
const MIN_SHARP = 7.5;       // mean gradient (in focus + detail present)
const MAX_DRIFT = 6.5;       // mean frame-to-frame luma diff to count as "still"

export class DocumentScanner {
  /** @param {HTMLVideoElement} video */
  constructor(video, { onState, onProgress, onReady, onUnavailable } = {}) {
    this.video = video;
    this.onState = onState || (() => {});
    this.onProgress = onProgress || (() => {});
    this.onReady = onReady || (() => {});
    this.onUnavailable = onUnavailable || (() => {});
    this._running = false;
    this._okSince = 0;
    this._fired = false;
    this._timer = null;
    this._prev = null;
  }

  async start() {
    try {
      this._canvas = document.createElement('canvas');
      this._ctx = this._canvas.getContext('2d', { willReadFrequently: true });
    } catch (e) {
      this.onUnavailable(e);
      return false;
    }
    this._running = true;
    this.onState('searching');
    this._loop();
    return true;
  }

  _loop() {
    if (!this._running) return;
    let good = false;
    try { good = this._detect(); } catch { /* best-effort */ }

    const now = performance.now();
    if (good) {
      if (!this._okSince) this._okSince = now;
      const held = now - this._okSince;
      this.onState('aligned');
      this.onProgress(Math.min(1, held / HOLD_MS));
      if (held >= HOLD_MS && !this._fired) {
        this._fired = true;
        this._running = false;
        this.onReady();
        return;
      }
    } else {
      this._okSince = 0;
      this.onState('searching');
      this.onProgress(0);
    }
    this._timer = setTimeout(() => this._loop(), INTERVAL_MS);
  }

  /** True when the frame is bright, in focus and steady. */
  _detect() {
    const v = this.video;
    if (v.readyState < 2 || !v.videoWidth) return false;

    const w = DETECT_W;
    const h = Math.max(1, Math.round((v.videoHeight / v.videoWidth) * w));
    this._canvas.width = w; this._canvas.height = h;
    this._ctx.drawImage(v, 0, 0, w, h);
    const data = this._ctx.getImageData(0, 0, w, h).data;

    // Luma grid.
    const n = w * h;
    const luma = new Float32Array(n);
    let sum = 0;
    for (let i = 0, p = 0; i < n; i++, p += 4) {
      const y = 0.299 * data[p] + 0.587 * data[p + 1] + 0.114 * data[p + 2];
      luma[i] = y; sum += y;
    }
    const brightness = sum / n;

    // Sharpness: mean horizontal gradient (focus + edge detail).
    let grad = 0, gc = 0;
    for (let row = 0; row < h; row++) {
      const base = row * w;
      for (let x = 1; x < w; x++) { grad += Math.abs(luma[base + x] - luma[base + x - 1]); gc++; }
    }
    const sharpness = gc ? grad / gc : 0;

    // Stability: mean abs diff vs previous frame.
    let drift = Infinity;
    if (this._prev && this._prev.length === n) {
      let d = 0;
      for (let i = 0; i < n; i++) d += Math.abs(luma[i] - this._prev[i]);
      drift = d / n;
    }
    this._prev = luma;

    const inFocus = brightness >= MIN_BRIGHT && sharpness >= MIN_SHARP;
    const steady = drift <= MAX_DRIFT;
    return inFocus && steady;
  }

  stop() {
    this._running = false;
    clearTimeout(this._timer);
    this._canvas = null; this._ctx = null; this._prev = null;
  }
}
