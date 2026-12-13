# ProjectLink Android wrapper

This Capacitor shell loads the existing ProjectLink production site over HTTPS:

`https://projectlink-k8uxz.ondigitalocean.app`

The Laravel application and database remain the source of truth. The APK is an online shell, so existing routes, permissions, accounts, and data continue to be handled by the hosted Laravel application.

## Build requirements

- Android Studio with Android SDK Platform 37 and Android SDK Build Tools installed.
- Android Studio's bundled JDK at `C:\Program Files\Android\Android Studio\jbr`.
- Node.js and npm.

## Build a debug APK on Windows

From this directory (`mobile`):

```powershell
$env:JAVA_HOME = 'C:\Program Files\Android\Android Studio\jbr'
$env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
$env:ANDROID_SDK_ROOT = $env:ANDROID_HOME
npm.cmd run cap:sync
Set-Location android
.\gradlew.bat assembleDebug
```

The generated APK is:

`android\app\build\outputs\apk\debug\app-debug.apk`

Install it on a connected Android device with USB debugging enabled using:

```powershell
adb install -r android\app\build\outputs\apk\debug\app-debug.apk
```

No emulator is required to produce the APK. The current wrapper does not add offline storage or change the Laravel database.

## Android downloads

Authenticated document links are handed to Android's Download Manager by the native shell. Files are saved to the phone's public `Download` folder and retain the ProjectLink session cookie, so protected PDFs, DOCX files, spreadsheets, and similar attachments can be downloaded from the app.

The native shell also declares camera access for the existing attendance scanner. Android requests that permission only when the scanner is opened.
