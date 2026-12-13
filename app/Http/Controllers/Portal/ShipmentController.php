<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Portal\Support\PortalScope;
use App\Domain\Shipment\Actions\SubmitReceiptConfirmation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Konfirmasi terima paket dari portal (FR-PTL-05); diverifikasi tim sebelum status menjadi Diterima. */
class ShipmentController extends PortalController
{
    public function confirm(Request $request, string $shipment, SubmitReceiptConfirmation $submit): RedirectResponse
    {
        $model = PortalScope::shipment($this->talent($request), $shipment);

        $data = $request->validate([
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png'],
        ], [
            'received_at.before_or_equal' => 'Tanggal diterima tidak boleh setelah hari ini.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'photo.mimes' => 'Foto harus berformat JPG atau PNG.',
            'photo.mimetypes' => 'Foto harus berformat JPG atau PNG.',
        ]);

        $submit->handle($model, $data, $request->user());

        return back()->with('success', 'Terima kasih! Konfirmasi dikirim dan akan dicek tim.');
    }
}
