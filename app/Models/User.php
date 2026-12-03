<?php
final class User {
    public function findByUsername(string $username): ?array {$s=Database::connection()->prepare('SELECT * FROM users WHERE username=?');$s->execute([$username]);return $s->fetch()?:null;}
    public function find(int $id): ?array {$s=Database::connection()->prepare('SELECT * FROM users WHERE id=?');$s->execute([$id]);return $s->fetch()?:null;}
    public function all(): array {return Database::connection()->query('SELECT u.id,u.username,u.full_name,u.role,u.active,u.employee_id,e.code AS employee_code FROM users u LEFT JOIN employees e ON e.id=u.employee_id ORDER BY u.id')->fetchAll();}
    public function create(string $username,string $name,string $role,string $password, ?int $employeeId=null): void {Database::connection()->prepare('INSERT INTO users(username,full_name,role,password_hash,employee_id) VALUES (?,?,?,?,?)')->execute([$username,$name,$role,password_hash($password,PASSWORD_DEFAULT),$employeeId]);}
    public function changePassword(int $id,string $password): void {Database::connection()->prepare('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$id]);}
    public function toggle(int $id): void {Database::connection()->prepare('UPDATE users SET active=1-active,session_version=session_version+1 WHERE id=?')->execute([$id]);}
}
