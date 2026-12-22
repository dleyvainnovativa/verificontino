/*
 * INE auto-crop (#2). Finds the credential's four corners in the captured
 * frame (OpenCV contour detection) and perspective-warps it to a clean,
 * deskewed rectangle — smaller uploads and much better OCR.
 *
 * Deliberately CONSERVATIVE: if OpenCV isn't available, or a confident
 * 4-corner card can't be found, it returns the ORIGINAL image unchanged
 * (cropped:false). Worst case is exactly today's behavior — nothing breaks.
 *
 * `orderCorners` and `warpToCanvas` are exported for the manual-crop UI
 * (next increment) so both paths share one perspective warp.
 */
import { opencvReady } from './opencv-loader.js';
import { toCanvas, canvasToBlob, toBlob } from './image-utils.js';

const DETECT_W = 900;       // downscale for contour detection (speed)
const MIN_AREA_FRAC = 0.20; // the card must cover at least this much of the frame
// Cap the resolution OpenCV ever processes. Phone photos are 12 MP+; running
// imread/warpPerspective at full res can take seconds and allocate hundreds of
// MB in WASM (heat + freeze + OOM). ~1600px is plenty for OCR.
const PROCESS_W = 1600;

/**
 * @returns {Promise<{blob:Blob, cropped:boolean, quad?:Array, backend:string}>}
 */
export async function autoCrop(source, opts = {}) {
  // Only auto-crop if OpenCV is already warm (preloaded on the INE step).
  // Never block the capture to load the WASM; fall back to the raw frame.
  if (! opencvReady()) {
    return { blob: await toBlob(source), cropped: false, backend: 'not-ready' };
  }
  const cv = window.cv;

  try {
    const canvas = await toCanvas(source, PROCESS_W);
    const quad = detectCardQuad(cv, canvas, opts);
    if (!quad) {
      return { blob: await canvasToBlob(canvas), cropped: false, backend: 'opencv' };
    }
    const out = warpToCanvas(cv, canvas, quad);
    return { blob: await canvasToBlob(out), cropped: true, quad, backend: 'opencv' };
  } catch (e) {
    console.warn('autoCrop failed, keeping original', e);
    return { blob: await toBlob(source), cropped: false, backend: 'error' };
  }
}

/** Largest convex 4-gon covering enough of the frame, in full-res coords. */
function detectCardQuad(cv, canvas, opts = {}) {
  const minAreaFrac = opts.minAreaFrac ?? MIN_AREA_FRAC;

  const full = cv.imread(canvas);
  const fw = full.cols;
  const fh = full.rows;
  const scale = Math.min(1, DETECT_W / fw);

  const work = new cv.Mat();
  const gray = new cv.Mat();
  const blur = new cv.Mat();
  const edges = new cv.Mat();
  const contours = new cv.MatVector();
  const hierarchy = new cv.Mat();

  let quad = null;
  try {
    cv.resize(full, work, new cv.Size(Math.round(fw * scale), Math.round(fh * scale)), 0, 0, cv.INTER_AREA);
    cv.cvtColor(work, gray, cv.COLOR_RGBA2GRAY);
    cv.GaussianBlur(gray, blur, new cv.Size(5, 5), 0);
    cv.Canny(blur, edges, 50, 150);

    // Close small gaps so the card border forms one contour.
    const kernel = cv.getStructuringElement(cv.MORPH_RECT, new cv.Size(5, 5));
    cv.dilate(edges, edges, kernel);
    kernel.delete();

    cv.findContours(edges, contours, hierarchy, cv.RETR_LIST, cv.CHAIN_APPROX_SIMPLE);

    const frameArea = work.cols * work.rows;
    let bestArea = 0;
    for (let i = 0; i < contours.size(); i++) {
      const c = contours.get(i);
      const peri = cv.arcLength(c, true);
      const approx = new cv.Mat();
      cv.approxPolyDP(c, approx, 0.02 * peri, true);
      const area = Math.abs(cv.contourArea(approx));
      if (
        approx.rows === 4 &&
        cv.isContourConvex(approx) &&
        area >= minAreaFrac * frameArea &&
        area > bestArea
      ) {
        bestArea = area;
        quad = matToQuad(approx);
      }
      approx.delete();
      c.delete();
    }
  } finally {
    [full, work, gray, blur, edges, hierarchy].forEach((m) => m.delete());
    contours.delete();
  }

  if (!quad) return null;
  const inv = 1 / scale; // back to full-resolution coordinates
  return quad.map((p) => ({ x: p.x * inv, y: p.y * inv }));
}

function matToQuad(approx) {
  const d = approx.data32S;
  return [
    { x: d[0], y: d[1] },
    { x: d[2], y: d[3] },
    { x: d[4], y: d[5] },
    { x: d[6], y: d[7] },
  ];
}

/** Order 4 points as [top-left, top-right, bottom-right, bottom-left]. */
export function orderCorners(pts) {
  const bySum = [...pts].sort((a, b) => (a.x + a.y) - (b.x + b.y));
  const byDiff = [...pts].sort((a, b) => (a.y - a.x) - (b.y - b.x));
  return [bySum[0], byDiff[0], bySum[3], byDiff[3]]; // tl, tr, br, bl
}

const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);

/** Perspective-warp `quad` (full-res coords) from `canvas` to a flat canvas. */
export function warpToCanvas(cv, canvas, quad) {
  const [tl, tr, br, bl] = orderCorners(quad);
  const W = Math.max(1, Math.round(Math.max(dist(tl, tr), dist(bl, br))));
  const H = Math.max(1, Math.round(Math.max(dist(tl, bl), dist(tr, br))));

  const src = cv.imread(canvas);
  const srcTri = cv.matFromArray(4, 1, cv.CV_32FC2, [
    tl.x, tl.y, tr.x, tr.y, br.x, br.y, bl.x, bl.y,
  ]);
  const dstTri = cv.matFromArray(4, 1, cv.CV_32FC2, [0, 0, W, 0, W, H, 0, H]);
  const M = cv.getPerspectiveTransform(srcTri, dstTri);
  const dst = new cv.Mat();

  try {
    cv.warpPerspective(src, dst, M, new cv.Size(W, H), cv.INTER_LINEAR, cv.BORDER_CONSTANT, new cv.Scalar());
    const out = document.createElement('canvas');
    out.width = W;
    out.height = H;
    cv.imshow(out, dst);
    return out;
  } finally {
    [src, srcTri, dstTri, M, dst].forEach((m) => m.delete());
  }
}