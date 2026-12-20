<?php

namespace App\Exports;

use App\Models\Deal;
use App\Models\Enquiry;
use App\Models\Host;

/** The rows behind the "Export to Excel" buttons. ArrayExport makes each cell safe for a spreadsheet. */
class Lists
{
    public static function brokers(): ArrayExport
    {
        $rows = Host::with('user')->withCount('islands')->where('is_broker', true)->orderBy('display_name')->get()
            ->map(fn (Host $h) => [$h->display_name, $h->user?->name, $h->user?->email, $h->language, Host::PERMISSION[$h->permission_status] ?? $h->permission_status, $h->islands_count, $h->commission_percent, $h->rent_commission_percent, $h->agreement_accepted_at?->toDateString()])->all();

        return new ArrayExport(['Broker', 'Contact', 'Email', 'Language', 'Permission', 'Islands', 'Sale %', 'Rental %', 'Agreement'], $rows);
    }

    public static function enquiries(): ArrayExport
    {
        $rows = Enquiry::with('island')->latest()->limit(5000)->get()
            ->map(fn (Enquiry $e) => [$e->created_at->toDateString(), $e->name, $e->email, $e->phone, $e->island?->getTranslation('title', 'en'), $e->type, $e->status, $e->message])->all();

        return new ArrayExport(['Date', 'Name', 'Email', 'Phone', 'Island', 'Type', 'Status', 'Message'], $rows);
    }

    public static function deals(): ArrayExport
    {
        $rows = Deal::with(['island', 'host'])->latest()->limit(5000)->get()
            ->map(fn (Deal $d) => [$d->created_at->toDateString(), $d->buyer_name, $d->buyer_email, $d->island?->getTranslation('title', 'en'), $d->host?->display_name, Deal::STAGES[$d->stage] ?? $d->stage, $d->currency, $d->sale_value, $d->commission_percent, $d->commission_amount, $d->paid_on?->toDateString()])->all();

        return new ArrayExport(['Date', 'Buyer', 'Email', 'Island', 'Broker', 'Stage', 'Currency', 'Value', 'Commission %', 'Commission', 'Paid on'], $rows);
    }
}
