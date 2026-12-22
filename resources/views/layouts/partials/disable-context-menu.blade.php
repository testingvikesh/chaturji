{{-- Soft block: right-click / context menu on student & teacher panels --}}
<script>
(function () {
    document.addEventListener('contextmenu', function (e) {
        const target = e.target;
        if (target && target.closest && target.closest('.math-editor, input, textarea, select, [contenteditable="true"]')) {
            return;
        }
        e.preventDefault();
    }, { capture: true });
})();
</script>
