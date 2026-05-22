<?php
require __DIR__ . '/bootstrap.php';
require_login();
require_role('user');

$error = '';
$editingRecord = null;
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recordId = (int) ($_POST['record_id'] ?? 0);
    $shipmentNumber = trim($_POST['inbound_shipment_number'] ?? '');
    $productName = trim($_POST['product_name'] ?? '');
    $countingDate = trim($_POST['counting_date'] ?? '');
    $startTime = trim($_POST['counting_start_time'] ?? '');
    $completionTime = trim($_POST['counting_completion_time'] ?? '');
    $countedQuantity = (int) ($_POST['total_counted_quantity'] ?? 0);
    $countedByWhom = trim($_POST['counted_by_whom'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    remember_old($_POST);

    if ($shipmentNumber === '' || $productName === '' || $countingDate === '' || $startTime === '' || $completionTime === '') {
        $error = 'Please complete every counting field.';
    } elseif ($countedQuantity < 0) {
        $error = 'Counted quantity must be zero or more.';
    } else {
        $shipmentStmt = db()->prepare('SELECT * FROM inbound_shipments WHERE inbound_shipment_number = :number LIMIT 1');
        $shipmentStmt->execute(['number' => $shipmentNumber]);
        $shipment = $shipmentStmt->fetch();

        if (!$shipment) {
            $error = 'No admin shipment record exists for that shipment number.';
        } elseif (strcasecmp($shipment['product_name'], $productName) !== 0) {
            $error = 'The product name must match the admin shipment record.';
        } elseif ($recordId > 0) {
            $ownershipStmt = db()->prepare('SELECT id FROM counting_records WHERE id = :id AND user_id = :user_id LIMIT 1');
            $ownershipStmt->execute(['id' => $recordId, 'user_id' => $user['id']]);

            if (!$ownershipStmt->fetch()) {
                $error = 'You can only edit your own records.';
            } else {
                $update = db()->prepare('UPDATE counting_records SET shipment_id = :shipment_id, counting_date = :counting_date, counting_start_time = :counting_start_time, counting_completion_time = :counting_completion_time, total_counted_quantity = :total_counted_quantity, counted_by_whom = :counted_by_whom, remarks = :remarks, updated_at = NOW() WHERE id = :id AND user_id = :user_id');
                $update->execute([
                    'shipment_id' => $shipment['id'],
                    'counting_date' => $countingDate,
                    'counting_start_time' => $startTime,
                    'counting_completion_time' => $completionTime,
                    'total_counted_quantity' => $countedQuantity,
                    'counted_by_whom' => $countedByWhom !== '' ? $countedByWhom : $user['full_name'],
                    'remarks' => $remarks,
                    'id' => $recordId,
                    'user_id' => $user['id'],
                ]);
                clear_old();
                flash('success', 'Counting record updated successfully.');
                redirect('user_dashboard.php');
            }
        } else {
            $insert = db()->prepare('INSERT INTO counting_records (shipment_id, user_id, counting_date, counting_start_time, counting_completion_time, total_counted_quantity, counted_by_whom, remarks, created_at, updated_at) VALUES (:shipment_id, :user_id, :counting_date, :counting_start_time, :counting_completion_time, :total_counted_quantity, :counted_by_whom, :remarks, NOW(), NOW())');
            $insert->execute([
                'shipment_id' => $shipment['id'],
                'user_id' => $user['id'],
                'counting_date' => $countingDate,
                'counting_start_time' => $startTime,
                'counting_completion_time' => $completionTime,
                'total_counted_quantity' => $countedQuantity,
                'counted_by_whom' => $countedByWhom !== '' ? $countedByWhom : $user['full_name'],
                'remarks' => $remarks,
            ]);
            clear_old();
            flash('success', 'Counting record saved successfully.');
            redirect('user_dashboard.php');
        }
    }
}

$editId = (int) ($_GET['edit_id'] ?? 0);
if ($editId > 0) {
    $stmt = db()->prepare('SELECT cr.*, s.inbound_shipment_number, s.product_name FROM counting_records cr INNER JOIN inbound_shipments s ON s.id = cr.shipment_id WHERE cr.id = :id AND cr.user_id = :user_id LIMIT 1');
    $stmt->execute(['id' => $editId, 'user_id' => $user['id']]);
    $editingRecord = $stmt->fetch() ?: null;
}

$formValues = [
    'record_id' => $editingRecord['id'] ?? old('record_id', ''),
    'inbound_shipment_number' => $editingRecord['inbound_shipment_number'] ?? old('inbound_shipment_number'),
    'product_name' => $editingRecord['product_name'] ?? old('product_name'),
    'counting_date' => $editingRecord['counting_date'] ?? old('counting_date'),
    'counting_start_time' => $editingRecord['counting_start_time'] ?? old('counting_start_time'),
    'counting_completion_time' => $editingRecord['counting_completion_time'] ?? old('counting_completion_time'),
    'total_counted_quantity' => $editingRecord['total_counted_quantity'] ?? old('total_counted_quantity'),
    'counted_by_whom' => $editingRecord['counted_by_whom'] ?? old('counted_by_whom', $user['full_name']),
    'remarks' => $editingRecord['remarks'] ?? old('remarks'),
];

$recordFilterParams = [];
$recordFilterWhere = filter_clause($recordFilterParams, 's');
$ownRecordSql = 'SELECT cr.*, s.inbound_shipment_number, s.product_name, s.total_product_quantity, u.full_name AS user_full_name
    FROM counting_records cr
    INNER JOIN inbound_shipments s ON s.id = cr.shipment_id
    INNER JOIN users u ON u.id = cr.user_id
    WHERE cr.user_id = :user_id ' . ($recordFilterWhere ? 'AND ' . substr($recordFilterWhere, 6) : '') . '
    ORDER BY cr.counting_date DESC, cr.id DESC';
$ownRecordParams = array_merge(['user_id' => $user['id']], $recordFilterParams);
$ownRecordStmt = db()->prepare($ownRecordSql);
$ownRecordStmt->execute($ownRecordParams);
$myRecords = $ownRecordStmt->fetchAll();

$totalsStmt = db()->prepare('SELECT COUNT(*) AS total_records, SUM(CASE WHEN cr.total_counted_quantity = s.total_product_quantity THEN 1 ELSE 0 END) AS matched_records
    FROM counting_records cr
    INNER JOIN inbound_shipments s ON s.id = cr.shipment_id
    WHERE cr.user_id = :user_id');
$totalsStmt->execute(['user_id' => $user['id']]);
$totals = $totalsStmt->fetch() ?: ['total_records' => 0, 'matched_records' => 0];

render_header('User Dashboard', 'Capture inbound shipment counting activity for warehouse users');
?>
<div class="hero">
    <div>
        <h1>User Dashboard</h1>
        <p>Submit counting records for an existing inbound shipment, then edit or delete only your own entries.</p>
        <div class="actions">
            <span class="badge"><span class="dot dot-green"></span> Your records only</span>
            <span class="badge"><span class="dot dot-blue"></span> Match against admin quantity</span>
        </div>
        <div class="quick-links">
            <a class="quick-link" href="#record-form">Add record</a>
            <a class="quick-link" href="#my-records">My records</a>
        </div>
    </div>
    <div class="stat-row">
        <div class="stat"><span class="muted">My records</span><span class="value"><?php echo h((string) ($totals['total_records'] ?? 0)); ?></span></div>
        <div class="stat"><span class="muted">Matched</span><span class="value"><?php echo h((string) ($totals['matched_records'] ?? 0)); ?></span></div>
    </div>
</div>

<div class="card" id="record-form">
    <h2><?php echo $editingRecord ? 'Edit counting record' : 'Add counting record'; ?></h2>
    <p class="help">Enter the shipment number and product name exactly as defined by Admin. The record is stored under your account.</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?php echo h($error); ?></div>
    <?php endif; ?>

    <form method="post" class="form-grid">
        <input type="hidden" name="record_id" value="<?php echo h((string) $formValues['record_id']); ?>">
        <div class="form-group">
            <label for="inbound_shipment_number">Inbound shipment number</label>
            <input id="inbound_shipment_number" name="inbound_shipment_number" value="<?php echo h((string) $formValues['inbound_shipment_number']); ?>" required>
        </div>
        <div class="form-group">
            <label for="product_name">Product name</label>
            <input id="product_name" name="product_name" value="<?php echo h((string) $formValues['product_name']); ?>" required>
        </div>
        <div class="form-group">
            <label for="counting_date">Counting date</label>
            <input id="counting_date" type="date" name="counting_date" value="<?php echo h((string) $formValues['counting_date']); ?>" required>
        </div>
        <div class="form-group">
            <label for="counting_start_time">Counting start time</label>
            <input id="counting_start_time" type="time" name="counting_start_time" value="<?php echo h((string) $formValues['counting_start_time']); ?>" required>
        </div>
        <div class="form-group">
            <label for="counting_completion_time">Counting completion time</label>
            <input id="counting_completion_time" type="time" name="counting_completion_time" value="<?php echo h((string) $formValues['counting_completion_time']); ?>" required>
        </div>
        <div class="form-group">
            <label for="total_counted_quantity">Total counted quantity</label>
            <input id="total_counted_quantity" type="number" min="0" name="total_counted_quantity" value="<?php echo h((string) $formValues['total_counted_quantity']); ?>" required>
        </div>
        <div class="form-group">
            <label for="counted_by_whom">Counted by whom</label>
            <input id="counted_by_whom" name="counted_by_whom" value="<?php echo h((string) $formValues['counted_by_whom']); ?>" required>
        </div>
        <div class="form-group">
            <label for="remarks">Remarks</label>
            <textarea id="remarks" name="remarks"><?php echo h((string) $formValues['remarks']); ?></textarea>
        </div>
        <div class="actions" style="grid-column: 1 / -1;">
            <button type="submit"><?php echo $editingRecord ? 'Update' : 'Save'; ?></button>
            <?php if ($editingRecord): ?>
                <a class="btn btn-secondary" href="user_dashboard.php">Cancel edit</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card" id="my-records">
    <h2>My counting records</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Shipment number</th>
                    <th>Product</th>
                    <th>Counting date</th>
                    <th>Start time</th>
                    <th>Completion time</th>
                    <th>Counted qty</th>
                    <th>Admin qty</th>
                    <th>Status</th>
                    <th>Counted by</th>
                    <th>Remarks</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$myRecords): ?>
                    <tr><td colspan="11">You have not saved any counting records yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($myRecords as $record): ?>
                    <?php $status = ((string) $record['total_counted_quantity'] === (string) $record['total_product_quantity']) ? ['class' => 'dot-blue', 'label' => 'Match'] : ['class' => 'dot-orange', 'label' => 'Mismatch']; ?>
                    <tr>
                        <td><?php echo h($record['inbound_shipment_number']); ?></td>
                        <td><?php echo h($record['product_name']); ?></td>
                        <td><?php echo h($record['counting_date']); ?></td>
                        <td><?php echo h($record['counting_start_time']); ?></td>
                        <td><?php echo h($record['counting_completion_time']); ?></td>
                        <td><?php echo h((string) $record['total_counted_quantity']); ?></td>
                        <td><?php echo h((string) $record['total_product_quantity']); ?></td>
                        <td><span class="badge"><span class="dot <?php echo h($status['class']); ?>"></span><?php echo h($status['label']); ?></span></td>
                        <td><?php echo h($record['counted_by_whom']); ?></td>
                        <td><?php echo h($record['remarks'] ?? '-'); ?></td>
                        <td><div class="table-actions"><a class="btn btn-secondary small" href="user_dashboard.php?edit_id=<?php echo h((string) $record['id']); ?>">Edit</a><a class="btn btn-danger small" href="count_record_delete.php?id=<?php echo h((string) $record['id']); ?>" onclick="return confirm('Delete this record?')">Delete</a></div></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_footer(); ?>
