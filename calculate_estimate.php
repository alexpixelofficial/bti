<?php
header('Content-Type: application/json; charset=utf-8');
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/estimate_engine.php';

$estimate_type = $_POST['estimate_type'] ?? '';
$area_ha = floatval($_POST['area_ha'] ?? 0);
$agreement_cost = floatval($_POST['agreement_cost'] ?? 21451);

$result = calculate_estimate_data($estimate_type, $area_ha, $agreement_cost);

if ($result['success']) {
    $result['final_cost'] = number_format($result['final_cost'], 2, '.', '');
    unset($result['template']);
} else {
    $result['final_cost'] = '0.00';
}

echo json_encode($result);