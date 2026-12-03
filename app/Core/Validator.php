<?php
final class Validator {
    public static function validate(string $module,array $fields,array $input,array $options): array {
        $data=[];$errors=[];
        foreach($fields as $key=>$f){$v=is_scalar($input[$key]??null)?trim((string)$input[$key]):'';$data[$key]=$v;
            if($v===''){if($f['required'])$errors[$key]='Vui lòng nhập '.$f['label'].'.';else $data[$key]=null;continue;}
            $type=$f['type'];$invalid=false;
            if(in_array($type,['text','textarea','email','tel'],true)){$len=preg_match_all('/./us',$v);$invalid=$len===false||$len>($f['max']??255);}
            if($type==='email')$invalid=$invalid||!filter_var($v,FILTER_VALIDATE_EMAIL);
            if($type==='tel')$invalid=$invalid||!preg_match('/^[0-9+(). -]{7,20}$/D',$v);
            if($type==='date'){$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);$invalid=!$d||$d->format('Y-m-d')!==$v||$v<'1900-01-01'||$v>'2100-12-31';}
            if($type==='time')$invalid=!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::00)?$/D',$v);
            if($type==='month')$invalid=!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$v);
            if($type==='number')$invalid=!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||(float)$v>($f['max']??1000000000)||!preg_match(isset($f['step'])?'/^\d+(?:\.[05]0?)?$/D':'/^\d+$/D',$v);
            if($type==='select')$invalid=!array_key_exists($v,$f['options']);
            if($type==='relation')$invalid=!ctype_digit($v)||!array_key_exists($v,$options[$key]??[]);
            if($invalid)$errors[$key]=$f['label'].' không hợp lệ.';
        }
        if(isset($data['start_date'],$data['end_date'])&&$data['end_date']<$data['start_date'])$errors['end_date']='Ngày kết thúc phải từ ngày bắt đầu trở đi.';
        if($module==='employees'&&!empty($data['birth_date'])&&$data['birth_date']>date('Y-m-d'))$errors['birth_date']='Ngày sinh không được ở tương lai.';
        if($module==='contracts'&&($data['contract_type']??'')==='Xác định thời hạn'&&empty($data['end_date']))$errors['end_date']='Hợp đồng xác định thời hạn cần ngày kết thúc.';
        if($module==='attendance'&&($data['status']??'')!=='Có mặt'&&(float)($data['hours']??0)!==0.0)$errors['hours']='Vắng mặt hoặc nghỉ phép phải có 0 giờ công.';
        if($module==='payroll'&&(float)($data['deduction']??0)>(float)($data['base_salary']??0)+(float)($data['allowance']??0))$errors['deduction']='Khấu trừ không vượt tổng lương và phụ cấp.';
        if($module==='work_shifts' && isset($data['start_time'],$data['end_time']) && (substr($data['end_time'],0,5)<=substr($data['start_time'],0,5) || (strtotime($data['end_time'])-strtotime($data['start_time']))/60 <= (int)($data['break_minutes']??0)))$errors['end_time']='Ca phải trong ngày, thời gian nghỉ nhỏ hơn độ dài ca.';
        return [$data,$errors];
    }
}
