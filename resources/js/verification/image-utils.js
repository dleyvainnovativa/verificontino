/*
 * Small framework-free image helpers shared by the CV modules: normalize a
 * Blob / canvas / <img> into a canvas (optionally downscaled) and back to a
 * JPEG Blob. No OpenCV dependency here.
 */

/** Decode a Blob into something drawable (ImageBitmap, or <img> fallback). */
async function blobToDrawable(blob) {
  if (typeof createImageBitmap === 'function') {
    try { return await createImageBitmap(blob); } catch { /* fall through */ }
  }
  const url = URL.createObjectURL(blob);
  try {
    return await new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => resolve(img);
      img.onerror = reject;
      img.src = url;
    });
  } finally {
    // Revoke late so the <img> has finished decoding.
    setTimeout(() => URL.revokeObjectURL(url), 10000);
  }
}

/**
 * Draw `source` onto a canvas. `maxW` (if > 0) downscales so the width never
 * exceeds it — used to analyze at a stable size. A canvas small enough is
 * returned as-is.
 */
export async function toCanvas(source, maxW = 0) {
  let drawable;
  let sw;
  let sh;

  if (source instanceof HTMLCanvasElement) {
    if (!maxW || source.width <= maxW) return source;
    drawable = source; sw = source.width; sh = source.height;
  } else if (typeof HTMLImageElement !== 'undefined' && source instanceof HTMLImageElement) {
    drawable = source; sw = source.naturalWidth || source.width; sh = source.naturalHeight || source.height;
  } else if (source instanceof Blob) {
    drawable = await blobToDrawable(source);
    sw = drawable.width || drawable.naturalWidth;
    sh = drawable.height || drawable.naturalHeight;
  } else {
    throw new Error('toCanvas: unsupported source');
  }

  const scale = maxW ? Math.min(1, maxW / sw) : 1;
  const w = Math.max(1, Math.round(sw * scale));
  const h = Math.max(1, Math.round(sh * scale));

  const canvas = document.createElement('canvas');
  canvas.width = w;
  canvas.height = h;
  canvas.getContext('2d', { willReadFrequently: true }).drawImage(drawable, 0, 0, w, h);

  if (drawable.close) drawable.close(); // release an ImageBitmap
  return canvas;
}

/** Canvas → JPEG Blob. */
export function canvasToBlob(canvas, quality = 0.92) {
  return new Promise((resolve) => canvas.toBlob((b) => resolve(b), 'image/jpeg', quality));
}

/** Any source → JPEG Blob (passthrough when already a Blob). */
export async function toBlob(source, quality = 0.92) {
  if (source instanceof Blob) return source;
  return canvasToBlob(await toCanvas(source), quality);
}
