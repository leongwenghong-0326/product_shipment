<?php
require __DIR__ . '/../bootstrap.php';
require_login();
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = db()->prepare('DELETE FROM inbound_shipments WHERE id = :id');
    $stmt->execute(['id' => $id]);
    flash('success', 'Shipment record deleted successfully.');
} else {
    flash('error', 'Unable to delete the selected shipment record.');
}

redirect('admin_dashboard.php');
