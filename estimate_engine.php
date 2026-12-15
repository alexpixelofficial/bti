<?php
// estimate_engine.php - Движок расчета геодезических смет

function get_estimate_templates() {
    return [
        'global' => [
            'minstroy_k' => 1.25,
            'discount_k' => 0.609,
            'srzu_index_2026' => 22.23267669,
            'signatures' => [
                'composer' => 'Бухгалтер ООО «Техинвестсервис»',
                'checker' => 'Начальник ОКП филиала ПАО «Россети Волга» -«Ульяновские РС»',
                'defaults' => [
                    'pto_approver' => 'Г.М. Плиско',
                    'client_approver' => 'С.Я. Анисимович'
                ]
            ]
        ],
        'templates' => [
            'geo_1_unbuilt' => [
                'name' => 'I категория сложности, незастроенная территория',
                'field_base' => 10685, 'field_k' => 0.55,
                'cameral_a' => 755, 'cameral_b' => 1536,
                'comm_a' => 220, 'comm_b' => 341,
                'report_pct' => 19000,
                'srzu_a' => 1363, 'srzu_b' => 355,
            ],
            'geo_1_built' => [
                'name' => 'I категория сложности, застроенная территория',
                'field_base' => 22388, 'field_k' => 0.67,
                'cameral_a' => 1218, 'cameral_b' => 834,
                'comm_a' => 220, 'comm_b' => 341,
                'report_pct' => 19000,
                'srzu_a' => 1363, 'srzu_b' => 355,
            ],
            'geo_2_unbuilt' => [
                'name' => 'II категория сложности, незастроенная территория',
                'field_base' => 16890, 'field_k' => 0.55,
                'cameral_a' => 1392, 'cameral_b' => 3400,
                'comm_a' => 220, 'comm_b' => 341,
                'report_pct' => 19000,
                'srzu_a' => 1363, 'srzu_b' => 355,
            ],
            'geo_2_built' => [
                'name' => 'II категория сложности, застроенная территория',
                'field_base' => 32379, 'field_k' => 0.67,
                'cameral_a' => 2556, 'cameral_b' => 3505,
                'comm_a' => 220, 'comm_b' => 341,
                'report_pct' => 19000,
                'srzu_a' => 1363, 'srzu_b' => 355,
            ],
            'geo_3_unbuilt' => [
                'name' => 'III категория сложности, незастроенная территория',
                'field_base' => 38060, 'field_k' => 0.55,
                'cameral_a' => 2900, 'cameral_b' => 3161,
                'comm_a' => 220, 'comm_b' => 341,
                'report_pct' => 19000,
                'srzu_a' => 1363, 'srzu_b' => 355,
            ],
            'geo_3_built' => [
                'name' => 'III категория сложности, застроенная территория',
                'field_base' => 54785, 'field_k' => 0.67,
                'cameral_a' => 3544, 'cameral_b' => 6023,
                'comm_a' => 220, 'comm_b' => 341,
                'report_pct' => 19000,
                'srzu_a' => 1363, 'srzu_b' => 355,
            ],
        ]
    ];
}

if (!function_exists('calculate_estimate_data')) {
    function calculate_estimate_data($estimate_type, $area_ha, $agreement_cost = 21451) {
        $estimate_data = get_estimate_templates();
        $area_ha = floatval($area_ha);
        
        if (empty($estimate_type) || $area_ha <= 0) {
            return ['success' => false, 'error' => 'Неверные входные данные'];
        }
        
        $tpl = $estimate_data['templates'][$estimate_type] ?? null;
        $g = $estimate_data['global'];
        
        if (!$tpl) {
            return ['success' => false, 'error' => 'Шаблон не найден'];
        }
        
        $qty = $area_ha;
        $fieldK = $tpl['field_k'];
        $fieldBase = $tpl['field_base'];
        $fieldCost = round($fieldBase * $fieldK * $qty, 2);
        
        $camA = $tpl['cameral_a'];
        $camB = $tpl['cameral_b'];
        $camCost = round($camA + $camB * $qty, 2);
        
        $commA = $tpl['comm_a'];
        $commB = $tpl['comm_b'];
        $commCost = round($commA + $commB * $qty, 2);
        
        $camTotal = round($camCost + $commCost, 2);
        
        $dopBad = round($fieldCost * 0.29, 2);
        $dopTrans = round($fieldCost * 0.132, 2);
        $dopOrg = round($fieldCost * 0.307, 2);
        $dopTotal = round($dopBad + $dopTrans + $dopOrg, 2);
        
        $S = round($fieldCost + $camTotal + $dopTotal, 2);
        
        $reportPct = $tpl['report_pct'];
        $techCost = round($S / 100000 * $reportPct, 2);
        
        $otherTotal = round($agreement_cost + $techCost, 2);
        
        $totalIGDI = round($S + $otherTotal, 2);
        
        $minstroyCost = round($totalIGDI * $g['minstroy_k'], 2);
        
        $srzuA = round($tpl['srzu_a'] * 0.1, 2);
        $srzuB = round($tpl['srzu_b'] * 0.1, 2);
        $srzuSum = $srzuA + $srzuB;
        $srzu2026 = round($srzuSum * $g['srzu_index_2026'], 2);
        
        $total2026 = round($minstroyCost + $srzu2026, 2);
        $finalCost = round($total2026 * $g['discount_k'], 2);
        
        return [
            'success' => true,
            'final_cost' => $finalCost,
            'details' => [
                'field_cost' => $fieldCost,
                'cam_total' => $camTotal,
                'dop_total' => $dopTotal,
                'other_total' => $otherTotal,
                'total_igdi' => $totalIGDI,
                'minstroy_cost' => $minstroyCost,
                'srzu_2026' => $srzu2026,
                'total_2026' => $total2026,
            ],
            'template' => $tpl
        ];
    }
}

// Если файл подключают через $estimates = require 'estimate_engine.php';
return get_estimate_templates();