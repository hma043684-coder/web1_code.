<?php
final class Access {
    public static function canManage(?array $user): bool {
        return in_array($user['role'] ?? '', ['admin', 'hr'], true);
    }
    public static function employeeId(?array $user): int {
        return ($user['role'] ?? '') === 'employee' ? max(0, (int)($user['employee_id'] ?? 0)) : 0;
    }
    public static function personalModules(): array {
        return ['employees', 'contracts', 'attendance', 'leaves', 'payroll', 'shift_assignments', 'overtime', 'kpi', 'rewards'];
    }
    public static function allows(?array $user, string $module, string $action): bool {
        if (!isset(Modules::all()[$module])) return false;
        if (self::canManage($user)) return in_array($action, in_array($module,['leaves','payroll','attendance'],true)?['index','show','export']:['index','show','create','edit','delete','export'], true);
        return self::employeeId($user) > 0 && in_array($module, self::personalModules(), true)
            && in_array($action, ['index','show'], true);
    }
    // Scope is derived only from the authenticated account, never from GET/POST.
    public static function scope(?array $user, string $module): array {
        if (self::canManage($user)) return ['', []];
        if (!self::allows($user, $module, 'index')) return ['1=0', []];
        return [$module === 'employees' ? 't.id = ?' : ($module==='payroll'?'t.employee_id = ? AND t.closed_at IS NOT NULL':'t.employee_id = ?'), [self::employeeId($user)]];
    }
    public static function roleLabel(string $role): string {
        return ['admin'=>'Quản trị viên','hr'=>'Nhân sự (HR)','employee'=>'Nhân viên'][$role] ?? 'Không có quyền';
    }
}
