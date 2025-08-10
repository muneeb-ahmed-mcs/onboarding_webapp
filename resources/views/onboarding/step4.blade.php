@extends('layouts.app')
@section('content')
<h2>Step 4 — Billing</h2>
<form method="POST" action="{{ route('onboarding.step.post', ['token'=>$session->token,'step'=>4]) }}">
  @csrf
  <label>Billing Name</label>
  <input type="text" name="billing_name" value="{{ old('billing_name', $session->billing_name) }}">
  <label>Address</label>
  <textarea name="billing_address">{{ old('billing_address', $session->billing_address) }}</textarea>
  <label>Country</label>
  <input type="text" name="billing_country" value="{{ old('billing_country', $session->billing_country) }}">
  <label>Phone</label>
  <input type="text" name="billing_phone" value="{{ old('billing_phone', $session->billing_phone) }}">
  <button type="submit">Next</button>
</form>
@endsection
