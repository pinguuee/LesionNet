import os
from pathlib import Path

from flask import Flask, jsonify, request
from PIL import Image, UnidentifiedImageError
from werkzeug.exceptions import RequestEntityTooLarge

from model import SkinLesionClassifier


APP_DIR = Path(__file__).resolve().parent
CHECKPOINT = Path(
    os.environ.get(
        "LESION_MODEL_PATH",
        str(APP_DIR / "models" / "best_cnn_bilstm.pth"),
    )
)

app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = 10 * 1024 * 1024
classifier = SkinLesionClassifier(CHECKPOINT)


@app.get("/health")
def health():
    return jsonify({"status": "ok"})


@app.post("/predict")
def predict():
    uploaded_image = request.files.get("image")
    if uploaded_image is None:
        return jsonify({"error": "An image file is required."}), 400

    try:
        with Image.open(uploaded_image.stream) as image:
            result = classifier.predict(image)
    except (UnidentifiedImageError, OSError, Image.DecompressionBombError, ValueError):
        return jsonify({"error": "The uploaded file is not a supported image."}), 400

    return jsonify(result)


@app.errorhandler(RequestEntityTooLarge)
def request_too_large(_error):
    return jsonify({"error": "Image uploads must be 10 MB or smaller."}), 413


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=False, use_reloader=False)
