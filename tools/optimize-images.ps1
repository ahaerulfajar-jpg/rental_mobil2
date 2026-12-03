# =========================================================
#  Optimasi gambar CV. Simpati Trans
#  - Resize gambar besar dan kompres ulang JPEG
#  - Original disimpan di storage/image-originals (tidak bisa diakses web)
#
#  Jalankan:
#    powershell -ExecutionPolicy Bypass -File tools\optimize-images.ps1 -DryRun
#    powershell -ExecutionPolicy Bypass -File tools\optimize-images.ps1
# =========================================================
param(
    [switch]$DryRun
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing

$root = Split-Path $PSScriptRoot -Parent
$assetsRoot = Join-Path $root 'assets'
$backupRoot = Join-Path $root 'storage\image-originals'
$minBytes = 300KB
$jpegQuality = 82

function Get-TargetMaxSide([string]$relativePath) {
    $p = $relativePath.Replace('/', '\').ToLowerInvariant()
    if ($p -like 'assets\wisata\*') { return 1600 }
    if ($p -like 'assets\uploads\*') { return 1200 }
    if ($p -like 'assets\mobil\*') { return 900 }
    if ([System.IO.Path]::GetFileName($p) -like 'bannnner*') { return 1920 }
    return 1200
}

function Get-JpegCodec {
    [System.Drawing.Imaging.ImageCodecInfo]::GetImageEncoders() |
        Where-Object { $_.MimeType -eq 'image/jpeg' } |
        Select-Object -First 1
}

$jpegCodec = Get-JpegCodec
$report = New-Object System.Collections.Generic.List[object]

$files = Get-ChildItem -Path $assetsRoot -Recurse -File | Where-Object {
    $_.Extension.ToLowerInvariant() -in @('.jpg', '.jpeg', '.png')
}

foreach ($file in $files) {
    $relative = $file.FullName.Substring($root.Length).TrimStart('\', '/')
    $targetMax = Get-TargetMaxSide $relative
    $isPng = $file.Extension.ToLowerInvariant() -eq '.png'
    $tempPath = $null
    $entry = $null

    $image = $null
    try {
        $image = [System.Drawing.Image]::FromFile($file.FullName)
        $longest = [Math]::Max($image.Width, $image.Height)
        $needsResize = $longest -gt $targetMax
        $needsRecompress = (-not $isPng) -and $file.Length -gt 500KB

        if (-not $needsResize -and -not $needsRecompress) { continue }
        if ($isPng -and -not $needsResize) { continue }

        $ratio = [Math]::Min($targetMax / $image.Width, $targetMax / $image.Height)
        if ($ratio -gt 1) { $ratio = 1 }
        $newWidth = [Math]::Max(1, [int][Math]::Round($image.Width * $ratio))
        $newHeight = [Math]::Max(1, [int][Math]::Round($image.Height * $ratio))

        $report.Add([pscustomobject]@{
            File   = $relative
            Before = [math]::Round($file.Length / 1KB)
            Size   = "$($image.Width)x$($image.Height)"
            After  = "$($newWidth)x$($newHeight)"
            Status = if ($DryRun) { 'rencana' } else { 'proses' }
        })
        $entry = $report[$report.Count - 1]

        if ($DryRun) { continue }

        $backupPath = Join-Path $backupRoot $relative
        if (-not (Test-Path $backupPath)) {
            $backupDir = Split-Path $backupPath -Parent
            if (-not (Test-Path $backupDir)) { New-Item -ItemType Directory -Path $backupDir -Force | Out-Null }
            Copy-Item -Path $file.FullName -Destination $backupPath -Force
        }

        $bitmap = New-Object System.Drawing.Bitmap($newWidth, $newHeight)
        $graphics = [System.Drawing.Graphics]::FromImage($bitmap)
        $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
        $graphics.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
        $graphics.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
        $graphics.DrawImage($image, 0, 0, $newWidth, $newHeight)
        $graphics.Dispose()

        # Lepaskan handle file asli sebelum file tersebut ditimpa,
        # jika tidak Windows menolak dengan "file is being used".
        $image.Dispose()
        $image = $null

        $tempPath = $file.FullName + '.opt'
        if ($isPng) {
            $bitmap.Save($tempPath, [System.Drawing.Imaging.ImageFormat]::Png)
        } else {
            $encoderParams = New-Object System.Drawing.Imaging.EncoderParameters(1)
            $encoderParams.Param[0] = New-Object System.Drawing.Imaging.EncoderParameter(
                [System.Drawing.Imaging.Encoder]::Quality, [long]$jpegQuality
            )
            $bitmap.Save($tempPath, $jpegCodec, $encoderParams)
            $encoderParams.Dispose()
        }
        $bitmap.Dispose()

        $newSize = (Get-Item $tempPath).Length
        if ($newSize -lt $file.Length) {
            # Copy + overwrite lebih andal daripada Move-Item -Force di
            # PowerShell 5.1 saat file tujuan sudah ada.
            [System.IO.File]::Copy($tempPath, $file.FullName, $true)
            Remove-Item $tempPath -Force
            $entry.Status = "hemat $([math]::Round(($file.Length - $newSize) / 1KB)) KB -> $([math]::Round($newSize / 1KB)) KB"
        } else {
            Remove-Item $tempPath -Force
            $entry.Status = 'dilewati (tidak lebih kecil)'
        }
    } catch {
        if ($tempPath -and (Test-Path $tempPath)) { Remove-Item $tempPath -Force -ErrorAction SilentlyContinue }
        if (-not $entry) {
            $report.Add([pscustomobject]@{
                File = $relative; Before = [math]::Round($file.Length / 1KB); Size = '-'; After = '-'; Status = '-'
            })
            $entry = $report[$report.Count - 1]
        }
        $entry.Status = "GAGAL: " + $(if ($_.Exception.InnerException) { $_.Exception.InnerException.Message } else { $_.Exception.Message })
    } finally {
        if ($image) { $image.Dispose() }
    }
}

$report | Format-Table -AutoSize
$totalBefore = ($report | Measure-Object -Property Before -Sum).Sum
Write-Host ""
Write-Host ("File diproses: {0} | Total ukuran sebelum: {1} KB" -f $report.Count, $totalBefore)
if ($DryRun) { Write-Host "Mode DRY RUN: tidak ada file yang diubah." }
