<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
require_once __DIR__.'/../config/database.php';
function reply(array $d,int $s=200): never { http_response_code($s); echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function input_data(): array { $v=json_decode(file_get_contents('php://input'),true); return is_array($v)?$v:[]; }
function fetch_all(PDO $p,string $q,array $a=[]): array { $s=$p->prepare($q);$s->execute($a);return $s->fetchAll(); }
function fetch_one(PDO $p,string $q,array $a=[]): ?array { $s=$p->prepare($q);$s->execute($a);$r=$s->fetch();return $r?:null; }
function decoded($v,array $fallback=[]): array { if(is_array($v))return $v;$r=json_decode((string)$v,true);return is_array($r)?$r:$fallback; }
function clean_user(array $u): array { unset($u['password']);if(isset($u['children']))$u['children']=decoded($u['children']);return $u; }
function auth_user(array $roles=[]): array { $u=$_SESSION['user']??null;if(!$u)reply(['error'=>'Please sign in with an authorized account.'],401);if($roles&&!in_array($u['role'],$roles,true))reply(['error'=>'You are not authorized to perform this action.'],403);return $u; }
function api_path(): string { $p=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';$d=dirname($_SERVER['SCRIPT_NAME']??'/api/index.php');if($d!=='/'&&str_starts_with($p,$d))$p=substr($p,strlen($d));return '/'.trim($p,'/'); }
function grades_for(PDO $p,array $u): array {
 $q='SELECT id AS _id,student_id AS studentId,student_name AS studentName,subject,section,period,teacher_email AS teacherEmail,teacher_name AS teacherName,components,computed,final_grade AS final,status,finalized_at AS finalizedAt FROM grades';$w=[];$a=[];
 if($u['role']==='student'){$w[]='student_id=? AND status=?';$a[]=$u['student_id']??'';$a[]='Finalized';}
 elseif($u['role']==='parent'){$ids=decoded($u['children']??null);if(!$ids)return [];$w[]='student_id IN ('.implode(',',array_fill(0,count($ids),'?')).') AND status=?';array_push($a,...$ids,'Finalized');}
 elseif($u['role']==='teacher'){$w[]='teacher_email=?';$a[]=$u['email'];}
 elseif($u['role']==='adviser'){$w[]='section=?';$a[]=$u['section']??'';}
 if($w)$q.=' WHERE '.implode(' AND ',$w);$out=fetch_all($p,$q.' ORDER BY period,subject',$a);foreach($out as &$g)$g['components']=decoded($g['components']);unset($g);return $out;
}
function schedules_for(PDO $p,array $u): array {
 $q='SELECT id AS _id,subject,teacher_email AS teacherEmail,teacher_name AS teacherName,section,room,day,day_index AS dayIndex,TIME_FORMAT(start_time,"%H:%i") AS start,TIME_FORMAT(end_time,"%H:%i") AS end,substitute_email AS substituteEmail,substitute_name AS substituteName,teacher_status AS teacherStatus FROM schedules';$w=[];$a=[];
 if($u['role']==='teacher'){$w[]='(teacher_email=? OR substitute_email=?)';$a=[$u['email'],$u['email']];}
 elseif(in_array($u['role'],['student','adviser'],true)){$w[]='section=?';$a[]=$u['section']??'';}
 elseif($u['role']==='parent'){$ids=decoded($u['children']??null);if(!$ids)return [];$w[]='section IN (SELECT DISTINCT section FROM students WHERE student_id IN ('.implode(',',array_fill(0,count($ids),'?')).'))';array_push($a,...$ids);}
 if($w)$q.=' WHERE '.implode(' AND ',$w);return fetch_all($p,$q.' ORDER BY day_index,start_time',$a);
}
function announcements_for(PDO $p,array $u): array {
 $q='SELECT id AS _id,title,content,target_type AS targetType,target_value AS targetValue,author,at FROM announcements';
 if($u['role']==='admin')return fetch_all($p,$q.' ORDER BY at DESC');
 $sections=[];if($u['role']==='parent'){$ids=decoded($u['children']??null);if($ids)$sections=array_column(fetch_all($p,'SELECT DISTINCT section FROM students WHERE student_id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids),'section');}elseif(!empty($u['section']))$sections=[$u['section']];
 $parts=["target_type='all'","(target_type='role' AND target_value=?)","(target_type='user' AND target_value=?)"];$a=[$u['role'],$u['email']];
 if($sections){$parts[]="(target_type='section' AND target_value IN (".implode(',',array_fill(0,count($sections),'?')).'))';array_push($a,...$sections);}
 return fetch_all($p,$q.' WHERE '.implode(' OR ',$parts).' ORDER BY at DESC',$a);
}
$m=$_SERVER['REQUEST_METHOD']??'GET';$path=api_path();$in=input_data();
try {
 if($m==='GET'&&$path==='/test'){$pdo->prepare('INSERT INTO tests(message,school) VALUES(?,?)')->execute(['MySQL is working!','St. Catherine College of Valenzuela City']);reply(['success'=>true,'message'=>'Data saved to MySQL!']);}
 if($m==='POST'&&$path==='/login'){$email=strtolower(trim((string)($in['email']??'')));$u=fetch_one($pdo,'SELECT * FROM users WHERE email=?',[$email]);if(!$u||!password_verify((string)($in['password']??''),$u['password']))reply(['error'=>'Email or password is incorrect.'],401);session_regenerate_id(true);$_SESSION['user']=clean_user($u);reply(['token'=>session_id(),'user'=>clean_user($u)]);}
 if($m==='POST'&&$path==='/logout'){auth_user();$_SESSION=[];session_destroy();reply(['ok'=>true]);}
 if($m==='GET'&&$path==='/me')reply(clean_user(auth_user()));
 $u=auth_user();$role=$u['role'];$email=$u['email'];$section=$u['section']??'';
 if($m==='GET'&&$path==='/grades')reply(grades_for($pdo,$u));
 if($m==='GET'&&$path==='/schedules')reply(schedules_for($pdo,$u));
 if($m==='GET'&&$path==='/announcements')reply(announcements_for($pdo,$u));
 if($m==='POST'&&$path==='/announcements'){auth_user(['admin','adviser','teacher']);$t=trim((string)($in['title']??''));$c=trim((string)($in['content']??''));$type=$in['targetType']??'all';$v=$in['targetValue']??'';if(!$t||!$c||!in_array($type,['all','role','section','user'],true))reply(['error'=>'Enter a title, message, and valid audience.'],422);$pdo->prepare('INSERT INTO announcements(title,content,target_type,target_value,author) VALUES(?,?,?,?,?)')->execute([$t,$c,$type,$v,$u['name']]);reply(['ok'=>true]);}
 if($m==='GET'&&$path==='/notifications')reply(fetch_all($pdo,'SELECT id AS _id,recipient_email AS recipientEmail,role,section,message,at FROM notifications WHERE recipient_email=? OR role=? OR section=? ORDER BY at DESC LIMIT 50',[$email,$role,$section]));
 if($m==='GET'&&$path==='/requests'){$q=in_array($role,['admin','adviser'],true)?'SELECT id AS _id,kind,user_email AS userEmail,user_name AS userName,student_id AS studentId,status,notes,created_at AS createdAt FROM document_requests ORDER BY created_at DESC':'SELECT id AS _id,kind,user_email AS userEmail,user_name AS userName,student_id AS studentId,status,notes,created_at AS createdAt FROM document_requests WHERE user_email=? ORDER BY created_at DESC';reply(fetch_all($pdo,$q,in_array($role,['admin','adviser'],true)?[]:[$email]));}
 if($m==='POST'&&$path==='/requests'){auth_user(['student','parent']);$kind=(string)($in['kind']??'');if(!in_array($kind,['Transcript of Records','Good Moral Certificate','Enrollment Certificate','Other'],true))reply(['error'=>'Choose a valid document type.'],422);$sid=$u['student_id']??'';if($role==='parent'){$kids=decoded($u['children']??null);$requested=(string)($in['studentId']??'');$sid=in_array($requested,$kids,true)?$requested:($kids[0]??'');}$name=$role==='parent'?$u['name'].' for '.$sid:$u['name'];$pdo->prepare('INSERT INTO document_requests(kind,user_email,user_name,student_id) VALUES(?,?,?,?)')->execute([$kind,$email,$name,$sid]);reply(['ok'=>true]);}
 if($m==='GET'&&$path==='/config'){$c=fetch_one($pdo,'SELECT * FROM system_config WHERE id=1')??[];reply(['weights'=>decoded($c['weights']??null,['Quiz'=>.3,'Exam'=>.5,'Project'=>.2]),'timeSlots'=>decoded($c['time_slots']??null),'days'=>decoded($c['days']??null,['Mon','Tue','Wed','Thu','Fri'])]);}
 if($m==='GET'&&$path==='/options'){$s=fetch_all($pdo,'SELECT name,grade_level AS gradeLevel,adviser,capacity,strand FROM sections WHERE active=1 ORDER BY name');$sub=fetch_all($pdo,'SELECT name,code FROM subjects ORDER BY name');$t=fetch_all($pdo,'SELECT name,email,grade_level AS gradeLevel FROM teachers ORDER BY name');$r=fetch_all($pdo,'SELECT name,capacity FROM rooms ORDER BY name');$students=in_array($role,['admin','adviser','teacher'],true)?fetch_all($pdo,'SELECT student_id AS studentId,name,section,email FROM students ORDER BY name'):[];reply(['sections'=>$s,'subjects'=>$sub,'teachers'=>$t,'rooms'=>$r,'students'=>$students]);}
 reply(['error'=>'Endpoint not yet migrated: '.$m.' '.$path],501);
} catch(Throwable $e){error_log('PHP API '.$m.' '.$path.': '.$e->getMessage());reply(['error'=>'The request could not be completed. Check the XAMPP PHP error log.'],500);}
