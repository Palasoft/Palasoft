@extends('layouts.app')
@section('content')
<div style="max-width:800px;margin:20px auto;padding:20px;background:#fff;border-radius:10px;font-family:sans-serif">
<a href="{{ route('dashboard') }}">← Back to Dashboard</a>
<h2>🧯 Manage Items</h2>
<a href="{{ route('items.create') }}" style="background:#fd7e14;color:#fff;padding:10px 15px;border-radius:8px;text-decoration:none">+ Add Item</a>
<table style="width:100%;margin-top:15px;border-collapse:collapse">
<tr>
  <th style="text-align:left;border-bottom:1px solid #ddd;padding:8px">Name</th>
  <th style="text-align:left;border-bottom:1px solid #ddd;padding:8px">Price</th>
</tr>
@foreach($items as $i)
<tr>
  <td style="padding:8px;border-bottom:1px solid #eee;text-align:left">{{ $i->size_name ?? $i->name ?? $i->size_kg ?? '-' }}</td>
  <td style="padding:8px;border-bottom:1px solid #eee;text-align:left">₦{{ number_format($i->price) }}</td>
</tr>
@endforeach
</table>
</div>
@endsection