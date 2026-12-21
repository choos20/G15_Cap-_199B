<?php

namespace App\Http\Controllers;

use App\Services\MobileNumberVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class MobileNumberController extends Controller
{
    public function requestCode(Request $request, MobileNumberVerificationService $verification): JsonResponse
    {
        $validated = $request->validate([
            'mobile_number' => ['required', 'string', 'max:24'],
        ]);

        try {
            $result = $verification->request($request->user(), $validated['mobile_number']);

            return response()->json([
                'message' => 'A verification code was sent to '.$result['masked_number'].'.',
                ...$result,
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => $exception->validator->errors()->first(),
                'errors' => $exception->errors(),
            ], 422);
        } catch (TooManyRequestsHttpException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'retry_after' => max(0, (int) ($exception->getHeaders()['Retry-After'] ?? 0)),
            ], 429, $exception->getHeaders());
        } catch (\RuntimeException $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        } catch (\Throwable $exception) {
            report($exception);
            try {
                \Illuminate\Support\Facades\Log::channel('stderr')->error('Mobile number OTP request failed unexpectedly.', [
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);
            } catch (\Throwable) {
                // Ignore secondary logging failure.
            }

            return response()->json([
                'message' => 'Unable to process your mobile verification request right now. Please try again later.',
            ], 500);
        }
    }

    public function verifyCode(Request $request, MobileNumberVerificationService $verification): JsonResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        try {
            $result = $verification->verify($request->user(), $validated['otp']);

            return response()->json([
                'message' => 'Mobile number updated and verified.',
                ...$result,
            ]);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => $exception->validator->errors()->first(),
                'errors' => $exception->errors(),
            ], 422);
        } catch (TooManyRequestsHttpException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 429, $exception->getHeaders());
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Unable to verify your mobile code right now. Please try again later.',
            ], 500);
        }
    }
}
