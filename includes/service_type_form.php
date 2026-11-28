<?php if (isset($errors['general'])): ?>
    <p class="error"><?= e($errors['general']) ?></p>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>">
    <label>Service Name</label>
    <input type="text" name="type_name" value="<?= e($old['type_name']) ?>">
    <span class="error"><?= e($errors['type_name'] ?? '') ?></span>

    <label>Description (optional)</label>
    <input type="text" name="description" value="<?= e($old['description']) ?>">
    <span class="error"><?= e($errors['description'] ?? '') ?></span>

    <label>Recommended Interval (months)</label>
    <input type="text" name="interval_months" value="<?= e($old['interval_months']) ?>">
    <span class="error"><?= e($errors['interval_months'] ?? '') ?></span>

    <button type="submit"><?= e($buttonLabel) ?></button>
    <a href="index.php">Cancel</a>
</form>