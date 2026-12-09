<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminPwaController extends Controller
{
    /**
     * Serve the single-page Admin Offline-First PWA shell at /admin.
     */
    public function index(): View
    {
        return view('admin.app');
    }

    /**
     * Serve the standalone Admin PWA Web App Manifest at /admin/manifest.json.
     */
    public function manifest(): JsonResponse
    {
        $manifest = [
            'id' => '/admin',
            'name' => 'جواس الإدارة',
            'short_name' => 'جواس الإدارة',
            'description' => 'لوحة تحكم إدارة التوزيع والعُهد والمديونيات — تعمل أوفلاين',
            'start_url' => '/admin',
            'scope' => '/admin/',
            'display' => 'standalone',
            'orientation' => 'any',
            'dir' => 'rtl',
            'lang' => 'ar',
            'theme_color' => '#0f172a',
            'background_color' => '#0f172a',
            'categories' => ['business', 'finance', 'productivity'],
            'icons' => [
                [
                    'src' => '/assets/admin-icons/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/assets/admin-icons/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/assets/admin-icons/icon-maskable-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ];

        return response()
            ->json($manifest, 200, [
                'Content-Type' => 'application/manifest+json; charset=utf-8',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Serve the dedicated Admin Service Worker at /admin/sw.js with /admin/ scope.
     */
    public function serviceWorker(): Response
    {
        $swPath = resource_path('js/jawas-admin-sw.js');
        $content = is_file($swPath) ? (string) file_get_contents($swPath) : '';

        return response($content, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Service-Worker-Allowed' => '/admin/',
        ]);
    }
}
