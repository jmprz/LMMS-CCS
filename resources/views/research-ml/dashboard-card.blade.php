<section class="min-w-0 space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
    <h2 class="flex items-center gap-2 text-base font-black text-gray-900"><i class="ri-hand-heart-line text-gray-500" aria-hidden="true"></i>Academic Support</h2>
    @if($support && $support['classes']->isNotEmpty())
        <form method="GET" action="{{ route('student.dashboard') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-1"><label for="risk-class" class="mb-1 block text-sm font-semibold">Class</label>
                <select id="risk-class" name="risk_class" class="w-full rounded-xl border-gray-200 text-sm focus:border-gray-400 focus:ring-gray-400">
                    @foreach($support['classes'] as $class)<option value="{{ $class->id }}" @selected($support['selected']->id === $class->id)>{{ $class->subject_name }} · {{ $class->class_code }}</option>@endforeach
                </select>
            </div>
            <button class="rounded-xl border border-gray-200 px-4 py-2.5 text-xs font-bold text-gray-700 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-gray-500">View saved status</button>
        </form>
        @include('research-ml.status', ['result' => $support['result'], 'staff' => false, 'embedded' => true, 'learningSupport' => $support['learning_support'], 'labSession' => $support['selected'], 'indicators' => $support['indicators'] ?? null])
        <a class="inline-flex text-xs font-bold text-gray-700 underline underline-offset-4 hover:text-black" href="{{ route('research-ml.own', $support['selected']) }}">View class support</a>
    @else
        <p class="text-sm text-gray-600">Not Yet Evaluated · No eligible active class selected.</p>
        <a class="inline-flex rounded-xl bg-[#383838] px-4 py-2.5 text-xs font-black text-white hover:bg-black" href="{{ route('student.roadmap.index') }}">My Learning Roadmap</a>
    @endif
</section>
