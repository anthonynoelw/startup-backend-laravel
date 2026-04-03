<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Email verification completed') }} – {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] min-h-screen flex items-center justify-center p-6">
<main class="w-full max-w-md">
    <div class="bg-white dark:bg-[#161615] shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d] rounded-lg p-6 lg:p-8 text-center">
        <h1 class="text-xl font-medium mb-2">{{ __('Email verification completed') }}</h1>
        <p class="text-sm text-[#706f6c] dark:text-[#A1A09A]">
            {{ __('Your email has been verified. You can now return to the app.') }}
        </p>
    </div>
</main>
</body>
</html>
