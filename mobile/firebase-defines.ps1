# Prints the --dart-define flags for push notifications, read from android/app/google-services.json.
# Prints nothing when the file is missing, so the app is built without push notifications.
$file = Join-Path $PSScriptRoot 'android\app\google-services.json'
if (-not (Test-Path -LiteralPath $file)) { exit 0 }
$json = Get-Content -LiteralPath $file -Raw | ConvertFrom-Json
$client = $json.client | Where-Object { $_.client_info.android_client_info.package_name -eq 'com.harbouredge.store' } | Select-Object -First 1
if (-not $client) { $client = $json.client | Select-Object -First 1 }
if (-not $client) { exit 0 }
'--dart-define=FIREBASE_API_KEY=' + $client.api_key[0].current_key +
  ' --dart-define=FIREBASE_APP_ID=' + $client.client_info.mobilesdk_app_id +
  ' --dart-define=FIREBASE_SENDER_ID=' + $json.project_info.project_number +
  ' --dart-define=FIREBASE_PROJECT_ID=' + $json.project_info.project_id
