param(
  [int]$HttpPort = 80,
  [int]$HttpsPort = 443
)

if (-not ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
  $argsList = @("-HttpPort", $HttpPort, "-HttpsPort", $HttpsPort)
  $argList = @("-NoProfile", "-ExecutionPolicy", "Bypass", "-NoExit", "-File", $PSCommandPath) + $argsList
  Start-Process -FilePath "powershell" -Verb RunAs -ArgumentList $argList
  exit
}

Write-Host "Restaurando reglas de portproxy y firewall..."

netsh interface portproxy delete v4tov4 listenaddress=0.0.0.0 listenport=$HttpPort
netsh interface portproxy delete v4tov4 listenaddress=0.0.0.0 listenport=$HttpsPort

netsh advfirewall firewall delete rule name="K8s Ingress HTTP"
netsh advfirewall firewall delete rule name="K8s Ingress HTTPS"

Write-Host "Reglas eliminadas. Verifica con: netsh interface portproxy show v4tov4"
