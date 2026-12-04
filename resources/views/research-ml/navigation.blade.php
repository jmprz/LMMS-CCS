<!-- Navigation for the research-ml section 
<nav aria-label="Local research navigation" class="mx-auto mb-6 flex max-w-7xl flex-wrap items-center gap-2 rounded-2xl border border-gray-200 bg-white p-3 shadow-sm sm:p-4">
    <a class="rounded-xl px-3 py-2 text-xs font-bold text-gray-700 transition hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-gray-500" href="{{ route('dashboard') }}"><i class="ri-dashboard-line mr-1" aria-hidden="true"></i>Dashboard</a>
    <a @if(request()->routeIs('research-ml.*') && !request()->routeIs('research-ml.analytics')) aria-current="page" @endif class="rounded-xl px-3 py-2 text-xs font-bold transition focus-visible:ring-2 focus-visible:ring-gray-500 {{ request()->routeIs('research-ml.*') && !request()->routeIs('research-ml.analytics') ? 'bg-[#383838] text-white' : 'text-gray-700 hover:bg-gray-100' }}" href="{{ route('research-ml.index') }}">{{ auth()->user()->role === 'student' ? 'Academic Support' : 'Academic Risk Monitoring' }}</a>
    @if(auth()->user()->role === 'admin')
        <a class="rounded-xl px-3 py-2 text-xs font-bold text-gray-700 transition hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-gray-500" href="{{ route('admin.research-experiments.index') }}">Research Experiments</a>
        <a @if(request()->routeIs('research-ml.analytics')) aria-current="page" @endif class="rounded-xl px-3 py-2 text-xs font-bold transition focus-visible:ring-2 focus-visible:ring-gray-500 {{ request()->routeIs('research-ml.analytics') ? 'bg-[#383838] text-white' : 'text-gray-700 hover:bg-gray-100' }}" href="{{ route('research-ml.analytics') }}">ML Analytics</a>
    @endif
</nav>
-->
