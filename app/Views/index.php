<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <!--<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#234C80">
    <title>gWordle</title>
    <link rel="stylesheet" href="<?= base_url('fa/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('style.css') ?>">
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
        <div class="header-left">
        </div>

        <div class="header-center">
            <h1><img src="<?= base_url('img/favicon.svg') ?>" class="logo"> gWordle</h1>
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
    // Struttura attesa: ['type' => 'error' | 'warning' | 'success', 'title' => 'Titolo', 'message' => 'Testo...']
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
        <button class="close-btn" onclick="toggleMenu()">✕</button>
        <ul>
            <li><a href="#" onclick="router('game'); toggleMenu()"><i class="fa-solid fa-robot"></i> BOT play</a></li>
            <li><a href="#" onclick="router('list'); toggleMenu()"><i class="fa-solid fa-list"></i> Words List</a></li>
            <li><a href="#" onclick="router('helper'); toggleMenu()"><i class="fa-solid fa-question"></i> Helper</a></li>
            <?php
            if (isset($login)) {
            ?>
                <li><a href="#" onclick="router('ranking'); toggleMenu()"><i class="fa-solid fa-trophy"></i> <?= date('M.Y'); ?> ranking</a></li>
                <li><a href="#" onclick="router('history'); toggleMenu()"><i class="fa-solid fa-chart-simple"></i> all-time standings</a></li>
            <?php
            }
            ?>
            <li id="btn-install"><a href="#"><i class="fa-solid fa-mobile-screen-button"></i> Install</a></li>
        </ul>

        <!-- Sezione Login / Logout ancorata in fondo -->
        <div class="menu-auth">
            <?php
            if (isset($login)) {
            ?>
                <!-- Stato: LOGGATO -->
                <div id="user-logged-box" class="logged-box">
                    <span id="user-name" class="user-label"><?= esc($login['name']); ?></span>
                    <button id="btn-logout" class="auth-btn logout-btn" onclick="toggleMenu(); window.location.href='<?= base_url('user/logout') ?>';">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </button>
                </div>
            <?php
            } else {
            ?>
                <!-- Stato: NON loggato -->
                <button id="btn-google-login" class="auth-btn google-btn" onclick="toggleMenu(); window.location.href='<?= esc($loginURL) ?>';">
                    <i class="fa-brands fa-google"></i> Accedi con Google
                </button>
            <?php
            }
            ?>

        </div>
    </nav>
    <!-- /MENU -->

    <!-- MAIN -->
    <main class="container">

        <!-- BOT PAGE -->
        <section id="view-game" class="hidden-view">
            <div class="card">
                <h2><i class="fa-solid fa-robot"></i> BOT play</h2>
                <?php
                $colors = ["gray", "yellow", "green"];
                $squares = ["⬜", "🟨", "🟩"];

                if (isset($res) && (count($res) != 0) && isset($sol)) {
                    // check if last try is the solution
                    // res array starts from 1, that's why last one is count($res)
                    $success = ($res[count($res)] == $sol);
                    $num_try = $success ? count($res) : "X";
                    $share = "🤖 " . $num_try . "/6*\\n";
                ?>
                    <div class="wordle-grid">
                        <?php
                        foreach ($res as $k => $w) {
                        ?>
                            <div class="row">
                                <?php
                                for ($i = 0; $i < 5; $i++) {
                                    $share .= $squares[$bot_colors[$k][$i]];
                                ?>

                                    <div class="tile <?= $colors[$bot_colors[$k][$i]] ?>"><?= $w[$i] ?></div>
                                <?php
                                }
                                $share .= "\\n";
                                ?>
                            </div>
                        <?php
                        }
                        ?>
                    </div>
                    <?php
                    if (!$success) {
                    ?>
                        <p class="result-text">Played with word <b><?= $sol ?></b> without success...</p><br>
                    <?php
                    }
                    ?>
                    <div class="actions">
                        <button onclick="shareWhatsApp('<?= $share ?>')" class="btn btn-whatsapp">
                            <i class="fa-solid fa-share-nodes"></i> share on WhatsApp
                        </button>
                    </div>
                    <?php
                } else {
                    if (isset($error)) {
                    ?>
                        <p class="error"><?= $error ?></p>
                    <?php
                    } else {
                    ?>
                        <p class="result-text">Give me a word to play with!</p>
                <?php
                    }
                }
                ?>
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

        <!-- HELPER PAGE -->
        <section id="view-helper" class="hidden-view">
            <form action="<?= base_url('helper') ?>" method="POST" id="helper-form">
                <div class="card">
                    <h2>Wordle Helper</h2>
                    <?php
                    if (!isset($p_words) || (count($p_words) != 6)) {
                    ?>
                        <div class="input-group">
                            <div class="row-input">
                                <input type="text" name="new" id="add-word" minlength="5" maxlength="5" placeholder="Es. SLATE">
                                <button type="submit" name="add" value="1" id="add-btn" class="btn"><i class="fa-solid fa-circle-plus"></i> add</button>
                            </div>
                        </div>
                        <br>
                    <?php
                    }
                    if (isset($p_words) && (count($p_words) != 0)) {
                    ?>
                        <div>
                            Click letters to match your color/state then GO
                        </div>
                        <br>
                        <?php
                        $i = 1;
                        foreach ($p_words as $w) {
                        ?>
                            <div class="helper-row-container">
                                <input type="hidden" name="w<?= $i ?>" value="<?= $w ?>">
                                <input type="hidden" name="c<?= $i ?>" id="c<?= $i ?>" value="<?= $try_colors[$i - 1] ?>">
                                <div class="wordle-row-interactive">
                                    <?php
                                    for ($j = 0; $j < 5; $j++) {
                                    ?>
                                        <div class="tile interactive <?= $colors[$try_colors[$i - 1][$j]] ?>" onclick="cycleColor(this, <?= $j ?>, 'c<?= $i ?>')"><?= $w[$j] ?></div>
                                    <?php
                                    }
                                    ?>
                                </div>
                                <button type="submit" name="del<?= $i ?>" value="1" class="btn-icon-trash"><i class="fa-solid fa-trash"></i></button>
                            </div>
                        <?php
                            $i++;
                        }
                        ?>
                        <br>
                        <div class="actions-row">
                            <button type="button" class="btn" onclick="window.location.href='<?= base_url('helper') ?>';"><i class="fa-solid fa-rotate-left"></i> Reset</button>
                            <button type="submit" name="search" value="1" class="btn btn-primary">GO <i class="fa-solid fa-play"></i></button>
                        </div>
                </div>
                <?php
                        if (isset($res) && (count($res) != 0)) {
                            // split the array of all words into the three main lists
                            $official = array_filter($res, fn($item) => (($item['ext'] == 0) && ($item['wordle'] === null)));
                            $ext = array_filter($res, fn($item) => $item['ext'] == 1);
                            $wordle = array_filter($res, fn($item) => $item['wordle'] !== null);
                            $co = count($official);
                            $ce = count($ext);
                            $cw = count($wordle);
                ?>

                    <div class="card">
                        <div class="word-tags">
                            <div class="vertical-list">
                                <span class="official">List (<?= $co ?>)</span>
                                <?php
                                foreach ($official as $w_o) {
                                ?>
                                    <span onclick="addWord('<?= $w_o['word'] ?>')"><?= $w_o['word'] ?></span>
                                <?php
                                }
                                ?>
                            </div>

                            <div class="vertical-list">
                                <span class="ext">Ext (<?= $ce ?>)</span>
                                <?php
                                foreach ($ext as $w_e) {
                                ?>
                                    <span onclick="addWord('<?= $w_e['word'] ?>')"><?= $w_e['word'] ?></span>
                                <?php
                                }
                                ?>
                            </div>

                            <div class="vertical-list">
                                <span class="wordle">Past* (<?= $cw ?>)</span>
                                <?php
                                foreach ($wordle as $w_w) {
                                ?>
                                    <span onclick="addWord('<?= $w_w['word'] ?>')"><?= $w_w['word'] ?></span>
                                <?php
                                }
                                ?>
                            </div>
                        </div>
                        <span style="text-align:right;font-style: italic; font-size: 0.9rem;">(*) courtesy of <a href="https://www.fiveforks.com/wordle" target="_blank">Five Forks</a></span>
                    </div>
                <?php
                        } elseif (isset($res) && (count($res) == 0)) {
                ?>
                    <div class="card">
                        Sorry... no words found!!
                    </div>
                <?php
                        }
                    } else {
                ?>
                <div>
                    Add the words you played...
                </div>
            <?php
                    }
            ?>
            </div>
            </form>
        </section>
        <!-- /HELPER PAGE -->

        <!-- WORDS LIST PAGE -->
        <section id="view-lists" class="hidden-view">
            <div class="card">
                Select words:
                <div class="word-tags">
                    <span class="official"><input type="checkbox" id="check-official" checked onchange="printWords();"> List</span>
                    <span class="ext"><input type="checkbox" id="check-ext" onchange="printWords();"> Ext</span>
                    <span class="wordle"><input type="checkbox" id="check-wordle" onchange="printWords();"> Past*</span>
                </div>
                <br>
                <div class="search-box">
                    <form action="#">
                        <input type="text" id="pattern" name="pattern" placeholder="RegExp..." required>
                        <button type="button" class="btn btn-primary" onclick="printWords()">SEARCH <i class="fa-solid fa-play"></i></button>
                    </form>
                    <span style="text-align:right;font-style: italic; font-size: 0.9rem;">(*) courtesy of <a href="https://www.fiveforks.com/wordle" target="_blank">Five Forks</a></span>
                </div>
            </div>
            <div class="card">
                <h2>Words List (<span id="word-num"></span>)</h2>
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

        <?php
        if (isset($login)) {
            $activeLabel = 'November 2026';
        ?>
            <!-- CLASSIFICA / SCHEMA PAGE -->
            <section id="view-ranking" class="hidden-view">
                <div class="card schema-card">
                    <!-- Intestazione con titolo e bottone Info per la legenda -->
                    <div class="schema-header">
                        <h2><i class="fa-solid fa-trophy"></i> December 2026</h2>
                        <button type="button" class="btn-info-legend" onclick="openLegendModal()" title="Regole punteggio" aria-label="Regole punteggio">
                            <i class="fa-solid fa-circle-info"></i> <span>Points</span>
                        </button>
                    </div>

                    <!-- Griglia 7 colonne con header e totali fissi -->
                    <div class="schema-wrapper">
                        <table class="schema-grid" id="schema-table">
                            <thead>
                                <tr>
                                    <th class="col-date">date</th>
                                    <th class="col-num">#</th>
                                    <th>Cangio</th>
                                    <th>Cea</th>
                                    <th>Fausto</th>
                                    <th>Linda</th>
                                    <th>pW01</th>
                                </tr>
                            </thead>
                            <tbody id="schema-tbody">
                                <!-- Esempio delle righe (puoi generarle in PHP o via JS con renderScoreboard) -->
                                <tr>
                                    <td class="col-date">12-01</td>
                                    <td class="col-num">1991</td>
                                    <td class="score-played">3</td>
                                    <td class="score-tied">2</td>
                                    <td class="score-tied">2</td>
                                    <td class="score-tied">2</td>
                                    <td class="score-played">3</td>
                                </tr>
                                <tr>
                                    <td class="col-date">12-02</td>
                                    <td class="col-num">1992</td>
                                    <td class="score-played">4</td>
                                    <td class="score-win">3</td>
                                    <td class="score-none">-</td>
                                    <td class="score-played">5</td>
                                    <td class="score-played">4</td>
                                </tr>
                                <tr>
                                    <td class="col-date">12-03</td>
                                    <td class="col-num">1993</td>
                                    <td class="score-played">4</td>
                                    <td class="score-played">4</td>
                                    <td class="score-win">2</td>
                                    <td class="score-played">4</td>
                                    <td class="score-played">3</td>
                                </tr>
                                <!-- ... righe da 12-04 a 12-31 ... -->
                            </tbody>
                            <tfoot id="schema-tfoot">
                                <tr class="row-avg">
                                    <td colspan="2" class="summary-label">AVG. TRIES</td>
                                    <td>3.7</td>
                                    <td>2.8</td>
                                    <td>3.4</td>
                                    <td>3.3</td>
                                    <td>3.5</td>
                                </tr>
                                <tr class="row-points">
                                    <td colspan="2" class="summary-label">POINTS</td>
                                    <td>12</td>
                                    <td class="top-points">21</td>
                                    <td>15</td>
                                    <td>16</td>
                                    <td>13</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </section>
            <!-- /CLASSIFICA / SCHEMA PAGE -->

            <!-- HISTORIC LIST PAGE -->
            <section id="view-history" class="hidden-view">
                <!-- PODIO CAMPIONATO (popolato dinamicamente via JS) -->
                <div id="podium-container" class="podium-wrapper" aria-label="Podio del mese"></div>

                <div class="card schema-card">
                    <!-- INTESTAZIONE CARD CAMPIONATI PRECEDENTI -->
                    <div class="schema-header">
                        <!-- Bottone cliccabile al posto del titolo statico -->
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

                        <button type="button" class="btn-info-legend" onclick="openLegendModal()" title="Points rules" aria-label="Points rules">
                            <i class="fa-solid fa-circle-info"></i> <span>Points</span>
                        </button>
                    </div>
                    <!-- Griglia 7 colonne con header e totali fissi -->
                    <div class="schema-wrapper">
                        <table class="schema-grid" id="schema-table">
                            <thead>
                                <tr>
                                    <th class="col-date">date</th>
                                    <th class="col-num">#</th>
                                    <th>Cangio</th>
                                    <th>Cea</th>
                                    <th>Fausto</th>
                                    <th>Linda</th>
                                    <th>pW01</th>
                                </tr>
                            </thead>
                            <tbody id="schema-tbody">
                                <!-- Esempio delle righe (puoi generarle in PHP o via JS con renderScoreboard) -->
                                <tr>
                                    <td class="col-date">12-01</td>
                                    <td class="col-num">1991</td>
                                    <td class="score-played">3</td>
                                    <td class="score-tied">2</td>
                                    <td class="score-tied">2</td>
                                    <td class="score-tied">2</td>
                                    <td class="score-played">3</td>
                                </tr>
                                <tr>
                                    <td class="col-date">12-02</td>
                                    <td class="col-num">1992</td>
                                    <td class="score-played">4</td>
                                    <td class="score-win">3</td>
                                    <td class="score-none">-</td>
                                    <td class="score-played">5</td>
                                    <td class="score-played">4</td>
                                </tr>
                                <tr>
                                    <td class="col-date">12-03</td>
                                    <td class="col-num">1993</td>
                                    <td class="score-played">4</td>
                                    <td class="score-played">4</td>
                                    <td class="score-win">2</td>
                                    <td class="score-played">4</td>
                                    <td class="score-played">3</td>
                                </tr>
                                <!-- ... righe da 12-04 a 12-31 ... -->
                            </tbody>
                            <tfoot id="schema-tfoot">
                                <tr class="row-avg">
                                    <td colspan="2" class="summary-label">AVG. TRIES</td>
                                    <td>3.7</td>
                                    <td>2.8</td>
                                    <td>3.4</td>
                                    <td>3.3</td>
                                    <td>3.5</td>
                                </tr>
                                <tr class="row-points">
                                    <td colspan="2" class="summary-label">POINTS</td>
                                    <td>12</td>
                                    <td class="top-points">21</td>
                                    <td>15</td>
                                    <td>16</td>
                                    <td>13</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </section>
            <!-- /HISTORIC LIST PAGE -->
            <!-- MODAL -->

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

            <!-- POP-UP SELETTORE MESE (aggiungere fuori da <main>, vicino alle altre modali) -->
            <div id="month-picker-overlay" class="modal-overlay month-picker-overlay" onclick="if(event.target === this) closeMonthPicker()">
                <div class="modal-card month-picker-card" role="dialog" aria-modal="true" aria-labelledby="month-picker-title">
                    <div class="month-picker-top">
                        <h3 id="month-picker-title" class="modal-title">Select Championship</h3>
                        <button type="button" class="month-picker-close" onclick="closeMonthPicker()" aria-label="Close">✕</button>
                    </div>

                    <!-- Barra filtro rapido per anno (popolata automaticamente da JS) -->
                    <div id="year-filter-bar" class="year-filter-bar" role="tablist"></div>

                    <!-- Elenco scorrevole dei mesi -->
                    <div id="month-scroll-list" class="month-scroll-list" role="listbox">
                        <?php foreach ($monthsList as $m): ?>
                            <?php $isActive = ($m['ym'] === $selectedYm); ?>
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

        <?php
        }
        ?>
    </main>
    <!-- /MAIN -->

    <footer>
        <p>&copy; 2026 - <a href="https://www.gigini.it" target="_blank">gigini.it</a></p>
    </footer>

    <script src="<?= base_url('app.js') ?>"></script>

    <script>
        const words = <?php echo json_encode($words); ?>;
        //console.table(words); //DEBUG

        function search() {
            let p_el = document.getElementById('pattern')
            if (p_el) {
                let pattern = p_el.value;
                if (pattern) {
                    //console.log(pattern); //DEBUG
                    const result = [];
                    words.forEach(item => {
                        if (item.word.match(pattern.toUpperCase())) {
                            result.push(item);
                            //console.log("match: "+item.word); //DEBUG
                        }
                    });
                    //console.table(result); //DEBUG
                    return result;
                }
            }
            return words;
        }

        function printWords() {
            const wl = document.getElementById('word-list');
            const template = document.getElementById('word-template');
            const num = document.getElementById('word-num');
            const c_official = document.getElementById('check-official').checked;
            const c_ext = document.getElementById('check-ext').checked;
            const c_wordle = document.getElementById('check-wordle').checked;

            // empty the list (useful for updates)
            wl.innerHTML = '';

            const fragment = document.createDocumentFragment();

            let count = 0;
            let add = false;
            let arr = search();
            arr.forEach(item => {
                const clone = template.content.cloneNode(true);

                // select word and meta tags
                const word = clone.querySelector('.word');
                const meta = clone.querySelector('.meta');
                word.textContent = item.word;

                add = false;
                if (item.wordle) { // past used
                    if (c_wordle) {
                        word.classList.add('wordle');
                        meta.textContent = "#" + item.wordle + " • " + item.day;
                        add = true;
                    }
                } else if (item.ext == 1) { // extended
                    if (c_ext) {
                        word.classList.add('ext');
                        meta.textContent = "ext";
                        add = true;
                    }
                } else { // official
                    if (c_official) {
                        word.classList.add('official');
                        meta.textContent = "";
                        add = true;
                    }
                }

                if (add) {
                    fragment.appendChild(clone);
                    count++;
                }
            });
            wl.appendChild(fragment);
            num.innerHTML = count;
        }

        function addWord(word) {
            const input = document.getElementById('add-word');
            const button = document.getElementById('add-btn');
            input.value = word;
            button.click();
        }

        document.addEventListener("DOMContentLoaded", () => {
            // Initialize view
            printWords();
            <?php if (isset($view)) { ?>
                router('<?= esc($view) ?>');
            <?php } else { ?>
                router('game');
            <?php } ?>
        });
    </script>

</body>

</html>