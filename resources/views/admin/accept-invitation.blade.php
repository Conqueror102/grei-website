<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Accept your invitation — GREI Administration</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-[#F5F5F5] min-h-screen text-[#111111] px-6 py-16">
    <main class="max-w-md mx-auto bg-white border border-[#EAEAEA] p-8 sm:p-10">
        <img src="{{ asset('images/brand/grei-mark-dark-tight.png') }}" alt="GREI" class="h-12 w-auto mb-8">
        <h1 class="text-2xl font-medium">Accept your invitation</h1>
        <p class="mt-3 text-sm text-[#737373] leading-relaxed">Create your account for {{ $invitation->email }}. You will set up two-factor authentication after signing in.</p>
        @if ($errors->any())<div role="alert" class="mt-5 text-sm text-red-700">{{ $errors->first() }}</div>@endif
        <form action="{{ route('admin.invitation.store', $token) }}" method="POST" class="mt-7 space-y-5">
            @csrf
            <label class="block"><span class="zr-label">Full name</span><input name="name" autocomplete="name" value="{{ old('name') }}" required maxlength="255" class="zr-input"></label>
            <label class="block"><span class="zr-label">Password</span><input type="password" name="password" autocomplete="new-password" minlength="14" required class="zr-input"><span class="block mt-2 text-xs text-[#737373]">Use at least 14 characters. A password manager or long passphrase is recommended.</span></label>
            <label class="block"><span class="zr-label">Confirm password</span><input type="password" name="password_confirmation" autocomplete="new-password" minlength="14" required class="zr-input"></label>
            <button type="submit" class="zr-btn-dark w-full justify-center">Create my account</button>
        </form>
    </main>
</body>
</html>
