<?php

namespace App\Models;

use App\Actions\Subscriptions\EnsureWithinPlanLimits;
use App\Enums\Permission;
use App\Enums\TenantType;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Anyone inside a tenant: staff, students and guardians. Lives in the tenant's own database.
 *
 * @property UserRole $role
 * @property Collection<int, Permission>|null $permissions
 */
#[Fillable(['name', 'phone', 'email', 'role', 'permissions', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Plan limits are checked here so that every way of adding people (forms, imports) respects them.
     */
    protected static function booted(): void
    {
        static::creating(fn (self $user) => app(EnsureWithinPlanLimits::class)->handle($user));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'dashboard' && $this->role->isStaff();
    }

    public function getFilamentName(): string
    {
        return $this->name;
    }

    public function isOwner(): bool
    {
        return $this->role === UserRole::Owner;
    }

    /**
     * @return HasMany<StudyGroup, $this>
     */
    public function taughtGroups(): HasMany
    {
        return $this->hasMany(StudyGroup::class, 'teacher_id');
    }

    /**
     * Students and guardians sign in to the portal, not the dashboard.
     */
    public function isPortalUser(): bool
    {
        return in_array($this->role, [UserRole::Student, UserRole::Guardian], strict: true);
    }

    /**
     * The students this user follows in the portal: a student sees themself, a guardian their children.
     *
     * @return Builder<Student>
     */
    public function portalStudents(): Builder
    {
        return match ($this->role) {
            UserRole::Student => Student::query()->whereKey($this->getKey()),
            UserRole::Guardian => Student::query()->whereIn('users.id', DB::table('guardian_student')->where('guardian_id', $this->getKey())->select('student_id')),
            default => Student::query()->whereKey([]),
        };
    }

    public function follows(Student $student): bool
    {
        return $this->isPortalUser() && $this->portalStudents()->whereKey($student->getKey())->exists();
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->isOwner() || (bool) $this->permissions?->contains($permission);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function staff(Builder $query): void
    {
        $query->whereIn('role', array_filter(UserRole::cases(), fn (UserRole $role): bool => $role->isStaff()));
    }

    /**
     * Users who can be assigned to teach a group. Independent teachers teach their own groups.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function teachers(Builder $query): void
    {
        $roles = [UserRole::Teacher];

        if (tenancy()->tenant?->type === TenantType::Teacher) {
            $roles[] = UserRole::Owner;
        }

        $query->whereIn('role', $roles);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'permissions' => AsEnumCollection::of(Permission::class),
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
