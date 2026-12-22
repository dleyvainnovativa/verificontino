# Transcription service (faster-whisper)

Self-hosted option for the spoken-phrase check (#1). A small FastAPI sidecar
that transcribes the liveness recording so the gateway can validate the
session's randomly assigned phrase. The alternative is managed **Amazon
Transcribe** (`TRANSCRIBE_DRIVER=aws`) — this sidecar is for
`TRANSCRIBE_DRIVER=whisper`.

- **faster-whisper** (CTranslate2) — fast Whisper inference, runs fine on CPU.
- `small` model is a good speed/accuracy balance for a short Spanish phrase.

## Run locally

```bash
cd audio_service
python -m venv .venv && source .venv/bin/activate
pip install -r requirements.txt
uvicorn app:app --host 0.0.0.0 --port 9000
```

## Run with Docker

```bash
docker build -t vg-transcribe ./audio_service
docker run -p 9000:9000 vg-transcribe
```

## API

```
GET  /health                 -> {"status":"ok"}

POST /transcribe  (multipart)
  file=@liveness.webm
  lang=es-MX                  (optional; only the language prefix is used)
  -> {"text": "...", "confidence": 0.0-1.0|null, "language": "es"}
```

Set `TRANSCRIBE_TOKEN` to require `Authorization: Bearer <token>` on requests.
Tune the model with `WHISPER_MODEL` (tiny|base|small|medium), `WHISPER_DEVICE`,
`WHISPER_COMPUTE`.

## Wiring to the gateway

In the Laravel `.env`:

```dotenv
TRANSCRIBE_DRIVER=whisper
TRANSCRIBE_URL=http://audio-service:9000
TRANSCRIBE_TOKEN=            # must match this service's TRANSCRIBE_TOKEN
TRANSCRIBE_LANGUAGE=es-MX
TRANSCRIBE_RANDOM_PHRASE=true
TRANSCRIBE_REQUIRE=false     # true = phrase mismatch routes an approval to review
```
