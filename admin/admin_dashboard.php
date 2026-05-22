<?php
require __DIR__ . '/../bootstrap.php';
require_login();
require_role('admin');

$error = '';
$editingShipment = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipmentId = (int) ($_POST['shipment_id'] ?? 0);
    $inboundDate = trim($_POST['inbound_date'] ?? '');
    $productName = trim($_POST['product_name'] ?? '');
    $shipmentNumber = trim($_POST['inbound_shipment_number'] ?? '');
    $totalQuantity = (int) ($_POST['total_product_quantity'] ?? 0);

    remember_old($_POST);

    if ($inboundDate === '' || $productName === '' || $shipmentNumber === '') {
        $error = 'Please complete every shipment field.';
    } elseif ($totalQuantity < 0) {
        $error = 'Total product quantity must be zero or more.';
    } else {
        $duplicate = db()->prepare('SELECT id FROM inbound_shipments WHERE inbound_shipment_number = :number AND id <> :id LIMIT 1');
        $duplicate->execute([
            'number' => $shipmentNumber,
            'id' => $shipmentId,
        ]);

        if ($duplicate->fetch()) {
            $error = 'That inbound shipment number already exists.';
        } elseif ($shipmentId > 0) {
            $stmt = db()->prepare('UPDATE inbound_shipments SET inbound_date = :inbound_date, product_name = :product_name, inbound_shipment_number = :shipment_number, total_product_quantity = :total_quantity, updated_by = :updated_by, updated_at = NOW() WHERE id = :id');
            $stmt->execute([
                'inbound_date' => $inboundDate,
                'product_name' => $productName,
                'shipment_number' => $shipmentNumber,
                'total_quantity' => $totalQuantity,
                'updated_by' => current_user()['id'],
                'id' => $shipmentId,
            ]);
            clear_old();
            flash('success', 'Shipment record updated successfully.');
            redirect('admin_dashboard.php');
        } else {
            $stmt = db()->prepare('INSERT INTO inbound_shipments (inbound_date, product_name, inbound_shipment_number, total_product_quantity, created_by, updated_by, created_at, updated_at) VALUES (:inbound_date, :product_name, :shipment_number, :total_quantity, :created_by, :updated_by, NOW(), NOW())');
            $stmt->execute([
                'inbound_date' => $inboundDate,
                'product_name' => $productName,
                'shipment_number' => $shipmentNumber,
                'total_quantity' => $totalQuantity,
                'created_by' => current_user()['id'],
                'updated_by' => current_user()['id'],
            ]);
            clear_old();
            flash('success', 'Shipment record saved successfully.');
            redirect('admin_dashboard.php');
        }
    }
}

