@echo off
setlocal EnableExtensions DisableDelayedExpansion
pushd "%~dp0" || exit /b 1
set "PREVERIX_START_PHP="

if exist "%SystemDrive%\xampp\php\php.exe" set "PREVERIX_START_PHP=%SystemDrive%\xampp\php\php.exe"
if not defined PREVERIX_START_PHP (
    for /f "delims=" %%P in ('where.exe php.exe 2^>nul') do if not defined PREVERIX_START_PHP set "PREVERIX_START_PHP=%%P"
)
if not defined PREVERIX_START_PHP (
    echo No se encontro PHP. Instala XAMPP o agrega php.exe al PATH.
    goto error
)
if not exist "app\index.php" (
    echo No se encontro app\index.php. Coloca Iniciar.bat en la raiz de PREVERIX.
    goto error
)

"%PREVERIX_START_PHP%" -r "exit(PHP_VERSION_ID >= 80200 && extension_loaded('pdo_mysql') && extension_loaded('mbstring') ? 0 : 1);"
if errorlevel 1 (
    echo PREVERIX requiere PHP 8.2 o superior con pdo_mysql y mbstring habilitados.
    goto error
)
if not exist ".env" echo Falta .env. Consulta el README para configurar MySQL y el operador.
set "PREVERIX_SESSION_PATH=%CD%\.local\sessions"
if not exist "%PREVERIX_SESSION_PATH%\" mkdir "%PREVERIX_SESSION_PATH%"
if not exist "%PREVERIX_SESSION_PATH%\" (
    echo No se pudo crear la carpeta local de sesiones.
    goto error
)

powershell.exe -NoLogo -NoProfile -Command ^
    "$ErrorActionPreference = 'Stop';" ^
    "$url = 'http://127.0.0.1:8000/index.php?entorno=demo';" ^
    "$listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, 8000);" ^
    "try { $listener.ExclusiveAddressUse = $true; $listener.Start() } catch { Write-Host 'El puerto 8000 ya esta en uso. Cierra el servidor que lo ocupa e intenta de nuevo.'; exit 1 } finally { $listener.Stop() };" ^
    "$sessionOption = [char]34 + ('session.save_path=' + $env:PREVERIX_SESSION_PATH) + [char]34;" ^
    "$server = Start-Process -FilePath $env:PREVERIX_START_PHP -ArgumentList '-d',$sessionOption,'-S','127.0.0.1:8000','-t','app' -NoNewWindow -PassThru;" ^
    "try {" ^
    "    $ready = $false;" ^
    "    for ($attempt = 0; $attempt -lt 30 -and -not $server.HasExited; $attempt++) {" ^
    "        $client = [Net.Sockets.TcpClient]::new();" ^
    "        try { $ready = $client.ConnectAsync('127.0.0.1', 8000).Wait(200) -and $client.Connected } catch { } finally { $client.Dispose() };" ^
    "        if ($ready) { break }; Start-Sleep -Milliseconds 200;" ^
    "    };" ^
    "    if (-not $ready -or $server.HasExited) { Write-Host 'PHP no pudo iniciar el servidor de PREVERIX.'; exit 1 };" ^
    "    Write-Host ('PREVERIX: ' + $url);" ^
    "    Write-Host 'Pulsa Ctrl+C para detener el servidor.';" ^
    "    try { Start-Process $url } catch { Write-Host 'Abre la direccion anterior en tu navegador.' };" ^
    "    Wait-Process -InputObject $server; exit $server.ExitCode;" ^
    "} finally { if (-not $server.HasExited) { $server.Kill() }; $server.Dispose() }"
if errorlevel 1 goto error

popd
exit /b 0

:error
popd
pause
exit /b 1
