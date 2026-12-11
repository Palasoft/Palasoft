@extends('layouts.app')
@section('title', 'Sale Success #' . ($sale->sale_no ?? $sale->id))
@section('content')
@php
    $storeName = "Naira Till";
    $storeAddress = "Port Harcourt, Rivers State";
    $storePhone = "0701-586-4403|0810-498-8986|0818-693-5419";
    $storePhone2 = "0905-709-8780";
    $storeEmail = "collinsbukka@gmail.com";
    // ✅ EXACT from photo
    $accountBank = "Stanbic Bank";
    $accountNo = "0032695091";
    $accountName = "Collins Bukka";
    $poweredBy = "Naira Till";
    $poweredByPhone = "08037637884";

    $subtotal = $sale->subtotal ?? 0;
    // Photo order: Vat 7.5% first, then Consumption Tax 4%
    $vat = $subtotal * 0.075;
    $consumption_tax = $subtotal * 0.04;
    $grand_total = $subtotal + $vat + $consumption_tax;
    $lines = $items ?? $sale->items ?? $sale->saleItems ?? collect();
    $totalQty = collect($lines)->sum(function($it){ return $it->qty ?? $it->quantity ?? 1; });
    // ✅ DYNAMIC Sales Person - picks actual user, never hardcoded
    $salesPerson = $sale->sold_by
        ?? $sale->cashier_name
        ?? $sale->user?->name
        ?? auth()->user()->name
        ?? '-';
    $payment = ucfirst($sale->payment_method ?? 'Cash');
@endphp

{{-- ========== SCREEN VIEW - Success Page ========== --}}
<div id="screen-view" class="max-w-[800px] mx-auto px-4 py-6">
    <div class="bg-white p-6 rounded-lg shadow">
        <div class="flex gap-2 mb-4">
            <a href="{{ route('sales.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded text-sm font-bold">← New Sale</a>
            <a href="#" class="bg-gray-600 text-white px-4 py-2 rounded text-sm font-bold opacity-50">📊 Daily Report — soon</a>
        </div>

        <div class="text-center mb-5">
            <div class="text-[48px] leading-none">✅</div>
            <h2 class="text-xl font-bold text-green-600 m-0">Sale Completed Successfully</h2>
            <p class="text-gray-500">Receipt #: <b>{{ $sale->sale_no ?? $sale->id }}</b></p>
        </div>

        <div class="bg-green-100 border border-green-300 text-green-800 p-3 rounded mb-4 text-sm">
            🖨️ Receipt go print automatically. If e no show, click <button onclick="window.print()" class="font-bold underline">Reprint Receipt</button>
        </div>

        <p><b>Customer:</b> {{ $sale->customer_name ?? 'Walk-in' }}</p>
        <p><b>Date:</b> {{ \Carbon\Carbon::parse($sale->sale_date ?? $sale->created_at)->format('d-m-Y H:i') }}</p>
        <p><b>Sold By:</b> {{ $salesPerson }}</p>
        <p><b>Payment:</b> {{ $payment }}</p>

        <table class="w-full border-collapse my-4 text-sm">
            <thead>
                <tr class="bg-gray-50">
                    <th class="border-b p-2.5 text-left">Item</th>
                    <th class="border-b p-2.5 text-center">Qty</th>
                    <th class="border-b p-2.5 text-right">Rate</th>
                    <th class="border-b p-2.5 text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lines as $it)
                <tr>
                    <td class="border-b p-2.5">{{ $it->item_name ?? $it->item->name ?? $it->size_name ?? 'Item' }}</td>
                    <td class="border-b p-2.5 text-center">{{ $it->qty ?? $it->quantity ?? 1 }}</td>
                    <td class="border-b p-2.5 text-right">₦{{ number_format($it->price ?? $it->unit_price ?? 0, 2) }}</td>
                    <td class="border-b p-2.5 text-right">₦{{ number_format($it->subtotal ?? $it->total ?? (($it->price ?? $it->unit_price ?? 0) * ($it->qty ?? $it->quantity ?? 1)), 2) }}</td>
                </tr>
                @empty
                <tr><td colspan="4" class="p-4 text-center text-gray-500">No items</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="w-[300px] ml-auto text-sm">
            <div class="flex justify-between py-1"><span>Total Cost:</span><span>₦{{ number_format($subtotal, 2) }}</span></div>
            <div class="flex justify-between py-1"><span>Vat 7.5%:</span><span>₦{{ number_format($vat, 2) }}</span></div>
            <div class="flex justify-between py-1"><span>Consumption Tax 4%:</span><span>₦{{ number_format($consumption_tax, 2) }}</span></div>
            <div class="flex justify-between font-bold text-[18px] text-green-600 border-t-2 border-green-600 pt-2"><span>Total Due:</span><span>₦{{ number_format($grand_total, 2) }}</span></div>
        </div>

        <div class="text-center mt-8">
            <button onclick="window.print()" class="bg-blue-600 text-white px-5 py-3 rounded font-bold">🖨️ Reprint Receipt</button>
            <a href="{{ route('sales.index') }}" class="bg-green-600 text-white px-5 py-3 rounded font-bold inline-block">+ New Sale</a>
        </div>
    </div>
</div>

