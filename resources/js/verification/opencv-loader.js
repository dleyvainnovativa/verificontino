/*
 * Lazy OpenCV.js loader. Fetches the WASM build once, on demand, and resolves
 * the global `cv`. Every CV feature (auto-crop, blur detection) goes through
 * here and falls back gracefully if it fails, so the flow never hard-depends
 * on OpenCV being available.
 *
 * ~8–10 MB the first time, then browser-cached. For production you can
 * self-host opencv.js and point window.VG_OPENCV_URL at it (recommended: no
 * third-party dependency at capture time, better privacy).
 */

const DEFAULT_URL = 'https://docs.opencv.org/4.10.0/opencv.js';

let _promise = null;

/** Load OpenCV.js once; resolves with the ready `cv` module. */
export function loadOpenCV({ url, timeoutMs = 45000 } = {}) {
  if (_promise) return _promise;

  const src = url || window.VG_OPENCV_URL || DEFAULT_URL;

  _promise = new Promise((resolve, reject) => {
    if (window.cv && window.cv.Mat) {
      resolve(window.cv);
      return;
    }

    const script = document.createElement('script');
    script.src = src;
    script.async = true;

    const timer = setTimeout(
      () => reject(new Error('OpenCV load timed out')),
      timeoutMs,
    );
    const done = (cv) => { clearTimeout(timer); resolve(cv); };

    script.onload = async () => {
      try {
        let cv = window.cv;
        // Newer builds expose a module factory that returns a promise.
        if (typeof cv === 'function') {
          cv = await cv();
          window.cv = cv;
        }
        if (cv && cv.Mat) { done(cv); return; }
        // WASM still initializing — wait for the runtime callback.
        cv.onRuntimeInitialized = () => done(window.cv);
      } catch (e) {
        clearTimeout(timer);
        reject(e);
      }
    };
    script.onerror = () => {
      clearTimeout(timer);
      reject(new Error('OpenCV failed to load'));
    };

    document.head.appendChild(script);
  }).catch((e) => {
    _promise = null; // let a later call retry
    throw e;
  });

  return _promise;
}

/** Fire-and-forget warm-up; swallows errors. */
export function preloadOpenCV(opts) {
  loadOpenCV(opts).catch(() => {});
}

/** True once `cv` can be used synchronously. */
export function opencvReady() {
  return !!(window.cv && window.cv.Mat);
}
