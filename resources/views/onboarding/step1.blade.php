@extends('layouts.app')
@section('content')
<h2>Step 1 — Account Information</h2>
<form method="POST" action="{{ route('onboarding.step.post', ['token'=>$session->token, 'step'=>1]) }}">
  @csrf
  <label>Full name</label>
  <input type="text" name="full_name" value="{{ old('full_name', $session->full_name) }}">
  <label>Email</label>
  <input type="email" name="email" value="{{ old('email', $session->email) }}">
  <button type="submit">Next</button>
</form>
@endsection