{{-- ========== PRINT VIEW - 80mm Thermal Slip - Photo Format - hidden on screen ========== --}}
<div id="thermal-receipt">
    <div class="t-center">
        <div class="t-store">{{ $storeName }}</div>
        <div class="t-small">{{ $storeAddress }}</div>
        <div class="t-small">{{ $storePhone }}</div>
        <div class="t-small">{{ $storePhone2 }}</div>
    </div>
    <div class="t-line">________________________________</div>
    <div class="t-left t-small">
        <div>Receipt #: {{ $sale->sale_no ?? $sale->id }}</div>
        <div>Date: {{ \Carbon\Carbon::parse($sale->sale_date ?? $sale->created_at)->format('d-m-Y H:i') }}</div>
        <div>Customer: {{ $sale->customer_name ?? 'Walk-in' }}</div>
    </div>
    <div class="t-left t-small">Sales Person: {{ $salesPerson }} &nbsp; Payment: {{ $payment }}</div>
    <div class="t-line">________________________________</div>

    <table class="t-table">
        <tr class="t-head"><td>Item</td><td class="t-center">Qty</td><td class="t-right">Rate</td><td class="t-right">Amount</td></tr>
        @forelse($lines as $it)
        <tr>
            <td>{{ $it->item_name ?? $it->item->name ?? $it->size_name ?? 'Item' }}</td>
            <td class="t-center">{{ $it->qty ?? $it->quantity ?? 1 }}</td>
            <td class="t-right">{{ number_format($it->price ?? $it->unit_price ?? 0, 0) }}</td>
            <td class="t-right">{{ number_format($it->subtotal ?? $it->total ?? (($it->price ?? $it->unit_price ?? 0) * ($it->qty ?? $it->quantity ?? 1)), 0) }}</td>
        </tr>
        @empty
        <tr><td colspan="4">No items</td></tr>
        @endforelse
    </table>

    <div class="t-line">________________________________</div>
    <div class="t-row t-small"><span>Items: &nbsp; {{ count($lines) }};</span><span>Qty: &nbsp; {{ $totalQty }}</span><span></span></div>
    <div class="t-line">________________________________</div>

    <div class="t-left">
        <div class="t-row"><span>Total Cost:</span><span>N{{ number_format($subtotal, 2) }}</span></div>
        <div class="t-row"><span>Vat:</span><span>N{{ number_format($vat, 2) }}</span></div>
        <div class="t-row"><span>Consumption Tax:</span><span>N{{ number_format($consumption_tax, 2) }}</span></div>
    </div>

    <div class="t-row t-total"><span>Total Due :</span><span>N{{ number_format($grand_total, 2) }}</span></div>

    <div class="t-center t-thank">
        <div>Thank you for your patronage.</div>
        <div>Please, No refund after purchase.</div>
    </div>

    <div class="t-center t-account">
        <div class="t-bold t-big">Account Details:</div>
        <div>{{ $accountBank }} {{ $accountNo }}</div>
        <div>{{ $accountName }}</div>
    </div>

    <div class="t-center t-small">
        <div>0701-586-4403|0810-498-8986|0818-693-5419,</div>
        <div>0905-709-8780|Email:{{ $storeEmail }}</div>
    </div>

    <div class="t-center t-small t-powered">
        <div>Powered by: {{ $poweredBy }}</div>
        <div>({{ $poweredByPhone }})</div>
    </div>
    <div class="t-feed"></div>
</div>

<style>
    #thermal-receipt { display: none; }

    @media print {
        body * { visibility: hidden; }
        #thermal-receipt, #thermal-receipt * { visibility: visible; }
        #thermal-receipt {
            display: block;
            position: absolute;
            left: 0; top: 0;
            width: 80mm;
            font-family: 'Times New Roman', Times, Georgia, serif;
            font-size: 14px;
            line-height: 1.35;
            color: #000;
            background: #fff;
            padding: 2mm 3mm;
            margin: 0;
        }
        #thermal-receipt .t-center { text-align: center; }
        #thermal-receipt .t-left { text-align: left; }
        #thermal-receipt .t-right { text-align: right; }
        #thermal-receipt .t-store { font-size: 20px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
        #thermal-receipt .t-small { font-size: 12px; }
        #thermal-receipt .t-bold { font-weight: bold; }
        #thermal-receipt .t-big { font-size: 17px; }
        #thermal-receipt .t-line { text-align: center; white-space: nowrap; overflow: hidden; margin: 5px 0; }
        #thermal-receipt .t-row { display: flex; justify-content: space-between; }
        #thermal-receipt .t-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        #thermal-receipt .t-table td { padding: 2px 0; vertical-align: top; }
        #thermal-receipt .t-table .t-head td { font-weight: normal; }
        #thermal-receipt .t-total { font-size: 20px; font-weight: 800; margin: 10px 0 14px 0; }
        #thermal-receipt .t-thank { font-style: italic; margin: 14px 0; line-height: 1.4; }
        #thermal-receipt .t-account { margin: 10px 0; line-height: 1.4; }
        #thermal-receipt .t-powered { margin-top: 10px; font-style: italic; }
        #thermal-receipt .t-feed { height: 30px; }

        @page { size: 80mm auto; margin: 0; }
    }
</style>

<script>
    let hasPrinted = false;
    window.addEventListener('load', function(){
        setTimeout(function(){
            if(!hasPrinted){
                hasPrinted = true;
                window.print();
            }
        }, 800);
    });
    document.addEventListener('keydown', function(e){
        if(e.key === 'Enter'){
            window.location.href = "{{ route('sales.index') }}";
        }
    });
</script>
@endsection