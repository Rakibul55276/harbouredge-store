<style>
    :root {
        --he-yellow: #FFC72C;
        --he-yellow-deep: #F2A900;
        --he-yellow-soft: #FFF7DB;
        --he-ink: #14161F;
        --he-grey: #64748B;
        --he-line: #E8ECF2;
        --he-surface: #F5F6F8;
        --he-sale: #E11D48;
        --he-radius: 18px;
        --he-shadow: 0 10px 28px rgba(20, 22, 31, .10);
    }

    body {
        color: var(--he-ink);
        -webkit-font-smoothing: antialiased;
    }

    h1, h2, h3, .font-dmserif {
        font-family: Poppins, system-ui, sans-serif !important;
        font-weight: 800 !important;
        letter-spacing: -.015em;
    }

    header.sticky {
        box-shadow: 0 2px 14px rgba(20, 22, 31, .06) !important;
    }

    header span.uppercase,
    header a.uppercase {
        text-transform: none;
        white-space: nowrap;
        padding-inline: 12px;
        font-weight: 600;
        font-size: 15px;
    }

    header .gap-x-10 > a:first-child {
        flex-shrink: 0;
    }

    header .gap-x-10 > a:first-child img {
        width: 131px;
        max-width: none;
    }

    header .hover\:border-navyBlue:hover {
        border-color: var(--he-yellow) !important;
    }

    header form[role="search"] {
        max-width: 440px;
        width: 100%;
    }

    header form[role="search"] input[name="query"] {
        height: 46px;
        border-radius: 9999px !important;
        background: var(--he-surface) !important;
        border: 1.5px solid transparent !important;
        font-size: 15px;
    }

    header form[role="search"] input[name="query"]:focus {
        background: #fff !important;
        border-color: var(--he-yellow) !important;
        box-shadow: 0 0 0 4px rgba(255, 199, 44, .25);
    }

    @media (min-width: 1024px) {
        header form[role="search"] {
            min-width: 240px;
        }
    }

    @media (min-width: 1024px) and (max-width: 1279px) {
        header div.group.relative:nth-of-type(n+3) {
            display: none;
        }
    }

    @media (min-width: 1280px) and (max-width: 1535px) {
        header div.group.relative:nth-of-type(n+5) {
            display: none;
        }
    }

    .primary-button {
        background: var(--he-yellow) !important;
        border-color: var(--he-yellow) !important;
        color: var(--he-ink) !important;
        border-radius: 9999px !important;
        font-weight: 700 !important;
        transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
    }

    .primary-button:hover:not(:disabled) {
        background: var(--he-yellow-deep) !important;
        box-shadow: 0 6px 16px rgba(242, 169, 0, .35);
        transform: translateY(-1px);
    }

    .secondary-button {
        border-radius: 9999px !important;
        border-color: var(--he-ink) !important;
        color: var(--he-ink) !important;
        font-weight: 700 !important;
    }

    .secondary-button:hover:not(:disabled) {
        background: var(--he-ink) !important;
        color: #fff !important;
    }

    .he-card {
        background: #fff;
        border: 1px solid var(--he-line);
        border-radius: var(--he-radius) !important;
        overflow: hidden;
        transition: box-shadow .25s ease, transform .25s ease, border-color .25s ease;
        display: flex !important;
        flex-direction: column;
        height: 100%;
    }

    .scrollbar-hide > .he-card {
        flex: 0 0 268px !important;
        width: 268px;
        height: auto;
        white-space: normal;
    }

    .he-card:hover {
        box-shadow: var(--he-shadow);
        border-color: transparent;
        transform: translateY(-3px);
    }

    .he-card .he-card-media {
        background: #FAFBFC;
        max-width: none !important;
        border-radius: 0 !important;
    }

    .he-card .he-card-media img {
        object-fit: contain !important;
        padding: 12px;
        mix-blend-mode: multiply;
    }

    .he-card .he-card-info {
        max-width: none !important;
        padding: 12px 14px 14px !important;
        gap: 6px !important;
        flex: 1;
        display: flex !important;
        flex-direction: column;
    }

    .he-card .he-card-name {
        font-weight: 600 !important;
        font-size: 14.5px !important;
        line-height: 1.3 !important;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 2.6em;
    }

    .he-card .he-card-actions {
        margin-top: auto;
        padding-top: 6px;
        gap: 8px;
    }

    .he-card .he-card-actions .secondary-button {
        background: var(--he-yellow) !important;
        border-color: var(--he-yellow) !important;
        color: var(--he-ink) !important;
    }

    .he-card .he-card-actions .secondary-button:hover:not(:disabled) {
        background: var(--he-ink) !important;
        border-color: var(--he-ink) !important;
        color: #fff !important;
    }

    .he-card .bg-red-600 {
        border-radius: 8px !important;
        font-weight: 800;
        background: var(--he-sale) !important;
    }

    .he-card .bg-navyBlue {
        border-radius: 8px !important;
        background: var(--he-ink) !important;
    }

    input[type="text"], input[type="email"], input[type="password"], input[type="tel"], select, textarea {
        border-radius: 12px;
    }

    #he-bottom-nav {
        display: none;
    }

    @media (max-width: 767px) {
        #he-bottom-nav {
            display: flex;
        }

        body {
            padding-bottom: calc(68px + env(safe-area-inset-bottom));
        }

        #he-whatsapp {
            bottom: calc(80px + env(safe-area-inset-bottom)) !important;
        }

        .he-card .he-card-actions .secondary-button {
            padding: 8px !important;
            font-size: 13px !important;
        }

        .scrollbar-hide > .he-card {
            flex-basis: 180px !important;
            width: 180px;
        }
    }
    .he-wallet-card{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:24px;border-radius:24px;background:linear-gradient(135deg,#14161F 0%,#2B2F3F 100%);color:#fff;box-shadow:0 12px 30px rgba(20,22,31,.18)}
    .he-wallet-label{font-size:14px;opacity:.8}
    .he-wallet-amount{font-family:Poppins,sans-serif;font-size:36px;font-weight:700;color:#FFC72C;line-height:1.2;margin:6px 0}
    .he-wallet-sub{font-size:13px;opacity:.75}
    .he-wallet-icon{display:grid;place-items:center;width:64px;height:64px;flex:0 0 64px;border-radius:9999px;background:#FFC72C;color:#14161F;font-size:32px}
    .he-wallet-dot{display:grid;place-items:center;width:36px;height:36px;flex:0 0 36px;border-radius:9999px;font-weight:700}
    .he-wallet-dot.is-in{background:#DCFCE7;color:#15803D}
    .he-wallet-dot.is-out{background:#F4F4F5;color:#3F3F46}
    @media (max-width:767px){.he-wallet-amount{font-size:28px}.he-wallet-icon{width:52px;height:52px;flex-basis:52px;font-size:26px}}
</style>
