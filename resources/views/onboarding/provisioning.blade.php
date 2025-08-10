@extends('layouts.app')
@section('content')
<h2>Provisioning started</h2>
<p>Your tenant is being provisioned. You will be redirected to <strong>{{ $session->subdomain }}.{{ request()->getHost() }}</strong> once ready. Check your email (if provided) for updates.</p>
@endsection
