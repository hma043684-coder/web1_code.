<?php
final class Record {
    private array $module;
    public function __construct(private string $table) {$this->module=Modules::all()[$table]??throw new InvalidArgumentException('Module không hợp lệ');}
    private function db(): PDO {return Database::connection();}
    public function listing(string $q='',int $page=1,int $limit=12): array {
        $where='';$params=[];$joins=[];$search=[];
        foreach($this->module['search'] as $col){$search[]="t.`$col` LIKE ?";$params[]='%'.$q.'%';}
        foreach($this->module['fields'] as $col=>$f){if($f['type']==='relation'){$alias='j_'.$col;$joins[]="LEFT JOIN `{$f['table']}` $alias ON $alias.id=t.`$col`";$search[]="$alias.`{$f['display']}` LIKE ?";$params[]='%'.$q.'%';}}
        if($q!=='')$where=' WHERE ('.implode(' OR ',$search).')';else $params=[];
        [$scope,$scopeParams]=Access::scope(user(),$this->table);
        if($scope!==''){$where.=($where===''?' WHERE ':' AND ').$scope;$params=array_merge($params,$scopeParams);}
        $from=" FROM `{$this->table}` t ".implode(' ',$joins).$where;
        $s=$this->db()->prepare('SELECT COUNT(*)'.$from);$s->execute($params);$total=(int)$s->fetchColumn();
        $page=max(1,min($page,max(1,(int)ceil($total/$limit))));$offset=($page-1)*$limit;
        $s=$this->db()->prepare('SELECT t.*'.$from." ORDER BY t.id DESC LIMIT $limit OFFSET $offset");$s->execute($params);
        return ['rows'=>$s->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>max(1,(int)ceil($total/$limit))];
    }
    public function all(): array {
        [$scope,$params]=Access::scope(user(),$this->table);
        $s=$this->db()->prepare("SELECT t.* FROM `{$this->table}` t".($scope!==''?' WHERE '.$scope:'').' ORDER BY t.id DESC');
        $s->execute($params);return $s->fetchAll();
    }
    public function find(int $id): ?array {
        [$scope,$params]=Access::scope(user(),$this->table);
        $s=$this->db()->prepare("SELECT t.* FROM `{$this->table}` t WHERE t.id=?".($scope!==''?' AND '.$scope:''));
        $s->execute(array_merge([$id],$params));return $s->fetch()?:null;
    }
    public function options(): array {
        $out=[];
        foreach($this->module['fields'] as $key=>$f){
            if($f['type']!=='relation')continue;
            $sql="SELECT id, `{$f['display']}` AS label FROM `{$f['table']}`";$params=[];
            if(!Access::canManage(user())){
                $id=Access::employeeId(user());
                if(!$id || !Access::allows(user(),$this->table,'index')){$sql.=' WHERE 1=0';}
                elseif($f['table']==='employees'){$sql.=' WHERE id=?';$params=[$id];}
                elseif($key==='shift_id' && $this->table==='shift_assignments'){$sql.=' WHERE id IN (SELECT shift_id FROM shift_assignments WHERE employee_id=?)';$params=[$id];}
                elseif(in_array($key,['department_id','position_id'],true)){$sql.=" WHERE id=(SELECT `$key` FROM employees WHERE id=?)";$params=[$id];}
                else{$sql.=' WHERE 1=0';}
            }
            $s=$this->db()->prepare($sql.' ORDER BY label');$s->execute($params);$out[$key]=array_column($s->fetchAll(),'label','id');
        }
        return $out;
    }
    public function save(array $data,int $id=0): void {
        Work::transaction(function()use($data,$id){$this->saveInside($data,$id);});
    }
    private function guardPeriod(?array $old,array $new=[]): void {
        if($this->table==='work_shifts' && $old && Work::one('SELECT id FROM shift_assignments WHERE shift_id=? LIMIT 1',[$old['id']]))throw new DomainException('Ca đã phân công; hãy tạo ca mới thay vì sửa/xóa.');
        if(!in_array($this->table,['shift_assignments','overtime'],true))return;
        $ids=[];foreach([$old,$new] as $r)if(!empty($r['employee_id']))$ids[]=(int)$r['employee_id'];$ids=array_unique($ids);sort($ids);foreach($ids as $emp)Work::employee($emp,true);
        foreach([$old,$new] as $r)if(!empty($r['employee_id'])&&!empty($r['work_date'])){Work::assertOpen((int)$r['employee_id'],$r['work_date']);if($this->table==='shift_assignments'&&Work::one('SELECT id FROM attendance WHERE employee_id=? AND work_date=? AND check_in IS NOT NULL',[$r['employee_id'],$r['work_date']]))throw new DomainException('Không đổi ca đã check-in.');}
    }
    private function saveInside(array $data,int $id): void {
        if(!Access::allows(user(),$this->table,$id?'edit':'create'))throw new LogicException('Không có quyền ghi dữ liệu');
        $this->guardPeriod($id?$this->find($id):null,$data);$cols=array_keys($data);if(array_diff($cols,array_keys($this->module['fields'])))throw new InvalidArgumentException('Cột không hợp lệ');
        if($id){$sql="UPDATE `{$this->table}` SET ".implode(',',array_map(fn($c)=>"`$c`=?",$cols)).' WHERE id=?';$values=[...array_values($data),$id];}
        else{$sql="INSERT INTO `{$this->table}` (`".implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')';$values=array_values($data);}
        $this->db()->prepare($sql)->execute($values);
        Work::audit($id?'Cập nhật':'Thêm mới',$this->table.' #'.($id?:$this->db()->lastInsertId()));
    }
    public function delete(int $id): void {Work::transaction(function()use($id){if(!Access::allows(user(),$this->table,'delete'))throw new LogicException('Không có quyền xóa dữ liệu');$this->guardPeriod($this->find($id));$this->db()->prepare("DELETE FROM `{$this->table}` WHERE id=?")->execute([$id]);Work::audit('Xóa',$this->table.' #'.$id);});}
}
