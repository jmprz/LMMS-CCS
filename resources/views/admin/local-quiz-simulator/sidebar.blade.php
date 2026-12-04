        <aside class="mt-[80px] hidden h-[calc(100vh-80px)] w-64 shrink-0 flex-col justify-between border-r border-gray-300 bg-white md:flex">
            <nav class="mt-8 flex-1 space-y-2 overflow-y-auto px-4">
                <p class="mb-2 px-4 text-[10px] font-black uppercase tracking-widest text-gray-400">System Admin</p>
                <a href="{{ route('admin.dashboard') }}" class="flex items-center rounded-xl px-4 py-2.5 text-xs font-bold text-gray-600 hover:bg-gray-100"><i class="ri-dashboard-line mr-3 text-lg"></i>Dashboard</a>
                <a href="{{ route('admin.classroom') }}" class="flex items-center rounded-xl px-4 py-2.5 text-xs font-bold text-gray-600 hover:bg-gray-100"><i class="ri-folder-5-line mr-3 text-lg"></i>Classroom</a>
                <a href="{{ route('admin.users.index') }}" class="flex items-center rounded-xl px-4 py-2.5 text-xs font-bold text-gray-600 hover:bg-gray-100"><i class="ri-user-line mr-3 text-lg"></i>Users</a>
                 <a href="{{ route('profile.edit') }}"
                    class="flex items-center py-2.5 px-4 rounded-xl text-xs {{ request()->routeIs('profile.edit') ? 'bg-black text-white font-black' : 'text-gray-600 font-bold hover:bg-gray-100' }} transition">
                    <i class="ri-settings-5-line mr-3 text-lg"></i> Settings
                </a>
                <div class="mx-4 border-t border-gray-100 pt-5 text-[10px] font-black uppercase tracking-widest text-gray-400">Learning Management</div>
                <a href="{{ route('admin.learning-topics.index') }}" class="flex items-center rounded-xl px-4 py-2.5 text-xs font-bold text-gray-600 hover:bg-gray-100"><i class="ri-price-tag-3-line mr-3 text-lg"></i>Learning Topics</a>
                <a href="{{ route('admin.learning-resources.index') }}" class="flex items-center rounded-xl px-4 py-2.5 text-xs font-bold text-gray-600 hover:bg-gray-100"><i class="ri-book-open-line mr-3 text-lg"></i>Resource Library</a>
                <a href="{{ route('admin.research-experiments.index') }}" class="flex items-center rounded-xl px-4 py-2.5 text-xs font-bold text-gray-600 hover:bg-gray-100"><i class="ri-flask-line mr-3 text-lg"></i>Research Experiment</a>

                 @if(app()->environment(['local', 'testing']))
                    <a href="{{ route('admin.local-quiz-simulator.index') }}"
                        class="flex items-center rounded-xl px-4 py-2.5 text-xs font-bold {{ request()->routeIs('admin.local-quiz-simulator.*') ? 'bg-[#383838] text-white font-black' : 'text-gray-600 hover:bg-gray-100' }}">
                        <i class="ri-test-tube-line mr-3 text-lg"></i>
                        Local Quiz Simulator
                    </a>
                @endif
            </nav>
            <div class="border-t border-gray-200 bg-gray-50 p-4">
                <p class="truncate text-xs font-black text-gray-800">{{ auth()->user()->name }}</p>
                <p class="mt-1 text-[9px] font-black uppercase tracking-widest text-amber-600">Local environment only</p>
            </div>
        </aside>