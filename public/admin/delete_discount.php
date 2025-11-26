<?php
require_once __DIR__ . '/../../src/bootstrap.php';

use LVTN\Discount;

if (isset($_GET['id'])) {
    $discount_id = $_GET['id'];
    $discount = new Discount($PDO);
    $deleted = $discount->deleteDiscount($discount_id);

    if ($deleted) {
        header('Location: manage_discounts.php?msg=deleted');
    } else {
        header('Location: manage_discounts.php?msg=error');
    }
    exit();
} else {
    header('Location: manage_discounts.php');
    exit();
}
