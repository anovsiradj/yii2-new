<?php

declare(strict_types=1);

/** @var yii\web\View $this */

$this->title = 'Dashboard';
?>
<div class="admin-default-index">
    <h1>Dashboard</h1>

    <p class="text-muted">
        Placeholder admin panel. Build your production admin UI here — this module is
        already session-isolated and RBAC-protected (role <code>admin</code>).
    </p>

    <ul>
        <li>Add admin controllers under <code>app/modules/admin/controllers/</code> — they extend
            <code>BaseController</code> and inherit the <code>admin</code> role check.</li>
        <li>Module-only models go to <code>app/modules/admin/models/</code>.</li>
        <li>Register extra module config in <code>config/modules/admin.php</code>.</li>
    </ul>
</div>
