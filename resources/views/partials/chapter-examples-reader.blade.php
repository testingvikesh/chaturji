@props([
    'subject',
    'chapter',
    'material',
    'examples',
    'backUrl' => null,
    'practiceMode' => false,
    'readerNav' => [],
    'canEditExamples' => false,
    'exampleEditMedium' => null,
])

@php
    use App\Support\MaterialWorkedExamples;

    $hasTextbookPdf = $material && method_exists($material, 'hasTextbookPdf') && $material->hasTextbookPdf();
    $textbookPdfUrl = $hasTextbookPdf ? route('materials.textbook-pdf', $material) : null;
    $textbookPublicUrl = $material?->textbookPdfPublicUrl();

    if ($material && method_exists($material, 'textbookPageImages')) {
        $material->loadMissing('topics');
        $textbookPageImages = $material->textbookPageImages();
    } else {
        $textbookPageImages = collect();
    }

    $showTextbook = $hasTextbookPdf
        || filled($textbookPublicUrl)
        || $textbookPageImages->isNotEmpty()
        || ($material && filled($material->material_attachment ?? null));

    $pages = MaterialWorkedExamples::pagesForMaterial($material, $examples);
    $requestedPage = trim((string) request('page', ''));
    $defaultPage = $pages->contains($requestedPage)
        ? $requestedPage
        : (string) ($pages->first() ?: '1');
    $pageCounts = $examples
        ->groupBy(fn ($row) => \App\Support\MaterialWorkedExamples::normalizePage($row['page'] ?? '') ?: '0')
        ->map->count()
        ->all();
    $exampleLabels = MaterialWorkedExamples::exampleLabels($examples);
    $examplePageMap = MaterialWorkedExamples::examplePageMap($examples);
@endphp

