@props([
    'subject',
    'chapter',
    'content',
    'sections',
    'questionGroups',
    'questionGroupLabels',
    'topic' => null,
    'backUrl' => null,
    'practiceMode' => false,
    'material' => null,
    'textbookPoints' => null,
    'readerNav' => [],
    'readerMaterialId' => null,
    'materialTopic' => null,
    'workedExamples' => null,
    'canEditQuestions' => false,
    'questionEditMedium' => null,
    'hideDetailsUntilEye' => false,
    'clickTrackUrl' => null,
])

@php
    use App\Support\ChapterMaterialHelper;
    use App\Support\TeacherChapterAccess;

    [$sections, $questionGroups] = TeacherChapterAccess::filterMaterial($sections, $questionGroups);

    $canEditQuestions = (bool) $canEditQuestions
        && $materialTopic
        && $subject
        && auth()->check()
        && (auth()->user()->role ?? null) === 'teacher';

    $isTeacher = auth()->check() && strtolower(trim((string) (auth()->user()->role ?? ''))) === 'teacher';
    $canManageMindmap = $isTeacher && $material;
    $canEditSummaryNote = $isTeacher
        && $canEditQuestions
        && $material
        && $materialTopic
        && $subject;

    $questionEditUrlBuilder = $canEditQuestions
        ? function ($question) use ($subject, $materialTopic, $questionEditMedium) {
            $key = (string) ($question->edit_key ?? '');
            if ($key === '') {
                return null;
            }

            $params = [
                'subject' => $subject,
                'materialTopic' => $materialTopic,
                'questionKey' => $key,
            ];
            if ($questionEditMedium) {
                $params['medium'] = $questionEditMedium;
            }

            return route('teacher.books.questions.edit', $params);
        }
        : null;

    $questionDeleteUrlBuilder = $canEditQuestions
        ? function ($question) use ($subject, $materialTopic, $questionEditMedium) {
            $key = (string) ($question->edit_key ?? '');
            if ($key === '' || ! \App\Support\MaterialQuestionEditor::isAddedKey($key)) {
                return null;
            }

            $params = [
                'subject' => $subject,
                'materialTopic' => $materialTopic,
                'questionKey' => $key,
            ];
            if ($questionEditMedium) {
                $params['medium'] = $questionEditMedium;
            }

            return route('teacher.books.questions.destroy', $params);
        }
        : null;

    $questionAddUrlBuilder = $canEditQuestions
        ? function (string $type) use ($subject, $materialTopic, $questionEditMedium) {
            if (! in_array($type, \App\Support\MaterialQuestionEditor::ADDABLE_TYPES, true)) {
                return null;
            }

            $params = [
                'subject' => $subject,
                'materialTopic' => $materialTopic,
                'type' => $type,
            ];
            if ($questionEditMedium) {
                $params['medium'] = $questionEditMedium;
            }

            return route('teacher.books.questions.create', $params);
        }
        : null;

    $questionImportantUrlBuilder = $canEditQuestions
        ? function ($question) use ($subject, $materialTopic, $questionEditMedium) {
            $key = (string) ($question->edit_key ?? '');
            if ($key === '') {
                return null;
            }

            $params = [
                'subject' => $subject,
                'materialTopic' => $materialTopic,
                'questionKey' => $key,
            ];
            if ($questionEditMedium) {
                $params['medium'] = $questionEditMedium;
            }

            return route('teacher.books.questions.important', $params);
        }
        : null;

    $partition = ChapterMaterialHelper::partitionSections($sections);
    $introduction = $partition['introduction'];
    $trailer = $partition['trailer'];
    $importance = $partition['importance'];
    $bodySections = $partition['body']->reject(
        fn ($section) => (is_object($section) ? ($section->section_type ?? null) : ($section['section_type'] ?? null)) === 'story'
    )->values();

    $orderedQuestionGroups = ChapterMaterialHelper::orderQuestionGroups(
        \App\Models\ChapterQuestion::filterReaderGroups($questionGroups)
    );
    [$knowledgeLadderQuestions, $otherQuestionGroups] = ChapterMaterialHelper::splitKnowledgeLadder($orderedQuestionGroups);
    [$lineToLineQuestions, $otherQuestionGroups] = ChapterMaterialHelper::splitQuestionGroup($otherQuestionGroups, 'line_to_line');

    $translationStudy = null;
    $sectionData = ($materialTopic && method_exists($materialTopic, 'sectionData')) ? $materialTopic->sectionData() : null;
    $subjectName = is_object($subject) ? ($subject->name ?? '') : '';
    $materialSubject = is_object($material) ? ($material->subject ?? '') : '';
    if (is_array($sectionData) && \App\Support\SanskritTranslationStudy::isSanskrit($subjectName, $materialSubject, $materialTopic->title ?? '', $materialTopic->title_gu ?? '')) {
        $translationStudy = \App\Support\SanskritTranslationStudy::extract($sectionData);
        if (is_array($translationStudy)) {
            $translateQuestions = $otherQuestionGroups['translate'] ?? collect();
            if ($canEditQuestions && is_callable($questionEditUrlBuilder) && $translateQuestions->isNotEmpty()) {
                foreach ($translationStudy['pairs'] as $index => $pair) {
                    $source = trim((string) ($pair['source'] ?? ''));
                    $needle = preg_replace('/\s+/u', ' ', $source) ?? $source;
                    $match = $needle === '' ? null : $translateQuestions->first(function ($question) use ($needle) {
                        $text = preg_replace('/\s+/u', ' ', (string) ($question->question_text ?? '')) ?? '';

                        return $text !== '' && str_contains($text, $needle);
                    });
                    if (! $match && $translateQuestions->count() === count($translationStudy['pairs'])) {
                        $match = $translateQuestions->values()->get($index);
                    }
                    $editUrl = $match ? $questionEditUrlBuilder($match) : null;
                    if ($editUrl) {
                        $translationStudy['pairs'][$index]['edit_url'] = $editUrl;
                    }
                    $importantUrl = $match && is_callable($questionImportantUrlBuilder)
                        ? $questionImportantUrlBuilder($match)
                        : null;
                    if ($importantUrl) {
                        $translationStudy['pairs'][$index]['important_url'] = $importantUrl;
                        $translationStudy['pairs'][$index]['is_important'] = (bool) ($match->is_important ?? false);
                    }
                }
            }
            unset($otherQuestionGroups['translate']);
        }
    }

    if ($canEditQuestions) {
        foreach (\App\Support\MaterialQuestionEditor::ADDABLE_TYPES as $addType) {
            if (! isset($otherQuestionGroups[$addType])) {
                $otherQuestionGroups[$addType] = collect();
            }
        }
        $otherQuestionGroups = \App\Support\ChapterMaterialHelper::orderQuestionGroups($otherQuestionGroups);
    }

    $visibleQuestionLabels = collect($orderedQuestionGroups)->mapWithKeys(fn ($questions, $type) => [
        $type => $questionGroupLabels[$type] ?? \App\Models\ChapterQuestion::labelForType($type),
    ]);
    foreach ($otherQuestionGroups as $type => $questions) {
        $visibleQuestionLabels[$type] = $visibleQuestionLabels[$type] ?? \App\Models\ChapterQuestion::labelForType((string) $type);
    }

    $totalQuestions = collect($orderedQuestionGroups)->sum(fn ($questions) => $questions->count());

    $gksSections = ChapterMaterialHelper::gksSections($bodySections);
    $hasGksSections = $gksSections->isNotEmpty();
    $gksPillLabel = $hasGksSections ? ChapterMaterialHelper::gksPillLabel($gksSections) : null;

    $tocPillBase = 'material-reader-toc-link inline-flex h-9 min-h-9 items-center justify-center gap-1 rounded-full px-3 text-xs sm:text-sm font-semibold leading-none shadow-sm transition';
    $tocPillContent = $tocPillBase.' border border-brand-green-200 bg-white text-brand-green hover:bg-brand-green hover:text-white hover:border-brand-green';
    $tocPillQuestion = $tocPillBase.' material-reader-toc-link--question border border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-500 hover:text-white hover:border-amber-500';

    $hasTextbookPdf = $material && method_exists($material, 'hasTextbookPdf') && $material->hasTextbookPdf();
    $textbookPoints = collect($textbookPoints ?? []);
    $hasTextbookPoints = $textbookPoints->isNotEmpty();
    $textbookPageImages = collect();
    try {
        if ($material && method_exists($material, 'textbookPageImages')) {
            // Prefer already-loaded lightweight topics; avoid pulling section_json blobs.
            if (! $material->relationLoaded('topics')) {
                $material->setRelation(
                    'topics',
                    $material->topics()
                        ->orderBy('topic_order')
                        ->get(['id', 'material_id', 'topic_order', 'title', 'title_gu', 'image_url', 'generated'])
                );
            }
            $textbookPageImages = $material->textbookPageImages();
        }
    } catch (\Throwable $e) {
        report($e);
        $textbookPageImages = collect();
    }
    $topicPageNumber = is_object($materialTopic) ? (int) ($materialTopic->topic_order ?? 0) : 0;
    $topicPageImage = $textbookPageImages->firstWhere('topic_id', (int) (is_object($materialTopic) ? ($materialTopic->id ?? 0) : 0))
        ?: ($topicPageNumber > 0 ? $textbookPageImages->firstWhere('page', $topicPageNumber) : null);
    $showTextbookModal = $hasTextbookPdf || $hasTextbookPoints || $textbookPageImages->isNotEmpty() || ($material && filled($material->material_attachment ?? null));

    $workedExamples = collect($workedExamples ?? []);
    if ($workedExamples->isEmpty() && $materialTopic) {
        $workedExamples = \App\Support\MaterialWorkedExamples::fromTopic($materialTopic);
    }

    $summaryLinks = collect();
    if ($introduction) {
        $summaryLinks->push(['label' => 'Introduction', 'anchor' => 'section-'.$introduction->id, 'style' => 'content']);
    }
    if ($trailer) {
        $summaryLinks->push(['label' => 'Trailer', 'anchor' => 'section-'.$trailer->id, 'style' => 'content']);
    }
    if ($importance) {
        $summaryLinks->push(['label' => 'Importance of this topic', 'anchor' => 'section-'.$importance->id, 'style' => 'content']);
    }
    if ($knowledgeLadderQuestions) {
        $summaryLinks->push([
            'label' => 'Knowledge Ladder ('.$knowledgeLadderQuestions->count().')',
            'anchor' => 'questions-knowledge_ladder',
            'style' => 'content',
        ]);
    }
    if ($lineToLineQuestions) {
        $summaryLinks->push([
            'label' => 'Line to Line ('.$lineToLineQuestions->count().')',
            'anchor' => 'questions-line_to_line',
            'style' => 'content',
        ]);
    }
    foreach ($bodySections as $section) {
        if ($section->isGksSection()) {
            continue;
        }
        $summaryLinks->push([
            'label' => $section->title ?: $section->typeLabel(),
            'anchor' => 'section-'.$section->id,
            'style' => 'content',
        ]);
    }
    if ($hasGksSections) {
        $summaryLinks->push(['label' => $gksPillLabel, 'anchor' => 'section-gks', 'style' => 'content']);
    }
    if ($workedExamples->isNotEmpty()) {
        $summaryLinks->push([
            'label' => 'Examples ('.$workedExamples->count().')',
            'anchor' => 'worked-examples',
            'style' => 'content',
        ]);
    }
    $summaryTranslate = null;
    if (is_array($translationStudy ?? null)) {
        $translateCount = count($translationStudy['pairs'] ?? []);
        $summaryTranslate = [
            'label' => 'Translate'.($translateCount > 0 ? ' ('.$translateCount.')' : ''),
            'anchor' => 'sanskrit-translate',
            'style' => 'content',
        ];
    }
    $summaryTranslateAdded = false;
    foreach ($otherQuestionGroups as $type => $questions) {
        $summaryLinks->push([
            'label' => ($visibleQuestionLabels[$type] ?? $type).' ('.$questions->count().')',
            'anchor' => 'questions-'.$type,
            'style' => 'question',
        ]);
        if ($type === 'five_marks' && $summaryTranslate) {
            $summaryLinks->push($summaryTranslate);
            $summaryTranslateAdded = true;
        }
    }
    if ($summaryTranslate && ! $summaryTranslateAdded) {
        $summaryLinks->push($summaryTranslate);
    }
    $hasSummaryLinks = $summaryLinks->isNotEmpty();
    $hideDetailsUntilEye = (bool) $hideDetailsUntilEye;

    $summaryNote = \App\Support\MaterialSummaryNote::forMaterial($material instanceof \App\Models\Material ? $material : null);
    $storyCard = \App\Support\MaterialStory::fromSection(is_array($sectionData) ? $sectionData : null);
    $summaryNoteLabels = $summaryNote['labels'];
    $sectionLabels = $summaryLinks->mapWithKeys(fn ($link) => [$link['anchor'] => $link['label']])->all();
    $tocToggleAttrs = function (string $anchor) use ($hideDetailsUntilEye): string {
        if (! $hideDetailsUntilEye) {
            return '';
        }

        return ' data-section="'.e($anchor).'" @click.prevent="toggleSection($el.dataset.section)" :class="isSectionOpen($el.dataset.section) ? \'is-open\' : \'\'" :aria-pressed="isSectionOpen($el.dataset.section) ? \'true\' : \'false\'"';
    };
