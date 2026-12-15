"""
Face-match sidecar for the Verification Gateway.

Detects the largest face in the selfie and in the INE photo (YuNet), embeds
each (SFace), and returns the cosine similarity. The Laravel pipeline calls
POST /match and compares the score against its configured threshold.

Models (ONNX, run download_models.py once):
  - face_detection_yunet_2023mar.onnx   (MIT)
  - face_recognition_sface_2021dec.onnx (Apache-2.0)

Run: uvicorn app:app --host 0.0.0.0 --port 8000
"""

import os

import cv2
import numpy as np
from fastapi import FastAPI, File, Header, HTTPException, UploadFile

MODELS_DIR = os.environ.get("MODELS_DIR", os.path.join(os.path.dirname(__file__), "models"))
YUNET_PATH = os.path.join(MODELS_DIR, "face_detection_yunet_2023mar.onnx")
SFACE_PATH = os.path.join(MODELS_DIR, "face_recognition_sface_2021dec.onnx")

# Optional shared secret; if set, requests must send Authorization: Bearer <it>.
AUTH_TOKEN = os.environ.get("FACE_MATCH_TOKEN")

app = FastAPI(title="Verification Gateway — Face Match", version="1.0")

# YuNet needs an input size; it's reset per image before detection.
_detector = cv2.FaceDetectorYN.create(YUNET_PATH, "", (320, 320), score_threshold=0.9)
_recognizer = cv2.FaceRecognizerSF.create(SFACE_PATH, "")


def _decode(upload_bytes: bytes):
    arr = np.frombuffer(upload_bytes, np.uint8)
    img = cv2.imdecode(arr, cv2.IMREAD_COLOR)
    if img is None:
        raise HTTPException(status_code=422, detail="Could not decode image.")
    return img


def _embedding(img):
    """Return the SFace embedding of the largest detected face, or None."""
    h, w = img.shape[:2]
    _detector.setInputSize((w, h))
    _, faces = _detector.detect(img)
    if faces is None or len(faces) == 0:
        return None

    # Largest face by bounding-box area (cols 2,3 are width,height).
    largest = faces[np.argmax(faces[:, 2] * faces[:, 3])]
    aligned = _recognizer.alignCrop(img, largest)
    return _recognizer.feature(aligned)


def _check_auth(authorization: str | None):
    if AUTH_TOKEN and authorization != f"Bearer {AUTH_TOKEN}":
        raise HTTPException(status_code=401, detail="Invalid token.")


@app.get("/health")
def health():
    return {"status": "ok"}


@app.post("/match")
async def match(
    selfie: UploadFile = File(...),
    ine_photo: UploadFile = File(...),
    authorization: str | None = Header(default=None),
):
    _check_auth(authorization)

    selfie_feat = _embedding(_decode(await selfie.read()))
    ine_feat = _embedding(_decode(await ine_photo.read()))

    selfie_face = selfie_feat is not None
    ine_face = ine_feat is not None

    if not selfie_face or not ine_face:
        return {"score": 0.0, "selfie_face": selfie_face, "ine_face": ine_face}

    # Cosine similarity on the SFace scale (same person ≈ 0.4+).
    cosine = float(
        _recognizer.match(selfie_feat, ine_feat, cv2.FaceRecognizerSF_FR_COSINE)
    )

    return {"score": cosine, "selfie_face": True, "ine_face": True}
