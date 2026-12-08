<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in · Room Rental Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Kantumruy Pro', 'Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                },
            },
        };
    </script>
</head>
<body class="min-h-screen bg-slate-950 font-sans text-slate-800">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-md">
            <div class="mb-7 text-center text-white">
                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-500 text-2xl shadow-lg shadow-indigo-950/40">
                    <i class="fa-solid fa-building"></i>
                </div>
                <h1 class="text-2xl font-bold">Room Rental Management</h1>
                <p class="mt-1 text-sm text-slate-400">Sign in to manage your property</p>
            </div>

            <section class="rounded-2xl bg-white p-7 shadow-2xl shadow-black/20 sm:p-8">
                <h2 class="text-lg font-bold text-slate-900">Welcome back</h2>
                <p class="mt-1 text-sm text-slate-500">Enter your account details to continue.</p>

                @if ($errors->any())
                    <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('login.store') }}" method="POST" class="mt-6 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                        Sign In
                    </button>
                </form>

                <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-800">Demo Accounts</h3>
                        <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-700">For testing</span>
                    </div>
                    <div class="mt-3 space-y-3 text-xs">
                        <div class="rounded-lg bg-white p-3">
                            <p class="font-semibold text-slate-800">Owner / Admin</p>
                            <p class="mt-1 text-slate-600">Email: <code>admin@rental.com</code></p>
                            <p class="text-slate-600">Password: <code>1234</code></p>
                        </div>
                        <div class="rounded-lg bg-white p-3">
                            <p class="font-semibold text-slate-800">Staff / Collector</p>
                            <p class="mt-1 text-slate-600">Email: <code>staff@rental.com</code></p>
                            <p class="text-slate-600">Password: <code>1234</code></p>
                        </div>
                    </div>
                </div>
            </section>
            <p class="mt-5 text-center text-xs text-slate-500">Room Rental Management · Secure staff access</p>
        </div>
    </main>
</body>
</html>
