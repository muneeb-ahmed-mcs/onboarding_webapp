@extends('layouts.app')
@section('content')
<h2>Tenants</h2>
<table>
  <thead><tr><th>ID</th><th>Name</th><th>Subdomain</th><th>Status</th></tr></thead>
  <tbody>
    @foreach($tenants as $t)
      <tr>
        <td>{{ $t->id }}</td>
        <td>{{ $t->name }}</td>
        <td>{{ $t->subdomain }}</td>
        <td>{{ $t->status }}</td>
      </tr>
    @endforeach
  </tbody>
</table>
@endsection
