<!DOCTYPE html>
<html lang="en" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Lost & Found Desk')</title>
    <meta name="description" content="@yield('description', 'Submit a lost or found item report directly to our Lost & Found desk')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Manrope:wght@600;700;800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        heading: ['"Manrope"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        sans: ['"Public Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                        mono: ['"IBM Plex Mono"', 'ui-monospace', 'SFMono-Regular', 'monospace'],
                    },
                    colors: {
                        navy: {
                            950: '#0C1829',
                            900: '#102138',
                            800: '#162A45',
                            700: '#1F3A5F',
                            600: '#2A4D7C',
                        },
                        sand: {
                            50: '#FAF9F6',
                            100: '#F5F3EE',
                            200: '#EAE6DE',
                            300: '#D6D0C4',
                            400: '#B8B0A2',
                        },
                        signal: {
                            50: '#FEF3EE',
                            100: '#FDE3D7',
                            500: '#E05A2B',
                            600: '#C94B1F',
                            700: '#A83C17',
                        },
                    },
                },
            },
        }
    </script>

    @stack('head')
    <style>
        [x-cloak] { display: none !important; }

        body {
            background-color: #EAE6DE;
            color: #1A1E24;
            font-family: 'Public Sans', ui-sans-serif, system-ui, sans-serif;
        }

        h1, h2, h3, .font-heading {
            font-family: 'Manrope', ui-sans-serif, system-ui, sans-serif;
            letter-spacing: -0.02em;
        }

        .lf-card {
            background-color: #FFFFFF;
            border: 1px solid #D6D0C4;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(22, 42, 69, 0.06);
        }

        .lf-input {
            width: 100%;
            background-color: #FAF9F6;
            border: 1.5px solid #C6BFB2;
            border-radius: 8px;
            padding: 0.6rem 0.85rem;
            font-size: 0.875rem;
            color: #1A1E24;
            transition: border-color 140ms ease, background-color 140ms ease, box-shadow 140ms ease;
        }
        .lf-input::placeholder {
            color: #7A756B;
        }
        .lf-input:hover {
            border-color: #968F82;
        }
        .lf-input:focus {
            outline: none;
            background-color: #FFFFFF;
            border-color: #162A45;
            box-shadow: 0 0 0 3px rgba(22, 42, 69, 0.12);
        }
        .lf-input-error {
            border-color: #C62828;
            background-color: #FEF2F2;
        }
        .lf-input-error:focus {
            border-color: #C62828;
            background-color: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(198, 40, 40, 0.14);
        }

        .btn-signal {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: #E05A2B;
            color: #FFFFFF;
            font-size: 0.875rem;
            font-weight: 700;
            padding: 0.65rem 1.25rem;
            border-radius: 8px;
            border: 1px solid #C94B1F;
            transition: background-color 140ms ease;
            cursor: pointer;
        }
        .btn-signal:hover {
            background-color: #C94B1F;
        }

        .btn-navy {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: #162A45;
            color: #FFFFFF;
            font-size: 0.875rem;
            font-weight: 700;
            padding: 0.65rem 1.25rem;
            border-radius: 8px;
            border: 1px solid #102138;
            transition: background-color 140ms ease;
            cursor: pointer;
        }
        .btn-navy:hover {
            background-color: #1F3A5F;
        }

        .btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: #FFFFFF;
            color: #162A45;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.65rem 1.25rem;
            border-radius: 8px;
            border: 1.5px solid #C6BFB2;
            transition: border-color 140ms ease, background-color 140ms ease;
            cursor: pointer;
        }
        .btn-outline:hover {
            background-color: #F5F3EE;
            border-color: #162A45;
        }

        .btn-danger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background-color: #FEF2F2;
            color: #B91C1C;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0.55rem 1rem;
            border-radius: 8px;
            border: 1.5px solid #FCA5A5;
            transition: background-color 140ms ease, color 140ms ease;
            cursor: pointer;
        }
        .btn-danger:hover {
            background-color: #B91C1C;
            border-color: #B91C1C;
            color: #FFFFFF;
        }
    </style>
