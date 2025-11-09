{{-- resources/views/demo/index.blade.php --}}
@extends('demo.layout')

@section('title','HSL Labs Demo')

@section('content')
  <h1 class="text-3xl font-semibold">HSL Labs Demo</h1>
  <p class="text-sm text-gray-600">Minimal dashboard without Vite.</p>

{{-- Top summary --}}
<div class="grid md:grid-cols-4 gap-4 mt-6">
  <div class="p-4 bg-white rounded-lg shadow">
    <div class="text-sm text-gray-500">Patients</div>
    <div class="text-lg font-medium">{{ $patientsCount ?? '—' }}</div>
  </div>
  <div class="p-4 bg-white rounded-lg shadow">
    <div class="text-sm text-gray-500">Products</div>
    <div class="text-lg font-medium">{{ $productsCount ?? '—' }}</div>
  </div>
  <div class="p-4 bg-white rounded-lg shadow">
    <div class="text-sm text-gray-500">On-hand Units</div>
    <div class="text-lg font-medium">{{ $onHand ?? '—' }}</div>
  </div>
  <div class="p-4 bg-white rounded-lg shadow">
    <div class="text-sm text-gray-500">Pending Renewals</div>
    <div class="text-lg font-medium text-red-600">{{ $pendingRenewals ?? 0 }}</div>
  </div>
</div>

  {{-- Subscriptions (with Renew buttons) --}}
  <div class="bg-white rounded-lg shadow mt-6 overflow-hidden">
    <div class="px-4 py-3 border-b">
      <h2 class="text-lg font-semibold">Recent Subscriptions</h2>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-2 text-left">ID</th>
            <th class="px-4 py-2 text-left">Patient</th>
            <th class="px-4 py-2 text-left">Product</th>
            <th class="px-4 py-2 text-left">Qty</th>
            <th class="px-4 py-2 text-left">Status</th>
            <th class="px-4 py-2 text-left">Next Renewal</th>
            <th class="px-4 py-2"></th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @foreach ($subscriptions as $s)
          <tr>
            <td class="px-4 py-2">{{ $s->id }}</td>
            <td class="px-4 py-2">{{ $s->patient->user->name ?? $s->patient->id }}</td>
            <td class="px-4 py-2">{{ $s->product->name ?? $s->product_id }}</td>
            <td class="px-4 py-2">{{ $s->qty ?? 1 }}</td>
            <td class="px-4 py-2">{{ $s->status instanceof \UnitEnum ? $s->status->value : $s->status }}</td>
            <td class="px-4 py-2">
              {{ $s->next_renewal_at ?? $s->next_renewal_date ?? '—' }}
            </td>
            <td class="px-4 py-2 text-right">
              <form method="POST" action="{{ route('demo.renew', $s) }}">
                @csrf
                <button class="px-3 py-1.5 rounded-md bg-indigo-600 text-white hover:bg-indigo-700">
                  Renew
                </button>
              </form>
            </td>
          </tr>
          @endforeach
          @if ($subscriptions->isEmpty())
            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">No subscriptions</td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>

  {{-- Inventory --}}
  <div class="bg-white rounded-lg shadow mt-6 overflow-hidden">
    <div class="px-4 py-3 border-b">
      <h2 class="text-lg font-semibold">Inventory</h2>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-2 text-left">Product</th>
            <th class="px-4 py-2 text-left">Location</th>
            <th class="px-4 py-2 text-left">On Hand</th>
            <th class="px-4 py-2 text-left">Reserved</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @foreach ($inventories as $inv)
          <tr>
            <td class="px-4 py-2">{{ $inv->product->name ?? $inv->product_id }}</td>
            <td class="px-4 py-2">{{ $inv->location->name ?? $inv->location_id }}</td>
            <td class="px-4 py-2">{{ $inv->on_hand }}</td>
            <td class="px-4 py-2">{{ $inv->reserved ?? 0 }}</td>
          </tr>
          @endforeach
          @if ($inventories->isEmpty())
            <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No inventory</td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>

  {{-- Invoices --}}
  <div class="bg-white rounded-lg shadow mt-6 overflow-hidden">
    <div class="px-4 py-3 border-b">
      <h2 class="text-lg font-semibold">Recent Invoices</h2>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-2 text-left">#</th>
            <th class="px-4 py-2 text-left">Subscription</th>
            <th class="px-4 py-2 text-left">Patient</th>
            <th class="px-4 py-2 text-left">Status</th>
            <th class="px-4 py-2 text-left">Amount</th>
            <th class="px-4 py-2 text-left">Balance</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @foreach ($invoices as $inv)
          <tr>
            <td class="px-4 py-2">{{ $inv->invoice_no ?? $inv->id }}</td>
            <td class="px-4 py-2">{{ $inv->subscription_id }}</td>
            <td class="px-4 py-2">{{ optional($inv->subscription->patient->user ?? null)->name ?? '—' }}</td>
            <td class="px-4 py-2">{{ $inv->status instanceof \UnitEnum ? $inv->status->value : $inv->status }}</td>
            <td class="px-4 py-2">{{ number_format($inv->amount_cents/100,2) }} {{ $inv->currency }}</td>
            <td class="px-4 py-2">{{ number_format(($inv->balance_cents ?? 0)/100,2) }} {{ $inv->currency }}</td>
          </tr>
          @endforeach
          @if ($invoices->isEmpty())
            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No invoices</td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>

  {{-- Payments --}}
  <div class="bg-white rounded-lg shadow mt-6 overflow-hidden">
    <div class="px-4 py-3 border-b">
      <h2 class="text-lg font-semibold">Recent Payments</h2>
    </div>
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-2 text-left">ID</th>
            <th class="px-4 py-2 text-left">Invoice</th>
            <th class="px-4 py-2 text-left">Status</th>
            <th class="px-4 py-2 text-left">Amount</th>
            <th class="px-4 py-2 text-left">Processed At</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          @foreach ($payments as $p)
          <tr>
            <td class="px-4 py-2">{{ $p->id }}</td>
            <td class="px-4 py-2">{{ $p->invoice_id }}</td>
            <td class="px-4 py-2">{{ $p->status instanceof \UnitEnum ? $p->status->value : $p->status }}</td>
            <td class="px-4 py-2">{{ number_format($p->amount_cents/100,2) }} {{ $p->currency }}</td>
            <td class="px-4 py-2">{{ $p->processed_at }}</td>
          </tr>
          @endforeach
          @if ($payments->isEmpty())
            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No payments</td></tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>
@endsection
