<?php

return [
    'page' => [
        'title' => 'Savings Analysis',
    ],
    'hero' => [
        'title' => 'Savings Calculator',
        'title_short' => 'Savings',
        'detail_short' => 'Compared to buying eggs',
        'detail' => 'See how much your flock is saving you compared to store-bought eggs.',
    ],
    'business_hero' => [
        'title' => 'Your profit',
        'title_short' => 'Profit',
        'detail_short' => 'What your eggs bring in',
        'detail' => 'See what you earn from your eggs after costs.',
    ],
    'preferences' => [
        'egg_price' => 'Egg Price ($)',
        'apply' => 'Apply',
    ],
    'goals' => [
        'hobby' => 'Hobby',
        'business' => 'Business',
    ],
    'periods' => [
        'month' => 'This Month',
        'year' => 'This Year',
        'custom' => 'Custom Period',
        'all' => 'All Time',
    ],
    'summary' => [
        'business_performance' => 'Business Performance',
        'financial_summary' => 'Financial Summary',
        'cards' => [
            'got' => [
                'title' => 'You Got',
                'label' => 'eggs without breaking them',
            ],
            'earned' => [
                'title' => 'You Earned',
                'label' => 'from egg sales',
            ],
            'saved' => [
                'title' => 'You Saved',
                'label' => 'vs buying organic eggs',
            ],
            'invested' => [
                'title' => 'You Invested',
                'label' => 'in chicken happiness',
            ],
            'net_profit' => [
                'title' => 'Net Profit',
                'positive' => 'business profit',
                'negative' => 'to break even',
            ],
            'net_savings' => [
                'title' => 'Net Savings',
                'positive' => 'of delicious egg value',
                'negative' => 'egg value to cover costs',
            ],
        ],
    ],
    'analysis' => [
        'profitability' => 'Profitability Analysis',
        'cost' => 'Cost Analysis',
        'metrics' => [
            'cost_per_egg' => 'total cost per egg',
            'profit_per_egg' => 'net profit per egg',
            'eggs_to_break_even' => 'eggs to cover all costs',
            'average_price' => 'average price per egg sold',
            'your_price' => 'your price: :price',
            'margin' => 'profit margin',
            'eggs_left' => 'eggs left to cover all costs',
            'eggs_after_costs' => 'eggs after covering all costs',
            'needed' => 'needed in all: :count',
            'covered_at' => 'costs covered at :count',
            'including_startup' => ' (incl. startup)',
            'unit_eggs' => 'eggs',
        ],
        'empty' => [
            'no_sales' => 'No sales in this period',
            'no_egg_production' => 'No egg production data available',
            'insufficient_break_even' => 'Insufficient data for break-even analysis',
        ],
    ],
    'monthly' => [
        'title' => 'Profit by month',
        'aria' => 'Earned, spent and net profit in each month',
        'earned' => 'Earned',
        'spent' => 'Spent',
        'profit' => 'Net profit',
    ],
    'costs' => [
        'title' => 'Where the money goes',
        'of_earned' => 'Share of what you earned',
        'of_spent' => 'Share of what you spent',
        'left' => 'Left as profit',
        'none' => 'No expenses in this period',
    ],
    'eggs' => [
        'title' => 'What happened to your eggs',
        'sold' => 'Sold',
        'given' => 'Given away',
        'left' => 'Eaten or not sold',
    ],
    'lifetime' => [
        'title' => 'Lifetime Impact',
        'cards' => [
            'gone' => [
                'title' => "You've Gone",
                'label' => 'days without buying eggs',
            ],
            'given' => [
                'title' => "You've Given",
                'label' => 'eggs for free (lifetime)',
            ],
            'eaten' => [
                'title' => "You've Eaten",
                'label' => 'omelettes (5 eggs each)',
            ],
            'saw' => [
                'title' => 'You Saw',
                'label' => 'hours of chicken comedy',
            ],
            'saved' => [
                'title' => 'You Saved',
                'label' => 'chickens from caged life',
            ],
            'raised' => [
                'title' => 'You Raised',
                'label' => 'flocks from baby chickens',
            ],
        ],
    ],
    'messages' => [
        'preferences_updated' => 'Savings preferences updated.',
    ],
];
