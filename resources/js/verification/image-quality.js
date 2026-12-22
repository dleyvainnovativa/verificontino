/*
 * Capture quality check (#5). Flags images too blurry — or too dark — to OCR
 * reliably, before they're uploaded, so the user can retake on the spot.
 *
 * Primary measure: variance of the Laplacian (OpenCV) — low variance = few
 * sharp edges = blur. Fallback: a canvas gradient measure when OpenCV isn't
 * available. If neither can run, it fails OPEN (never blocks the user).
 *
 * All thresholds are starting points measured at WORK_W — TUNE them on real
 * device captures (phone cameras and INE print vary a lot).
 */
import { opencvReady } from './opencv-loader.js';
import { toCanvas } from './image-utils.js';

const WORK_W = 1000; // analyze at a fixed width so thresholds stay comparable

// Variance-of-Laplacian thresholds (OpenCV path).
const SHARP_REJECT = 60;  // below → clearly blurry
const SHARP_WARN = 110;   // below → borderline, worth a heads-up
const DARK_MEAN = 50;     // mean luma 0–255 below → too dark to read

// Canvas-fallback thresholds (mean gradient — a different scale).
const GRAD_REJECT = 6;
const GRAD_WARN = 9;

/**
 * @returns {Promise<{ok:boolean, blurry:boolean, warn:boolean, dark:boolean,
 *   score:(number|null), brightness:(number|null), backend:string}>}
 */
export async function assessQuality(source, opts = {}) {
  let canvas;
  try {
    canvas = await toCanvas(source, WORK_W);
  } catch {
    return failOpen('decode');
  }

  // Use OpenCV only if it's already warm — never block a capture to download
  // and compile the ~10 MB WASM on the main thread (that froze "Procesando…").
  try {
    if (opencvReady()) {
      return assessWithOpenCV(window.cv, canvas, opts);
    }
    return assessWithCanvas(canvas);
  } catch {
    try {
      return assessWithCanvas(canvas);
    } catch {
      return failOpen('none');
    }
  }
}

function assessWithOpenCV(cv, canvas, opts) {
  const sharpReject = opts.sharpReject ?? SHARP_REJECT;
  const sharpWarn = opts.sharpWarn ?? SHARP_WARN;
  const darkMean = opts.darkMean ?? DARK_MEAN;

  const src = cv.imread(canvas);
  const gray = new cv.Mat();
  const lap = new cv.Mat();
  const m1 = new cv.Mat();
  const sd1 = new cv.Mat();
  const m2 = new cv.Mat();
  const sd2 = new cv.Mat();
  try {
    cv.cvtColor(src, gray, cv.COLOR_RGBA2GRAY);
    cv.Laplacian(gray, lap, cv.CV_64F);
    cv.meanStdDev(lap, m1, sd1);
    const sd = sd1.doubleAt(0, 0);
    const variance = sd * sd;

    cv.meanStdDev(gray, m2, sd2);
    const brightness = m2.doubleAt(0, 0);

    const blurry = variance < sharpReject;
    const warn = variance < sharpWarn;
    const dark = brightness < darkMean;

    return {
      ok: !blurry && !dark,
      blurry, warn, dark,
      score: variance,
      brightness,
      backend: 'opencv',
    };
  } finally {
    [src, gray, lap, m1, sd1, m2, sd2].forEach((mat) => mat.delete());
  }
}

function assessWithCanvas(canvas) {
  const w = canvas.width;
  const h = canvas.height;
  const data = canvas
    .getContext('2d', { willReadFrequently: true })
    .getImageData(0, 0, w, h).data;

  const n = w * h;
  const luma = new Float32Array(n);
  let sum = 0;
  for (let i = 0, p = 0; i < n; i++, p += 4) {
    const y = 0.299 * data[p] + 0.587 * data[p + 1] + 0.114 * data[p + 2];
    luma[i] = y;
    sum += y;
  }
  const brightness = sum / n;

  let grad = 0;
  let gc = 0;
  for (let row = 0; row < h; row++) {
    const base = row * w;
    for (let x = 1; x < w; x++) {
      grad += Math.abs(luma[base + x] - luma[base + x - 1]);
      gc++;
    }
  }
  const score = gc ? grad / gc : 0;

  const blurry = score < GRAD_REJECT;
  const warn = score < GRAD_WARN;
  const dark = brightness < DARK_MEAN;

  return {
    ok: !blurry && !dark,
    blurry, warn, dark,
    score,
    brightness,
    backend: 'canvas',
  };
}

function failOpen(backend) {
  return { ok: true, blurry: false, warn: false, dark: false, score: null, brightness: null, backend };
}