<div class="admin-page material-reader"
     x-data="{
        currentPage: @js($defaultPage),
        counts: @js($pageCounts),
        labels: @js((object) $exampleLabels),
        pdfPages: @js((object) $examplePageMap),
        textbookOpen: false,
        textbookLoading: false,
        textbookTimer: null,
        setPage(page) {
            this.currentPage = String(page);
            const url = new URL(window.location.href);
            url.searchParams.set('page', this.currentPage);
            history.replaceState({}, '', url);
            if (this.textbookOpen) {
                this.startTextbookLoading();
            }
        },
        isPage(page) {
            return String(this.currentPage) === String(page);
        },
        pageLabel() {
            return this.labels[this.currentPage] || ('Page ' + this.currentPage);
        },
        pdfPage() {
            return this.pdfPages[this.currentPage] || this.currentPage;
        },
        pageCountLabel() {
            if (this.labels[this.currentPage]) {
                return this.labels[this.currentPage];
            }
            const n = this.counts[this.currentPage] || 0;
            return n + (n === 1 ? ' Example' : ' Examples') + ' · Page ' + this.currentPage;
        },
        startTextbookLoading() {
            this.textbookLoading = true;
            clearTimeout(this.textbookTimer);
            this.textbookTimer = setTimeout(() => { this.textbookLoading = false; }, 12000);
        },
        onTextbookLoaded() {
            this.textbookLoading = false;
            clearTimeout(this.textbookTimer);
        },
        openTextbook() {
            this.startTextbookLoading();
            this.textbookOpen = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => {
                const start = () => {
                    const box = document.querySelector('.textbook-modal [data-pdf-url]');
                    if (!box) {
                        this.watchTextbookImages();
                        return;
                    }
                    if (box.dataset.ready === '1') {
                        this.onTextbookLoaded();
                        return;
                    }
                    if (box.dataset.rendering === '1') {
                        return;
                    }
                    if (!window.renderTextbookPages) {
                        setTimeout(start, 200);
                        return;
                    }
                    window.renderTextbookPages(box);
                };
                setTimeout(start, 150);
                const el = document.getElementById('textbook-pdf-page-' + this.pdfPage())
                    || document.getElementById('textbook-page-' + this.currentPage);
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        },
        watchTextbookImages() {
            const pages = document.getElementById('textbook-pages');
            const img = pages ? pages.querySelector('img') : null;
            if (!img) {
                this.onTextbookLoaded();
                return;
            }
            if (img.complete && img.naturalWidth > 0) {
                this.onTextbookLoaded();
                return;
            }
            img.addEventListener('load', () => this.onTextbookLoaded(), { once: true });
            img.addEventListener('error', () => this.onTextbookLoaded(), { once: true });
        },
        closeTextbook() {
            this.textbookOpen = false;
            this.textbookLoading = false;
            clearTimeout(this.textbookTimer);
            document.body.classList.remove('overflow-hidden');
        }
     }"
     @keydown.escape.window="closeTextbook()"
     @textbook-ready.window="onTextbookLoaded()">
    <style>
        .material-reader,
        .material-reader button,
        .material-reader input,
        .material-reader select {
            font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
        }
    </style>
    <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
        @if ($backUrl)
            <a href="{{ $backUrl }}" class="text-brand-green hover:underline font-medium">&larr; Back to Index</a>
        @endif
        <span class="admin-badge-green">
            <span x-text="pageCountLabel()"></span>
        </span>
        @if ($showTextbook)
            <button type="button"
                    @click="openTextbook()"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-brand-green-200 bg-brand-green-50 px-3 text-xs sm:text-sm font-semibold text-brand-green shadow-sm transition hover:bg-brand-green hover:text-white hover:border-brand-green">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                Textbook
            </button>
        @endif
    </div>

    @if ($showTextbook)
        @include('partials.textbook-pdf-script')
        @once
            <style>
                .textbook-modal { position: fixed; inset: 0; z-index: 200; display: flex; width: 100vw; height: 100dvh; background: rgba(15, 23, 42, 0.65); }
                .textbook-modal-panel { position: relative; display: flex; flex-direction: column; width: 100%; height: 100%; max-height: 100dvh; overflow: hidden; background: #fff; }
                .textbook-pdf-canvas, .textbook-page-list { width: 100%; max-width: 100%; }
                .textbook-pdf-canvas canvas, .textbook-page-image { width: 100% !important; max-width: 100%; height: auto !important; }
                .textbook-loader-ganesh { width: 7rem; height: 7rem; object-fit: contain; filter: drop-shadow(0 10px 15px rgba(0,0,0,.12)); animation: textbook-ganesh 1.4s ease-in-out infinite; }
                .textbook-loader-spin { width: 36px; height: 36px; border: 4px solid #d1fae5; border-top-color: #15803d; border-radius: 9999px; animation: textbook-spin .75s linear infinite; }
                @keyframes textbook-ganesh { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: .88; transform: scale(1.04); } }
                @keyframes textbook-spin { to { transform: rotate(360deg); } }
                @media (min-width: 1280px) {
                    .textbook-modal { padding: 16px; }
                    .textbook-modal-panel { width: min(1100px, 100%); height: min(96dvh, 100%); margin: auto; border-radius: 16px; }
                }
            </style>
        @endonce
        <template x-teleport="body">
        <div x-show="textbookOpen"
             x-cloak
             class="textbook-modal"
             style="display: none;">
            <div class="absolute inset-0" @click="closeTextbook()"></div>
            <div class="textbook-modal-panel relative" @click.stop>
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                    <div class="flex min-w-0 items-center gap-2">
                        <button type="button"
                                @click="closeTextbook()"
                                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50"
                                aria-label="Back">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        </button>
                        <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-900">Textbook</p>
                        <p class="truncate text-xs text-slate-500">
                            {{ $material?->displayChapterName() }}
                            @if ($material?->material_attachment)
                                · {{ $material->textbookPdfFilename() }}
                            @endif
                            · Page <span x-text="pdfPage()"></span>
                        </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if ($textbookPdfUrl || $textbookPublicUrl)
                            <a href="{{ route('materials.textbook', $material) }}?return={{ urlencode(url()->full()) }}"
                               target="_blank"
                               rel="noopener"
                               class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Open PDF
                            </a>
                        @endif
                        <button type="button"
                                @click="closeTextbook()"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"
                                aria-label="Close">
                            &times;
                        </button>
                    </div>
                </div>

                <div class="relative min-h-0 flex-1 overflow-hidden bg-slate-100">
                    <div x-show="textbookLoading"
                         class="absolute inset-0 z-30 flex flex-col items-center justify-center gap-3"
                         style="background:linear-gradient(to bottom,#ecfdf5 0%,#ffffff 45%,#fffbeb 100%);">
                        <img src="{{ asset('images/brand/ganpati.png') }}"
                             alt="Shree Ganpati"
                             class="textbook-loader-ganesh">
                        <p class="text-base font-extrabold text-brand-green">જય શ્રી ગણેશ</p>
                        <div class="textbook-loader-spin" role="status" aria-label="Loading textbook"></div>
                        <p class="text-sm font-bold text-slate-800">Loading textbook…</p>
                        <p class="text-xs text-slate-500">Please wait while the PDF opens</p>
                    </div>
                    @if ($textbookPdfUrl || $textbookPublicUrl)
                        @include('partials.textbook-pdf-canvas', ['pdfUrl' => $textbookPdfUrl ?: $textbookPublicUrl])
                    @elseif ($textbookPageImages->isNotEmpty())
                        <div id="textbook-pages" class="h-full overflow-y-auto">
                            <div class="textbook-page-list mx-auto w-full space-y-4 p-3 sm:p-5">
                                @foreach ($textbookPageImages as $image)
                                    @php
                                        $pageNo = (int) ($image['page'] ?? 0);
                                        $pageRef = $pageNo > 0 ? (string) $pageNo : ($image['file'] ?? '1');
                                    @endphp
                                    <figure id="textbook-page-{{ $pageNo ?: $loop->iteration }}"
                                            class="textbook-page-card"
                                            :class="isPage(@js((string) ($pageNo ?: $loop->iteration))) ? 'ring-2 ring-brand-green' : ''">
                                        <figcaption class="textbook-page-caption">{{ $image['label'] ?? ('Page '.$pageRef) }}</figcaption>
                                        <img src="{{ route('materials.textbook-page', [$material, $pageRef]) }}"
                                             alt="{{ $image['label'] ?? 'Textbook page' }}"
                                             class="textbook-page-image"
                                             loading="{{ $loop->iteration < 3 ? 'eager' : 'lazy' }}">
                                    </figure>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="flex h-full items-center justify-center p-6 text-center">
                            <div>
                                <p class="text-sm font-semibold text-slate-700">Textbook PDF not found on server</p>
                                <p class="mt-1 text-xs text-slate-500 break-all">{{ $material?->material_attachment ?: 'No attachment path saved' }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        </template>
    @endif

    <div class="admin-card subject-chapter-topic-sticky-wrap sticky top-14 lg:top-0 z-40 overflow-hidden mb-4 shadow-lg">
        <div class="admin-card-top"></div>
        @include('partials.subject-chapter-topic-row', [
            'subjectName' => $subject->name,
            'chapterName' => $material->displayChapterName(),
            'topicName' => $exampleLabels[$defaultPage] ?? 'Page '.$defaultPage,
            'readerNav' => $readerNav ?? [],
            'subjectId' => $subject->id,
            'materialId' => $material->id,
            'topicId' => null,
            'pageMode' => true,
            'pages' => $pages,
            'pageLabels' => $exampleLabels,
        ])
    </div>

    @include('partials.worked-examples', [
        'examples' => $examples,
        'practiceMode' => $practiceMode,
        'heading' => 'Solved Examples — '.$material->displayChapterName(),
        'filterByPage' => true,
        'pages' => $pages,
        'pageLabels' => $exampleLabels,
        'canEditExamples' => $canEditExamples,
        'subject' => $subject,
        'exampleEditMedium' => $exampleEditMedium,
    ])
</div>
