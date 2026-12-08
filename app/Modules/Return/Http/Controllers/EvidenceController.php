<?php

namespace App\Modules\Return\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceController extends Controller
{
    public function show(Request $request, ReturnEvidence $evidence): StreamedResponse
    {
        $case = ReturnCase::query()->findOrFail($evidence->return_id);
        abort_unless($case->customer_id === $request->user()->id || $request->user()->can('access-admin'), 404);
        abort_unless(Storage::disk('private')->exists($evidence->path), 404);

        return Storage::disk('private')->response($evidence->path, 'bukti-retur.png', [
            'Content-Type' => $evidence->mime_type, 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
