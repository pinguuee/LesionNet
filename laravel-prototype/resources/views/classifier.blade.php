<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LesionNet — Research prototype</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #19372f;
            --muted: #687a73;
            --green: #176b53;
            --green-dark: #0c4e3b;
            --mint: #e8f3ed;
            --paper: #f7f8f4;
            --line: #e3e9e3;
            --white: #fff;
            --amber: #fff4d8;
            --red: #a63d37;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.5;
        }
        .shell { max-width: 1180px; margin: 0 auto; padding: 0 28px; }
        header { height: 82px; display: flex; align-items: center; justify-content: space-between; }
        .brand { display: flex; align-items: center; gap: 12px; font-size: 15px; font-weight: 750; letter-spacing: -.02em; }
        .brand-mark {
            width: 38px; height: 38px; display: grid; place-items: center;
            border-radius: 12px; color: white; background: var(--green);
        }
        .brand-mark svg { width: 21px; height: 21px; }
        .research-tag { color: var(--green); background: var(--mint); border-radius: 99px; padding: 7px 12px; font-size: 12px; font-weight: 700; }
        main { padding: 40px 0 76px; }
        .intro { max-width: 670px; margin-bottom: 30px; }
        .eyebrow { color: var(--green); font-size: 12px; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
        h1 { margin: 10px 0 12px; font-size: clamp(36px, 5vw, 55px); line-height: 1.05; letter-spacing: -.055em; }
        .intro p { max-width: 630px; color: var(--muted); font-size: 16px; margin: 0; }
        .layout { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(290px, .75fr); gap: 22px; align-items: start; }
        .card { border: 1px solid var(--line); border-radius: 20px; background: var(--white); box-shadow: 0 10px 35px rgba(27, 57, 46, .045); }
        .upload-card { padding: 28px; }
        .section-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; margin-bottom: 20px; }
        h2 { margin: 0; font-size: 19px; letter-spacing: -.025em; }
        .step { flex: 0 0 auto; color: var(--muted); font-size: 12px; font-weight: 700; }
        .drop-zone {
            min-height: 255px; display: grid; place-items: center; padding: 24px;
            border: 1.5px dashed #b9cec2; border-radius: 15px; background: #fbfdfb;
            text-align: center; cursor: pointer; transition: background .18s, border-color .18s;
        }
        .drop-zone:hover, .drop-zone.is-over { border-color: var(--green); background: #f3faf5; }
        .drop-zone img { display: none; max-width: 100%; max-height: 240px; border-radius: 10px; object-fit: contain; }
        .drop-zone.has-image img { display: block; }
        .drop-zone.has-image .upload-copy { display: none; }
        .upload-icon { width: 48px; height: 48px; display: grid; place-items: center; margin: 0 auto 13px; border-radius: 15px; color: var(--green); background: var(--mint); }
        .upload-icon svg { width: 23px; height: 23px; }
        .upload-copy strong { display: block; margin-bottom: 4px; font-size: 15px; }
        .upload-copy span { color: var(--muted); font-size: 13px; }
        .browse { color: var(--green); font-weight: 750; }
        .file-input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0, 0, 0, 0); }
        .file-meta { min-height: 23px; padding-top: 8px; color: var(--muted); font-size: 12px; }
        .field-error { margin: 10px 0 0; color: #a02d2d; font-size: 13px; }
        .submit {
            width: 100%; display: flex; justify-content: center; align-items: center; gap: 10px;
            margin-top: 15px; padding: 14px 18px; border: 0; border-radius: 11px;
            color: white; background: var(--green); font: inherit; font-weight: 750; cursor: pointer;
            transition: background .18s, transform .18s;
        }
        .submit:hover { background: var(--green-dark); transform: translateY(-1px); }
        .submit:disabled { opacity: .7; cursor: wait; transform: none; }
        .submit svg { width: 17px; height: 17px; }
        .privacy { display: flex; gap: 8px; align-items: flex-start; margin: 13px 0 0; color: var(--muted); font-size: 11px; }
        .privacy svg { width: 15px; height: 15px; flex: 0 0 auto; color: var(--green); }
        .side { display: grid; gap: 18px; }
        .result-card, .model-card { padding: 23px; }
        .result-card { border-top: 3px solid var(--green); }
        .analysis-preview { margin: 0 0 18px; }
        .analysis-preview img { display: block; width: 100%; max-height: 280px; border-radius: 12px; object-fit: contain; background: #f7f8f4; }
        .result-label { margin: 14px 0 2px; font-size: 27px; font-weight: 800; letter-spacing: -.04em; }
        .score { color: var(--muted); font-size: 13px; }
        .score strong { color: var(--ink); }
        .probabilities { display: grid; gap: 14px; margin-top: 21px; }
        .probability-head { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 6px; font-size: 12px; }
        .probability-head span:last-child { color: var(--muted); font-variant-numeric: tabular-nums; }
        .track { height: 7px; overflow: hidden; border-radius: 10px; background: #edf1ed; }
        .bar { height: 100%; border-radius: inherit; background: #5da385; }
        .bar.is-leading { background: var(--green); }
        .result-caution { margin: 18px 0 0; padding: 12px; border-radius: 10px; color: #74591c; background: var(--amber); font-size: 11px; }
        .download-result { width: 100%; margin-top: 16px; padding: 11px 14px; border: 1px solid var(--green); border-radius: 10px; color: var(--green); background: white; font: inherit; font-size: 13px; font-weight: 750; cursor: pointer; }
        .download-result:hover { background: var(--mint); }
        .waiting { min-height: 145px; display: grid; place-items: center; padding: 20px; border: 1px dashed var(--line); border-radius: 13px; color: var(--muted); text-align: center; font-size: 13px; }
        .waiting svg { width: 26px; height: 26px; margin-bottom: 9px; color: #96a79e; }
        .notice { margin-top: 22px; padding: 14px 17px; border: 1px solid #f0dfb8; border-radius: 12px; color: #735a27; background: #fffaf0; font-size: 12px; }
        .notice strong { color: #5d4517; }
        footer { padding: 20px 0 28px; border-top: 1px solid var(--line); color: var(--muted); font-size: 11px; }
        @media (max-width: 760px) {
            .shell { padding: 0 18px; }
            main { padding-top: 27px; }
            .layout { grid-template-columns: 1fr; }
            .upload-card { padding: 20px; }
            .drop-zone { min-height: 220px; }
            header { height: 70px; }
        }
    </style>
</head>
<body>
    <div class="shell">
        <header>
            <div class="brand">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3.5c2.4 3 6.7 5.2 6.7 10a6.7 6.7 0 1 1-13.4 0c0-4.8 4.3-7 6.7-10Z"/><path d="M9 15.2c.4 1.5 1.4 2.3 3 2.5"/></svg>
                </span>
                LesionNet
            </div>
            <span class="research-tag">Research prototype</span>
        </header>

        <main>
            <section class="intro">
                <div class="eyebrow">Image classification demo</div>
                <h1>A closer look,<br>with AI research.</h1>
                <p>Upload a skin lesion image to see how the image classifier scores its three research categories.</p>
            </section>

            <div class="layout">
                <section class="card upload-card" aria-labelledby="upload-title">
                    <div class="section-heading">
                        <h2 id="upload-title">Analyze an image</h2>
                        <span class="step">01 / Upload</span>
                    </div>

                    <form action="{{ route('classifier.classify') }}" method="POST" enctype="multipart/form-data" id="upload-form">
                        @csrf
                        <input class="file-input" id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.bmp,.webp,image/jpeg,image/png,image/bmp,image/webp" required>
                        <label class="drop-zone" id="drop-zone" for="image">
                            <img id="image-preview" alt="Selected image preview">
                            <span class="upload-copy">
                                <span class="upload-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M5 14.5v4A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5v-4"/></svg>
                                </span>
                                <strong>Drop an image here</strong>
                                <span>or <span class="browse">browse files</span> to upload</span><br>
                                <span>JPG, PNG, BMP or WebP · up to 10 MB</span>
                            </span>
                        </label>
                        <div class="file-meta" id="file-meta">Choose a clear, well-lit image for this demo.</div>
                        @error('image')
                            <p class="field-error" role="alert">{{ $message }}</p>
                        @enderror
                        <button class="submit" id="submit-button" type="submit">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20V4m0 0L6 10m6-6 6 6"/></svg>
                            <span>Run model analysis</span>
                        </button>
                        <p class="privacy">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg>
                            The image is processed locally for this request and is not saved by this prototype.
                        </p>
                    </form>
                </section>

                <aside class="side">
                    <section class="card result-card" aria-live="polite">
                        <div class="section-heading">
                            <h2>Model output</h2>
                            <span class="step">02 / Result</span>
                        </div>
                        <div class="analysis-preview" id="analysis-preview" hidden>
                            <img id="analysis-image" alt="Image analyzed by the model">
                        </div>
                        <div id="model-result">
                        @if ($prediction)
                            <div class="result-label">{{ $prediction['label'] }}</div>
                            <div class="score">Top model score <strong>{{ number_format($prediction['confidence'] * 100, 1) }}%</strong></div>
                            <div class="probabilities">
                                @foreach ($prediction['probabilities'] as $label => $probability)
                                    <div>
                                        <div class="probability-head">
                                            <span>{{ $label }}</span>
                                            <span>{{ number_format($probability * 100, 1) }}%</span>
                                        </div>
                                        <div class="track">
                                            <div class="bar {{ $label === $prediction['label'] ? 'is-leading' : '' }}" style="width: {{ number_format($probability * 100, 2, '.', '') }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <p class="result-caution">Model scores are experimental and may be wrong. They are not a diagnosis or a measure of medical risk.</p>
                        @else
                            <div class="waiting">
                                <div>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 3.5c2.4 3 6.7 5.2 6.7 10a6.7 6.7 0 1 1-13.4 0c0-4.8 4.3-7 6.7-10Z"/><path d="M9 15.2c.4 1.5 1.4 2.3 3 2.5"/></svg>
                                    <div>Your model output will appear here.</div>
                                </div>
                            </div>
                        @endif
                        </div>
                        <p class="field-error" id="analysis-error" role="alert" hidden></p>
                        <button class="download-result" id="download-result" type="button" hidden>Download result image (PNG)</button>
                    </section>

                </aside>
            </div>

            <div class="notice">
                <strong>Research use only.</strong> This prototype has not been validated for clinical use and cannot diagnose or rule out skin cancer. Do not use its output to make health decisions; consult a qualified healthcare professional for medical concerns.
            </div>
        </main>
        <footer>LesionNet · Local image classification research demo.</footer>
    </div>

    <script>
        const input = document.getElementById('image');
        const zone = document.getElementById('drop-zone');
        const preview = document.getElementById('image-preview');
        const meta = document.getElementById('file-meta');
        const form = document.getElementById('upload-form');
        const button = document.getElementById('submit-button');
        const analysisPreview = document.getElementById('analysis-preview');
        const analysisImage = document.getElementById('analysis-image');
        const resultContent = document.getElementById('model-result');
        const analysisError = document.getElementById('analysis-error');
        const downloadButton = document.getElementById('download-result');
        let previewUrl = null;
        let analyzedImageUrl = null;
        let latestPrediction = null;

        function showFile(file) {
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                meta.textContent = 'Please choose an image file.';
                input.value = '';
                zone.classList.remove('has-image');
                if (previewUrl && previewUrl !== analyzedImageUrl) URL.revokeObjectURL(previewUrl);
                previewUrl = null;
                preview.removeAttribute('src');
                return;
            }
            if (previewUrl && previewUrl !== analyzedImageUrl) URL.revokeObjectURL(previewUrl);
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            zone.classList.add('has-image');
            meta.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(2)} MB`;
        }

        function renderPrediction(prediction) {
            latestPrediction = prediction;
            resultContent.replaceChildren();

            const label = document.createElement('div');
            label.className = 'result-label';
            label.textContent = prediction.label;
            resultContent.append(label);

            const score = document.createElement('div');
            score.className = 'score';
            score.append('Top model score ');
            const scoreValue = document.createElement('strong');
            scoreValue.textContent = `${(prediction.confidence * 100).toFixed(1)}%`;
            score.append(scoreValue);
            resultContent.append(score);

            const probabilities = document.createElement('div');
            probabilities.className = 'probabilities';
            Object.entries(prediction.probabilities).forEach(([className, probability]) => {
                const item = document.createElement('div');
                const head = document.createElement('div');
                head.className = 'probability-head';

                const name = document.createElement('span');
                name.textContent = className;
                const value = document.createElement('span');
                value.textContent = `${(probability * 100).toFixed(1)}%`;
                head.append(name, value);

                const track = document.createElement('div');
                track.className = 'track';
                const bar = document.createElement('div');
                bar.className = `bar${className === prediction.label ? ' is-leading' : ''}`;
                bar.style.width = `${(probability * 100).toFixed(2)}%`;
                track.append(bar);
                item.append(head, track);
                probabilities.append(item);
            });
            resultContent.append(probabilities);

            const caution = document.createElement('p');
            caution.className = 'result-caution';
            caution.textContent = 'Model scores are experimental and may be wrong. They are not a diagnosis or a measure of medical risk.';
            resultContent.append(caution);
            downloadButton.hidden = false;
        }

        input.addEventListener('change', () => showFile(input.files[0]));
        ['dragenter', 'dragover'].forEach((eventName) => {
            zone.addEventListener(eventName, (event) => {
                event.preventDefault();
                zone.classList.add('is-over');
            });
        });
        ['dragleave', 'drop'].forEach((eventName) => {
            zone.addEventListener(eventName, (event) => {
                event.preventDefault();
                zone.classList.remove('is-over');
            });
        });
        zone.addEventListener('drop', (event) => {
            const file = event.dataTransfer.files[0];
            if (!file) return;
            input.files = event.dataTransfer.files;
            showFile(file);
        });
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            analysisError.hidden = true;
            analysisPreview.hidden = true;
            downloadButton.hidden = true;
            latestPrediction = null;
            resultContent.replaceChildren();
            const pending = document.createElement('div');
            pending.className = 'waiting';
            pending.textContent = 'Analyzing image...';
            resultContent.append(pending);
            button.disabled = true;
            button.querySelector('span').textContent = 'Running model…';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(form),
                });
                let payload;
                try {
                    payload = await response.json();
                } catch {
                    throw new Error('The classifier returned an unreadable response. Please try again.');
                }

                if (!response.ok) {
                    const validationMessage = payload.errors?.image?.[0];
                    throw new Error(validationMessage || payload.message || 'Analysis failed. Please try again.');
                }

                renderPrediction(payload);
                if (analyzedImageUrl && analyzedImageUrl !== previewUrl) {
                    URL.revokeObjectURL(analyzedImageUrl);
                }
                analyzedImageUrl = previewUrl;
                analysisImage.src = analyzedImageUrl;
                analysisPreview.hidden = false;
            } catch (error) {
                analysisError.textContent = error instanceof Error
                    ? error.message
                    : 'Could not connect to the classifier. Please try again.';
                analysisError.hidden = false;
            } finally {
                button.disabled = false;
                button.querySelector('span').textContent = 'Run model analysis';
            }
        });

        downloadButton.addEventListener('click', () => {
            if (!latestPrediction) return;

            try {
                if (!analysisImage.complete || !analysisImage.naturalWidth) {
                    throw new Error('The analyzed image is not ready to download. Please try again.');
                }

                const padding = 64;
                const reportWidth = 1200;
                const imageTop = 180;
                const imageBoxWidth = reportWidth - padding * 2;
                const imageScale = Math.min(
                    1,
                    imageBoxWidth / analysisImage.naturalWidth,
                    520 / analysisImage.naturalHeight,
                );
                const imageWidth = Math.round(analysisImage.naturalWidth * imageScale);
                const imageHeight = Math.round(analysisImage.naturalHeight * imageScale);
                const resultTop = imageTop + imageHeight + 40;
                const scoresTop = resultTop + 112;
                const scoreRowsTop = scoresTop + 30;
                const scoreRowHeight = 58;
                const disclaimerTop = scoreRowsTop
                    + Object.keys(latestPrediction.probabilities).length * scoreRowHeight
                    + 24;
                const reportCanvas = document.createElement('canvas');
                reportCanvas.width = reportWidth;
                reportCanvas.height = disclaimerTop + 118;

                const context = reportCanvas.getContext('2d');
                if (!context) {
                    throw new Error('Could not create the result image. Please try again.');
                }

                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, reportCanvas.width, reportCanvas.height);
                context.fillStyle = '#176b53';
                context.font = '700 18px Arial, sans-serif';
                context.fillText('LESIONNET · RESEARCH PROTOTYPE', padding, 54);
                context.fillStyle = '#19372f';
                context.font = '700 32px Arial, sans-serif';
                context.fillText('Skin lesion image analysis', padding, 104);
                context.fillStyle = '#687a73';
                context.font = '16px Arial, sans-serif';
                context.fillText('Experimental classification result', padding, 134);

                context.fillStyle = '#19372f';
                context.font = '700 18px Arial, sans-serif';
                context.fillText('Analyzed image', padding, imageTop - 16);
                context.fillStyle = '#f7f8f4';
                context.fillRect(padding, imageTop, imageBoxWidth, imageHeight);
                context.drawImage(
                    analysisImage,
                    padding + (imageBoxWidth - imageWidth) / 2,
                    imageTop,
                    imageWidth,
                    imageHeight,
                );

                context.fillStyle = '#19372f';
                context.font = '700 18px Arial, sans-serif';
                context.fillText('Model output', padding, resultTop);
                context.font = '700 34px Arial, sans-serif';
                context.fillText(latestPrediction.label, padding, resultTop + 44);
                context.fillStyle = '#687a73';
                context.font = '18px Arial, sans-serif';
                context.fillText(
                    `Top model score: ${(latestPrediction.confidence * 100).toFixed(1)}%`,
                    padding,
                    resultTop + 78,
                );

                context.fillStyle = '#19372f';
                context.font = '700 16px Arial, sans-serif';
                context.fillText('Class scores', padding, scoresTop);
                Object.entries(latestPrediction.probabilities).forEach(([label, probability], index) => {
                    const rowTop = scoreRowsTop + index * scoreRowHeight;
                    context.fillStyle = '#19372f';
                    context.font = '16px Arial, sans-serif';
                    context.textAlign = 'left';
                    context.fillText(label, padding, rowTop + 16);

                    const barLeft = padding + 310;
                    const barWidth = reportWidth - padding * 2 - 380;
                    context.fillStyle = '#edf1ed';
                    context.fillRect(barLeft, rowTop + 6, barWidth, 10);
                    context.fillStyle = label === latestPrediction.label ? '#176b53' : '#5da385';
                    const filledWidth = barWidth * probability;
                    context.fillRect(barLeft, rowTop + 6, filledWidth, 10);

                    const percentageLabel = `${(probability * 100).toFixed(1)}%`;
                    context.fillStyle = '#19372f';
                    context.fillText(percentageLabel, barLeft + filledWidth + 12, rowTop + 16);
                });

                context.fillStyle = '#fff4d8';
                context.fillRect(padding, disclaimerTop, imageBoxWidth, 76);
                context.fillStyle = '#74591c';
                context.font = '14px Arial, sans-serif';
                context.textAlign = 'left';
                context.fillText('Research use only. This experimental result is not a diagnosis', padding + 16, disclaimerTop + 30);
                context.fillText('or a measure of medical risk. Consult a qualified healthcare professional.', padding + 16, disclaimerTop + 52);

                reportCanvas.toBlob((blob) => {
                    if (!blob) {
                        analysisError.textContent = 'Could not create the result image. Please try again.';
                        analysisError.hidden = false;
                        return;
                    }

                    const downloadUrl = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = downloadUrl;
                    link.download = 'lesionnet-analysis-result.png';
                    link.click();
                    setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);
                }, 'image/png');
            } catch (error) {
                analysisError.textContent = error instanceof Error
                    ? error.message
                    : 'Could not create the result image. Please try again.';
                analysisError.hidden = false;
            }
        });
    </script>
</body>
</html>
