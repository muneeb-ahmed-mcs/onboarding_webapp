@extends('layouts.app')
@section('content')
<h2>Step 2 — Password</h2>
<form method="POST" action="{{ route('onboarding.step.post', ['token'=>$session->token,'step'=>2]) }}">
  @csrf
  <label>Password</label>
  <input type="password" name="password">
  <label>Confirm Password</label>
  <input type="password" name="password_confirmation">
  <button type="submit">Next</button>
</form>
@endsection
