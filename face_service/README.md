# Face-match service (YuNet + SFace)

A small FastAPI sidecar that does the selfie↔INE 1:1 face match for the
Verification Gateway. Verificamex does **not** do this — the gateway owns it.

- **YuNet** face detection — MIT licensed
- **SFace** face recognition (128-d embedding) — Apache-2.0 licensed

Both are commercially usable, unlike the InsightFace/ArcFace pretrained models.

## Run locally

```bash
cd face_service
python -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
python download_models.py          # one-time: fetches the two ONNX models
uvicorn app:app --host 0.0.0.0 --port 8000
```

## Run with Docker

```bash
docker build -t vg-face-match ./face_service
docker run -p 8000:8000 vg-face-match
```

## API

```
GET  /health                 → {"status":"ok"}

POST /match   (multipart)
  selfie=@selfie.jpg
  ine_photo=@ine_front.jpg
  → {"score": 0.51, "selfie_face": true, "ine_face": true}
```

`score` is SFace cosine similarity. Set an optional `FACE_MATCH_TOKEN` env var
to require `Authorization: Bearer <token>` on requests.

## Wiring to the gateway

In the Laravel `.env`:

```dotenv
FACE_MATCH_DRIVER=http
FACE_MATCH_URL=http://face-service:8000
FACE_MATCH_TOKEN=            # must match this service's FACE_MATCH_TOKEN
FACE_MATCH_THRESHOLD=0.363   # SFace standard; tune on real INE/selfie pairs
FACE_MATCH_REVIEW_BAND=0.05
```

## Threshold note

`0.363` is SFace's standard cosine threshold for general face verification.
Selfie-vs-printed-INE-photo is a harder domain (print texture, glare, an older
ID photo), so accuracy runs lower — **tune the threshold on real pairs** and
lean on the gateway's `review` band for borderline scores rather than
auto-rejecting.
