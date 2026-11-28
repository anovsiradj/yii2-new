<?php

declare(strict_types=1);

/** @var yii\web\View $this */

$this->title = 'Welcome';
?>
<div class="site-index">
    <div class="p-5 mb-4 bg-transparent rounded-3 border">
        <div class="container-fluid py-5">
            <h1 class="display-5 fw-bold">Congratulations!</h1>
            <p class="col-md-8 fs-4">
                You have successfully created your Yii2-powered application from
                <strong>anovsiradj/yii2-new</strong>, the modular-monolith application template.
            </p>
            <p>
                <a class="btn btn-lg btn-success" href="<?= yii\helpers\Url::to(['/admin/default/index']) ?>">
                    Open the admin module &raquo;
                </a>
            </p>
        </div>
    </div>

    <div class="body-content">
        <h2>Where things live</h2>
        <p class="text-muted"><em>app/ runs; src/ ships with the code but doesn't execute per request;
        storage/ survives; runtime/ is disposable.</em></p>
        <ul class="list-structure">
            <li><code>app/</code> — runtime code (controllers, models, services, modules)</li>
            <li><code>app/services/</code> — use cases: call ActiveRecord / Query Builder / raw SQL</li>
            <li><code>app/modules/admin/</code> — admin sub-application, session-isolated</li>
            <li><code>src/migrations/</code> — schema setup (run <code>php yii migrate</code>)</li>
            <li><code>src/assets/direct/</code> — plain JS/CSS published at runtime</li>
            <li><code>src/assets/build/</code> — build-tool sources (optional, see README)</li>
            <li><code>storage/</code> — durable uploads &amp; backups</li>
            <li><code>runtime/</code> — cache, logs, compiled views</li>
        </ul>
        <p>Next: read the README for how to add a module, a service, or extract a module to a standalone application.</p>
    </div>
</div>
