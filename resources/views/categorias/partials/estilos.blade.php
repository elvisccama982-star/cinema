<style>
    .cat { max-width: 1280px; margin: 0 auto; padding: 4px 0 32px; }

    .cat-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 18px; }
    .cat-head__eyebrow { color: var(--hp-primary); font-size: 13px; font-weight: 600; }
    .cat-head__title { margin: 0; color: var(--hp-ink); font-size: 32px; font-weight: 700; letter-spacing: -.03em; }
    .cat-head__sub { margin: 2px 0 0; color: var(--hp-muted); font-size: 14px; }

    body.hp-app-shell .cat-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; font-size: 14px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    body.hp-app-shell .cat-btn--primary { background: var(--hp-primary) !important; color: #fff !important; }
    body.hp-app-shell .cat-btn--gray { background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink) !important; }
    body.hp-app-shell .cat-btn:hover { filter: brightness(1.05); }

    .cat-toast { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; padding: 12px 16px; border-radius: 14px; font-size: 14px; font-weight: 600; }
    .cat-toast--ok { background: rgba(52, 199, 89, .14); color: #248a3d; }
    .cat-toast--err { background: rgba(255, 59, 48, .12); color: #d70015; }
    html[data-hp-theme="dark"] .cat-toast--ok { color: #30d158; }
    html[data-hp-theme="dark"] .cat-toast--err { color: #ff6961; }

    /* Iconos de color */
    .cat-sq { width: 34px; height: 34px; flex: 0 0 auto; display: inline-grid; place-items: center; border-radius: 10px; color: #fff; font-size: 15px; }
    .cat-sq--lg { width: 44px; height: 44px; border-radius: 12px; font-size: 19px; }
    .cat-sq--blue, .cat-bar--blue { background: var(--ios-blue, #007aff); }
    .cat-sq--orange, .cat-bar--orange { background: var(--ios-orange, #ff9500); }
    .cat-sq--purple, .cat-bar--purple { background: var(--ios-purple, #af52de); }
    .cat-sq--green, .cat-bar--green { background: var(--ios-green, #34c759); }
    .cat-sq--pink, .cat-bar--pink { background: var(--ios-pink, #ff2d55); }
    .cat-sq--teal, .cat-bar--teal { background: var(--ios-teal, #30b0c7); }
    .cat-sq--indigo, .cat-bar--indigo { background: var(--ios-indigo, #5856d6); }
    .cat-sq--red, .cat-bar--red { background: var(--ios-red, #ff3b30); }
    .cat-sq--gray { background: #8e8e93; }

    .cat-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
    .cat-stats--4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    @media (max-width: 991.98px) {
        .cat-stats--4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .cat-stat { display: grid; grid-template-columns: auto 1fr; grid-template-rows: auto auto; column-gap: 12px; align-items: center; padding: 16px; border-radius: 18px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); }
    .cat-stat .cat-sq { grid-row: span 2; }
    .cat-stat__value { color: var(--hp-ink); font-size: 24px; font-weight: 700; line-height: 1.1; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .cat-stat__label { color: var(--hp-muted); font-size: 13px; }

    .cat-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
    .cat-search { position: relative; flex: 0 1 340px; margin: 0; }
    .cat-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--hp-muted); font-size: 13px; }
    body.hp-app-shell .hp-main .cat-search input { width: 100%; height: 38px; padding: 0 12px 0 34px !important; border: 0 !important; border-radius: 10px !important; background: var(--ios-fill, rgba(120, 120, 128, .12)) !important; color: var(--hp-ink); font-size: 15px; outline: 0; box-shadow: none; }
    .cat-toolbar__hint { color: var(--hp-muted); font-size: 12.5px; }
    .cat-toolbar__hint i { margin-right: 4px; font-size: 11px; }

    /* Tarjetas */
    .cat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px; }
    .cat-card { display: flex; flex-direction: column; padding: 16px; border-radius: 20px; background: var(--hp-surface); box-shadow: var(--ios-shadow, 0 1px 3px rgba(0, 0, 0, .06)); transition: transform .15s, box-shadow .15s; }
    .cat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0, 0, 0, .08); }
    .cat-card__top { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 14px; }
    .cat-card__actions { display: flex; gap: 6px; }
    .cat-card__actions form { margin: 0; }
    .cat-icon { width: 32px; height: 32px; display: grid; place-items: center; border: 0; border-radius: 50%; font-size: 12px; cursor: pointer; }
    .cat-icon--orange { background: rgba(255, 149, 0, .14); color: var(--ios-orange, #ff9500); }
    .cat-icon--red { background: rgba(255, 59, 48, .12); color: var(--ios-red, #ff3b30); }
    .cat-icon--off { background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); cursor: help; }
    .cat-icon:not(.cat-icon--off):hover { filter: brightness(.92); }
    .cat-card__name { margin: 0; color: var(--hp-ink); font-size: 17px; font-weight: 700; letter-spacing: -.01em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cat-card__count { display: flex; align-items: baseline; gap: 5px; margin-top: 2px; }
    .cat-card__count strong { color: var(--hp-ink); font-size: 26px; font-weight: 700; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
    .cat-card__count span { color: var(--hp-muted); font-size: 13px; }
    .cat-card__count em { margin-left: auto; color: var(--hp-muted); font-size: 12px; font-style: normal; font-weight: 600; }
    .cat-bar { height: 6px; margin: 8px 0 14px; border-radius: 99px; background: var(--ios-fill, rgba(120, 120, 128, .12)); overflow: hidden; }
    .cat-bar i { display: block; height: 100%; border-radius: inherit; }
    body.hp-app-shell .hp-main .cat-card__link { display: inline-flex; align-items: center; gap: 6px; margin-top: auto; color: var(--hp-primary); font-size: 14px; font-weight: 600; text-decoration: none; }
    .cat-card__link i { font-size: 10px; }
    body.hp-app-shell .hp-main .cat-card__link--muted { color: var(--hp-muted); font-weight: 500; }

    .cat-empty { grid-column: 1 / -1; display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 48px 16px; border-radius: 20px; background: var(--hp-surface); text-align: center; }
    .cat-empty strong { margin-top: 6px; color: var(--hp-ink); font-size: 17px; }
    .cat-empty p { margin: 0 0 8px; color: var(--hp-muted); font-size: 14px; }

    /* Modal */
    .cat-modal { overflow: hidden; border: 0 !important; border-radius: 22px !important; background: var(--hp-surface) !important; }
    .cat-modal__head { display: flex; align-items: center; gap: 12px; padding: 18px 20px 6px; }
    .cat-modal__head h2 { flex: 1; margin: 0; color: var(--hp-ink); font-size: 19px; font-weight: 700; }
    .cat-modal__close { width: 30px; height: 30px; display: grid; place-items: center; border: 0; border-radius: 50%; background: var(--ios-fill, rgba(120, 120, 128, .12)); color: var(--hp-muted); font-size: 12px; }
    .cat-modal__body { padding: 14px 20px 6px; }
    .cat-field { display: flex; align-items: center; gap: 12px; min-height: 48px; margin: 0; padding: 0 14px; border-radius: 12px; background: var(--ios-fill, rgba(120, 120, 128, .12)); font-weight: 400; }
    .cat-field > span { color: var(--hp-ink); font-size: 15px; }
    body.hp-app-shell .cat-field input { flex: 1; min-width: 0; height: 46px; padding: 0 !important; border: 0 !important; background: transparent !important; box-shadow: none !important; color: var(--hp-ink); font-size: 15px; text-align: right; text-transform: uppercase; outline: 0; }
    body.hp-app-shell .cat-field input::placeholder { text-transform: none; }
    .cat-error { margin: 6px 4px 0; color: var(--ios-red, #ff3b30); font-size: 13px; font-weight: 500; }
    .cat-hint { margin: 8px 4px 0; color: var(--hp-muted); font-size: 12.5px; }
    .cat-modal__foot { display: flex; justify-content: flex-end; gap: 8px; padding: 16px 20px 20px; }

    @media (max-width: 767.98px) {
        .cat-stats { gap: 8px; }
        .cat-stat { grid-template-columns: 1fr; padding: 12px; }
        .cat-stat .cat-sq { grid-row: auto; width: 30px; height: 30px; margin-bottom: 8px; font-size: 13px; }
        .cat-stat__value { font-size: 20px; }
        .cat-stat__label { font-size: 12px; }
        .cat-search { flex-basis: 100%; }
    }
    @media (max-width: 575.98px) {
        .cat-head__title { font-size: 28px; }
        .cat-head .cat-btn { width: 100%; }
        .cat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .cat-card { padding: 14px; }
        .cat-card__count strong { font-size: 22px; }
        .cat-modal__foot .cat-btn { flex: 1; }
    }
</style>
