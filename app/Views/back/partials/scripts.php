<script src="public/js/app.js" defer></script>

<script src="public/js/validation-rules.js" defer></script>
<script src="public/js/form-validation.js" defer></script>
<script src="public/js/custom-select.js" defer></script>
<?php if (in_array(($page ?? ''), ['admin-budget', 'budget-depenses'], true)): ?>
<script src="public/js/budget-dashboard.js" defer></script>
<?php endif; ?>
<?php if (($page ?? '') === 'admin-categories'): ?>
<script src="public/js/category-analytics.js" defer></script>
<?php endif; ?>
