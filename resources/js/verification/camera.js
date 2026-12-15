/*
 * Camera helper — open a stream into a <video> and capture a still frame as a
 * JPEG Blob. Reused for the selfie and both INE photos.
 *
 * For the rear camera we try to pin the main wide lens and lock zoom to 1x,
 * because iOS otherwise auto-switches to the ultra-wide / macro lens when the
 * card gets close, which crops and distorts the frame.
 */

/** Pick the main rear (wide) camera, avoiding ultra-wide / tele / macro. */
async function pickRearCamera() {
  try {
    const devices = await navigator.mediaDevices.enumerateDevices();
    const cams = devices.filter((d) => d.kind === 'videoinput');
    if (!cams.length) return null;
    const label = (d) => (d.label || '').toLowerCase();
    const rear = cams.filter((d) => /back|rear|environment|tras/.test(label(d)));
    const pool = rear.length ? rear : cams;
    // Avoid lenses that macro/crop; fall back to the first rear camera.
    const main = pool.find((d) => !/ultra|wide.?angle|tele|macro/.test(label(d)));
    return (main || pool[0] || null)?.deviceId || null;
  } catch {
    return null;
  }
}

export class Camera {
  constructor(videoEl) {
    this.video = videoEl;
    this.stream = null;
  }

  async start({ facingMode = 'user' } = {}) {
    const base = { width: { ideal: 1920 }, height: { ideal: 1080 } };
    let constraints;

    if (facingMode === 'environment') {
      const deviceId = await pickRearCamera();
      constraints = {
        audio: false,
        video: deviceId
          ? { deviceId: { exact: deviceId }, ...base }
          : { facingMode: { ideal: 'environment' }, ...base },
      };
    } else {
      constraints = { audio: false, video: { facingMode: 'user', ...base } };
    }

    try {
      this.stream = await navigator.mediaDevices.getUserMedia(constraints);
    } catch {
      // Fall back to a plain facingMode request if the exact device failed.
      this.stream = await navigator.mediaDevices.getUserMedia({
        audio: false,
        video: { facingMode: facingMode === 'environment' ? { ideal: 'environment' } : 'user' },
      });
    }

    // Best-effort: keep the lens at 1x and continuous focus (ignore if unsupported).
    const track = this.stream.getVideoTracks()[0];
    try {
      const caps = track.getCapabilities?.() || {};
      const advanced = [];
      if (caps.zoom && caps.zoom.min <= 1) advanced.push({ zoom: 1 });
      if (Array.isArray(caps.focusMode) && caps.focusMode.includes('continuous')) {
        advanced.push({ focusMode: 'continuous' });
      }
      if (advanced.length) await track.applyConstraints({ advanced });
    } catch { /* not supported — fine */ }

    this.video.srcObject = this.stream;
    try { await this.video.play(); } catch { /* iOS may autoplay anyway */ }
    return this.stream;
  }

  /** Capture the current frame as a JPEG Blob (null if the video isn't ready). */
  capture(quality = 0.92) {
    const w = this.video.videoWidth, h = this.video.videoHeight;
    if (!w || !h) return Promise.resolve(null);
    const canvas = document.createElement('canvas');
    canvas.width = w;
    canvas.height = h;
    canvas.getContext('2d').drawImage(this.video, 0, 0);
    return new Promise((resolve) =>
      canvas.toBlob((blob) => resolve(blob), 'image/jpeg', quality)
    );
  }

  stop() {
    this.stream?.getTracks().forEach((t) => t.stop());
    this.stream = null;
    if (this.video) this.video.srcObject = null;
  }
}
