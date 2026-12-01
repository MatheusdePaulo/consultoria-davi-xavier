<?php

namespace App\Http\Controllers\Admin\Leads;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Leads\Actions\RegisterSale;
use App\Domain\Leads\Models\Lead;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Leads\StoreSaleRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

class LeadSaleController extends Controller
{
    public function store(StoreSaleRequest $request, Lead $lead, RegisterSale $registerSale, AuditLogger $audit): RedirectResponse
    {
        $sale = $registerSale->handle(
            $lead,
            $request->amountCents(),
            CarbonImmutable::parse($request->validated('sold_on')),
            $request->user(),
            $request->validated('notes'),
        );

        $audit->record(AuditEvent::SaleRegistered, $sale, ['lead_id' => $lead->id, 'type' => $sale->type->value, 'amount_cents' => $sale->amount_cents]);

        return redirect()->route('admin.leads.show', $lead)->with('status', "{$sale->type->label()} registrada.");
    }
}
