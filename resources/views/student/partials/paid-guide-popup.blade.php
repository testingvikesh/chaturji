<div x-data="{ open: true }" x-cloak>
    <template x-teleport="body">
        <div x-show="open"
             x-cloak
             class="paid-guide"
             style="display: none;"
             @keydown.escape.window="open = false">
            <div class="paid-guide-backdrop" @click="open = false"></div>
            <div class="paid-guide-frame">
                <div class="paid-guide-panel" role="dialog" aria-modal="true" aria-label="GSES Chaturji guide" @click.stop>
                    <button type="button" class="paid-guide-close" @click="open = false" aria-label="Close">&times;</button>
                    <img src="{{ asset('images/brand/payment-student-guide.png') }}" alt="GSES Chaturji digital learning and answer writing guide" class="paid-guide-image">
                </div>
            </div>
        </div>
    </template>
</div>

@once
    <style>
        .paid-guide { position: fixed; inset: 0; z-index: 480; }
        .paid-guide-backdrop { position: absolute; inset: 0; background: rgb(15 23 42 / 0.72); }
        .paid-guide-frame { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .paid-guide-panel { position: relative; width: min(920px, 100%); max-height: min(92vh, 980px); overflow: auto; background: #fff; border-radius: 12px; box-shadow: 0 24px 60px rgb(15 23 42 / 0.35); }
        .paid-guide-image { display: block; width: 100%; height: auto; }
        .paid-guide-close { position: sticky; top: 8px; float: right; margin: 8px 8px 0 0; z-index: 2; width: 36px; height: 36px; border: 0; border-radius: 999px; background: #6b1230; color: #fff; font-size: 24px; line-height: 1; cursor: pointer; }
    </style>
@endonce
