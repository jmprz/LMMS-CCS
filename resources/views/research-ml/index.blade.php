<x-app-layout>
    @include('research-ml.navigation')
    <div class="mx-auto max-w-7xl space-y-7 pb-16">
        <header>
            <p class="text-[10px] font-black uppercase tracking-widest text-gray-500">LMMS / {{ $studentView ? 'Learning Support' : 'Class Management' }}</p>
            <h1 class="mt-2 text-2xl font-black uppercase tracking-tight text-[#383838] sm:text-3xl">{{ $studentView ? 'Academic Support' : 'Academic Risk Monitoring' }}</h1>
            <p class="mt-2 text-sm text-gray-600">Choose a class to view available learning records. Evaluation runs only when requested.</p>
        </header>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse($classes as $class)
                <a class="group min-w-0 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-gray-400 hover:shadow-md focus-visible:ring-2 focus-visible:ring-gray-500 sm:p-6" href="{{ route($studentView ? 'research-ml.own' : 'research-ml.classroom', $class) }}">
                    <span class="mb-4 inline-flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 text-xl text-gray-700"><i class="ri-book-open-line" aria-hidden="true"></i></span>
                    <h2 class="break-words text-lg font-black text-gray-900">{{ $class->subject_name }}</h2>
                    <p class="mt-2 break-words text-xs font-bold text-gray-500">{{ $class->class_code }} &middot; {{ $class->program }} {{ $class->year_level }}{{ $class->section }}</p>
                    <span class="mt-5 inline-flex items-center gap-2 text-xs font-black text-gray-700">{{ $studentView ? 'View Academic Risk Status' : 'View class indicators' }}<i class="ri-arrow-right-line" aria-hidden="true"></i></span>
                </a>
            @empty
                <div class="rounded-2xl border-2 border-dashed border-gray-200 p-8 text-center text-sm text-gray-600 md:col-span-2 xl:col-span-3"><i class="ri-book-open-line mb-3 block text-3xl text-gray-400" aria-hidden="true"></i>No currently eligible classes are available.</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
