<x-app-layout>
    @include('research-ml.navigation')
    <div class="mx-auto max-w-7xl space-y-6 pb-16">
        <header><p class="text-[10px] font-black uppercase tracking-widest text-gray-500"><a class="hover:underline" href="{{ route('research-ml.index') }}">{{ $staff ? 'Class Management' : 'Learning Support' }}</a> / {{ $labSession->class_code }}</p><h1 class="mt-2 text-2xl font-black uppercase tracking-tight text-[#383838] sm:text-3xl">{{ $staff ? 'Student Learning Indicators' : 'Academic Support' }}</h1>
            <p class="mt-2 break-words text-sm text-gray-600">{{ $labSession->subject_name }} · {{ $labSession->class_code }} @if($staff) · {{ $student->first_name }} {{ $student->last_name }} @endif</p></header>
        @include('research-ml.status')
        @if($evaluationNotice)<p role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">{{ $evaluationNotice }}</p>@endif
        <form method="POST" action="{{ $staff ? route('research-ml.student.evaluate', [$labSession, $student]) : route('research-ml.own.evaluate', $labSession) }}">
            @csrf
            <button class="inline-flex items-center gap-2 rounded-xl bg-[#383838] px-4 py-2.5 text-xs font-black text-white transition hover:bg-black focus-visible:ring-2 focus-visible:ring-gray-500 focus-visible:ring-offset-2"><i class="ri-refresh-line" aria-hidden="true"></i>{{ isset($result['evaluated_at']) ? 'Re-evaluate' : 'Evaluate Risk' }}</button>
            <p class="mt-2 text-xs leading-5 text-gray-500">Explicit re-evaluation archives the previous saved status before replacement. The latest saved result is shared across authorized views. Failed evaluations retain the previous result.</p>
        </form>
        @if($staff)
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-base font-black text-gray-900">Student Learning Indicators</h2>
                <p class="my-2 text-sm text-gray-600">Currently reconstructed learning records, not the saved evaluation inputs or an explanation of the model's individual decision. Cutoff: {{ $indicators['cutoff'] ?? 'Unavailable' }}.</p>
                <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach(($indicators['predictors'] ?? []) as $name => $value)
                        <div class="min-w-0 rounded-xl bg-gray-50 p-4"><dt class="break-words text-xs font-bold text-gray-600">{{ ucwords(str_replace('_', ' ', $name)) }}</dt><dd class="mt-2 break-words text-lg font-black tabular-nums text-gray-900">{{ $value === null ? 'No evidence' : $value }}</dd></div>
                    @endforeach
                </dl>
                @if(!$indicators)<p>Learning records are currently unavailable.</p>@endif
            </section>
            <section class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-base font-black text-gray-900">Topic performance</h2>
                <p class="mt-2 text-sm text-gray-600">Existing scored topics are shown without introducing a new weakness threshold.</p>
                @foreach(['topics' => 'Quiz', 'task_topics' => 'Task'] as $key => $type)
                    @forelse(($indicators[$key] ?? []) as $topic)
                        <p class="mt-3 break-words rounded-xl bg-gray-50 p-3 text-sm">{{ $type }} · {{ $topic['topic_name'] ?? 'Tagged topic' }}: {{ $topic['average'] ?? 'No evidence' }}%</p>
                    @empty <p class="mt-2 text-xs leading-5 text-gray-500">No {{ strtolower($type) }} topic evidence.</p> @endforelse
                @endforeach
            </section>
            <section id="learning-support" class="scroll-mt-24 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-base font-black text-gray-900">Learning Support</h2>
                <h3 class="mt-2 font-semibold">Existing review topics / roadmap status</h3>
                <p class="my-2 font-semibold">{{ $learningSupport['label'] }}</p>
                <p class="my-2 text-sm text-gray-600">Existing topic evidence and matched recommendations only. Evaluation does not generate recommendations or change control-group access.</p>
                <p class="mb-3 break-words text-sm"><strong>Weak Topics:</strong> {{ $learningSupport['weak_topics'] ? implode(', ', $learningSupport['weak_topics']) : 'None identified under the existing support rules.' }}</p>
                @if($learningSupport['state'] === 'restricted')<p class="text-sm text-gray-600">Personalized roadmap access remains restricted by existing experiment/consent rules.</p>@endif
                @if($learningSupport['state'] === 'not_on_roadmap')<p class="text-sm text-gray-600">Matching resources exist, but were not previously assigned to this roadmap. No historical records have been regenerated.</p>@endif
                @forelse($learningSupport['recommendations'] as $recommendation)
                    <div class="mt-3 rounded-xl border border-gray-200 p-4"><p class="break-words text-sm font-bold text-gray-900">{{ $recommendation['topic'] }} · {{ $recommendation['title'] }}</p><p class="mt-1 text-sm text-gray-500">{{ ucfirst($recommendation['status']) }} · {{ $recommendation['engagement_count'] }} recorded viewing session(s)</p></div>
                @empty <p class="mt-3">No available existing roadmap recommendations in this class.</p> @endforelse
            </section>
        @endif
    </div>
</x-app-layout>
