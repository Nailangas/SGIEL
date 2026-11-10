<?php
declare(strict_types=1);

final class DashboardController
{
    public function show(array $user, bool $admin = false): void
    {
        renderView('dashboard/index', ['user' => $user, 'admin' => $admin]);
    }
}
