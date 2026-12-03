<?php
final class UserController {
    public function handle(string $action): void {
        if(!is_admin())abort_request(403,'Chỉ quản trị viên được quản lý tài khoản.');$model=new User;$error='';
        if($action==='reset'){ $id=(int)($_POST['id']??0);$new=$_POST['password']??null;$target=$model->find($id);if(!$target||$id===user()['id']||$target['role']==='admin'||!is_string($new)||strlen($new)<8||strlen($new)>72)flash('Chỉ đặt lại mật khẩu HR/nhân viên khác, 8–72 byte.','error');else{$model->changePassword($id,$new);Work::audit('Đặt lại mật khẩu','TK #'.$id);flash('Đã đặt lại mật khẩu và hủy phiên cũ.');}redirect('users');}
        if($action==='toggle'){ $id=(int)($_POST['id']??0);if($id===user()['id'])flash('Không thể khóa tài khoản đang đăng nhập.','error');elseif($model->find($id)){$model->toggle($id);Work::audit('Đổi trạng thái tài khoản','TK #'.$id);flash('Đã cập nhật trạng thái.');}redirect('users');}
        if($action==='index'&&$_SERVER['REQUEST_METHOD']==='POST'){
            $username=trim(is_string($_POST['username']??null)?$_POST['username']:'');$name=trim(is_string($_POST['full_name']??null)?$_POST['full_name']:'');$role=$_POST['role']??'';$password=$_POST['password']??'';$employeeId=$role==='employee'?(filter_var($_POST['employee_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:null):null;
            if(!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/D',$username)||$name===''||preg_match_all('/./us',$name)>120||!in_array($role,['admin','hr','employee'],true)||!is_string($password)||strlen($password)<8||strlen($password)>72)$error='Thông tin không hợp lệ. Tên đăng nhập 3–40 ký tự; mật khẩu 8–72 byte.';
            elseif($role==='employee'&&(!$employeeId||!($employee=(new Record('employees'))->find($employeeId))))$error='Hãy chọn hồ sơ nhân viên hợp lệ.';
            else{try{$model->create($username,$role==='employee'?$employee['full_name']:$name,$role,$password,$employeeId);Work::audit('Tạo tài khoản',$username);flash('Tạo tài khoản thành công.');redirect('users');}catch(PDOException $ex){if($ex->getCode()!=='23000')throw $ex;$error='Tên đăng nhập đã tồn tại hoặc hồ sơ nhân viên đã được cấp tài khoản.';}}
        }
        view('users',['title'=>'Tài khoản','users'=>$model->all(),'error'=>$error,'employees'=>(new Record('employees'))->all()]);
    }
}
