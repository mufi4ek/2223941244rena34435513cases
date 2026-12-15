<?php

declare(strict_types=1);

namespace Flute\Modules\RenaCases\Admin;

use Flute\Admin\UI\Page;
use Flute\Admin\UI\PageContext;
use Flute\Admin\UI\Schema\Component;
use Flute\Admin\UI\Schema\Schema;
use Flute\Modules\RenaCases\Services\FreeCases;

final class CasesPage extends Page
{
    public function title(): ?string
    {
        return 'Кейси';
    }

    public function permission(): string|array|null
    {
        return 'admin';
    }

    public function schema(PageContext $ctx): Schema
    {
        template()->addScript((string) url('/cases/ui/admin.js'));
        $state = FreeCases::read();
        $tab = request()->query->getString('tab');
        $history = [];
        if ($tab === 'activity') {
            foreach ($state['collections'] as $items) {
                foreach ($items as $item) $history[] = $item;
            }
            usort($history, static fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
        }
        $html = view('renacases::admin', [
            'managedCases' => $state['cases'],
            'categories' => $state['categories'] ?? [],
            'settings' => ($state['settings'] ?? []) + FreeCases::DEFAULT_SETTINGS,
            'tab' => in_array($tab, ['activity', 'settings'], true) ? $tab : 'cases',
            'history' => array_slice($history, 0, 50),
            'covers' => array_merge(FreeCases::COVERS, array_map(static fn($path) => basename($path, '.webp'),
                glob(storage_path('app/cases/art/img-*.webp')) ?: [])),
        ])->render();

        return Schema::make([Component::make('raw', 'renacases-admin')->props(['html' => $html])]);
    }
}
