param(
  [string]$WslIp,
  [int]$HttpPort = 80,
  [int]$HttpsPort = 443
)

if (-not ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
  $argsList = @()
  if ($WslIp) { $argsList += @("-WslIp", $WslIp) }
  $argsList += @("-HttpPort", $HttpPort, "-HttpsPort", $HttpsPort)
  $argList = @("-NoProfile", "-ExecutionPolicy", "Bypass", "-NoExit", "-File", $PSCommandPath) + $argsList
  Start-Process -FilePath "powershell" -Verb RunAs -ArgumentList $argList
  exit
}

if ([string]::IsNullOrWhiteSpace($WslIp)) {
  try {
    $raw = (wsl.exe hostname -I) 2>$null
    $first = ($raw -split '\s+') | Where-Object { $_ -match '^\d+\.\d+\.\d+\.\d+$' } | Select-Object -First 1
    if ($first) { $WslIp = $first }
  } catch { }
}

if ([string]::IsNullOrWhiteSpace($WslIp)) {
  Write-Host "Uso: .\\expose_ingress.ps1 -WslIp <IP_WSL> [-HttpPort 80] [-HttpsPort 443]"
  Write-Host "Ejemplo: .\\expose_ingress.ps1 -WslIp 172.23.197.96"
  exit 1
}

netsh interface portproxy add v4tov4 listenaddress=0.0.0.0 listenport=$HttpPort connectaddress=$WslIp connectport=$HttpPort
netsh interface portproxy add v4tov4 listenaddress=0.0.0.0 listenport=$HttpsPort connectaddress=$WslIp connectport=$HttpsPort

netsh advfirewall firewall add rule name="K8s Ingress HTTP" dir=in action=allow protocol=TCP localport=$HttpPort
netsh advfirewall firewall add rule name="K8s Ingress HTTPS" dir=in action=allow protocol=TCP localport=$HttpsPort

Write-Host "Reglas aplicadas. Verifica con: netsh interface portproxy show v4tov4"
