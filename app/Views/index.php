<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#234C80">
    <title>gWordle</title>
    <link rel="stylesheet" href="<?= base_url('fa/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/base.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/modals.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/game.css') ?>">
    <?php if (isset($login)): ?>
        <link rel="stylesheet" href="<?= base_url('css/championship.css') ?>">
        <link rel="stylesheet" href="<?= base_url('css/stats.css') ?>">
    <?php endif; ?>
    <link rel="manifest" href="<?= base_url('gwordle.webmanifest') ?>">
    <link rel="icon" type="image/png" href="<?= base_url('img/favicon-96x96.png') ?>" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="<?= base_url('img/favicon.svg') ?>" />
    <link rel="shortcut icon" href="<?= base_url('img/favicon.ico') ?>" />
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('img/apple-touch-icon.png') ?>" />
    <meta name="apple-mobile-web-app-title" content="gWordle" />
</head>

<body>

    <!-- HEADER -->
    <header class="app-header">
        <div class="header-left"></div>

        <div class="header-center">
            <h1><img src="<?= base_url('img/favicon.svg') ?>" class="logo" alt="gWordle"> gWordle</h1>
        </div>

        <div class="header-right">
            <button onclick="toggleMenu()" class="icon-btn" aria-label="Menu">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
    </header>
    <!-- /HEADER -->

    <!-- POP-UP (Error/Warning) -->
    <?php
    $alert = session()->getFlashdata('alert');
    if (!empty($alert)):
    ?>
        <div id="app-modal-overlay" class="modal-overlay active" onclick="closeModalOnBackdrop(event)">
            <div class="modal-card modal-<?= esc($alert['type'] ?? 'info') ?>" role="alertdialog" aria-modal="true">
                <div class="modal-icon">
                    <?php if (($alert['type'] ?? '') === 'error'): ?>
                        <i class="fa-solid fa-circle-xmark"></i>
                    <?php elseif (($alert['type'] ?? '') === 'warning'): ?>
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-circle-check"></i>
                    <?php endif; ?>
                </div>

                <h3 class="modal-title"><?= esc($alert['title'] ?? 'Avviso') ?></h3>
                <p class="modal-message"><?= esc($alert['message']) ?></p>

                <button type="button" class="btn btn-primary modal-close-btn" onclick="closeAppModal()">
                    OK, got it.
                </button>
            </div>
        </div>
    <?php endif; ?>
    <!-- /POP-UP (Error/Warning) -->

    <!-- MENU -->
    <nav id="side-menu" class="side-menu">
        <button class="close-btn" onclick="toggleMenu()" aria-label="Close menu">✕</button>
        <ul>
            <li><a href="#" onclick="router('game'); toggleMenu(); return false;"><i class="fa-solid fa-robot"></i> BOT play</a></li>
            <li><a href="#" onclick="router('list'); toggleMenu(); return false;"><i class="fa-solid fa-list"></i> Words List</a></li>
            <li><a href="#" onclick="router('helper'); toggleMenu(); return false;"><i class="fa-solid fa-question"></i> Helper</a></li>
            <?php if (isset($login)): ?>
                <li><a href="#" onclick="router('ranking'); toggleMenu(); return false;"><i class="fa-solid fa-trophy"></i> ranking</a></li>
                <li><a href="#" onclick="router('stats'); toggleMenu(); return false;"><i class="fa-solid fa-chart-simple"></i> statistics</a></li>
            <?php endif; ?>
            <li id="btn-install"><a href="#"><i class="fa-solid fa-mobile-screen-button"></i> Install</a></li>
        </ul>

        <!-- Sezione Login / Logout ancorata in fondo -->
        <div class="menu-auth">
            <?php if (isset($login)): ?>
                <div id="user-logged-box" class="logged-box">
                    <span id="user-name" class="user-label"><?= esc($login['name']); ?></span>
                    <button id="btn-logout" class="auth-btn logout-btn" onclick="toggleMenu(); window.location.href='<?= base_url('user/logout') ?>';">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </button>
                </div>
            <?php else: ?>
                <button id="btn-google-login" class="auth-btn google-btn" onclick="toggleMenu(); window.location.href='<?= esc($loginURL) ?>';">
                    <i class="fa-brands fa-google"></i> Accedi con Google
                </button>
            <?php endif; ?>
        </div>
    </nav>
    <!-- /MENU -->

    <?php
    $currentMonth = (new \DateTimeImmutable('first day of this month midnight', new \DateTimeZone('Europe/Rome')))->format('Y-m');
    $month ??= $currentMonth;
    $monthDate = \DateTime::createFromFormat('!Y-m', $month);
    $activeLabel = $monthDate ? $monthDate->format('F Y') : $month;
    ?>

    <!-- MAIN -->
    <main class="container">

        <!-- BOT PAGE -->
        <section id="view-game" class="hidden-view">
            <div class="card">
                <h2><i class="fa-solid fa-robot"></i> BOT play</h2>
                <?php
                $colors = ["gray", "yellow", "green"];
                $squares = ["⬜", "🟨", "🟩"];

                if (isset($res) && isset($sol)) {
                    $success = $res['solved'];
                    $num_try = $success ? $res['tries'] : "X";
                    $share = "🤖 " . $num_try . "/6*\\n";
                ?>
                    <div class="wordle-grid">
                        <?php foreach ($res['history'] as $history): ?>
                            <div class="row">
                                <?php
                                for ($i = 0; $i < 5; $i++) {
                                    $share .= $squares[$history['feedback'][$i]];
                                ?>
                                    <div class="tile <?= $colors[$history['feedback'][$i]] ?>"><?= esc($history['word'][$i]) ?></div>
                                <?php
                                }
                                $share .= "\\n";
                                ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!$success): ?>
                        <p class="result-text">Played with word <b><?= esc($sol) ?></b> without success...</p><br>
                    <?php endif; ?>
                    <div class="actions">
                        <button onclick="shareWhatsApp('<?= $share ?>')" class="btn btn-whatsapp">
                            <i class="fa-solid fa-share-nodes"></i> share on WhatsApp
                        </button>
                    </div>
                <?php } else { ?>
                    <?php if (isset($error)): ?>
                        <p class="error"><?= esc($error) ?></p>
                    <?php else: ?>
                        <p class="result-text">Give me a word to play with!</p>
                    <?php endif; ?>
                <?php } ?>
            </div>

            <div class="card new-game-card">
                <h3>New game</h3>
                <form action="<?= base_url('bot') ?>" method="POST" class="inline-form">
                    <input type="text" name="word" minlength="5" maxlength="5" placeholder="New word..." required>
                    <button type="submit" class="btn btn-primary">PLAY <i class="fa-solid fa-play"></i></button>
                </form>
            </div>
        </section>
        <!-- /BOT PAGE -->

        <!-- WORDS LIST PAGE -->
        <section id="view-lists" class="hidden-view">
            <div class="card">
                <h2>Words List (<span id="word-num"></span>)</h2>
                <div class="word-tags">
                    <span class="official"><input type="checkbox" id="check-official" checked onchange="printWords();"> List</span>
                    <span class="ext"><input type="checkbox" id="check-ext" onchange="printWords();"> Ext</span>
                    <span class="wordle"><input type="checkbox" id="check-wordle" onchange="printWords();"> Past*</span>
                </div>
                <br>
                <div class="search-box">
                    <form action="#" onsubmit="event.preventDefault(); printWords(); return false;">
                        <input type="text" id="pattern" name="pattern" placeholder="RegExp...">
                        <button type="submit" class="btn btn-primary">SEARCH <i class="fa-solid fa-play"></i></button>
                    </form>
                    <span style="text-align:right;font-style: italic; font-size: 0.9rem;">(*) courtesy of <a href="https://www.fiveforks.com/wordle" target="_blank">Five Forks</a></span>
                </div>
            </div>
            <div class="card">
                <div class="list-container" id="word-list"></div>
            </div>

            <template id="word-template">
                <div class="list-item">
                    <span class="word"></span>
                    <span class="meta"></span>
                </div>
            </template>
        </section>
        <!-- /WORDS LIST PAGE -->

        <!-- HELPER PAGE -->
        <section id="view-helper" class="hidden-view">
            <form action="<?= base_url('helper') ?>" method="POST" id="helper-form">
                <div class="card">
                    <h2>Wordle Helper</h2>
                    <?php if (!isset($p_words) || (count($p_words) != 6)): ?>
                        <div class="input-group">
                            <div class="row-input">
                                <input type="text" name="new" id="add-word" minlength="5" maxlength="5" placeholder="Es. SLATE">
                                <button type="submit" name="add" value="1" id="add-btn" class="btn"><i class="fa-solid fa-circle-plus"></i> add</button>
                            </div>
                        </div>
                        <br>
                    <?php endif; ?>

                    <?php if (isset($p_words) && (count($p_words) != 0)): ?>
                        <div>Click letters to match your color/state then GO</div>
                        <br>
                        <?php
                        $i = 1;
                        foreach ($p_words as $w):
                        ?>
                            <div class="helper-row-container">
                                <input type="hidden" name="w<?= $i ?>" value="<?= esc($w) ?>">
                                <input type="hidden" name="c<?= $i ?>" id="c<?= $i ?>" value="<?= esc($try_colors[$i - 1]) ?>">
                                <div class="wordle-row-interactive">
                                    <?php for ($j = 0; $j < 5; $j++):
                                        if (($i == count($p_words)) && ($try_colors[$i - 1][$j] != 2)) { ?>
                                            <div class="tile interactive <?= $colors[$try_colors[$i - 1][$j]] ?>" onclick="cycleColor(this, <?= $j ?>, 'c<?= $i ?>')"><?= esc($w[$j]) ?></div>
                                        <?php } else { ?>
                                            <div class="tile <?= $colors[$try_colors[$i - 1][$j]] ?>"><?= esc($w[$j]) ?></div>
                                    <?php }
                                    endfor; ?>
                                </div>
                                <button type="submit" name="del<?= $i ?>" value="1" class="btn-icon-trash"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        <?php
                            $i++;
                        endforeach;
                        ?>
                        <br>
                        <div class="actions-row">
                            <button type="submit" class="btn" name="reset" value="1"><i class="fa-solid fa-rotate-left"></i> Reset</button>
                            <button type="submit" name="search" value="1" class="btn btn-primary">GO <i class="fa-solid fa-play"></i></button>
                        </div>
                    <?php else: ?>
                        <div>Add the words you played...</div>
                    <?php endif; ?>
                </div>

                <?php if (isset($p_words) && (count($p_words) != 0)): ?>
                    <?php if (isset($res) && (count($res) != 0)): ?>
                        <?php
                        $official = array_filter($res, fn($item) => (($item['ext'] == 0) && ($item['wordle'] === null)));
                        $ext = array_filter($res, fn($item) => $item['ext'] == 1);
                        $wordle = array_filter($res, fn($item) => $item['wordle'] !== null);
                        ?>
                        <div class="card">
                            <div class="word-tags">
                                <div class="vertical-list">
                                    <span class="official">List (<?= count($official) ?>)</span>
                                    <?php foreach ($official as $w_o): ?>
                                        <span onclick="addWord('<?= esc($w_o['word']) ?>')"><?= esc($w_o['word']) ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <div class="vertical-list">
                                    <span class="ext">Ext (<?= count($ext) ?>)</span>
                                    <?php foreach ($ext as $w_e): ?>
                                        <span onclick="addWord('<?= esc($w_e['word']) ?>')"><?= esc($w_e['word']) ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <div class="vertical-list">
                                    <span class="wordle">Past* (<?= count($wordle) ?>)</span>
                                    <?php foreach ($wordle as $w_w): ?>
                                        <span onclick="addWord('<?= esc($w_w['word']) ?>')"><?= esc($w_w['word']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <span style="text-align:right;font-style: italic; font-size: 0.9rem;">(*) courtesy of <a href="https://www.fiveforks.com/wordle" target="_blank">Five Forks</a></span>
                        </div>
                    <?php elseif (isset($res) && (count($res) == 0)): ?>
                        <div class="card">Sorry... no words found!!</div>
                    <?php endif; ?>
                <?php endif; ?>
            </form>
        </section>
        <!-- /HELPER PAGE -->

        <?php if (isset($login)): ?>
            <!-- RANKING PAGE -->
            <section id="view-ranking" class="hidden-view">
                <p id="championshipNote" class="championship-note" hidden></p>

                <!-- PODIO CAMPIONATO (popolato dinamicamente via JS con loadChampionshipData in championship.js) -->
                <div id="podium-container"
                    class="podium-wrapper<?= ($month === $currentMonth) ? ' is-provisional' : '' ?>"
                    aria-label="<?= ($month === $currentMonth) ? 'Provisional podium (month in progress)' : 'Podium' ?>"></div>

                <div class="card schema-card">
                    <div class="schema-header">
                        <button type="button"
                            id="btn-select-month"
                            class="btn-month-selector"
                            onclick="openMonthPicker()"
                            aria-haspopup="listbox"
                            aria-expanded="false">
                            <i class="fa-solid fa-calendar-days"></i>
                            <span id="current-month-label"><?= esc($activeLabel) ?></span>
                            <i class="fa-solid fa-chevron-down chevron-icon"></i>
                        </button>

                        <button type="button"
                            id="btn-current-month"
                            class="btn-current-month"
                            onclick="goToCurrentMonth()"
                            title="Back to current month"
                            aria-label="Back to current month"
                            <?= ($month === $currentMonth) ? 'hidden' : '' ?>>
                            <i class="fa-solid fa-rotate-left"></i>
                            <span>Current</span>
                        </button>

                        <button type="button" class="btn-info-legend" onclick="openLegendModal()" title="Points rules" aria-label="Points rules">
                            <i class="fa-solid fa-circle-info"></i> <span>Points</span>
                        </button>
                    </div>

                    <!-- PARTITE DEL MESE (popolato dinamicamente via JS con loadChampionshipData in championship.js) -->
                    <div class="schema-wrapper">
                        <table class="schema-grid" id="schema-table">
                            <thead id="schema-thead"></thead>
                            <tbody id="schema-tbody"></tbody>
                            <tfoot id="schema-tfoot"></tfoot>
                        </table>
                    </div>
                </div>
            </section>
            <!-- /RANKING PAGE -->

            <!-- STATS PAGE -->
            <section id="view-stats" class="stats-view hidden-view" aria-labelledby="stats-page-title">
                <!-- Header & Filters -->
                <header class="stats-header">
                    <div class="stats-title-group">
                        <h2 id="stats-page-title" class="stats-title">
                            <i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Statistics &amp; Medal Table
                        </h2>
                        <!--
                        <div class="stats-meta-row">
                            <span class="stats-chip stats-chip--info" data-stats-period-label>All time</span>
                            <span class="stats-chip" data-stats-excluded-chip>
                                Medal table excludes current month
                            </span>
                            <span class="stats-chip stats-chip--warn" data-stats-mock-chip title="All-time totals are real; single seasons, No-X streaks and Hall of Champions are mock data until backend is connected">
                                UI Prototype (partial mock data)
                            </span>
                        </div>
        -->
                    </div>

                    <div class="stats-controls">
                        <div class="stats-control-field">
                            <label for="stats-period-select">Period</label>
                            <select id="stats-period-select" class="stats-select" data-stats-period>
                                <option value="all">All time</option>
                                <option value="2026">2026</option>
                                <option value="2025">2025</option>
                                <option value="2024">2024</option>
                                <option value="2023">2023</option>
                                <option value="2022">2022</option>
                            </select>
                        </div>

                        <label class="stats-toggle" title="Shows only players with at least 5 completed championships all-time">
                            <input type="checkbox" data-stats-veterans-only checked>
                            <span>Veterans only (≥5)</span>
                        </label>
                    </div>
                </header>

                <!-- Block 1: Olympic Medal Table -->
                <article class="stats-card" aria-labelledby="stats-medals-title">
                    <div class="stats-card-header">
                        <div>
                            <h3 id="stats-medals-title" class="stats-card-title">
                                <i class="fa-solid fa-medal" aria-hidden="true"></i> Olympic Medal Table
                            </h3>
                            <!--
                            <p class="stats-card-subtitle">
                                Olympic ranking (Gold → Silver → Bronze) · Ties follow 1-1-3 rule (2 golds, silver skipped)
                            </p>
        -->
                        </div>
                    </div>

                    <div class="stats-table-wrap">
                        <table class="stats-table stats-medals-table">
                            <thead>
                                <tr>
                                    <th class="col-sticky">
                                        <button type="button" class="stats-th-btn is-active" data-medal-sort="olympic" title="Olympic ranking (Gold → Silver → Bronze)">
                                            <span>Player</span>
                                            <span class="stats-sort-arrow">↓</span>
                                        </button>
                                    </th>
                                    <th title="Completed monthly championships played">
                                        <button type="button" class="stats-th-btn" data-medal-sort="champs">
                                            <span>#champ</span>
                                            <span class="stats-sort-arrow">↕</span>
                                        </button>
                                    </th>
                                    <th title="Gold medals (1st place)">
                                        <button type="button" class="stats-th-btn" data-medal-sort="gold">
                                            <span class="medal-dot medal-dot--gold">1</span>
                                            <span class="stats-sort-arrow">↕</span>
                                        </button>
                                    </th>
                                    <th title="Silver medals (2nd place)">
                                        <button type="button" class="stats-th-btn" data-medal-sort="silver">
                                            <span class="medal-dot medal-dot--silver">2</span>
                                            <span class="stats-sort-arrow">↕</span>
                                        </button>
                                    </th>
                                    <th title="Bronze medals (3rd place)">
                                        <button type="button" class="stats-th-btn" data-medal-sort="bronze">
                                            <span class="medal-dot medal-dot--bronze">3</span>
                                            <span class="stats-sort-arrow">↕</span>
                                        </button>
                                    </th>
                                    <th title="Total podiums">
                                        <button type="button" class="stats-th-btn" data-medal-sort="total_medals">
                                            <span>Tot</span>
                                            <span class="stats-sort-arrow">↕</span>
                                        </button>
                                    </th>
                                    <th title="Percentage of completed championships finished on the podium">
                                        <button type="button" class="stats-th-btn" data-medal-sort="podium_pct">
                                            <span>% Podium</span>
                                            <span class="stats-sort-arrow">↕</span>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody data-stats-medals-body></tbody>
                        </table>
                    </div>
                </article>

                <!-- Block 2: Hall of Fame & Records -->
                <h3 class="stats-section-heading">
                    <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                    <span>Hall of Fame &amp; Records</span>
                </h3>
                <div class="stats-hof-grid" data-stats-hof-grid></div>

                <!-- Block 3: Historical Statistics (2 tabs) -->
                <article class="stats-card" aria-labelledby="stats-history-title">
                    <div class="stats-card-header">
                        <div>
                            <h3 id="stats-history-title" class="stats-card-title">
                                <i class="fa-solid fa-table-list" aria-hidden="true"></i> Historical Statistics
                            </h3>
                            <p class="stats-card-subtitle">
                                <span class="stats-legend-best">Green</span> = best in column, <span class="stats-legend-worst">Red</span> = worst · Click headers to sort
                            </p>
                        </div>

                        <div class="stats-tabs" role="tablist" aria-label="Statistics categories">
                            <button type="button" role="tab" class="stats-tab is-active" data-stats-tab="general" aria-selected="true">Overview &amp; Points</button>
                            <button type="button" role="tab" class="stats-tab" data-stats-tab="records" aria-selected="false">Records &amp; Streaks</button>
                        </div>
                    </div>

                    <div class="stats-table-wrap">
                        <table class="stats-table">
                            <thead data-stats-table-head></thead>
                            <tbody data-stats-table-body></tbody>
                        </table>
                    </div>
                </article>

                <!-- Block 4: Hall of Champions (filtered by year, max 12 months) -->
                <article class="stats-card" aria-labelledby="stats-albo-title">
                    <div class="stats-card-header">
                        <div>
                            <h3 id="stats-albo-title" class="stats-card-title">
                                <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Hall of Champions
                            </h3>
                            <p class="stats-card-subtitle" data-stats-albo-subtitle>
                                Up to 12 months per year · Click a month to open its ranking
                            </p>
                        </div>

                        <div class="stats-control-field">
                            <label for="stats-albo-year-select">Year</label>
                            <select id="stats-albo-year-select" class="stats-select" data-stats-albo-year>
                                <option value="2026">2026</option>
                                <option value="2025">2025</option>
                                <option value="2024">2024</option>
                                <option value="2023">2023</option>
                                <option value="2022">2022</option>
                            </select>
                        </div>
                    </div>

                    <div class="stats-albo-grid" data-stats-albo-grid></div>
                    <div class="stats-note-footer">
                        Daily scoring: +3 single winner · +2 tied winner · +1 played · −1 not solved (X counts as 8 in average).
                    </div>
                </article>
            </section>
            <!-- /STATS PAGE -->
        <?php endif; ?>

    </main>
    <!-- /MAIN -->

    <?php if (isset($login)): ?>
        <!-- POP-UP LEGENDA PUNTEGGI -->
        <div id="legend-modal-overlay" class="modal-overlay" onclick="if(event.target === this) closeLegendModal()">
            <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="legend-modal-title">
                <div class="modal-icon">
                    <i class="fa-solid fa-circle-info"></i>
                </div>
                <h3 id="legend-modal-title" class="modal-title">Points Legend</h3>

                <ul class="legend-list">
                    <li>
                        <span class="legend-badge score-win"></span>
                        <span class="legend-text">Single winner</span>
                        <strong class="legend-pts">+3</strong>
                    </li>
                    <li>
                        <span class="legend-badge score-tied"></span>
                        <span class="legend-text">Tied winner</span>
                        <strong class="legend-pts">+2</strong>
                    </li>
                    <li>
                        <span class="legend-badge score-played"></span>
                        <span class="legend-text">Played</span>
                        <strong class="legend-pts">+1</strong>
                    </li>
                    <li>
                        <span class="legend-badge score-none">-</span>
                        <span class="legend-text">Not played</span>
                        <strong class="legend-pts">0</strong>
                    </li>
                    <li>
                        <span class="legend-badge score-fail">X</span>
                        <span class="legend-text">Not solved</span>
                        <strong class="legend-pts">-1</strong>
                    </li>
                </ul>

                <button type="button" class="btn btn-primary modal-close-btn" onclick="closeLegendModal()">
                    Close
                </button>
            </div>
        </div>

        <!-- POP-UP SELETTORE MESE -->
        <div id="month-picker-overlay" class="modal-overlay month-picker-overlay" onclick="if(event.target === this) closeMonthPicker()">
            <div class="modal-card month-picker-card" role="dialog" aria-modal="true" aria-labelledby="month-picker-title">
                <div class="month-picker-top">
                    <h3 id="month-picker-title" class="modal-title">Select Championship</h3>
                    <button type="button" class="month-picker-close" onclick="closeMonthPicker()" aria-label="Close">✕</button>
                </div>

                <div id="year-filter-bar" class="year-filter-bar" role="tablist"></div>

                <div id="month-scroll-list" class="month-scroll-list" role="listbox">
                    <?php foreach ((session("monthsList") ?? []) as $m): ?>
                        <?php $isActive = ($m['ym'] === $month); ?>
                        <button type="button"
                            class="month-option <?= $isActive ? 'active' : '' ?>"
                            data-ym="<?= esc($m['ym']) ?>"
                            data-year="<?= esc($m['year']) ?>"
                            onclick="selectMonth(this)">
                            <span class="month-name"><?= esc($m['label']) ?></span>
                            <span class="month-meta"><?= esc($m['range']) ?></span>
                            <i class="fa-solid fa-check check-icon"></i>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <footer>
        <p>&copy; 2026 - <a href="https://www.gigini.it" target="_blank">gigini.it</a></p>
    </footer>

    <!-- 1. Configurazione PHP -> JS (sempre per prima) -->
    <script>
        window.GWORDLE_CONFIG = {
            siteUrl: <?= json_encode(rtrim(site_url(), '/')) ?>,
            initialView: <?= json_encode($view ?? 'game') ?>,
            initialMonth: <?= json_encode($month) ?>,
            currentMonth: <?= json_encode($currentMonth) ?>,
            words: <?= json_encode(cache('words') ?? []) ?>
        };
    </script>

    <!-- 2. Moduli funzionali -->
    <script src="<?= base_url('js/pwa.js') ?>"></script>
    <script src="<?= base_url('js/ui.js') ?>"></script>
    <script src="<?= base_url('js/game.js') ?>"></script>
    <?php if (isset($login)): ?>
        <script src="<?= base_url('js/championship.js') ?>"></script>
        <script src="<?= base_url('js/stats.js') ?>"></script>
    <?php endif; ?>

    <!-- 3. Entry point (sempre per ultimo) -->
    <script src="<?= base_url('js/main.js') ?>"></script>

</body>

</html>