param(
    [string]$Source = (Join-Path $PSScriptRoot '..\..\public\images\Logo_nobg.png'),
    [string]$ResRoot = (Join-Path $PSScriptRoot '..\android\app\src\main\res')
)

Add-Type -AssemblyName System.Drawing

function Save-BrandedPng {
    param(
        [string]$Path,
        [int]$Width,
        [int]$Height,
        [double]$LogoWidthRatio
    )

    $sourceImage = [System.Drawing.Image]::FromFile((Resolve-Path $Source))
    $bitmap = New-Object System.Drawing.Bitmap($Width, $Height, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
    $graphics = [System.Drawing.Graphics]::FromImage($bitmap)
    $graphics.Clear([System.Drawing.Color]::White)
    $graphics.CompositingMode = [System.Drawing.Drawing2D.CompositingMode]::SourceOver
    $graphics.CompositingQuality = [System.Drawing.Drawing2D.CompositingQuality]::HighQuality
    $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $graphics.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
    $targetWidth = [Math]::Max(1, [int]($Width * $LogoWidthRatio))
    $targetHeight = [int]($targetWidth * $sourceImage.Height / $sourceImage.Width)
    $maxHeight = [int]($Height * .72)
    if ($targetHeight -gt $maxHeight) {
        $targetHeight = $maxHeight
        $targetWidth = [int]($targetHeight * $sourceImage.Width / $sourceImage.Height)
    }
    $x = [int](($Width - $targetWidth) / 2)
    $y = [int](($Height - $targetHeight) / 2)
    $graphics.DrawImage($sourceImage, $x, $y, $targetWidth, $targetHeight)
    $directory = Split-Path -Parent $Path
    New-Item -ItemType Directory -Force -Path $directory | Out-Null
    $bitmap.Save($Path, [System.Drawing.Imaging.ImageFormat]::Png)
    $graphics.Dispose()
    $bitmap.Dispose()
    $sourceImage.Dispose()
}

$iconSizes = @{
    'mipmap-mdpi' = 48
    'mipmap-hdpi' = 72
    'mipmap-xhdpi' = 96
    'mipmap-xxhdpi' = 144
    'mipmap-xxxhdpi' = 192
}

foreach ($entry in $iconSizes.GetEnumerator()) {
    $directory = Join-Path $ResRoot $entry.Key
    Save-BrandedPng (Join-Path $directory 'ic_launcher.png') $entry.Value $entry.Value .78
    Save-BrandedPng (Join-Path $directory 'ic_launcher_round.png') $entry.Value $entry.Value .78
}

$foregroundSizes = @{
    'mipmap-mdpi' = 108
    'mipmap-hdpi' = 162
    'mipmap-xhdpi' = 216
    'mipmap-xxhdpi' = 324
    'mipmap-xxxhdpi' = 432
}

foreach ($entry in $foregroundSizes.GetEnumerator()) {
    $directory = Join-Path $ResRoot $entry.Key
    Save-BrandedPng (Join-Path $directory 'ic_launcher_foreground.png') $entry.Value $entry.Value .60
}

$splashSizes = @{
    'drawable' = @(480, 320)
    'drawable-land-hdpi' = @(800, 480)
    'drawable-land-mdpi' = @(480, 320)
    'drawable-land-xhdpi' = @(1280, 720)
    'drawable-land-xxhdpi' = @(1600, 960)
    'drawable-land-xxxhdpi' = @(1920, 1280)
    'drawable-port-hdpi' = @(480, 800)
    'drawable-port-mdpi' = @(320, 480)
    'drawable-port-xhdpi' = @(720, 1280)
    'drawable-port-xxhdpi' = @(960, 1600)
    'drawable-port-xxxhdpi' = @(1280, 1920)
}

foreach ($entry in $splashSizes.GetEnumerator()) {
    $size = $entry.Value
    $directory = Join-Path $ResRoot $entry.Key
    $logoRatio = if ($size[0] -lt $size[1]) { .42 } else { .36 }
    Save-BrandedPng (Join-Path $directory 'splash.png') $size[0] $size[1] $logoRatio
}

Write-Output "Generated ProjectLink launcher and splash assets from $Source"
