<?php
require __DIR__ . '/bootstrap.php';
require_login();
require_role('user');

$id = (int) ($_GET['id'] ?? 0);
$user = current_user();

if ($id > 0) {
    $stmt = db()->prepare('DELETE FROM counting_records WHERE id = :id AND user_id = :user_id');
    $stmt->execute([
        'id' => $id,
        'user_id' => $user['id'],
    ]);

    if ($stmt->rowCount() > 0) {
        flash('success', 'Counting record deleted successfully.');
    } else {
        flash('error', 'Unable to delete the selected counting record.');
    }
} else {
    flash('error', 'Unable to delete the selected counting record.');
}

redirect('user_dashboard.php');
