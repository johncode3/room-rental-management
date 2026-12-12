<!DOCTYPE html>
<html lang="km">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Room Rental Management' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Kantumruy Pro', 'Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        khmer: ['Kantumruy Pro', 'Inter', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            flatpickr('input[type="date"]', {
                altInput: true,
                altFormat: "d/m/Y",
                dateFormat: "Y-m-d",
                allowInput: true
            });
        });
    </script>
</head>
<body class="bg-gray-100 font-sans text-gray-800 antialiased">
    <div class="flex h-screen overflow-hidden">

        <aside class="w-64 bg-slate-900 text-white flex flex-col flex-shrink-0">
            <div class="h-16 flex items-center px-6 bg-slate-950 font-bold text-lg tracking-wider border-b border-slate-800">
                <i class="fa-solid fa-building text-indigo-400 mr-3 text-xl"></i>
                <span>ប្រព័ន្ធ<span class="text-indigo-400">​គ្រប់គ្រងបន្ទប់ជួល</span></span>
            </div>

            <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
                <a href="{{ route('dashboard') }}"
                   class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-chart-line w-6 text-base"></i>
                    <span>ផ្ទាំងគ្រប់គ្រង</span>
                </a>

                <a href="{{ route('rooms.index') }}"
                   class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('rooms.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-door-open w-6 text-base"></i>
                    <span>គ្រប់គ្រងបន្ទប់</span>
                </a>

                <a href="{{ route('contracts.index') }}"
                   class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('contracts.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-file-contract w-6 text-base"></i>
                    <span>កិច្ចសន្យា និងអ្នកជួល</span>
                </a>

                <a href="{{ route('invoices.index') }}"
                   class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('invoices.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-bolt w-6 text-base"></i>
                    <span>កុងទ័រ និងវិក្កយបត្រ</span>
                </a>

                @if (auth()->user()->role === 'admin')
                    <a href="{{ route('reports.index') }}"
                       class="flex items-center px-4 py-3 rounded-lg text-sm font-medium transition {{ request()->routeIs('reports.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <i class="fa-solid fa-chart-pie w-6 text-base"></i>
                        <span>របាយការណ៍ហិរញ្ញវត្ថុ</span>
                    </a>
                @endif
            </nav>

            <div class="border-t border-slate-800 bg-slate-950 p-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-500 text-sm font-bold text-white">
                        {{ collect(explode(' ', trim(auth()->user()->name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ auth()->user()->role === 'admin' ? 'bg-indigo-400/20 text-indigo-200' : 'bg-emerald-400/20 text-emerald-200' }}">
                            {{ auth()->user()->role === 'admin' ? 'ម្ចាស់ផ្ទះ (Admin)' : 'បុគ្គលិក' }}
                        </span>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-slate-300 transition hover:bg-slate-800 hover:text-white">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span>ចាកចេញ</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8">
                <div class="text-sm text-gray-500 font-medium">
                    ប្រព័ន្ធគ្រប់គ្រងបន្ទប់ជួល
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-xs bg-emerald-100 text-emerald-800 font-semibold px-2.5 py-1 rounded-full flex items-center">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5"></span> កំពុងដំណើរការ
                    </span>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-8 bg-gray-50">
                @yield('content')
            </main>
        </div>

    </div>
</body>
</html>