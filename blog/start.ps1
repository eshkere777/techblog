$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$tools = Join-Path $env:TEMP 'techblog84'
$database = Join-Path $env:LOCALAPPDATA 'TechBlogPractice'
$mysql = Join-Path $tools 'mysql-8.4.11-winx64'
$php = Join-Path $tools 'php'
New-Item -ItemType Directory -Force $tools,$database | Out-Null

function Get-ArchiveFile($url, $name, $sha) {
    $file = Join-Path $tools $name
    if (!(Test-Path $file)) {
        curl.exe -fsSL --retry 2 $url -o "$file.part"
        if ($LASTEXITCODE -and $name -eq "php.zip") {curl.exe -fsSL ($url.Replace("/releases/","/releases/archives/")) -o "$file.part"}
        if ($LASTEXITCODE) {throw "Download failed: $url"}
        Move-Item "$file.part" $file
    }
    if ((Get-FileHash $file).Hash -ne $sha) {throw "Archive checksum mismatch: $file"}
    return $file
}

if (!(Test-Path "$php\php.exe")) {
    $zip = Get-ArchiveFile 'https://windows.php.net/downloads/releases/php-8.4.29-nts-Win32-vs17-x64.zip' 'php.zip' 'ED349675F2A8D34DD19867285465EE594E24157C4969C1FE7538366892F0EAA6'
    New-Item -ItemType Directory -Force $php | Out-Null
    tar.exe -xf $zip -C $php
    if ($LASTEXITCODE) {throw 'Cannot extract PHP'}
}
if (!(Test-Path "$mysql\bin\mysqld.exe")) {
    $zip = Get-ArchiveFile 'https://cdn.mysql.com/Downloads/MySQL-8.4/mysql-8.4.11-winx64.zip' 'mysql.zip' 'A492371D687D2BAB088B0062581144A0044B8964BAEFDF4FAA579292B423D25C'
    tar.exe -xf $zip -C $tools
    if ($LASTEXITCODE) {throw 'Cannot extract MySQL'}
}
$secretFile = Join-Path $database 'credentials.txt'
if (!(Test-Path $secretFile)) {
    @([guid]::NewGuid().ToString('N'),[guid]::NewGuid().ToString('N'),[guid]::NewGuid().ToString('N')) | Set-Content $secretFile -Encoding ASCII
}
$rootKey,$dbKey,$adminKey = Get-Content $secretFile
$env:DB_PORT = '33928'
$env:DB_HOST = '127.0.0.1'
$env:DB_NAME = 'techblog'
$env:DB_USER = 'techblog'
$env:DB_PASS = $dbKey
$env:ADMIN_EMAIL = 'admin@techblog.test'
$env:ADMIN_PASSWORD = $adminKey
$env:APP_URL = 'http://127.0.0.1:8108'
$init = Join-Path $database 'bootstrap.sql'
$data = Join-Path $database 'data'
if (!(Test-Path "$data\mysql")) {
    & "$mysql\bin\mysqld.exe" --no-defaults "--basedir=$mysql" "--datadir=$data" --initialize-insecure --console
    if ($LASTEXITCODE) {throw 'MySQL initialization failed'}
}
if (!(Get-NetTCPConnection -LocalPort 33928 -State Listen -ErrorAction SilentlyContinue)) {
    @(
        "ALTER USER 'root'@'localhost' IDENTIFIED BY '$rootKey';"
        "CREATE DATABASE IF NOT EXISTS techblog CHARACTER SET utf8mb4;"
        "CREATE USER IF NOT EXISTS 'techblog'@'127.0.0.1' IDENTIFIED BY '$dbKey';"
        "GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, REFERENCES ON techblog.* TO 'techblog'@'127.0.0.1';"
    ) | Set-Content $init -Encoding ASCII
    $argsDb = @('--no-defaults', "--basedir=""$mysql""", "--datadir=""$data""", '--bind-address=127.0.0.1', '--port=33928', '--mysqlx=OFF', "--init-file=""$init""")
    $server = Start-Process "$mysql\bin\mysqld.exe" -ArgumentList $argsDb -WindowStyle Hidden -PassThru
    for ($i=0; $i -lt 60; $i++) {
        if ($server.HasExited) {throw "See MySQL logs in $data"}
        Start-Sleep -Milliseconds 500
        if (Get-NetTCPConnection -LocalPort 33928 -State Listen -ErrorAction SilentlyContinue) {break}
    }
    Remove-Item -LiteralPath $init
}
$flags = @('-n','-d',"extension_dir=$php\ext",'-d','extension=pdo_mysql','-d','extension=mbstring','-d','upload_max_filesize=4M','-d','post_max_size=6M','-d','display_errors=0','-d','log_errors=1','-d','zlib.output_compression=1')
& "$php\php.exe" @flags bin/install.php
if ($LASTEXITCODE) {throw 'Installation failed'}
Remove-Item Env:ADMIN_PASSWORD
Write-Output "http://127.0.0.1:8108 | admin@techblog.test | password: line 3 of $secretFile"
if ($env:TB_OPEN) {Start-Process $env:APP_URL}
& "$php\php.exe" @flags -S 127.0.0.1:8108 -t public public/index.php

