<?php

namespace App\Http\Controllers\Api\V1\Distributor;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Distributor\BootstrapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BootstrapController extends Controller
{
    public function __construct(public BootstrapService $bootstrapService) {}

    /**
     * Return the full offline-first initial sync payload for the authenticated distributor.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $distributor */
        $distributor = $request->user();

        $payload = $this->bootstrapService->buildBootstrapResource($distributor);

        return ApiResponseClass::sendResponse(
            $payload,
            'تم تحميل البيانات الأولية بنجاح.',
            200
        );
    }
}
