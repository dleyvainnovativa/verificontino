/*
 * Manual INE crop (#2, manual path). Opens a full-screen overlay over the
 * captured photo with four draggable corner handles; on "Aplicar" it
 * perspective-warps the quad to a clean rectangle (reusing warpToCanvas) and
 * resolves a new JPEG Blob. If OpenCV isn't available it falls back to a plain
 * bounding-box crop, so the feature still works without the WASM runtime.
 *
 *   openManualCrop(blob) -> Promise<Blob|null>   // null = user cancelled
 *
 * The overlay is self-contained: it injects its own <style> once and removes
 * all its DOM on apply/cancel, so it needs no Blade or theme.css changes.
 */
import { opencvReady } from './opencv-loader.js';
import { toCanvas, canvasToBlob } from './image-utils.js';
import { warpToCanvas } from './document-cropper.js';

const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));

let styleInjected = false;

function injectStyle() {
  if (styleInjected) return;
  styleInjected = true;
  const css = `
.vg-crop{position:fixed;inset:0;z-index:1000;display:flex;flex-direction:column;background:rgba(16,19,26,.94);color:#fff;touch-action:none;}
.vg-crop__head{padding:16px;text-align:center;font-size:15px;font-weight:600;line-height:1.3;}
.vg-crop__stage{flex:1;display:flex;align-items:center;justify-content:center;padding:8px;min-height:0;}
.vg-crop__wrap{position:relative;touch-action:none;}
.vg-crop__img{display:block;width:100%;height:100%;user-select:none;-webkit-user-drag:none;}
.vg-crop__svg{position:absolute;inset:0;width:100%;height:100%;pointer-events:none;overflow:visible;}
.vg-crop__mask{fill:rgba(0,0,0,.5);fill-rule:evenodd;}
.vg-crop__outline{fill:none;stroke:var(--vg-accent,#4f7cff);stroke-width:2;}
.vg-crop__handle{position:absolute;width:44px;height:44px;margin:0;padding:0;border:0;background:transparent;transform:translate(-50%,-50%);touch-action:none;cursor:grab;}
.vg-crop__handle::after{content:"";position:absolute;left:50%;top:50%;width:18px;height:18px;transform:translate(-50%,-50%);border-radius:50%;background:#fff;border:2px solid var(--vg-accent,#4f7cff);box-shadow:0 1px 4px rgba(0,0,0,.45);}
.vg-crop__foot{padding:16px;display:flex;flex-direction:column;gap:8px;}
.vg-crop__btn{width:100%;padding:14px;border-radius:12px;font-size:15px;font-weight:600;border:0;cursor:pointer;}
.vg-crop__btn--apply{background:var(--vg-accent,#4f7cff);color:#fff;}
.vg-crop__btn--cancel{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.3);}
`;
  const tag = document.createElement('style');
  tag.textContent = css;
  document.head.appendChild(tag);
}

const SVG_NS = 'http://www.w3.org/2000/svg';

