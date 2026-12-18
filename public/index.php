<?php
    require dirname(__DIR__).'/app/bootstrap.php';
    $CHANNELS = file_parse();
    $VERSION  = '1.0.0';
    $INFO     = [];
    foreach ($CHANNELS as $c) $INFO[$c] = info_load($c);
    usort($CHANNELS, function($a,$b) use ($INFO){ return ($INFO[$b]['date'] ?? 0) <=> ($INFO[$a]['date'] ?? 0); });
?>
<!DOCTYPE html>
<html data-loadall="<?= load_all() ? 'on' : 'off' ?>" lang="<?= lang() ?>" dir="ltr" data-theme="<?= theme() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>const T = <?= json_encode(words(), JSON_UNESCAPED_UNICODE) ?>;</script>
    <title data-t="title"><?= t('title') ?></title>
    <script src="./assets/js/app.js?ver=<?= $VERSION ?>"></script>
    <script src="./assets/js/proxy.js?ver=<?= $VERSION ?>"></script>
    <link rel="stylesheet" href="./assets/css/app.css?ver=<?= $VERSION ?>">
    <link rel="stylesheet" href="./assets/css/proxy.css?ver=<?= $VERSION ?>">
    <script src="./assets/js/channels.js?ver=<?= $VERSION ?>"></script>
    <link rel="stylesheet" href="./assets/css/channels.css?ver=<?= $VERSION ?>">
    <link rel="stylesheet" href="./assets/css/theme.css?ver=<?= $VERSION ?>">
    <script src="./assets/js/extras.js?ver=<?= $VERSION ?>"></script>
