<?php
final class AuthController {
    public function login(): void {
        if(user())redirect('dashboard');$error='';$username='';
        if($_SERVER['REQUEST_METHOD']==='POST'){
            verify_csrf();$username=is_string($_POST['username']??null)?trim($_POST['username']):'';$password=is_string($_POST['password']??null)?$_POST['password']:'';
            if(time()<($_SESSION['login_until']??0))$error='Thử lại sau 60 giây.';
            elseif($username===''||$password==='')$error='Nhập tên đăng nhập và mật khẩu.';
            else{$u=(new User)->findByUsername($username);if($u&&$u['active']&&($u['role']!=='employee'||Work::one("SELECT id FROM employees WHERE id=? AND status='Đang làm'",[$u['employee_id']]))&&password_verify($password,$u['password_hash'])){session_regenerate_id(true);$_SESSION=['user'=>['id'=>(int)$u['id'],'name'=>$u['full_name'],'role'=>$u['role'],'employee_id'=>$u['employee_id'] === null ? null : (int)$u['employee_id'],'session_version'=>(int)$u['session_version']]];Work::audit('Đăng nhập');redirect('dashboard');}
                $_SESSION['login_attempts']=($_SESSION['login_attempts']??0)+1;if($_SESSION['login_attempts']>=5){$_SESSION['login_until']=time()+60;$_SESSION['login_attempts']=0;}$error='Tên đăng nhập hoặc mật khẩu không đúng.';}
        }view('login',['title'=>'Đăng nhập','error'=>$error,'username'=>$username]);
    }
    public function logout(): void {Work::audit('Đăng xuất');$_SESSION=[];session_destroy();redirect('login');}
    public function password(): void {
        $error='';if($_SERVER['REQUEST_METHOD']==='POST'){$old=$_POST['old_password']??'';$new=$_POST['new_password']??'';$confirm=$_POST['confirm']??'';$model=new User;$u=$model->find(user()['id']);
            if(!is_string($old)||!password_verify($old,$u['password_hash']))$error='Mật khẩu hiện tại không đúng.';
            elseif(!is_string($new)||strlen($new)<8||strlen($new)>72||$new!==$confirm)$error='Mật khẩu mới cần 8–72 byte và xác nhận trùng khớp.';
            else{$model->changePassword(user()['id'],$new);$_SESSION['user']['session_version']++;Work::audit('Đổi mật khẩu');session_regenerate_id(true);flash('Đổi mật khẩu thành công.');redirect('password');}}
        view('password',['title'=>'Đổi mật khẩu','error'=>$error]);
    }
}
