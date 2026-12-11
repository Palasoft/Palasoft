@extends('layouts.app')
@section('content')
<div style="max-width:500px;margin:20px auto;padding:20px;background:#fff;border-radius:10px;font-family:sans-serif">
<a href="{{ route('dashboard') }}" style="cursor:pointer">← Back to Dashboard</a>
<h2>+ Add Item</h2>
<form method="POST" action="{{ route('items.store') }}">@csrf
<label>Name (e.g 12.5kg)</label>
<input name="name" required autofocus style="width:100%;padding:12px;margin:8px 0;border:1px solid #ccc;border-radius:8px;cursor:text;box-sizing:border-box">
<label>Price</label>
<input name="price" type="number" required style="width:100%;padding:12px;margin:8px 0;border:1px solid #ccc;border-radius:8px;cursor:text;box-sizing:border-box">
<button style="width:100%;padding:14px;background:#fd7e14;color:#fff;border:none;border-radius:8px;cursor:pointer">Save Item</button>
</form>
</div>
@endsection