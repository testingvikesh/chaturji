<div class="login-direct-slider">
    <div class="login-phone-stage">
        <div class="login-phone-ghost" aria-hidden="true"></div>

        <div class="login-phone">
            <span class="login-phone-btn login-phone-btn--silent" aria-hidden="true"></span>
            <span class="login-phone-btn login-phone-btn--vol-up" aria-hidden="true"></span>
            <span class="login-phone-btn login-phone-btn--vol-down" aria-hidden="true"></span>
            <span class="login-phone-btn login-phone-btn--power" aria-hidden="true"></span>

            <div class="login-phone-frame">
                <div class="login-phone-island" aria-hidden="true"></div>

                <div class="login-phone-screen">
                    <div class="login-phone-status" aria-hidden="true">
                        <span>9:41</span>
                        <span class="login-phone-status-icons">
                            <svg viewBox="0 0 18 12" fill="currentColor" aria-hidden="true"><path d="M1 8h2v3H1V8zm4-2h2v5H5V6zm4-3h2v8H9V3zm4-2h2v10h-2V1z"/></svg>
                            <svg viewBox="0 0 16 12" fill="currentColor" aria-hidden="true"><path d="M8 3.2c1.7 0 3.2.7 4.3 1.8l-1.1 1.1A4.4 4.4 0 0 0 8 4.8c-1.2 0-2.3.5-3.1 1.3L3.8 5A6.3 6.3 0 0 1 8 3.2zm0-3.2c2.6 0 5 1 6.8 2.8L13.7 4A8.5 8.5 0 0 0 8 1.6 8.5 8.5 0 0 0 2.3 4L1.2 2.8A10.9 10.9 0 0 1 8 0zm0 6.4a2.4 2.4 0 0 1 1.7.7L8 9.1 6.3 7.1A2.4 2.4 0 0 1 8 6.4z"/></svg>
                            <span class="login-phone-battery"></span>
                        </span>
                    </div>

                    <div class="login-direct-slide login-phone-slide" :class="fading && 'is-fading'">
                        <div class="login-phone-art">
                            <img :src="current.image" :alt="current.title" class="login-phone-img">
                        </div>
                        <div class="login-phone-copy">
                            <h2 class="login-direct-slide-title" x-text="current.title"></h2>
                            <p class="login-direct-slide-text" x-text="current.text"></p>
                        </div>
                    </div>

                    <div class="login-direct-dots login-phone-dots">
                        <template x-for="(item, index) in slides" :key="'dot-' + index">
                            <button type="button"
                                    class="login-direct-dot"
                                    :class="slide === index && 'is-active'"
                                    @click="go(index)"
                                    :aria-label="'Go to slide ' + (index + 1)"></button>
                        </template>
                    </div>
                </div>

                <div class="login-phone-home" aria-hidden="true"></div>
            </div>
        </div>
    </div>
</div>
