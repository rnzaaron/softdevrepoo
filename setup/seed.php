<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';

header('Content-Type: text/plain; charset=utf-8');
if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    exit("Seed skipped: users already exist.\n");
}
$pdo->beginTransaction();
try {
    $pdo->exec("INSERT INTO sections(name,section_name,grade_level,adviser,capacity,active) VALUES
      ('Grade 10 - St. Catherine','St. Catherine','Grade 10','Maria Santos',40,1),
      ('Grade 9 - St. Dominic','St. Dominic','Grade 9','Maria Santos',40,1)");
    $password = password_hash('pass123', PASSWORD_DEFAULT);
    $users = [
      ['School Administrator','admin@sccvalenzuela.edu.ph','admin',null,null,null],
      ['Maria Santos','adviser@sccvalenzuela.edu.ph','adviser',null,'Grade 10 - St. Catherine',null],
      ['Ramon Reyes','reyes@sccvalenzuela.edu.ph','teacher',null,null,null],
      ['Liza Cruz','cruz@sccvalenzuela.edu.ph','teacher',null,null,null],
      ['Juan Dela Cruz','juan@sccvalenzuela.edu.ph','student','SCC-2026-001','Grade 10 - St. Catherine',null],
      ['Teresa Dela Cruz','parent@sccvalenzuela.edu.ph','parent',null,null,json_encode(['SCC-2026-001'])],
    ];
    $insertUser=$pdo->prepare('INSERT INTO users(name,email,password,role,student_id,section,children) VALUES(?,?,?,?,?,?,?)');
    foreach($users as $u)$insertUser->execute([$u[0],$u[1],$password,$u[2],$u[3],$u[4],$u[5]]);
    $pdo->prepare('INSERT INTO students(student_id,name,email,parent_email,section,grade_level) VALUES(?,?,?,?,?,?)')
      ->execute(['SCC-2026-001','Juan Dela Cruz','juan@sccvalenzuela.edu.ph','parent@sccvalenzuela.edu.ph','Grade 10 - St. Catherine','Grade 10']);
    $teachers=[
      ['Ramon Reyes','reyes@sccvalenzuela.edu.ph',json_encode(['Mathematics','Science'])],
      ['Liza Cruz','cruz@sccvalenzuela.edu.ph',json_encode(['English','Filipino'])],
    ];
    $st=$pdo->prepare('INSERT INTO teachers(name,email,subjects,workload,unavailable) VALUES(?,?,?,2,?)');
    foreach($teachers as $t)$st->execute([$t[0],$t[1],$t[2],'[]']);
    foreach(['Mathematics','Science','English','Filipino'] as $s)$pdo->prepare('INSERT INTO subjects(name) VALUES(?)')->execute([$s]);
    foreach([['Room 201',40],['Science Lab',32],['Room 203',40]] as $r)$pdo->prepare('INSERT INTO rooms(name,capacity) VALUES(?,?)')->execute($r);
    $assign=$pdo->prepare('INSERT INTO teacher_assignments(subject,section,teacher_email,teacher_name,room) VALUES(?,?,?,?,?)');
    $assign->execute(['Mathematics','Grade 10 - St. Catherine','reyes@sccvalenzuela.edu.ph','Ramon Reyes','Room 201']);
    $assign->execute(['Science','Grade 10 - St. Catherine','reyes@sccvalenzuela.edu.ph','Ramon Reyes','Science Lab']);
    $assign->execute(['English','Grade 10 - St. Catherine','cruz@sccvalenzuela.edu.ph','Liza Cruz','Room 203']);
    $assign->execute(['Filipino','Grade 10 - St. Catherine','cruz@sccvalenzuela.edu.ph','Liza Cruz','Room 201']);
    $pdo->prepare('INSERT INTO system_config(id,weights,days,time_slots,strands,shs_levels,required_documents) VALUES(1,?,?,?,?,?,?)')
      ->execute([json_encode(['Quiz'=>0.3,'Exam'=>0.5,'Project'=>0.2]),json_encode(['Mon','Tue','Wed','Thu','Fri']),json_encode([['start'=>'08:00','end'=>'09:00'],['start'=>'09:15','end'=>'10:15']]),json_encode(['STEM','ABM','HUMSS','ICT']),json_encode(['Grade 11','Grade 12']),json_encode(['Good Moral Certificate','Enrollment Certificate'])]);
    $pdo->prepare('INSERT INTO announcements(title,content,target_type,target_value,author) VALUES(?,?,?,?,?)')
      ->execute(['Welcome to the school portal','The St. Catherine academic portal is ready for the new school year.','all','','School Administrator']);
    $pdo->commit();
    echo "Demo records created.\nPassword for all demo accounts: pass123\n";
    echo "Admin: admin@sccvalenzuela.edu.ph\nAdviser: adviser@sccvalenzuela.edu.ph\nTeacher: reyes@sccvalenzuela.edu.ph\nStudent: juan@sccvalenzuela.edu.ph\nParent: parent@sccvalenzuela.edu.ph\n";
    echo "For security, delete setup/seed.php after successful setup.\n";
} catch(Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    error_log($e->getMessage());
    echo "Seed failed. Check the XAMPP PHP error log.\n";
}
