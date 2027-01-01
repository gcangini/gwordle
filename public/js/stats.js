/* ==========================================================================
   gWordle — Statistics & Medal Table (public/js/stats.js)
   Espone window.initStatsView(forceRefresh) per il router in ui.js
   ========================================================================== */
(function () {
  'use strict';

  // Set to false to preview local mock data without the PHP backend
  const USE_LIVE_API = true;
  const VETERAN_MIN_CHAMPS = 5;
  const MONTHS_EN = [
    'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
    'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
  ];

  // Mock data for UI prototype:
  // - "all": real values extracted from your historical sheets
  // - 2026/2025/2024 seasons, internal dist (used only for avg_all), No-X streaks & Hall of Champions: simulated
  const MOCK_STATS_DATA = {
    "meta": {
      "last_closed_ym": "2026-11",
      "veteran_min_champs": 5
    },
    "periods": {
      "all": {
        "label": "All time",
        "players": [
          {
            "id": 1,
            "name": "Cea",
            "champs": 50,
            "gold": 25,
            "silver": 14,
            "bronze": 3,
            "games": 1511,
            "wins": 822,
            "solo_wins": 143,
            "misses": 0,
            "max_pt": 55,
            "min_avg": 2.77,
            "max_win": 20,
            "max_solo_win": 6,
            "max_win_streak": 7,
            "max_solo_win_streak": 2,
            "dist": [
              2,
              134,
              622,
              540,
              178,
              35
            ],
            "max_no_x_streak": 1511,
            "current_no_x_streak": 1511,
            "max_x_streak": 0,
            "best_month_ym": "2024-11",
            "min_avg_ym": "2025-03"
          },
          {
            "id": 2,
            "name": "Linda",
            "champs": 50,
            "gold": 6,
            "silver": 13,
            "bronze": 7,
            "games": 1509,
            "wins": 650,
            "solo_wins": 139,
            "misses": 4,
            "max_pt": 57,
            "min_avg": 2.9,
            "max_win": 20,
            "max_solo_win": 7,
            "max_win_streak": 7,
            "max_solo_win_streak": 3,
            "dist": [
              1,
              102,
              514,
              571,
              241,
              76
            ],
            "max_no_x_streak": 612,
            "current_no_x_streak": 184,
            "max_x_streak": 1,
            "best_month_ym": "2025-08",
            "min_avg_ym": "2025-08"
          },
          {
            "id": 3,
            "name": "Fausto",
            "champs": 50,
            "gold": 7,
            "silver": 8,
            "bronze": 6,
            "games": 1511,
            "wins": 608,
            "solo_wins": 118,
            "misses": 18,
            "max_pt": 54,
            "min_avg": 2.87,
            "max_win": 20,
            "max_solo_win": 6,
            "max_win_streak": 7,
            "max_solo_win_streak": 3,
            "dist": [
              0,
              96,
              488,
              560,
              260,
              89
            ],
            "max_no_x_streak": 298,
            "current_no_x_streak": 42,
            "max_x_streak": 2,
            "best_month_ym": "2024-06",
            "min_avg_ym": "2024-06"
          },
          {
            "id": 4,
            "name": "Cangio",
            "champs": 47,
            "gold": 5,
            "silver": 8,
            "bronze": 16,
            "games": 1410,
            "wins": 613,
            "solo_wins": 101,
            "misses": 3,
            "max_pt": 52,
            "min_avg": 2.94,
            "max_win": 18,
            "max_solo_win": 8,
            "max_win_streak": 7,
            "max_solo_win_streak": 2,
            "dist": [
              1,
              88,
              469,
              558,
              224,
              67
            ],
            "max_no_x_streak": 584,
            "current_no_x_streak": 211,
            "max_x_streak": 1,
            "best_month_ym": "2025-11",
            "min_avg_ym": "2024-09"
          },
          {
            "id": 5,
            "name": "pW01",
            "champs": 46,
            "gold": 2,
            "silver": 5,
            "bronze": 5,
            "games": 1391,
            "wins": 543,
            "solo_wins": 74,
            "misses": 9,
            "max_pt": 52,
            "min_avg": 3.06,
            "max_win": 19,
            "max_solo_win": 6,
            "max_win_streak": 6,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              72,
              412,
              540,
              271,
              87
            ],
            "max_no_x_streak": 389,
            "current_no_x_streak": 65,
            "max_x_streak": 2,
            "best_month_ym": "2025-02",
            "min_avg_ym": "2025-02"
          },
          {
            "id": 6,
            "name": "Emma",
            "champs": 2,
            "gold": 0,
            "silver": 1,
            "bronze": 0,
            "games": 59,
            "wins": 21,
            "solo_wins": 5,
            "misses": 1,
            "max_pt": 46,
            "min_avg": 3.5,
            "max_win": 14,
            "max_solo_win": 3,
            "max_win_streak": 2,
            "max_solo_win_streak": 1,
            "dist": [
              0,
              3,
              14,
              21,
              14,
              6
            ],
            "max_no_x_streak": 34,
            "current_no_x_streak": 11,
            "max_x_streak": 1,
            "best_month_ym": "2026-03",
            "min_avg_ym": "2026-03"
          },
          {
            "id": 7,
            "name": "Puga",
            "champs": 2,
            "gold": 0,
            "silver": 0,
            "bronze": 1,
            "games": 61,
            "wins": 16,
            "solo_wins": 1,
            "misses": 1,
            "max_pt": 40,
            "min_avg": 3.9,
            "max_win": 9,
            "max_solo_win": 1,
            "max_win_streak": 2,
            "max_solo_win_streak": 1,
            "dist": [
              0,
              1,
              9,
              20,
              19,
              11
            ],
            "max_no_x_streak": 28,
            "current_no_x_streak": 19,
            "max_x_streak": 1,
            "best_month_ym": "2026-02",
            "min_avg_ym": "2026-02"
          }
        ]
      },
      "2026": {
        "label": "Season 2026 (Jan–Nov)",
        "players": [
          {
            "id": 1,
            "name": "Cea",
            "champs": 11,
            "gold": 6,
            "silver": 1,
            "bronze": 1,
            "games": 356,
            "wins": 198,
            "solo_wins": 36,
            "misses": 0,
            "max_pt": 54,
            "min_avg": 2.81,
            "max_win": 19,
            "max_solo_win": 5,
            "max_win_streak": 6,
            "max_solo_win_streak": 2,
            "dist": [
              1,
              32,
              148,
              128,
              40,
              7
            ],
            "max_no_x_streak": 356,
            "current_no_x_streak": 356,
            "max_x_streak": 0,
            "best_month_ym": "2026-06",
            "min_avg_ym": "2026-04"
          },
          {
            "id": 2,
            "name": "Linda",
            "champs": 11,
            "gold": 2,
            "silver": 3,
            "bronze": 1,
            "games": 355,
            "wins": 154,
            "solo_wins": 34,
            "misses": 1,
            "max_pt": 52,
            "min_avg": 2.94,
            "max_win": 18,
            "max_solo_win": 6,
            "max_win_streak": 5,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              26,
              121,
              134,
              56,
              17
            ],
            "max_no_x_streak": 184,
            "current_no_x_streak": 184,
            "max_x_streak": 1,
            "best_month_ym": "2026-09",
            "min_avg_ym": "2026-09"
          },
          {
            "id": 3,
            "name": "Fausto",
            "champs": 11,
            "gold": 2,
            "silver": 1,
            "bronze": 3,
            "games": 356,
            "wins": 144,
            "solo_wins": 27,
            "misses": 3,
            "max_pt": 51,
            "min_avg": 2.96,
            "max_win": 17,
            "max_solo_win": 5,
            "max_win_streak": 5,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              22,
              118,
              131,
              61,
              21
            ],
            "max_no_x_streak": 141,
            "current_no_x_streak": 42,
            "max_x_streak": 1,
            "best_month_ym": "2026-10",
            "min_avg_ym": "2026-10"
          },
          {
            "id": 4,
            "name": "Cangio",
            "champs": 11,
            "gold": 2,
            "silver": 2,
            "bronze": 4,
            "games": 354,
            "wins": 152,
            "solo_wins": 25,
            "misses": 1,
            "max_pt": 50,
            "min_avg": 2.98,
            "max_win": 16,
            "max_solo_win": 5,
            "max_win_streak": 5,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              21,
              115,
              141,
              58,
              18
            ],
            "max_no_x_streak": 211,
            "current_no_x_streak": 211,
            "max_x_streak": 1,
            "best_month_ym": "2026-08",
            "min_avg_ym": "2026-08"
          },
          {
            "id": 5,
            "name": "pW01",
            "champs": 10,
            "gold": 0,
            "silver": 2,
            "bronze": 2,
            "games": 325,
            "wins": 124,
            "solo_wins": 18,
            "misses": 2,
            "max_pt": 49,
            "min_avg": 3.12,
            "max_win": 15,
            "max_solo_win": 4,
            "max_win_streak": 4,
            "max_solo_win_streak": 1,
            "dist": [
              0,
              17,
              94,
              129,
              63,
              20
            ],
            "max_no_x_streak": 165,
            "current_no_x_streak": 65,
            "max_x_streak": 1,
            "best_month_ym": "2026-05",
            "min_avg_ym": "2026-05"
          },
          {
            "id": 6,
            "name": "Emma",
            "champs": 2,
            "gold": 0,
            "silver": 1,
            "bronze": 0,
            "games": 59,
            "wins": 21,
            "solo_wins": 5,
            "misses": 1,
            "max_pt": 46,
            "min_avg": 3.5,
            "max_win": 14,
            "max_solo_win": 3,
            "max_win_streak": 2,
            "max_solo_win_streak": 1,
            "dist": [
              0,
              3,
              14,
              21,
              14,
              6
            ],
            "max_no_x_streak": 34,
            "current_no_x_streak": 11,
            "max_x_streak": 1,
            "best_month_ym": "2026-03",
            "min_avg_ym": "2026-03"
          },
          {
            "id": 7,
            "name": "Puga",
            "champs": 2,
            "gold": 0,
            "silver": 0,
            "bronze": 1,
            "games": 61,
            "wins": 16,
            "solo_wins": 1,
            "misses": 1,
            "max_pt": 40,
            "min_avg": 3.9,
            "max_win": 9,
            "max_solo_win": 1,
            "max_win_streak": 2,
            "max_solo_win_streak": 1,
            "dist": [
              0,
              1,
              9,
              20,
              19,
              11
            ],
            "max_no_x_streak": 28,
            "current_no_x_streak": 19,
            "max_x_streak": 1,
            "best_month_ym": "2026-02",
            "min_avg_ym": "2026-02"
          }
        ]
      },
      "2025": {
        "label": "Season 2025 (12 completed)",
        "players": [
          {
            "id": 1,
            "name": "Cea",
            "champs": 12,
            "gold": 7,
            "silver": 3,
            "bronze": 0,
            "games": 365,
            "wins": 201,
            "solo_wins": 34,
            "misses": 0,
            "max_pt": 55,
            "min_avg": 2.77,
            "max_win": 20,
            "max_solo_win": 6,
            "max_win_streak": 7,
            "max_solo_win_streak": 2,
            "dist": [
              1,
              34,
              152,
              129,
              41,
              8
            ],
            "max_no_x_streak": 365,
            "current_no_x_streak": 365,
            "max_x_streak": 0,
            "best_month_ym": "2025-03",
            "min_avg_ym": "2025-03"
          },
          {
            "id": 2,
            "name": "Linda",
            "champs": 12,
            "gold": 2,
            "silver": 5,
            "bronze": 1,
            "games": 364,
            "wins": 159,
            "solo_wins": 36,
            "misses": 1,
            "max_pt": 57,
            "min_avg": 2.9,
            "max_win": 20,
            "max_solo_win": 7,
            "max_win_streak": 7,
            "max_solo_win_streak": 3,
            "dist": [
              1,
              25,
              124,
              137,
              58,
              18
            ],
            "max_no_x_streak": 210,
            "current_no_x_streak": 88,
            "max_x_streak": 1,
            "best_month_ym": "2025-08",
            "min_avg_ym": "2025-08"
          },
          {
            "id": 3,
            "name": "Fausto",
            "champs": 12,
            "gold": 2,
            "silver": 2,
            "bronze": 1,
            "games": 365,
            "wins": 146,
            "solo_wins": 29,
            "misses": 5,
            "max_pt": 53,
            "min_avg": 2.89,
            "max_win": 18,
            "max_solo_win": 5,
            "max_win_streak": 6,
            "max_solo_win_streak": 3,
            "dist": [
              0,
              23,
              117,
              135,
              63,
              22
            ],
            "max_no_x_streak": 128,
            "current_no_x_streak": 31,
            "max_x_streak": 2,
            "best_month_ym": "2025-06",
            "min_avg_ym": "2025-06"
          },
          {
            "id": 4,
            "name": "Cangio",
            "champs": 12,
            "gold": 1,
            "silver": 2,
            "bronze": 6,
            "games": 362,
            "wins": 157,
            "solo_wins": 26,
            "misses": 0,
            "max_pt": 52,
            "min_avg": 2.95,
            "max_win": 18,
            "max_solo_win": 8,
            "max_win_streak": 6,
            "max_solo_win_streak": 2,
            "dist": [
              1,
              24,
              121,
              143,
              56,
              17
            ],
            "max_no_x_streak": 362,
            "current_no_x_streak": 362,
            "max_x_streak": 0,
            "best_month_ym": "2025-11",
            "min_avg_ym": "2025-11"
          },
          {
            "id": 5,
            "name": "pW01",
            "champs": 12,
            "gold": 0,
            "silver": 1,
            "bronze": 3,
            "games": 361,
            "wins": 139,
            "solo_wins": 19,
            "misses": 2,
            "max_pt": 52,
            "min_avg": 3.06,
            "max_win": 19,
            "max_solo_win": 6,
            "max_win_streak": 5,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              18,
              108,
              140,
              71,
              22
            ],
            "max_no_x_streak": 198,
            "current_no_x_streak": 54,
            "max_x_streak": 1,
            "best_month_ym": "2025-02",
            "min_avg_ym": "2025-02"
          }
        ]
      },
      "2024": {
        "label": "Season 2024 (12 completed)",
        "players": [
          {
            "id": 1,
            "name": "Cea",
            "champs": 12,
            "gold": 8,
            "silver": 3,
            "bronze": 1,
            "games": 366,
            "wins": 195,
            "solo_wins": 33,
            "misses": 0,
            "max_pt": 55,
            "min_avg": 2.84,
            "max_win": 19,
            "max_solo_win": 6,
            "max_win_streak": 7,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              32,
              149,
              134,
              43,
              8
            ],
            "max_no_x_streak": 366,
            "current_no_x_streak": 366,
            "max_x_streak": 0,
            "best_month_ym": "2024-11",
            "min_avg_ym": "2024-11"
          },
          {
            "id": 2,
            "name": "Linda",
            "champs": 12,
            "gold": 2,
            "silver": 3,
            "bronze": 4,
            "games": 365,
            "wins": 152,
            "solo_wins": 31,
            "misses": 1,
            "max_pt": 53,
            "min_avg": 2.96,
            "max_win": 17,
            "max_solo_win": 5,
            "max_win_streak": 6,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              23,
              121,
              142,
              60,
              18
            ],
            "max_no_x_streak": 240,
            "current_no_x_streak": 95,
            "max_x_streak": 1,
            "best_month_ym": "2024-10",
            "min_avg_ym": "2024-10"
          },
          {
            "id": 3,
            "name": "Fausto",
            "champs": 12,
            "gold": 1,
            "silver": 2,
            "bronze": 2,
            "games": 366,
            "wins": 149,
            "solo_wins": 28,
            "misses": 4,
            "max_pt": 54,
            "min_avg": 2.87,
            "max_win": 20,
            "max_solo_win": 6,
            "max_win_streak": 7,
            "max_solo_win_streak": 3,
            "dist": [
              0,
              25,
              118,
              138,
              61,
              20
            ],
            "max_no_x_streak": 155,
            "current_no_x_streak": 60,
            "max_x_streak": 1,
            "best_month_ym": "2024-06",
            "min_avg_ym": "2024-06"
          },
          {
            "id": 4,
            "name": "Cangio",
            "champs": 12,
            "gold": 2,
            "silver": 2,
            "bronze": 4,
            "games": 360,
            "wins": 148,
            "solo_wins": 24,
            "misses": 1,
            "max_pt": 51,
            "min_avg": 2.94,
            "max_win": 17,
            "max_solo_win": 6,
            "max_win_streak": 6,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              21,
              118,
              144,
              57,
              19
            ],
            "max_no_x_streak": 280,
            "current_no_x_streak": 110,
            "max_x_streak": 1,
            "best_month_ym": "2024-08",
            "min_avg_ym": "2024-09"
          },
          {
            "id": 5,
            "name": "pW01",
            "champs": 12,
            "gold": 0,
            "silver": 1,
            "bronze": 1,
            "games": 358,
            "wins": 135,
            "solo_wins": 18,
            "misses": 2,
            "max_pt": 50,
            "min_avg": 3.09,
            "max_win": 16,
            "max_solo_win": 5,
            "max_win_streak": 5,
            "max_solo_win_streak": 2,
            "dist": [
              0,
              16,
              105,
              141,
              71,
              23
            ],
            "max_no_x_streak": 190,
            "current_no_x_streak": 48,
            "max_x_streak": 1,
            "best_month_ym": "2024-05",
            "min_avg_ym": "2024-05"
          }
        ]
      }
    },
    "albo_doro": {
      "2026": [
        {
          "ym": "2026-11",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2026-10",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Fausto"
            },
            {
              "pos": 2,
              "name": "Cangio"
            },
            {
              "pos": 3,
              "name": "pW01"
            }
          ]
        },
        {
          "ym": "2026-09",
          "tie_note": "Tie for 1st place → 2 golds, silver skipped",
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 1,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Fausto"
            }
          ]
        },
        {
          "ym": "2026-08",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cangio"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Cea"
            }
          ]
        },
        {
          "ym": "2026-07",
          "tie_note": "Tie for 3rd place → 2 bronzes",
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Cangio"
            },
            {
              "pos": 3,
              "name": "pW01"
            }
          ]
        },
        {
          "ym": "2026-06",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Fausto"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2026-05",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cangio"
            },
            {
              "pos": 2,
              "name": "pW01"
            },
            {
              "pos": 3,
              "name": "Linda"
            }
          ]
        },
        {
          "ym": "2026-04",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "pW01"
            },
            {
              "pos": 3,
              "name": "Fausto"
            }
          ]
        },
        {
          "ym": "2026-03",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Emma"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2026-02",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Fausto"
            },
            {
              "pos": 2,
              "name": "Cea"
            },
            {
              "pos": 3,
              "name": "Puga"
            }
          ]
        },
        {
          "ym": "2026-01",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Linda"
            },
            {
              "pos": 2,
              "name": "Cangio"
            },
            {
              "pos": 3,
              "name": "Fausto"
            }
          ]
        }
      ],
      "2025": [
        {
          "ym": "2025-12",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Cangio"
            },
            {
              "pos": 3,
              "name": "Linda"
            }
          ]
        },
        {
          "ym": "2025-11",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cangio"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "pW01"
            }
          ]
        },
        {
          "ym": "2025-10",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Fausto"
            },
            {
              "pos": 2,
              "name": "Cea"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2025-09",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Fausto"
            }
          ]
        },
        {
          "ym": "2025-08",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Linda"
            },
            {
              "pos": 2,
              "name": "Cea"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2025-07",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Fausto"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2025-06",
          "tie_note": "Tie for 2nd place → 2 silvers, bronze skipped",
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Fausto"
            },
            {
              "pos": 2,
              "name": "Linda"
            }
          ]
        },
        {
          "ym": "2025-05",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Cangio"
            },
            {
              "pos": 3,
              "name": "pW01"
            }
          ]
        },
        {
          "ym": "2025-04",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Linda"
            },
            {
              "pos": 2,
              "name": "Cea"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2025-03",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "pW01"
            }
          ]
        },
        {
          "ym": "2025-02",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Fausto"
            },
            {
              "pos": 2,
              "name": "pW01"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2025-01",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        }
      ],
      "2024": [
        {
          "ym": "2024-12",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Fausto"
            }
          ]
        },
        {
          "ym": "2024-11",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Cangio"
            },
            {
              "pos": 3,
              "name": "Linda"
            }
          ]
        },
        {
          "ym": "2024-10",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Linda"
            },
            {
              "pos": 2,
              "name": "Cea"
            },
            {
              "pos": 3,
              "name": "pW01"
            }
          ]
        },
        {
          "ym": "2024-09",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Fausto"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2024-08",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cangio"
            },
            {
              "pos": 2,
              "name": "Cea"
            },
            {
              "pos": 3,
              "name": "Linda"
            }
          ]
        },
        {
          "ym": "2024-07",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2024-06",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Fausto"
            },
            {
              "pos": 2,
              "name": "Cea"
            },
            {
              "pos": 3,
              "name": "Linda"
            }
          ]
        },
        {
          "ym": "2024-05",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "pW01"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        },
        {
          "ym": "2024-04",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Cangio"
            },
            {
              "pos": 3,
              "name": "Fausto"
            }
          ]
        },
        {
          "ym": "2024-03",
          "tie_note": "Tie for 1st place → 2 golds, silver skipped",
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 1,
              "name": "Cangio"
            },
            {
              "pos": 3,
              "name": "Linda"
            }
          ]
        },
        {
          "ym": "2024-02",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Linda"
            },
            {
              "pos": 2,
              "name": "Fausto"
            },
            {
              "pos": 3,
              "name": "Cea"
            }
          ]
        },
        {
          "ym": "2024-01",
          "tie_note": null,
          "podium": [
            {
              "pos": 1,
              "name": "Cea"
            },
            {
              "pos": 2,
              "name": "Linda"
            },
            {
              "pos": 3,
              "name": "Cangio"
            }
          ]
        }
      ]
    }
  };

  const state = {
    period: 'all',
    alboYear: '2026',              // Independent filter for Hall of Champions (max 12 months)
    activeTab: 'general',          // general | records
    veteransOnlyHighlight: true,   // Exclude players with < 5 completed championships from records & highlights
    medalSort: { key: 'olympic', dir: 'desc' },
    tableSort: { key: 'win_pct', dir: 'desc' },
    bound: false,
    currentData: null,
    cache: {},                     // Period cache to avoid redundant fetches during the session
  };

  // ---------- Utilities ----------
  function esc(value) {
    if (typeof window.escapeHtml === 'function') {
      return window.escapeHtml(value);
    }
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function getExcludedCurrentMonth() {
    if (window.GWORDLE_CONFIG?.currentMonth) {
      return window.GWORDLE_CONFIG.currentMonth;
    }
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
  }

  function fmtPct(v, decimals = 2) {
    return Number.isFinite(v) ? `${v.toFixed(decimals)}%` : '—';
  }

  function fmtNum(v, decimals = 0) {
    if (!Number.isFinite(v)) return '—';
    return decimals > 0 ? v.toFixed(decimals) : String(Math.round(v));
  }

  function formatYmLabel(ym) {
    const parts = String(ym || '').split('-');
    if (parts.length !== 2) return esc(ym);
    const monthIdx = Number(parts[1]) - 1;
    const monthName = MONTHS_EN[monthIdx] || parts[1];
    return `${esc(monthName)} ${esc(parts[0])}`;
  }

  function notifyError(title, message, type = 'error') {
    if (typeof window.showAppModal === 'function') {
      window.showAppModal(title, message, type);
    } else {
      console.error(title, message);
    }
  }

  // Derives points and historical averages consistent with Championship::getData()
  function enrichPlayer(raw) {
    const games = raw.games || 0;
    const wins = raw.wins || 0;
    const soloWins = raw.solo_wins || 0;
    const tiedWins = Math.max(0, wins - soloWins);
    const misses = raw.misses || 0;
    const solved = Math.max(0, games - misses);
    const nonWinSolved = Math.max(0, solved - wins);
    const dist = Array.isArray(raw.dist) && raw.dist.length === 6 ? raw.dist : [0, 0, 0, 0, 0, 0];

    // Daily scoring: +3 solo win | +2 tied win | +1 played | -1 X
    const ptsTotal = raw.pts_total ?? (soloWins * 3 + tiedWins * 2 + nonWinSolved * 1 - misses);
    const ptsPerGame = games > 0 ? ptsTotal / games : null;

    // Historical average (X counts as 8, same as Championship::getData())
    const avgAll = Number.isFinite(raw.avg_all)
      ? raw.avg_all
      : (games > 0 ? (dist.reduce((acc, cnt, idx) => acc + cnt * (idx + 1), 0) + misses * 8) / games : null);

    const totalMedals = raw.gold + raw.silver + raw.bronze;
    const podiumPct = raw.champs > 0 ? (totalMedals / raw.champs) * 100 : 0;

    const champsAllTime = Number.isFinite(raw.champs_all_time) ? raw.champs_all_time : raw.champs;
    const isVeteran = typeof raw.is_veteran === 'boolean'
      ? raw.is_veteran
      : champsAllTime >= VETERAN_MIN_CHAMPS;

    return {
      ...raw,
      total_medals: totalMedals,
      podium_pct: podiumPct,
      pts_total: ptsTotal,
      pts_per_game: ptsPerGame,
      avg_all: avgAll,
      win_pct: games > 0 ? (wins / games) * 100 : 0,
      solo_win_pct: games > 0 ? (soloWins / games) * 100 : 0,
      miss_pct: games > 0 ? (misses / games) * 100 : 0,
      champs_all_time: champsAllTime,
      is_veteran: isVeteran,
    };
  }

  // ---------- Data Layer (ready for CodeIgniter 4 endpoint) ----------
  async function fetchStatsData(period) {
    if (USE_LIVE_API) {
      const baseUrl = (window.GWORDLE_CONFIG?.siteUrl || '').replace(/\/+$/, '');
      const res = await fetch(`${baseUrl}/stats/data/${encodeURIComponent(period)}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const payload = await res.json();
      return {
        ...payload,
        is_mock: false,
        players: (payload.players || []).map(enrichPlayer),
      };
    }

    const excludedYm = getExcludedCurrentMonth();
    const bucket = MOCK_STATS_DATA.periods[period] || MOCK_STATS_DATA.periods.all;
    return {
      meta: {
        ...MOCK_STATS_DATA.meta,
        current_ym_excluded: excludedYm,
      },
      label: bucket.label,
      is_mock: true,
      players: bucket.players.map(enrichPlayer),
      albo_by_year: MOCK_STATS_DATA.albo_doro,
    };
  }

  // ---------- Olympic Ranking with 1-1-3 Tie Rule ----------
  function computeOlympicRanks(players) {
    const sorted = [...players].sort((a, b) => {
      if (b.gold !== a.gold) return b.gold - a.gold;
      if (b.silver !== a.silver) return b.silver - a.silver;
      if (b.bronze !== a.bronze) return b.bronze - a.bronze;
      if (b.champs !== a.champs) return b.champs - a.champs;
      return a.id - b.id;
    });

    let prevSig = null;
    let currentRank = 0;
    return sorted.map((p, idx) => {
      const sig = `${p.gold}-${p.silver}-${p.bronze}`;
      if (sig !== prevSig) {
        currentRank = idx + 1;
        prevSig = sig;
      }
      return { ...p, olympic_rank: currentRank };
    });
  }

  function getVisiblePlayers(players) {
    const list = players || [];
    if (!state.veteransOnlyHighlight) return list;
    const veterans = list.filter((p) => p.is_veteran);
    // Fallback: a inizio anno (< 5 mesi conclusi nella stagione) evita tabelle vuote
    return veterans.length > 0 ? veterans : list;
  }

  function computeExtremes(players, key, better = 'high') {
    /*const pool = state.veteransOnlyHighlight
      ? players.filter((p) => p.is_veteran)
      : players;*/

    const pool = getVisiblePlayers(players);

    const vals = pool
      .map((p) => p[key])
      .filter((v) => Number.isFinite(v));

    if (vals.length < 2) return { best: null, worst: null };

    const max = Math.max(...vals);
    const min = Math.min(...vals);
    if (Math.abs(max - min) < 1e-9) return { best: null, worst: null };

    return better === 'high'
      ? { best: max, worst: min }
      : { best: min, worst: max };
  }

  function cellHighlightClass(value, extremes, isEligible) {
    if (!isEligible || !Number.isFinite(value) || extremes.best === null) return '';
    if (Math.abs(value - extremes.best) < 1e-9) return 'is-best';
    if (Math.abs(value - extremes.worst) < 1e-9) return 'is-worst';
    return '';
  }

  // ---------- Render: Olympic Medal Table ----------
  function renderMedals(players) {
    const tbody = document.querySelector('[data-stats-medals-body]');
    if (!tbody) return;

    const visible = getVisiblePlayers(players);
    const ranked = computeOlympicRanks(visible);
    const { key, dir } = state.medalSort;

    const displayList = [...ranked].sort((a, b) => {
      if (key === 'olympic') {
        if (a.olympic_rank !== b.olympic_rank) {
          return dir === 'desc' ? a.olympic_rank - b.olympic_rank : b.olympic_rank - a.olympic_rank;
        }
        return b.champs - a.champs || a.name.localeCompare(b.name, 'en');
      }
      if (key === 'name') {
        return dir === 'asc'
          ? a.name.localeCompare(b.name, 'en')
          : b.name.localeCompare(a.name, 'en');
      }
      const av = a[key] ?? 0;
      const bv = b[key] ?? 0;
      if (av !== bv) return dir === 'desc' ? bv - av : av - bv;
      return a.olympic_rank - b.olympic_rank;
    });

    document.querySelectorAll('[data-medal-sort]').forEach((btn) => {
      const k = btn.dataset.medalSort;
      const active = k === key;
      btn.classList.toggle('is-active', active);
      const arrow = btn.querySelector('.stats-sort-arrow');
      if (arrow) {
        arrow.textContent = !active ? '↕' : (dir === 'desc' ? '↓' : '↑');
      }
    });

    tbody.innerHTML = displayList.map((p) => {
      const rankClass = p.olympic_rank <= 3 ? `stats-rank-badge--${p.olympic_rank}` : '';
      const guestClass = !p.is_veteran ? 'is-guest' : '';
      const guestTag = !p.is_veteran
        ? `<span class="stats-guest-tag" title="Fewer than ${VETERAN_MIN_CHAMPS} completed championship sall-time (${p.champs_all_time})">&lt;${VETERAN_MIN_CHAMPS}</span>`
        : '';

      return `
        <tr class="${guestClass}">
          <td class="col-sticky">
            <span class="stats-player-cell">
              <span class="stats-rank-badge ${rankClass}">${p.olympic_rank}</span>
              <span>${esc(p.name)}</span>
              ${guestTag}
            </span>
          </td>
          <td>${p.champs}</td>
          <td class="${p.gold === 0 ? 'col-zero' : ''}">${p.gold}</td>
          <td class="${p.silver === 0 ? 'col-zero' : ''}">${p.silver}</td>
          <td class="${p.bronze === 0 ? 'col-zero' : ''}">${p.bronze}</td>
          <td class="col-tot">${p.total_medals}</td>
          <td>${fmtPct(p.podium_pct, 1)}</td>
        </tr>
      `;
    }).join('');
  }

  // ---------- Render: Hall of Fame & Records ----------
  function renderHallOfFame(players) {
    const grid = document.querySelector('[data-stats-hof-grid]');
    if (!grid) return;

    const pool = getVisiblePlayers(players);
    /*
    const pool = state.veteransOnlyHighlight
      ? players.filter((p) => p.is_veteran)
      : players;*/

    const pickRecord = (key, mode, unit, formatter, label, subBuilder, styleClass = '') => {
      const valid = pool.filter((p) => Number.isFinite(p[key]));
      if (valid.length === 0) return '';
      const target = mode === 'high'
        ? Math.max(...valid.map((p) => p[key]))
        : Math.min(...valid.map((p) => p[key]));
      const holders = valid.filter((p) => Math.abs(p[key] - target) < 1e-9);
      const names = holders.map((p) => esc(p.name)).join(', ');
      const subHtml = subBuilder ? subBuilder(holders) : '';

      return `
        <article class="stats-hof-card ${styleClass}">
          <span class="stats-hof-label">${esc(label)}</span>
          <div class="stats-hof-value">${formatter(target)}<span class="stats-hof-unit">${esc(unit)}</span></div>
          <div class="stats-hof-holders">${names}</div>
          ${subHtml ? `<div class="stats-hof-sub">${subHtml}</div>` : ''}
        </article>
      `;
    };

    const cards = [
      pickRecord('max_pt', 'high', 'pt', (v) => fmtNum(v), 'Best Month Points',
        (hs) => hs.length === 1 ? `Month: ${esc(hs[0].best_month_ym)}` : `${hs.length} players tied`,
        'stats-hof-card--gold'),
      pickRecord('min_avg', 'low', 'avg', (v) => fmtNum(v, 2), 'Best Month Avg',
        (hs) => hs.length === 1 ? `Month: ${esc(hs[0].min_avg_ym)}` : `${hs.length} players tied`,
        'stats-hof-card--gold'),
      pickRecord('win_pct', 'high', '', (v) => fmtPct(v, 2), 'Best Win %',
        (hs) => `${hs[0].wins} / ${hs[0].games} games`,
        'stats-hof-card--green'),
      pickRecord('max_solo_win', 'high', 'win+', (v) => fmtNum(v), 'Max Solo Wins / Mo',
        (hs) => hs.length === 1 ? 'Solo daily wins' : `${hs.length} players tied`,
        'stats-hof-card--yellow'),
      pickRecord('max_win_streak', 'high', 'days', (v) => fmtNum(v), 'Longest Win Streak',
        (hs) => hs.length > 1 ? `${hs.length} players tied` : 'Consecutive wins'),
      pickRecord('max_no_x_streak', 'high', 'days', (v) => fmtNum(v), 'Longest No-X Streak',
        (hs) => hs[0].current_no_x_streak === hs[0].max_no_x_streak
          ? '<i class="fa-solid fa-fire" aria-hidden="true"></i> Active streak'
          : `Current: ${hs[0].current_no_x_streak} days`,
        'stats-hof-card--orange'),
    ];

    grid.innerHTML = cards.join('');
  }

  // ---------- Historical Table Columns (2 tabs) ----------
  const COLUMNS = {
    general: [
      { key: 'games', label: '#games', tip: 'Games played', better: 'high', fmt: (p) => fmtNum(p.games) },
      { key: 'pts_total', label: 'Pts', tip: 'Total points (+3/+2/+1/−1)', better: 'high', fmt: (p) => fmtNum(p.pts_total) },
      { key: 'pts_per_game', label: 'Pts/G', tip: 'Average points per game', better: 'high', fmt: (p) => fmtNum(p.pts_per_game, 2) },
      { key: 'avg_all', label: 'Avg', tip: 'Historical average tries (X = 8)', better: 'low', fmt: (p) => fmtNum(p.avg_all, 2) },
      { key: 'wins', label: '#win', tip: 'Total daily wins', better: 'high', fmt: (p) => fmtNum(p.wins) },
      { key: 'win_pct', label: '%win', tip: 'Daily win percentage', better: 'high', fmt: (p) => fmtPct(p.win_pct) },
      { key: 'solo_wins', label: '#win+', tip: 'Single-winner days', better: 'high', fmt: (p) => fmtNum(p.solo_wins) },
      { key: 'solo_win_pct', label: '%win+', tip: 'Solo win percentage', better: 'high', fmt: (p) => fmtPct(p.solo_win_pct) },
      { key: 'misses', label: '#miss', tip: 'Not solved (X)', better: 'low', fmt: (p) => fmtNum(p.misses) },
      { key: 'miss_pct', label: '%miss', tip: 'Miss percentage', better: 'low', fmt: (p) => fmtPct(p.miss_pct) },
    ],
    records: [
      { key: 'max_pt', label: 'max pt', tip: 'Highest points in a single month', better: 'high', fmt: (p) => fmtNum(p.max_pt) },
      { key: 'min_avg', label: 'min avg', tip: 'Lowest average tries in a month', better: 'low', fmt: (p) => fmtNum(p.min_avg, 2) },
      { key: 'max_win', label: 'max win', tip: 'Most daily wins in a single month', better: 'high', fmt: (p) => fmtNum(p.max_win) },
      { key: 'max_solo_win', label: 'max win+', tip: 'Most solo wins in a single month', better: 'high', fmt: (p) => fmtNum(p.max_solo_win) },
      { key: 'max_win_streak', label: 'win streak', tip: 'Longest consecutive daily win streak', better: 'high', fmt: (p) => fmtNum(p.max_win_streak) },
      { key: 'max_solo_win_streak', label: 'win+ streak', tip: 'Longest consecutive solo win streak', better: 'high', fmt: (p) => fmtNum(p.max_solo_win_streak) },
      { key: 'max_no_x_streak', label: 'no X streak', tip: 'Longest streak without X', better: 'high', fmt: (p) => p.current_no_x_streak === p.max_no_x_streak ? `${p.max_no_x_streak}<i class="fa-solid fa-fire stats-live-streak" title="Active streak" aria-label="Active streak"></i>` : `${p.max_no_x_streak}` },
      //{ key: 'max_x_streak',        label: 'max X streak', tip: 'Longest consecutive X streak',         better: 'low',  fmt: (p) => fmtNum(p.max_x_streak) },
    ],
  };

  // ---------- Render: Historical Statistics Table ----------
  function renderHistoricalTable(players) {
    const thead = document.querySelector('[data-stats-table-head]');
    const tbody = document.querySelector('[data-stats-table-body]');
    if (!thead || !tbody) return;

    const visible = getVisiblePlayers(players);
    const cols = COLUMNS[state.activeTab] || COLUMNS.general;

    if (state.tableSort.key !== 'name' && !cols.some((c) => c.key === state.tableSort.key)) {
      const fallback = cols[0];
      state.tableSort = {
        key: fallback ? fallback.key : 'name',
        dir: fallback && fallback.better === 'low' ? 'asc' : 'desc',
      };
    }

    const extremesMap = {};
    cols.forEach((c) => {
      if (c.better) extremesMap[c.key] = computeExtremes(visible, c.key, c.better);
    });

    const nameActive = state.tableSort.key === 'name';
    const nameArrow = !nameActive ? '↕' : (state.tableSort.dir === 'desc' ? '↓' : '↑');

    const headerCells = cols.map((c) => {
      const active = state.tableSort.key === c.key;
      const arrow = !active ? '↕' : (state.tableSort.dir === 'desc' ? '↓' : '↑');
      return `
        <th title="${esc(c.tip)}">
          <button type="button" class="stats-th-btn ${active ? 'is-active' : ''}" data-table-sort="${c.key}" data-better="${c.better || 'high'}">
            <span>${esc(c.label)}</span>
            <span class="stats-sort-arrow">${arrow}</span>
          </button>
        </th>
      `;
    }).join('');

    thead.innerHTML = `
      <tr>
        <th class="col-sticky">
          <button type="button" class="stats-th-btn ${nameActive ? 'is-active' : ''}" data-table-sort="name">
            <span>Player</span>
            <span class="stats-sort-arrow">${nameArrow}</span>
          </button>
        </th>
        ${headerCells}
      </tr>
    `;

    const { key, dir } = state.tableSort;
    const sorted = [...visible].sort((a, b) => {
      if (key === 'name') {
        return dir === 'asc'
          ? a.name.localeCompare(b.name, 'en')
          : b.name.localeCompare(a.name, 'en');
      }
      const av = Number.isFinite(a[key]) ? a[key] : -Infinity;
      const bv = Number.isFinite(b[key]) ? b[key] : -Infinity;
      if (Math.abs(av - bv) > 1e-9) return dir === 'desc' ? bv - av : av - bv;
      return a.name.localeCompare(b.name, 'en');
    });

    tbody.innerHTML = sorted.map((p) => {
      const eligible = state.veteransOnlyHighlight ? p.is_veteran : true;
      const guestClass = !p.is_veteran ? 'is-guest' : '';
      const guestTag = !p.is_veteran
        ? `<span class="stats-guest-tag" title="Fewer than ${VETERAN_MIN_CHAMPS} completed championships all-time (${p.champs_all_time})">&lt;${VETERAN_MIN_CHAMPS}</span>`
        : '';

      const cells = cols.map((c) => {
        const cls = c.better ? cellHighlightClass(p[c.key], extremesMap[c.key], eligible) : '';
        return `<td class="${cls}">${c.fmt(p)}</td>`;
      }).join('');

      return `
        <tr class="${guestClass}">
          <td class="col-sticky">
            <span class="stats-player-cell">${esc(p.name)} ${guestTag}</span>
          </td>
          ${cells}
        </tr>
      `;
    }).join('');
  }

  // ---------- Render: Hall of Champions (filtered by year, max 12 months) ----------
  function renderAlboDoro(alboByYear, meta) {
    const grid = document.querySelector('[data-stats-albo-grid]');
    const yearSelect = document.querySelector('[data-stats-albo-year]');
    const subtitle = document.querySelector('[data-stats-albo-subtitle]');
    if (!grid || !alboByYear) return;

    const availableYears = Object.keys(alboByYear).sort((a, b) => Number(b) - Number(a));
    if (availableYears.length === 0) {
      grid.innerHTML = '<div class="stats-empty-note">No completed championships available.</div>';
      return;
    }

    if (!availableYears.includes(state.alboYear)) {
      state.alboYear = availableYears[0];
    }

    if (yearSelect) {
      const currentOpts = Array.from(yearSelect.options).map((o) => o.value).join(',');
      const nextOpts = availableYears.join(',');
      if (currentOpts !== nextOpts) {
        yearSelect.innerHTML = availableYears
          .map((y) => `<option value="${esc(y)}">${esc(y)}</option>`)
          .join('');
      }
      yearSelect.value = state.alboYear;
    }

    const list = alboByYear[state.alboYear] || [];

    if (subtitle) {
      const exclYm = meta?.current_ym_excluded || getExcludedCurrentMonth();
      const exclNote = exclYm.startsWith(state.alboYear)
        ? ` · excluding ${exclYm} (in progress)`
        : '';
      subtitle.textContent = `Year ${state.alboYear} · ${list.length} completed${exclNote} · Click a month to open its ranking`;
    }

    if (list.length === 0) {
      grid.innerHTML = '<div class="stats-empty-note">No completed championships for the selected year.</div>';
      return;
    }

    const rankLabels = { 1: '1st', 2: '2nd', 3: '3rd' };

    grid.innerHTML = list.map((m) => {
      const entries = m.podium.map((entry) => {
        const pos = entry.pos;
        const posLabel = rankLabels[pos] || `${pos}th`;
        return `<span class="stats-albo-entry"><i class="fa-solid fa-medal albo-medal albo-medal--${pos}" title="${posLabel} place" aria-label="${posLabel} place"></i> ${esc(entry.name)}</span>`;
      }).join('');

      const tieChip = m.tie_note
        ? `<span class="stats-tie-tag" title="${esc(m.tie_note)}">tie</span>`
        : '';

      return `
        <button type="button" class="stats-albo-card" data-open-ym="${esc(m.ym)}" title="Open ranking for ${esc(m.ym)}${m.tie_note ? ' — ' + esc(m.tie_note) : ''}">
          <div class="stats-albo-head">
            <span class="stats-albo-ym">${formatYmLabel(m.ym)}<span class="stats-albo-ym-code">(${esc(m.ym)})</span></span>
            ${tieChip}
          </div>
          <div class="stats-albo-podium">${entries}</div>
        </button>
      `;
    }).join('');
  }

  // ---------- Global Render ----------
  function renderAll() {
    const data = state.currentData;
    if (!data) return;

    const excludedYm = data.meta?.current_ym_excluded || getExcludedCurrentMonth();

    const periodBadge = document.querySelector('[data-stats-period-label]');
    if (periodBadge) periodBadge.textContent = data.label;

    const mockChip = document.querySelector('[data-stats-mock-chip]');
    if (mockChip) {
      mockChip.hidden = data.is_mock === false;
    }

    const exclChip = document.querySelector('[data-stats-excluded-chip]');
    if (exclChip) {
      exclChip.title = `Current month (${excludedYm}) is excluded from medal counts and completed championships`;
    }

    document.querySelectorAll('[data-stats-tab]').forEach((btn) => {
      const active = btn.dataset.statsTab === state.activeTab;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', String(active));
    });

    renderMedals(data.players);
    renderHallOfFame(data.players);
    renderHistoricalTable(data.players);
    renderAlboDoro(data.albo_by_year, data.meta);
  }

  async function refreshData(forceRefresh = false) {
    try {
      if (!forceRefresh && state.cache[state.period]) {
        state.currentData = state.cache[state.period];
      } else {
        const data = await fetchStatsData(state.period);
        state.cache[state.period] = data;
        state.currentData = data;
      }
      renderAll();
    } catch (err) {
      console.error('Error loading statistics:', err);
      notifyError('Error', 'Unable to load statistics data.', 'error');
    }
  }

  // ---------- Event Delegation (idempotent for SPA) ----------
  function bindEvents(root) {
    if (state.bound) return;
    state.bound = true;

    root.addEventListener('change', (e) => {
      const periodSelect = e.target.closest('[data-stats-period]');
      if (periodSelect) {
        state.period = periodSelect.value;
        // Sync Hall of Champions year when selecting a specific season
        if (state.period !== 'all') {
          state.alboYear = state.period;
        }
        refreshData();
        return;
      }

      const alboYearSelect = e.target.closest('[data-stats-albo-year]');
      if (alboYearSelect) {
        state.alboYear = alboYearSelect.value;
        renderAlboDoro(state.currentData?.albo_by_year, state.currentData?.meta);
        return;
      }

      const vetToggle = e.target.closest('[data-stats-veterans-only]');
      if (vetToggle) {
        state.veteransOnlyHighlight = vetToggle.checked;
        renderAll();
      }
    });

    root.addEventListener('click', (e) => {
      const tabBtn = e.target.closest('[data-stats-tab]');
      if (tabBtn) {
        state.activeTab = tabBtn.dataset.statsTab;
        renderHistoricalTable(state.currentData?.players || []);
        document.querySelectorAll('[data-stats-tab]').forEach((b) => {
          const active = b === tabBtn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', String(active));
        });
        return;
      }

      const medalSortBtn = e.target.closest('[data-medal-sort]');
      if (medalSortBtn) {
        const key = medalSortBtn.dataset.medalSort;
        if (state.medalSort.key === key) {
          state.medalSort.dir = state.medalSort.dir === 'desc' ? 'asc' : 'desc';
        } else {
          state.medalSort = { key, dir: key === 'name' ? 'asc' : 'desc' };
        }
        renderMedals(state.currentData?.players || []);
        return;
      }

      const tableSortBtn = e.target.closest('[data-table-sort]');
      if (tableSortBtn) {
        const key = tableSortBtn.dataset.tableSort;
        const better = tableSortBtn.dataset.better || 'high';
        if (state.tableSort.key === key) {
          state.tableSort.dir = state.tableSort.dir === 'desc' ? 'asc' : 'desc';
        } else {
          state.tableSort = { key, dir: key === 'name' || better === 'low' ? 'asc' : 'desc' };
        }
        renderHistoricalTable(state.currentData?.players || []);
        return;
      }

      // Click on a month in Hall of Champions -> open that month directly in Ranking view
      const alboBtn = e.target.closest('[data-open-ym]');
      if (alboBtn) {
        const ym = alboBtn.dataset.openYm;
        if (typeof window.openChampionshipMonth === 'function') {
          window.openChampionshipMonth(ym);
        } else {
          notifyError('Hall of Champions', `Would open ranking for ${ym}.`, 'info');
        }
      }
    });
  }

  /**
   * Called by router('stats') in ui.js.
   * Loads data only the first time (or when forceRefresh === true).
   */
  async function initStatsView(forceRefresh = false) {
    const root = document.getElementById('view-stats');
    if (!root) return;
    bindEvents(root);
    if (!state.currentData || forceRefresh) {
      await refreshData(forceRefresh);
    }
  }

  window.initStatsView = initStatsView;
})();
