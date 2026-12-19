<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentHub | Management Portal</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/dashboard.css') }}">
    @include('components.sweetalert-styles')
    @if(request()->routeIs('dashboard'))
        <link rel="stylesheet" href="{{ asset('assets/pages/admin/dashboard/css/dashboard.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/css/shared/premium-ui.css') }}">
</head>
<body>
<div class="sidebar-scrim" data-sidebar-close></div>
