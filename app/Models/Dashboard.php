<?php
final class Dashboard {
    public function stats(): array {
        if(!Access::canManage(user()))throw new LogicException('Không có quyền xem thống kê toàn hệ thống');
        $db=Database::connection();$month=date('Y-m');$today=date('Y-m-d');
        $counts=[];foreach(['employees','departments','positions'] as $t)$counts[$t]=(int)$db->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        $counts['active']=(int)$db->query("SELECT COUNT(*) FROM employees WHERE status='Đang làm'")->fetchColumn();
        $counts['pending']=(int)$db->query("SELECT COUNT(*) FROM leaves WHERE status='Chờ duyệt'")->fetchColumn();
        $s=$db->prepare('SELECT COALESCE(SUM(net_salary),0) FROM payroll WHERE pay_month=?');$s->execute([$month]);$counts['payroll']=$s->fetchColumn();
        $s=$db->prepare("SELECT COUNT(*) FROM attendance WHERE work_date=? AND status='Có mặt'");$s->execute([$today]);$counts['present']=(int)$s->fetchColumn();
        $departments=$db->query("SELECT d.name,COUNT(e.id) AS total FROM departments d LEFT JOIN employees e ON e.department_id=d.id AND e.status='Đang làm' GROUP BY d.id,d.name ORDER BY total DESC,d.name")->fetchAll();
        $recent=$db->query('SELECT e.code,e.full_name,e.status,d.name AS department FROM employees e JOIN departments d ON e.department_id=d.id ORDER BY e.id DESC LIMIT 5')->fetchAll();
        $s=$db->prepare("SELECT c.code,e.full_name,c.end_date FROM contracts c JOIN employees e ON c.employee_id=e.id WHERE c.status='Hiệu lực' AND c.end_date BETWEEN ? AND ? ORDER BY c.end_date LIMIT 8");$s->execute([$today,date('Y-m-d',strtotime('+30 days'))]);
        return ['counts'=>$counts,'departments'=>$departments,'recent'=>$recent,'expiring'=>$s->fetchAll(),'month'=>$month];
    }
}
