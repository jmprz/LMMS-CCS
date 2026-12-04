<?php
namespace App\Services;

/** Existing anonymized simulation CSVs only. Never opens or changes a historical database. */
class ArchivedSimulationReport
{
    public const TABLES=['participant_scores','assessment_scores_long','item_responses','topic_scores','recommendation_engagement','group_summary','participation_status','data_dictionary'];
    public function folder(string $archive): string
    {
        abort_unless(preg_match('/\Adocker-[a-z0-9-]{1,65}-statistics-v1\z/',$archive),404);
        $folder=storage_path('app/simulation-reports/'.$archive);
        abort_unless(is_dir($folder)&&!is_link($folder)&&strcasecmp(str_replace('\\','/',realpath($folder)),str_replace('\\','/',$folder))===0,404);
        return $folder;
    }
    public function read(string $archive): array
    {
        $folder=$this->folder($archive);abort_unless(is_file($folder.'/metadata.json'),404);
        $metadata=json_decode(file_get_contents($folder.'/metadata.json'),true,512,JSON_THROW_ON_ERROR);
        abort_unless(($metadata['data_origin']??null)==='simulation',409,'Only explicitly marked simulation reports can be displayed.');$data=['metadata'=>$metadata];
        foreach(self::TABLES as $table){$name=$table.'.csv';$path=$folder.'/'.$name;abort_unless(is_file($path)&&!is_link($path)&&hash_equals($metadata['files_sha256'][$name]??'',hash_file('sha256',$path)),409,'Archived report integrity check failed.');
            $f=fopen($path,'r');$headers=fgetcsv($f);$rows=[];while(($values=fgetcsv($f))!==false){abort_unless(count($values)===count($headers),409);$r=array_combine($headers,$values);foreach($r as &$value)$value=$value===''?null:(is_numeric($value)?(float)$value:$value);unset($value);$rows[]=$r;}fclose($f);$data[$table]=$rows;
        }
        return $data;
    }
    public function history(): array
    {
        $rows=[];foreach(glob(storage_path('app/simulation-reports/docker-*-statistics-v1/metadata.json'))?:[] as $file){$archive=basename(dirname($file));try{$data=$this->read($archive);}catch(\Throwable){continue;}
            $rows[]=['run_id'=>$archive,'archive'=>true,'state'=>'archived / read-only','counts'=>array_column($data['group_summary'],'assigned')];}
        return $rows;
    }
}
