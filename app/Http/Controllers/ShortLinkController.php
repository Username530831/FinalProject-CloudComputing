<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShortLinkRequest;
use App\Models\LinkClick;
use App\Models\ShortLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ShortLinkController extends Controller
{
    public const RESERVED_CODES = [
        'health',
        'up',
        'short-links',
        'api',
        'storage',
        'login',
        'logout',
        'register',
        'dashboard',
    ];

    public function index(): View
    {
        $shortLinks = ShortLink::withCount('clicks')
            ->latest()
            ->get();

        $dailyStats = LinkClick::query()
            ->with('shortLink:id,code')
            ->latest('clicked_at')
            ->get()
            ->groupBy(fn (LinkClick $click) => $click->clicked_at->format('Y-m-d'))
            ->map(fn ($items, $date) => [
                'date' => $date,
                'total' => $items->count(),
                'per_link' => $items
                    ->groupBy(fn (LinkClick $click) => $click->shortLink?->code ?? '-')
                    ->map->count()
                    ->all(),
            ])
            ->take(14)
            ->values();

        return view('short-links.index', compact('shortLinks', 'dailyStats'));
    }

    public function store(StoreShortLinkRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $code = $validated['custom_alias'] ?? $this->generateUniqueCode(6);

        Cache::forget("shortlink:{$code}");

        $shortLink = ShortLink::create([
            'code' => $code,
            'original_url' => $validated['original_url'],
            'is_active' => true,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return redirect()
            ->route('short-links.index')
            ->with('created_link', [
                'code' => $shortLink->code,
                'short_url' => url("/{$shortLink->code}"),
                'original_url' => $shortLink->original_url,
            ]);
    }

    public function deactivate(ShortLink $shortLink): RedirectResponse
    {
        $shortLink->update(['is_active' => false]);
        Cache::forget("shortlink:{$shortLink->code}");

        return redirect()
            ->route('short-links.index')
            ->with('status', "Short link /{$shortLink->code} berhasil dinonaktifkan.");
    }

    public function destroy(ShortLink $shortLink): RedirectResponse
    {
        $code = $shortLink->code;
        Cache::forget("shortlink:{$code}");
        $shortLink->delete();

        return redirect()
            ->route('short-links.index')
            ->with('status', "Short link /{$code} berhasil dihapus.");
    }

    public function redirect(string $code): RedirectResponse
    {
        $cacheKey = "shortlink:{$code}";

        $payload = Cache::remember($cacheKey, now()->addHour(), function () use ($code) {
            $shortLink = ShortLink::where('code', $code)->first();

            if (! $shortLink) {
                return null;
            }

            return [
                'id' => $shortLink->id,
                'code' => $shortLink->code,
                'original_url' => $shortLink->original_url,
                'is_active' => (bool) $shortLink->is_active,
                'expires_at' => $shortLink->expires_at?->toIso8601String(),
            ];
        });

        if (! is_array($payload)) {
            Cache::forget($cacheKey);
            abort(404, 'Short link tidak ditemukan.');
        }

        if (! ($payload['is_active'] ?? false)) {
            Cache::forget($cacheKey);
            abort(410, 'Link ini sudah dinonaktifkan.');
        }

        if (! empty($payload['expires_at']) && now()->greaterThan(Carbon::parse($payload['expires_at']))) {
            Cache::forget($cacheKey);
            abort(410, 'Link ini sudah kedaluwarsa.');
        }

        $shortLink = ShortLink::find($payload['id']);
        if (! $shortLink) {
            Cache::forget($cacheKey);
            abort(404, 'Short link tidak ditemukan.');
        }

        $shortLink->clicks()->create([
            'clicked_at' => now(),
        ]);

        return redirect()->away($payload['original_url'], 302);
    }

    private function generateUniqueCode(int $length = 6): string
    {
        do {
            $code = Str::random($length);
        } while (
            in_array(strtolower($code), self::RESERVED_CODES, true)
            || ShortLink::where('code', $code)->exists()
        );

        return $code;
    }
}