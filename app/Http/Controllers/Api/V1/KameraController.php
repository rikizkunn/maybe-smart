<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKameraRequest;
use App\Http\Requests\UpdateKameraRequest;
use App\Http\Resources\KameraResource;
use App\Models\Kamera;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Camera management controller with full CRUD and status toggle.
 */
class KameraController extends Controller
{
    use ApiResponseTrait;

    /**
     * List all cameras with optional status filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Kamera::with('user')->withCount(['rekaman', 'deteksi']);

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $cameras = $query->latest()->get();

        return $this->success(
            KameraResource::collection($cameras),
            'Cameras retrieved'
        );
    }

    /**
     * Store a new camera.
     */
    public function store(StoreKameraRequest $request): JsonResponse
    {
        $kamera = Kamera::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return $this->success(
            new KameraResource($kamera),
            'Camera created successfully',
            201
        );
    }

    /**
     * Show a specific camera with relationships.
     */
    public function show(Kamera $kamera): JsonResponse
    {
        $kamera->load('user');
        $kamera->loadCount(['rekaman', 'deteksi']);

        return $this->success(
            new KameraResource($kamera),
            'Camera retrieved'
        );
    }

    /**
     * Update a camera.
     */
    public function update(UpdateKameraRequest $request, Kamera $kamera): JsonResponse
    {
        $kamera->update($request->validated());

        return $this->success(
            new KameraResource($kamera->fresh()),
            'Camera updated successfully'
        );
    }

    /**
     * Delete a camera.
     */
    public function destroy(Kamera $kamera): JsonResponse
    {
        $kamera->delete();

        return $this->success(null, 'Camera deleted successfully');
    }

    /**
     * Toggle camera status between aktif and nonaktif.
     */
    public function toggleStatus(Kamera $kamera): JsonResponse
    {
        $kamera->update([
            'status' => $kamera->status === 'aktif' ? 'nonaktif' : 'aktif',
        ]);

        return $this->success(
            new KameraResource($kamera->fresh()),
            'Camera status toggled'
        );
    }

    /**
     * Get camera stream URL.
     */
    public function getStream(Kamera $kamera): JsonResponse
    {
        return $this->success([
            'stream_url' => $kamera->stream_url,
            'snapshot_url' => $kamera->snapshot_url,
        ], 'Stream URL retrieved');
    }
}
