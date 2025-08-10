@extends('layouts.app')
@section('content')
<h2>Step 3 — Company Details</h2>
<form method="POST" action="{{ route('onboarding.step.post', ['token'=>$session->token,'step'=>3]) }}">
  @csrf
  <label>Company Name</label>
  <input type="text" name="company_name" value="{{ old('company_name', $session->company_name) }}">
  <label>Subdomain</label>
  <input type="text" name="subdomain" value="{{ old('subdomain', $session->subdomain) }}">
  <button type="submit">Next</button>
</form>
@endsection
