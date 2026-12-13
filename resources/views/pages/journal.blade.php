<x-app-layout active="Journal" heading="Private journal">
    <div x-data="journalPage()">
        <h2 class="in-title">Private journal</h2>
        <p class="in-sub mb-4">A quiet place to write what is on your mind. This draft is saved locally on your device.</p>
        <x-card class="in-form">
            <h2>Today’s reflection</h2>
            <p class="mb-4">Prompt: What am I carrying today, and what is one small thing I can do for myself?</p>
            <x-textarea x-model="text" rows="12" placeholder="Write freely here..." aria-label="Journal entry" />
            <div class="d-flex align-items-center gap-3 mt-4">
                <button type="button" @click="save()" class="btn-default btn-noarrow">Save journal</button>
                <p x-show="saved" x-cloak class="mb-0" style="font-weight: 700; color: var(--accent-secondary-color);" x-text="saved"></p>
            </div>
        </x-card>
    </div>
</x-app-layout>
