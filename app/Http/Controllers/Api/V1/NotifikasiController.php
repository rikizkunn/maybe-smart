<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotifikasiResource;
use App\Models\Notifikasi;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notification controller with filtering, mark-read, and bulk delete.
 */
class NotifikasiController extends Controller
{
    use ApiResponseTrait;

    /**
     * List notifications for the authenticated user with optional status filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Notifikasi::with('deteksi.kamera')
            ->where('user_id', $request->user()->id);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 15), 100);
        $notifications = $query->latest('waktu_kirim')->paginate($perPage);

        return $this->paginated(
            NotifikasiResource::collection($notifications),
            'Notifications retrieved'
        );
    }

    /**
     * Mark a notification as read (sent).
     */
    public function markRead(Notifikasi $notifikasi): JsonResponse
    {
        $notifikasi->markAsSent();

        return $this->success(
            new NotifikasiResource($notifikasi->fresh()),
            'Notification marked as read'
        );
    }

    /**
     * Delete all notifications for the authenticated user.
     */
    public function destroyAll(Request $request): JsonResponse
    {
        $deleted = Notifikasi::where('user_id', $request->user()->id)->delete();

        return $this->success([
            'deleted_count' => $deleted,
        ], 'All notifications deleted');
    }
}
