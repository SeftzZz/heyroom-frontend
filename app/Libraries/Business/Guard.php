<?php
namespace App\Libraries\Business;
use PDO;
use RuntimeException;
class Guard
{
    /** Refuse stale typed projections if the compatibility snapshot was edited afterwards. */
    public static function check(PDO $db): array {
        $q=$db->query("SELECT source_json FROM migration_imports WHERE source_name='normalized-business-v1' ORDER BY id DESC LIMIT 1");$raw=$q->fetchColumn();if($raw===false)throw new RuntimeException('business-import-not-applied');
        $manifest=json_decode($raw,true,512,JSON_THROW_ON_ERROR);$rows=$db->query('SELECT namespace,document_key,content_sha256 FROM storage_documents ORDER BY namespace,document_key')->fetchAll(PDO::FETCH_ASSOC);$source=[];foreach($rows as $r)$source[]=[$r['namespace'],$r['document_key'],$r['content_sha256']];sort($source);
        if(!hash_equals($manifest['source_fingerprint'],Values::hash($source)))throw new RuntimeException('normalized-source-changed');return $manifest;
    }
}
