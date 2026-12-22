FROM python:3.11-slim

# ffmpeg for decoding the liveness .webm/opus recording.
RUN apt-get update \
    && apt-get install -y --no-install-recommends ffmpeg \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

COPY . .

# The whisper model downloads on first use; bake it in by uncommenting:
# RUN python -c "from faster_whisper import WhisperModel; WhisperModel('small')"

EXPOSE 9000
CMD ["uvicorn", "app:app", "--host", "0.0.0.0", "--port", "9000"]
