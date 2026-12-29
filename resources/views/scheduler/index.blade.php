<!DOCTYPE html>
<html lang="en" x-data="{
    darkMode: localStorage.getItem('ium_dark') === 'true',
    sidebarOpen: false,
    tab: 'schedule',
    searchQuery: '',
    selectedDate: 'ALL',
    editCourse: null,
    editStudent: null,
    showAddCourse: false,
    showAddStudent: false,
    showPdfModal: false,
    toggleTheme() {
        this.darkMode = !this.darkMode;
        localStorage.setItem('ium_dark', this.darkMode);
    }
}" :class="{ 'dark': darkMode }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FCIS ExamFlow — Islamic University of Madinah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;600&display=swap"
        rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Inter"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <!-- Cloudflare Web Analytics -->
    <script type='module' src='https://static.cloudflareinsights.com/beacon.min.js'
        data-cf-beacon='{"token": "2e8501fbfcf745fe85d3434b239f2eee"}'></script><!-- End Cloudflare Web Analytics -->
</head>

<body class="bg-[#F6F8F7] dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased transition-colors duration-200">

    <div class="min-h-screen flex">

        <div x-show="sidebarOpen" @click="sidebarOpen = false" style="display: none;"
            class="fixed inset-0 bg-black/40 z-30 lg:hidden"></div>

        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed lg:static inset-y-0 left-0 z-40 w-64 shrink-0 bg-white dark:bg-zinc-900 border-r border-zinc-200/80 dark:border-zinc-800 flex flex-col transition-transform duration-200">

            <div class="p-5 space-y-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-8 h-8 rounded-lg bg-emerald-700 flex items-center justify-center text-white font-bold shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                        <div>
                            <span class="font-bold text-base tracking-tight">ExamFlow</span>
                            <span class="block text-[10px] text-zinc-400 font-medium -mt-0.5">FCIS &bull; Madinah</span>
                        </div>
                    </div>
                    <button @click="sidebarOpen = false"
                        class="lg:hidden text-zinc-400 hover:text-zinc-700">&times;</button>
                </div>

                <div class="relative">
                    <svg class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-2.5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                    </svg>
                    <input type="text" x-model="searchQuery" placeholder="Quick search..."
                        class="w-full pl-8 pr-3 py-1.5 text-xs rounded-lg bg-zinc-100/80 dark:bg-zinc-800 border border-transparent focus:border-emerald-600 focus:bg-white dark:focus:bg-zinc-900 focus:outline-none">
                </div>

                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-semibold uppercase tracking-wider text-zinc-400 mb-2">Main Menu</p>

                    <button @click="tab = 'schedule'; sidebarOpen = false" :class="tab === 'schedule'
                                ? 'bg-zinc-900 dark:bg-emerald-700 text-white shadow-sm'
                                : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-medium transition">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="18" rx="2" />
                                <path d="M16 2v4M8 2v4M3 10h18" />
                            </svg>
                            Final Exam Schedule
                        </span>
                        <span class="font-mono text-[10px] opacity-75">{{ $scheduledCourses->count() }}</span>
                    </button>

                    <button @click="tab = 'catalog'; sidebarOpen = false" :class="tab === 'catalog'
                                ? 'bg-zinc-900 dark:bg-emerald-700 text-white shadow-sm'
                                : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-medium transition">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            Courses Catalog
                        </span>
                        <span class="font-mono text-[10px] opacity-75">{{ $catalogCourses->count() }}</span>
                    </button>

                    <button @click="tab = 'students'; sidebarOpen = false" :class="tab === 'students'
                                ? 'bg-zinc-900 dark:bg-emerald-700 text-white shadow-sm'
                                : 'text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800'"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-medium transition">
                        <span class="flex items-center gap-2.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Students Registry
                        </span>
                        <span class="font-mono text-[10px] opacity-75">{{ $totalStudents }}</span>
                    </button>
                </div>

                <div class="space-y-1">
                    <p class="px-3 text-[10px] font-semibold uppercase tracking-wider text-zinc-400 mb-2">Quick Actions
                    </p>

                    <button @click="showAddCourse = true; sidebarOpen = false"
                        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Add New Course
                    </button>

                    @if($catalogCourses->isNotEmpty())
                        <button @click="showAddStudent = true; sidebarOpen = false"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                            Register Student
                        </button>
                    @else
                        <button type="button" disabled title="Add a course first before registering students"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-zinc-400 dark:text-zinc-600 opacity-60 cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                            Register Student
                        </button>
                    @endif

                    @if($scheduledCourses->isNotEmpty())
                        <button @click="showPdfModal = true; sidebarOpen = false"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium text-zinc-600 dark:text-zinc-400 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            PDF Header Settings
                        </button>
                    @endif
                </div>
            </div>
        </aside>

        <div class="flex-1 flex flex-col min-w-0">

            <header
                class="h-16 bg-white dark:bg-zinc-900 border-b border-zinc-200/80 dark:border-zinc-800 px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = true"
                        class="lg:hidden p-2 rounded-lg border border-zinc-200 dark:border-zinc-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="flex items-center gap-2 text-xs text-zinc-400">
                        <span>Islamic University</span>
                        <span>&rsaquo;</span>
                        <span class="font-semibold text-zinc-800 dark:text-zinc-200"
                            x-text="tab === 'schedule' ? 'Final Exam Schedule' : (tab === 'catalog' ? 'Courses Catalog' : 'Student Enrollments')"></span>
                    </div>
                </div>

                <div class="flex items-center gap-2.5">
                    <button @click="toggleTheme()"
                        class="p-2 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-700 transition"
                        :title="darkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode'">
                        <svg x-show="darkMode" style="display: none;" class="w-4 h-4 text-amber-400" fill="none"
                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="5" />
                            <path
                                d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72l1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42" />
                        </svg>
                        <svg x-show="!darkMode" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                        </svg>
                    </button>

                    <form action="{{ route('scheduler.clear') }}" method="POST"
                        onsubmit="return confirm('Reset all courses, students, and schedules?');">
                        @csrf
                        <button type="submit"
                            class="px-3.5 py-2 rounded-xl border border-zinc-200 dark:border-zinc-700 text-xs font-medium text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition">
                            Reset Data
                        </button>
                    </form>
                </div>
            </header>

            <main class="p-6 max-w-7xl w-full mx-auto space-y-6">

                @if(session('success'))
                    <div
                        class="px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-medium flex items-center justify-between">
                        <span>{{ session('success') }}</span>
                        <span
                            class="font-mono text-[10px] uppercase px-2 py-0.5 rounded bg-emerald-200/60 dark:bg-emerald-800">Done</span>
                    </div>
                @endif
                @if(session('error'))
                    <div
                        class="px-4 py-3 rounded-xl bg-red-50 dark:bg-red-950/60 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 text-xs font-medium">
                        {{ session('error') }}
                    </div>
                @endif
                @if($errors->any())
                    <div
                        class="px-4 py-3 rounded-xl bg-red-50 dark:bg-red-950/60 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 text-xs">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <h1 class="text-xl font-bold tracking-tight">Overview</h1>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Summary of examination graph constraints, course
                        catalog, and conflict-free schedule</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

                    <div
                        class="rounded-2xl bg-gradient-to-br from-[#0F5132] via-[#146c43] to-[#198754] text-white p-5 shadow-sm flex flex-col justify-between">
                        <div class="flex items-start justify-between">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 rounded-xl bg-white/15 backdrop-blur flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div>
                                    <div class="text-sm font-semibold">Chromatic Slots &chi;(G)</div>
                                    <div class="text-[11px] text-emerald-100/80">Minimum exam sessions needed</div>
                                </div>
                            </div>
                        </div>

                        <div class="my-4 flex items-baseline gap-3">
                            <span class="text-3xl font-bold font-mono">{{ $totalColorsUsed }}</span>
                            @if($totalColorsUsed > 0)
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $clashCount === 0 ? 'bg-white/20 text-white' : 'bg-red-500 text-white' }}">
                                    {{ $clashCount === 0 ? '0 Clashes ✓' : $clashCount . ' Clashes' }}
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] bg-white/15 text-emerald-100">Not
                                    generated</span>
                            @endif
                        </div>

                        <div
                            class="pt-3 border-t border-white/15 flex items-center justify-between text-xs text-emerald-100">
                            <span>{{ $scheduledDates->count() }} Exam Days Used</span>
                            <button @click="tab = 'schedule'" class="hover:text-white font-medium">View schedule
                                &rarr;</button>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-5 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-10 h-10 rounded-xl bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-700 dark:text-zinc-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                            </div>
                            <div>
                                <div class="text-sm font-semibold">Catalog Courses</div>
                                <div class="text-[11px] text-zinc-400">Graph vertices |V|</div>
                            </div>
                        </div>

                        <div class="my-4 flex items-baseline gap-2.5">
                            <span class="text-3xl font-bold font-mono">{{ $catalogCourses->count() }}</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300">
                                Max deg: {{ $scheduledCourses->max('degree') ?? 0 }}
                            </span>
                        </div>

                        <div
                            class="pt-3 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                            <span>FCIS Department</span>
                            <button @click="tab = 'catalog'"
                                class="text-zinc-800 dark:text-zinc-200 font-medium hover:underline">Manage courses
                                &rarr;</button>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-5 shadow-sm flex flex-col justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-10 h-10 rounded-xl bg-zinc-100 dark:bg-zinc-800 flex items-center justify-center text-zinc-700 dark:text-zinc-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                            <div>
                                <div class="text-sm font-semibold">Enrolled Students</div>
                                <div class="text-[11px] text-zinc-400">Active semester registrations</div>
                            </div>
                        </div>

                        <div class="my-4 flex items-baseline gap-2.5">
                            <span class="text-3xl font-bold font-mono">{{ $totalStudents }}</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300">
                                Verified
                            </span>
                        </div>

                        <div
                            class="pt-3 border-t border-zinc-100 dark:border-zinc-800 flex items-center justify-between text-xs text-zinc-500 dark:text-zinc-400">
                            <span>Columns G–O Synced</span>
                            <button @click="tab = 'students'"
                                class="text-zinc-800 dark:text-zinc-200 font-medium hover:underline">Manage students
                                &rarr;</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                    <div
                        class="lg:col-span-5 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-5 shadow-sm flex flex-col justify-between space-y-5">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <h2 class="text-sm font-bold">Workbook &amp; Registry</h2>
                                    <p class="text-[11px] text-zinc-400">Import .xlsx enrollments or add records</p>
                                </div>
                                <button @click="showAddCourse = true"
                                    class="px-2.5 py-1 rounded-lg border border-zinc-200 dark:border-zinc-700 text-xs font-medium hover:bg-zinc-50 dark:hover:bg-zinc-800">
                                    + Add New
                                </button>
                            </div>

                            <form action="{{ route('scheduler.import') }}" method="POST" enctype="multipart/form-data"
                                class="space-y-3" x-data="{ fileName: '' }">
                                @csrf
                                <label
                                    class="block rounded-xl border border-dashed border-zinc-300 dark:border-zinc-700 hover:border-emerald-600 bg-zinc-50/70 dark:bg-zinc-800/50 p-4 cursor-pointer transition">
                                    <input type="file" name="excel_file" accept=".xlsx" required class="hidden"
                                        @change="fileName = $event.target.files[0] ? $event.target.files[0].name : ''">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="truncate">
                                            <div class="text-xs font-semibold truncate"
                                                x-text="fileName || 'Choose Excel file (.xlsx)'"></div>
                                            <div class="text-[11px] text-zinc-400 mt-0.5">Sheet 1 (Cols G–O) &amp; Sheet
                                                2 Catalog</div>
                                        </div>
                                        <span
                                            class="shrink-0 px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 text-[11px] font-medium">
                                            Browse
                                        </span>
                                    </div>
                                </label>

                                <button type="submit"
                                    class="w-full py-2.5 px-4 rounded-full bg-slate-900 hover:bg-slate-800 dark:bg-white dark:text-slate-900 text-white font-semibold text-sm transition">
                                    Upload &amp; Import Excel
                                </button>
                                <a href="{{ route('sample.download') }}"
                                    class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-full border border-slate-200 dark:border-slate-700 bg-slate-50 hover:bg-slate-100 dark:bg-slate-800/60 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium text-sm transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    Download Dummy Data (.xlsx)
                                </a>
                            </form>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-2">
                            <button type="button" @click="showAddCourse = true"
                                class="p-3 rounded-xl border border-zinc-200/80 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-800/40 hover:border-emerald-600 text-left transition">
                                <div class="text-[11px] text-zinc-400">Course CRUD</div>
                                <div class="text-sm font-bold mt-0.5">+ New Subject</div>
                                <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium mt-1">Manage
                                    Catalog</div>
                            </button>

                            @if($catalogCourses->isNotEmpty())
                                <button type="button" @click="showAddStudent = true"
                                    class="p-3 rounded-xl border border-zinc-200/80 dark:border-zinc-800 bg-zinc-50/50 dark:bg-zinc-800/40 hover:border-emerald-600 text-left transition">
                                    <div class="text-[11px] text-zinc-400">Student CRUD</div>
                                    <div class="text-sm font-bold mt-0.5">+ New Student</div>
                                    <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium mt-1">Manage
                                        Registry</div>
                                </button>
                            @else
                                <div class="p-3 rounded-xl border border-zinc-200/80 dark:border-zinc-800 bg-zinc-100/60 dark:bg-zinc-800/20 text-left opacity-60 cursor-not-allowed"
                                    title="Add a course first before adding students">
                                    <div class="text-[11px] text-zinc-400">Student CRUD</div>
                                    <div class="text-sm font-bold text-zinc-500 dark:text-zinc-400 mt-0.5">+ New Student
                                    </div>
                                    <div class="text-[10px] text-zinc-400 font-medium mt-1">Add a course first</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div
                        class="lg:col-span-7 rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 p-5 shadow-sm flex flex-col justify-between">
                        <form action="{{ route('scheduler.generate') }}" method="POST" class="space-y-4" x-data="{
                                  showSettings: true,
                                  sessions: [
                                      { period: 1, desc: '', placeholder: '08:00 - 10:00' },
                                      { period: 2, desc: '', placeholder: '10:30 - 12:30' },
                                      { period: 3, desc: '', placeholder: '13:00 - 15:00' }
                                  ]
                              }">
                            @csrf

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 class="text-sm font-bold">Schedule Generator &amp; Day Load</h2>
                                    <p class="text-[11px] text-zinc-400">Enter your Hijri exam dates &amp; daily session
                                        times to generate</p>
                                </div>

                                <div class="flex items-center gap-1.5 bg-zinc-100 dark:bg-zinc-800 p-1 rounded-xl">
                                    <button type="button" @click="showSettings = true"
                                        :class="showSettings ? 'bg-emerald-700 text-white shadow-sm' : 'text-zinc-500'"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition">
                                        Dates &amp; Sessions
                                    </button>
                                    <button type="button" @click="showSettings = false"
                                        :class="!showSettings ? 'bg-white dark:bg-zinc-900 shadow-sm text-zinc-900 dark:text-white' : 'text-zinc-500'"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition">
                                        Day Chart
                                    </button>
                                </div>
                            </div>

                            <div x-show="showSettings" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label
                                        class="block text-[11px] font-semibold text-zinc-600 dark:text-zinc-300 mb-1">
                                        Hijri Exam Dates (comma-separated)
                                    </label>
                                    <textarea name="exam_dates" rows="4" required
                                        placeholder="e.g. 19-06-1448, 20-06-1448, 21-06-1448, 22-06-1448, 23-06-1448"
                                        class="w-full p-2.5 rounded-xl font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 focus:border-emerald-600 focus:outline-none placeholder:text-zinc-400/80">{{ old('exam_dates') }}</textarea>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="text-[11px] font-semibold text-zinc-600 dark:text-zinc-300">Daily
                                            Sessions</label>
                                        <button type="button"
                                            @click="sessions.push({ period: sessions.length + 1, desc: '', placeholder: '15:30 - 17:30' })"
                                            class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                                            + Add
                                        </button>
                                    </div>
                                    <div class="space-y-1.5 max-h-32 overflow-y-auto pr-1">
                                        <template x-for="(s, idx) in sessions" :key="idx">
                                            <div class="flex items-center gap-1.5">
                                                <input type="number" :name="`sessions[${idx}][period]`"
                                                    x-model="s.period" min="1" required
                                                    class="w-12 px-2 py-1.5 rounded-lg font-mono text-xs text-center bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                                                <input type="text" :name="`sessions[${idx}][desc]`" x-model="s.desc"
                                                    required :placeholder="s.placeholder"
                                                    class="flex-1 px-2.5 py-1.5 rounded-lg font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 placeholder:text-zinc-400/80">
                                                <button type="button" @click="sessions.splice(idx, 1)"
                                                    x-show="sessions.length > 1"
                                                    class="px-2 py-1 text-zinc-400 hover:text-red-600 font-bold">&times;</button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div x-show="!showSettings" style="display: none;" class="pt-2">
                                @if($dayDistribution->isNotEmpty())
                                    @php $maxPerDay = max(1, $dayDistribution->max('count')); @endphp
                                    <div
                                        class="h-36 flex items-end gap-2.5 pt-6 px-2 border-b border-zinc-100 dark:border-zinc-800">
                                        @foreach($dayDistribution as $idx => $day)
                                            @php $heightPct = max(18, round(($day['count'] / $maxPerDay) * 100)); @endphp
                                            <div class="flex-1 flex flex-col items-center gap-1.5 group">
                                                <span
                                                    class="text-[10px] font-mono font-semibold text-zinc-500 dark:text-zinc-400 group-hover:text-emerald-600">
                                                    {{ $day['count'] }}
                                                </span>
                                                <div style="height: {{ $heightPct }}%;"
                                                    class="w-full max-w-[38px] rounded-t-lg transition-all {{ $idx === 0 ? 'bg-gradient-to-t from-emerald-700 to-emerald-500' : 'bg-emerald-100 dark:bg-emerald-950/80 group-hover:bg-emerald-600' }}"
                                                    title="{{ $day['date'] }}: {{ $day['count'] }} exams">
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="flex items-center gap-2.5 px-2 pt-2">
                                        @foreach($dayDistribution as $day)
                                            <div class="flex-1 text-center text-[10px] font-mono text-zinc-400 truncate">
                                                {{ $day['short'] }}
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div
                                        class="h-36 rounded-xl bg-zinc-50 dark:bg-zinc-800/40 flex items-center justify-center text-xs text-zinc-400">
                                        No schedule generated yet. Enter dates &amp; sessions to generate.
                                    </div>
                                @endif
                            </div>

                            <div class="pt-2 flex flex-wrap items-center gap-2.5">
                                <button type="submit"
                                    class="flex-1 py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition">
                                    Generate Conflict-Free Timetable
                                </button>
                                @if($scheduledCourses->isNotEmpty())
                                    <button type="button" @click="showPdfModal = true"
                                        class="py-2.5 px-3.5 rounded-xl border border-zinc-200 dark:border-zinc-700 text-xs font-semibold hover:bg-zinc-50 dark:hover:bg-zinc-800 transition">
                                        PDF Options
                                    </button>
                                @endif
                            </div>
                        </form>
                    </div>
                </div>

                <div id="schedule-table"
                    class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-sm overflow-hidden">

                    <div
                        class="p-5 border-b border-zinc-100 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3.5">
                            <button @click="tab = 'schedule'"
                                :class="tab === 'schedule' ? 'text-emerald-700 dark:text-emerald-400 font-bold' : 'text-zinc-400 hover:text-zinc-600'"
                                class="text-sm transition">
                                Final Exam Schedule ({{ $scheduledCourses->count() }})
                            </button>
                            <span class="text-zinc-300 dark:text-zinc-700">|</span>
                            <button @click="tab = 'catalog'"
                                :class="tab === 'catalog' ? 'text-emerald-700 dark:text-emerald-400 font-bold' : 'text-zinc-400 hover:text-zinc-600'"
                                class="text-sm transition">
                                Courses Catalog ({{ $catalogCourses->count() }})
                            </button>
                            <span class="text-zinc-300 dark:text-zinc-700">|</span>
                            <button @click="tab = 'students'"
                                :class="tab === 'students' ? 'text-emerald-700 dark:text-emerald-400 font-bold' : 'text-zinc-400 hover:text-zinc-600'"
                                class="text-sm transition">
                                Student Enrollments ({{ $totalStudents }})
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="tab === 'schedule'">
                                <div
                                    class="flex items-center gap-1 bg-zinc-100/90 dark:bg-zinc-800 p-1 rounded-xl border border-zinc-200/70 dark:border-zinc-700">
                                    <span class="text-[11px] font-medium text-zinc-400 pl-2 pr-1">Order:</span>
                                    <a href="{{ route('scheduler.index', ['sort' => 'date']) }}"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition {{ $sortBy === 'date' ? 'bg-zinc-900 dark:bg-emerald-700 text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900' }}">
                                        By Exam Date
                                    </a>
                                    <a href="{{ route('scheduler.index', ['sort' => 'degree']) }}"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition {{ $sortBy === 'degree' ? 'bg-zinc-900 dark:bg-emerald-700 text-white' : 'text-zinc-600 dark:text-zinc-400 hover:text-zinc-900' }}">
                                        By Degree
                                    </a>
                                </div>
                            </template>

                            <div class="relative">
                                <svg class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-2" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                                </svg>
                                <input type="text" x-model="searchQuery" placeholder="Search..."
                                    class="pl-8 pr-3 py-1.5 rounded-xl text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 focus:border-emerald-600 focus:outline-none w-40">
                            </div>

                            <template x-if="tab === 'schedule'">
                                <select x-model="selectedDate"
                                    class="px-3 py-1.5 rounded-xl text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700 focus:outline-none">
                                    <option value="ALL">Filter: All Dates</option>
                                    @foreach($scheduledDates as $d)
                                        <option value="{{ $d }}">{{ $d }}</option>
                                    @endforeach
                                </select>
                            </template>
                        </div>
                    </div>

                    <div x-show="tab === 'schedule'" class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr
                                    class="bg-zinc-50/80 dark:bg-zinc-800/50 text-zinc-400 font-medium border-b border-zinc-100 dark:border-zinc-800">
                                    <th class="py-3.5 px-5">Course Code</th>
                                    <th class="py-3.5 px-4">Course Name</th>
                                    <th class="py-3.5 px-4">Exam Date</th>
                                    <th class="py-3.5 px-3 text-center">Period</th>
                                    <th class="py-3.5 px-4">Session Desc</th>
                                    <th class="py-3.5 px-3 text-center">Degree</th>
                                    <th class="py-3.5 px-5 text-center">Students Count</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @forelse($scheduledCourses as $course)
                                    @php $searchKey = strtolower($course->course_code . ' ' . $course->course_name); @endphp
                                    <tr class="hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition"
                                        x-show="(selectedDate === 'ALL' || selectedDate === '{{ $course->exam_date }}') && ('{{ addslashes($searchKey) }}'.includes(searchQuery.toLowerCase()))">
                                        <td
                                            class="py-3.5 px-5 font-mono font-bold text-zinc-900 dark:text-zinc-100 whitespace-nowrap">
                                            {{ $course->course_code }}
                                        </td>
                                        <td class="py-3.5 px-4 font-medium text-zinc-700 dark:text-zinc-300">
                                            {{ $course->course_name }}
                                        </td>
                                        <td class="py-3.5 px-4 font-mono whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 font-semibold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                {{ $course->exam_date }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-3 text-center font-mono">
                                            <span
                                                class="px-2 py-0.5 rounded-md bg-zinc-100 dark:bg-zinc-800 font-semibold">{{ $course->period }}</span>
                                        </td>
                                        <td
                                            class="py-3.5 px-4 font-mono text-zinc-500 dark:text-zinc-400 whitespace-nowrap">
                                            {{ $course->session_desc }}
                                        </td>
                                        <td
                                            class="py-3.5 px-3 text-center font-mono font-semibold text-zinc-700 dark:text-zinc-300">
                                            {{ $course->degree }}
                                        </td>
                                        <td class="py-3.5 px-5 text-center font-mono font-semibold">
                                            {{ $course->students_count }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="p-12 text-center">
                                            <div class="text-sm font-semibold text-zinc-500 dark:text-zinc-400">No Final
                                                Exam Schedule Available</div>
                                            <p class="text-xs text-zinc-400 mt-1">
                                                Enter enough Hijri exam dates and daily session times in the generator
                                                above, then click <strong>Generate Conflict-Free Timetable</strong>.
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div x-show="tab === 'catalog'" style="display: none;" class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr
                                    class="bg-zinc-50/80 dark:bg-zinc-800/50 text-zinc-400 font-medium border-b border-zinc-100 dark:border-zinc-800">
                                    <th class="py-3.5 px-5">Course Code</th>
                                    <th class="py-3.5 px-4">Course Name</th>
                                    <th class="py-3.5 px-4 text-center">Enrolled Students</th>
                                    <th class="py-3.5 px-5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @forelse($catalogCourses as $course)
                                    @php $searchKey = strtolower($course->course_code . ' ' . $course->course_name); @endphp
                                    <tr class="hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition"
                                        x-show="'{{ addslashes($searchKey) }}'.includes(searchQuery.toLowerCase())">
                                        <td
                                            class="py-3.5 px-5 font-mono font-bold text-zinc-900 dark:text-zinc-100 whitespace-nowrap">
                                            {{ $course->course_code }}
                                        </td>
                                        <td class="py-3.5 px-4 font-medium text-zinc-700 dark:text-zinc-300">
                                            {{ $course->course_name }}
                                        </td>
                                        <td class="py-3.5 px-4 text-center font-mono font-semibold">
                                            {{ $course->students_count }}
                                        </td>
                                        <td class="py-3.5 px-5 text-right space-x-1.5 whitespace-nowrap">
                                            <button @click="editCourse = {{ $course->toJson() }}"
                                                class="px-2.5 py-1 rounded-lg border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-800 font-medium">
                                                Edit
                                            </button>
                                            <form action="{{ route('courses.destroy', $course) }}" method="POST"
                                                class="inline"
                                                onsubmit="return confirm('Delete {{ $course->course_code }}?');">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-red-50 dark:bg-red-950/60 text-red-600 dark:text-red-400 hover:bg-red-100 font-medium">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="p-10 text-center text-zinc-400">
                                            No courses in catalog yet. Upload your .xlsx file or click "+ Add New" above.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div x-show="tab === 'students'" style="display: none;" class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr
                                    class="bg-zinc-50/80 dark:bg-zinc-800/50 text-zinc-400 font-medium border-b border-zinc-100 dark:border-zinc-800">
                                    <th class="py-3.5 px-5">Student ID</th>
                                    <th class="py-3.5 px-4">Student Name</th>
                                    <th class="py-3.5 px-4">Enrolled Courses</th>
                                    <th class="py-3.5 px-5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800/80">
                                @forelse($students as $student)
                                    <tr class="hover:bg-zinc-50/80 dark:hover:bg-zinc-800/40 transition">
                                        <td class="py-3.5 px-5 font-mono font-bold">{{ $student->student_number }}</td>
                                        <td class="py-3.5 px-4 font-medium">{{ $student->name }}</td>
                                        <td class="py-3.5 px-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($student->courses as $sc)
                                                    <span
                                                        class="px-2 py-0.5 rounded-md font-mono text-[11px] bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300">
                                                        {{ $sc->course_code }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-5 text-right space-x-1.5 whitespace-nowrap">
                                            <button
                                                @click="editStudent = { id: {{ $student->id }}, student_number: '{{ $student->student_number }}', name: '{{ addslashes($student->name) }}', course_ids: {{ $student->courses->pluck('id')->toJson() }} }"
                                                class="px-2.5 py-1 rounded-lg border border-zinc-200 dark:border-zinc-700 hover:bg-zinc-100 dark:hover:bg-zinc-800 font-medium">
                                                Edit
                                            </button>
                                            <form action="{{ route('students.destroy', $student) }}" method="POST"
                                                class="inline"
                                                onsubmit="return confirm('Delete student {{ $student->student_number }}?');">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-red-50 dark:bg-red-950/60 text-red-600 dark:text-red-400 hover:bg-red-100 font-medium">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="p-10 text-center text-zinc-400">No students imported yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <div class="p-4 border-t border-zinc-100 dark:border-zinc-800">
                            {{ $students->links() }}
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <div x-show="showAddCourse" style="display: none;"
        class="fixed inset-0 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl"
            @click.away="showAddCourse = false">
            <div class="flex justify-between items-center">
                <h3 class="text-base font-bold">Add Single Course</h3>
                <button @click="showAddCourse = false" class="text-zinc-400 hover:text-zinc-700">&times;</button>
            </div>
            <form action="{{ route('courses.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium mb-1">Course Code</label>
                    <input type="text" name="course_code" placeholder="CIT 3320" required
                        class="w-full px-3 py-2 rounded-xl font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Course Name</label>
                    <input type="text" name="course_name" placeholder="COMPUTER NETWORKS FUNDAMENTALS" required
                        class="w-full px-3 py-2 rounded-xl text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showAddCourse = false"
                        class="px-4 py-2 rounded-xl text-xs border border-zinc-200 dark:border-zinc-700">Cancel</button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs bg-emerald-700 text-white font-semibold">Save
                        Course</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showAddStudent" style="display: none;"
        class="fixed inset-0 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl"
            @click.away="showAddStudent = false">
            <div class="flex justify-between items-center">
                <h3 class="text-base font-bold">Register Single Student</h3>
                <button @click="showAddStudent = false" class="text-zinc-400 hover:text-zinc-700">&times;</button>
            </div>
            <form action="{{ route('students.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Student ID</label>
                        <input type="text" name="student_number" placeholder="44501234" required
                            class="w-full px-3 py-2 rounded-xl font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Student Name</label>
                        <input type="text" name="name" placeholder="Ahmad" required
                            class="w-full px-3 py-2 rounded-xl text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Enrolled Courses</label>
                    <div
                        class="flex flex-wrap gap-1.5 max-h-44 overflow-y-auto p-2.5 rounded-xl bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                        @foreach($catalogCourses as $c)
                            <label
                                class="inline-flex items-center gap-1.5 text-xs font-mono bg-white dark:bg-zinc-900 px-2 py-1 rounded-lg border border-zinc-200 dark:border-zinc-700 cursor-pointer">
                                <input type="checkbox" name="course_ids[]" value="{{ $c->id }}">
                                <span>{{ $c->course_code }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showAddStudent = false"
                        class="px-4 py-2 rounded-xl text-xs border border-zinc-200 dark:border-zinc-700">Cancel</button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs bg-emerald-700 text-white font-semibold">Save
                        Student</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="showPdfModal" style="display: none;"
        class="fixed inset-0 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl"
            @click.away="showPdfModal = false">
            <div class="flex justify-between items-center">
                <h3 class="text-base font-bold">Official PDF Export Settings</h3>
                <button @click="showPdfModal = false" class="text-zinc-400 hover:text-zinc-700">&times;</button>
            </div>
            <form action="{{ route('scheduler.pdf') }}" method="GET" class="space-y-3">
                <div>
                    <label class="block text-xs font-medium mb-1">PDF Row Ordering</label>
                    <select name="sort"
                        class="w-full px-3 py-2 rounded-xl text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                        <option value="date" {{ $sortBy === 'date' ? 'selected' : '' }}>By Exam Date &amp; Period
                            (Chronological)</option>
                        <option value="degree" {{ $sortBy === 'degree' ? 'selected' : '' }}>By Conflict Degree (Highest
                            First)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Campus</label>
                        <input type="text" name="campus" value="Main"
                            class="w-full px-3 py-2 rounded-xl text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Semester Code</label>
                        <input type="text" name="semester" value="481"
                            class="w-full px-3 py-2 rounded-xl font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium mb-1">Academic Year</label>
                        <input type="text" name="academic_year" value="{{ $defaultAcademicYear }}"
                            class="w-full px-3 py-2 rounded-xl font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Header Hijri Date (Auto)</label>
                        <input type="text" name="hijri_date" value="{{ $defaultHijriDate }}"
                            class="w-full px-3 py-2 rounded-xl font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700"
                            disabled>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showPdfModal = false"
                        class="px-4 py-2 rounded-xl text-xs border border-zinc-200 dark:border-zinc-700">Cancel</button>
                    <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs bg-emerald-700 text-white font-semibold">Download
                        PDF</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="editCourse" style="display: none;"
        class="fixed inset-0 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl"
            @click.away="editCourse = null">
            <div class="flex justify-between items-center">
                <h3 class="text-base font-bold">Edit Catalog Course</h3>
                <button @click="editCourse = null" class="text-zinc-400 hover:text-zinc-700">&times;</button>
            </div>
            <template x-if="editCourse">
                <form :action="`/courses/${editCourse.id}`" method="POST" class="space-y-3">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs font-medium mb-1">Course Code</label>
                        <input type="text" name="course_code" x-model="editCourse.course_code" required
                            class="w-full px-3 py-2 rounded-xl font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Course Name</label>
                        <input type="text" name="course_name" x-model="editCourse.course_name" required
                            class="w-full px-3 py-2 rounded-xl text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editCourse = null"
                            class="px-4 py-2 rounded-xl text-xs border border-zinc-200 dark:border-zinc-700">Cancel</button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl text-xs bg-emerald-700 text-white font-semibold">Update
                            Course</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    <div x-show="editStudent" style="display: none;"
        class="fixed inset-0 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
        <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl max-w-lg w-full p-6 space-y-4 shadow-xl"
            @click.away="editStudent = null">
            <div class="flex justify-between items-center">
                <h3 class="text-base font-bold">Edit Student Enrollments</h3>
                <button @click="editStudent = null" class="text-zinc-400 hover:text-zinc-700">&times;</button>
            </div>
            <template x-if="editStudent">
                <form :action="`/students/${editStudent.id}`" method="POST" class="space-y-3">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Student ID</label>
                            <input type="text" name="student_number" x-model="editStudent.student_number" required
                                class="w-full px-3 py-2 rounded-xl font-mono text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Student Name</label>
                            <input type="text" name="name" x-model="editStudent.name" required
                                class="w-full px-3 py-2 rounded-xl text-xs bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Enrolled Courses</label>
                        <div
                            class="flex flex-wrap gap-1.5 max-h-44 overflow-y-auto p-2.5 rounded-xl bg-zinc-50 dark:bg-zinc-800 border border-zinc-200 dark:border-zinc-700">
                            @foreach($catalogCourses as $c)
                                <label
                                    class="inline-flex items-center gap-1.5 text-xs font-mono bg-white dark:bg-zinc-900 px-2 py-1 rounded-lg border border-zinc-200 dark:border-zinc-700 cursor-pointer">
                                    <input type="checkbox" name="course_ids[]" value="{{ $c->id }}"
                                        :checked="editStudent.course_ids.includes({{ $c->id }})">
                                    <span>{{ $c->course_code }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editStudent = null"
                            class="px-4 py-2 rounded-xl text-xs border border-zinc-200 dark:border-zinc-700">Cancel</button>
                        <button type="submit"
                            class="px-4 py-2 rounded-xl text-xs bg-emerald-700 text-white font-semibold">Save
                            Changes</button>
                    </div>
                </form>
            </template>
        </div>
    </div>

</body>

</html>