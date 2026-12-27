<?php

return [
    'page' => [
        'title' => 'Feed Inventory',
    ],
    'hero' => [
        'image_alt' => 'Chicken having dinner - feed tracking',
        'status' => [
            'days_ago_title' => ':days day since last feed purchase|:days days since last feed purchase',
            'days_ago_short' => '{0} Bought today|{1} Bought :days day ago|[2,*] Bought :days days ago',
            'days_ago_detail' => 'Last purchased on :date.',
            'none_yet_title' => 'No feed logged yet',
            'none_yet_short' => 'No feed yet',
            'none_yet_detail' => 'Start tracking your feed purchases below.',
        ],
    ],
    'form' => [
        'title' => 'Add New Feed',
        'subtitle' => 'Track your feed purchases to monitor costs and consumption',
        'fields' => [
            'brand' => 'Brand Name',
            'feed_type' => 'Feed Type',
            'quantity' => 'Quantity',
            'unit' => 'Unit',
            'total_cost' => 'Price ($)',
            'opened_date' => 'Opened Date',
            'batch_number' => 'Batch #',
        ],
        'placeholders' => [
            'brand' => 'e.g. Layer Pellets',
            'feed_type' => '-- Type --',
            'quantity' => '0.00',
            'unit' => '-- Unit --',
            'total_cost' => '0.00',
            'batch_number' => 'e.g. B-2026-04',
        ],
        'submit' => 'Add Feed',
    ],
    'records' => [
        'heading' => 'Feed Records',
        'empty_title' => 'No feed entries yet',
        'empty_description' => 'Start tracking your feed inventory above.',
        'filtered_empty_title' => 'No feed entries found',
        'filtered_empty_description' => 'No feed entries match the current page.',
        'pagination_aria_label' => 'Feed pagination',
        'columns' => [
            'brand' => 'Brand',
            'feed_type' => 'Type',
            'quantity' => 'Quantity',
            'total_cost' => 'Price',
            'opened_date' => 'Duration',
            'actions' => 'Actions',
        ],
        'sort_by' => 'Sort by :label',
    ],
    'status' => [
        'active' => 'Active',
        'days' => '{1} :count day|[2,*] :count days',
    ],
    'actions' => [
        'mark_depleted' => 'Mark depleted',
        'mark_depleted_aria' => 'Mark feed as depleted',
        'edit' => 'Edit',
        'edit_aria' => 'Edit feed entry',
        'delete_aria' => 'Delete feed entry',
        'save' => 'Save',
        'save_aria' => 'Save feed entry',
        'cancel' => 'Cancel',
        'cancel_aria' => 'Cancel editing',
    ],
    'delete_modal' => [
        'title' => 'Delete Feed Entry',
        'message' => 'Are you sure you want to delete the feed entry for :brand - :type, :quantity :unit (:amount)? This action cannot be undone.',
        'confirm' => 'Delete',
    ],
    'calculator' => [
        'title' => 'Feed Cost Analysis',
        'subtitle' => 'Analyze your feed spending efficiency',
        'loading_aria' => 'Loading feed cost analysis',
        'empty_title' => 'No Feed Periods Found',
        'empty_description' => 'Complete feed cycles in Feed Tracker to see cost analysis here.',
    ],
    'stats' => [
        'monthly_cost_per_bird' => 'Monthly Cost (per bird)',
        'total_purchased' => 'Total Feed Purchased',
        'depleted_cost' => 'Depleted Feed Cost',
        'feed_cycles' => 'Feed Cycles',
    ],
    'charts' => [
        'title' => 'Feed Cost Trends',
        'subtitle' => 'Monthly cost analysis',
        'mobile_aria' => 'Feed cost trends - mobile',
        'desktop_aria' => 'Feed cost trends - desktop',
        'datasets' => [
            'cost_per_bird' => 'Cost Per Bird/Month',
            'total_cost' => 'Total Cost',
            'avg_flock_size' => 'Avg Flock Size',
        ],
        'axes' => [
            'cost' => 'Cost ($)',
            'totals' => 'Total / Flock',
        ],
        'tooltips' => [
            'per_bird_suffix' => '/bird',
        ],
    ],
    'messages' => [
        'recorded' => 'Feed entry recorded.',
        'updated' => 'Feed entry updated.',
        'deleted' => 'Feed entry deleted.',
        'depleted' => 'Feed marked as depleted.',
    ],
    'types' => [
        'baby_chicks' => 'Baby chicks',
        'big_chicks' => 'Big chicks',
        'both' => 'Both',
    ],
];
