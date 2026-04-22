<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\DeteksiResource;
use App\Models\Deteksi;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Detection events controller with filtering and image cleanup.
 */
class DeteksiController extends Controller
{
    use ApiResponseTrait;

    /**
     * List detections with optional filters and pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Deteksi::with('kamera');

        if ($request->filled('kamera_id')) {
            $query->where('kamera_id', $request->input('kamera_id'));
        }

        if ($request->filled('jenis_deteksi')) {
            $query->where('jenis_deteksi', $request->input('jenis_deteksi'));
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->dateRange($request->input('date_from'), $request->input('date_to'));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $deteksi = $query->latest('waktu_deteksi')->paginate($perPage);

        return $this->paginated(
            DeteksiResource::collection($deteksi),
            'Detections retrieved'
        );
    }

    /**
     * Show a specific detection with its camera.
     */
    public function show(Deteksi $deteksi): JsonResponse
    {
        $deteksi->load('kamera');

        return $this->success(
            new DeteksiResource($deteksi),
            'Detection retrieved'
        );
    }

    /**
     * Delete a detection and clean up associated image file.
     */
    public function destroy(Deteksi $deteksi): JsonResponse
    {
        // Clean up image file if exists
        if ($deteksi->gambar && Storage::disk('public')->exists($deteksi->gambar)) {
            Storage::disk('public')->delete($deteksi->gambar);
        }

        $deteksi->delete();

        return $this->success(null, 'Detection deleted successfully');
    }
}
