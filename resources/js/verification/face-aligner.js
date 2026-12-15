/*
 * FaceAligner — auto-capture helper for the selfie step.
 *
 * Reuses MediaPipe (already a dependency for liveness) with the lightweight
 * BlazeFace detector: when a single, centered, well-sized face is held steady
 * for HOLD_MS, it fires onReady() so the flow can auto-snap. Purely an
 * enhancement — if the model fails to load, onUnavailable() is called and the
 * manual capture button keeps working.
 */
import { FaceDetector, FilesetResolver } from '@mediapipe/tasks-vision';

const WASM_BASE = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm';
const MODEL_URL =
  'https://storage.googleapis.com/mediapipe-models/face_detector/blaze_face_short_range/float16/1/blaze_face_short_range.tflite';

const HOLD_MS = 850;        // steady time before auto-capture
const MIN_SCORE = 0.5;
const CENTER_X_TOL = 0.17;  // |cx-0.5| allowed
const CENTER_Y_TOL = 0.19;
const MIN_W = 0.30;         // face width / frame width
const MAX_W = 0.80;

export class FaceAligner {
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
  }

  async start() {
    try {
      const fileset = await FilesetResolver.forVisionTasks(WASM_BASE);
      const opts = {
        baseOptions: { modelAssetPath: MODEL_URL, delegate: 'GPU' },
        runningMode: 'VIDEO',
        minDetectionConfidence: 0.5,
      };
      try {
        this._detector = await FaceDetector.createFromOptions(fileset, opts);
      } catch {
        opts.baseOptions.delegate = 'CPU';
        this._detector = await FaceDetector.createFromOptions(fileset, opts);
      }
    } catch (e) {
      this.onUnavailable(e);
      return false;
    }
    this._running = true;
    this.onState('searching');
    this._tick();
    return true;
  }

  _tick() {
    if (!this._running) return;
    const now = performance.now();
    let aligned = false;

    try {
      if (this.video.readyState >= 2 && this.video.videoWidth) {
        const res = this._detector.detectForVideo(this.video, now);
        aligned = this._isAligned(res?.detections || []);
      }
    } catch { /* keep going; detection is best-effort */ }

    if (aligned) {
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

    this._raf = requestAnimationFrame(() => this._tick());
  }

  _isAligned(detections) {
    if (detections.length !== 1) return false;
    const d = detections[0];
    const score = d.categories?.[0]?.score ?? 1;
    if (score < MIN_SCORE) return false;

    const vw = this.video.videoWidth, vh = this.video.videoHeight;
    const b = d.boundingBox;
    const cx = (b.originX + b.width / 2) / vw;
    const cy = (b.originY + b.height / 2) / vh;
    const wRatio = b.width / vw;

    return (
      Math.abs(cx - 0.5) < CENTER_X_TOL &&
      Math.abs(cy - 0.5) < CENTER_Y_TOL &&
      wRatio > MIN_W && wRatio < MAX_W
    );
  }

  stop() {
    this._running = false;
    cancelAnimationFrame(this._raf);
    try { this._detector?.close(); } catch {}
    this._detector = null;
  }
}
