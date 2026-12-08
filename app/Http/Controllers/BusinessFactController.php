<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\BusinessFact;
use App\Services\Verification\FactExtractionService;
use Illuminate\Http\Request;

class BusinessFactController extends Controller
{
    public function extract(Business $business, FactExtractionService $service)
    {
        $result = $service->extract($business);
        $flash = $result['success'] ? 'success' : 'warning';

        return redirect()->route('businesses.show', $business)
            ->with($flash, $result['message']);
    }

    public function review(Request $request, Business $business, BusinessFact $fact, FactExtractionService $service)
    {
        abort_unless($fact->business_id === $business->id, 404);

        $data = $request->validate([
            'decision' => ['required', 'in:confirm,reject'],
            'confirmed_value' => ['required_if:decision,confirm', 'nullable', 'string', 'max:5000'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['decision'] === 'confirm') {
            $confirmedValue = trim((string) ($data['confirmed_value'] ?? $fact->value));
            $fact->update([
                'review_status' => 'confirmed',
                'confirmed_value' => $confirmedValue,
                'normalized_value' => mb_substr(mb_strtolower(preg_replace('/[^\\p{L}\\p{N}]+/u', '', $confirmedValue) ?? $confirmedValue), 0, 255),
                'review_note' => $data['review_note'] ?? null,
                'reviewed_at' => now(),
            ]);

            // When an owner confirms one value for a conflict-prone field,
            // reject competing alternatives for that same field, preserving evidence.
            if ($fact->is_conflicting) {
                $business->facts()
                    ->where('fact_key', $fact->fact_key)
                    ->where('id', '!=', $fact->id)
                    ->where('review_status', '!=', 'rejected')
                    ->where('normalized_value', '!=', $fact->normalized_value)
                    ->update([
                        'review_status' => 'rejected',
                        'review_note' => 'Alternative rejected when the owner confirmed another value.',
                        'reviewed_at' => now(),
                        'is_conflicting' => false,
                    ]);
            }
        } else {
            $fact->update([
                'review_status' => 'rejected',
                'review_note' => $data['review_note'] ?? 'Rejected by business owner.',
                'reviewed_at' => now(),
            ]);
        }

        $service->recalculateConflict($business, $fact->fact_key);

        return redirect()->route('businesses.show', $business)
            ->with('success', $data['decision'] === 'confirm'
                ? 'Fact confirmed. Competing values were marked as rejected where applicable.'
                : 'Fact marked as rejected.');
    }
}
