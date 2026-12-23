<?php

namespace App\Merchant;

use App\Admin\StaleState;
use App\Enums\AdminPermission;
use App\Enums\ReviewStatus;
use App\Models\Merchant;
use App\Models\MerchantChangeRequest;
use App\Models\MerchantUser;
use App\Notifications\Inbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * A merchant's request to change its sensitive data (docs/13-merchant.md, part 3.6 b, D-116).
 * The current data stays in use until the super admin approves. One request waits per
 * merchant; a new one replaces it.
 */
final class StoreChanges
{
    /**
     * @param  array<string, mixed>  $data  Only the changed fields (MerchantChangeRequest::FIELDS).
     * @param  array<string, UploadedFile>  $files  New PDF files by type, e.g. ['iban' => file].
     * @param  list<array>  $carried  Files of the waiting request that are kept as they are.
     */
    public static function submit(MerchantUser $user, array $data, array $files, array $carried): MerchantChangeRequest
    {
        $stored = [];
        try {
            [$request, $unused] = DB::transaction(function () use ($user, $data, $files, $carried, &$stored) {
                $merchant = Merchant::query()->whereKey($user->merchant_id)->lockForUpdate()->firstOrFail();
                $request = $merchant->pendingChange()->lockForUpdate()->first();
                $before = $request?->documents ?? [];

                $documents = array_values(array_filter($carried, fn ($d) => ! isset($files[$d['type']])));
                foreach ($files as $type => $file) {
                    $stored[] = $path = $file->store('merchant-documents/'.$merchant->id, 'local');
                    $documents[] = [
                        'type' => $type,
                        'path' => $path,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'size' => $file->getSize(),
                    ];
                }

                if (! $request) {
                    $request = new MerchantChangeRequest;
                    $request->merchant()->associate($merchant);
                }
                $request->fill(['data' => $data, 'documents' => $documents]);
                $request->merchant_user_id = $user->id;
                $request->save();

                $kept = array_column($documents, 'path');

                return [$request, array_values(array_diff(array_column($before, 'path'), $kept))];
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }

        Storage::disk('local')->delete($unused);

        // A new request tells the admins; changing one that waits sends nothing new (docs/15-pre-launch.md, part 9.2).
        if ($request->wasRecentlyCreated) {
            app(Inbox::class)->admins('notifications.admin.change_request', ['name' => $request->merchant->trade_name], route('admin.merchants.show', $request->merchant_id, absolute: false), AdminPermission::Review);
        }

        return $request;
    }

    /** Take back the waiting request; its new files are deleted. */
    public static function withdraw(MerchantUser $user): void
    {
        $paths = DB::transaction(function () use ($user) {
            $request = MerchantChangeRequest::query()->where('merchant_id', $user->merchant_id)
                ->where('status', ReviewStatus::Pending)->lockForUpdate()->first()
                ?? throw new StaleState(__('merchant.changes.stale'));
            $request->delete();

            return array_column($request->documents, 'path');
        });

        Storage::disk('local')->delete($paths);
    }
}
