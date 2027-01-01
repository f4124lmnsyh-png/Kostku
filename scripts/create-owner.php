<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit("Not found\n"); }
require_once __DIR__ . '/../config/database.php';
if ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='owner'")->fetchColumn() > 0) {
    fwrite(STDERR, "Akun pemilik sudah ada. Pembuatan akun pertama ditutup.\n"); exit(1);
}
$name=trim((string)($argv[1] ?? ''));$email=strtolower(trim((string)($argv[2] ?? '')));$phone=trim((string)($argv[3] ?? ''));
if($name==='' || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>160 || $phone==='' || mb_strlen($phone)>25){
    fwrite(STDERR,"Penggunaan: php scripts/create-owner.php \"Nama Pemilik\" email@contoh.com 08xxxxxxxxxx\n");exit(1);
}
if(function_exists('readline')){$password=readline('Buat kata sandi (minimal 12 karakter): ');}else{fwrite(STDOUT,'Buat kata sandi: ');$password=trim((string)fgets(STDIN));}
if(strlen($password)<12){fwrite(STDERR,"Kata sandi minimal 12 karakter.\n");exit(1);}
try{$stmt=$pdo->prepare("INSERT INTO users(name,email,phone,password_hash,role,status) VALUES(?,?,?,?, 'owner','active')");$stmt->execute([$name,$email,$phone,password_hash($password,PASSWORD_DEFAULT)]);fwrite(STDOUT,"Akun pemilik berhasil dibuat untuk {$email}. Simpan kata sandi dengan aman.\n");}
catch(PDOException $e){fwrite(STDERR,"Gagal membuat akun. Periksa apakah email sudah digunakan.\n");exit(1);}
