<?php

declare(strict_types=1);

namespace Flute\Modules\RenaCases\Admin;

use Flute\Admin\Support\AbstractAdminPackage;

final class CasesAdminPackage extends AbstractAdminPackage
{
    public function getPermissions(): array
    {
        return ['admin'];
    }

    public function getMenuItems(): array
    {
        return [[
            'key' => 'renacases',
            'title' => 'Кейси',
            'icon' => 'sl.linear.box',
            'url' => url('/admin/renacases'),
        ]];
    }
}
