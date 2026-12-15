<?php

declare(strict_types=1);

namespace Flute\Modules\RenaCases\Providers;

use DI\Container;
use Flute\Core\Router\Router;
use Flute\Modules\RenaCases\Admin\CasesPage;
use Flute\Modules\RenaCases\Admin\CasesAdminPackage;
use Flute\Core\Support\ModuleServiceProvider;

final class RenaCasesProvider extends ModuleServiceProvider
{
    protected ?string $moduleName = 'RenaCases';

    public function register(Container $container): void
    {
        // Bind verified Flute integrations here after the persistence layer exists.
    }

    public function boot(Container $container): void
    {
        $this->bootstrapModule();
        $this->loadViews('Resources/views', 'renacases');
        Router::page('/admin/renacases', CasesPage::class);
        $this->loadPackage(new CasesAdminPackage());
    }
}
