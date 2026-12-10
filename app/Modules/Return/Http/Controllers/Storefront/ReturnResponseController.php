<?php

namespace App\Modules\Return\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Return\Actions\ApplyReturnTransition;
use App\Modules\Return\Actions\ReplyReturnInformation;
use App\Modules\Return\Domain\ReturnCase;
use App\Modules\Return\Domain\ReturnTransition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReturnResponseController extends Controller
{
    public function reply(Request $request, ReturnCase $returnCase, ReplyReturnInformation $reply): RedirectResponse
    {
        abort_unless($returnCase->customer_id === $request->user()->id, 404);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000'], 'photos' => ['nullable', 'array'], 'photos.*' => ['file']]);
        $photos = $request->file('photos', []);
        if (! is_array($photos)) {
            throw ValidationException::withMessages(['photos' => 'Pilih foto bukti yang valid.']);
        }
        $reply->handle($request->user(), $returnCase->id, $data['reason'] ?? null, array_values($photos));

        return to_route('returns.show', $returnCase)->with('success', 'Informasi tambahan dikirim.');
    }

    public function ship(Request $request, ReturnCase $returnCase, ApplyReturnTransition $transitions): RedirectResponse
    {
        abort_unless($returnCase->customer_id === $request->user()->id, 404);
        $data = $request->validate(['confirmed' => ['accepted'], 'awb' => ['required', 'string', 'max:150']]);
        $transitions->handle($returnCase->id, ReturnTransition::ShipBack, $request->user(), $data);

        return to_route('returns.show', $returnCase)->with('success', 'Resi pengiriman balik dicatat.');
    }

    public function cancel(Request $request, ReturnCase $returnCase, ApplyReturnTransition $transitions): RedirectResponse
    {
        abort_unless($returnCase->customer_id === $request->user()->id, 404);
        $data = $request->validate(['confirmed' => ['accepted'], 'reason' => ['nullable', 'string', 'max:2000']]);
        $transitions->handle($returnCase->id, ReturnTransition::Cancel, $request->user(), $data);

        return to_route('returns.show', $returnCase)->with('success', 'Pengajuan retur dibatalkan.');
    }
}
