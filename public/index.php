<?php
declare(strict_types=1);
require __DIR__.'/../app/Core/bootstrap.php';
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');header('Cache-Control: no-store');
$route=is_string($_GET['r']??null)?$_GET['r']:'dashboard';$action=is_string($_GET['a']??null)?$_GET['a']:'index';$method=$_SERVER['REQUEST_METHOD'];
try {
    if(!in_array($method,['GET','POST'],true))abort_request(405,'Phương thức không được hỗ trợ.');
    if($route==='login'){(new AuthController)->login();exit;}
    if(!user())redirect('login');if(time()-(int)($_SESSION['last_activity']??time())>1800){$_SESSION=[];session_destroy();redirect('login');}$_SESSION['last_activity']=time();
    $current=(new User)->find(user()['id']);if(!$current||!$current['active']||(int)($current['session_version']??0)!==(int)(user()['session_version']??0)){$_SESSION=[];session_destroy();redirect('login');}$_SESSION['user']=['id'=>(int)$current['id'],'name'=>$current['full_name'],'role'=>$current['role'],'employee_id'=>$current['employee_id'] === null ? null : (int)$current['employee_id'],'session_version'=>(int)$current['session_version']];
    if(Access::employeeId(user()) && !Work::one("SELECT id FROM employees WHERE id=? AND status='Đang làm'",[Access::employeeId(user())])){$_SESSION=[];session_destroy();redirect('login');}
    if($method==='POST')verify_csrf();
    if($route==='logout'){if($method!=='POST')abort_request(405,'Yêu cầu POST.');(new AuthController)->logout();}
    if($route==='password'){(new AuthController)->password();exit;}
    if($route==='work'){(new WorkController)->handle(is_string($_GET['p']??null)?$_GET['p']:'home');exit;}
    if($route==='dashboard'){if($method!=='GET')abort_request(405,'Yêu cầu GET.');if(!Access::canManage(user())){if(!Access::employeeId(user()))abort_request(403,'Tài khoản chưa được liên kết hồ sơ nhân viên. Liên hệ quản trị viên.');redirect('work',['p'=>'home']);}view('dashboard',['title'=>'Tổng quan']+(new Dashboard)->stats());exit;}
    if($route==='users'){if(!in_array($action,['index','toggle','reset'],true)||(in_array($action,['toggle','reset'],true)&&$method!=='POST'))abort_request(405,'Thao tác không hợp lệ.');(new UserController)->handle($action);exit;}
    if(isset(Modules::all()[$route])){if(!in_array($action,['index','show','create','edit','delete','export'],true))abort_request(404,'Không tìm thấy thao tác.');if(($action==='delete'&&$method!=='POST')||($method==='POST'&&!in_array($action,['create','edit','delete'],true)))abort_request(405,'Phương thức không hợp lệ.');if(!Access::allows(user(),$route,$action))abort_request(403,'Bạn không có quyền thực hiện thao tác này.');(new CrudController)->handle($route,$action);exit;}
    abort_request(404,'Không tìm thấy trang.');
} catch(Throwable $ex){error_log((string)$ex);http_response_code(500);view('error',['title'=>'Lỗi hệ thống','message'=>'Không thể xử lý yêu cầu. Kiểm tra MySQL, cấu hình database và đã nhập SQL cài mới hoặc upgrade_v3.sql hay chưa.']);}
