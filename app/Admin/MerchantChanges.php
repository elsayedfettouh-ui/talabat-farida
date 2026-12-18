<?php

namespace App\Admin;

use App\Enums\ReviewStatus;
use App\Models\Merchant;
use App\Models\MerchantChangeRequest;
use App\Orders\Notify;
use App\Support\Iban;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Review of a merchant's request to change its sensitive data (docs/13-merchant.md, part 4, D-116).
 * The merchant row is locked first, then the request: the same order as the merchant's save.
 */
final class MerchantChanges
{
    public static function approve(MerchantChangeRequest $request): void
    {
        $old = DB::transaction(function () use ($request) {
            [$merchant, $fresh] = self::lock($request);
            $merchant->load('documents');
            $changes = [];
            foreach ($fresh->rows($merchant) as $row) {
                // The log keeps the IBAN masked (docs/15-pre-launch.md, part 36, D-482).
                $changes[$row['label']] = $row['label'] === __('admin.merchants.iban')
                    ? [Iban::mask($row['old']), Iban::mask($row['new'])]
                    : [$row['old'], $row['new']];
            }

            $merchant->forceFill(array_intersect_key($fresh->data, array_flip(MerchantChangeRequest::FIELDS)))->save();

            $old = [];
            foreach ($fresh->documents as $document) {
                $current = $merchant->documents()->where('type', $document['type'])->first();
                if ($current) {
                    $old[] = $current->path;
                }
                $merchant->documents()->updateOrCreate(['type' => $document['type']], [
                    'path' => $document['path'],
                    'original_name' => $document['original_name'],
                    'size' => $document['size'],
                ]);
            }

            $fresh->forceFill(['status' => ReviewStatus::Approved, 'reviewed_by' => Auth::guard('admin')->id(), 'reviewed_at' => now()])->save();
            Audit::record('merchant.change_approve', $merchant, $changes);

            return $old;
        });

        Storage::disk('local')->delete($old);
        self::tell($request, 'change_approved');
    }

    /** A text to the store's phone; the reason stays in the panel (D-108, D-148). */
    private static function tell(MerchantChangeRequest $request, string $event): void
    {
        $merchant = Merchant::query()->find($request->merchant_id);
        if ($merchant) {
            app(Notify::class)->toMerchant($merchant, $event);
        }
    }

    /** The current data stays; the request's new files are deleted. */
    public static function reject(MerchantChangeRequest $request, string $reason): void
    {
        $unused = DB::transaction(function () use ($request, $reason) {
            [$merchant, $fresh] = self::lock($request);
            $fresh->forceFill([
                'status' => ReviewStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => Auth::guard('admin')->id(),
                'reviewed_at' => now(),
            ])->save();
            Audit::record('merchant.change_reject', $merchant, null, $reason);

            return array_column($fresh->documents, 'path');
        });

        Storage::disk('local')->delete($unused);
        self::tell($request, 'change_rejected');
    }

    /** @return array{0: Merchant, 1: MerchantChangeRequest} */
    private static function lock(MerchantChangeRequest $request): array
    {
        $merchant = Merchant::query()->whereKey($request->merchant_id)->where('is_owner', false)->lockForUpdate()->first();
        $fresh = MerchantChangeRequest::query()->whereKey($request->id)->lockForUpdate()->first();
        // The merchant took it back or replaced it while the page was open.
        if (! $merchant || ! $fresh || $fresh->status !== ReviewStatus::Pending || $fresh->updated_at->ne($request->updated_at)) {
            throw new StaleState(__('admin.changes.stale'));
        }

        return [$merchant, $fresh];
    }
}