@endphp

@once
    <script>
        window.materialReader = function (config) {
            config = config || {};
            return {
                pdfOpen: false,
                textbookOpen: false,
                textbookLoading: false,
                textbookTimer: null,
                studyPanel: null,
                copiedPage: '',
                mindmapEditor: null,
                summaryOpen: false,
                sectionWise: !!config.sectionWise,
                clickUrl: config.clickUrl || '',
                openSections: {},
                topicPage: Number(config.topicPage || 0),
                init() {
                    if (new URLSearchParams(window.location.search).get('study') === 'note') {
                        this.openStudy('note');
                    }
                    if (!this.sectionWise) {
                        this.openRequestedSection();
                        return;
                    }
                    this.$root.querySelectorAll('details[data-section]').forEach((gate) => {
                        gate.open = false;
                        gate.addEventListener('toggle', () => {
                            if (gate.open) {
                                this.closeOtherSections(gate);
                                this.recordSectionClick(gate.dataset.section);
                            }
                            this.syncSection(gate.dataset.section, gate.open);
                        });
                    });
                    this.openSections = {};
                    this.openRequestedSection();
                },
                openRequestedSection() {
                    const openAnchor = new URLSearchParams(window.location.search).get('open');
                    if (!openAnchor) {
                        return;
                    }
                    const gate = document.getElementById('gate-' + openAnchor);
                    if (gate && gate.tagName === 'DETAILS') {
                        gate.open = true;
                    }
                    const target = document.getElementById(openAnchor) || gate;
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                },
                closeOtherSections(gate) {
                    this.$root.querySelectorAll('details[data-section]').forEach((other) => {
                        if (other !== gate && other.open) {
                            other.open = false;
                        }
                    });
                },
                syncSection(id, open) {
                    const next = Object.assign({}, this.openSections);
                    if (open) {
                        next[id] = true;
                    } else {
                        delete next[id];
                    }
                    this.openSections = next;
                },
                isSectionOpen(id) {
                    return !!(id && this.openSections[id]);
                },
                recordSectionClick(id) {
                    if (!this.clickUrl || !id) {
                        return;
                    }
                    const token = document.querySelector('meta[name="csrf-token"]');
                    const body = new FormData();
                    body.append('section', id);
                    fetch(this.clickUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token ? token.content : '',
                            'Accept': 'application/json',
                        },
                        body: body,
                        keepalive: true,
                    }).catch(function () {});
                },
                toggleSection(id, scroll) {
                    if (scroll === undefined) {
                        scroll = true;
                    }
                    if (!this.sectionWise || !id) {
                        return;
                    }
                    const gate = document.getElementById('gate-' + id);
                    if (!gate) {
                        return;
                    }
                    const willOpen = !gate.open;
                    if (willOpen) {
                        this.closeOtherSections(gate);
                    }
                    gate.open = willOpen;
                    if (gate.open && window.history && window.history.replaceState) {
                        window.history.replaceState(null, '', '#' + id);
                    }
                    if (gate.open && scroll) {
                        this.$nextTick(() => gate.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                    }
                },
                startTextbookLoading() {
                    this.textbookLoading = true;
                    clearTimeout(this.textbookTimer);
                    this.textbookTimer = setTimeout(() => { this.textbookLoading = false; }, 15000);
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
                        const el = document.getElementById(this.topicPage ? 'textbook-page-' + this.topicPage : 'textbook-pages');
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
                    if (!this.studyPanel && !this.summaryOpen && !this.pdfOpen) {
                        document.body.classList.remove('overflow-hidden');
                    }
                },
                openStudy(kind) {
                    this.studyPanel = kind;
                    document.body.classList.add('overflow-hidden');
                },
                closeStudy() {
                    this.studyPanel = null;
                    this.copiedPage = '';
                    this.mindmapEditor = null;
                    if (!this.textbookOpen && !this.summaryOpen && !this.pdfOpen) {
                        document.body.classList.remove('overflow-hidden');
                    }
                },
                openMindmapEditor(page, url) {
                    this.mindmapEditor = { page: String(page), url: url || '' };
                },
                closeMindmapEditor() {
                    this.mindmapEditor = null;
                },
                copyPage(text, key) {
                    const value = String(text || '');
                    if (!value) {
                        return;
                    }
                    const mark = () => {
                        this.copiedPage = String(key);
                        setTimeout(() => {
                            if (this.copiedPage === String(key)) {
                                this.copiedPage = '';
                            }
                        }, 1600);
                    };
                    const fallback = () => {
                        const area = document.createElement('textarea');
                        area.value = value;
                        area.setAttribute('readonly', '');
                        area.style.position = 'fixed';
                        area.style.left = '-9999px';
                        document.body.appendChild(area);
                        area.select();
                        try { document.execCommand('copy'); } catch (e) {}
                        document.body.removeChild(area);
                        mark();
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(value).then(mark).catch(fallback);
                    } else {
                        fallback();
                    }
                },
                goToSummaryPoint(anchor) {
                    this.summaryOpen = false;
                    if (!anchor) {
                        return;
                    }
                    const gate = document.getElementById('gate-' + anchor);
                    if (gate && gate.tagName === 'DETAILS') {
                        if (this.sectionWise) {
                            this.closeOtherSections(gate);
                        }
                        gate.open = true;
                    }
                    this.$nextTick(() => {
                        setTimeout(() => {
                            const el = document.getElementById(anchor) || gate;
                            if (!el) {
                                return;
                            }
                            const bar = document.querySelector('.subject-chapter-topic-sticky-wrap');
                            const offset = (bar ? bar.getBoundingClientRect().height : 0) + 16;
                            const top = el.getBoundingClientRect().top + window.pageYOffset - offset;
                            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
                            if (window.history && window.history.replaceState) {
                                window.history.replaceState(null, '', '#' + anchor);
                            }
                            el.classList.add('ring-2', 'ring-brand-green', 'bg-emerald-50');
                            setTimeout(() => el.classList.remove('ring-2', 'ring-brand-green', 'bg-emerald-50'), 1800);
                        }, 40);
                    });
                }
            };
        };
    </script>
