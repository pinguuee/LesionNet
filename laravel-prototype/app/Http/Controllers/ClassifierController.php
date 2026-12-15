<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Http\Client\ConnectionException;

class ClassifierController extends Controller
{
    private const CLASS_NAMES = [
        'Non-cancerous',
        'Pre-cancerous',
        'Cancerous',
    ];

    public function index(): View
    {
        return view('classifier', ['prediction' => null]);
    }

    public function classify(Request $request): View|JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,bmp,webp', 'max:10240'],
        ]);

        $imagePath = $validated['image']->getRealPath();
        $imageContents = is_string($imagePath) ? file_get_contents($imagePath) : false;
        if (! is_string($imageContents)) {
            Log::error('Could not read uploaded image for the skin lesion model API.');

            return $this->imageError(
                $request,
                'The uploaded image could not be read. Please choose it again.',
            );
        }

        try {
            $response = Http::timeout((int) config('services.lesion_classifier.timeout', 180))
                ->attach(
                    'image',
                    $imageContents,
                    'upload'
                )
                ->post(rtrim(config('services.lesion_classifier.api_url'), '/').'/predict');
        } catch (ConnectionException $exception) {
            Log::error('Could not connect to the skin lesion model API.', [
                'error' => $exception->getMessage(),
            ]);

            return $this->imageError(
                $request,
                'The local model API is unavailable. Start it with start.bat or check the API window.',
                503,
            );
        }

        if (! $response->successful()) {
            Log::error('Skin lesion model API returned an error.', [
                'status' => $response->status(),
            ]);

            return $this->imageError(
                $request,
                'The model could not process this image. Check the Python API window for details.',
                502,
            );
        }

        $result = $response->json();

        if (! $this->isValidPrediction($result)) {
            Log::error('Skin lesion model returned an invalid prediction payload.');

            return $this->imageError(
                $request,
                'The model returned an invalid result. Check the local inference setup.',
                502,
            );
        }

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return view('classifier', [
            'prediction' => $result,
        ]);
    }

    private function imageError(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->withErrors(['image' => $message]);
    }

    private function isValidPrediction(mixed $result): bool
    {
        if (! is_array($result)
            || ! in_array($result['label'] ?? null, self::CLASS_NAMES, true)
            || ! is_numeric($result['confidence'] ?? null)
            || ! is_array($result['probabilities'] ?? null)
            || count($result['probabilities']) !== count(self::CLASS_NAMES)) {
            return false;
        }

        foreach (self::CLASS_NAMES as $className) {
            $probability = $result['probabilities'][$className] ?? null;

            if (! is_numeric($probability) || $probability < 0 || $probability > 1) {
                return false;
            }
        }

        return $result['confidence'] >= 0 && $result['confidence'] <= 1;
    }
}
