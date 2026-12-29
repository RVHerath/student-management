<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudentHub | Management Portal</title>
    <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.9-dist/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/premium-ui.css') }}">
    @include('components.sweetalert-styles')
    @if(request()->routeIs('dashboard'))
        <link rel="stylesheet" href="{{ asset('assets/pages/admin/dashboard/css/dashboard.css') }}">
    @endif
    <link id="appearanceThemeStyles" rel="stylesheet" href="{{ asset('assets/css/shared/night-glass.css') }}?v=2">
    <link id="motionThemeStyles" rel="stylesheet" href="{{ asset('assets/css/shared/emerald-motion.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/campus-dashboard.css') }}?v=21">
    <link rel="stylesheet" href="{{ asset('assets/css/shared/sinhala.css') }}?v=3">
</head>
<body>
<div class="sidebar-scrim" data-sidebar-close></div>
