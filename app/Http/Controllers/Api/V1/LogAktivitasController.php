<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\LogAktivitasResource;
use App\Models\LogAktivitas;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Activity log controller with filtering and pagination.
 */
class LogAktivitasController extends Controller
{
    use ApiResponseTrait;

    /**
     * List activity logs with optional filters and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = LogAktivitas::with('user');

        if ($request->filled('jenis')) {
            $query->byJenis($request->input('jenis'));
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->dateRange($request->input('date_from'), $request->input('date_to'));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $logs = $query->latest()->paginate($perPage);

        return $this->paginated(
            LogAktivitasResource::collection($logs),
            'Activity logs retrieved'
        );
    }
}
