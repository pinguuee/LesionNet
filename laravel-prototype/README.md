# LesionNet

A Windows-local Laravel UI and Flask API for the selected CNN-BiLSTM checkpoint. Laravel validates an uploaded image and sends it to the local API; the API returns the three model scores. After analysis, the page displays the submitted image above the results and lets users download a PNG report containing the image and scores. The API binds to loopback only, and neither app saves uploaded images.

## Selected model

- Checkpoint: `ml_api/models/best_cnn_bilstm.pth`
- Architecture: EfficientNet-B0 feature extractor + bidirectional LSTM, 3 output classes
- Training configuration: 70:20:10 split, NAdam, batch size 16, 25 epochs
- Input: RGB, resized to 300 × 300, ImageNet mean/std normalization
- Reported held-out evaluation: 88.7% accuracy on 2,548 images

The reported test accuracy describes that test set only. Softmax scores shown for an uploaded image are not calibrated medical probabilities.

## Requirements

- Windows 10 or newer
- PHP 8.2+ and Composer, both available on `PATH`
- Python 3.10+ (the launcher also accepts the `py -3` launcher)
- A trained checkpoint at `ml_api/models/best_cnn_bilstm.pth`

The launcher creates `ml_api/venv` and installs `ml_api/requirements.txt` on first run. PyTorch and torchvision can be large downloads; install a compatible Python/PyTorch build for your machine.

## Setup

From the project directory, create the Laravel environment file and install PHP dependencies once:

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
```

Keep the default `LESION_API_URL=http://127.0.0.1:5000` in `.env` for the local API. The checkpoint is intentionally excluded from Git; place the trained `Opt_NAdam_Epochs_25_BS_16_model.pth` file at `ml_api/models/best_cnn_bilstm.pth`.

Keep `APP_URL=http://127.0.0.1:8000` and `LESION_API_URL=http://127.0.0.1:5000` in `.env`. `php artisan key:generate` sets `APP_KEY`.

## Start and stop

Double-click `start.bat`, or run it from a terminal. It checks PHP, Composer, Python, the Laravel `vendor` dependencies, and the checkpoint; creates the Python venv if needed; installs missing Python packages; starts Flask and Laravel in separate windows; waits for both services; and opens `http://127.0.0.1:8000`.

Double-click `stop.bat` to stop only the service windows tracked by this project. The PID records are stored in the ignored `.runtime` directory.

## Manual start

Start the Flask API in one terminal:

```powershell
cd ml_api
python -m venv venv
.\venv\Scripts\python.exe -m pip install -r requirements.txt
.\venv\Scripts\python.exe app.py
```

Start Laravel in another terminal from the project directory:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Open `http://127.0.0.1:8000`.

## Safety and scope

This is an experimental image-classification demo, not a medical device or diagnostic tool. It is not clinically validated. Do not use model output for health decisions; consult a qualified healthcare professional with medical concerns. Keep the prototype on a trusted local machine; it has no authentication or production deployment hardening.