</head>
<body>
    <div class="page_progress_bar"><div class="subline inc"></div><div class="subline dec"></div></div>
    <div class="menu_block">
    <div class="brand">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 3 2 10.8l6.2 2.3L18 7l-7.2 7.6V21l3.4-4.2 4.6 3.4z"/></svg>
        <h1><?= t('app') ?></h1>
    </div>
    <div class="tools">
        <button type="button" class="px-open" id="st-open"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M10.3 3h3.4l.5 2.6 1.8 1 2.5-.9 1.700 3-2 1.700v2.100l2 1.700-1.700 3-2.500-.9-1.800 1-.5 2.700h-3.400l-.5-2.700-1.800-1-2.500.9-1.700-3 2-1.700v-2.100l-2-1.700 1.700-3 2.500.9 1.800-1z"/></svg><span data-t="settings"><?= t('settings') ?></span></button>
        <button type="button" class="px-open" id="px-open"><svg viewBox="0 0 24 24"><path d="M13 2 4 14h7l-1 8 10-13h-7z"/></svg><span data-t="open"><?= t('open') ?></span></button>
    </div>
    <div class="tgme_header_search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16.500 16.500 4.500 4.500"/></svg>
        <input class="tgme_header_search_form_input js-header_search" placeholder="<?= t('search') ?>" data-t-ph="search" name="q" autocomplete="off" dir="auto">
    </div>
    <div class="ch-list">
    <?php if (count($CHANNELS) == 0): ?>
        <div class="menu_empty"><p data-t="empty"><?= t('empty') ?></p></div>
    <?php else: ?>
        <?php foreach ($CHANNELS as $chanenl) echo channel_row($chanenl, $INFO[$chanenl]); ?>
    <?php endif; ?>
    </div>
        <div class="menu_copyright"><p><span data-t="app"><?= t('app') ?></span> (<span data-t="ver"><?= t('ver') ?></span> <?= $VERSION ?>)</p><span><span data-t="by"><?= t('by') ?></span>: MrTailung</span></div>
        <button type="button" class="ch-add" id="ch-open" data-t-aria="addch" aria-label="<?= t('addch') ?>">+</button>
    </div>
    <section class="view">
        <div id="chead"></div>
        <div class="msg-search" id="msg-search" hidden><input type="search" placeholder="<?= t('searchmsg') ?>" data-t-ph="searchmsg" dir="auto"></div>
        <div class="menu-pop" id="menu-pop" hidden>
            <button type="button" id="act-refresh" data-t="refresh"><?= t('refresh') ?></button>
            <button type="button" id="act-close" data-t="close"><?= t('close') ?></button>
        </div>
        <div class="main_block"></div>
        <div class="empty-view"><span data-t="pick"><?= t('pick') ?></span></div>
        <a id="cfoot" target="_blank" rel="noopener noreferrer" data-t="openin"><?= t('openin') ?></a>
    </section>
    <div class="px" id="px" role="dialog" data-t-aria="proxy" aria-label="<?= t('proxy') ?>" hidden>
        <header>
            <button type="button" id="px-back" data-t-aria="back" aria-label="<?= t('back') ?>"><?= lang()==='en' ? '←' : '→' ?></button>
            <h1 data-t="proxy"><?= t('proxy') ?></h1>
            <button type="button" id="px-ping" data-t-aria="again" aria-label="<?= t('again') ?>">⟳</button>
        </header>
        <main>
            <div class="px-card"><label class="px-toggle"><span data-t="auto"><?= t('auto') ?></span><input type="checkbox" id="px-auto"></label></div>
            <div class="px-card"><h2 data-t="conns"><?= t('conns') ?></h2><div id="px-list"></div><button type="button" id="px-restore" data-t="restore" hidden><?= t('restore') ?></button></div>
            <div class="px-card">
                <button type="button" id="px-add">＋ <span data-t="addsv"><?= t('addsv') ?></span></button>
                <form id="px-form" hidden>
                    <input name="url" required placeholder="translate.google.com" dir="ltr" data-t-aria="addr" aria-label="<?= t('addr') ?>">
                    <input name="name" maxlength="40" placeholder="<?= t('enname') ?>" data-t-ph="enname" data-t-aria="name" aria-label="<?= t('name') ?>">
                    <button type="submit" data-t="save"><?= t('save') ?></button>
                </form>
            </div>
            <p id="px-error" role="alert"></p>
        </main>
    </div>
    <div class="ch-box" id="ch-box" role="dialog" data-t-aria="addch" aria-label="<?= t('addch') ?>" hidden>
        <form id="ch-form">
            <div data-t="addch"><?= t('addch') ?></div>
            <input name="name" required placeholder="<?= t('chph') ?>" data-t-ph="chph" data-t-aria="chname" aria-label="<?= t('chname') ?>">
            <p id="ch-error" role="alert"></p>
            <button type="submit" data-t="add"><?= t('add') ?></button>
            <button type="button" id="ch-cancel" data-t="cancel"><?= t('cancel') ?></button>
        </form>
    </div>
    <div class="ch-box st" id="st-box" role="dialog" data-t-aria="settings" aria-label="<?= t('settings') ?>" hidden>
        <form onsubmit="return false">
            <header><h2 data-t="settings"><?= t('settings') ?></h2><button type="button" id="st-close" data-t-aria="back" aria-label="<?= t('back') ?>">✕</button></header>
            <h3 data-t="look"><?= t('look') ?></h3><section>
            <label><span><b data-t="theme"><?= t('theme') ?></b><small data-t="theme_d"><?= t('theme_d') ?></small></span><select id="st-theme"><?php foreach (['light','dark','system'] as $m): ?><option value="<?= $m ?>" <?= theme()===$m ? 'selected' : '' ?> data-t="<?= $m ?>"><?= t($m) ?></option><?php endforeach; ?></select></label>
            <label><span><b data-t="lang"><?= t('lang') ?></b><small data-t="lang_d"><?= t('lang_d') ?></small></span><select id="st-lang"><option value="en" <?= lang()==='en' ? 'selected' : '' ?>>English</option><option value="fa" <?= lang()==='fa' ? 'selected' : '' ?>>فارسی</option></select></label>
            </section><h3 data-t="data"><?= t('data') ?></h3><section>
            <label><span><b data-t="media"><?= t('media') ?></b><small data-t="media_d"><?= t('media_d') ?></small></span><input type="checkbox" class="st-switch" id="st-media" <?= auto_media() ? 'checked' : '' ?>></label>
            <label><span><b data-t="loadall"><?= t('loadall') ?></b><small data-t="loadall_d"><?= t('loadall_d') ?></small></span><input type="checkbox" class="st-switch" id="st-loadall" <?= load_all() ? 'checked' : '' ?>></label>
            </section>
            <p><span data-t="app"><?= t('app') ?></span> <?= $VERSION ?></p>
        </form>
    </div>
</body>
</html>