<x-modal name="risk-indicators" maxWidth="2xl" focusable>
    <section id="risk-indicator-dialog" role="dialog" aria-modal="true" aria-labelledby="risk-indicator-title" tabindex="-1"
        class="rounded-xl bg-white text-gray-900"
        x-init="$watch('show', value => { if (!value) $dispatch('risk-indicator-closed') })">
        <header class="flex items-center justify-between gap-3 border-b border-gray-200 p-4 sm:p-5">
            <h2 id="risk-indicator-title" class="text-base font-black">Student Learning Indicators</h2>
            <button type="button" @click="$dispatch('close')" aria-label="Close indicators" class="rounded-lg p-2 text-gray-600 hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-gray-500"><i class="ri-close-line text-xl" aria-hidden="true"></i></button>
        </header>
        <div id="risk-indicator-body" class="max-h-[65vh] overflow-y-auto p-4 sm:p-5" aria-busy="false" tabindex="0">
            <p id="risk-indicator-message" role="status" aria-live="polite">Select a student to view indicators.</p>
            <div id="risk-indicator-content"></div>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 p-4 sm:p-5">
            <a id="risk-indicator-fallback" class="text-xs font-bold text-gray-700 underline underline-offset-4" href="#">Open dedicated indicators page</a>
            <button type="button" @click="$dispatch('close')" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-gray-500">Close</button>
        </footer>
    </section>
</x-modal>
