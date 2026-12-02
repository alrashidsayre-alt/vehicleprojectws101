<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_login();

$isClient = current_user_role() === 'client';
$status = $_GET['status'] ?? '';
$filter = $_GET['filter'] ?? 'pending';

if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $filter = 'pending';
}

$requests = [];
$errorMessage = '';
$pendingCount = $isClient ? 0 : count_pending_requests($pdo);

try {
    if ($isClient) {
        $statement = $pdo->prepare(
            'SELECT request_id, plate_number, make, model, year, status, review_note, image_path, created_at
             FROM vehicle_requests
             WHERE client_id = :client_id
             ORDER BY created_at DESC'
        );
        $statement->execute(['client_id' => current_user_id()]);
    } else {
        $statement = $pdo->prepare(
            "SELECT r.request_id, r.plate_number, r.make, r.model, r.year, r.status, r.image_path, r.created_at,
                    u.full_name AS client_name
             FROM vehicle_requests r
             JOIN users u ON r.client_id = u.user_id
             WHERE (:filter = 'all' OR r.status = :status_filter)
             ORDER BY r.status = 'pending' DESC, r.created_at DESC"
        );
        $statement->execute(['filter' => $filter, 'status_filter' => $filter]);
    }

    $requests = $statement->fetchAll();
} catch (PDOException $exception) {
    write_log('List vehicle requests failed: ' . $exception->getMessage());
    $errorMessage = 'We could not load the requests. Your data is safe.';
}

$messages = [
    'submitted' => ['success', 'Request sent. The shop will review it when you bring in your vehicle.'],
    'approved'  => ['success', 'Request approved. The vehicle was added and linked to the client.'],
    'rejected'  => ['success', 'Request rejected. The client can see your note.'],
    'duplicate' => ['error', 'That plate number is already registered, so the request could not be approved. Reject it, or link the existing vehicle to the client from the Vehicles page.'],
    'handled'   => ['error', 'That request was already reviewed.'],
    'notfound'  => ['error', 'That request could not be found.'],
    'error'     => ['error', 'Something went wrong. Please try again.'],
];

$pageTitle = $isClient ? 'My Requests' : 'Vehicle Requests';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<div class="page-head">
    <h1><?= $isClient ? 'My Vehicle Requests' : 'Vehicle Requests' ?></h1>
    <?php if ($isClient): ?>
        <a class="btn btn-gold" href="create.php"><?= icon('plus') ?> Request a Vehicle</a>
    <?php endif; ?>
</div>

<?php if (isset($messages[$status])): ?>
    <div class="<?= e($messages[$status][0]) ?>"><?= e($messages[$status][1]) ?></div>
<?php endif; ?>

<?php if (!$isClient): ?>
    <div class="tabs">
        <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label): ?>
            <a class="<?= $filter === $key ? 'is-active' : '' ?>" href="?filter=<?= e($key) ?>">
                <?= e($label) ?><?= $key === 'pending' && $pendingCount > 0 ? ' (' . $pendingCount . ')' : '' ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <?= error_notice($errorMessage) ?>
<?php elseif (empty($requests) && $isClient): ?>
    <?= empty_state('inbox', 'No requests yet', 'Send your vehicle details to the shop so it can appear in My Vehicles.', 'create.php', 'Request a vehicle') ?>
<?php elseif (empty($requests)): ?>
    <?= empty_state('inbox', 'No ' . ($filter === 'all' ? '' : $filter . ' ') . 'requests', 'Requests from clients will show up here.') ?>
<?php else: ?>
    <table>
        <tr>
            <th>Vehicle</th>
            <?php if ($isClient): ?>
                <th>Submitted</th>
                <th>Status</th>
                <th>Note from the shop</th>
            <?php else: ?>
                <th>Client</th>
                <th>Submitted</th>
                <th>Status</th>
                <th>Actions</th>
            <?php endif; ?>
        </tr>
        <?php foreach ($requests as $request): ?>
            <tr>
                <td>
                    <div class="cell-vehicle">
                        <?php if ($request['image_path']): ?>
                            <button type="button" class="thumb-button" data-lightbox
                                    data-full="<?= e(BASE_URL . 'uploads/' . $request['image_path']) ?>"
                                    data-caption="<?= e($request['plate_number'] . ' - ' . $request['make'] . ' ' . $request['model'] . ' (' . $request['year'] . ')') ?>"
                                    title="View photo">
                                <img class="thumb" src="<?= e(BASE_URL . 'uploads/' . $request['image_path']) ?>" alt="Photo of <?= e($request['plate_number']) ?>">
                            </button>
                        <?php else: ?>
                            <span class="thumb thumb-empty"><?= icon('car', 22) ?></span>
                        <?php endif; ?>
                        <div>
                            <strong><?= e($request['plate_number']) ?></strong>
                            <small><?= e($request['make'] . ' ' . $request['model'] . ' (' . $request['year'] . ')') ?></small>
                        </div>
                    </div>
                </td>
                <?php if ($isClient): ?>
                    <td><?= e(substr($request['created_at'], 0, 10)) ?></td>
                    <td><?= request_status_chip($request['status']) ?></td>
                    <td><?= e($request['review_note'] ?? '-') ?></td>
                <?php else: ?>
                    <td><?= e($request['client_name']) ?></td>
                    <td><?= e(substr($request['created_at'], 0, 10)) ?></td>
                    <td><?= request_status_chip($request['status']) ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn-icon" href="review.php?id=<?= (int) $request['request_id'] ?>" title="<?= $request['status'] === 'pending' ? 'Review' : 'View' ?>">
                                <?= icon('eye') ?>
                            </a>
                        </div>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require $basePath . 'includes/footer.php'; ?>