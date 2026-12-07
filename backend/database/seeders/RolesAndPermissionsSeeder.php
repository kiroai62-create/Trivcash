<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Production-safe. Idempotent. */
class RolesAndPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'dashboard.view' => 'View the admin dashboard',
        'users.view' => 'View customer account summaries',
        'users.manage' => 'Suspend and reinstate customers',
        'catalogue.view' => 'View issuers, cards, programmes, categories, merchants',
        'catalogue.manage' => 'Edit issuers, cards, programmes, categories, merchants',
        'rules.view' => 'View reward rules',
        'rules.edit' => 'Draft and submit reward rules',
        'rules.publish' => 'Review, publish, disable and roll back reward rules',
        'offers.manage' => 'Manage offers and gift card details',
        'transfers.manage' => 'Manage points transfer rules',
        'plans.manage' => 'Manage plans, prices and entitlements',
        'partners.manage' => 'Manage affiliate partners and sponsored placements',
        'support.view' => 'View support tickets',
        'support.reply' => 'Reply to and update support tickets',
        'content.manage' => 'Manage pages and FAQs',
        'announcements.manage' => 'Manage announcements',
        'audit.view' => 'View the audit log',
        'flags.manage' => 'Change feature flags',
        'jobs.view' => 'View background jobs',
        'jobs.manage' => 'Retry failed jobs',
        'integrations.view' => 'View integration status',
        'integrations.manage' => 'Enable, disable and health-check integrations',
        'admins.manage' => 'Manage admin accounts and roles',
    ];

    public const ROLES = [
        'super_admin' => ['Super admin', 'Full access. Keep to a minimum number of people.', ['*']],
        'content_editor' => ['Content editor', 'Maintains the catalogue and drafts rules. Cannot publish rules.', ['dashboard.view', 'catalogue.view', 'catalogue.manage', 'rules.view', 'rules.edit', 'offers.manage', 'transfers.manage', 'content.manage', 'announcements.manage']],
        'rules_reviewer' => ['Rules reviewer', 'Reviews and publishes rules drafted by others.', ['dashboard.view', 'catalogue.view', 'rules.view', 'rules.publish']],
        'support_agent' => ['Support agent', 'Handles support tickets. Sees account summaries only.', ['dashboard.view', 'support.view', 'support.reply', 'users.view']],
        'finance' => ['Finance', 'Manages plans and partner relationships.', ['dashboard.view', 'plans.manage', 'partners.manage', 'users.view', 'jobs.view']],
        'auditor' => ['Auditor (read-only)', 'Read-only access to logs and status.', ['dashboard.view', 'audit.view', 'jobs.view', 'integrations.view', 'catalogue.view', 'rules.view']],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $key => $description) {
            Permission::updateOrCreate(['key' => $key], ['description' => $description]);
        }
        $all = Permission::pluck('id', 'key');
        foreach (self::ROLES as $key => [$name, $description, $perms]) {
            $role = Role::updateOrCreate(['key' => $key], ['name' => $name, 'description' => $description]);
            $role->permissions()->sync($perms === ['*'] ? $all->values() : $all->only($perms)->values());
        }
    }
}
