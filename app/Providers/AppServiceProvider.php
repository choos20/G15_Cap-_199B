<?php

namespace App\Providers;

use App\Models\Project;
use App\Services\AnnouncementCenterService;
use App\Support\FrontendAssets;
use App\Support\NotificationSourceResolver;
use App\Support\NotificationVisibility;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(FrontendAssets::class, fn () => new FrontendAssets(base_path(), public_path()));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::directive('versionedAsset', fn (string $expression) => "<?php echo e(app(\\App\\Support\\FrontendAssets::class)->url($expression)); ?>"
        );

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function (Request $request): array {
            $username = Str::transliterate(Str::lower((string) $request->input('user', '')));
            $usernameKey = hash('sha256', $username);

            return [
                Limit::perMinute(10)->by('login:'.$usernameKey.'|'.$request->ip()),
                Limit::perMinute(30)->by('login-ip:'.$request->ip()),
            ];
        });

        View::composer('layouts.admin', function ($view) {
            $returnedNotificationCount = 0;
            $navUnreadCount = 0;
            $navRecentNotifications = collect();
            $notificationSources = [];
            $navAnnouncementUnreadCount = 0;
            $navAnnouncementUnreadIds = [];
            $navRecentAnnouncements = collect();
            $navMyRecentAnnouncements = collect();
            $navCanPublishAnnouncements = false;
            $navCanManageAllAnnouncements = false;

            if (Auth::check()) {
                if (in_array(Auth::user()->role, ['student_org', 'college_department'])) {
                    $query = Project::where('created_by', Auth::id())
                        ->whereIn('status', ['returned_by_secretary', 'returned_by_coordinator', 'returned_by_celp_head', 'returned_by_csa']);

                    if (Schema::hasColumn('projects', 'notification_seen_at')) {
                        $query->whereNull('notification_seen_at');
                    }

                    $returnedNotificationCount = $query->count();
                }

                $navUnreadCount = NotificationVisibility::unreadCount(Auth::user());
                $navRecentNotifications = NotificationVisibility::query(Auth::user())
                    ->latest()
                    ->take(8)
                    ->get();
                $notificationSources = NotificationSourceResolver::for($navRecentNotifications);

                // Announcement reads are stored separately from database
                // notifications. Keep the header usable while an older install
                // is between releases by only querying after the center tables
                // exist.
                if (Schema::hasTable('announcement_audiences')
                    && Schema::hasTable('announcement_recipients')) {
                    $announcementCenter = app(AnnouncementCenterService::class);
                    $navAnnouncementUnreadCount = $announcementCenter->unreadCount(Auth::user());
                    $navAnnouncementUnreadIds = $announcementCenter->unreadQuery(Auth::user())
                        ->pluck('announcements.id')
                        ->map(fn ($id) => (int) $id)
                        ->all();
                    $navRecentAnnouncements = $announcementCenter->recentReceived(Auth::user(), 5);
                    $navMyRecentAnnouncements = $announcementCenter->mineQuery(Auth::user())
                        ->with('project', 'audiences')
                        ->withCount([
                            'recipients as recipient_count',
                            'recipients as readership_count' => fn ($query) => $query->whereNotNull('read_at'),
                        ])
                        ->latest('created_at')
                        ->take(5)
                        ->get();
                    $navCanPublishAnnouncements = $announcementCenter->canPublish(Auth::user());
                    $navCanManageAllAnnouncements = $announcementCenter->canManageAll(Auth::user());
                }
            }

            $view->with([
                'returnedNotificationCount' => $returnedNotificationCount,
                'navUnreadCount' => $navUnreadCount,
                'navRecentNotifications' => $navRecentNotifications,
                'notificationSources' => $notificationSources,
                'navAnnouncementUnreadCount' => $navAnnouncementUnreadCount,
                'navAnnouncementUnreadIds' => $navAnnouncementUnreadIds,
                'navRecentAnnouncements' => $navRecentAnnouncements,
                'navMyRecentAnnouncements' => $navMyRecentAnnouncements,
                'navCanPublishAnnouncements' => $navCanPublishAnnouncements,
                'navCanManageAllAnnouncements' => $navCanManageAllAnnouncements,
            ]);
        });
    }
}
