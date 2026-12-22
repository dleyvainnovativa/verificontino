"""
Transcription sidecar for the Verification Gateway (self-hosted option for #1).

Transcribes the liveness recording with faster-whisper so the Laravel pipeline
can validate the spoken phrase. The gateway POSTs the recording and compares
the returned text against the session's randomly assigned phrase.

  GET  /health                 -> {"status":"ok"}
  POST /transcribe (multipart)
    file=@liveness.webm
    lang=es-MX                  (optional; only the language prefix is used)
    -> {"text": "...", "confidence": 0.0-1.0|null, "language": "es"}

Run: uvicorn app:app --host 0.0.0.0 --port 9000
"""

import math
import os
import tempfile

from fastapi import FastAPI, File, Form, Header, HTTPException, UploadFile
from faster_whisper import WhisperModel

MODEL_SIZE = os.environ.get("WHISPER_MODEL", "small")   # tiny|base|small|medium
DEVICE = os.environ.get("WHISPER_DEVICE", "cpu")
COMPUTE = os.environ.get("WHISPER_COMPUTE", "int8")      # int8 is fast on CPU

# Optional shared secret; if set, requests must send Authorization: Bearer <it>.
AUTH_TOKEN = os.environ.get("TRANSCRIBE_TOKEN")

app = FastAPI(title="Verification Gateway — Transcription", version="1.0")

_model = None


def model():
    """Lazy-load the model so startup is cheap and the first call warms it."""
    global _model
    if _model is None:
        _model = WhisperModel(MODEL_SIZE, device=DEVICE, compute_type=COMPUTE)
    return _model


def _check_auth(authorization: str | None):
    if AUTH_TOKEN and authorization != f"Bearer {AUTH_TOKEN}":
        raise HTTPException(status_code=401, detail="Invalid token.")


@app.get("/health")
def health():
    return {"status": "ok"}


@app.post("/transcribe")
async def transcribe(
    file: UploadFile = File(...),
    lang: str = Form("es-MX"),
    authorization: str | None = Header(default=None),
):
    _check_auth(authorization)

    data = await file.read()
    if not data:
        raise HTTPException(status_code=422, detail="Empty file.")

    # faster-whisper takes a 2-letter language code.
    language = (lang or "es").split("-")[0].lower()

    with tempfile.NamedTemporaryFile(suffix=".webm") as tmp:
        tmp.write(data)
        tmp.flush()
        segments, info = model().transcribe(tmp.name, language=language, vad_filter=True)

        texts = []
        probs = []
        for seg in segments:
            texts.append(seg.text)
            if seg.avg_logprob is not None:
                probs.append(math.exp(seg.avg_logprob))  # log-prob -> ~probability

    text = "".join(texts).strip()
    confidence = round(sum(probs) / len(probs), 4) if probs else None

    return {"text": text, "confidence": confidence, "language": info.language}
