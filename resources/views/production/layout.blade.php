@extends('layouts.workspace')
@php
    $workspaceNavigation = ['production.factory' => 'Factory', 'production.delivery' => 'Delivery'];
    $workspaceName = 'Production';
    $workspaceBrand = 'SCGence';
    $workspaceSubtitle = 'production';
    $workspaceHome = route('production.factory');
    $workspaceFooter = 'Sample production data · Separate from warehouse stock and simulation estimates.';
@endphp
@section('content')
    @yield('production-content')
@endsection
