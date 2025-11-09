<?php

namespace App\Http\Controllers;

use App\Actions\Billing\ProcessRenewal;
use App\Actions\Demo\GetDashboardData;
use App\Contracts\Repositories\DashboardMetricsRepository;
use App\Models\Subscription;
use App\Support\DTOs\RenewSubscriptionDto;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DemoController extends Controller
{
    use AuthorizesRequests;

    /**
     * Provider dashboard: thin controller that delegates to a query action + metrics repo.
     */
    public function index(GetDashboardData $getDashboardData, DashboardMetricsRepository $metrics): View
    {
        $user = Auth::user();

        // Lists + provider via service (uses repositories internally)
        $vm        = $getDashboardData->handle($user);
        $provider  = $vm->provider;
        $providerId = $provider?->id;

        // Counts via DashboardMetricsRepository
        $patientsCount   = $metrics->countPatientsForProvider($providerId);
        $productsCount   = $metrics->countProductsForProvider($providerId);
        $onHand          = $metrics->sumOnHandForProvider($providerId);
        $pendingRenewals = $metrics->countPendingRenewalsForProvider($providerId);

        return view('demo.index', array_merge($vm->toArray(), [
            'patientsCount'   => $patientsCount,
            'productsCount'   => $productsCount,
            'onHand'          => $onHand,
            'pendingRenewals' => $pendingRenewals,
        ]));
    }

    /**
     * Trigger subscription renewal from the demo UI.
     * Route is behind auth; ownership enforced by SubscriptionPolicy@renew.
     */
    public function renew(Subscription $subscription, ProcessRenewal $processRenewal): RedirectResponse
    {
        $this->authorize('renew', $subscription);

        // DTO supports int|string (UUID/PK)
        $dto = new RenewSubscriptionDto(subscriptionId: $subscription->id);

        // Business logic delegated to Action
        $invoice = $processRenewal($dto);

        return redirect()
            ->route('demo.index')
            ->with('status', "Renewed. Invoice #{$invoice->id} created.");
    }
}
