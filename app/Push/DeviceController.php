<?php

namespace App\Push;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

/**
 * Lets the app register the phone for push notifications, and forget it on sign-out.
 */
class DeviceController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected DeviceTokenRepository $deviceTokenRepository) {}

    /**
     * Save the phone's push token against whoever is signed in on it.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'min:20', 'max:255'],
            'platform' => ['nullable', 'in:android,ios'],
            'locale' => ['nullable', 'in:en,ar'],
        ]);

        $this->deviceTokenRepository->register(
            $data['token'],
            Auth::guard('sanctum')->id(),
            $data['platform'] ?? 'android',
            $data['locale'] ?? 'en',
        );

        return response()->json(['data' => ['registered' => true]]);
    }

    /**
     * Forget the phone.
     */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);

        $this->deviceTokenRepository->forget($data['token']);

        return response()->json(['data' => ['registered' => false]]);
    }
}