@endonce
<div class="admin-page material-reader" x-data="materialReader({{ \Illuminate\Support\Js::from(['sectionWise' => (bool) $hideDetailsUntilEye, 'clickUrl' => (string) ($clickTrackUrl ?? ''), 'topicPage' => (int) ($topicPageNumber ?: 0)]) }})" @keydown.escape.window="mindmapEditor ? closeMindmapEditor() : (closeTextbook(), closeStudy())" @textbook-ready.window="onTextbookLoaded()">
    @if ($hasSummaryLinks)
        <button type="button"
                @click="summaryOpen = true"
                class="fixed right-3 sm:right-5 top-1/2 -translate-y-1/2 z-50 inline-flex flex-col items-center justify-center gap-1 rounded-2xl border-2 border-brand-green bg-brand-green px-3 py-4 text-xs sm:text-sm font-bold text-white shadow-xl shadow-brand-green/30 hover:bg-brand-green-dark hover:border-brand-green-dark transition"
                aria-label="Open summary">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h14"/>
            </svg>
            <span class="writing-mode-vertical tracking-wide" style="writing-mode: vertical-rl; text-orientation: mixed;">Summary</span>
        </button>
    @endif
    <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
        @if ($backUrl)
            <a href="{{ $backUrl }}" class="text-brand-green hover:underline font-medium">&larr; Back to Index</a>
        @endif
        <span class="admin-badge-green">{{ $content->languageLabel() }}</span>
        <span class="admin-badge-gold">{{ $totalQuestions }} Questions</span>
        @if ($showTextbookModal)
            <button type="button"
                    @click="openTextbook()"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-brand-green-200 bg-brand-green-50 px-3 text-xs sm:text-sm font-semibold text-brand-green shadow-sm transition hover:bg-brand-green hover:text-white hover:border-brand-green">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                Textbook
            </button>
        @endif
        <button type="button"
                @click="openStudy('note')"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border px-3 text-xs sm:text-sm font-semibold shadow-sm transition"
                style="border-color:#d4af37;background:#fff8e6;color:#8a6a12;">
            Summary Note
        </button>
        <button type="button"
                @click="openStudy('fill')"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border px-3 text-xs sm:text-sm font-semibold shadow-sm transition"
                style="border-color:#1a367c;background:#eef2ff;color:#1a367c;">
            Summary Fill Blanks
        </button>
        <button type="button"
                @click="openStudy('mindmap')"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border px-3 text-xs sm:text-sm font-semibold shadow-sm transition"
                style="border-color:#0f766e;background:#ecfdf5;color:#0f766e;">
            Mindmap
        </button>
        <button type="button"
                @click="openStudy('wh')"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border px-3 text-xs sm:text-sm font-semibold shadow-sm transition"
                style="border-color:#b45309;background:#fffbeb;color:#92400e;">
            W/H
        </button>
        @if ($content->hasOriginalPdf())
            <button type="button"
                    @click="pdfOpen = true"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-3 text-xs sm:text-sm font-semibold text-amber-900 shadow-sm transition hover:bg-amber-500 hover:text-white hover:border-amber-500">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                Practice PDF
            </button>
        @endif
    </div>

    @once
        <style>
            .study-modal { position: fixed; inset: 0; z-index: 400; display: flex; align-items: center; justify-content: center; width: 100vw; height: 100dvh; padding: 16px; background: rgba(11, 24, 56, 0.62); }
            .study-modal-panel { display: flex; flex-direction: column; width: min(880px, 100%); max-height: min(92dvh, 100%); overflow: hidden; background: #f6f3ea; border-radius: 22px; box-shadow: 0 28px 70px rgba(11, 24, 56, 0.35); border: 1px solid #e7d7b0; }
            .study-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; background: linear-gradient(90deg, #0b2a5b, #1a367c); color: #fff; }
            .study-modal-head p { margin: 0; color: #fff; font-size: 16px; letter-spacing: 0.01em; }
            .study-close { border: 0; border-radius: 999px; background: #d4af37; color: #1a367c; font-weight: 800; padding: 7px 14px; cursor: pointer; }
            .study-modal-body { overflow-y: auto; padding: 18px 18px 28px; font-family: "Nirmala UI", "Noto Sans Gujarati", "Noto Sans Devanagari", sans-serif; color: #1c1408; }
            .study-kicker { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
            .study-kicker span { display: inline-flex; align-items: center; border-radius: 999px; background: #fff4cc; color: #0b2a5b; font-weight: 800; font-size: 12px; padding: 4px 10px; }
            .study-note-page { background: #fffdf8; border: 1px solid #e4d7b8; border-radius: 18px; padding: 16px 18px 8px; margin-bottom: 16px; box-shadow: 0 8px 20px rgba(122, 92, 28, 0.06); }
            .study-note-page h3 { margin: 14px 0 8px; font-size: 1.12rem; color: #0b2a5b; }
            .study-label { display: inline-flex; align-items: center; gap: 6px; margin: 8px 0 6px; color: #1d4ed8; font-weight: 800; }
            .study-points { list-style: none; margin: 0 0 10px; padding: 0; }
            .study-points li { position: relative; margin: 0 0 8px; padding: 8px 10px 8px 28px; line-height: 1.55; background: #fff; border-radius: 12px; border: 1px solid #f1e6cc; }
            .study-points li:before { content: ""; position: absolute; left: 12px; top: 15px; width: 7px; height: 7px; border-radius: 99px; background: #d4af37; }
            .study-remember { margin: 8px 0 12px; padding: 10px 12px; border-radius: 12px; background: #eef6ff; color: #0b2a5b; font-weight: 700; line-height: 1.5; }
            .study-chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 12px; }
            .study-chips span, .study-flow { display: inline-block; background: #fff4cc; border-radius: 12px; padding: 7px 10px; font-weight: 700; }
            .study-flow { display: block; margin: 0 0 8px; text-align: center; }
            .study-trick { margin: 0 0 12px; padding: 12px; border-radius: 14px; background: #fff7ed; border: 1px dashed #fdba74; font-weight: 700; line-height: 1.5; }
            .study-page-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; margin-bottom: 8px; flex-wrap: wrap; }
            .study-page-top .study-kicker { margin-bottom: 0; flex: 1 1 220px; min-width: 0; }
            .study-copy { display: flex !important; justify-content: flex-end; align-items: center; flex-wrap: wrap; gap: 8px; margin: 0 0 0 auto; flex-shrink: 0; }
            .study-copy button, .study-copy a { display: inline-flex !important; align-items: center; gap: 6px; border: 1px solid #e4d7b8; background: #fff; color: #1a367c !important; border-radius: 999px; padding: 7px 12px; font-weight: 800; font-size: 12px; cursor: pointer; text-decoration: none; line-height: 1.2; white-space: nowrap; }
            .study-copy button.is-copied { background: #1a367c; color: #fff !important; border-color: #1a367c; }
            .study-copy .study-mindmap-btn { border-color: #0f766e; color: #0f766e !important; }
            .study-copy .study-edit-btn { border-color: #1a367c; background: #1a367c; color: #fff !important; }
            .study-copy svg { width: 15px; height: 15px; flex-shrink: 0; }
            .mindmap-editor { z-index: 460; }
            .mindmap-editor-panel { width: min(560px, 100%); background: #fffdf8; border-radius: 22px; border: 1px solid #e7d7b0; box-shadow: 0 28px 70px rgba(11, 24, 56, 0.35); overflow: hidden; }
            .mindmap-editor-body { padding: 16px; display: flex; flex-direction: column; gap: 12px; }
            .mindmap-editor-body img { width: 100%; max-height: 360px; object-fit: contain; border-radius: 14px; border: 1px solid #e4d7b8; background: #fff; }
            .mindmap-editor-actions { display: flex; flex-wrap: wrap; gap: 8px; }
            .mindmap-shot { width: 100%; margin: 0 0 16px; }
            .mindmap-shot img { width: 100%; border-radius: 16px; border: 1px solid #e4d7b8; background: #fff; }
            .mindmap-shot figcaption { margin-top: 6px; font-size: 12px; font-weight: 800; color: #1a367c; }
            .study-note-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
            .study-note-actions button, .study-answer-btn { background: #0b2a5b; color: #fff; border: 0; border-radius: 999px; padding: 7px 14px; font-weight: 800; cursor: pointer; }
            .study-answer-btn { background: #1d4ed8; margin-top: 8px; }
            .study-fill { margin: 0 0 12px; padding: 12px; border-radius: 14px; background: #fff; border: 1px solid #e4d7b8; }
            .study-fill p { margin: 0; line-height: 1.55; }
            .study-answer { margin-top: 8px; background: #ecfdf5; border-radius: 12px; padding: 8px 10px; font-weight: 800; color: #166534; }
            .study-map { display: flex; flex-direction: column; align-items: center; padding-top: 8px; }
            .study-map-center { min-width: 180px; max-width: 320px; padding: 16px 22px; border-radius: 18px; background: linear-gradient(180deg, #1a367c, #0b2a5b); color: #fff; text-align: center; font-weight: 800; box-shadow: 0 10px 24px rgba(11, 42, 91, 0.25); }
            .study-map-stem { width: 2px; height: 22px; background: #d4af37; }
            .study-map-branches { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; width: 100%; }
            .study-map-branch { border: 0; background: #fff; color: #0b2a5b; border-radius: 999px; padding: 9px 14px; font-weight: 800; cursor: pointer; box-shadow: 0 6px 16px rgba(122, 92, 28, 0.08); }
            .story-card { background: linear-gradient(180deg, #fffaf3 0%, #fff 90px); border: 1px solid #f0d7b0; border-radius: 20px; padding: 18px 18px 14px; box-shadow: 0 10px 28px rgba(146, 96, 24, 0.08); }
            .story-card strong { color: #9a3412; background: #fff3c4; border-radius: 6px; padding: 0 4px; }
            .story-headline { display: flex; gap: 10px; align-items: flex-start; margin: 0 0 8px; color: #c2410c; font-size: 1.2rem; font-weight: 800; line-height: 1.35; }
            .story-meta { display: inline-block; margin: 0 0 14px; padding: 6px 10px; border-radius: 999px; background: #eef2ff; color: #1e3a8a; font-size: 12px; font-weight: 700; }
            .story-kicker { display: inline-flex; align-items: center; gap: 6px; margin: 0 0 12px; padding: 6px 12px; border-radius: 12px; background: #fff1e6; color: #9a3412; font-weight: 800; }
            .story-line { margin: 0 0 8px; padding: 10px 12px 10px 14px; line-height: 1.7; background: #fff; border: 1px solid #f3e6cc; border-left: 4px solid #d4af37; border-radius: 12px; }
            .story-memory { margin: 12px 0 0; padding: 12px 14px; border-radius: 14px; background: linear-gradient(90deg, #fff7ed, #fff); border: 1px solid #fdba74; color: #9a3412; font-weight: 800; line-height: 1.55; }
            .wh-wrap { overflow-x: auto; border: 1px solid #ead7a2; border-radius: 16px; background: #fff; }
            .wh-table { width: 100%; border-collapse: collapse; font-size: 14px; }
            .wh-table th { background: linear-gradient(180deg, #f8e7b0, #f3d98a); color: #7a5412; text-align: left; padding: 12px; }
            .wh-table tbody tr:nth-child(even) { background: #fffaf0; }
            .wh-table td { padding: 12px; border-top: 1px solid #f3e6c4; vertical-align: top; line-height: 1.6; }
            .wh-pill { display: inline-block; border-radius: 999px; background: #e0e7ff; color: #1e3a8a; font-weight: 800; padding: 4px 10px; white-space: nowrap; }
            .wh-table td:last-child { color: #9a3412; font-weight: 700; }
        </style>
    @endonce
    <template x-teleport="body">
        <div x-show="studyPanel" x-cloak class="study-modal" style="display: none;" @click.self="closeStudy()">
            <div class="study-modal-panel" @click.stop>
                <div class="study-modal-head">
                    <p class="text-sm font-bold text-slate-900" x-text="({story:'Story', wh:'W/H Memory Table', fill:'Summary Fill Blanks', mindmap:'Mindmap'})[studyPanel] || 'Summary Note'"></p>
                    <button type="button" @click="closeStudy()" class="study-close">Close</button>
                </div>
                <div class="study-modal-body">
                    <div x-show="studyPanel === 'note'">
                        @forelse ($summaryNote['pages'] as $page)
                            <article class="study-note-page">
                                @php
                                    $pageCopy = \App\Support\MaterialSummaryNote::pageText($summaryNote['meta'], $summaryNoteLabels, $page);
                                    $pageKey = (string) ($page['page'] !== '' ? $page['page'] : $loop->iteration);
                                    $mindmapUrl = ($material && \App\Support\MindmapImage::page($pageKey) !== '')
                                        ? \App\Support\MindmapImage::url($material, $pageKey)
                                        : null;
                                    $summaryEditUrl = null;
                                    if ($canEditSummaryNote && preg_match('/^[A-Za-z0-9._-]+$/', $pageKey)) {
                                        $summaryEditParams = [
                                            'subject' => $subject,
                                            'materialTopic' => $materialTopic,
                                            'page' => $pageKey,
                                        ];
                                        if ($questionEditMedium) {
                                            $summaryEditParams['medium'] = $questionEditMedium;
                                        }
                                        $summaryEditUrl = route('teacher.books.summary-note.edit', $summaryEditParams);
                                    }
                                @endphp
                                <div class="study-page-top">
                                    <div class="study-kicker">
                                        <span>STD–{{ $summaryNote['meta']['standard'] }} {{ $summaryNote['meta']['subject'] }}</span>
                                        <span>Chapter {{ $summaryNote['meta']['chapter_no'] }}: {{ $summaryNote['meta']['chapter_name'] }}</span>
                                        @if ($page['page'] !== '')
                                            <span>PAGE NO. {{ $page['page'] }}</span>
                                        @endif
                                    </div>
                                    @if ($isTeacher)
                                    <div class="study-copy">
                                        <button type="button"
                                                @click="copyPage(@js($pageCopy), @js($pageKey))"
                                                :class="copiedPage === @js($pageKey) && 'is-copied'"
                                                :aria-label="copiedPage === @js($pageKey) ? 'Copied' : 'Copy page summary'">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                            <span x-text="copiedPage === @js($pageKey) ? 'Copied' : 'Copy'">Copy</span>
                                        </button>
                                        @if ($summaryEditUrl)
                                            <a href="{{ $summaryEditUrl }}" class="study-edit-btn">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit</span>
                                            </a>
                                        @endif
                                        @if ($canManageMindmap && \App\Support\MindmapImage::page($pageKey) !== '')
                                            <button type="button"
                                                    class="study-mindmap-btn"
                                                    @click="openMindmapEditor(@js($pageKey), @js($mindmapUrl ?? ''))">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                <span>Mindmap</span>
                                            </button>
                                        @endif
                                    </div>
                                    @endif
                                </div>
                                @if ($page['unclear'] !== '' && $page['topics'] === [])
                                    <p>{{ $page['unclear'] }}</p>
                                @endif
                                @foreach ($page['topics'] as $index => $topicNote)
                                    <h3>{{ $topicNote['emoji'] }} Topic {{ $index + 1 }} – {!! \App\Support\MaterialSummaryNote::rich($topicNote['name']) !!}</h3>
                                    <p class="study-label">{{ $summaryNoteLabels['main'] }}</p>
                                    <ul class="study-points">
                                        @foreach ($topicNote['points'] as $point)
                                            <li>{!! \App\Support\MaterialSummaryNote::rich($point) !!}</li>
                                        @endforeach
                                    </ul>
                                    @if ($topicNote['remember'] !== '')
                                        <p class="study-remember">{{ $summaryNoteLabels['remember'] }}: {!! \App\Support\MaterialSummaryNote::rich($topicNote['remember']) !!}</p>
                                    @endif
                                @endforeach
                                @if ($page['exam_words'] !== [])
                                    <h3>{{ $summaryNoteLabels['exam'] }}</h3>
                                    <div class="study-chips">
                                        @foreach ($page['exam_words'] as $word)
                                            <span>{!! \App\Support\MaterialSummaryNote::rich($word) !!}</span>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($page['glance'] !== [])
                                    <h3>{{ $summaryNoteLabels['glance'] }}</h3>
                                    @foreach ($page['glance'] as $step)
                                        <p class="study-flow">{!! \App\Support\MaterialSummaryNote::rich($step) !!}</p>
                                    @endforeach
                                @endif
                                @if ($page['memory_trick'] !== '')
                                    <h3>{{ $summaryNoteLabels['trick'] }}</h3>
                                    <p class="study-trick">{!! \App\Support\MaterialSummaryNote::rich($page['memory_trick']) !!}</p>
                                    @if ($page['trick_note'] !== '')
                                        <p>{!! \App\Support\MaterialSummaryNote::rich($page['trick_note']) !!}</p>
                                    @endif
                                @endif
                            </article>
                        @empty
                            <p class="text-sm text-slate-500">Summary note is not ready for this chapter yet.</p>
                        @endforelse
                    </div>
                    <div x-show="studyPanel === 'fill'" x-data="{ showAll: false, open: {} }">
                        @if ($summaryNote['fills'] !== [])
                            <div class="study-note-actions">
                                <button type="button" @click="showAll = true">Show all answers</button>
                                <button type="button" @click="showAll = false; open = {}">Hide answers</button>
                            </div>
                        @endif
                        @forelse ($summaryNote['fills'] as $fillPage)
                            <article class="study-note-page">
                                <h3>PAGE {{ $fillPage['page'] }} – {{ $summaryNoteLabels['fill'] }}</h3>
                                @foreach ($fillPage['topics'] as $fillTopic)
                                    <h4>{{ $fillTopic['emoji'] }} {!! \App\Support\MaterialSummaryNote::rich($fillTopic['name']) !!}</h4>
                                    @foreach ($fillTopic['questions'] as $question)
                                        @php $fillKey = $fillPage['page'].'-'.$question['n']; @endphp
                                        <div class="study-fill">
                                            <p><strong>{{ $question['n'] }}.</strong> {!! \App\Support\MaterialSummaryNote::rich($question['blank']) !!}</p>
                                            @if ($question['answer'] !== '')
                                                <button type="button" class="study-answer-btn" data-key="{{ $fillKey }}" @click="open = Object.assign({}, open, { [$el.dataset.key]: !open[$el.dataset.key] })">{{ $summaryNoteLabels['seeAnswer'] }}</button>
                                                <p class="study-answer" x-show="showAll || open[$el.dataset.key]" x-cloak data-key="{{ $fillKey }}">{{ $summaryNoteLabels['seeAnswer'] }}: {!! \App\Support\MaterialSummaryNote::rich($question['answer']) !!}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                @endforeach
                                @php $fillChain = $fillPage['revision_chain'] ?? []; @endphp
                                @if ($fillChain !== [])
                                    <h3>{{ $summaryNoteLabels['chain'] }}</h3>
                                    @foreach ($fillChain as $step)
                                        <p class="study-flow">{!! \App\Support\MaterialSummaryNote::rich($step) !!}</p>
                                    @endforeach
                                @endif
                            </article>
                        @empty
                            <p class="text-sm text-slate-500">Fill in the blanks are not ready for this chapter yet.</p>
                        @endforelse
                        @php
                            $close = $summaryNote['close'] ?? [];
                            $closeChain = $close['revision_chain'] ?? [];
                            $closeQuick = $close['quick_revision'] ?? [];
                        @endphp
                        @if ($closeChain !== [] || $closeQuick !== [])
                            <article class="study-note-page">
                                @if ($closeChain !== [])
                                    <h3>{{ $summaryNoteLabels['chain'] }}</h3>
                                    @foreach ($closeChain as $step)
                                        <p class="study-flow">{!! \App\Support\MaterialSummaryNote::rich($step) !!}</p>
                                    @endforeach
                                @endif
                                @if ($closeQuick !== [])
                                    <h3>Quick Revision</h3>
                                    <ul class="study-points">
                                        @foreach ($closeQuick as $line)
                                            <li>{!! \App\Support\MaterialSummaryNote::rich($line) !!}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </article>
                        @endif
                    </div>
                    <div x-show="studyPanel === 'story'">
                        <article class="story-card">
                            @if ($storyCard['headline'] !== '')
                                <h3 class="story-headline">📖 {{ $storyCard['headline'] }}</h3>
                            @endif
                            @if ($storyCard['meta_line'] !== '')
                                <p class="story-meta">{{ $storyCard['meta_line'] }}</p>
                            @endif
                            @if (($storyCard['topic_theme'] ?? '') !== '')
                                <p class="story-meta"><strong>પાઠનો મુખ્ય વિષય:</strong> {!! \App\Support\MaterialSummaryNote::rich($storyCard['topic_theme']) !!}</p>
                            @endif
                            @if ($storyCard['title'] !== '')
                                <p class="story-kicker">🌟 Reverse Story : {{ $storyCard['title'] }}</p>
                            @endif
                            @foreach ($storyCard['paragraphs'] as $paragraph)
                                <p class="story-line">{!! \App\Support\MaterialSummaryNote::rich($paragraph) !!}</p>
                            @endforeach
                            @if (($storyCard['memory_chain'] ?? '') !== '')
                                <p class="story-memory">🔗 {!! \App\Support\MaterialSummaryNote::rich($storyCard['memory_chain']) !!}</p>
                            @endif
                            @if (($storyCard['important_facts'] ?? []) !== [])
                                <div class="story-memory">
                                    <p><strong>📌 Important Facts Revision</strong></p>
                                    <ul style="margin:6px 0 0;padding-left:18px;">
                                        @foreach ($storyCard['important_facts'] as $fact)
                                            <li>{!! \App\Support\MaterialSummaryNote::rich($fact) !!}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if (($storyCard['life_timeline'] ?? '') !== '')
                                <p class="story-memory">⏱ {!! \App\Support\MaterialSummaryNote::rich($storyCard['life_timeline']) !!}</p>
                            @endif
                            @if ($storyCard['memory_line'] !== '')
                                <p class="story-memory">🧠 {!! \App\Support\MaterialSummaryNote::rich($storyCard['memory_line']) !!}</p>
                            @endif
                            @if (($storyCard['imagination_note'] ?? '') !== '')
                                <p class="story-meta">📝 {!! \App\Support\MaterialSummaryNote::rich($storyCard['imagination_note']) !!}</p>
                            @endif
                            @if ($storyCard['moral'] !== '')
                                <p class="story-memory">{!! \App\Support\MaterialSummaryNote::rich($storyCard['moral']) !!}</p>
                            @endif
                            @if ($storyCard['paragraphs'] === [])
                                <p class="text-sm text-slate-500">Story is not ready for this topic yet.</p>
                            @endif
                        </article>
                    </div>
                    <div x-show="studyPanel === 'wh'">
                        @php
                            $summaryWhTopics = $summaryNote['wh_topics'] ?? [];
                            $hasSummaryWh = is_array($summaryWhTopics) && $summaryWhTopics !== [];
                        @endphp
                        @if ($hasSummaryWh)
                            @foreach ($summaryWhTopics as $whTopic)
                                <article class="story-card" style="margin-bottom:14px;">
                                    <h3 class="story-kicker">🧠 {{ $whTopic['emoji'] ?? '📌' }} {{ $whTopic['name'] }}</h3>
                                    <div class="wh-wrap">
                                        <table class="wh-table">
                                            <thead>
                                                <tr>
                                                    <th>WH</th>
                                                    <th>Question</th>
                                                    <th>Answer to remember</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach (($whTopic['rows'] ?? []) as $row)
                                                    <tr>
                                                        <td><span class="wh-pill">{!! \App\Support\MaterialSummaryNote::rich($row['wh']) !!}</span></td>
                                                        <td>{!! \App\Support\MaterialSummaryNote::rich($row['question']) !!}</td>
                                                        <td>{!! \App\Support\MaterialSummaryNote::rich($row['answer']) !!}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </article>
                            @endforeach
                        @else
                            <article class="story-card">
                                @if ($storyCard['headline'] !== '')
                                    <h3 class="story-headline">📖 {{ $storyCard['headline'] }}</h3>
                                @endif
                                @if ($storyCard['meta_line'] !== '')
                                    <p class="story-meta">{{ $storyCard['meta_line'] }}</p>
                                @endif
                                <h3 class="story-kicker">🧠 W/H Memory Table</h3>
                                @if ($storyCard['rows'] !== [])
                                    <div class="wh-wrap">
                                        <table class="wh-table">
                                            <thead>
                                                <tr>
                                                    <th>WH</th>
                                                    <th>Question</th>
                                                    <th>Answer to remember</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($storyCard['rows'] as $row)
                                                    <tr>
                                                        <td><span class="wh-pill">{!! \App\Support\MaterialSummaryNote::rich($row['wh']) !!}</span></td>
                                                        <td>{!! \App\Support\MaterialSummaryNote::rich($row['question']) !!}</td>
                                                        <td>{!! \App\Support\MaterialSummaryNote::rich($row['answer']) !!}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <p class="text-sm text-slate-500">W/H table is not ready yet. Generate Summary Note to create topic-wise W/H.</p>
                                @endif
                                @if ($storyCard['memory_line'] !== '')
                                    <p class="story-memory">📌 {!! \App\Support\MaterialSummaryNote::rich($storyCard['memory_line']) !!}</p>
                                @endif
                            </article>
                        @endif
                    </div>
                    <div x-show="studyPanel === 'mindmap'" class="study-map">
                        @php
                            $mindmapShots = [];
                            if ($material) {
                                foreach ($summaryNote['pages'] as $shotPage) {
                                    $shotKey = (string) ($shotPage['page'] ?? '');
                                    $shotUrl = \App\Support\MindmapImage::url($material, $shotKey);
                                    if ($shotUrl) {
                                        $mindmapShots[] = ['page' => $shotKey, 'url' => $shotUrl];
                                    }
                                }
                            }
                        @endphp
                        @foreach ($mindmapShots as $shot)
                            <figure class="mindmap-shot">
                                <img src="{{ $shot['url'] }}" alt="Mindmap page {{ $shot['page'] }}">
                                <figcaption>PAGE NO. {{ $shot['page'] }}</figcaption>
                            </figure>
                        @endforeach
                        @if ($mindmapShots === [])
                        <div class="study-map-center">{{ $materialTopic?->displayName() ?? ($content->title ?? 'Topic') }}</div>
                        @if ($summaryLinks->isNotEmpty())
                            <div class="study-map-stem"></div>
                        @endif
                        <div class="study-map-branches">
                            @forelse ($summaryLinks as $link)
                                <button type="button"
                                        class="study-map-branch"
                                        data-anchor="{{ $link['anchor'] }}"
                                        @click="closeStudy(); goToSummaryPoint($el.dataset.anchor)">
                                    {{ $link['label'] }}
                                </button>
                            @empty
                                <p class="text-sm text-slate-500">No mindmap for this topic yet.</p>
                            @endforelse
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </template>

    @if ($canManageMindmap)
        <template x-teleport="body">
            <div x-show="mindmapEditor" x-cloak class="study-modal mindmap-editor" style="display: none;" @click.self="closeMindmapEditor()">
                <div class="mindmap-editor-panel" @click.stop>
                    <div class="study-modal-head">
                        <p class="text-sm font-bold text-slate-900" x-text="mindmapEditor ? ('Mindmap · PAGE NO. ' + mindmapEditor.page) : 'Mindmap'"></p>
                        <button type="button" @click="closeMindmapEditor()" class="study-close">Close</button>
                    </div>
                    <div class="mindmap-editor-body">
                        <img x-show="mindmapEditor && mindmapEditor.url" :src="mindmapEditor ? mindmapEditor.url : ''" alt="Mindmap image">
                        <p x-show="mindmapEditor && !mindmapEditor.url" class="text-sm text-slate-500">No mindmap image for this page yet.</p>
                        <form method="POST" action="{{ route('mindmap-images.store', $material) }}" enctype="multipart/form-data" class="mindmap-editor-actions">
                            @csrf
                            <input type="hidden" name="page" :value="mindmapEditor ? mindmapEditor.page : ''">
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-sm" required>
                            <button type="submit" class="study-close">Save image</button>
                        </form>
                        <form x-show="mindmapEditor && mindmapEditor.url" method="POST" :action="mindmapEditor ? '{{ url('/materials/'.$material->id.'/mindmap-images') }}/' + mindmapEditor.page : ''" onsubmit="return confirm('Delete this mindmap image?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm font-bold text-red-600">Delete image</button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    @endif

    @if ($topicPageImage && $material)
        @php
            $topicPageRef = ((int) ($topicPageImage['page'] ?? 0)) > 0
                ? (string) $topicPageImage['page']
                : ($topicPageImage['file'] ?? '1');
        @endphp
        <figure class="textbook-topic-image-wrap">
            <img src="{{ route('materials.textbook-page', [$material, $topicPageRef]) }}"
                 alt="{{ $topicPageImage['label'] ?? 'Textbook page' }}"
                 class="textbook-topic-image">
            <figcaption class="textbook-topic-image-caption">{{ $topicPageImage['label'] ?? 'Textbook page' }}</figcaption>
        </figure>
    @endif

    @php
        $textbookPdfUrl = null;
        if ($material && $material->hasTextbookPdf()) {
            $textbookPdfUrl = route('materials.textbook-pdf', $material);
        }
        $textbookPublicUrl = $material?->textbookPdfPublicUrl();
    @endphp

    @if ($showTextbookModal)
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
                            {{ $material?->displayChapterName() ?? ($topic->name ?? 'Material') }}
                            @if ($material?->material_attachment)
                                · {{ $material->textbookPdfFilename() }}
                            @endif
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
                                        $isCurrent = $topicPageImage && (
                                            ((int) ($topicPageImage['page'] ?? 0) === $pageNo && $pageNo > 0)
                                            || (($topicPageImage['file'] ?? '') !== '' && ($topicPageImage['file'] ?? '') === ($image['file'] ?? ''))
                                        );
                                    @endphp
                                    <figure id="textbook-page-{{ $pageNo ?: $loop->iteration }}"
                                            class="textbook-page-card {{ $isCurrent ? 'textbook-page-card-current' : '' }}">
                                        <figcaption class="textbook-page-caption">{{ $image['label'] ?? ('Page '.$pageRef) }}</figcaption>
                                        <img src="{{ route('materials.textbook-page', [$material, $pageRef]) }}"
                                             alt="{{ $image['label'] ?? 'Textbook page' }}"
                                             class="textbook-page-image"
                                             loading="{{ $isCurrent || $loop->iteration < 3 ? 'eager' : 'lazy' }}"
                                             @if ($loop->first) @load="onTextbookLoaded()" @endif>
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

    @if ($content->hasOriginalPdf())
        <div x-show="pdfOpen"
             x-cloak
             class="fixed inset-0 z-[80] flex items-center justify-center p-3 sm:p-6"
             style="display: none;">
            <div class="absolute inset-0 bg-slate-900/60" @click="pdfOpen = false"></div>
            <div class="relative flex h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
                 @click.stop>
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-900">Practice PDF</p>
                        <p class="truncate text-xs text-slate-500">{{ $content->original_pdf_filename }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <a href="{{ route('chapter-content.original-pdf', $content) }}"
                           target="_blank"
                           class="inline-flex h-9 items-center rounded-lg border border-slate-200 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Open in new tab
                        </a>
                        <button type="button"
                                @click="pdfOpen = false"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"
                                aria-label="Close">
                            &times;
                        </button>
                    </div>
                </div>
                <div class="min-h-0 flex-1 bg-slate-100">
                    <iframe
                        x-show="pdfOpen"
                        src="{{ route('chapter-content.original-pdf', $content) }}"
                        class="h-full w-full border-0"
                        title="Practice PDF"></iframe>
                </div>
            </div>
        </div>
    @endif

    @if ($introduction || $trailer || $importance || $knowledgeLadderQuestions || $lineToLineQuestions || $bodySections->isNotEmpty() || ! empty($otherQuestionGroups) || $workedExamples->isNotEmpty() || is_array($translationStudy ?? null))
        <div class="admin-card subject-chapter-topic-sticky-wrap sticky top-14 lg:top-0 z-40 overflow-hidden mb-4 shadow-lg">
            <div class="admin-card-top"></div>
            @include('partials.subject-chapter-topic-row', [
                'subjectName' => $subject->name,
                'chapterName' => $chapter->name,
                'topicName' => $topic?->name ?? $content->title,
                'readerNav' => $readerNav ?? [],
                'subjectId' => $subject->id,
                'materialId' => $readerMaterialId ?? $material?->id,
                'topicId' => $topic?->id,
            ])
        </div>

        @if ($hideDetailsUntilEye)
            @once
                <style>
                    .material-reader-toc-link.is-open,
                    .material-reader-toc-link.is-open:hover {
                        background-color: rgb(26, 54, 124);
                        color: #fff;
                        border-color: rgb(26, 54, 124);
                    }
                    .material-reader-toc-link--question.is-open,
                    .material-reader-toc-link--question.is-open:hover {
                        background-color: #f59e0b;
                        color: #fff;
                        border-color: #f59e0b;
                    }
                    .material-reader-toc-link.is-open span,
                    .material-reader-toc-link--question.is-open span {
                        color: #fff;
                        opacity: 0.9;
                    }
                    .material-section-details {
                        margin-bottom: 0.75rem;
                        scroll-margin-top: 9rem;
                    }
                    .material-section-details > summary {
                        list-style: none;
                        cursor: pointer;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        gap: 0.75rem;
                        border-radius: 0.9rem;
                        border: 1px solid rgb(168, 184, 220);
                        background: #fff;
                        padding: 0.8rem 1rem;
                        font-weight: 700;
                        color: rgb(26, 54, 124);
                    }
                    .material-section-details > summary::-webkit-details-marker {
                        display: none;
                    }
                    .material-section-details[open] > summary {
                        background: rgb(26, 54, 124);
                        color: #fff;
                        border-color: rgb(26, 54, 124);
                    }
                    .material-section-details.is-question > summary {
                        border-color: #fcd34d;
                        background: #fffbeb;
                        color: #78350f;
                    }
                    .material-section-details.is-question[open] > summary {
                        background: #f59e0b;
                        color: #fff;
                        border-color: #f59e0b;
                    }
                    .material-section-details-action {
                        flex-shrink: 0;
                        font-size: 0.75rem;
                        font-weight: 700;
                    }
                    .material-section-details .hide-label {
                        display: none;
                    }
                    .material-section-details[open] .show-label {
                        display: none;
                    }
                    .material-section-details[open] .hide-label {
                        display: inline;
                    }
                    .material-section-details:not([open]) > .material-section-details-body {
                        display: none !important;
                    }
                    .material-section-details-body {
                        padding-top: 0.75rem;
                    }
                </style>
            @endonce
        @endif

        <nav class="material-reader-toc admin-card" aria-label="Page contents">
            <div class="material-reader-toc-body pt-4">
                @if ($hideDetailsUntilEye)
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Click a section to show or hide its details</p>
                @endif
                <div class="material-reader-toc-pills flex flex-wrap items-center gap-2">
                @if ($introduction)
                    <a href="#section-{{ $introduction->id }}" {!! $tocToggleAttrs('section-'.$introduction->id) !!} class="{{ $tocPillContent }}">Introduction</a>
                @endif
                @if ($trailer)
                    <a href="#section-{{ $trailer->id }}" {!! $tocToggleAttrs('section-'.$trailer->id) !!} class="{{ $tocPillContent }}">Trailer</a>
                @endif
                @if ($importance)
                    <a href="#section-{{ $importance->id }}" {!! $tocToggleAttrs('section-'.$importance->id) !!} class="{{ $tocPillContent }}">Importance of this topic</a>
                @endif
                @if ($knowledgeLadderQuestions)
                    <a href="#questions-knowledge_ladder" {!! $tocToggleAttrs('questions-knowledge_ladder') !!} class="{{ $tocPillContent }}">
                        Knowledge Ladder
                        <span class="opacity-70">({{ $knowledgeLadderQuestions->count() }})</span>
                    </a>
                @endif
                @if ($lineToLineQuestions)
                    <a href="#questions-line_to_line" {!! $tocToggleAttrs('questions-line_to_line') !!} class="{{ $tocPillContent }}">
                        Line to Line
                        <span class="opacity-70">({{ $lineToLineQuestions->count() }})</span>
                    </a>
                @endif
                @foreach ($bodySections as $section)
                    @continue($section->isGksSection())
                    <a href="#section-{{ $section->id }}" {!! $tocToggleAttrs('section-'.$section->id) !!} class="{{ $tocPillContent }}">
                        {{ $section->title ?: $section->typeLabel() }}
                    </a>
                @endforeach
                @if ($hasGksSections)
                    <a href="#section-gks" {!! $tocToggleAttrs('section-gks') !!} class="{{ $tocPillContent }}">{{ $gksPillLabel }}</a>
                @endif
                @if ($workedExamples->isNotEmpty())
                    <a href="#worked-examples" {!! $tocToggleAttrs('worked-examples') !!} class="{{ $tocPillContent }}">
                        Examples
                        <span class="opacity-70">({{ $workedExamples->count() }})</span>
                    </a>
                @endif
                @php $translatePillShown = false; @endphp
                @foreach ($otherQuestionGroups as $type => $questions)
                    <a href="#questions-{{ $type }}" {!! $tocToggleAttrs('questions-'.$type) !!} class="{{ $tocPillQuestion }}">
                        {{ $visibleQuestionLabels[$type] }}
                        <span>({{ $questions->count() }})</span>
                    </a>
                    @if ($type === 'five_marks' && is_array($translationStudy ?? null))
                        <a href="#sanskrit-translate" {!! $tocToggleAttrs('sanskrit-translate') !!} class="{{ $tocPillContent }}">
                            Translate
                            @if (count($translationStudy['pairs'] ?? []) > 0)
                                <span class="opacity-70">({{ count($translationStudy['pairs']) }})</span>
                            @endif
                        </a>
                        @php $translatePillShown = true; @endphp
                    @endif
                @endforeach
                @if (! $translatePillShown && is_array($translationStudy ?? null))
                    <a href="#sanskrit-translate" {!! $tocToggleAttrs('sanskrit-translate') !!} class="{{ $tocPillContent }}">
                        Translate
                        @if (count($translationStudy['pairs'] ?? []) > 0)
                            <span class="opacity-70">({{ count($translationStudy['pairs']) }})</span>
                        @endif
                    </a>
                @endif
                </div>
            </div>
        </nav>

        @if ($hasSummaryLinks)
            <div x-show="summaryOpen"
                 x-cloak
                 class="fixed inset-0 z-[80] flex items-center justify-end p-3 sm:p-6"
                 style="display: none;"
                 @keydown.escape.window="summaryOpen = false">
                <div class="absolute inset-0 z-0 bg-slate-900/50" @click="summaryOpen = false"></div>
                <div class="relative z-10 flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
                     @click.stop>
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-900">Summary</p>
                            <p class="truncate text-xs text-slate-500">Jump to a section</p>
                        </div>
                        <button type="button"
                                @click="summaryOpen = false"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"
                                aria-label="Close">
                            &times;
                        </button>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto p-4 bg-gradient-to-b from-brand-green-50/40 to-amber-50/30">
                        <div class="flex flex-wrap gap-2">
                            @foreach ($summaryLinks as $link)
                                <button type="button"
                                        @click.stop="goToSummaryPoint('{{ $link['anchor'] }}')"
                                        @if ($hideDetailsUntilEye) :class='isSectionOpen(@js($link['anchor'])) ? "is-open" : ""' @endif
                                        class="{{ ($link['style'] ?? 'content') === 'question' ? $tocPillQuestion : $tocPillContent }}">
                                    {{ $link['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

    @php
        $blockIndex = 0;
        $nextBlockClass = function () use (&$blockIndex) {
            $class = ($blockIndex % 2 === 0) ? 'material-block--a' : 'material-block--b';
            $blockIndex++;

            return $class;
        };
    @endphp

    <div>
    @if (is_array($translationStudy ?? null))
        <x-material-detail-gate anchor="sanskrit-translate" :gated="$hideDetailsUntilEye" label="Translate">
            @include('partials.sanskrit-translation-study', [
                'translationStudy' => $translationStudy,
            ])
        </x-material-detail-gate>
    @endif

    @if ($introduction)
        <x-material-detail-gate :anchor="'section-'.$introduction->id" :gated="$hideDetailsUntilEye" :label="$sectionLabels['section-'.$introduction->id] ?? 'Introduction'">
            @include('partials.material-sections.introduction', [
                'section' => $introduction,
                'blockClass' => $nextBlockClass(),
            ])
        </x-material-detail-gate>
    @endif

    @if ($trailer)
        <x-material-detail-gate :anchor="'section-'.$trailer->id" :gated="$hideDetailsUntilEye" :label="$sectionLabels['section-'.$trailer->id] ?? 'Trailer'">
            @include('partials.material-sections.trailer', [
                'section' => $trailer,
                'blockClass' => $nextBlockClass(),
            ])
        </x-material-detail-gate>
    @endif

    @if ($importance)
        <x-material-detail-gate :anchor="'section-'.$importance->id" :gated="$hideDetailsUntilEye" :label="$sectionLabels['section-'.$importance->id] ?? 'Importance of this topic'">
            @include('partials.material-sections.importance', [
                'section' => $importance,
                'blockClass' => $nextBlockClass(),
            ])
        </x-material-detail-gate>
    @endif

    @if ($knowledgeLadderQuestions)
        <x-material-detail-gate anchor="questions-knowledge_ladder" :gated="$hideDetailsUntilEye" :label="$sectionLabels['questions-knowledge_ladder'] ?? 'Knowledge Ladder'">
            @include('partials.knowledge-ladder-grid', [
                'questions' => $knowledgeLadderQuestions,
                'label' => $visibleQuestionLabels['knowledge_ladder'] ?? 'Knowledge Ladder',
                'toggleAnswer' => $practiceMode,
                'sectionId' => 'questions-knowledge_ladder',
                'blockClass' => $nextBlockClass(),
                'questionEditUrlBuilder' => $questionEditUrlBuilder,
                'questionImportantUrlBuilder' => $questionImportantUrlBuilder,
            ])
        </x-material-detail-gate>
    @endif

    @if ($lineToLineQuestions)
        <x-material-detail-gate anchor="questions-line_to_line" :gated="$hideDetailsUntilEye" :label="$sectionLabels['questions-line_to_line'] ?? 'Line to Line'">
            @include('partials.knowledge-ladder-grid', [
                'questions' => $lineToLineQuestions,
                'label' => $visibleQuestionLabels['line_to_line'] ?? 'Line to Line',
                'subtitle' => 'Linked question → answer → next question',
                'icon' => '↔️',
                'badgeClass' => 'admin-badge-gold',
                'variant' => 'line',
                'toggleAnswer' => $practiceMode,
                'sectionId' => 'questions-line_to_line',
                'blockClass' => $nextBlockClass(),
                'questionEditUrlBuilder' => $questionEditUrlBuilder,
                'questionImportantUrlBuilder' => $questionImportantUrlBuilder,
            ])
        </x-material-detail-gate>
    @endif

    @php
        $gksRendered = false;
    @endphp

    @foreach ($bodySections as $section)
        @if ($section->isGksSection())
            @if (! $gksRendered)
                <x-material-detail-gate anchor="section-gks" :gated="$hideDetailsUntilEye" :label="$sectionLabels['section-gks'] ?? ($gksPillLabel ?? 'Section')">
                    <div id="section-gks" class="material-gks-grid scroll-mt-36 lg:scroll-mt-32 {{ $nextBlockClass() }}">
                        @foreach (\App\Models\ChapterContentSection::GKS_TYPES as $gksType)
                            @if ($gksSections->has($gksType))
                                @include('student.topics.partials.section', [
                                    'section' => $gksSections->get($gksType),
                                    'column' => true,
                                ])
                            @endif
                        @endforeach
                    </div>
                </x-material-detail-gate>
                @php $gksRendered = true; @endphp
            @endif
            @continue
        @endif

        <x-material-detail-gate :anchor="'section-'.$section->id" :gated="$hideDetailsUntilEye" :label="$sectionLabels['section-'.$section->id] ?? ($section->title ?: $section->typeLabel())">
            @include('student.topics.partials.section', [
                'section' => $section,
                'blockClass' => $nextBlockClass(),
            ])
        </x-material-detail-gate>
    @endforeach

    @foreach ($otherQuestionGroups as $type => $questions)
        <x-material-detail-gate :anchor="'questions-'.$type" :gated="$hideDetailsUntilEye" :label="$sectionLabels['questions-'.$type] ?? ($visibleQuestionLabels[$type] ?? $type)" tone="question">
            @include('partials.material-question-group', [
                'type' => $type,
                'questions' => $questions,
                'label' => $visibleQuestionLabels[$type],
                'toggleAnswer' => $practiceMode,
                'blockClass' => $nextBlockClass(),
                'questionEditUrlBuilder' => $questionEditUrlBuilder,
                'questionImportantUrlBuilder' => $questionImportantUrlBuilder,
                'questionDeleteUrlBuilder' => $questionDeleteUrlBuilder ?? null,
                'questionAddUrl' => is_callable($questionAddUrlBuilder ?? null) ? $questionAddUrlBuilder($type) : null,
            ])
        </x-material-detail-gate>
    @endforeach

    @if ($workedExamples->isNotEmpty())
        <x-material-detail-gate anchor="worked-examples" :gated="$hideDetailsUntilEye" :label="$sectionLabels['worked-examples'] ?? 'Examples'">
            @include('partials.worked-examples', [
                'examples' => $workedExamples,
                'practiceMode' => $practiceMode,
                'heading' => 'Solved Examples',
                'canEditExamples' => $canEditQuestions,
                'subject' => $subject,
                'exampleEditMedium' => $questionEditMedium,
            ])
        </x-material-detail-gate>
    @endif

    @if (! $introduction && ! $trailer && ! $importance && ! $knowledgeLadderQuestions && ! $lineToLineQuestions && $bodySections->isEmpty() && empty($otherQuestionGroups) && $workedExamples->isEmpty() && ! is_array($translationStudy ?? null))
        <div class="admin-card p-10 text-center text-slate-400">
            No study material available for this topic yet.
        </div>
    @endif
    </div>
</div>
