/**
 * This will track all the images and fonts for publishing.
 */
import.meta.glob(["../images/**", "../fonts/**"]);

/**
 * Main vue bundler.
 */
import { createApp } from "vue/dist/vue.esm-bundler";

/**
 * Main root application registry.
 */
window.app = createApp({
    data() {
        return {
            isMenuActive: false,

            hoveringMenu: '',

            lastScrollY: 0,
        };
    },

    created() {
        window.addEventListener('click', this.handleFocusOut);
        this.lastScrollY = Math.max((window.scrollY ?? window.pageYOffset ?? 0), 0);
        document.body.classList.remove('is-scrolling-down');
        window.addEventListener('scroll', this.handleScrollDirection, { passive: true });

        // Keep initial load in normal state when page is at/near top.
        this.handleScrollDirection();

        // Dismiss server validation errors dynamically as the user fills in fields
        window.addEventListener('input', this.handleInputClearError);
        window.addEventListener('change', this.handleInputClearError);
    },

    beforeDestroy() {
        window.removeEventListener('click', this.handleFocusOut);
        window.removeEventListener('scroll', this.handleScrollDirection);
        window.removeEventListener('input', this.handleInputClearError);
        window.removeEventListener('change', this.handleInputClearError);
        document.body.classList.remove('is-scrolling-down');
    },

    beforeUnmount() {
        window.removeEventListener('click', this.handleFocusOut);
        window.removeEventListener('scroll', this.handleScrollDirection);
        window.removeEventListener('input', this.handleInputClearError);
        window.removeEventListener('change', this.handleInputClearError);
        document.body.classList.remove('is-scrolling-down');
    },

    methods: {
        onSubmit(values, { evt }) {
            console.log('VeeValidate Form submit triggered:', values);
            if (evt && evt.target) {
                if (typeof evt.target.submit === 'function') {
                    evt.target.submit();
                } else {
                    HTMLFormElement.prototype.submit.call(evt.target);
                }
            }
        },

        handleInputClearError(event) {
            const target = event.target;
            if (! target) return;

            let el = target.parentElement;
            let count = 0;
            while (el && count < 6) {
                const errorElements = el.querySelectorAll('.server-error-msg, p.text-red-600');
                if (errorElements && errorElements.length > 0) {
                    errorElements.forEach((errMsg) => {
                        errMsg.style.display = 'none';
                    });
                    break;
                }
                el = el.parentElement;
                count++;
            }
        },

        onInvalidSubmit({ values, errors, results }) {
            console.error('VeeValidate validation failed. Errors:', errors, 'Values:', values);

            setTimeout(() => {
                const errorKeys = Object.entries(errors || {})
                    .map(([key, value]) => ({ key, value }))
                    .filter(error => error["value"] && error["value"].length);

                if (errorKeys.length) {
                    let firstErrorElement = document.querySelector('[name="' + errorKeys[0]["key"] + '"]');

                    if (firstErrorElement) {
                        firstErrorElement.scrollIntoView({
                            behavior: "smooth",
                            block: "center"
                        });
                    }
                }
            }, 100);
        },

        /**
         * Closes an open submenu flyout when the click lands outside the
         * sidebar. The sidebar width itself is owned solely by the collapse
         * toggle, so nothing here touches `sidebar-collapsed`.
         */
        handleFocusOut(event) {
            const sidebar = this.$refs.sidebar;

            if (
                sidebar &&
                !sidebar.contains(event.target)
            ) {
                this.isMenuActive = false;
            }
        },

        handleScrollDirection() {
            const topThreshold = 0;
            const currentScrollY = Math.max((window.scrollY ?? window.pageYOffset ?? 0), 0);
            const scrollDelta = currentScrollY - this.lastScrollY;

            if (currentScrollY == topThreshold) {
                document.body.classList.remove('is-scrolling-down');
                this.lastScrollY = currentScrollY;

                return;
            }

            if (Math.abs(scrollDelta) < 2) {
                return;
            }

            if (scrollDelta > 0) {
                document.body.classList.add('is-scrolling-down');
            }

            this.lastScrollY = currentScrollY;
        },
    },
});

/**
 * Global plugins registration.
 */
import Admin from "./plugins/admin";
import Axios from "./plugins/axios";
import Emitter from "./plugins/emitter";
import Flatpickr from "./plugins/flatpickr";
import VeeValidate from "./plugins/vee-validate";
import CreateElement from "./plugins/createElement";
import Draggable from "./plugins/draggable";
import VueCal from "./plugins/vue-cal";

[
    Admin,
    Axios,
    Emitter,
    CreateElement,
    Draggable,
    Flatpickr,
    VeeValidate,
    VueCal,
].forEach((plugin) => app.use(plugin));

/**
 * Global directives.
 */
import Debounce from "./directives/debounce";
import DOMPurify from "./directives/dompurify";
import ToolTip from "./directives/tooltip";

app.directive("debounce", Debounce);
app.directive("safe-html", DOMPurify);
app.directive("tooltip", ToolTip);

export default app;

