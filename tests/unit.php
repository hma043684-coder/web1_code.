<?php
require __DIR__.'/../app/Core/Modules.php';require __DIR__.'/../app/Core/Access.php';require __DIR__.'/../app/Core/Validator.php';
$pass=0;$fail=0;function test(string $name,bool $ok): void {global $pass,$fail;echo ($ok?'PASS':'FAIL')." $name\n";if($ok)$pass++;else $fail++;}
function errors(string $key,array $input,array $options=[]): array {return Validator::validate($key,Modules::all()[$key]['fields'],$input,$options)[1];}
$opt=['employee_id'=>[1=>'Mẫu']];
$employee=['code'=>'NV100','full_name'=>'Nguyễn An','gender'=>'Nam','birth_date'=>'2000-01-01','email'=>'an@example.com','phone'=>'0900000000','department_id'=>'1','position_id'=>'1','hire_date'=>'2025-01-01','base_salary'=>'10000000','status'=>'Đang làm'];$eo=['department_id'=>[1=>'PB'],'position_id'=>[1=>'CV']];
test('13 modules',count(Modules::all())===13);
test('Valid employee',!errors('employees',$employee,$eo));
test('Missing name',isset(errors('employees',array_replace($employee,['full_name'=>'']),$eo)['full_name']));
test('Invalid email',isset(errors('employees',array_replace($employee,['email'=>'not-email']),$eo)['email']));
test('Invalid FK',isset(errors('employees',array_replace($employee,['department_id'=>'99']),$eo)['department_id']));
test('Invalid date',isset(errors('employees',array_replace($employee,['hire_date'=>'2025-02-30']),$eo)['hire_date']));
test('Negative salary',isset(errors('employees',array_replace($employee,['base_salary'=>'-1']),$eo)['base_salary']));
$a=['employee_id'=>'1','work_date'=>'2026-12-01','status'=>'Có mặt','hours'=>'7.5'];test('Valid attendance',!errors('attendance',$a,$opt));test('Absent hours rejected',isset(errors('attendance',array_replace($a,['status'=>'Vắng mặt']),$opt)['hours']));test('Hours > 24 rejected',isset(errors('attendance',array_replace($a,['hours'=>'25']),$opt)['hours']));
$l=['employee_id'=>'1','start_date'=>'2026-12-02','end_date'=>'2026-12-01','reason'=>'Mẫu','status'=>'Chờ duyệt'];test('Leave date order',isset(errors('leaves',$l,$opt)['end_date']));
$c=['code'=>'HD100','employee_id'=>'1','contract_type'=>'Xác định thời hạn','start_date'=>'2026-12-01','status'=>'Hiệu lực'];test('Fixed contract end required',isset(errors('contracts',$c,$opt)['end_date']));
$p=['employee_id'=>'1','pay_month'=>'2026-12','base_salary'=>'10000000','allowance'=>'1000000','deduction'=>'200000'];test('Valid payroll',!errors('payroll',$p,$opt));test('Excess deduction rejected',isset(errors('payroll',array_replace($p,['deduction'=>'12000000']),$opt)['deduction']));test('Invalid month',isset(errors('payroll',array_replace($p,['pay_month'=>'2026-13']),$opt)['pay_month']));
$sql=file_get_contents(__DIR__.'/../database/nhanviet.sql');preg_match("/\('admin','Quản trị viên','([^']+)'/u",$sql,$m);test('Seed admin hash',isset($m[1])&&password_verify('Admin@123',$m[1]));preg_match("/\('hr','[^']+','([^']+)'/u",$sql,$m);test('Seed HR hash',isset($m[1])&&password_verify('NhanSu@123',$m[1]));
$nv=['role'=>'employee','employee_id'=>1];$other=['role'=>'employee','employee_id'=>2];
foreach(Access::personalModules() as $key){
    test("Employee read $key",Access::allows($nv,$key,'index')&&Access::allows($nv,$key,'show'));
    test("Employee mutation/export denied $key",!array_filter(['create','edit','delete','export'],fn($action)=>Access::allows($nv,$key,$action)));
    test("Employee ownership scope $key",Access::scope($nv,$key)===[$key==='employees'?'t.id = ?':($key==='payroll'?'t.employee_id = ? AND t.closed_at IS NOT NULL':'t.employee_id = ?'),[1]]&&Access::scope($other,$key)===[$key==='employees'?'t.id = ?':($key==='payroll'?'t.employee_id = ? AND t.closed_at IS NOT NULL':'t.employee_id = ?'),[2]]);
}
test('Employee no department/position list',!Access::allows($nv,'departments','index')&&!Access::allows($nv,'positions','index'));
test('Unlinked employee denied',!Access::allows(['role'=>'employee'],'employees','show')&&Access::scope(['role'=>'employee'],'employees')===['1=0',[]]);
test('Unknown role denied',!Access::allows(['role'=>'other','employee_id'=>1],'employees','index'));
test('Unauthenticated denied',!Access::allows(null,'employees','index'));
foreach(['admin','hr'] as $role){$u=['role'=>$role];test("$role full CRUD",Access::allows($u,'employees','create')&&Access::allows($u,'employees','edit')&&Access::allows($u,'employees','delete')&&Access::scope($u,'employees')===['',[]]);}
foreach(['nv001','nv002'] as $name){preg_match("/SELECT '$name',full_name,'([^']+)'/u",$sql,$m);test("Seed $name hash",isset($m[1])&&password_verify('NhanVien@123',$m[1]));}
require __DIR__.'/../app/Models/Work.php';require __DIR__.'/../app/Core/Payslip.php';
foreach(['attendance','leaves','payroll'] as $k)test("Workflow only: $k",!Access::allows(['role'=>'admin'],$k,'edit')&&!Access::allows(['role'=>'hr'],$k,'delete'));
foreach(['recruitment','work_shifts'] as $k)test("Employee denied $k",!Access::allows($nv,$k,'index'));
$shift=['code'=>'CA1','name'=>'Ca sáng','start_time'=>'08:00','end_time'=>'17:00','break_minutes'=>'60'];test('Valid shift',!errors('work_shifts',$shift));test('Overnight rejected',isset(errors('work_shifts',array_replace($shift,['end_time'=>'06:00']))['end_time']));test('Invalid break rejected',isset(errors('work_shifts',array_replace($shift,['end_time'=>'08:30']))['end_time']));
test('KPI max 100',isset(errors('kpi',['employee_id'=>'1','pay_month'=>'2026-12','score'=>'101'],$opt)['score']));
$c=Work::calculate(10000000,80,160,8,500000,100000);test('Payroll base', $c['base']===5000000.0);test('OT 150 percent', $c['overtime']===750000.0);test('Net salary',$c['net']===6150000.0);test('Cap base at full month',Work::calculate(1000,200,160,0,0,0)['base']===1000.0);test('Zero hours',Work::calculate(1000,0,160,0,0,0)['net']===0.0);
try{Work::calculate(1000,1,0,0,0,0);test('Reject zero standard',false);}catch(DomainException $e){test('Reject zero standard',true);}
try{Work::calculate(1000,1,160,0,0,1000);test('Reject excess deduction',false);}catch(DomainException $e){test('Reject excess deduction',true);}
try{Work::date('2026-02-30');test('Reject invalid date',false);}catch(DomainException $e){test('Reject invalid date',true);}
test('Month bounds',Work::bounds('2026-12')===['2026-12-01','2027-01-01']);test('Shift hours',Work::shiftHours($shift)===8.0);
$sample=['pay_month'=>'2026-11','base_salary'=>5000000,'allowance'=>1250000,'deduction'=>100000,'net_salary'=>6150000,'overtime_pay'=>750000,'closed_at'=>'2026-12-01 08:00:00','work_hours'=>80,'standard_hours'=>160];$pdf=Payslip::render($sample,['code'=>'NV001','full_name'=>'Nguyễn Minh Anh']);test('PDF header and EOF',str_starts_with($pdf,'%PDF-1.4')&&str_ends_with($pdf,"%%EOF\n"));test('PDF salary',str_contains($pdf,'6.150.000'));
$migration=file_get_contents(__DIR__.'/../database/upgrade_v3.sql');test('No destructive migration SQL',!preg_match('/^\s*(DROP|DELETE|TRUNCATE|UPDATE|INSERT)\b/im',$migration));test('9 additive tables',substr_count($migration,'CREATE TABLE IF NOT EXISTS')===9);test('Backup no users or audit',!array_intersect(Work::backupTables(),['users','audit_logs']));
echo "$pass passed, $fail failed\n";exit($fail?1:0);
