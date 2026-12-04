<x-app-layout>
<x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">Experiment Results · {{ $experiment->title }}</h2></x-slot>
@include('admin.research-experiments.analytics', ['exportUrl' => route('experiment-statistics.export', $experiment)])
</x-app-layout>
