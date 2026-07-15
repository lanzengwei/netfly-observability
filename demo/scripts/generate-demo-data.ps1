param([int]$Count = 120)

for ($i = 1; $i -le $Count; $i++) {
    $path = switch ($i % 20) {
        0 { "/error"; break }
        1 { "/"; break }
        { $_ -in 2,3,4,5,6,7 } { "/order"; break }
        { $_ -in 8,9 } { "/grpc-demo"; break }
        default { "/simulate" }
    }
    try {
        Invoke-WebRequest -UseBasicParsing "http://localhost:9501$path" | Out-Null
        Write-Host "$i $path ok"
    } catch {
        Write-Host "$i $path failed"
    }
}
