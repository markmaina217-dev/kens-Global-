<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'system.settings.manage' => ['Manage system settings', 'system'],
            'staff.manage' => ['Manage staff accounts', 'staff'],
            'role.manage' => ['Assign roles and permissions', 'security'],
            'candidate.profile.view' => ['View candidate profiles', 'candidates'],
            'candidate.profile.update' => ['Update candidate profiles', 'candidates'],
            'candidate.profile.review' => ['Approve or reject candidate profiles', 'candidates'],
            'candidate.profile.view_assigned' => ['View assigned candidates', 'candidates'],
            'employer.profile.create' => ['Create employer profiles', 'employers'],
            'employer.profile.view' => ['View employer profiles', 'employers'],
            'employer.profile.update' => ['Update employer profiles', 'employers'],
            'employer.profile.verify' => ['Verify employer profiles', 'employers'],
            'job_request.create' => ['Submit workforce requests', 'recruitment'],
            'job_request.view' => ['View workforce requests', 'recruitment'],
            'job_request.approve' => ['Approve workforce requests', 'recruitment'],
            'job_request.update' => ['Update workforce requests', 'recruitment'],
            'job_application.create' => ['Apply for opportunities', 'recruitment'],
            'job_application.view' => ['View job applications', 'recruitment'],
            'job_application.update' => ['Update recruitment progress', 'recruitment'],
            'job_application.shortlist' => ['Shortlist candidates', 'recruitment'],
            'document.upload' => ['Upload worker documents', 'documents'],
            'document.view' => ['View authorized worker documents', 'documents'],
            'document.verify' => ['Verify worker documents', 'documents'],
            'interview.manage' => ['Schedule and manage interviews', 'recruitment'],
            'offer.manage' => ['Issue and manage employment offers', 'recruitment'],
            'deployment.view' => ['View authorized deployment records', 'deployment'],
            'deployment.manage' => ['Manage deployment progress', 'deployment'],
            'worker_challenge.create' => ['Submit a worker welfare report', 'welfare'],
            'worker_challenge.view_own' => ['View own welfare reports', 'welfare'],
            'worker_challenge.view_assigned' => ['View assigned welfare cases', 'welfare'],
            'worker_challenge.view_unassigned' => ['View unassigned welfare cases', 'welfare'],
            'worker_challenge.view_all' => ['View all welfare cases', 'welfare'],
            'worker_challenge.assign' => ['Assign welfare cases', 'welfare'],
            'worker_challenge.update' => ['Update welfare cases', 'welfare'],
            'worker_challenge.respond' => ['Send worker-visible welfare updates', 'welfare'],
            'worker_challenge.escalate' => ['Escalate welfare cases', 'welfare'],
            'finance.view' => ['View authorized financial records', 'finance'],
            'finance.manage' => ['Manage invoices and payments', 'finance'],
            'audit.view' => ['View audit records', 'audit'],
            'reports.view' => ['View authorized operational reports', 'reports'],
            'notifications.manage' => ['Manage notification settings', 'notifications'],
        ];

        $permissionIds = [];
        foreach ($permissions as $name => [$label, $module]) {
            $permissionIds[$name] = Permission::updateOrCreate(['name' => $name], ['label' => $label, 'module' => $module])->id;
        }

        $all = array_values($permissionIds);
        $roles = [
            'super_admin' => ['Super Administrator', false, $all],
            'recruitment_manager' => ['Recruitment Manager', false, $this->ids($permissionIds, ['staff.manage', 'candidate.profile.view', 'candidate.profile.update', 'candidate.profile.review', 'employer.profile.view', 'job_request.view', 'job_request.approve', 'job_request.update', 'job_application.view', 'job_application.update', 'job_application.shortlist', 'interview.manage', 'offer.manage', 'reports.view'])],
            'recruitment_officer' => ['Recruitment Officer', false, $this->ids($permissionIds, ['candidate.profile.view', 'candidate.profile.update', 'job_request.view', 'job_application.view', 'job_application.update', 'document.upload', 'interview.manage'])],
            'vetting_documentation_officer' => ['Vetting and Documentation Officer', false, $this->ids($permissionIds, ['candidate.profile.view', 'candidate.profile.update', 'document.view', 'document.verify'])],
            'deployment_officer' => ['Deployment Officer', false, $this->ids($permissionIds, ['candidate.profile.view', 'document.view', 'deployment.view', 'deployment.manage', 'offer.manage'])],
            'welfare_officer' => ['Welfare Officer', false, $this->ids($permissionIds, ['worker_challenge.view_assigned', 'worker_challenge.view_unassigned', 'worker_challenge.assign', 'worker_challenge.update', 'worker_challenge.respond', 'worker_challenge.escalate'])],
            'finance_officer' => ['Finance Officer', false, $this->ids($permissionIds, ['finance.view', 'finance.manage', 'reports.view'])],
            'compliance_officer' => ['Compliance and Quality Assurance Officer', false, $this->ids($permissionIds, ['employer.profile.view', 'employer.profile.verify', 'document.view', 'deployment.view', 'audit.view', 'reports.view'])],
            'customer_support_officer' => ['Customer Support Officer', false, $this->ids($permissionIds, ['candidate.profile.view', 'employer.profile.view'])],
            'candidate' => ['Candidate / Job Applicant', true, $this->ids($permissionIds, ['candidate.profile.view', 'candidate.profile.update', 'job_application.create', 'document.upload', 'document.view'])],
            'deployed_worker' => ['Deployed Worker', true, $this->ids($permissionIds, ['candidate.profile.view', 'candidate.profile.update', 'document.upload', 'document.view', 'deployment.view', 'worker_challenge.create', 'worker_challenge.view_own', 'worker_challenge.respond'])],
            'employer_admin' => ['Employer Administrator', true, $this->ids($permissionIds, ['employer.profile.create', 'employer.profile.view', 'employer.profile.update', 'job_request.create', 'job_request.view', 'job_application.view', 'job_application.shortlist', 'interview.manage', 'offer.manage', 'deployment.view', 'finance.view'])],
            'employer_recruitment_officer' => ['Employer Recruitment Officer', true, $this->ids($permissionIds, ['employer.profile.view', 'job_request.create', 'job_request.view', 'job_application.view', 'job_application.shortlist', 'interview.manage', 'offer.manage', 'deployment.view'])],
            // Partner accounts remain unscoped until explicit candidate/application
            // assignment support is enabled. Granting global list permissions leaks PII.
            'recruitment_partner' => ['International Recruitment Partner', true, $this->ids($permissionIds, [])],
            'welfare_partner' => ['Embassy / Authorized Welfare Partner', true, $this->ids($permissionIds, ['worker_challenge.respond'])],
        ];

        foreach ($roles as $name => [$label, $external, $ids]) {
            Role::updateOrCreate(['name' => $name], ['label' => $label, 'is_external' => $external, 'is_system' => true])
                ->permissions()->sync($ids);
        }

        $adminRole = Role::query()->where('name', 'super_admin')->firstOrFail();
        User::query()->whereIn('role', ['admin', 'super_admin'])->each(function (User $user) use ($adminRole): void {
            $user->roles()->syncWithoutDetaching([$adminRole->id => ['assigned_at' => now()]]);
        });
    }

    /** @param array<string, int> $permissionIds @param list<string> $names @return list<int> */
    private function ids(array $permissionIds, array $names): array
    {
        return array_map(fn (string $name): int => $permissionIds[$name], $names);
    }
}
