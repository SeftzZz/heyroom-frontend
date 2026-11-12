<?php
namespace App\Libraries\Sql;
use PDO;
use RuntimeException;
/** SQL compatibility store. Explicit construction only; no production driver switch. */
class DocumentStore
{
    public function __construct(private PDO $db) {
        $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'){
            $db->setAttribute(PDO::ATTR_EMULATE_PREPARES,false);
            $db->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            $db->exec("SET time_zone = '+00:00'");
        }
    }
    public static function encode(mixed $value): string {return json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);}
    public static function digest(mixed $value): string {return hash('sha256',self::encode($value));}
    private function valid(string $namespace,?string $key=null): void {
        if(!in_array($namespace,['backend.cms','backend.admins','backend.member-auth','backend.media','frontend.ipaymu'],true)||($key!==null&&!preg_match('/^[A-Za-z0-9_.-]{1,191}$/D',$key)))throw new RuntimeException('invalid-storage-key');
    }
    public function transaction(callable $change): mixed {
        if($this->db->inTransaction())return $change();
        $this->db->beginTransaction();
        try{$result=$change();$this->db->commit();return $result;}
        catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    /** Serialize a namespace, matching the JSON CMS-wide lock (including cross-module validation). */
    public function locked(string $namespace,callable $change): mixed {
        $this->valid($namespace);
        return $this->transaction(function()use($namespace,$change){
            $lock=str_starts_with($namespace,'backend.')?'backend':'frontend';
            $verb=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'?'INSERT OR IGNORE':'INSERT IGNORE';
            $q=$this->db->prepare($verb.' INTO storage_namespaces(namespace) VALUES (?)');$q->execute([$lock]);
            // UPDATE obtains an exclusive row lock in MySQL, even when the value is unchanged.
            $q=$this->db->prepare('UPDATE storage_namespaces SET namespace=namespace WHERE namespace=?');$q->execute([$lock]);
            return $change();
        });
    }
    public function read(string $namespace,string $key): mixed {
        $this->valid($namespace,$key);
        $q=$this->db->prepare('SELECT data_json,content_sha256 FROM storage_documents WHERE namespace=? AND document_key=?');$q->execute([$namespace,$key]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row)return null;
        if(!hash_equals($row['content_sha256'],hash('sha256',$row['data_json'])))throw new RuntimeException('storage-checksum-mismatch');
        $value=json_decode($row['data_json'],true,512,JSON_THROW_ON_ERROR);
        if(!is_array($value))throw new RuntimeException('storage-invalid-document');
        return $value;
    }
    /** Call only inside locked(). Does not delete null records or silently overwrite an import. */
    public function write(string $namespace,string $key,mixed $value,?string $sourceHash=null): void {
        $this->valid($namespace,$key);if(!$this->db->inTransaction())throw new RuntimeException('storage-transaction-required');
        if(!is_array($value))throw new RuntimeException('storage-invalid-document');
        $json=self::encode($value);$hash=hash('sha256',$json);
        $q=$this->db->prepare('SELECT content_sha256 FROM storage_documents WHERE namespace=? AND document_key=?');$q->execute([$namespace,$key]);$old=$q->fetch(PDO::FETCH_ASSOC);
        if($old){
            if(hash_equals($old['content_sha256'],$hash))return;
            $q=$this->db->prepare('UPDATE storage_documents SET data_json=?,content_sha256=?,document_version=document_version+1,updated_at=CURRENT_TIMESTAMP WHERE namespace=? AND document_key=?');$q->execute([$json,$hash,$namespace,$key]);
        }else{
            $q=$this->db->prepare('INSERT INTO storage_documents(namespace,document_key,data_json,content_sha256,source_sha256) VALUES(?,?,?,?,?)');$q->execute([$namespace,$key,$json,$hash,$sourceHash]);
        }
    }
    public function import(array $documents,bool $apply=false,?callable $beforeCommit=null): array {
        if($this->db->inTransaction())throw new RuntimeException('import-requires-own-transaction');
        $this->db->beginTransaction();
        try{
            $stats=['inserted'=>0,'unchanged'=>0];
            foreach($documents as $item){$this->locked($item['namespace'],function()use($item,&$stats){
                $old=$this->read($item['namespace'],$item['key']);
                if($old!==null){if(self::digest($old)!==self::digest($item['value']))throw new RuntimeException('import-target-conflict:'.$item['namespace'].'/'.$item['key']);$stats['unchanged']++;return;}
                $this->write($item['namespace'],$item['key'],$item['value'],$item['sourceHash']);
                if(self::digest($this->read($item['namespace'],$item['key']))!==self::digest($item['value']))throw new RuntimeException('import-roundtrip-mismatch');
                $stats['inserted']++;
            });}
            if($beforeCommit)$beforeCommit();
            if($apply)$this->db->commit();else $this->db->rollBack();return $stats;
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
