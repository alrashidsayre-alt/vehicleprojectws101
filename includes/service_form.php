<?php if (isset($errors['general'])): ?>
    <p class="error"><?= e($errors['general']) ?></p>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>">
    <label>Vehicle</label>
    <select name="vehicle_id">
        <option value="">-- Select vehicle --</option>
        <?php foreach ($vehicles as $vehicle): ?>
            <option value="<?= (int) $vehicle['vehicle_id'] ?>"
                <?= $old['vehicle_id'] === (string) $vehicle['vehicle_id'] ? 'selected' : '' ?>>
                <?= e($vehicle['plate_number'] . ' - ' . $vehicle['make'] . ' ' . $vehicle['model']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <span class="error"><?= e($errors['vehicle_id'] ?? '') ?></span>

    <label>Service Type</label>
    <select name="service_type_id">
        <option value="">-- Select service --</option>
        <?php foreach ($serviceTypes as $type): ?>
            <option value="<?= (int) $type['service_type_id'] ?>"
                <?= $old['service_type_id'] === (string) $type['service_type_id'] ? 'selected' : '' ?>>
                <?= e($type['type_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <span class="error"><?= e($errors['service_type_id'] ?? '') ?></span>

    <label>Service Date</label>
    <input type="date" name="service_date" value="<?= e($old['service_date']) ?>">
    <span class="error"><?= e($errors['service_date'] ?? '') ?></span>

    <label>Mileage at Service</label>
    <input type="text" name="mileage" value="<?= e($old['mileage']) ?>">
    <span class="error"><?= e($errors['mileage'] ?? '') ?></span>

    <label>Cost (PHP)</label>
    <input type="text" name="cost" value="<?= e($old['cost']) ?>">
    <span class="error"><?= e($errors['cost'] ?? '') ?></span>

    <label>Next Due Date (optional)</label>
    <input type="date" name="next_due_date" value="<?= e($old['next_due_date']) ?>">
    <span class="error"><?= e($errors['next_due_date'] ?? '') ?></span>

    <label>Notes (optional)</label>
    <textarea name="notes" rows="3"><?= e($old['notes']) ?></textarea>
    <span class="error"><?= e($errors['notes'] ?? '') ?></span>

    <button type="submit"><?= e($buttonLabel) ?></button>
    <a href="index.php">Cancel</a>
</form>