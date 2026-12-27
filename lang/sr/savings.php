<?php

return [
    'page' => [
        'title' => 'Analiza uštede',
    ],
    'hero' => [
        'title' => 'Kalkulator uštede',
        'title_short' => 'Ušteda',
        'detail_short' => 'U poređenju sa kupovinom jaja',
        'detail' => 'Pogledajte koliko vam jato štedi u poređenju sa kupovnim jajima.',
    ],
    'business_hero' => [
        'title' => 'Vaša zarada',
        'title_short' => 'Zarada',
        'detail_short' => 'Koliko vam jaja donose',
        'detail' => 'Pogledajte koliko zarađujete od jaja kad se odbiju troškovi.',
    ],
    'preferences' => [
        'egg_price' => 'Cena jajeta (€)',
    ],
    'goals' => [
        'hobby' => 'Hobi',
        'business' => 'Posao',
    ],
    'periods' => [
        'month' => 'Ovaj mesec',
        'year' => 'Ova godina',
        'custom' => 'Prilagođeni period',
        'all' => 'Sve vreme',
    ],
    'summary' => [
        'business_performance' => 'Poslovni rezultat',
        'financial_summary' => 'Finansijski pregled',
        'cards' => [
            'got' => [
                'title' => 'Dobili ste',
                'label' => 'jaja bez lomljenja',
            ],
            'earned' => [
                'title' => 'Zaradili ste',
                'label' => 'od prodaje jaja',
            ],
            'saved' => [
                'title' => 'Uštedeli ste',
                'label' => 'u odnosu na kupovinu organskih jaja',
            ],
            'invested' => [
                'title' => 'Uložili ste',
                'label' => 'u kokošiju sreću',
            ],
            'net_profit' => [
                'title' => 'Neto profit',
                'positive' => 'poslovne zarade',
                'negative' => 'do tačke pokrića',
            ],
            'net_savings' => [
                'title' => 'Neto ušteda',
                'positive' => 'ukusne vrednosti jaja',
                'negative' => 'vrednosti jaja za pokriće troškova',
            ],
        ],
    ],
    'analysis' => [
        'profitability' => 'Analiza profitabilnosti',
        'cost' => 'Analiza troškova',
        'metrics' => [
            'cost_per_egg' => 'ukupan trošak po jajetu',
            'profit_per_egg' => 'neto profit po jajetu',
            'eggs_to_break_even' => 'jaja za pokriće svih troškova',
            'average_price' => 'prosečna cena prodatog jajeta',
            'your_price' => 'vaša cena: :price',
            'margin' => 'profitna marža',
            'eggs_left' => 'jaja do pokrića svih troškova',
            'eggs_after_costs' => 'jaja nakon pokrića svih troškova',
            'needed' => 'potrebno ukupno: :count',
            'covered_at' => 'troškovi pokriveni na :count',
            'including_startup' => ' (uklj. početna ulaganja)',
            'unit_eggs' => 'jaja',
        ],
        'empty' => [
            'no_sales' => 'Nema prodaje u ovom periodu',
            'no_egg_production' => 'Nema podataka o proizvodnji jaja',
            'insufficient_break_even' => 'Nema dovoljno podataka za analizu tačke pokrića',
        ],
    ],
    'monthly' => [
        'title' => 'Neto profit po mesecima',
        'aria' => 'Prihod, troškovi i neto profit za svaki mesec',
        'earned' => 'Prihod',
        'spent' => 'Troškovi',
        'profit' => 'Neto profit',
    ],
    'costs' => [
        'title' => 'Na šta odlazi novac',
        'of_earned' => 'Udeo u prihodu',
        'of_spent' => 'Udeo u troškovima',
        'left' => 'Ostaje kao profit',
        'none' => 'Nema troškova u ovom periodu',
    ],
    'eggs' => [
        'title' => 'Šta je bilo sa jajima',
        'sold' => 'Prodato',
        'given' => 'Poklonjeno',
        'left' => 'Pojedeno ili neprodato',
    ],
    'lifetime' => [
        'title' => 'Ukupan uticaj',
        'cards' => [
            'gone' => [
                'title' => 'Prošli ste',
                'label' => 'dana bez kupovine jaja',
            ],
            'given' => [
                'title' => 'Poklonili ste',
                'label' => 'jaja besplatno (ukupno)',
            ],
            'eaten' => [
                'title' => 'Pojeli ste',
                'label' => 'omleta (po 5 jaja)',
            ],
            'saw' => [
                'title' => 'Gledali ste',
                'label' => 'sati kokošije komedije',
            ],
            'saved' => [
                'title' => 'Spasili ste',
                'label' => 'kokošaka od života u kavezu',
            ],
            'raised' => [
                'title' => 'Odgajili ste',
                'label' => 'jata od pilića',
            ],
        ],
    ],
    'messages' => [
        'preferences_updated' => 'Podešavanja uštede su ažurirana.',
    ],
];
