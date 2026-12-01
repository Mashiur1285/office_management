<?php

namespace App\Providers;

use App\Models\Agent;
use App\Models\AirlineTicket;
use App\Models\BdCompany;
use App\Models\Client;
use App\Models\DocumentHolderType;
use App\Models\ForeignCompany;
use App\Models\HotelBooking;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\OfficeStaff;
use App\Models\OtherService;
use App\Models\Quotation;
use App\Models\TourPackage;
use App\Models\TransportBooking;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        $morphMap = [
            'agency_user' => OfficeStaff::class,
            'agency' => OfficeStaff::class,
            'agent' => Agent::class,
            'airline_ticket' => AirlineTicket::class,
            'bd_company' => BdCompany::class,
            'client' => Client::class,
            'foreign_company' => ForeignCompany::class,
            'credit_note' => CreditNote::class,
            'invoice' => Invoice::class,
            'quotation' => Quotation::class,
            'user' => User::class,

            // Service modules
            'visa_application'   => VisaApplication::class,
            'hotel_booking'      => HotelBooking::class,
            'transport_booking'  => TransportBooking::class,
            'tour_package'       => TourPackage::class,
            'other_service'      => OtherService::class,
        ];

        if (Schema::hasTable('document_holder_types')) {
            DocumentHolderType::query()
                ->pluck('value')
                ->each(function ($value) use (&$morphMap) {
                    if (!isset($morphMap[$value])) {
                        $morphMap[$value] = OfficeStaff::class;
                    }
                });
        }

        Relation::enforceMorphMap($morphMap);
    }
}
