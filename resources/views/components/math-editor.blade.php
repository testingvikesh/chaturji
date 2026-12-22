@props([
    'name',
    'value' => '',
    'rows' => 4,
    'placeholder' => 'Paste or type. Subscript and superscript are kept.',
])

<div class="math-editor" data-math-editor>
    <div class="math-editor-tools" style="display:flex;flex-wrap:wrap;gap:8px;">
        <button type="button" class="math-editor-copy" style="border:1px solid #cbd5e1;background:#fff;color:#1a367c;border-radius:999px;padding:5px 12px;font-weight:800;font-size:12px;cursor:pointer;">Copy</button>
        <button type="button" class="math-editor-paste" style="border:1px solid #1a367c;background:#1a367c;color:#fff;border-radius:999px;padding:5px 12px;font-weight:800;font-size:12px;cursor:pointer;">Paste</button>
    </div>
    <div class="math-editor-area"
         contenteditable="true"
         role="textbox"
         data-placeholder="{{ $placeholder }}"
         style="min-height: {{ max(3, (int) $rows) * 1.55 }}rem">{!! \App\Support\MathMarkup::render($value) !!}</div>
    <div class="math-editor-preview" hidden></div>
    <textarea name="{{ $name }}" class="math-editor-store" hidden>{{ $value }}</textarea>
</div>

