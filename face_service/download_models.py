"""
Download the YuNet (MIT) and SFace (Apache-2.0) ONNX models from the official
OpenCV Hugging Face repos into ./models. Run once before starting the service.

    python download_models.py
"""

import os
import urllib.request

MODELS_DIR = os.path.join(os.path.dirname(__file__), "models")

MODELS = {
    "face_detection_yunet_2023mar.onnx":
        "https://huggingface.co/opencv/face_detection_yunet/resolve/main/face_detection_yunet_2023mar.onnx",
    "face_recognition_sface_2021dec.onnx":
        "https://huggingface.co/opencv/face_recognition_sface/resolve/main/face_recognition_sface_2021dec.onnx",
}


def main():
    os.makedirs(MODELS_DIR, exist_ok=True)
    for name, url in MODELS.items():
        dest = os.path.join(MODELS_DIR, name)
        if os.path.exists(dest):
            print(f"✓ {name} already present")
            continue
        print(f"↓ downloading {name} …")
        urllib.request.urlretrieve(url, dest)
        print(f"✓ saved {dest}")


if __name__ == "__main__":
    main()
