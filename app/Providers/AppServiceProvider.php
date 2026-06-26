<?php

namespace App\Providers;

use App\Models\ActivityHistory;
use App\Models\Kpi;
use App\Models\KpiPeriod;
use App\Models\MasterBobotKpi;
use App\Models\MasterKonfigurasiKpi;
use App\Models\MasterPredikatKinerja;
use App\Models\Permission;
use App\Models\ReferensiKoefisien;
use App\Models\ReviewKpi;
use App\Models\Role;
use App\Models\User;
use App\Policies\ActivityHistoryPolicy;
use App\Policies\KpiPeriodPolicy;
use App\Policies\KpiPolicy;
use App\Policies\MasterBobotKpiPolicy;
use App\Policies\MasterKonfigurasiKpiPolicy;
use App\Policies\MasterPredikatKinerjaPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\ReferensiKoefisienPolicy;
use App\Policies\ReviewKpiPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Kpi::class, KpiPolicy::class);
        Gate::policy(KpiPeriod::class, KpiPeriodPolicy::class);
        Gate::policy(MasterBobotKpi::class, MasterBobotKpiPolicy::class);
        Gate::policy(MasterKonfigurasiKpi::class, MasterKonfigurasiKpiPolicy::class);
        Gate::policy(MasterPredikatKinerja::class, MasterPredikatKinerjaPolicy::class);
        Gate::policy(ReferensiKoefisien::class, ReferensiKoefisienPolicy::class);
        Gate::policy(ReviewKpi::class, ReviewKpiPolicy::class);
        Gate::policy(ActivityHistory::class, ActivityHistoryPolicy::class);

        Gate::define('management-user', fn (User $user): bool => $user->isAdmin() && $user->hasPermissionTo('management_user.view'));
        Gate::define('import-user', fn (User $user): bool => $user->isAdmin() && $user->hasPermissionTo('management_user.import'));
        Gate::define('manage-role-user', fn (User $user): bool => $user->isAdmin() && $user->hasPermissionTo('role_user.manage'));
        Gate::define('review-kpi-bulk', fn (User $user): bool => ! $user->isAdmin() && $user->hasPermissionTo('review_kpi.bulk'));
        Gate::define('export-kpi', fn (User $user): bool => $user->hasRoleCode('ROLE_MANAGER') && $user->hasPermissionTo('export_kpi.generate'));
    }
}
