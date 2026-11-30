<?php

namespace App\Http\Controllers;

use App\Models\PoolFundingRequest;
use App\Models\Transaction;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function transaction(Transaction $transaction): StreamedResponse
    {
        abort_unless(auth()->user()->company_id === $transaction->user->company_id, 404);
        abort_unless(auth()->user()->isChecker() || auth()->id() === $transaction->user_id, 403);

        return $this->viewAttachment($transaction->attachment_path);
    }

    public function poolFunding(PoolFundingRequest $poolFundingRequest): StreamedResponse
    {
        abort_unless(auth()->user()->company_id === $poolFundingRequest->company_id, 404);
        abort_unless(auth()->user()->isChecker() || auth()->id() === $poolFundingRequest->requested_by, 403);

        return $this->viewAttachment($poolFundingRequest->attachment_path);
    }

    private function viewAttachment(?string $path): StreamedResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
