<?php
declare(strict_types=1);
function kostku_backup_dir():string{
 $configured=getenv('KOSTKU_BACKUP_DIR');
 return $configured?:dirname(__DIR__,2).DIRECTORY_SEPARATOR.'kostku-backups';
}
function create_kostku_backup(PDO $pdo):array{
 $dir=kostku_backup_dir();
 if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Folder backup tidak dapat dibuat.');
 $file=$dir.DIRECTORY_SEPARATOR.'kostku-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sql';
 $h=fopen($file,'xb');if(!$h)throw new RuntimeException('File backup tidak dapat dibuat.');
 try{
  $tables=$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
  $order=['users','rooms','rental_applications','rentals','payments','notifications','settings'];
  usort($tables,static function($a,$b)use($order){$ia=array_search($a,$order,true);$ib=array_search($b,$order,true);$ia=$ia===false?999:$ia;$ib=$ib===false?999:$ib;return $ia<=>$ib;});
  $definitions=[];$safeNames=[];
  foreach($tables as $table){
   $safe=str_replace('`','``',(string)$table);
   $meta=$pdo->query("SHOW CREATE TABLE `{$safe}`")->fetch(PDO::FETCH_NUM);
   if(!$meta||empty($meta[1]))continue;
   $safeNames[]=$safe;$definitions[]=$meta[1];
  }
  fwrite($h,"-- KOSTKU_BACKUP_V1\n-- Created: ".date(DATE_ATOM)."\nSET FOREIGN_KEY_CHECKS=0;\n");
  foreach($safeNames as $safe)fwrite($h,"DROP TABLE IF EXISTS `{$safe}`;\n");
  foreach($definitions as $ddl)fwrite($h,$ddl.";\n");
  foreach($safeNames as $safe){
   foreach($pdo->query("SELECT * FROM `{$safe}`") as $row){
    $values=[];foreach($row as $v)$values[]=$v===null?'NULL':$pdo->quote((string)$v);
    fwrite($h,"INSERT INTO `{$safe}` VALUES (".implode(',',$values).");\n");
   }
  }
  fwrite($h,"SET FOREIGN_KEY_CHECKS=1;\n");
 }catch(Throwable $e){fclose($h);@unlink($file);throw $e;}
 fclose($h);@chmod($file,0600);
 return ['path'=>$file,'name'=>basename($file),'size'=>filesize($file)];
}
function kostku_split_sql(string $sql):array{
 $out=[];$buf='';$quote=null;$escape=false;$n=strlen($sql);
 for($i=0;$i<$n;$i++){
  $c=$sql[$i];$buf.=$c;
  if($quote!==null){
   if($escape){$escape=false;continue;}
   if($c==="\\"&&$quote!=="`"){$escape=true;continue;}
   if($c===$quote){if($i+1<$n&&$sql[$i+1]===$quote){$buf.=$sql[++$i];continue;}$quote=null;}
  }elseif($c==="'"||$c=='"'||$c==="`")$quote=$c;
  elseif($c===';'){if(trim($buf)!=='')$out[]=trim($buf);$buf='';}
 }
 if($quote!==null)throw new RuntimeException('Format SQL tidak lengkap.');
 if(trim($buf)!=='')$out[]=trim($buf);
 return $out;
}
function restore_kostku_backup(PDO $pdo,string $file):int{
 $sql=file_get_contents($file);
 if($sql===false||!str_starts_with($sql,"-- KOSTKU_BACKUP_V1\n"))throw new RuntimeException('File bukan backup resmi KostKu.');
 $items=kostku_split_sql($sql);
 if(count($items)<3||count($items)>500000)throw new RuntimeException('Isi backup tidak valid.');
 $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
 try{foreach($items as $item){
  $s=ltrim($item);if(str_starts_with($s,'--'))continue;
  if(!preg_match('/^(SET FOREIGN_KEY_CHECKS=|DROP TABLE IF EXISTS `[A-Za-z0-9_]+`|CREATE TABLE `[A-Za-z0-9_]+`|INSERT INTO `[A-Za-z0-9_]+`)/i',$s))throw new RuntimeException('Perintah SQL tidak diizinkan dalam backup.');
  $pdo->exec($item);
 }}finally{$pdo->exec('SET FOREIGN_KEY_CHECKS=1');}
 return count($items);
}
