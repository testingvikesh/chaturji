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
