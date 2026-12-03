<?php
declare(strict_types=1);
const ROOT = __DIR__ . '/../..';
date_default_timezone_set('Asia/Ho_Chi_Minh');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax']);
session_start();
spl_autoload_register(function($name){foreach(['Core','Models','Controllers'] as $dir){$file=ROOT.'/app/'.$dir.'/'.$name.'.php';if(is_file($file)){require $file;return;}}});
function e($v): string {return htmlspecialchars((string)($v??''),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function url(string $route='dashboard',array $params=[]): string {return 'index.php?'.http_build_query(['r'=>$route]+$params);}
function redirect(string $route,array $params=[]): never {header('Location: '.url($route,$params));exit;}
function csrf(): string {return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function csrf_field(): string {return '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
function verify_csrf(): void {if(!is_string($_POST['csrf']??null)||!hash_equals(csrf(),$_POST['csrf'])){http_response_code(403);exit('Phiên biểu mẫu không hợp lệ. Quay lại và tải lại trang.');}}
function flash(string $message,string $type='success'): void {$_SESSION['flash']=['message'=>$message,'type'=>$type];}
function user(): ?array {return $_SESSION['user']??null;}
function is_admin(): bool {return (user()['role']??'')==='admin';}
function view(string $name,array $data=[]): void {extract($data,EXTR_SKIP);$template=ROOT.'/app/Views/'.$name.'.php';require ROOT.'/app/Views/layout.php';}
function money($v): string {return number_format((float)$v,0,',','.').' đ';}
function abort_request(int $code,string $message): never {http_response_code($code);view('error',['title'=>'Thông báo','message'=>$message]);exit;}
