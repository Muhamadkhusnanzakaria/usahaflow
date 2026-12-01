<?php

namespace App\Http\Controllers\Platform;

use App\Actions\ApproveSubscriptionRequest;
use App\Actions\RejectSubscriptionRequest;
use App\Enums\SubscriptionRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = SubscriptionRequestStatus::tryFrom((string) $request->input('status'));

        $requests = SubscriptionRequest::query()
            ->with(['workspace', 'requestedPlan', 'requester', 'reviewer'])
            ->when($status instanceof SubscriptionRequestStatus, fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('pages.platform.requests.index', [
            'requests' => $requests,
            'status' => $status,
            'pendingCount' => SubscriptionRequest::query()
                ->where('status', SubscriptionRequestStatus::Pending)
                ->count(),
        ]);
    }

    public function approve(
        Request $request,
        SubscriptionRequest $subscriptionRequest,
        ApproveSubscriptionRequest $approve,
    ): RedirectResponse {
        abort_unless($subscriptionRequest->isPending(), 422);

        $approve->handle(
            $subscriptionRequest,
            $request->user(),
            $request->string('review_note')->trim()->toString() ?: null,
        );

        return redirect()
            ->back()
            ->with('status', 'Permintaan dari '.$subscriptionRequest->workspace->name.' disetujui.');
    }

    public function reject(
        Request $request,
        SubscriptionRequest $subscriptionRequest,
        RejectSubscriptionRequest $reject,
    ): RedirectResponse {
        abort_unless($subscriptionRequest->isPending(), 422);

        $reject->handle(
            $subscriptionRequest,
            $request->user(),
            $request->string('review_note')->trim()->toString() ?: null,
        );

        return redirect()
            ->back()
            ->with('status', 'Permintaan dari '.$subscriptionRequest->workspace->name.' ditolak.');
    }
}
