<?php
final class CrudController {
    public function handle(string $key,string $action): void {
        if(!Access::allows(user(),$key,$action))abort_request(403,'Bạn không có quyền thực hiện thao tác này.');
        $m=Modules::all()[$key]??null;if(!$m)abort_request(404,'Không tìm thấy chức năng.');$model=new Record($key);$options=$model->options();$title=$m['title'];$id=filter_var($_GET['id']??0,FILTER_VALIDATE_INT)?:0;
        if($action==='index'){$q=is_string($_GET['q']??null)?trim($_GET['q']):'';$page=max(1,(int)($_GET['page']??1));$result=$model->listing($q,$page);view('records',compact('key','m','options','title','q','result'));return;}
        if($action==='export'){$this->export($model,$m,$options,$key);return;}
        if($action==='delete'){if(!$id||!$model->find($id))abort_request(404,'Bản ghi không tồn tại.');try{$model->delete($id);flash('Đã xóa bản ghi.');}catch(DomainException $ex){flash($ex->getMessage(),'error');}catch(PDOException $ex){if($ex->getCode()!=='23000')throw $ex;flash('Không thể xóa vì bản ghi đang được sử dụng.','error');}redirect($key);}
        if(!in_array($action,['create','edit','show'],true))abort_request(404,'Không tìm thấy thao tác.');
        $row=$action==='create'?[]:$model->find($id);if($row===null)abort_request(404,'Bản ghi không tồn tại.');
        if($action==='show'){view('detail',compact('key','m','options','title','row'));return;}
        $errors=[];
        if($_SERVER['REQUEST_METHOD']==='POST'){[$data,$errors]=Validator::validate($key,$m['fields'],$_POST,$options);$row=$data;
            if(!$errors){try{$model->save($data,$action==='edit'?$id:0);flash('Đã lưu dữ liệu thành công.');redirect($key);}catch(DomainException $ex){$errors['_']=$ex->getMessage();}catch(PDOException $ex){if($ex->getCode()!=='23000')throw $ex;$errors['_']='Dữ liệu trùng hoặc liên kết không hợp lệ. Kiểm tra mã, nhân viên và kỳ/ngày.';}}}
        view('form',compact('key','m','options','title','row','errors','action','id'));
    }
    private function export(Record $model,array $m,array $options,string $key): void {
        header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="nhanviet-'.$key.'.csv"');$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");$labels=array_map(fn($f)=>$f['label'],$m['fields'])+($m['computed']??[]);fputcsv($out,array_values($labels),',','"','');
        foreach($model->all() as $row){$values=[];foreach($labels as $col=>$label){$v=(string)($options[$col][$row[$col]??'']??$row[$col]??'');if(preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$v))$v="'".$v;$values[]=$v;}fputcsv($out,$values,',','"','');}fclose($out);exit;
    }
}