</head>
<body class="min-h-full flex flex-col text-[#1A1E24] selection:bg-signal-100 selection:text-navy-900">
    {{-- Full-Bleed Heritage Navy Navbar --}}
    <header x-data="{ mobileOpen: false }" class="sticky top-0 z-40 bg-navy-800 text-white border-b border-navy-950/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                {{-- Brand & Navigation --}}
                <div class="flex items-center gap-9">
                    <a href="{{ auth()->check() && auth()->user()->is_admin ? route('admin.dashboard') : route('home') }}" class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-signal-500 text-white flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                            </svg>
                        </span>
                        <span class="font-heading font-extrabold text-[17px] tracking-tight text-white">
                            Lost &amp; <span class="text-signal-500">Found</span>
                        </span>
                    </a>

                    @if(auth()->check() && auth()->user()->is_admin)
                        {{-- Admin / Staff Console Navigation --}}
                        <nav class="hidden md:flex items-center gap-6 h-16" aria-label="Staff Navigation">
                            <a href="{{ route('admin.dashboard') }}"
                               class="inline-flex items-center h-full text-sm font-semibold border-b-[3px] transition-colors {{ request()->routeIs('admin.dashboard') ? 'border-signal-500 text-white' : 'border-transparent text-slate-300 hover:text-white' }}">
                                Dashboard
                            </a>
                            <a href="{{ route('admin.reports') }}"
                               class="inline-flex items-center h-full text-sm font-semibold border-b-[3px] transition-colors {{ request()->routeIs('admin.reports', 'reports.index', 'reports.show') ? 'border-signal-500 text-white' : 'border-transparent text-slate-300 hover:text-white' }}">
                                All Reports
                            </a>
                            <a href="{{ route('admin.audit-logs') }}"
                               class="inline-flex items-center h-full text-sm font-semibold border-b-[3px] transition-colors {{ request()->routeIs('admin.audit-logs') ? 'border-signal-500 text-white' : 'border-transparent text-slate-300 hover:text-white' }}">
                                Audit Logs
                            </a>
                            <a href="{{ route('home') }}"
                               class="inline-flex items-center h-full text-sm font-semibold border-b-[3px] transition-colors {{ request()->routeIs('home', 'anonymous.create') ? 'border-signal-500 text-white' : 'border-transparent text-slate-300 hover:text-white' }}">
                                Public Form
                            </a>
                        </nav>
                    @else
                        {{-- Public Visitor Navigation (Submission Only) --}}
                        <nav class="hidden md:flex items-center gap-6 h-16" aria-label="Public Navigation">
                            <a href="{{ route('home') }}"
                               class="inline-flex items-center h-full text-sm font-semibold border-b-[3px] transition-colors {{ request()->routeIs('home', 'anonymous.*') ? 'border-signal-500 text-white' : 'border-transparent text-slate-300 hover:text-white' }}">
                                Submit Report
                            </a>
                        </nav>
                    @endif
                </div>

                {{-- Right Actions --}}
                <div class="flex items-center gap-3">
                    @if(auth()->check() && auth()->user()->is_admin)
                        <a href="{{ route('reports.create') }}"
                           class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold bg-signal-500 hover:bg-signal-600 text-white transition-colors">
                            + Log Item
                        </a>

                        @php
                            $unreadCount = auth()->user()->unreadNotifications()->count();
                            $initials = collect(explode(' ', trim(auth()->user()->name)))->map(fn($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
                        @endphp

                        <a href="{{ route('notifications.index') }}"
                           class="relative p-2 rounded-lg text-slate-300 hover:text-white hover:bg-navy-700 transition-colors"
                           title="Notifications">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                            @if($unreadCount > 0)
                                <span class="absolute top-0.5 right-0.5 min-w-[17px] h-[17px] px-1 rounded-full bg-signal-500 text-white font-mono text-[10px] font-bold flex items-center justify-center ring-2 ring-navy-800">
                                    {{ min($unreadCount, 99) }}
                                </span>
                            @endif
                        </a>

                        <div class="relative" x-data="{ open: false }" @click.away="open = false">
                            <button @click="open = !open"
                                    class="flex items-center gap-2 pl-1.5 pr-2 py-1 rounded-lg bg-navy-900/70 border border-navy-700 hover:border-slate-500 transition-colors focus:outline-none">
                                <span class="w-7 h-7 rounded-md bg-amber-400 text-navy-950 text-xs font-extrabold flex items-center justify-center">
                                    {{ $initials }}
                                </span>
                                <span class="hidden sm:inline text-xs font-semibold text-white max-w-[120px] truncate">
                                    {{ auth()->user()->name }}
                                </span>
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="open" x-cloak
                                 class="absolute right-0 mt-2 w-52 bg-white rounded-lg shadow-lg border border-sand-300 py-1 z-50 text-[#1A1E24]">
                                <div class="px-3.5 py-2 border-b border-sand-200">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">Staff / Admin</p>
                                    <p class="text-xs font-bold truncate mt-0.5">{{ auth()->user()->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</p>
                                </div>
                                <a href="{{ route('profile') }}" class="block px-3.5 py-2 text-xs font-semibold hover:bg-sand-100">Profile</a>
                                <a href="{{ route('password.change') }}" class="block px-3.5 py-2 text-xs font-semibold hover:bg-sand-100">Change Password</a>
                                <div class="border-t border-sand-200 mt-1 pt-1">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-3.5 py-2 text-xs font-bold text-red-700 hover:bg-red-50">Logout</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <button @click="mobileOpen = !mobileOpen" type="button"
                                class="md:hidden p-2 rounded-lg text-slate-300 hover:text-white hover:bg-navy-700"
                                aria-label="Menu">
                            <svg x-show="!mobileOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                            </svg>
                            <svg x-show="mobileOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    @else
                        <a href="{{ route('login') }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-bold bg-navy-900 border border-navy-700 text-slate-200 hover:text-white hover:border-slate-500 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
                            Staff Login
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Admin Mobile Nav --}}
        @if(auth()->check() && auth()->user()->is_admin)
            <div x-show="mobileOpen" x-cloak class="md:hidden bg-navy-900 border-t border-navy-700 px-4 py-3 space-y-1">
                <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-md text-sm font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-signal-500 text-white' : 'text-slate-200' }}">Dashboard</a>
                <a href="{{ route('admin.reports') }}" class="block px-3 py-2 rounded-md text-sm font-semibold {{ request()->routeIs('admin.reports') ? 'bg-signal-500 text-white' : 'text-slate-200' }}">All Reports</a>
                <a href="{{ route('reports.create') }}" class="block px-3 py-2 rounded-md text-sm font-semibold {{ request()->routeIs('reports.create') ? 'bg-signal-500 text-white' : 'text-slate-200' }}">Log Walk-in Item</a>
                <a href="{{ route('admin.audit-logs') }}" class="block px-3 py-2 rounded-md text-sm font-semibold {{ request()->routeIs('admin.audit-logs') ? 'bg-signal-500 text-white' : 'text-slate-200' }}">Audit Logs</a>
                <a href="{{ route('home') }}" class="block px-3 py-2 rounded-md text-sm font-semibold text-slate-300">Public Form</a>
            </div>
        @endif
    </header>

    @yield('hero')

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 mt-5">
            <div class="rounded-lg bg-emerald-50 border border-emerald-400 px-4 py-3 flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-sm font-semibold text-emerald-900">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 mt-5">
            <div class="rounded-lg bg-red-50 border border-red-400 px-4 py-3 flex items-start gap-3">
                <svg class="w-5 h-5 text-red-700 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                <div class="space-y-0.5">
                    @foreach($errors->all() as $error)
                        <p class="text-sm font-semibold text-red-900">{{ $error }}</p>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @yield('content')
    </main>

    <footer class="bg-navy-900 text-slate-300 border-t border-navy-950 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
            <div class="flex items-center gap-2 font-semibold text-white">
                <span class="w-2 h-2 rounded-full bg-signal-500"></span>
                Lost &amp; Found Desk · Privacy-Protected Reporting
            </div>
            <p class="text-slate-400">&copy; {{ date('Y') }} Lost &amp; Found Desk. All rights reserved.</p>
        </div>
    </footer>

    {{-- Global Confirmation Modal --}}
    <div x-data="{
            open: false,
            title: 'Confirm Action',
            message: 'Are you sure you want to proceed?',
            confirmLabel: 'Confirm',
            targetForm: null,
            show(detail) {
                this.title = detail.title || 'Confirm Action';
                this.message = detail.message || 'Are you sure you want to proceed?';
                this.confirmLabel = detail.confirmLabel || 'Confirm';
                this.targetForm = detail.form || null;
                this.open = true;
            },
            proceed() {
                this.open = false;
                if (this.targetForm) {
                    this.targetForm.dataset.confirmed = 'true';
                    this.targetForm.submit();
                }
            }
         }"
         x-on:confirm-action.window="show($event.detail)"
         x-on:keydown.escape.window="open = false"
         x-show="open"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-navy-950/60 backdrop-blur-[2px]">
        <div @click.away="open = false" class="lf-card max-w-md w-full p-6 space-y-4">
            <div>
                <h3 class="font-heading text-lg font-extrabold text-navy-900" x-text="title"></h3>
                <p class="text-sm text-slate-600 mt-1.5 leading-relaxed" x-text="message"></p>
            </div>
            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-sand-200">
                <button type="button" @click="open = false" class="btn-outline !py-2 !px-4 !text-xs">Cancel</button>
                <button type="button" @click="proceed()" class="btn-signal !py-2 !px-4 !text-xs" x-text="confirmLabel"></button>
            </div>
        </div>
    </div>

    <script>
        function confirmFormSubmit(event, title, message, confirmLabel = 'Confirm') {
            const form = event.target;
            if (form.dataset.confirmed === 'true') {
                return true;
            }
            event.preventDefault();
            window.dispatchEvent(new CustomEvent('confirm-action', {
                detail: { form, title, message, confirmLabel }
            }));
            return false;
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('scripts')
</body>
</html>
