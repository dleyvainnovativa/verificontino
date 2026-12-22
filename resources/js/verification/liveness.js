/*
 * Liveness — active challenge-response using MediaPipe FaceLandmarker for head
 * pose plus a microphone energy check for the spoken phrase. Records the whole
 * segment (video + audio) as proof.
 *
 * Challenges run in order: turn right, turn left, look up, say a phrase.
 * This proves presence/effort, not bank-grade anti-spoofing (see the spec).
 *
 * Thresholds below are a sensible starting point — TEST AND TUNE on real
 * devices; head-pose sign can depend on the front camera, so if "right" and
 * "left" feel swapped, flip the comparisons (or set MIRROR).
 */
import { FaceLandmarker, FilesetResolver } from '@mediapipe/tasks-vision';

const WASM_BASE = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.14/wasm';
const MODEL_URL =
  'https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task';

const YAW_THRESHOLD = 16;      // degrees for left/right
const PITCH_THRESHOLD = 14;    // degrees for looking up
const HOLD_FRAMES = 8;         // consecutive qualifying frames to confirm a pose
const AUDIO_RMS_THRESHOLD = 0.06;
const AUDIO_HOLD_MS = 700;     // sustained sound to pass the phrase
const MIRROR = 1;              // set to -1 if right/left come out swapped

/** Extract pitch/yaw (degrees) from a column-major 4x4 transform matrix. */
function euler(m) {
  const R = (r, c) => m[c * 4 + r];
  const sy = Math.hypot(R(0, 0), R(1, 0));
  const pitch = Math.atan2(R(2, 1), R(2, 2)) * 180 / Math.PI;
  const yaw = Math.atan2(-R(2, 0), sy) * 180 / Math.PI;
  return { pitch, yaw: yaw * MIRROR };
}

export class Liveness {
  constructor({ video, onPrompt, onMeter, phrase }) {
    this.video = video;
    this.onPrompt = onPrompt || (() => {});
    this.onMeter = onMeter || (() => {});
    // Server-assigned random phrase (anti-spoofing); falls back to a default.
    const spoken = phrase || 'Confirmo mi identidad';
    this.challenges = [
      { key: 'turn_right', label: 'Gira la cabeza a la derecha', test: (p) => p.yaw >= YAW_THRESHOLD },
      { key: 'turn_left', label: 'Gira la cabeza a la izquierda', test: (p) => p.yaw <= -YAW_THRESHOLD },
      { key: 'look_up', label: 'Levanta la cabeza', test: (p) => p.pitch <= -PITCH_THRESHOLD },
      { key: 'say_phrase', label: `Di en voz alta: "${spoken}"`, audio: true },
    ];
  }

  async start() {
    this.stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
      audio: true,
    });
    this.video.srcObject = this.stream;
    await this.video.play();

    // Audio analyser for the phrase challenge.
    this._audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    const source = this._audioCtx.createMediaStreamSource(this.stream);
    this._analyser = this._audioCtx.createAnalyser();
    this._analyser.fftSize = 2048;
    source.connect(this._analyser);
    this._audioBuf = new Float32Array(this._analyser.fftSize);

    // Face landmarker (GPU, falling back to CPU).
    const fileset = await FilesetResolver.forVisionTasks(WASM_BASE);
    const options = {
      baseOptions: { modelAssetPath: MODEL_URL, delegate: 'GPU' },
      runningMode: 'VIDEO',
      numFaces: 1,
      outputFacialTransformationMatrixes: true,
    };
    try {
      this._landmarker = await FaceLandmarker.createFromOptions(fileset, options);
    } catch {
      options.baseOptions.delegate = 'CPU';
      this._landmarker = await FaceLandmarker.createFromOptions(fileset, options);
    }

    // Recorder for the proof video.
    this._chunks = [];
    const mimeType = ['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm']
      .find((t) => MediaRecorder.isTypeSupported(t)) || '';
    this._recorder = new MediaRecorder(this.stream, mimeType ? { mimeType } : undefined);
    this._recorder.ondataavailable = (e) => { if (e.data.size) this._chunks.push(e.data); };

    this._running = true;
    this._tick();
  }

  /** Run the challenges in order; resolves with { videoBlob, passed, challenges }. */
  async run() {
    this._recorder.start();
    const done = [];
    for (let i = 0; i < this.challenges.length; i++) {
      const ch = this.challenges[i];
      this.onPrompt({ key: ch.key, label: ch.label, index: i, total: this.challenges.length });
      this.onMeter(0);
      await this._awaitChallenge(ch);
      done.push(ch.key);
    }
    const videoBlob = await this._stopRecording();
    this._running = false;
    cancelAnimationFrame(this._raf);
    return { videoBlob, passed: true, challenges: done };
  }

  _awaitChallenge(ch) {
    return new Promise((resolve) => {
      this._active = { ch, holds: 0, audioMs: 0, lastTs: 0, resolve };
    });
  }

  _tick() {
    if (!this._running) return;
    const ts = performance.now();
    const a = this._active;

    if (a && a.ch.audio) {
      const rms = this._audioRms();
      a.audioMs += rms >= AUDIO_RMS_THRESHOLD ? ts - (a.lastTs || ts) : 0;
      a.lastTs = ts;
      this.onMeter(Math.min(1, a.audioMs / AUDIO_HOLD_MS));
      if (a.audioMs >= AUDIO_HOLD_MS) this._resolveActive();
    } else {
      const res = this._landmarker.detectForVideo(this.video, ts);
      const mats = res.facialTransformationMatrixes;
      if (a && mats && mats.length) {
        const pose = euler(mats[0].data);
        a.holds = a.ch.test(pose) ? a.holds + 1 : 0;
        this.onMeter(Math.min(1, a.holds / HOLD_FRAMES));
        if (a.holds >= HOLD_FRAMES) this._resolveActive();
      }
    }

    this._raf = requestAnimationFrame(() => this._tick());
  }

  _resolveActive() {
    const a = this._active;
    this._active = null;
    this.onMeter(1);
    a.resolve();
  }

  _audioRms() {
    this._analyser.getFloatTimeDomainData(this._audioBuf);
    let sum = 0;
    for (let i = 0; i < this._audioBuf.length; i++) sum += this._audioBuf[i] * this._audioBuf[i];
    return Math.sqrt(sum / this._audioBuf.length);
  }

  _stopRecording() {
    return new Promise((resolve) => {
      this._recorder.onstop = () =>
        resolve(new Blob(this._chunks, { type: this._recorder.mimeType || 'video/webm' }));
      this._recorder.stop();
    });
  }

  stop() {
    this._running = false;
    cancelAnimationFrame(this._raf);
    try { this._recorder?.state === 'recording' && this._recorder.stop(); } catch {}
    this.stream?.getTracks().forEach((t) => t.stop());
    this._audioCtx?.close();
    this._landmarker?.close();
  }
}
