<?php
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
require_staff();

$requestId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$requestId) {
    redirect('index.php?status=notfound');
}

try {
    $select = $pdo->prepare(
        'SELECT r.*, u.full_name AS client_name, u.username AS client_username, rv.full_name AS reviewer_name
         FROM vehicle_requests r
         JOIN users u ON r.client_id = u.user_id
         LEFT JOIN users rv ON r.reviewed_by = rv.user_id
         WHERE r.request_id = :id'
    );
    $select->execute(['id' => $requestId]);
    $request = $select->fetch();
} catch (PDOException $exception) {
    write_log('Load vehicle request failed: ' . $exception->getMessage());
    redirect('index.php?status=error');
}

if (!$request) {
    redirect('index.php?status=notfound');
}

$errors = [];
$reviewNote = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $request['status'] === 'pending') {
    $decision = clean_input($_POST['decision'] ?? '');
    $reviewNote = clean_input($_POST['review_note'] ?? '');

    if (!in_array($decision, ['approve', 'reject'], true)) {
        $errors['general'] = 'Choose approve or reject.';
    } elseif ($decision === 'reject' && $reviewNote === '') {
        $errors['review_note'] = 'Give the client a short reason for rejecting.';
    }

    if (strlen($reviewNote) > 255) {
        $errors['review_note'] = 'The note must be 255 characters or less.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $lock = $pdo->prepare("SELECT request_id FROM vehicle_requests WHERE request_id = :id AND status = 'pending' FOR UPDATE");
            $lock->execute(['id' => $requestId]);

            if (!$lock->fetch()) {
                $pdo->rollBack();
                redirect('index.php?status=handled');
            }

            if ($decision === 'approve') {
                $insert = $pdo->prepare(
                    'INSERT INTO vehicles (plate_number, owner_name, owner_user_id, make, model, year, current_mileage, image_path, created_by)
                     VALUES (:plate_number, :owner_name, :owner_user_id, :make, :model, :year, :current_mileage, :image_path, :created_by)'
                );
                $insert->execute([
                    'plate_number'    => $request['plate_number'],
                    'owner_name'      => $request['client_name'],
                    'owner_user_id'   => $request['client_id'],
                    'make'            => $request['make'],
                    'model'           => $request['model'],
                    'year'            => $request['year'],
                    'current_mileage' => $request['current_mileage'],
                    'image_path'      => $request['image_path'],
                    'created_by'      => current_user_id(),
                ]);
                $newVehicleId = (int) $pdo->lastInsertId();

                $update = $pdo->prepare(
                    "UPDATE vehicle_requests
                     SET status = 'approved', review_note = :note, reviewed_by = :reviewer,
                         reviewed_at = NOW(), vehicle_id = :vehicle_id
                     WHERE request_id = :id"
                );
                $update->execute([
                    'note'       => $reviewNote !== '' ? $reviewNote : null,
                    'reviewer'   => current_user_id(),
                    'vehicle_id' => $newVehicleId,
                    'id'         => $requestId,
                ]);
            } else {
                $update = $pdo->prepare(
                    "UPDATE vehicle_requests
                     SET status = 'rejected', review_note = :note, reviewed_by = :reviewer,
                         reviewed_at = NOW(), image_path = NULL
                     WHERE request_id = :id"
                );
                $update->execute([
                    'note'     => $reviewNote,
                    'reviewer' => current_user_id(),
                    'id'       => $requestId,
                ]);
            }

            $pdo->commit();

            if ($decision === 'reject' && $request['image_path']) {
                @unlink('../../uploads/' . $request['image_path']);
            }

            write_activity_log('Vehicle request ' . $decision . 'd: ' . $request['plate_number'] . ' by ' . current_user_name());
            redirect('index.php?status=' . ($decision === 'approve' ? 'approved' : 'rejected'));
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($decision === 'approve' && $exception->getCode() === '23000') {
                redirect('index.php?status=duplicate');
            }

            write_log('Review vehicle request failed: ' . $exception->getMessage());
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}

$isPending = $request['status'] === 'pending';

$pageTitle = 'Review Request';
$basePath = '../../';
require $basePath . 'includes/header.php';
?>
<div class="page-head">
    <h1>Review Request</h1>
    <a class="btn btn-outline" href="index.php">Back to requests</a>
</div>

<?php if (isset($errors['general'])): ?>
    <p class="error"><?= e($errors['general']) ?></p>
<?php endif; ?>

<section class="detail-card">
    <div class="detail-photo">
        <?php if ($request['image_path']): ?>
            <button type="button" class="thumb-button" data-lightbox
                    data-full="<?= e(BASE_URL . 'uploads/' . $request['image_path']) ?>"
                    data-caption="<?= e($request['plate_number'] . ' - ' . $request['make'] . ' ' . $request['model']) ?>"
                    title="View photo">
                <img class="detail-img" src="<?= e(BASE_URL . 'uploads/' . $request['image_path']) ?>" alt="Photo of <?= e($request['plate_number']) ?>">
            </button>
        <?php else: ?>
            <span class="thumb-empty detail-empty"><?= icon('car', 40) ?></span>
        <?php endif; ?>
    </div>
    <dl class="detail-list">
        <dt>Status</dt>
        <dd><?= request_status_chip($request['status']) ?></dd>
        <dt>Plate number</dt>
        <dd><?= e($request['plate_number']) ?></dd>
        <dt>Vehicle</dt>
        <dd><?= e($request['make'] . ' ' . $request['model'] . ' (' . $request['year'] . ')') ?></dd>
        <dt>Mileage</dt>
        <dd><?= number_format($request['current_mileage']) ?> km</dd>
        <dt>Client</dt>
        <dd><?= e($request['client_name']) ?> (<?= e($request['client_username']) ?>)</dd>
        <dt>Submitted</dt>
        <dd><?= e($request['created_at']) ?></dd>
        <dt>Client notes</dt>
        <dd><?= e($request['notes'] ?? '-') ?></dd>
        <?php if (!$isPending): ?>
            <dt>Reviewed by</dt>
            <dd><?= e($request['reviewer_name'] ?? '-') ?> on <?= e($request['reviewed_at'] ?? '-') ?></dd>
            <dt>Note to client</dt>
            <dd><?= e($request['review_note'] ?? '-') ?></dd>
        <?php endif; ?>
    </dl>
</section>

<?php if ($isPending): ?>
    <form method="post" action="review.php?id=<?= (int) $requestId ?>" class="review-form">
        <label>Note to the client (required when rejecting)</label>
        <textarea name="review_note" rows="3"><?= e($reviewNote) ?></textarea>
        <span class="error"><?= e($errors['review_note'] ?? '') ?></span>

        <div class="review-actions">
            <button type="submit" name="decision" value="approve"
                    onclick="return confirm('Approve this request and add the vehicle to the client\'s account?');">
                <?= icon('check') ?> Approve
            </button>
            <button type="submit" name="decision" value="reject" class="btn-danger"
                    onclick="return confirm('Reject this request?');">
                <?= icon('close') ?> Reject
            </button>
        </div>
    </form>
<?php endif; ?>

<?php require $basePath . 'includes/footer.php'; ?>