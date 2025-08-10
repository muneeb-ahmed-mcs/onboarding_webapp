@extends('layouts.app')
@section('content')
<h2>Step 5 — Confirm & Provision</h2>
<p>Please review details:</p>
<ul>
  <li>Name: {{ $session->full_name }}</li>
  <li>Email: {{ $session->email }}</li>
  <li>Company: {{ $session->company_name }}</li>
  <li>Subdomain: {{ $session->subdomain }}</li>
  <li>Billing: {{ $session->billing_name }} - {{ $session->billing_country }}</li>
</ul>

<form method="POST" action="{{ route('onboarding.step.post', ['token'=>$session->token,'step'=>5]) }}">
  @csrf
  <button type="submit">Submit and Provision</button>
</form>
@endsection
