@php
    $sweetAlertMessages = [];

    if (session()->has('success')) {
        $sweetAlertMessages[] = [
            'icon' => 'success',
            'title' => 'Success',
            'text' => session('success'),
        ];
    }

    if (session()->has('error')) {
        $sweetAlertMessages[] = [
            'icon' => 'error',
            'title' => 'Something went wrong',
            'text' => session('error'),
        ];
    }

    if (session()->has('status')) {
        $sweetAlertMessages[] = [
            'icon' => 'success',
            'title' => 'Success',
            'text' => session('status'),
        ];
    }

    if ($errors->any()) {
        $sweetAlertMessages[] = [
            'icon' => 'error',
            'title' => 'Please check the form',
            'text' => $errors->all(),
        ];
    }
@endphp

@if($sweetAlertMessages)
    <script type="application/json" id="sweetAlertMessages">@json($sweetAlertMessages)</script>
@endif
