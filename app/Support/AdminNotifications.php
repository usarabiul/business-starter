<?php

namespace App\Support;

use App\Models\Inquiry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;

// Admin header notifications, grouped by type: "Contact (9) · 2 minutes ago".
// No notifications table: a JSON of when each group was last seen ({"review":"2026-10-09 11:05:00"});
// rows created after that count as new. Opening a group marks the whole group seen.
// PER_USER false => generals key notifications_seen (one admin opens it => seen for all admins);
// PER_USER true  => users.notifications_seen (each admin has own seen times).
// A group shows only when the admin has its permission and it has new rows.
class AdminNotifications
{
    const PER_USER = false;
    const MAX_DAYS = 30; // rows older than this never count as new

    public function __construct(private User $user) {}

    // key => [label, icon, color, permission, query, list url]
    public static function groups(): array
    {
        return [
            'contact' => ['Contact', 'fa-envelope', 'primary', 'inquiries.list', fn() => Inquiry::where('type', 0), fn() => route('admin.inquiries', ['type' => 0])],
            'inquiry' => ['Inquiry', 'fa-file-lines', 'info', 'inquiries.list', fn() => Inquiry::where('type', 2), fn() => route('admin.inquiries', ['type' => 2])],
            'booking' => ['Booking', 'fa-calendar-check', 'success', 'inquiries.list', fn() => Inquiry::where('type', 1), fn() => route('admin.inquiries', ['type' => 1])],
            'review'  => ['Review', 'fa-star', 'warning', 'servicesOthers.reviews', fn() => Review::where('type', 0)->where('status', '<>', 'temp'), fn() => route('admin.servicesReviewsAll')],
            'comment' => ['Comment', 'fa-comment', 'secondary', 'postsOther.comments', fn() => Review::where('type', 1)->where('status', '<>', 'temp'), fn() => route('admin.postsCommentsAll')],
            'users'   => ['Users', 'fa-user-plus', 'danger', 'users.list', fn() => User::where('customer', true), fn() => route('admin.usersCustomer')],
        ];
    }

    // where the seen times are saved: the site settings row or the admin
    private $store;

    private function store()
    {
        return $this->store ??= self::PER_USER ? $this->user : general();
    }

    // latest of: group last seen, MAX_DAYS ago (+ per user: account created, so a new admin skips older rows)
    public function seenAt(string $key)
    {
        $seen = $this->store()->notifications_seen[$key] ?? null;
        return collect([
            $seen ? \Carbon\Carbon::parse($seen) : null,
            self::PER_USER ? $this->user->created_at : null,
            now()->subDays(self::MAX_DAYS),
        ])->filter()->max();
    }

    // groups with new rows: [key, label, icon, color, count, latest, url]
    public function items(): Collection
    {
        return collect(self::groups())
            ->filter(fn($g) => $this->user->can($g[3]))
            ->map(function ($g, $key) {
                $new = $g[4]()->where('created_at', '>', $this->seenAt($key));
                $count = (clone $new)->count();
                return $count ? [
                    'key' => $key, 'label' => $g[0], 'icon' => $g[1], 'color' => $g[2],
                    'count' => $count, 'latest' => (clone $new)->max('created_at'),
                    'url' => route('admin.notificationsOpen', $key),
                ] : null;
            })
            ->filter()->values();
    }

    // whole group seen at once, then the list page to open
    public function markSeen(string $key): ?string
    {
        $group = self::groups()[$key] ?? null;
        if (!$group || !$this->user->can($group[3])) return null;

        $store = $this->store();
        $store->notifications_seen = array_merge($store->notifications_seen ?? [], [$key => now()->toDateTimeString()]);
        $store->save();
        return $group[5]();
    }
}
