<?php

declare(strict_types=1);

namespace Flute\Modules\RenaCases\Controllers;

use Flute\Core\Router\Annotations\Route;
use Flute\Modules\RenaCases\Services\FreeCases;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CasesController
{
    #[Route(uri: '/cases/ui/admin.css', methods: ['GET'], name: 'renacases.admin_css')]
    public function adminCss(): Response
    {
        return new BinaryFileResponse(dirname(__DIR__) . '/Resources/assets/scss/admin.scss', headers: [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }

    #[Route(uri: '/cases/ui/admin.js', methods: ['GET'], name: 'renacases.admin_js')]
    public function adminJs(): Response
    {
        return new BinaryFileResponse(dirname(__DIR__) . '/Resources/assets/js/admin.js', headers: [
            'Content-Type' => 'text/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache',
        ]);
    }

    #[Route(uri: '/cases', methods: ['GET'], name: 'renacases.index')]
    public function index(): View
    {
        $buyer = user()->getCurrentUser();
        $state = FreeCases::read();
        $settings = ($state['settings'] ?? []) + FreeCases::DEFAULT_SETTINGS;
        abort_unless($settings['enabled'] && ($settings['guests'] || $buyer !== null), 404);
        $counts = [];
        $feed = [];
        foreach ($state['collections'] as $collection) {
            foreach ($collection as $id => $item) {
                $counts[$id] = ($counts[$id] ?? 0) + 1;
                if (isset($item['date'])) {
                    $feed[] = $item;
                }
            }
        }
        usort($feed, static fn(array $a, array $b): int => strcmp($b['date'], $a['date']));
        $configuration = $state['categories'] ?? [];
        $cases = array_filter($state['cases'], [FreeCases::class, 'isOpen']);
        $categories = [];
        foreach ($cases as $case) {
            if (!empty($case['category'])) {
                $categories[$case['category']] = ($categories[$case['category']] ?? 0) + 1;
            }
        }
        $category = request()->query->getString('category');
        $total = count($cases);
        if (isset($categories[$category]) && ($configuration[$category]['visible'] ?? true)) {
            $cases = array_filter($cases, static fn(array $case): bool => ($case['category'] ?? '') === $category);
        } else {
            $category = '';
        }
        $sort = request()->query->getString('sort', $settings['sort']);
        if ($sort === 'popular') {
            uksort($cases, static fn($a, $b): int => ($counts[$b] ?? 0) <=> ($counts[$a] ?? 0));
        } elseif ($sort === 'new') {
            $cases = array_reverse($cases, true);
        } else {
            uasort($cases, static fn(array $a, array $b): int => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
        }
        $groups = [];
        foreach ($cases as $id => $case) {
            $label = $case['category'] ?? '';
            $groups[($configuration[$label]['visible'] ?? true) ? $label : ''][$id] = $case;
        }
        uksort($groups, static fn($a, $b): int => ($configuration[$a]['order'] ?? 0) <=> ($configuration[$b]['order'] ?? 0));
        if (isset($groups['']) && count($groups) > 1) {
            $uncategorized = $groups[''];
            unset($groups['']);
            $groups[''] = $uncategorized;
        }
        return view('renacases::index', [
            'settings' => $settings,
            'groups' => $groups,
            'category' => $category,
            'categories' => array_filter($categories, static fn($label): bool => $configuration[$label]['visible'] ?? true, ARRAY_FILTER_USE_KEY),
            'sort' => $sort,
            'total' => $total,
            'counts' => $settings['counts'] ? $counts : [],
            'feed' => $settings['feed'] ? array_slice($feed, 0, $settings['feed_limit']) : [],
            'collection' => $buyer ? ($state['collections'][$buyer->id] ?? []) : [],
            'signedIn' => $buyer !== null,
        ]);
    }

    #[Route(uri: '/cases/art', methods: ['GET'], name: 'renacases.art')]
    public function art(): Response
    {
        $name = request()->query->getString('name');
        if (FreeCases::isCustom($name)) {
            return new BinaryFileResponse(storage_path('app/cases/art/' . $name . '.webp'), headers: [
                'Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff',
            ]);
        }
        $folder = $name === 'gift' ? 'prizes' : 'covers';
        abort_unless($name === 'gift' || in_array($name, FreeCases::COVERS, true), 404);
        return new BinaryFileResponse(
            dirname(__DIR__) . '/Resources/assets/img/' . $folder . '/' . $name . '.webp',
            headers: ['Content-Type' => 'image/webp', 'Cache-Control' => 'public, max-age=86400'],
        );
    }

    #[Route(uri: '/cases/view', methods: ['GET'], name: 'renacases.view')]
    public function show(): View
    {
        $id = request()->query->getString('case');
        $state = FreeCases::read();
        $buyer = user()->getCurrentUser();
        abort_unless(($state['settings']['guests'] ?? true) || $buyer !== null, 404);
        if (!isset($state['cases'][$id]) && $id !== '') {
            foreach ($state['cases'] as $key => $entry) {
                if (($entry['slug'] ?? '') === $id) {
                    $id = (string) $key;
                    break;
                }
            }
        }
        $case = $state['cases'][$id] ?? null;
        $result = $buyer ? ($state['collections'][$buyer->id][$id] ?? null) : null;
        $preview = $buyer !== null && request()->query->has('preview') && user()->can('admin');
        abort_unless($preview || ($state['settings']['enabled'] ?? true), 404);
        abort_unless($case !== null && (FreeCases::isOpen($case) || $result !== null || $preview), 404);
        return view('renacases::show', [
            'case' => $case,
            'id' => $id,
            'result' => $result,
            'preview' => $preview,
            'signedIn' => $buyer !== null,
            'reveal' => !empty($case['rewards']) && !$preview && $result !== null && request()->query->has('reveal'),
            'count' => !($state['settings']['counts'] ?? true) ? null : count(array_filter($state['collections'], static fn(array $collection): bool => isset($collection[$id]))),
        ]);
    }

    #[Route(uri: '/admin/renacases/category', methods: ['POST'], name: 'renacases.category', middleware: ['auth', 'csrf'])]
    public function category(): Response
    {
        abort_unless(user()->can('admin'), 403);
        $input = request()->request;
        try {
            FreeCases::saveCategory($input->getString('title'), $input->getInt('order'), $input->getBoolean('visible'));
        } catch (\InvalidArgumentException) {
            return redirect(url('/admin/renacases?invalid=category'));
        }
        return redirect(url('/admin/renacases'));
    }

    #[Route(uri: '/admin/renacases/settings', methods: ['POST'], name: 'renacases.settings', middleware: ['auth', 'csrf'])]
    public function settings(): Response
    {
        abort_unless(user()->can('admin'), 403);
        $input = request()->request;
        try {
            FreeCases::saveSettings($input->getBoolean('guests'), $input->getBoolean('counts'), $input->getBoolean('feed'), $input->getInt('feed_limit'),
                $input->getBoolean('enabled'), $input->getString('title'), $input->getString('subtitle'), $input->getString('sort'));
        } catch (\InvalidArgumentException) {
            return redirect(url('/admin/renacases?tab=settings&invalid=settings'));
        }
        return redirect(url('/admin/renacases?tab=settings&saved=1'));
    }

    #[Route(uri: '/admin/renacases/create', methods: ['POST'], name: 'renacases.create', middleware: ['auth', 'csrf'])]
    public function create(): Response
    {
        abort_unless(user()->can('admin'), 403);
        $input = request()->request;
        try {
            $file = request()->files->get('image');
            if ($file !== null && !$file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
                throw new \InvalidArgumentException();
            }
            FreeCases::create(
                $input->getString('title'),
                $input->getString('rewards'),
                $file ? FreeCases::upload($file) : $input->getString('cover'),
                $input->getString('category'),
                $input->getString('case'),
                $input->getString('description'),
                $input->getString('starts'),
                $input->getString('ends'),
                ['slug' => $input->getString('slug'), 'color' => $input->getString('color'), 'order' => $input->getInt('order')],
            );
        } catch (\InvalidArgumentException) {
            return redirect(url('/admin/renacases?invalid=1'));
        }
        return redirect(url('/admin/renacases'));
    }

    #[Route(uri: '/cases/open', methods: ['POST'], name: 'renacases.open', middleware: ['auth', 'csrf'])]
    public function open(): Response
    {
        $buyer = user()->getCurrentUser();
        abort_unless($buyer !== null, 403);
        $id = request()->request->getString('case');
        $status = FreeCases::open($buyer->id, $id, request()->request->getString('choice'));
        if ($status === 'unavailable') {
            return redirect(url('/cases?unavailable=1'));
        }
        return redirect(url('/cases/view') . '?' . http_build_query(['case' => $id, 'reveal' => $status === 'opened' ? 1 : null]));
    }

    #[Route(uri: '/admin/renacases/status', methods: ['POST'], name: 'renacases.status', middleware: ['auth', 'csrf'])]
    public function status(): Response
    {
        abort_unless(user()->can('admin'), 403);
        $input = request()->request;
        try {
            FreeCases::status($input->getString('case'), $input->getString('status'));
        } catch (\InvalidArgumentException) {
            return redirect(url('/admin/renacases?unavailable=1#manage'));
        }
        return redirect(url('/admin/renacases#manage'));
    }
}