$editId = (int) ($_GET['edit_id'] ?? 0);
if ($editId > 0 && $editingShipment === null) {
    $stmt = db()->prepare('SELECT * FROM inbound_shipments WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $editId]);
    $editingShipment = $stmt->fetch() ?: null;
}

$formValues = [
    'shipment_id' => $editingShipment['id'] ?? old('shipment_id', ''),
    'inbound_date' => $editingShipment['inbound_date'] ?? old('inbound_date'),
    'product_name' => $editingShipment['product_name'] ?? old('product_name'),
    'inbound_shipment_number' => $editingShipment['inbound_shipment_number'] ?? old('inbound_shipment_number'),
    'total_product_quantity' => $editingShipment['total_product_quantity'] ?? old('total_product_quantity'),
];

$params = [];
$where = filter_clause($params, 's');

$shipmentSql = 'SELECT s.*, cr.id AS count_record_id, cr.total_counted_quantity, cr.counting_date, cr.counting_start_time, cr.counting_completion_time, cr.counted_by_whom, u.full_name AS counted_user_name, u.username AS counted_username
    FROM inbound_shipments s
    LEFT JOIN counting_records cr ON cr.id = (
        SELECT cr2.id
        FROM counting_records cr2
        WHERE cr2.shipment_id = s.id
        ORDER BY cr2.counting_date DESC, cr2.counting_completion_time DESC, cr2.id DESC
        LIMIT 1
    )
    LEFT JOIN users u ON u.id = cr.user_id
    ' . $where . '
    ORDER BY s.inbound_date DESC, s.id DESC';
$shipmentStmt = db()->prepare($shipmentSql);
$shipmentStmt->execute($params);
$shipments = $shipmentStmt->fetchAll();

$recordStmt = db()->prepare('SELECT cr.*, s.inbound_shipment_number, s.product_name, s.total_product_quantity, u.full_name AS user_full_name, u.username AS user_username
    FROM counting_records cr
    INNER JOIN inbound_shipments s ON s.id = cr.shipment_id
    INNER JOIN users u ON u.id = cr.user_id
    ' . $where . '
    ORDER BY cr.counting_date DESC, cr.id DESC');
$recordStmt->execute($params);
$countRecords = $recordStmt->fetchAll();

$totalShipments = count($shipments);
$countedShipments = 0;
$matchedShipments = 0;
$openShipments = 0;

foreach ($shipments as $shipment) {
    $status = inbound_status($shipment);
    if ($status['has_count']) {
        $countedShipments++;
    } else {
        $openShipments++;
    }
    if ($status['matches']) {
        $matchedShipments++;
    }
}

render_header('Admin Dashboard', 'Manage inbound shipment masters and monitor user counting activity');
?>
<div class="hero">
    <div>
        <h1>Admin Dashboard</h1>
        <p>Enter inbound shipment master data, edit or delete it, and review who counted each shipment with timestamps and quantity checks.</p>
        <div class="actions">
            <span class="badge"><span class="dot dot-green"></span> Counted</span>
            <span class="badge"><span class="dot dot-red"></span> Not counted</span>
            <span class="badge"><span class="dot dot-blue"></span> Quantity matches</span>
            <span class="badge"><span class="dot dot-orange"></span> Quantity mismatch</span>
        </div>
        <div class="quick-links">
            <a class="quick-link" href="#shipment-form">Add shipment</a>
            <a class="quick-link" href="#shipment-records">Shipment records</a>
            <a class="quick-link" href="#counting-log">Counting log</a>
        </div>
    </div>
    <div class="stat-row">
        <div class="stat"><span class="muted">Total shipments</span><span class="value"><?php echo h((string) $totalShipments); ?></span></div>
        <div class="stat"><span class="muted">Counted shipments</span><span class="value"><?php echo h((string) $countedShipments); ?></span></div>
        <div class="stat"><span class="muted">Matching counts</span><span class="value"><?php echo h((string) $matchedShipments); ?></span></div>
        <div class="stat"><span class="muted">Open shipments</span><span class="value"><?php echo h((string) $openShipments); ?></span></div>
    </div>
</div>

<div class="grid-2">
    <div class="card" id="shipment-form">
        <h2><?php echo $editingShipment ? 'Edit inbound shipment' : 'Add inbound shipment'; ?></h2>
        <p class="help">This section stores the master record that users count against.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?php echo h($error); ?></div>
        <?php endif; ?>

        <form method="post" class="form-grid">
            <input type="hidden" name="shipment_id" value="<?php echo h((string) $formValues['shipment_id']); ?>">
            <div class="form-group">
                <label for="inbound_date">Inbound date</label>
                <input id="inbound_date" type="date" name="inbound_date" value="<?php echo h((string) $formValues['inbound_date']); ?>" required>
            </div>
            <div class="form-group">
                <label for="product_name">Product name</label>
                <input id="product_name" name="product_name" value="<?php echo h((string) $formValues['product_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="inbound_shipment_number">Inbound shipment number</label>
                <input id="inbound_shipment_number" name="inbound_shipment_number" value="<?php echo h((string) $formValues['inbound_shipment_number']); ?>" required>
            </div>
            <div class="form-group">
                <label for="total_product_quantity">Total product quantity</label>
                <input id="total_product_quantity" type="number" min="0" name="total_product_quantity" value="<?php echo h((string) $formValues['total_product_quantity']); ?>" required>
            </div>
            <div class="actions" style="grid-column: 1 / -1;">
                <button type="submit"><?php echo $editingShipment ? 'Update' : 'Save'; ?></button>
                <?php if ($editingShipment): ?>
                    <a class="btn btn-secondary" href="admin_dashboard.php">Cancel edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>Search and filter</h3>
        <p class="help">Search by product name or shipment number, then filter by date scope.</p>
        <form method="get" class="form-grid">
            <div class="form-group">
                <label for="search">Search</label>
                <input id="search" name="search" value="<?php echo h($_GET['search'] ?? ''); ?>" placeholder="Product name or shipment number">
            </div>
            <div class="form-group">
                <label for="filter">Filter</label>
                <select id="filter" name="filter">
                    <option value="">All records</option>
                    <option value="today" <?php echo (($_GET['filter'] ?? '') === 'today') ? 'selected' : ''; ?>>Today's records</option>
                    <option value="daily" <?php echo (($_GET['filter'] ?? '') === 'daily') ? 'selected' : ''; ?>>Daily records</option>
                    <option value="past7" <?php echo (($_GET['filter'] ?? '') === 'past7') ? 'selected' : ''; ?>>Past 7 days records</option>
                </select>
            </div>
            <div class="actions" style="grid-column: 1 / -1;">
                <button type="submit">Apply</button>
                <a class="btn btn-secondary" href="admin_dashboard.php">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card" id="shipment-records">
    <h2>Inbound shipment records</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Inbound date</th>
                    <th>Product</th>
                    <th>Shipment number</th>
                    <th>Admin qty</th>
                    <th>Count status</th>
                    <th>Quantity status</th>
                    <th>Counted by</th>
                    <th>Counting date</th>
                    <th>Start time</th>
                    <th>Completion time</th>
                    <th>Counted qty</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$shipments): ?>
                    <tr><td colspan="12">No shipment records found.</td></tr>
                <?php endif; ?>
                <?php foreach ($shipments as $shipment): ?>
                    <?php $status = inbound_status($shipment); ?>
                    <tr>
                        <td><?php echo h($shipment['inbound_date']); ?></td>
                        <td><?php echo h($shipment['product_name']); ?></td>
                        <td><?php echo h($shipment['inbound_shipment_number']); ?></td>
                        <td><?php echo h((string) $shipment['total_product_quantity']); ?></td>
                        <td><span class="badge"><span class="dot <?php echo h($status['count_class']); ?>"></span><?php echo h($status['count_label']); ?></span></td>
                        <td><span class="badge"><span class="dot <?php echo h($status['qty_class']); ?>"></span><?php echo h($status['qty_label']); ?></span></td>
                        <td><?php echo h($shipment['counted_by_whom'] ?? $shipment['counted_user_name'] ?? '-'); ?></td>
                        <td><?php echo h($shipment['counting_date'] ?? '-'); ?></td>
                        <td><?php echo h($shipment['counting_start_time'] ?? '-'); ?></td>
                        <td><?php echo h($shipment['counting_completion_time'] ?? '-'); ?></td>
                        <td><?php echo h($shipment['total_counted_quantity'] ?? '-'); ?></td>
                        <td><div class="table-actions"><a class="btn btn-secondary small" href="admin_dashboard.php?edit_id=<?php echo h((string) $shipment['id']); ?>">Edit</a><a class="btn btn-danger small" href="admin_shipment_delete.php?id=<?php echo h((string) $shipment['id']); ?>" onclick="return confirm('Delete this shipment record?')">Delete</a></div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="counting-log">
    <h2>Counting activity log</h2>
    <p class="help">This log shows which user counted each shipment, the count window, and the counted quantity.</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>User</th>
                    <th>Shipment number</th>
                    <th>Product</th>
                    <th>Counting date</th>
                    <th>Start time</th>
                    <th>Completion time</th>
                    <th>Counted qty</th>
                    <th>Admin qty</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$countRecords): ?>
                    <tr><td colspan="10">No counting activity found.</td></tr>
                <?php endif; ?>
                <?php foreach ($countRecords as $record): ?>
                    <?php $recordStatus = ((string) $record['total_counted_quantity'] === (string) $record['total_product_quantity']) ? ['class' => 'dot-blue', 'label' => 'Match'] : ['class' => 'dot-orange', 'label' => 'Mismatch']; ?>
                    <tr>
                        <td><?php echo h($record['user_full_name'] . ' (@' . $record['user_username'] . ')'); ?></td>
                        <td><?php echo h($record['inbound_shipment_number']); ?></td>
                        <td><?php echo h($record['product_name']); ?></td>
                        <td><?php echo h($record['counting_date']); ?></td>
                        <td><?php echo h($record['counting_start_time']); ?></td>
                        <td><?php echo h($record['counting_completion_time']); ?></td>
                        <td><?php echo h((string) $record['total_counted_quantity']); ?></td>
                        <td><?php echo h((string) $record['total_product_quantity']); ?></td>
                        <td><span class="badge"><span class="dot <?php echo h($recordStatus['class']); ?>"></span><?php echo h($recordStatus['label']); ?></span></td>
                        <td><?php echo h($record['remarks'] ?? '-'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_footer(); ?>
