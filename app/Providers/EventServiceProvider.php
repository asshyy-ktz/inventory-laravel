<?php

namespace App\Providers;

use App\Events\LowStockDetected;
use App\Events\PurchaseOrderReceived;
use App\Events\StockAdjusted;
use App\Listeners\CheckReorderPoint;
use App\Listeners\LogAuditTrail;
use App\Listeners\SendAlertNotification;
use App\Listeners\SuggestReorder;
use App\Listeners\UpdateStockLevels;
use App\Listeners\UpdateSupplierMetrics;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event-to-listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        StockAdjusted::class => [
            LogAuditTrail::class,
            CheckReorderPoint::class,
        ],
        PurchaseOrderReceived::class => [
            UpdateSupplierMetrics::class,
            UpdateStockLevels::class,
        ],
        LowStockDetected::class => [
            SendAlertNotification::class,
            SuggestReorder::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
