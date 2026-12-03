<?php
final class Database {
    private static ?PDO $pdo=null;
    public static function connection(): PDO {
        if(!self::$pdo){$c=require ROOT.'/config/database.php';self::$pdo=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);self::$pdo->exec("SET time_zone = '+07:00'");}
        return self::$pdo;
    }
}
