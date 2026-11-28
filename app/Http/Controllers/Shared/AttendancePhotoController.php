<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AttendancePhotoController extends Controller
{
    /**
     * Serve private attendance selfie photo after Anti-IDOR policy authorization.
     */
    public function show(Attendance $attendance, string $type): BinaryFileResponse
    {
        Gate::authorize('view', $attendance);

        $path = match ($type) {
            'in' => $attendance->clock_in_photo_path,
            'out' => $attendance->clock_out_photo_path,
            default => null,
        };

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404, 'Foto bukti presensi tidak ditemukan.');

        return response()->file(Storage::disk('local')->path($path));
    }
}
