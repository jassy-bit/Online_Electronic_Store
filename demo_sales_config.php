<?php

const DEMO_SALES_PREFIX = 'ED-DEMO-26-';
const DEMO_SALES_START = '2026-09-01';
const DEMO_SALES_END = '2026-11-30';

function report_order_source(string $source): string
{
    return match ($source) {
        'demo' => " AND o.order_number LIKE '" . DEMO_SALES_PREFIX . "%'",
        'live' => " AND o.order_number NOT LIKE '" . DEMO_SALES_PREFIX . "%'",
        default => '',
    };
}

