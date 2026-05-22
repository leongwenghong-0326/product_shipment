<?php
header('Location: admin/admin_shipment_delete.php' . (isset($_GET['id']) ? '?id=' . urlencode((string) $_GET['id']) : ''));
exit;
