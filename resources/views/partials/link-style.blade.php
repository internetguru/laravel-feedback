@once
    {{-- `:where()` adds no weight, so any class of the application wins; a link styled as `.btn` is left alone. --}}
    <style data-testid="ig-feedback-link-style">
        :where(.ig-feedback-link:not(.btn)) {
            display: inline;
            padding: 0;
            border: 0;
            border-bottom: thin solid rgba(var(--link-color, var(--bs-link-color-rgb)), 0.5);
            background: none;
            color: rgb(var(--link-color, var(--bs-link-color-rgb)));
            font: inherit;
            letter-spacing: inherit;
            text-align: inherit;
        }

        :where(.ig-feedback-link:not(.btn):hover) {
            text-decoration: underline;
        }

        /* laravel-common places the icon of `a.link-ico` only */
        :where(.ig-feedback-link.link-ico:not(.btn)) {
            position: relative;
            margin-left: 1.6em;
        }

        :where(.ig-feedback-link.link-ico:not(.btn)) :where(i, svg, img) {
            position: absolute;
            left: -1.6em;
            top: 50%;
            width: 1.25em;
            max-height: 1.25em;
            transform: translateY(-50%);
        }
    </style>
@endonce