export async function openManualCrop(blob) {
  injectStyle();

  // Cap resolution so the on-device perspective warp stays cheap (see cropper).
  const srcCanvas = await toCanvas(blob, 1600);
  const natW = srcCanvas.width;
  const natH = srcCanvas.height;

  // Use OpenCV only if already warm; otherwise fall back to a bounding-box
  // crop. Never block here to download/compile the WASM.
  const cv = opencvReady() ? window.cv : null;

  return new Promise((resolve) => {
    const url = URL.createObjectURL(blob);

    const root = document.createElement('div');
    root.className = 'vg-crop';
    root.innerHTML = `
      <div class="vg-crop__head">Arrastra las esquinas para ajustar tu credencial</div>
      <div class="vg-crop__stage">
        <div class="vg-crop__wrap">
          <img class="vg-crop__img" alt="Recorte">
          <svg class="vg-crop__svg"><path class="vg-crop__mask"></path><polygon class="vg-crop__outline"></polygon></svg>
        </div>
      </div>
      <div class="vg-crop__foot">
        <button type="button" class="vg-crop__btn vg-crop__btn--apply">Aplicar recorte</button>
        <button type="button" class="vg-crop__btn vg-crop__btn--cancel">Cancelar</button>
      </div>`;
    document.body.appendChild(root);

    const stage = root.querySelector('.vg-crop__stage');
    const wrap = root.querySelector('.vg-crop__wrap');
    const img = root.querySelector('.vg-crop__img');
    const svg = root.querySelector('.vg-crop__svg');
    const maskPath = root.querySelector('.vg-crop__mask');
    const outline = root.querySelector('.vg-crop__outline');

    let dw = 0;
    let dh = 0;
    let corners = []; // [tl, tr, br, bl] in display px
    const handles = [];

    const cleanup = () => {
      URL.revokeObjectURL(url);
      root.remove();
    };

    const draw = () => {
      const [tl, tr, br, bl] = corners;
      maskPath.setAttribute(
        'd',
        `M0 0 H${dw} V${dh} H0 Z M${tl.x} ${tl.y} L${tr.x} ${tr.y} L${br.x} ${br.y} L${bl.x} ${bl.y} Z`,
      );
      outline.setAttribute(
        'points',
        `${tl.x},${tl.y} ${tr.x},${tr.y} ${br.x},${br.y} ${bl.x},${bl.y}`,
      );
      corners.forEach((c, i) => {
        handles[i].style.left = `${c.x}px`;
        handles[i].style.top = `${c.y}px`;
      });
    };

    const makeHandle = (i) => {
      const h = document.createElement('button');
      h.type = 'button';
      h.className = 'vg-crop__handle';
      h.addEventListener('pointerdown', (e) => {
        e.preventDefault();
        h.setPointerCapture(e.pointerId);
      });
      h.addEventListener('pointermove', (e) => {
        if (!h.hasPointerCapture(e.pointerId)) return;
        e.preventDefault();
        const r = wrap.getBoundingClientRect();
        corners[i] = {
          x: clamp(e.clientX - r.left, 0, dw),
          y: clamp(e.clientY - r.top, 0, dh),
        };
        draw();
      });
      h.addEventListener('pointerup', (e) => {
        try { h.releasePointerCapture(e.pointerId); } catch { /* ignore */ }
      });
      wrap.appendChild(h);
      return h;
    };

    const layout = () => {
      const sr = stage.getBoundingClientRect();
      const availW = Math.max(1, sr.width - 16);
      const availH = Math.max(1, sr.height - 16);
      const ar = natW / natH;
      dw = availW;
      dh = dw / ar;
      if (dh > availH) { dh = availH; dw = dh * ar; }
      wrap.style.width = `${dw}px`;
      wrap.style.height = `${dh}px`;
      svg.setAttribute('viewBox', `0 0 ${dw} ${dh}`);

      const pad = 0.06;
      corners = [
        { x: dw * pad, y: dh * pad },
        { x: dw * (1 - pad), y: dh * pad },
        { x: dw * (1 - pad), y: dh * (1 - pad) },
        { x: dw * pad, y: dh * (1 - pad) },
      ];
      if (!handles.length) for (let i = 0; i < 4; i++) handles.push(makeHandle(i));
      draw();
    };

    const apply = async () => {
      const scaleX = natW / dw;
      const scaleY = natH / dh;
      const quad = corners.map((c) => ({ x: c.x * scaleX, y: c.y * scaleY }));
      let outCanvas;
      try {
        outCanvas = cv ? warpToCanvas(cv, srcCanvas, quad) : boundingCrop(srcCanvas, quad);
      } catch {
        outCanvas = boundingCrop(srcCanvas, quad);
      }
      const out = await canvasToBlob(outCanvas);
      cleanup();
      resolve(out);
    };

    root.querySelector('.vg-crop__btn--apply').addEventListener('click', apply);
    root.querySelector('.vg-crop__btn--cancel').addEventListener('click', () => {
      cleanup();
      resolve(null);
    });

    img.onload = () => requestAnimationFrame(layout);
    img.src = url;
  });
}

/** Axis-aligned fallback crop to the quad's bounding box (no OpenCV needed). */
function boundingCrop(srcCanvas, quad) {
  const xs = quad.map((p) => p.x);
  const ys = quad.map((p) => p.y);
  const x0 = clamp(Math.floor(Math.min(...xs)), 0, srcCanvas.width);
  const y0 = clamp(Math.floor(Math.min(...ys)), 0, srcCanvas.height);
  const x1 = clamp(Math.ceil(Math.max(...xs)), 0, srcCanvas.width);
  const y1 = clamp(Math.ceil(Math.max(...ys)), 0, srcCanvas.height);
  const w = Math.max(1, x1 - x0);
  const h = Math.max(1, y1 - y0);
  const out = document.createElement('canvas');
  out.width = w;
  out.height = h;
  out.getContext('2d').drawImage(srcCanvas, x0, y0, w, h, 0, 0, w, h);
  return out;
}