@once
    <style>
        .math-editor { display: flex; flex-direction: column; gap: .4rem; }
        .math-editor-area {
            width: 100%;
            border-radius: .85rem;
            border: 1px solid #e2e8f0;
            background: #fff;
            padding: .7rem .85rem;
            font-size: 16px;
            line-height: 1.55;
            color: #0f172a;
            white-space: pre-wrap;
            outline: none;
            -webkit-user-select: text;
            user-select: text;
            -webkit-user-modify: read-write;
            -webkit-touch-callout: default;
        }
        .math-editor-area:focus { border-color: #15803d; box-shadow: 0 0 0 3px rgba(21, 128, 61, .15); }
        .math-editor-area:empty:before { content: attr(data-placeholder); color: #94a3b8; }
        .math-editor-area sub, .math-editor-area sup { font-size: .75em; }
        .math-editor-preview {
            border-radius: .85rem;
            border: 1px dashed #86efac;
            background: #f0fdf4;
            padding: .65rem .85rem;
            overflow-x: auto;
            line-height: 1.7;
        }
        .math-editor-preview:empty { display: none; }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css" crossorigin="anonymous">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js" crossorigin="anonymous"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js" crossorigin="anonymous"></script>
    <script>
        (function () {
            function escapeHtml(value) {
                return value
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;');
            }

            function walkClipboard(node) {
                let html = '';
                node.childNodes.forEach(function (child) {
                    if (child.nodeType === 3) {
                        html += escapeHtml(child.textContent || '');
                        return;
                    }
                    if (child.nodeType !== 1) {
                        return;
                    }
                    const tag = child.tagName;
                    const style = (child.getAttribute('style') || '').toLowerCase();
                    const vertical = /vertical-align\s*:\s*(sub|super|superscript|subscript)/.exec(style);
                    let wrap = null;
                    if (tag === 'SUB' || (vertical && vertical[1].indexOf('sub') === 0)) {
                        wrap = 'sub';
                    }
                    if (tag === 'SUP' || (vertical && (vertical[1] === 'super' || vertical[1] === 'superscript'))) {
                        wrap = 'sup';
                    }
                    if (tag === 'BR') {
                        html += '<br>';
                        return;
                    }
                    const inner = walkClipboard(child);
                    if (tag === 'DIV' || tag === 'P' || tag === 'LI' || tag === 'TR') {
                        if (html && !html.endsWith('<br>')) {
                            html += '<br>';
                        }
                    }
                    html += wrap ? ('<' + wrap + '>' + inner + '</' + wrap + '>') : inner;
                });
                return html;
            }

            function extractTex(doc) {
                const bits = [];
                doc.querySelectorAll('annotation, script[type="math/tex"], script[type="math/tex; mode=display"]').forEach(function (node) {
                    const tex = (node.textContent || '').trim();
                    if (tex) {
                        bits.push((node.getAttribute('encoding') === 'application/x-tex' || node.tagName === 'SCRIPT' || node.getAttribute('encoding') === 'application/x-tex') ? tex : tex);
                    }
                });
                const unique = bits.filter(function (tex, index) { return bits.indexOf(tex) === index; });
                if (!unique.length) {
                    return '';
                }
                return unique.map(function (tex) {
                    if (tex.indexOf('\\(') === 0 || tex.indexOf('$') === 0) {
                        return tex;
                    }
                    return '\\(' + tex + '\\)';
                }).join('\n');
            }

            function readClipboard(event, type) {
                try {
                    return event.clipboardData ? (event.clipboardData.getData(type) || '') : '';
                } catch (error) {
                    return '';
                }
            }

            function clipboardHtml(html, plain) {
                if (!html) {
                    return escapeHtml(plain).replace(/\n/g, '<br>');
                }
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const tex = extractTex(doc);
                if (tex) {
                    return escapeHtml(tex).replace(/\n/g, '<br>');
                }
                const clean = walkClipboard(doc.body);
                const plainHtml = escapeHtml(plain).replace(/\n/g, '<br>');
                const cleanText = clean.replace(/<[^>]+>/g, '');
                if (plain && cleanText.length < plain.length * 0.7) {
                    return plainHtml;
                }
                return clean.trim() !== '' ? clean : plainHtml;
            }

            function serialize(node) {
                let out = '';
                node.childNodes.forEach(function (child) {
                    if (child.nodeType === 3) {
                        out += child.textContent || '';
                        return;
                    }
                    if (child.nodeType !== 1) {
                        return;
                    }
                    const tag = child.tagName;
                    if (tag === 'BR') {
                        out += '\n';
                        return;
                    }
                    if (tag === 'SUB' || tag === 'SUP') {
                        const name = tag.toLowerCase();
                        out += '<' + name + '>' + serialize(child) + '</' + name + '>';
                        return;
                    }
                    if (tag === 'DIV' || tag === 'P') {
                        if (out && !out.endsWith('\n')) {
                            out += '\n';
                        }
                        out += serialize(child);
                        return;
                    }
                    out += serialize(child);
                });
                return out;
            }

            function previewHtml(text) {
                const lines = text.split('\n').map(function (line) {
                    const math = /\\[a-zA-Z]+|[_^]\{/.test(line);
                    const wrapped = math && line.indexOf('\\(') === -1 && line.indexOf('$') === -1
                        ? '\\(' + line + '\\)'
                        : line;
                    return escapeHtml(wrapped)
                        .replace(/&lt;sub&gt;/g, '<sub>')
                        .replace(/&lt;\/sub&gt;/g, '</sub>')
                        .replace(/&lt;sup&gt;/g, '<sup>')
                        .replace(/&lt;\/sup&gt;/g, '</sup>');
                });
                return lines.join('<br>');
            }

            function paintPreview(root, text) {
                const preview = root.querySelector('.math-editor-preview');
                if (!preview) {
                    return;
                }
                if (!text.trim()) {
                    preview.hidden = true;
                    preview.innerHTML = '';
                    return;
                }
                preview.hidden = false;
                preview.innerHTML = previewHtml(text);
                if (!window.renderMathInElement) {
                    return;
                }
                window.renderMathInElement(preview, {
                    delimiters: [
                        { left: '\\(', right: '\\)', display: false },
                        { left: '\\[', right: '\\]', display: true },
                        { left: '$', right: '$', display: false }
                    ],
                    throwOnError: false
                });
            }

            function caretRange(box) {
                const selection = window.getSelection();
                if (!selection) {
                    return null;
                }
                if (selection.rangeCount) {
                    const current = selection.getRangeAt(0);
                    if (box.contains(current.commonAncestorContainer)) {
                        return current;
                    }
                }
                const range = document.createRange();
                range.selectNodeContents(box);
                range.collapse(false);
                selection.removeAllRanges();
                selection.addRange(range);
                return range;
            }

            function insertHtml(box, html) {
                if (!html) {
                    return false;
                }
                const selection = window.getSelection();
                const range = caretRange(box);
                if (!selection || !range) {
                    return false;
                }
                const holder = document.createElement('div');
                holder.innerHTML = html;
                if (!holder.childNodes.length) {
                    return false;
                }
                range.deleteContents();
                const fragment = document.createDocumentFragment();
                let last = null;
                while (holder.firstChild) {
                    last = holder.firstChild;
                    fragment.appendChild(last);
                }
                range.insertNode(fragment);
                if (last && last.parentNode) {
                    const after = document.createRange();
                    after.setStartAfter(last);
                    after.collapse(true);
                    selection.removeAllRanges();
                    selection.addRange(after);
                }
                return true;
            }

            function insertPlain(text) {
                if (!text) {
                    return false;
                }
                try {
                    return document.execCommand('insertText', false, text) === true;
                } catch (error) {
                    return false;
                }
            }

            function sync(box) {
                const root = box.parentElement;
                const store = root.querySelector('.math-editor-store');
                const value = serialize(box).replace(/\u00a0/g, ' ').replace(/\n+$/g, '').trim();
                if (store) {
                    store.value = value;
                }
                paintPreview(root, value);
            }

            function selectedText(box) {
                const selection = window.getSelection();
                if (!selection || selection.rangeCount === 0 || selection.isCollapsed) {
                    return '';
                }
                const range = selection.getRangeAt(0);
                if (!box.contains(range.commonAncestorContainer)) {
                    return '';
                }
                return selection.toString();
            }

            function copyText(text) {
                if (!text) {
                    return Promise.resolve(false);
                }
                if (navigator.clipboard && window.isSecureContext) {
                    return navigator.clipboard.writeText(text).then(function () { return true; }).catch(function () {
                        return fallbackCopy(text);
                    });
                }
                return Promise.resolve(fallbackCopy(text));
            }

            function fallbackCopy(text) {
                const area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.left = '-9999px';
                document.body.appendChild(area);
                area.select();
                let ok = false;
                try { ok = document.execCommand('copy'); } catch (error) { ok = false; }
                document.body.removeChild(area);
                return ok;
            }

            function pasteInto(box) {
                const apply = function (plain, html) {
                    box.focus();
                    const markup = clipboardHtml(html || '', plain || '');
                    if (!insertHtml(box, markup) && !insertPlain(plain || '')) {
                        box.appendChild(document.createTextNode(plain || markup.replace(/<[^>]+>/g, '')));
                    }
                    sync(box);
                };
                if (navigator.clipboard && window.isSecureContext && navigator.clipboard.read) {
                    return navigator.clipboard.read().then(function (items) {
                        const item = items && items[0];
                        if (!item) {
                            return navigator.clipboard.readText().then(function (plain) { apply(plain, ''); });
                        }
                        const plainJob = item.types.indexOf('text/plain') >= 0
                            ? item.getType('text/plain').then(function (blob) { return blob.text(); })
                            : Promise.resolve('');
                        const htmlJob = item.types.indexOf('text/html') >= 0
                            ? item.getType('text/html').then(function (blob) { return blob.text(); })
                            : Promise.resolve('');
                        return Promise.all([plainJob, htmlJob]).then(function (parts) {
                            apply(parts[0], parts[1]);
                        });
                    }).catch(function () {
                        if (navigator.clipboard.readText) {
                            return navigator.clipboard.readText().then(function (plain) { apply(plain, ''); });
                        }
                        box.focus();
                    });
                }
                if (navigator.clipboard && navigator.clipboard.readText) {
                    return navigator.clipboard.readText().then(function (plain) { apply(plain, ''); });
                }
                box.focus();
                return Promise.resolve();
            }

            function init(root) {
                if (root.dataset.ready === '1') {
                    return;
                }
                root.dataset.ready = '1';
                const box = root.querySelector('.math-editor-area');
                const form = root.closest('form');
                const copyBtn = root.querySelector('.math-editor-copy');
                const pasteBtn = root.querySelector('.math-editor-paste');
                if (copyBtn) {
                    copyBtn.addEventListener('click', function () {
                        const text = selectedText(box) || serialize(box).replace(/\u00a0/g, ' ').trim();
                        copyText(text).then(function (ok) {
                            copyBtn.textContent = ok ? 'Copied' : 'Copy';
                            window.setTimeout(function () { copyBtn.textContent = 'Copy'; }, 1400);
                        });
                    });
                }
                if (pasteBtn) {
                    pasteBtn.addEventListener('click', function () {
                        pasteInto(box).then(function () {
                            pasteBtn.textContent = 'Pasted';
                            window.setTimeout(function () { pasteBtn.textContent = 'Paste'; }, 1400);
                        }).catch(function () {
                            pasteBtn.textContent = 'Paste';
                            box.focus();
                        });
                    });
                }
                box.addEventListener('paste', function (event) {
                    const plain = readClipboard(event, 'text/plain');
                    const html = readClipboard(event, 'text/html');
                    if (plain === '' && html === '') {
                        window.setTimeout(function () { sync(box); }, 0);
                        return;
                    }
                    event.preventDefault();
                    const markup = clipboardHtml(html, plain);
                    window.setTimeout(function () {
                        box.focus();
                        if (!insertHtml(box, markup) && !insertPlain(plain)) {
                            box.appendChild(document.createTextNode(plain || markup.replace(/<[^>]+>/g, '')));
                        }
                        sync(box);
                    }, 0);
                });
                box.addEventListener('input', function () { sync(box); });
                if (form) {
                    form.addEventListener('submit', function () { sync(box); });
                }
                sync(box);
            }

            function boot() {
                document.querySelectorAll('[data-math-editor]').forEach(init);
            }

            function bootWhenReady() {
                boot();
                if (!window.renderMathInElement) {
                    setTimeout(bootWhenReady, 80);
                    return;
                }
                document.querySelectorAll('[data-math-editor] .math-editor-area').forEach(function (box) {
                    sync(box);
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bootWhenReady);
            } else {
                bootWhenReady();
            }
        })();
    </script>
@endonce
