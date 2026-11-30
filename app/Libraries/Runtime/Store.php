<?php
namespace App\Libraries\Runtime;
require_once dirname(__DIR__).'/Sql/DocumentStore.php';
require_once __DIR__.'/Projector.php';
use PDO;
/** Current SQL documents plus per-document typed/business projections in one transaction. */
class Store extends \App\Libraries\Sql\DocumentStore
{
    public function __construct(public PDO $connection,public string $scope){parent::__construct($connection);}
    private int $level=0;
    public function transaction(callable $change): mixed {
        if(!$this->connection->inTransaction())return parent::transaction($change);
        $savepoint='runtime_nested_'.(++$this->level);$this->connection->exec('SAVEPOINT '.$savepoint);
        try{$result=$change();$this->connection->exec('RELEASE SAVEPOINT '.$savepoint);return $result;}catch(\Throwable $e){$this->connection->exec('ROLLBACK TO SAVEPOINT '.$savepoint);$this->connection->exec('RELEASE SAVEPOINT '.$savepoint);throw $e;}
    }
    private function scopeCheck(string $ns): void {if(!str_starts_with($ns,$this->scope.'.'))throw new \RuntimeException('runtime-scope-denied');}
    public function locked(string $namespace,callable $change): mixed {$this->scopeCheck($namespace);return parent::locked($namespace,$change);}
    public function read(string $namespace,string $key): mixed {$this->scopeCheck($namespace);return parent::read($namespace,$key);}
    public function documents(): array
    {
        $q=$this->connection->prepare('SELECT namespace,document_key,data_json,content_sha256 FROM storage_documents WHERE namespace LIKE ? ORDER BY namespace,document_key');$q->execute([$this->scope.'.%']);return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    public function keys(string $namespace): array {$this->scopeCheck($namespace);$q=$this->connection->prepare('SELECT document_key FROM storage_documents WHERE namespace=? ORDER BY document_key');$q->execute([$namespace]);return $q->fetchAll(PDO::FETCH_COLUMN);}
    public function write(string $namespace,string $key,mixed $value,?string $sourceHash=null): void
    {
        $this->scopeCheck($namespace);$old=$this->read($namespace,$key);parent::write($namespace,$key,$value,$sourceHash);if($old!==null&&self::digest($old)===self::digest($value))return;
        $this->project($namespace,$key,$value);
    }
    private function project(string $ns,string $key,array $value): void
    {
        $tables=Projector::build($ns,$key,$value);
        foreach($tables as $table=>$rows){$q=$this->connection->prepare('DELETE FROM '.$table.' WHERE namespace=? AND document_key=?');$q->execute([$ns,$key]);if(!$rows)continue;$cols=array_keys($rows[0]);$q=$this->connection->prepare('INSERT INTO '.$table.' (`'.implode('`,`',$cols).'`) VALUES ('.implode(',',array_fill(0,count($cols),'?')).')');foreach($rows as $row)$q->execute(array_values($row));}
    }
    public function removeMedia(string $key): void
    {
        if($this->scope!=='backend')throw new \RuntimeException('runtime-scope-denied');$this->locked('backend.media',function()use($key){foreach(['runtime_values',...Schema::TABLES,'storage_documents'] as $t){$q=$this->connection->prepare('DELETE FROM '.$t.' WHERE namespace=? AND document_key=?');$q->execute(['backend.media',$key]);}});
    }
    public function verify(): array
    {
        return $this->locked($this->scope==='backend'?'backend.cms':'frontend.ipaymu',function(){
            $counts=[];$expectedCounts=[];$docs=$this->documents();if(count($docs)!==(int)$this->connection->query('SELECT COUNT(*) FROM storage_documents')->fetchColumn())throw new \RuntimeException('runtime-mixed-scope-documents');
            foreach($docs as $doc){$value=$this->read($doc['namespace'],$doc['document_key']);foreach(Projector::build($doc['namespace'],$doc['document_key'],$value) as $table=>$expected){$q=$this->connection->prepare('SELECT * FROM '.$table.' WHERE namespace=? AND document_key=?');$q->execute([$doc['namespace'],$doc['document_key']]);$actual=$q->fetchAll(PDO::FETCH_ASSOC);$primary=$table==='runtime_values'?'path_hash':'row_id';$a=[];foreach($actual as $row)$a[$row[$primary]]=$row;if(count($actual)!==count($expected))throw new \RuntimeException('runtime-projection-count-mismatch');foreach($expected as $row){$saved=$a[$row[$primary]]??null;if(!$saved)throw new \RuntimeException('runtime-projection-key-mismatch');foreach($row as $k=>$v)if($v===null?$saved[$k]!==null:($k==='amount'?number_format((float)$v,8,'.','')!==number_format((float)$saved[$k],8,'.',''):(string)$v!==(string)$saved[$k]))throw new \RuntimeException('runtime-projection-value-mismatch');}$expectedCounts[$table]=($expectedCounts[$table]??0)+count($expected);}}
            foreach(['runtime_values',...Schema::TABLES] as $table){$n=(int)$this->connection->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();if($n!==($expectedCounts[$table]??0))throw new \RuntimeException('runtime-orphan-projection');$counts[$table]=$n;}
            return ['documents'=>count($docs),'tables'=>$counts,'provider_calls'=>0];
        });
    }
}
