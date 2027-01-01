@php
    $name = $data['title'] ?: $user->name;
    $description = $data['headline'] ?: Str::limit(App\Helpers\MarkdownHelper::toText($data['summary']), 120);
    $person = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $user->name,
        'jobTitle' => $data['experience'][0]['position'] ?? null,
        'description' => $description,
        'url' => route('resume.public', $resume->slug),
        'image' => $user->avatarUrl() ? url($user->avatarUrl()) : null,
        'sameAs' => array_values(array_filter([$data['contact']['website'], $data['contact']['github'], $data['contact']['cake'], $data['contact']['linkedin']])),
        'knowsAbout' => array_merge(...array_column($data['skills'], 'items') ?: [[]]),
    ]);
@endphp

<x-layouts.public :title="$name" :description="$description ?: $name.'的履歷'" :image="$user->avatarUrl()" og-type="profile">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode($person, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    </x-slot:head>
    <x-slot:nav><x-public-nav :$user :$resume current="resume" /></x-slot:nav>
    <x-slot:actions>
        @if (config('resume.downloads_enabled'))
            <flux:dropdown align="end">
                <flux:button size="sm" variant="ghost" icon:trailing="chevron-down">下載</flux:button>
                <flux:menu>
                    <flux:menu.item :href="route('resume.pdf', $resume->slug)">下載 PDF</flux:menu.item>
                    <flux:menu.item :href="route('resume.docx', $resume->slug)">下載 DOCX</flux:menu.item>
                    <flux:menu.item :href="route('resume.exports', $resume->slug)">下載全部</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
        @endif
        <flux:button size="sm" variant="ghost" icon="printer" onclick="window.print()"><span class="max-sm:sr-only">列印或存成 PDF</span></flux:button>
    </x-slot:actions>

    <main class="print-page mx-auto max-w-5xl px-5 pt-10 sm:px-8 sm:pt-16">
        @if ($wantsQuestions && $missingTopics === 0)
            <livewire:resume-questions />
        @elseif ($wantsQuestions)
            <p class="print-hide mb-12 bg-surface p-5">提問區還沒開放，還有 {{ $missingTopics }} 題面試基本問答要準備。這段只有你看得到。<a href="{{ route('notes') }}" class="text-link">現在準備</a></p>
        @endif
        <x-resume.sheet :$data :$user />
    </main>
</x-layouts.public>
